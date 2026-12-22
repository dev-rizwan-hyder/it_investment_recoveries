<?php

namespace Tests\Feature\Hr;

use App\Jobs\SyncSquareTimecardWebhookJob;
use App\Models\Attendance;
use App\Models\SquareTimecard;
use App\Services\Hr\SquareHrClient;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Queue;

class SquareTimecardSyncTest extends HrTestCase
{
    private const WEBHOOK_URL = 'https://shop.example.test/api/square/webhook';

    private FakeSquareHttp $square;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.square.environment' => 'sandbox',
            'services.square.token' => 'test-token',
            'services.square.location_id' => 'LOC-1',
            'services.square.webhook_signature_key' => 'secret-key',
            'services.square.webhook_notification_url' => self::WEBHOOK_URL,
            'hr.square.push_timecards' => false,
        ]);

        $this->square = new FakeSquareHttp;
        $this->app->instance(SquareHrClient::class, new SquareHrClient($this->square));
    }

    private function timecard(string $id, string $teamMemberId, string $startAt, ?string $endAt, array $extra = []): array
    {
        return array_filter($extra + [
            'id' => $id,
            'location_id' => 'LOC-1',
            'team_member_id' => $teamMemberId,
            'timezone' => 'America/Denver',
            'start_at' => $startAt,
            'end_at' => $endAt,
            'status' => $endAt ? 'CLOSED' : 'OPEN',
            'version' => 1,
            'wage' => [
                'title' => 'Technician',
                'hourly_rate' => ['amount' => 2500, 'currency' => 'USD'],
            ],
        ], fn ($v) => $v !== null);
    }

    private function runSync(array $options = []): string
    {
        Artisan::call('hr:square-sync-timecards', $options);

        return Artisan::output();
    }

    private function sendWebhook(array $payload, string $key = 'secret-key')
    {
        $body = json_encode($payload);
        $sig = base64_encode(hash_hmac('sha256', self::WEBHOOK_URL.$body, $key, true));

        return $this->call('POST', '/api/square/webhook', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_SQUARE_HMACSHA256_SIGNATURE' => $sig,
        ], $body);
    }

    public function test_importing_same_timecard_twice_is_idempotent(): void
    {
        $employee = $this->employee(['square_team_member_id' => 'TM-1']);
        $tc = $this->timecard('TC-1', 'TM-1', '2026-12-18T09:00:00-07:00', '2026-12-18T17:00:00-07:00');

        $this->square->reply(['timecards' => [$tc]]);
        $first = $this->runSync(['--from' => '2026-12-18', '--to' => '2026-12-18']);

        $this->assertStringContainsString('created 1', $first);
        $attendance = Attendance::where('employee_id', $employee->id)->whereDate('attendance_date', '2026-12-18')->first();
        $this->assertNotNull($attendance);
        $this->assertSame('square', $attendance->source);
        $this->assertEquals(8.0, (float) $attendance->working_hours);

        $this->square->reply(['timecards' => [$tc]]);
        $second = $this->runSync(['--from' => '2026-12-18', '--to' => '2026-12-18']);

        $this->assertStringContainsString('unchanged 1', $second);
        $this->assertSame(1, Attendance::where('employee_id', $employee->id)->count());
        $this->assertSame(1, SquareTimecard::count());
    }

    public function test_overnight_shift_uses_denver_start_date_and_counts_hours(): void
    {
        $employee = $this->employee(['square_team_member_id' => 'TM-1']);
        $tc = $this->timecard('TC-NIGHT', 'TM-1', '2026-12-18T22:00:00-07:00', '2026-12-19T06:00:00-07:00');

        $this->square->reply(['timecards' => [$tc]]);
        $this->runSync(['--from' => '2026-12-18', '--to' => '2026-12-19']);

        $attendance = Attendance::where('employee_id', $employee->id)->whereDate('attendance_date', '2026-12-18')->first();
        $this->assertNotNull($attendance);
        $this->assertSame('22:00:00', $attendance->check_in);
        $this->assertSame('06:00:00', $attendance->check_out);
        $this->assertEquals(8.0, (float) $attendance->working_hours);
    }

    public function test_paid_breaks_count_as_work_and_unpaid_breaks_are_deducted(): void
    {
        $employee = $this->employee(['square_team_member_id' => 'TM-1']);
        $tc = $this->timecard('TC-BRK', 'TM-1', '2026-12-18T09:00:00-07:00', '2026-12-18T17:00:00-07:00', [
            'breaks' => [
                [
                    'id' => 'BRK-PAID',
                    'break_type_id' => 'BT-1',
                    'name' => 'Paid Rest',
                    'expected_duration' => 'PT15M',
                    'is_paid' => true,
                    'start_at' => '2026-12-18T11:00:00-07:00',
                    'end_at' => '2026-12-18T11:15:00-07:00',
                ],
                [
                    'id' => 'BRK-UNPAID',
                    'break_type_id' => 'BT-2',
                    'name' => 'Unpaid Lunch',
                    'expected_duration' => 'PT30M',
                    'is_paid' => false,
                    'start_at' => '2026-12-18T13:00:00-07:00',
                    'end_at' => '2026-12-18T13:30:00-07:00',
                ],
            ],
        ]);

        $this->square->reply(['timecards' => [$tc]]);
        $this->runSync(['--from' => '2026-12-18', '--to' => '2026-12-18']);

        $attendance = Attendance::where('employee_id', $employee->id)->first();
        $this->assertEquals(7.5, (float) $attendance->working_hours);
        $this->assertEquals(0.5, (float) $attendance->total_break_hours);
        $this->assertEquals(8.0, (float) $attendance->stay_hours);
    }

    public function test_two_shifts_on_same_day_combine_into_one_attendance_record(): void
    {
        $employee = $this->employee(['square_team_member_id' => 'TM-1']);
        $morning = $this->timecard('TC-AM', 'TM-1', '2026-12-18T08:00:00-07:00', '2026-12-18T12:00:00-07:00');
        $afternoon = $this->timecard('TC-PM', 'TM-1', '2026-12-18T13:00:00-07:00', '2026-12-18T17:00:00-07:00');

        $this->square->reply(['timecards' => [$morning, $afternoon]]);
        $this->runSync(['--from' => '2026-12-18', '--to' => '2026-12-18']);

        $this->assertSame(2, SquareTimecard::where('employee_id', $employee->id)->count());
        $attendance = Attendance::where('employee_id', $employee->id)->whereDate('attendance_date', '2026-12-18')->first();
        $this->assertSame('08:00:00', $attendance->check_in);
        $this->assertSame('17:00:00', $attendance->check_out);
        $this->assertEquals(8.0, (float) $attendance->working_hours);
    }

    public function test_open_timecard_and_unlinked_member_are_handled(): void
    {
        $employee = $this->employee(['square_team_member_id' => 'TM-1']);
        $open = $this->timecard('TC-OPEN', 'TM-1', '2026-12-18T09:00:00-07:00', null);
        $unlinked = $this->timecard('TC-UNK', 'TM-NOPE', '2026-12-18T09:00:00-07:00', '2026-12-18T17:00:00-07:00');

        $this->square->reply(['timecards' => [$open, $unlinked]]);
        $output = $this->runSync(['--from' => '2026-12-18', '--to' => '2026-12-18']);

        $this->assertStringContainsString('open 1', $output);
        $this->assertStringContainsString('skipped unlinked 1', $output);
        $this->assertStringContainsString('TM-NOPE', $output);

        $attendance = Attendance::where('employee_id', $employee->id)->first();
        $this->assertSame('09:00:00', $attendance->check_in);
        $this->assertNull($attendance->check_out);
        $this->assertNull($attendance->working_hours);
    }

    public function test_manual_correction_conflict_is_flagged_and_can_be_resolved(): void
    {
        $employee = $this->employee(['square_team_member_id' => 'TM-1']);
        $tc1 = $this->timecard('TC-1', 'TM-1', '2026-12-18T09:00:00-07:00', '2026-12-18T17:00:00-07:00');

        $this->square->reply(['timecards' => [$tc1]]);
        $this->runSync(['--from' => '2026-12-18', '--to' => '2026-12-18']);

        $attendance = Attendance::where('employee_id', $employee->id)->first();

        // Admin manually corrects check_out to 17:30
        $this->put(route('admin.attendance.update', $attendance->id), [
            'attendance' => 'Present',
            'check_in' => '09:00',
            'check_out' => '17:30',
        ])->assertRedirect();

        $attendance->refresh();
        $this->assertNotNull($attendance->manually_edited_at);
        $this->assertEquals(8.5, (float) $attendance->working_hours);

        // Square sends an update -> must NOT overwrite manual edit, flags conflict
        $tc2 = $this->timecard('TC-1', 'TM-1', '2026-12-18T09:00:00-07:00', '2026-12-18T16:30:00-07:00', ['version' => 2]);
        $this->square->reply(['timecards' => [$tc2]]);
        $output = $this->runSync(['--from' => '2026-12-18', '--to' => '2026-12-18']);

        $this->assertStringContainsString('conflicts 1', $output);
        $attendance->refresh();
        $this->assertNotNull($attendance->square_conflict_at);
        $this->assertEquals(8.5, (float) $attendance->working_hours);

        // Attendance list shows Square badge and conflict warning
        $this->get(route('admin.attendance.list', ['date' => '2026-12-18']))
            ->assertOk()
            ->assertSee('Square')
            ->assertSee('Square conflict: manual edit kept');

        // Resolve by keeping manual
        $this->post(route('admin.attendance.resolve-square-conflict', $attendance->id), [
            'action' => 'keep_manual',
        ])->assertRedirect();
        $this->assertNull($attendance->fresh()->square_conflict_at);
        $this->assertEquals(8.5, (float) $attendance->fresh()->working_hours);

        // Resolve by using Square
        $this->post(route('admin.attendance.resolve-square-conflict', $attendance->id), [
            'action' => 'use_square',
        ])->assertRedirect();
        $attendance->refresh();
        $this->assertNull($attendance->manually_edited_at);
        $this->assertEquals(7.5, (float) $attendance->working_hours);
    }

    public function test_webhook_verifies_signature_queues_job_and_ignores_duplicates(): void
    {
        Queue::fake();

        $payload = [
            'event_id' => 'evt-100',
            'type' => 'labor.timecard.updated',
            'data' => ['object' => ['timecard' => ['id' => 'TC-1']]],
        ];

        $this->sendWebhook($payload, 'wrong-key')->assertStatus(401);
        Queue::assertNothingPushed();

        $this->sendWebhook($payload)->assertOk()->assertJson(['status' => 'queued']);
        Queue::assertPushed(SyncSquareTimecardWebhookJob::class, 1);

        $this->sendWebhook($payload)->assertOk()->assertJson(['status' => 'duplicate']);
        Queue::assertPushed(SyncSquareTimecardWebhookJob::class, 1);
    }

    public function test_webhook_job_syncs_and_deletes_timecard(): void
    {
        $employee = $this->employee(['square_team_member_id' => 'TM-1']);
        $tc = $this->timecard('TC-W1', 'TM-1', '2026-12-18T09:00:00-07:00', '2026-12-18T17:00:00-07:00');

        $this->square->reply(['timecard' => $tc]);
        $this->sendWebhook([
            'event_id' => 'evt-201',
            'type' => 'labor.timecard.created',
            'data' => ['object' => ['timecard' => ['id' => 'TC-W1']]],
        ])->assertOk();

        $this->assertSame(1, SquareTimecard::where('square_timecard_id', 'TC-W1')->count());
        $this->assertEquals(8.0, (float) Attendance::where('employee_id', $employee->id)->first()->working_hours);

        $this->sendWebhook([
            'event_id' => 'evt-202',
            'type' => 'labor.timecard.deleted',
            'data' => ['object' => ['timecard' => ['id' => 'TC-W1']]],
        ])->assertOk();

        $this->assertNull(SquareTimecard::where('square_timecard_id', 'TC-W1')->first());
        $this->assertNull(Attendance::where('employee_id', $employee->id)->first());
    }

    public function test_seed_sandbox_refuses_production_and_seeds_sandbox(): void
    {
        config([
            'services.square.environment' => 'production',
            'hr.square.allow_production' => true,
        ]);

        $exitCode = Artisan::call('hr:square-seed-sandbox');
        $this->assertSame(1, $exitCode);
        $this->assertCount(0, $this->square->requests);

        config(['services.square.environment' => 'sandbox']);
        $this->square->reply(['break_types' => [
            ['id' => 'BT-P', 'location_id' => 'LOC-1', 'break_name' => 'Paid Rest', 'expected_duration' => 'PT10M', 'is_paid' => true],
            ['id' => 'BT-U', 'location_id' => 'LOC-1', 'break_name' => 'Unpaid Lunch', 'expected_duration' => 'PT30M', 'is_paid' => false],
        ]]);
        $this->square->reply(['team_member' => ['id' => 'TM-SEED-1', 'given_name' => 'Alex', 'family_name' => 'Rivera']]);
        $this->square->reply(['team_member' => ['id' => 'TM-SEED-2', 'given_name' => 'Samira', 'family_name' => 'Patel']]);
        for ($i = 0; $i < 11; $i++) {
            $this->square->reply(['timecard' => [
                'id' => "TC-SEED-{$i}",
                'location_id' => 'LOC-1',
                'team_member_id' => 'TM-SEED-1',
                'start_at' => '2026-12-18T09:00:00-07:00',
            ]]);
        }

        $exitCode = Artisan::call('hr:square-seed-sandbox');
        $this->assertSame(0, $exitCode);
        $this->assertStringContainsString('Seeded Square sandbox location LOC-1: 2 team members, 11 timecards.', Artisan::output());
    }

    public function test_admin_can_sync_square_timecards_from_attendance_list_route(): void
    {
        $employee = $this->employee(['square_team_member_id' => 'TM-SYNC-1']);
        $this->square->reply(['timecards' => [[
            'id' => 'TC-WEB-1',
            'location_id' => 'LOC-1',
            'team_member_id' => 'TM-SYNC-1',
            'status' => 'CLOSED',
            'start_at' => now('America/Denver')->setTime(9, 0)->toRfc3339String(),
            'end_at' => now('America/Denver')->setTime(17, 0)->toRfc3339String(),
            'version' => 1,
        ]]]);

        $this->from(route('admin.attendance.list'))
            ->post(route('admin.attendance.sync-square'))
            ->assertRedirect(route('admin.attendance.list'))
            ->assertSessionHas('success', 'Synced from Square: 1 created, 0 updated, 0 unchanged.');

        $this->assertDatabaseHas('square_timecards', [
            'square_timecard_id' => 'TC-WEB-1',
            'employee_id' => $employee->id,
        ]);
    }
}
