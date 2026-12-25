<?php

namespace App\Services\Hr;

use App\Models\Employee;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Square\Labor\TeamMemberWages\Requests\ListTeamMemberWagesRequest;
use Square\TeamMembers\Requests\SearchTeamMembersRequest;
use Square\TeamMembers\Requests\UpdateTeamMembersRequest;
use Square\Types\CreateTeamMemberRequest;
use Square\Types\TeamMember;
use Square\Types\TeamMemberAssignedLocations;
use Square\Types\TeamMemberAssignedLocationsAssignmentType;
use Square\Types\TeamMemberStatus;
use Square\Types\UpdateTeamMemberRequest;

/**
 * Links HR employees to Square team members and creates new team members in Square.
 *
 * @phpstan-type Member array{id: string, name: string, email: ?string, phone: ?string, active: bool}
 */
class SquareTeamSync
{
    /** @var array<string, ?float> */
    private array $wageCache = [];

    public function __construct(private SquareHrClient $square) {}

    /**
     * Every team member, inactive ones included, keyed by Square ID.
     *
     * @return Collection<string, Member>
     *
     * @throws SquareHrException
     */
    public function teamMembers(): Collection
    {
        return $this->square->call(function ($client) {
            $members = collect();
            $cursor = null;

            do {
                $response = $client->teamMembers->search(new SearchTeamMembersRequest(['limit' => 100, 'cursor' => $cursor]));

                foreach ($response->getTeamMembers() ?? [] as $member) {
                    $members->put($member->getId(), $this->toArray($member));
                }

                $cursor = $response->getCursor();
            } while ($cursor);

            return $members;
        });
    }

    /**
     * Work out which employees can be linked. Changes nothing.
     *
     * - link: one employee and one team member share an email, or failing that a phone
     * - confirm: an admin has to decide, because only the name matches or several records share the email or phone
     * - unmatched: nothing in Square looks like this employee
     * - broken: already linked, but the team member is inactive or gone
     *
     * @param  Collection<string, Member>  $members
     * @return array{link: array, confirm: array, unmatched: array, broken: array}
     */
    public function plan(Collection $members): array
    {
        $plan = ['link' => [], 'confirm' => [], 'unmatched' => [], 'broken' => []];

        // A trashed employee keeps their link, so their team member isn't free.
        $taken = Employee::withTrashed()->whereNotNull('square_team_member_id')->pluck('square_team_member_id')->flip();
        $free = $members->filter(fn ($member) => $member['active'] && ! $taken->has($member['id']));

        $employees = Employee::where('is_resigned', 0)->orderBy('id')->get();

        foreach ($employees->whereNotNull('square_team_member_id') as $employee) {
            $member = $members->get($employee->square_team_member_id);
            if (! ($member['active'] ?? false)) {
                $plan['broken'][] = ['employee' => $employee, 'reason' => $member ? 'Inactive in Square' : 'Not found in Square'];
            }
        }

        $waiting = $employees->whereNull('square_team_member_id')->whereNull('square_link_locked_at')->keyBy('id');

        foreach (['email' => 'email', 'phone' => 'mobile_number'] as $by => $column) {
            $normalize = fn (?string $value) => $by === 'email' ? $this->email($value) : $this->phone($value);
            $memberGroups = $free->groupBy(fn ($member) => $normalize($member[$by]) ?? '', true);
            $employeeGroups = $waiting->groupBy(fn ($employee) => $normalize($employee->{$column}) ?? '', true);

            foreach ($employeeGroups as $value => $sameEmployees) {
                $sameMembers = $memberGroups->get($value);
                if ($value === '' || ! $sameMembers) {
                    continue;
                }

                $certain = $sameEmployees->count() === 1 && $sameMembers->count() === 1;

                foreach ($sameEmployees as $employee) {
                    $plan[$certain ? 'link' : 'confirm'][] = $certain
                        ? ['employee' => $employee, 'member' => $sameMembers->first(), 'by' => $by]
                        : ['employee' => $employee, 'members' => $sameMembers->values()->all(), 'reason' => "Several records share this {$by}"];
                    $waiting->forget($employee->id);
                }

                // An unclear email match must not turn into a phone match with someone else.
                $free = $free->except($sameMembers->pluck('id')->all());
            }
        }

        foreach ($waiting as $employee) {
            $name = $this->name($employee->name);
            $sameName = $name === '' ? collect() : $free->filter(fn ($member) => $this->name($member['name']) === $name);

            if ($sameName->isEmpty()) {
                $plan['unmatched'][] = ['employee' => $employee];
            } else {
                $plan['confirm'][] = ['employee' => $employee, 'members' => $sameName->values()->all(), 'reason' => 'Only the name matches'];
            }
        }

        return $plan;
    }

    /**
     * @param  Collection<string, Member>  $members
     *
     * @throws SquareHrException
     */
    public function link(Employee $employee, string $memberId, Collection $members): void
    {
        if (! ($members->get($memberId)['active'] ?? false)) {
            throw new SquareHrException('That team member is not active in Square.');
        }

        $owner = Employee::withTrashed()->where('square_team_member_id', $memberId)->whereKeyNot($employee->id)->first();
        if ($owner) {
            throw new SquareHrException("That team member is already linked to {$owner->name}"
                .($owner->trashed() ? ', who is in the trash. Restore them and unlink first.' : '. Unlink them first.'));
        }

        $previous = $employee->square_team_member_id;

        try {
            $employee->update([
                'square_team_member_id' => $memberId,
                'square_synced_at' => now(),
                'square_link_locked_at' => null,
            ]);
        } catch (UniqueConstraintViolationException) {
            throw new SquareHrException('That team member was just linked to another employee.');
        }

        Log::info('HR employee linked to Square team member', ['employee_id' => $employee->id, 'from' => $previous, 'to' => $memberId]);
    }

    public function unlink(Employee $employee): void
    {
        $previous = $employee->square_team_member_id;
        $employee->update([
            'square_team_member_id' => null,
            'square_synced_at' => null,
            'square_link_locked_at' => now(),
        ]);

        Log::info('HR employee unlinked from Square team member', ['employee_id' => $employee->id, 'from' => $previous]);
    }

    public function unlockAutoLink(Employee $employee): void
    {
        $employee->update(['square_link_locked_at' => null]);
    }

    /**
     * Create a corresponding TeamMember in Square and link it to the employee.
     *
     * @throws SquareHrException
     */
    public function createTeamMember(Employee $employee): ?TeamMember
    {
        [$givenName, $familyName] = $this->splitName($employee->name);

        $payload = [
            'referenceId' => $employee->employee_id,
            'status' => $employee->is_resigned
                ? TeamMemberStatus::Inactive->value
                : TeamMemberStatus::Active->value,
            'givenName' => $givenName,
            'familyName' => $familyName,
        ];

        $email = trim((string) $employee->email);
        if ($email !== '') {
            $payload['emailAddress'] = $email;
        }

        $e164Phone = $this->e164Phone($employee->mobile_number);
        if ($e164Phone !== null) {
            $payload['phoneNumber'] = $e164Phone;
        }

        $payload['assignedLocations'] = new TeamMemberAssignedLocations([
            'assignmentType' => TeamMemberAssignedLocationsAssignmentType::AllCurrentAndFutureLocations->value,
        ]);

        $member = $this->sendWithPhoneFallback($payload, function (array $p) {
            return $this->square->call(function ($client) use ($p) {
                return $client->teamMembers->create(new CreateTeamMemberRequest([
                    'idempotencyKey' => (string) Str::uuid(),
                    'teamMember' => new TeamMember($p),
                ]))->getTeamMember();
            });
        }, $employee->id);

        if ($member && $member->getId()) {
            $employee->update([
                'square_team_member_id' => $member->getId(),
                'square_synced_at' => now(),
                'square_link_locked_at' => null,
            ]);

            Log::info('HR employee created in Square and linked', [
                'employee_id' => $employee->id,
                'square_team_member_id' => $member->getId(),
            ]);
        }

        return $member;
    }

    /**
     * Update an existing Square TeamMember from the local Employee record.
     *
     * @throws SquareHrException
     */
    public function updateTeamMember(Employee $employee): ?TeamMember
    {
        if (! $employee->square_team_member_id) {
            return null;
        }

        [$givenName, $familyName] = $this->splitName($employee->name);

        $payload = [
            'referenceId' => $employee->employee_id,
            'status' => ($employee->is_resigned || $employee->trashed())
                ? TeamMemberStatus::Inactive->value
                : TeamMemberStatus::Active->value,
            'givenName' => $givenName,
            'familyName' => $familyName,
        ];

        $email = trim((string) $employee->email);
        if ($email !== '') {
            $payload['emailAddress'] = $email;
        }

        $e164Phone = $this->e164Phone($employee->mobile_number);
        if ($e164Phone !== null) {
            $payload['phoneNumber'] = $e164Phone;
        }

        $member = $this->sendWithPhoneFallback($payload, function (array $p) use ($employee) {
            return $this->square->call(function ($client) use ($employee, $p) {
                return $client->teamMembers->update(new UpdateTeamMembersRequest([
                    'teamMemberId' => $employee->square_team_member_id,
                    'body' => new UpdateTeamMemberRequest([
                        'teamMember' => new TeamMember($p),
                    ]),
                ]))->getTeamMember();
            });
        }, $employee->id);

        $employee->forceFill(['square_synced_at' => now()])->save();

        Log::info('HR employee updated in Square', [
            'employee_id' => $employee->id,
            'square_team_member_id' => $employee->square_team_member_id,
            'status' => $payload['status'],
        ]);

        return $member;
    }

    /**
     * Fetch the active hourly rate (in dollars) for a Square team member, cached per request.
     *
     * @throws SquareHrException
     */
    public function activeHourlyRate(string $teamMemberId): ?float
    {
        if (array_key_exists($teamMemberId, $this->wageCache)) {
            return $this->wageCache[$teamMemberId];
        }

        $rate = $this->square->call(function ($client) use ($teamMemberId) {
            $wages = iterator_to_array($client->labor->teamMemberWages->list(
                new ListTeamMemberWagesRequest(['teamMemberId' => $teamMemberId, 'limit' => 1])
            ));

            $cents = $wages[0]?->getHourlyRate()?->getAmount();

            return $cents !== null ? round($cents / 100, 2) : null;
        });

        return $this->wageCache[$teamMemberId] = $rate;
    }

    /** @return array{0: string, 1: string} */
    private function splitName(?string $name): array
    {
        $normalized = preg_replace('/\s+/u', ' ', trim((string) $name));
        if ($normalized === '' || $normalized === null) {
            return ['Employee', 'Unknown'];
        }

        $parts = explode(' ', $normalized, 2);

        return [$parts[0], $parts[1] ?? $parts[0]];
    }

    /**
     * Retry create/update without phoneNumber if Square rejects the phone as invalid E.164
     * (Square uses libphonenumber and rejects some fake/unassigned numbers that pass regex).
     */
    private function sendWithPhoneFallback(array $payload, callable $sender, int $employeeId): ?TeamMember
    {
        try {
            return $sender($payload);
        } catch (SquareHrException $e) {
            if (! isset($payload['phoneNumber']) || ! str_contains($e->getMessage(), 'phone_number')) {
                throw $e;
            }

            Log::warning('Square rejected phone_number as invalid E.164; retrying without phoneNumber', [
                'employee_id' => $employeeId,
                'phone_number' => $payload['phoneNumber'],
                'error' => $e->getMessage(),
            ]);

            unset($payload['phoneNumber']);

            return $sender($payload);
        }
    }

    private function e164Phone(?string $phone): ?string
    {
        $digits = $this->phone($phone);
        if ($digits === null || ! preg_match('/^[1-9]\d{9,14}$/', $digits)) {
            return null;
        }

        // For 11-digit NANP (+1) numbers, Square validates area code and exchange first digits (2-9).
        if (strlen($digits) === 11 && str_starts_with($digits, '1') && ! preg_match('/^1[2-9]\d{2}[2-9]\d{6}$/', $digits)) {
            return null;
        }

        return '+'.$digits;
    }

    /**
     * Create (or link if already present by email) a Square Team Member for the given employee.
     *
     * @throws SquareHrException
     */
    public function createAndLink(Employee $employee): string
    {
        if ($employee->square_team_member_id) {
            return $employee->square_team_member_id;
        }

        // Reuse existing active Square team member if email matches and is unlinked locally
        $emailNorm = $this->email($employee->email);
        if ($emailNorm) {
            $existingMembers = $this->teamMembers();
            $match = $existingMembers->first(fn ($m) => ($m['active'] ?? false) && $this->email($m['email']) === $emailNorm);
            if ($match) {
                $taken = Employee::withTrashed()->where('square_team_member_id', $match['id'])->whereKeyNot($employee->id)->exists();
                if (! $taken) {
                    $this->link($employee, $match['id'], $existingMembers);

                    return $match['id'];
                }
            }
        }

        $parts = preg_split('/\s+/u', trim((string) $employee->name), 2);
        $givenName = $parts[0] ?? 'Employee';
        $familyName = $parts[1] ?? '';

        $phoneDigits = $this->phone($employee->mobile_number);
        $phoneE164 = $phoneDigits ? '+' . $phoneDigits : null;

        $locationId = trim((string) config('services.square.location_id'));
        $assignedLocations = $locationId !== ''
            ? new TeamMemberAssignedLocations([
                'assignmentType' => 'EXPLICIT_LOCATIONS',
                'locationIds' => [$locationId],
            ])
            : null;

        $memberPayload = new TeamMember([
            'referenceId' => (string) ($employee->employee_id ?: $employee->id),
            'status' => $employee->is_resigned ? 'INACTIVE' : 'ACTIVE',
            'givenName' => $givenName,
            'familyName' => $familyName !== '' ? $familyName : null,
            'emailAddress' => $employee->email ?: null,
            'phoneNumber' => $phoneE164,
            'assignedLocations' => $assignedLocations,
        ]);

        $created = $this->square->call(function ($client) use ($employee, $memberPayload) {
            return $client->teamMembers->create(new CreateTeamMemberRequest([
                'idempotencyKey' => 'emp-create-' . $employee->id . '-' . time(),
                'teamMember' => $memberPayload,
            ]));
        });

        $member = $created->getTeamMember();
        $memberId = $member?->getId();

        if (! $memberId) {
            throw new SquareHrException('Square did not return a team member ID.');
        }

        $employee->update([
            'square_team_member_id' => $memberId,
            'square_synced_at' => now(),
            'square_link_locked_at' => null,
        ]);

        Log::info('HR employee auto-created in Square', ['employee_id' => $employee->id, 'square_team_member_id' => $memberId]);

        return $memberId;
    }

    /**
     * Pull all active Square team members into the local employees table (import new, link matching, update synced).
     *
     * @return array{imported: int, linked: int, updated: int, total: int}
     *
     * @throws SquareHrException
     */
    public function importFromSquare(): array
    {
        $members = $this->teamMembers();

        $nextNum = Employee::withTrashed()->pluck('employee_id')->map(function ($id) {
            if (preg_match('/(?:emp-)?0*(\d+)/i', (string) $id, $m)) {
                return (int) $m[1];
            }

            return is_numeric($id) ? (int) $id : 0;
        })->max() + 1;
        if ($nextNum < 1) {
            $nextNum = 1;
        }

        $imported = 0;
        $linked = 0;
        $updated = 0;

        foreach ($members as $member) {
            $existing = Employee::withTrashed()->where('square_team_member_id', $member['id'])->first();
            if ($existing) {
                if (! $existing->trashed()) {
                    $existing->update([
                        'name' => $member['name'] ?: $existing->name,
                        'email' => $existing->email ?: $member['email'],
                        'mobile_number' => $existing->mobile_number ?: $member['phone'],
                        'is_resigned' => $member['active'] ? 0 : 1,
                        'square_synced_at' => now(),
                    ]);
                    $updated++;
                }

                continue;
            }

            if (! ($member['active'] ?? false)) {
                continue;
            }

            // Try matching an unlinked local employee by email or phone
            $emailNorm = $this->email($member['email']);
            $phoneNorm = $this->phone($member['phone']);
            $candidate = null;

            if ($emailNorm) {
                $candidate = Employee::whereNull('square_team_member_id')
                    ->whereNull('square_link_locked_at')
                    ->whereRaw('LOWER(TRIM(email)) = ?', [$emailNorm])
                    ->first();
            }
            if (! $candidate && $phoneNorm) {
                $candidate = Employee::whereNull('square_team_member_id')
                    ->whereNull('square_link_locked_at')
                    ->get()
                    ->first(fn ($e) => $this->phone($e->mobile_number) === $phoneNorm);
            }

            if ($candidate) {
                $this->link($candidate, $member['id'], $members);
                $linked++;
                continue;
            }

            $emailToSave = $member['email'];
            if ($emailToSave && Employee::withTrashed()->whereRaw('LOWER(TRIM(email)) = ?', [$this->email($emailToSave)])->exists()) {
                $emailToSave = null;
            }

            Employee::create([
                'employee_id' => 'EMP-' . str_pad((string) $nextNum++, 3, '0', STR_PAD_LEFT),
                'name' => $member['name'] ?: 'Square Employee',
                'email' => $emailToSave,
                'mobile_number' => $member['phone'],
                'employee_status' => 'Active',
                'is_resigned' => 0,
                'square_team_member_id' => $member['id'],
                'square_synced_at' => now(),
            ]);
            $imported++;
        }

        return [
            'imported' => $imported,
            'linked' => $linked,
            'updated' => $updated,
            'total' => $members->count(),
        ];
    }

    /** @return Member */
    private function toArray(TeamMember $member): array
    {
        return [
            'id' => $member->getId(),
            'name' => trim($member->getGivenName().' '.$member->getFamilyName()),
            'email' => $member->getEmailAddress(),
            'phone' => $member->getPhoneNumber(),
            'active' => $member->getStatus() === 'ACTIVE',
        ];
    }

    private function email(?string $email): ?string
    {
        return mb_strtolower(trim((string) $email)) ?: null;
    }

    /** Digits with the country code. Ten digits are taken as a US number; anything shorter is too vague to match. */
    private function phone(?string $phone): ?string
    {
        $digits = preg_replace('/\D/', '', (string) $phone);

        return match (true) {
            strlen($digits) < 10 => null,
            strlen($digits) === 10 && ! str_starts_with(trim($phone), '+') => '1'.$digits,
            default => $digits,
        };
    }

    private function name(?string $name): string
    {
        return mb_strtolower(preg_replace('/\s+/u', ' ', trim((string) $name)));
    }
}
