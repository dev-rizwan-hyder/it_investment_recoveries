<?php

namespace Tests\Feature\Hr;

use App\Models\Attendance;
use App\Models\SquareTimecard;
use App\Services\Hr\SquareHrClient;

class SquareTimecardPushTest extends HrTestCase
{
    private FakeSquareHttp $square;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.square.environment' => 'sandbox',
            'services.square.token' => 'test-token',
            'services.square.location_id' => 'LOC-1',
            'hr.square.push_timecards' => true,
        ]);

        $this->square = new FakeSquareHttp;
        $this->app->instance(SquareHrClient::class, new SquareHrClient($this->square));
    }

    public function test_push_is_disabled_by_default(): void
    {
        config(['hr.square.push_timecards' => false]);
        $employee = $this->employee(['square_team_member_id' => 'TM-1']);

        $this->atDenver('2026-12-19 09:00:00');
        $this->postJson(route('admin.attendance.store'), [
            'employee_id' => $employee->id,
            'attendance_date' => '2026-12-19',
            'action' => 'checkin',
        ])->assertOk();

        $this->assertCount(0, $this->square->requests);
    }

    public function test_hr_checkin_and_checkout_create_and_close_square_timecard_with_wage(): void
    {
        $employee = $this->employee(['square_team_member_id' => 'TM-1']);

        // Check-in: 1) search open -> empty, 2) list wages, 3) create timecard
        $this->square->reply(['timecards' => []]);
        $this->square->reply(['team_member_wages' => [[
            'id' => 'WAGE-1',
            'team_member_id' => 'TM-1',
            'title' => 'Technician',
            'hourly_rate' => ['amount' => 2500, 'currency' => 'USD'],
        ]]]);
        $this->square->reply(['timecard' => [
            'id' => 'TC-PUSH-1',
            'location_id' => 'LOC-1',
            'team_member_id' => 'TM-1',
            'start_at' => '2026-12-19T09:00:00-07:00',
            'status' => 'OPEN',
            'version' => 1,
            'wage' => [
                'title' => 'Technician',
                'hourly_rate' => ['amount' => 2500, 'currency' => 'USD'],
            ],
        ]]);

        $this->atDenver('2026-12-19 09:00:00');
        $this->postJson(route('admin.attendance.store'), [
            'employee_id' => $employee->id,
            'attendance_date' => '2026-12-19',
            'action' => 'checkin',
        ])->assertOk();

        $attendance = Attendance::where('employee_id', $employee->id)->first();
        $this->assertSame('synced', $attendance->square_push_status);
        $this->assertSame(1, SquareTimecard::where('square_timecard_id', 'TC-PUSH-1')->count());

        // Check-out: 1) list wages, 2) update timecard
        $this->square->reply(['team_member_wages' => [[
            'id' => 'WAGE-1',
            'team_member_id' => 'TM-1',
            'title' => 'Technician',
            'hourly_rate' => ['amount' => 2500, 'currency' => 'USD'],
        ]]]);
        $this->square->reply(['timecard' => [
            'id' => 'TC-PUSH-1',
            'location_id' => 'LOC-1',
            'team_member_id' => 'TM-1',
            'start_at' => '2026-12-19T09:00:00-07:00',
            'end_at' => '2026-12-19T17:00:00-07:00',
            'status' => 'CLOSED',
            'version' => 2,
        ]]);

        $this->atDenver('2026-12-19 17:00:00');
        $this->postJson(route('admin.attendance.store'), [
            'employee_id' => $employee->id,
            'attendance_date' => '2026-12-19',
            'action' => 'checkout',
        ])->assertOk();

        $attendance->refresh();
        $this->assertSame('synced', $attendance->square_push_status);
        $this->assertSame('CLOSED', SquareTimecard::where('square_timecard_id', 'TC-PUSH-1')->first()->status);
    }

    public function test_checkin_refuses_when_open_timecard_exists_in_square(): void
    {
        $employee = $this->employee(['square_team_member_id' => 'TM-1']);
        $this->square->reply(['timecards' => [[
            'id' => 'TC-ALREADY-OPEN',
            'location_id' => 'LOC-1',
            'team_member_id' => 'TM-1',
            'start_at' => '2026-12-19T08:00:00-07:00',
            'status' => 'OPEN',
        ]]]);

        $this->atDenver('2026-12-19 09:00:00');
        $this->postJson(route('admin.attendance.store'), [
            'employee_id' => $employee->id,
            'attendance_date' => '2026-12-19',
            'action' => 'checkin',
        ])->assertStatus(422)
            ->assertJsonPath('status', 'error');

        $this->assertSame(0, Attendance::where('employee_id', $employee->id)->count());
    }

    public function test_square_failure_keeps_local_checkin_and_allows_retry(): void
    {
        $employee = $this->employee(['square_team_member_id' => 'TM-1']);
        $this->square->reply(['errors' => [['category' => 'AUTHENTICATION_ERROR', 'code' => 'FORBIDDEN']]], 403);

        $this->atDenver('2026-12-19 09:00:00');
        $this->postJson(route('admin.attendance.store'), [
            'employee_id' => $employee->id,
            'attendance_date' => '2026-12-19',
            'action' => 'checkin',
        ])->assertOk();

        $attendance = Attendance::where('employee_id', $employee->id)->first();
        $this->assertNotNull($attendance);
        $this->assertSame('09:00:00', $attendance->check_in);
        $this->assertSame('failed', $attendance->square_push_status);

        $this->get(route('admin.attendance.list', ['date' => '2026-12-19']))
            ->assertOk()
            ->assertSee('Not synced to Square')
            ->assertSee('Retry Square sync');

        // Retry succeeds
        $this->square->reply(['timecards' => []]);
        $this->square->reply(['team_member_wages' => []]);
        $this->square->reply(['timecard' => [
            'id' => 'TC-RETRY-1',
            'location_id' => 'LOC-1',
            'team_member_id' => 'TM-1',
            'start_at' => '2026-12-19T09:00:00-07:00',
            'status' => 'OPEN',
            'version' => 1,
        ]]);

        $this->post(route('admin.attendance.retry-square-push', $attendance->id))->assertRedirect();
        $this->assertSame('synced', $attendance->fresh()->square_push_status);
        $this->assertNull($attendance->fresh()->square_push_error);
    }
}
