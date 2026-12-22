<?php

namespace Tests\Feature\Hr;

use App\Models\Attendance;
use App\Models\SquareTimecard;
use App\Services\Hr\AttendanceHoursCalculator;
use App\Services\Hr\SquareHrClient;
use App\Services\Hr\SquareTimecardPusher;
use App\Services\Hr\SquareTimecardSync;
use Carbon\CarbonImmutable;
use Square\Types\Timecard;

class ProductionReadinessTest extends HrTestCase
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

    public function test_overnight_shift_checkout_via_time_clock_closes_yesterdays_shift(): void
    {
        $employee = $this->employee(['name' => 'Night Shift']);

        // Check in at 10:00 PM yesterday
        $this->atDenver('2026-12-20 22:00:00');
        $this->post(route('admin.attendance.clock.action'), [
            'employee_id' => $employee->id,
            'action' => 'checkin',
        ])->assertRedirect(route('admin.attendance.clock'));

        // Check out at 6:00 AM today -> should close 2026-12-20 row with 8.00 hours
        $this->atDenver('2026-12-21 06:00:00');
        $this->post(route('admin.attendance.clock.action'), [
            'employee_id' => $employee->id,
            'action' => 'checkout',
        ])->assertRedirect(route('admin.attendance.clock'));

        $yesterday = Attendance::where('employee_id', $employee->id)
            ->whereDate('attendance_date', '2026-12-20')
            ->firstOrFail();

        $this->assertEquals(8.0, (float) $yesterday->working_hours);
        $this->assertSame('06:00:00', $yesterday->check_out);
        $this->assertSame(0, Attendance::where('employee_id', $employee->id)->whereDate('attendance_date', '2026-12-21')->count());
    }

    public function test_legacy_attendance_store_blocks_checkout_while_on_active_break(): void
    {
        $employee = $this->employee();

        $this->atDenver('2026-12-21 09:00:00');
        $this->postJson(route('admin.attendance.store'), [
            'employee_id' => $employee->id,
            'attendance_date' => '2026-12-21',
            'action' => 'checkin',
        ])->assertOk();

        $this->atDenver('2026-12-21 11:00:00');
        $this->postJson(route('admin.attendance.store'), [
            'employee_id' => $employee->id,
            'attendance_date' => '2026-12-21',
            'action' => 'break',
        ])->assertOk();

        $this->atDenver('2026-12-21 11:15:00');
        $this->postJson(route('admin.attendance.store'), [
            'employee_id' => $employee->id,
            'attendance_date' => '2026-12-21',
            'action' => 'checkout',
        ])->assertStatus(422)
          ->assertJsonPath('message', 'End the active break before checking out.');
    }

    public function test_unsigned_square_webhook_is_rejected_when_allow_production_is_true_and_key_empty(): void
    {
        config([
            'services.square.webhook_signature_key' => '',
            'hr.square.allow_production' => true,
        ]);

        $this->postJson(route('square.webhook'), [
            'event_id' => 'evt-unsigned-1',
            'type' => 'labor.timecard.updated',
            'data' => ['object' => ['timecard' => ['id' => 'TC-1']]],
        ])->assertStatus(503);

        $this->assertDatabaseMissing('square_webhook_events', ['event_id' => 'evt-unsigned-1']);
    }

    public function test_pusher_refreshes_version_and_retries_once_on_409_conflict(): void
    {
        $employee = $this->employee(['square_team_member_id' => 'TM-409']);
        $attendance = Attendance::create([
            'employee_id' => $employee->id,
            'attendance_date' => '2026-12-21',
            'attendance' => 'Present',
            'entries' => [
                ['type' => 'checkin', 'time' => '09:00:00', 'date' => '2026-12-21'],
                ['type' => 'checkout', 'time' => '17:00:00', 'date' => '2026-12-21'],
            ],
        ]);

        $local = SquareTimecard::create([
            'square_timecard_id' => 'TC-409',
            'employee_id' => $employee->id,
            'attendance_id' => $attendance->id,
            'square_team_member_id' => 'TM-409',
            'square_location_id' => 'LOC-1',
            'attendance_date' => '2026-12-21',
            'status' => 'OPEN',
            'start_at' => CarbonImmutable::parse('2026-12-21 09:00:00', 'America/Denver')->utc(),
            'square_version' => 1,
        ]);

        // 1. teamMemberWages list -> empty (uses fallbackWage)
        $this->square->reply(['team_member_wages' => []]);
        // 2. First updateTimecard -> 409 conflict
        $this->square->reply(['errors' => [['category' => 'INVALID_REQUEST_ERROR', 'code' => 'CONFLICT']]], 409);
        // 3. retrieveTimecard -> version 2
        $this->square->reply(['timecard' => [
            'id' => 'TC-409',
            'location_id' => 'LOC-1',
            'team_member_id' => 'TM-409',
            'start_at' => '2026-12-21T09:00:00-07:00',
            'version' => 2,
        ]]);
        // 4. teamMemberWages list on retry -> empty
        $this->square->reply(['team_member_wages' => []]);
        // 5. Retry updateTimecard -> 200 OK with version 3
        $this->square->reply(['timecard' => [
            'id' => 'TC-409',
            'location_id' => 'LOC-1',
            'team_member_id' => 'TM-409',
            'status' => 'CLOSED',
            'start_at' => '2026-12-21T09:00:00-07:00',
            'end_at' => '2026-12-21T17:00:00-07:00',
            'version' => 3,
        ]]);

        app(SquareTimecardPusher::class)->pushUpdate($employee, $attendance);

        $this->assertSame(3, $local->fresh()->square_version);
        $this->assertSame('synced', $attendance->fresh()->square_push_status);
        $this->assertCount(5, $this->square->requests);
    }

    public function test_manual_update_and_keep_manual_conflict_resolution_push_to_square(): void
    {
        config(['hr.square.push_timecards' => true]);

        $employee = $this->employee(['square_team_member_id' => 'TM-MAN-1']);
        $attendance = Attendance::create([
            'employee_id' => $employee->id,
            'attendance_date' => '2026-12-21',
            'attendance' => 'Present',
            'check_in' => '09:00:00',
            'check_out' => '17:00:00',
            'entries' => [
                ['type' => 'checkin', 'time' => '09:00:00', 'date' => '2026-12-21'],
                ['type' => 'checkout', 'time' => '17:00:00', 'date' => '2026-12-21'],
            ],
        ]);

        SquareTimecard::create([
            'square_timecard_id' => 'TC-MAN-1',
            'employee_id' => $employee->id,
            'attendance_id' => $attendance->id,
            'square_team_member_id' => 'TM-MAN-1',
            'square_location_id' => 'LOC-1',
            'attendance_date' => '2026-12-21',
            'status' => 'CLOSED',
            'start_at' => CarbonImmutable::parse('2026-12-21 09:00:00', 'America/Denver')->utc(),
            'end_at' => CarbonImmutable::parse('2026-12-21 17:00:00', 'America/Denver')->utc(),
            'square_version' => 1,
        ]);

        // update() pushes to Square
        $this->square->reply(['team_member_wages' => []]);
        $this->square->reply(['timecard' => [
            'id' => 'TC-MAN-1',
            'location_id' => 'LOC-1',
            'team_member_id' => 'TM-MAN-1',
            'status' => 'CLOSED',
            'start_at' => '2026-12-21T08:30:00-07:00',
            'end_at' => '2026-12-21T17:30:00-07:00',
            'version' => 2,
        ]]);

        $this->put(route('admin.attendance.update', $attendance->id), [
            'attendance' => 'Present',
            'check_in' => '08:30',
            'check_out' => '17:30',
        ])->assertRedirect();

        $this->assertSame('synced', $attendance->fresh()->square_push_status);
        $this->assertSame(2, SquareTimecard::where('square_timecard_id', 'TC-MAN-1')->value('square_version'));

        // resolveSquareConflict('keep_manual') pushes to Square
        $attendance->forceFill(['square_conflict_at' => now()])->save();
        $this->square->reply(['team_member_wages' => []]);
        $this->square->reply(['timecard' => [
            'id' => 'TC-MAN-1',
            'location_id' => 'LOC-1',
            'team_member_id' => 'TM-MAN-1',
            'status' => 'CLOSED',
            'start_at' => '2026-12-21T08:30:00-07:00',
            'end_at' => '2026-12-21T17:30:00-07:00',
            'version' => 3,
        ]]);

        $this->post(route('admin.attendance.resolve-square-conflict', $attendance->id), [
            'action' => 'keep_manual',
        ])->assertRedirect();

        $this->assertNull($attendance->fresh()->square_conflict_at);
        $this->assertSame(3, SquareTimecard::where('square_timecard_id', 'TC-MAN-1')->value('square_version'));
    }

    public function test_paid_breaks_are_preserved_in_sync_and_manual_correction_and_count_as_worked_hours(): void
    {
        $employee = $this->employee(['square_team_member_id' => 'TM-PB-1']);

        $sync = app(SquareTimecardSync::class);
        $sync->syncSingleTimecard(Timecard::fromJson(json_encode([
            'id' => 'TC-PB-1',
            'location_id' => 'LOC-1',
            'team_member_id' => 'TM-PB-1',
            'status' => 'CLOSED',
            'start_at' => '2026-12-21T09:00:00-07:00',
            'end_at' => '2026-12-21T17:00:00-07:00',
            'version' => 1,
            'breaks' => [[
                'id' => 'BRK-1',
                'break_type_id' => 'BT-PAID',
                'name' => 'Paid Break',
                'expected_duration' => 'PT15M',
                'is_paid' => true,
                'start_at' => '2026-12-21T11:00:00-07:00',
                'end_at' => '2026-12-21T11:15:00-07:00',
            ]],
        ])));

        $attendance = Attendance::where('employee_id', $employee->id)->firstOrFail();
        $breakEntry = collect($attendance->entries)->firstWhere('type', 'break');

        $this->assertNotNull($breakEntry);
        $this->assertTrue($breakEntry['is_paid']);
        $this->assertEquals(8.0, (float) $attendance->working_hours);

        // Manual correction preserves paid break flag and worked hours
        $calc = app(AttendanceHoursCalculator::class);
        $corrected = $calc->correctedEntries($attendance, '09:00:00', '18:00:00', false);
        $correctedBreak = collect($corrected)->firstWhere('type', 'break');
        $this->assertNotNull($correctedBreak);
        $this->assertTrue($correctedBreak['is_paid']);

        $attendance->entries = $corrected;
        $calc->applyHours($attendance);
        $this->assertEquals(9.0, (float) $attendance->working_hours);
    }
}
