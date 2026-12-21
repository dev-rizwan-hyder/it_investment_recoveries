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

        $member = $this->square->call(function ($client) use ($payload) {
            return $client->teamMembers->create(new CreateTeamMemberRequest([
                'idempotencyKey' => (string) Str::uuid(),
                'teamMember' => new TeamMember($payload),
            ]))->getTeamMember();
        });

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

        $member = $this->square->call(function ($client) use ($employee, $payload) {
            return $client->teamMembers->update(new UpdateTeamMembersRequest([
                'teamMemberId' => $employee->square_team_member_id,
                'body' => new UpdateTeamMemberRequest([
                    'teamMember' => new TeamMember($payload),
                ]),
            ]))->getTeamMember();
        });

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

    private function e164Phone(?string $phone): ?string
    {
        $digits = $this->phone($phone);
        if ($digits === null || strlen($digits) > 15) {
            return null;
        }

        return '+'.$digits;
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
