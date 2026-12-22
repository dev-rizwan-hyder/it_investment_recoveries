<?php

namespace Tests\Feature\Hr;

use App\Models\Attendance;
use App\Models\Employee;
use App\Services\Hr\PayrollCalculator;
use App\Services\Hr\SquareHrClient;
use Carbon\CarbonImmutable;

class Phase1SquareSyncTest extends HrTestCase
{
    private FakeSquareHttp $square;

    protected function setUp(): void
    {
        parent::setUp();

        config(['services.square.environment' => 'sandbox', 'services.square.token' => 'test-token']);
        $this->square = new FakeSquareHttp;
        $this->app->instance(SquareHrClient::class, new SquareHrClient($this->square));
    }

    public function test_updating_linked_employee_syncs_details_to_square(): void
    {
        $employee = $this->employee([
            'employee_id' => 'EMP-501',
            'name' => 'Old Name',
            'email' => 'old@example.test',
            'cnic' => '35202-501-1',
            'mobile_number' => '3035550100',
            'square_team_member_id' => 'TM-501',
        ]);

        $this->square->reply([
            'team_member' => [
                'id' => 'TM-501',
                'status' => 'ACTIVE',
                'given_name' => 'New',
                'family_name' => 'Person',
            ],
        ]);

        $this->put(route('admin.employees.update', $employee), [
            'employee_id' => 'EMP-501',
            'name' => 'New Person',
            'email' => 'new@example.test',
            'cnic' => '35202-501-1',
            'mobile_number' => '(303) 555-0199',
        ])->assertRedirect(route('admin.employees.index'))
          ->assertSessionHas('success', 'Employee updated and synced to Square successfully.');

        $this->assertCount(1, $this->square->requests);
        $request = $this->square->requests[0];
        $this->assertSame('PUT', $request->getMethod());
        $this->assertStringEndsWith('/v2/team-members/TM-501', (string) $request->getUri());

        $body = json_decode((string) $request->getBody(), true);
        $this->assertSame('New', $body['team_member']['given_name']);
        $this->assertSame('Person', $body['team_member']['family_name']);
        $this->assertSame('new@example.test', $body['team_member']['email_address']);
        $this->assertSame('+13035550199', $body['team_member']['phone_number']);
        $this->assertSame('ACTIVE', $body['team_member']['status']);
    }

    public function test_resigning_or_deleting_linked_employee_syncs_inactive_to_square(): void
    {
        $resigned = $this->employee([
            'employee_id' => 'EMP-502',
            'name' => 'Resigned User',
            'email' => 'resigned@example.test',
            'cnic' => '35202-502-1',
            'square_team_member_id' => 'TM-502',
        ]);

        $this->square->reply(['team_member' => ['id' => 'TM-502', 'status' => 'INACTIVE']]);

        $this->put(route('admin.employees.update', $resigned), [
            'employee_id' => 'EMP-502',
            'name' => 'Resigned User',
            'email' => 'resigned@example.test',
            'cnic' => '35202-502-1',
            'is_resigned' => '1',
        ])->assertRedirect(route('admin.employees.index'));

        $body1 = json_decode((string) $this->square->requests[0]->getBody(), true);
        $this->assertSame('INACTIVE', $body1['team_member']['status']);

        $deleted = $this->employee([
            'employee_id' => 'EMP-503',
            'name' => 'Deleted User',
            'email' => 'deleted@example.test',
            'cnic' => '35202-503-1',
            'square_team_member_id' => 'TM-503',
        ]);

        $this->square->reply(['team_member' => ['id' => 'TM-503', 'status' => 'INACTIVE']]);

        $this->delete(route('admin.employees.destroy', $deleted))
            ->assertRedirect(route('admin.employees.index'));

        $body2 = json_decode((string) $this->square->requests[1]->getBody(), true);
        $this->assertSame('INACTIVE', $body2['team_member']['status']);
        $this->assertSoftDeleted('employees', ['id' => $deleted->id]);
    }

    public function test_unlinked_employee_update_makes_no_square_requests(): void
    {
        $employee = $this->employee([
            'employee_id' => 'EMP-504',
            'name' => 'Local Only',
            'email' => 'local@example.test',
            'cnic' => '35202-504-1',
            'square_team_member_id' => null,
        ]);

        $this->put(route('admin.employees.update', $employee), [
            'employee_id' => 'EMP-504',
            'name' => 'Local Updated',
            'email' => 'local@example.test',
            'cnic' => '35202-504-1',
        ])->assertRedirect(route('admin.employees.index'));

        $this->assertCount(0, $this->square->requests);
    }

    public function test_payroll_calculator_falls_back_to_square_team_member_wages_and_caches_per_request(): void
    {
        $employee = $this->employee([
            'square_team_member_id' => 'TM-WAGE-1',
        ]);

        Attendance::create([
            'employee_id' => $employee->id,
            'attendance_date' => '2026-12-14',
            'attendance' => 'Present',
            'entries' => [
                ['type' => 'checkin', 'time' => '09:00:00', 'date' => '2026-12-14'],
                ['type' => 'checkout', 'time' => '17:00:00', 'date' => '2026-12-14'],
            ],
            'working_hours' => 8.0,
        ]);

        $this->square->reply([
            'team_member_wages' => [[
                'id' => 'WAGE-1',
                'team_member_id' => 'TM-WAGE-1',
                'title' => 'Technician',
                'hourly_rate' => ['amount' => 2250, 'currency' => 'USD'],
            ]],
        ]);

        $calculator = app(PayrollCalculator::class);
        $start = CarbonImmutable::parse('2026-12-14', 'America/Denver');
        $end = CarbonImmutable::parse('2026-12-20', 'America/Denver');

        $result = $calculator->suggest($employee, $start, $end);
        $this->assertSame(8.0, $result['regular_hours']);
        $this->assertSame(22.5, $result['hourly_rate']);
        $this->assertSame(180.0, $result['gross_pay']);

        // Second call in same request should reuse cached wage without another Square request
        $calculator->suggest($employee, $start, $end);
        $this->assertCount(1, $this->square->requests);
    }
}
