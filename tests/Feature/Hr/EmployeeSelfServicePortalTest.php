<?php

namespace Tests\Feature\Hr;

use App\Models\Attendance;
use App\Models\Employee;
use App\Models\Leave;
use App\Models\Payroll;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class EmployeeSelfServicePortalTest extends TestCase
{
    use DatabaseTransactions;

    private function makeEmployeeWithUser(array $employeeAttrs = []): array
    {
        $id = uniqid();
        $user = User::create([
            'name' => 'Emp User '.$id,
            'email' => "emp-{$id}@example.test",
            'password' => Hash::make('password123'),
            'role' => 'employee',
        ]);

        $employee = Employee::create($employeeAttrs + [
            'user_id' => $user->id,
            'employee_id' => 'EMP-'.$id,
            'name' => 'Employee '.$id,
            'email' => $user->email,
            'cnic' => $id,
            'total_leaves' => '40',
            'used_leaves' => '8',
            'remaining_leaves' => '32',
        ]);

        return [$user, $employee];
    }

    public function test_employee_login_redirects_to_employee_dashboard_and_blocks_admin_area(): void
    {
        [$user] = $this->makeEmployeeWithUser();

        $response = $this->post('/login', [
            'email' => $user->email,
            'password' => 'password123',
        ]);

        $response->assertRedirect(route('employee.dashboard'));

        $this->actingAs($user)
            ->get(route('admin.dashboard'))
            ->assertRedirect('/dashboard');
    }

    public function test_customer_and_unlinked_or_resigned_employees_are_blocked_from_employee_portal(): void
    {
        $id = uniqid();
        $customer = User::create([
            'name' => 'Customer',
            'email' => "cust-{$id}@example.test",
            'password' => Hash::make('password123'),
            'role' => 'user',
        ]);

        $unlinkedEmployeeUser = User::create([
            'name' => 'Unlinked Emp',
            'email' => "unlinked-{$id}@example.test",
            'password' => Hash::make('password123'),
            'role' => 'employee',
        ]);

        [$resignedUser] = $this->makeEmployeeWithUser(['is_resigned' => 1]);

        $this->actingAs($customer)->get(route('employee.dashboard'))->assertForbidden();
        $this->actingAs($unlinkedEmployeeUser)->get(route('employee.dashboard'))->assertForbidden();
        $this->actingAs($resignedUser)->get(route('employee.dashboard'))->assertForbidden();
    }

    public function test_employee_dashboard_renders_with_no_cache_headers(): void
    {
        [$user, $employee] = $this->makeEmployeeWithUser();

        $response = $this->actingAs($user)->get(route('employee.dashboard'));

        $response->assertOk();
        $response->assertSee($employee->name);
        $this->assertStringContainsString('no-store', (string) $response->headers->get('Cache-Control'));
        $this->assertSame('no-cache', $response->headers->get('X-LiteSpeed-Cache-Control'));
    }

    public function test_employee_payroll_list_hides_pending_and_cancelled_and_blocks_other_employees_slips(): void
    {
        [$userA, $empA] = $this->makeEmployeeWithUser();
        [$userB, $empB] = $this->makeEmployeeWithUser();

        $paidA = Payroll::create([
            'payroll_number' => 'PAY-PAID-'.uniqid(),
            'employee_id' => $empA->id,
            'pay_period_start' => '2026-11-01',
            'pay_period_end' => '2026-11-30',
            'pay_month' => '2026-11',
            'payment_date' => '2026-12-01',
            'gross_salary' => 1000,
            'net_salary' => 900,
            'payment_status' => 'Paid',
        ]);

        $pendingA = Payroll::create([
            'payroll_number' => 'PAY-PEND-'.uniqid(),
            'employee_id' => $empA->id,
            'pay_period_start' => '2026-12-01',
            'pay_period_end' => '2026-12-31',
            'pay_month' => '2026-12',
            'gross_salary' => 1200,
            'net_salary' => 1100,
            'payment_status' => 'Pending',
        ]);

        $cancelledA = Payroll::create([
            'payroll_number' => 'PAY-CANC-'.uniqid(),
            'employee_id' => $empA->id,
            'pay_period_start' => '2026-10-01',
            'pay_period_end' => '2026-10-31',
            'pay_month' => '2026-10',
            'gross_salary' => 800,
            'net_salary' => 750,
            'payment_status' => 'Cancelled',
        ]);

        $paidB = Payroll::create([
            'payroll_number' => 'PAY-B-'.uniqid(),
            'employee_id' => $empB->id,
            'pay_period_start' => '2026-11-01',
            'pay_period_end' => '2026-11-30',
            'pay_month' => '2026-11',
            'payment_date' => '2026-12-01',
            'gross_salary' => 1500,
            'net_salary' => 1400,
            'payment_status' => 'Paid',
        ]);

        $this->actingAs($userA)
            ->get(route('employee.payroll'))
            ->assertOk()
            ->assertSee($paidA->payroll_number)
            ->assertDontSee($pendingA->payroll_number)
            ->assertDontSee($cancelledA->payroll_number);

        $this->actingAs($userA)
            ->get(route('employee.payroll.slip', $paidA))
            ->assertOk();

        $this->actingAs($userA)
            ->get(route('employee.payroll.slip', $pendingA))
            ->assertForbidden();

        $this->actingAs($userA)
            ->get(route('employee.payroll.slip', $paidB))
            ->assertForbidden();
    }

    public function test_employee_time_clock_ignores_spoofed_employee_id(): void
    {
        [$userA, $empA] = $this->makeEmployeeWithUser(['square_team_member_id' => null]);
        [, $empB] = $this->makeEmployeeWithUser(['square_team_member_id' => null]);

        $response = $this->actingAs($userA)
            ->post(route('employee.clock.action'), [
                'employee_id' => $empB->id,
                'action' => 'checkin',
            ]);

        $response->assertRedirect(route('employee.clock'));

        $this->assertTrue(Attendance::where('employee_id', $empA->id)->exists());
        $this->assertFalse(Attendance::where('employee_id', $empB->id)->exists());

        $this->actingAs($userA)
            ->get(route('employee.clock'))
            ->assertOk()
            ->assertSee('Timecard saved locally (account not linked to Square).');
    }

    public function test_employee_leave_submission_forces_own_employee_and_pending_status(): void
    {
        [$userA, $empA] = $this->makeEmployeeWithUser();
        [, $empB] = $this->makeEmployeeWithUser();

        $this->actingAs($userA)
            ->post(route('employee.leaves.store'), [
                'employee_id' => $empB->id,
                'status' => 'approved',
                'type' => 'paid',
                'start_date' => '2026-12-30',
                'end_date' => '2026-12-30',
                'hours' => 8,
                'notes' => 'Doctor appointment',
            ])
            ->assertRedirect(route('employee.leaves'));

        $leave = Leave::where('notes', 'Doctor appointment')->firstOrFail();
        $this->assertSame($empA->id, $leave->employee_id);
        $this->assertSame('pending', $leave->status);
    }

    public function test_admin_can_create_and_unlink_employee_login_account_but_cannot_link_admin(): void
    {
        $id = uniqid();
        $admin = User::create([
            'name' => 'Admin',
            'email' => "admin-{$id}@example.test",
            'password' => Hash::make('password123'),
            'role' => 'admin',
        ]);

        $employee = Employee::create([
            'employee_id' => 'EMP-'.$id,
            'name' => 'New Hire',
            'email' => "newhire-{$id}@example.test",
            'cnic' => $id,
        ]);

        // Reject admin email
        $this->actingAs($admin)
            ->post(route('admin.employees.login-account.store', $employee), [
                'email' => $admin->email,
            ])
            ->assertSessionHasErrors('email');

        // Create employee login
        $this->actingAs($admin)
            ->post(route('admin.employees.login-account.store', $employee), [
                'email' => $employee->email,
                'password' => 'secret1234',
            ])
            ->assertRedirect(route('admin.employees.show', $employee));

        $employee->refresh();
        $this->assertNotNull($employee->user_id);
        $this->assertSame('employee', $employee->user->role);

        // Unlink
        $this->actingAs($admin)
            ->delete(route('admin.employees.login-account.destroy', $employee))
            ->assertRedirect(route('admin.employees.show', $employee));

        $this->assertNull($employee->refresh()->user_id);
    }
}
