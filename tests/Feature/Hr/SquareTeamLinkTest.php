<?php

namespace Tests\Feature\Hr;

use App\Models\Employee;
use App\Models\User;
use App\Services\Hr\SquareHrClient;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Log;
use PHPUnit\Framework\Attributes\DataProvider;

class SquareTeamLinkTest extends HrTestCase
{
    private FakeSquareHttp $square;

    protected function setUp(): void
    {
        parent::setUp();

        config(['services.square.environment' => 'sandbox', 'services.square.token' => 'test-token']);
        $this->square = new FakeSquareHttp;
        $this->app->instance(SquareHrClient::class, new SquareHrClient($this->square));
    }

    private function member(string $id, array $attributes = []): array
    {
        return $attributes + ['id' => $id, 'status' => 'ACTIVE', 'given_name' => 'Square', 'family_name' => $id];
    }

    private function team(array ...$members): void
    {
        $this->square->reply(['team_members' => $members]);
    }

    private function runLink(array $options = []): string
    {
        Artisan::call('hr:square-link-employees', $options);

        return Artisan::output();
    }

    private function linkOf(Employee $employee): ?string
    {
        return Employee::withTrashed()->find($employee->id)->square_team_member_id;
    }

    public function test_links_by_email_then_by_phone(): void
    {
        $email = $this->employee(['email' => 'Ana@Example.test']);
        $phone = $this->employee(['mobile_number' => '(303) 555-0101']);
        $this->team(
            $this->member('TM-EMAIL', ['email_address' => 'ana@example.TEST']),
            $this->member('TM-PHONE', ['email_address' => 'other@example.test', 'phone_number' => '+13035550101']),
        );

        $this->runLink();

        $this->assertSame('TM-EMAIL', $this->linkOf($email));
        $this->assertSame('TM-PHONE', $this->linkOf($phone));
        $this->assertNotNull($email->fresh()->square_synced_at);
    }

    public function test_email_wins_over_phone(): void
    {
        $employee = $this->employee(['email' => 'ana@example.test', 'mobile_number' => '3035550101']);
        $this->team(
            $this->member('TM-PHONE', ['phone_number' => '+13035550101']),
            $this->member('TM-EMAIL', ['email_address' => 'ana@example.test']),
        );

        $this->runLink();

        $this->assertSame('TM-EMAIL', $this->linkOf($employee));
    }

    public function test_a_name_match_is_listed_but_never_linked(): void
    {
        $employee = $this->employee(['name' => 'Ana  Lopez']);
        $this->team($this->member('TM-NAME', ['given_name' => 'ana', 'family_name' => 'lopez']));

        $output = $this->runLink();

        $this->assertNull($this->linkOf($employee));
        $this->assertStringContainsString('Only the name matches', $output);
        $this->assertStringContainsString('TM-NAME', $output);
    }

    public function test_a_shared_phone_or_email_is_listed_but_never_linked(): void
    {
        $a = $this->employee(['mobile_number' => '3035550101']);
        $b = $this->employee(['mobile_number' => '1-303-555-0101']);
        $c = $this->employee(['email' => 'shared@example.test', 'mobile_number' => '3035550199']);
        $this->team(
            $this->member('TM-1', ['phone_number' => '+13035550101']),
            $this->member('TM-2', ['email_address' => 'shared@example.test']),
            $this->member('TM-3', ['email_address' => 'shared@example.test']),
            $this->member('TM-4', ['phone_number' => '+13035550199']),
        );

        $output = $this->runLink();

        foreach ([$a, $b, $c] as $employee) {
            $this->assertNull($this->linkOf($employee));
        }
        $this->assertStringContainsString('To confirm: 3', $output);
    }

    public function test_blank_and_short_contact_details_never_match(): void
    {
        $employee = $this->employee(['email' => null, 'mobile_number' => '555']);
        $this->team($this->member('TM-1', ['phone_number' => '555']), $this->member('TM-2'));

        $this->runLink();

        $this->assertNull($this->linkOf($employee));
    }

    public function test_dry_run_saves_nothing(): void
    {
        $employee = $this->employee(['email' => 'ana@example.test']);
        $this->team($this->member('TM-1', ['email_address' => 'ana@example.test']));

        $output = $this->runLink(['--dry-run' => true]);

        $this->assertStringContainsString('Would link: 1', $output);
        $this->assertNull($this->linkOf($employee));
    }

    public function test_skips_resigned_employees_inactive_members_and_existing_links(): void
    {
        $resigned = $this->employee(['email' => 'resigned@example.test', 'is_resigned' => 1]);
        $inactive = $this->employee(['email' => 'inactive@example.test']);
        $linked = $this->employee(['email' => 'linked@example.test', 'square_team_member_id' => 'TM-GONE']);
        $trashed = $this->employee(['square_team_member_id' => 'TM-TAKEN']);
        $trashed->delete();
        $wantsTaken = $this->employee(['email' => 'taken@example.test']);
        $this->team(
            $this->member('TM-1', ['email_address' => 'resigned@example.test']),
            $this->member('TM-2', ['email_address' => 'inactive@example.test', 'status' => 'INACTIVE']),
            $this->member('TM-3', ['email_address' => 'linked@example.test']),
            $this->member('TM-TAKEN', ['email_address' => 'taken@example.test']),
        );

        $output = $this->runLink();

        $this->assertNull($this->linkOf($resigned));
        $this->assertNull($this->linkOf($inactive));
        $this->assertSame('TM-GONE', $this->linkOf($linked));
        $this->assertNull($this->linkOf($wantsTaken));
        $this->assertStringContainsString('Not found in Square', $output);
    }

    public function test_reads_every_page_and_only_searches(): void
    {
        $employee = $this->employee(['email' => 'ana@example.test']);
        $this->square->reply(['team_members' => [$this->member('TM-1')], 'cursor' => 'next-page']);
        $this->team($this->member('TM-2', ['email_address' => 'ana@example.test']));

        $this->runLink();

        $this->assertSame('TM-2', $this->linkOf($employee));
        $this->assertCount(2, $this->square->requests);
        $this->assertStringContainsString('next-page', (string) $this->square->requests[1]->getBody());
        foreach ($this->square->requests as $request) {
            $this->assertSame('https://connect.squareupsandbox.com/v2/team-members/search', (string) $request->getUri());
        }
    }

    public static function refusedSettings(): array
    {
        return [
            'production' => [['services.square.environment' => 'production'], 'HR_SQUARE_ALLOW_PRODUCTION'],
            'production in capitals' => [['services.square.environment' => ' Production '], 'HR_SQUARE_ALLOW_PRODUCTION'],
            'unclear switch' => [['services.square.environment' => 'production', 'hr.square.allow_production' => 'maybe'], 'HR_SQUARE_ALLOW_PRODUCTION'],
            'unknown environment' => [['services.square.environment' => 'live'], 'SQUARE_ENVIRONMENT'],
            'no token' => [['services.square.token' => ''], 'SQUARE_ACCESS_TOKEN'],
        ];
    }

    #[DataProvider('refusedSettings')]
    public function test_refuses_before_any_request(array $config, string $message): void
    {
        config($config);

        $this->assertStringContainsString($message, $this->runLink());
        $this->assertCount(0, $this->square->requests);
    }

    public function test_production_works_only_when_allowed(): void
    {
        config(['services.square.environment' => 'production', 'hr.square.allow_production' => true]);
        $this->team();

        $this->runLink();

        $this->assertSame('connect.squareup.com', $this->square->requests[0]->getUri()->getHost());
    }

    public function test_square_errors_are_explained_without_leaking_details(): void
    {
        Log::spy();
        $this->square->reply(['errors' => [['category' => 'AUTHENTICATION_ERROR', 'code' => 'UNAUTHORIZED', 'detail' => 'secret detail']]], 401);

        $output = $this->runLink();

        $this->assertStringContainsString('Square rejected the access token', $output);
        $this->assertStringNotContainsString('secret detail', $output);
        Log::shouldHaveReceived('error')->once()->withArgs(fn ($message, $context) => ! str_contains(json_encode($context), 'secret detail') && ! str_contains(json_encode($context), 'test-token'));
    }

    public function test_an_unreachable_square_is_reported(): void
    {
        $this->square->unreachable = true;

        $this->assertStringContainsString('Could not reach Square', $this->runLink());
    }

    public function test_the_profile_loads_without_calling_square(): void
    {
        $employee = $this->employee();

        $this->get(route('admin.employees.show', $employee))->assertOk()->assertSee(route('admin.employees.square.show', $employee));

        $this->assertCount(0, $this->square->requests);
    }

    public function test_the_card_lists_free_team_members_and_escapes_them(): void
    {
        $employee = $this->employee(['square_team_member_id' => 'TM-MINE', 'square_synced_at' => now()]);
        $this->employee(['square_team_member_id' => 'TM-OTHER']);
        $this->team(
            $this->member('TM-MINE', ['given_name' => '<script>alert(1)</script>']),
            $this->member('TM-OTHER'),
            $this->member('TM-FREE'),
            $this->member('TM-INACTIVE', ['status' => 'INACTIVE']),
        );

        $this->get(route('admin.employees.square.show', $employee))
            ->assertOk()
            ->assertSee('value="TM-MINE" selected', false)
            ->assertSee('value="TM-FREE"', false)
            ->assertDontSee('TM-OTHER')
            ->assertDontSee('TM-INACTIVE')
            ->assertDontSee('<script>alert(1)</script>', false);
    }

    public function test_the_card_still_allows_unlinking_when_square_is_unavailable(): void
    {
        config(['services.square.environment' => 'production']);
        $employee = $this->employee(['square_team_member_id' => 'TM-1', 'square_synced_at' => now()]);

        $this->get(route('admin.employees.square.show', $employee))->assertOk()->assertSee('HR_SQUARE_ALLOW_PRODUCTION')->assertSee('Unlink');
        $this->delete(route('admin.employees.square.destroy', $employee))->assertRedirect(route('admin.employees.show', $employee));

        $this->assertNull($this->linkOf($employee));
        $this->assertNull($employee->fresh()->square_synced_at);
        $this->assertCount(0, $this->square->requests);
    }

    public function test_an_admin_can_link_from_the_profile(): void
    {
        $employee = $this->employee();
        $this->team($this->member('TM-1'));

        $this->followingRedirects()->put(route('admin.employees.square.update', $employee), ['square_team_member_id' => 'TM-1'])
            ->assertOk()->assertSee('Linked to Square.');

        $this->assertSame('TM-1', $this->linkOf($employee));
    }

    public function test_manual_linking_rejects_taken_inactive_unknown_and_invalid_members(): void
    {
        $employee = $this->employee();
        $this->employee(['name' => 'Current Owner', 'square_team_member_id' => 'TM-TAKEN']);
        $url = route('admin.employees.square.update', $employee);
        $team = [$this->member('TM-TAKEN'), $this->member('TM-INACTIVE', ['status' => 'INACTIVE'])];

        foreach (['TM-TAKEN' => 'already linked to Current Owner', 'TM-INACTIVE' => 'not active', 'TM-UNKNOWN' => 'not active'] as $id => $message) {
            $this->team(...$team);
            $this->put($url, ['square_team_member_id' => $id])->assertSessionHasErrors('square_team_member_id');
            $this->assertStringContainsString($message, session('errors')->first());
        }
        foreach (['', '<script>', ['TM-1']] as $invalid) {
            $this->put($url, ['square_team_member_id' => $invalid])->assertSessionHasErrors('square_team_member_id');
        }

        $this->assertNull($this->linkOf($employee));
        $this->assertCount(3, $this->square->requests);
    }

    public function test_the_database_allows_one_employee_per_team_member_and_keeps_case(): void
    {
        $this->employee(['square_team_member_id' => 'TMabc']);
        $this->employee(['square_team_member_id' => 'TMABC']);

        $this->expectException(UniqueConstraintViolationException::class);
        $this->employee(['square_team_member_id' => 'TMabc']);
    }

    public function test_customers_and_guests_are_refused(): void
    {
        $employee = $this->employee(['square_team_member_id' => 'TM-1']);
        $customer = User::create(['name' => 'C', 'email' => uniqid().'@example.test', 'password' => 'secret-password', 'role' => 'user']);

        $attempt = function () use ($employee) {
            $this->get(route('admin.employees.square.show', $employee))->assertRedirect();
            $this->put(route('admin.employees.square.update', $employee), ['square_team_member_id' => 'TM-2'])->assertRedirect();
            $this->delete(route('admin.employees.square.destroy', $employee))->assertRedirect();
            $this->post(route('admin.employees.square.auto-link', $employee))->assertRedirect();
        };

        $this->actingAs($customer);
        $attempt();
        auth()->logout();
        $attempt();

        $this->assertSame('TM-1', $this->linkOf($employee));
        $this->assertCount(0, $this->square->requests);
    }

    public function test_manual_unlink_sticks_until_auto_link_is_turned_back_on(): void
    {
        $employee = $this->employee(['email' => 'ana@example.test', 'square_team_member_id' => 'TM-1']);

        $this->delete(route('admin.employees.square.destroy', $employee))->assertRedirect();
        $this->assertNull($this->linkOf($employee));
        $this->assertNotNull($employee->fresh()->square_link_locked_at);

        $this->team($this->member('TM-1', ['email_address' => 'ana@example.test']));
        $this->runLink();
        $this->assertNull($this->linkOf($employee));

        $this->team($this->member('TM-1', ['email_address' => 'ana@example.test']));
        $this->get(route('admin.employees.square.show', $employee))
            ->assertOk()
            ->assertSee('Auto-link off')
            ->assertSee('Turn auto-link on');

        $this->post(route('admin.employees.square.auto-link', $employee))->assertRedirect();
        $this->assertNull($employee->fresh()->square_link_locked_at);

        $this->team($this->member('TM-1', ['email_address' => 'ana@example.test']));
        $this->runLink();
        $this->assertSame('TM-1', $this->linkOf($employee));
    }
}
