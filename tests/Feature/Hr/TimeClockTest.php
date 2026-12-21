<?php

namespace Tests\Feature\Hr;

use App\Models\Attendance;
use App\Models\SquareTimecard;
use App\Services\Hr\SquareHrClient;

class TimeClockTest extends HrTestCase
{
    private FakeSquareHttp $square;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.square.environment' => 'sandbox',
            'services.square.token' => 'test-token',
            'services.square.location_id' => 'LOC-1',
            'hr.square.push_timecards' => false,
        ]);

        $this->square = new FakeSquareHttp;
        $this->app->instance(SquareHrClient::class, new SquareHrClient($this->square));
    }

    public function test_clock_page_and_navigation_links_render(): void
    {
        $employee = $this->employee(['name' => 'Maya Lin']);

        $this->get(route('admin.attendance.clock'))
            ->assertOk()
            ->assertSee('Daily check in')
            ->assertSee('View Attendance History')
            ->assertSee('Maya Lin')
            ->assertSee('Check In');

        $this->get(route('admin.attendance.list'))
            ->assertOk()
            ->assertSee('Go to Daily check in');
    }

    public function test_paid_break_counts_as_worked_time_and_checkout_is_blocked_during_open_break(): void
    {
        $employee = $this->employee(['name' => 'Alex Rivera']);

        $this->atDenver('2026-12-19 09:00:00');
        $this->post(route('admin.attendance.clock.action'), [
            'employee_id' => $employee->id,
            'action' => 'checkin',
        ])->assertRedirect(route('admin.attendance.clock'));

        $this->get(route('admin.attendance.clock'))
            ->assertOk()
            ->assertSee('Clocked In')
            ->assertSee('Start Paid Break')
            ->assertSee('Start Unpaid Break')
            ->assertSee('Check Out');

        // Start paid break (10:00 -> 10:15)
        $this->atDenver('2026-12-19 10:00:00');
        $this->post(route('admin.attendance.clock.action'), [
            'employee_id' => $employee->id,
            'action' => 'paid_break',
        ])->assertRedirect(route('admin.attendance.clock'));

        $this->get(route('admin.attendance.clock'))
            ->assertOk()
            ->assertSee('On Break (Paid)')
            ->assertSee('End Break')
            ->assertDontSee('Check Out');

        // Direct checkout while on break is blocked with 422
        $this->postJson(route('admin.attendance.clock.action'), [
            'employee_id' => $employee->id,
            'action' => 'checkout',
        ])->assertStatus(422)
            ->assertJsonPath('message', 'End the active break before checking out.');

        // End paid break
        $this->atDenver('2026-12-19 10:15:00');
        $this->post(route('admin.attendance.clock.action'), [
            'employee_id' => $employee->id,
            'action' => 'end_break',
        ])->assertRedirect(route('admin.attendance.clock'));

        // Check out at 17:00 -> full 8.00 hours worked (paid break included)
        $this->atDenver('2026-12-19 17:00:00');
        $this->post(route('admin.attendance.clock.action'), [
            'employee_id' => $employee->id,
            'action' => 'checkout',
        ])->assertRedirect(route('admin.attendance.clock'));

        $attendance = Attendance::where('employee_id', $employee->id)->first();
        $this->assertEquals(8.0, (float) $attendance->working_hours);
        $this->assertEquals(0.0, (float) $attendance->total_break_hours);

        $this->get(route('admin.attendance.clock'))
            ->assertOk()
            ->assertSee('Clocked Out')
            ->assertSee('Start Another Shift');
    }

    public function test_unpaid_break_is_deducted_and_second_shift_works(): void
    {
        $employee = $this->employee(['name' => 'Samira Patel']);

        $this->atDenver('2026-12-19 09:00:00');
        $this->post(route('admin.attendance.clock.action'), ['employee_id' => $employee->id, 'action' => 'checkin'])->assertRedirect();

        $this->atDenver('2026-12-19 12:00:00');
        $this->post(route('admin.attendance.clock.action'), ['employee_id' => $employee->id, 'action' => 'unpaid_break'])->assertRedirect();

        $this->atDenver('2026-12-19 12:30:00');
        $this->post(route('admin.attendance.clock.action'), ['employee_id' => $employee->id, 'action' => 'end_break'])->assertRedirect();

        $this->atDenver('2026-12-19 15:00:00');
        $this->post(route('admin.attendance.clock.action'), ['employee_id' => $employee->id, 'action' => 'checkout'])->assertRedirect();

        $attendance = Attendance::where('employee_id', $employee->id)->first();
        $this->assertEquals(5.5, (float) $attendance->working_hours);
        $this->assertEquals(0.5, (float) $attendance->total_break_hours);

        // Start a second shift on the same day (16:00 -> 18:00)
        $this->atDenver('2026-12-19 16:00:00');
        $this->post(route('admin.attendance.clock.action'), ['employee_id' => $employee->id, 'action' => 'checkin'])->assertRedirect();

        $this->atDenver('2026-12-19 18:00:00');
        $this->post(route('admin.attendance.clock.action'), ['employee_id' => $employee->id, 'action' => 'checkout'])->assertRedirect();

        $this->assertEquals(7.5, (float) $attendance->fresh()->working_hours);
    }

    public function test_square_push_422_and_failure_handling_on_time_clock(): void
    {
        config(['hr.square.push_timecards' => true]);
        $employee = $this->employee(['name' => 'Jordan Lee', 'square_team_member_id' => 'TM-1']);

        // 1) Open Square timecard blocks check-in with 422
        $this->square->reply(['timecards' => [[
            'id' => 'TC-OPEN',
            'location_id' => 'LOC-1',
            'team_member_id' => 'TM-1',
            'start_at' => '2026-12-19T08:00:00-07:00',
            'status' => 'OPEN',
        ]]]);

        $this->atDenver('2026-12-19 09:00:00');
        $this->postJson(route('admin.attendance.clock.action'), [
            'employee_id' => $employee->id,
            'action' => 'checkin',
        ])->assertStatus(422);

        $this->assertSame(0, Attendance::where('employee_id', $employee->id)->count());

        // 2) Square error keeps local check-in and shows Not synced + Retry
        $this->square->reply(['errors' => [['category' => 'AUTHENTICATION_ERROR', 'code' => 'FORBIDDEN']]], 403);

        $this->post(route('admin.attendance.clock.action'), [
            'employee_id' => $employee->id,
            'action' => 'checkin',
        ])->assertRedirect(route('admin.attendance.clock'))
            ->assertSessionHas('warning');

        $attendance = Attendance::where('employee_id', $employee->id)->first();
        $this->assertNotNull($attendance);
        $this->assertSame('failed', $attendance->square_push_status);

        $this->get(route('admin.attendance.clock'))
            ->assertOk()
            ->assertSee('Not synced')
            ->assertSee('Retry');

        // 3) Retry succeeds and marks Synced
        $this->square->reply(['timecards' => []]);
        $this->square->reply(['team_member_wages' => []]);
        $this->square->reply(['timecard' => [
            'id' => 'TC-SYNCED-1',
            'location_id' => 'LOC-1',
            'team_member_id' => 'TM-1',
            'start_at' => '2026-12-19T09:00:00-07:00',
            'status' => 'OPEN',
            'version' => 1,
        ]]);

        $this->post(route('admin.attendance.retry-square-push', $attendance->id))->assertRedirect();
        $this->assertSame('synced', $attendance->fresh()->square_push_status);
        $this->assertSame(1, SquareTimecard::where('square_timecard_id', 'TC-SYNCED-1')->count());
    }
}
