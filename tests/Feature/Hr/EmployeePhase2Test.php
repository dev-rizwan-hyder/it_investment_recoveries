<?php

namespace Tests\Feature\Hr;

use App\Models\Attendance;
use App\Models\AttendanceCorrection;
use App\Models\Employee;
use App\Models\Policy;
use App\Models\PolicyAcknowledgment;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class EmployeePhase2Test extends TestCase
{
    use DatabaseTransactions;

    private function makeEmployeeWithUser(array $employeeAttrs = []): array
    {
        $id = uniqid();
        $user = User::create([
            'name' => 'Emp User '.$id,
            'email' => "emp-p2-{$id}@example.test",
            'password' => Hash::make('password123'),
            'role' => 'employee',
        ]);

        $employee = Employee::create($employeeAttrs + [
            'user_id' => $user->id,
            'employee_id' => 'EMP-P2-'.$id,
            'name' => 'Employee '.$id,
            'email' => $user->email,
            'cnic' => $id,
            'total_leaves' => '40',
            'used_leaves' => '8',
            'remaining_leaves' => '32',
        ]);

        return [$user, $employee];
    }

    private function makeAdmin(): User
    {
        $id = uniqid();

        return User::create([
            'name' => 'Admin '.$id,
            'email' => "admin-p2-{$id}@example.test",
            'password' => Hash::make('password123'),
            'role' => 'admin',
        ]);
    }

    public function test_employee_submits_correction_ignoring_spoofed_employee_id_and_forcing_pending(): void
    {
        [$userA, $empA] = $this->makeEmployeeWithUser();
        [, $empB] = $this->makeEmployeeWithUser();

        $this->actingAs($userA)
            ->post(route('employee.attendance.corrections.store'), [
                'employee_id' => $empB->id,
                'status' => 'approved',
                'attendance_date' => '2026-12-20',
                'requested_check_in' => '09:00',
                'requested_check_out' => '17:00',
                'reason' => 'Forgot to clock in',
            ])
            ->assertRedirect(route('employee.attendance'));

        $corr = AttendanceCorrection::where('reason', 'Forgot to clock in')->firstOrFail();
        $this->assertSame($empA->id, $corr->employee_id);
        $this->assertSame('pending', $corr->status);
    }

    public function test_admin_approves_correction_and_employee_cannot_access_admin_review_routes(): void
    {
        [$userA, $empA] = $this->makeEmployeeWithUser(['square_team_member_id' => null]);
        $admin = $this->makeAdmin();

        $corr = AttendanceCorrection::create([
            'employee_id' => $empA->id,
            'attendance_date' => '2026-12-18',
            'requested_check_in' => '09:00:00',
            'requested_check_out' => '17:00:00',
            'reason' => 'Missed punch',
            'status' => 'pending',
        ]);

        // Employee blocked from admin approve/reject
        $this->actingAs($userA)
            ->patch(route('admin.attendance.corrections.approve', $corr))
            ->assertRedirect('/dashboard');
        $this->actingAs($userA)
            ->patch(route('admin.attendance.corrections.reject', $corr))
            ->assertRedirect('/dashboard');

        // Admin approves
        $this->actingAs($admin)
            ->patch(route('admin.attendance.corrections.approve', $corr), [
                'admin_notes' => 'Verified with CCTV',
            ])
            ->assertRedirect();

        $corr->refresh();
        $this->assertSame('approved', $corr->status);
        $this->assertSame($admin->id, $corr->reviewed_by);
        $this->assertNotNull($corr->reviewed_at);
        $this->assertSame('Verified with CCTV', $corr->admin_notes);

        $attendance = Attendance::where('employee_id', $empA->id)
            ->whereDate('attendance_date', '2026-12-18')
            ->firstOrFail();

        $this->assertSame('Present', $attendance->attendance);
        $this->assertSame('09:00:00', $attendance->check_in);
        $this->assertSame('17:00:00', $attendance->check_out);
        $this->assertNotNull($attendance->manually_edited_at);
        $this->assertSame('8.00', $attendance->working_hours);
    }

    public function test_admin_rejects_correction_without_altering_attendance(): void
    {
        [, $empA] = $this->makeEmployeeWithUser();
        $admin = $this->makeAdmin();

        $corr = AttendanceCorrection::create([
            'employee_id' => $empA->id,
            'attendance_date' => '2026-12-19',
            'requested_check_in' => '08:00:00',
            'requested_check_out' => '16:00:00',
            'reason' => 'Invalid claim',
            'status' => 'pending',
        ]);

        $this->actingAs($admin)
            ->patch(route('admin.attendance.corrections.reject', $corr), [
                'admin_notes' => 'Not scheduled that day',
            ])
            ->assertRedirect();

        $corr->refresh();
        $this->assertSame('rejected', $corr->status);
        $this->assertSame($admin->id, $corr->reviewed_by);
        $this->assertSame('Not scheduled that day', $corr->admin_notes);
        $this->assertFalse(
            Attendance::where('employee_id', $empA->id)->whereDate('attendance_date', '2026-12-19')->exists()
        );
    }

    public function test_employee_policy_acknowledgment_is_idempotent(): void
    {
        [$userA, $empA] = $this->makeEmployeeWithUser();

        $policy = Policy::create([
            'policy_id' => 'POL-'.uniqid(),
            'type' => 'Company Policy',
            'name' => 'Safety Handbook',
            'purpose' => 'Keep the workplace safe.',
        ]);

        $this->actingAs($userA)->get(route('employee.policies.index'))->assertOk()->assertSee('Safety Handbook');
        $this->actingAs($userA)->get(route('employee.policies.show', $policy))->assertOk()->assertSee('Acknowledge Policy');

        $this->actingAs($userA)
            ->post(route('employee.policies.acknowledge', $policy))
            ->assertRedirect(route('employee.policies.show', $policy));

        $firstAck = PolicyAcknowledgment::where('policy_id', $policy->id)
            ->where('employee_id', $empA->id)
            ->firstOrFail();

        // Duplicate POST should stay idempotent
        $this->actingAs($userA)
            ->post(route('employee.policies.acknowledge', $policy))
            ->assertRedirect(route('employee.policies.show', $policy));

        $this->assertSame(
            1,
            PolicyAcknowledgment::where('policy_id', $policy->id)->where('employee_id', $empA->id)->count()
        );
        $this->assertNotNull($firstAck->acknowledged_at);
    }

    public function test_employee_profile_update_whitelists_fields_and_blocks_tampering(): void
    {
        [$userA, $empA] = $this->makeEmployeeWithUser([
            'mobile_number' => '111-111-1111',
            'total_leaves' => '40',
            'is_resigned' => 0,
            'square_team_member_id' => null,
        ]);

        $this->actingAs($userA)
            ->put(route('employee.profile.update'), [
                'mobile_number' => '303-555-9999',
                'emergency_contact_name' => 'Jane Doe',
                'emergency_contact_phone' => '303-555-0000',
                'emergency_contact_relation' => 'Spouse',
                // Disallowed tampering fields
                'total_leaves' => '999',
                'is_resigned' => 1,
                'user_id' => 99999,
                'square_team_member_id' => 'SPOOFED_SQ_ID',
            ])
            ->assertRedirect(route('employee.profile'));

        $empA->refresh();
        $this->assertSame('303-555-9999', $empA->mobile_number);
        $this->assertSame('Jane Doe', $empA->application_data['emergency_contact_name'] ?? null);
        $this->assertSame('40', (string) $empA->total_leaves);
        $this->assertFalse((bool) $empA->is_resigned);
        $this->assertSame($userA->id, $empA->user_id);
        $this->assertNull($empA->square_team_member_id);
    }
}
