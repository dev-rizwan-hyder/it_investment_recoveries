<?php

namespace Tests\Feature\Hr;

use App\Models\Attendance;
use App\Models\Employee;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class GeofenceTest extends TestCase
{
    use DatabaseTransactions;

    private function enableGeofence(): void
    {
        config([
            'hr.geofence.enabled' => true,
            'hr.geofence.label' => 'Denver HQ',
            'hr.geofence.latitude' => 39.7392,
            'hr.geofence.longitude' => -104.9903,
            'hr.geofence.radius_meters' => 150,
            'hr.geofence.check_actions' => ['checkin'],
        ]);
    }

    private function makeEmployeeWithUser(): array
    {
        $id = uniqid();
        $user = User::create([
            'name' => 'Geo Emp '.$id,
            'email' => "geo-{$id}@example.test",
            'password' => Hash::make('password123'),
            'role' => 'employee',
        ]);

        $employee = Employee::create([
            'user_id' => $user->id,
            'employee_id' => 'EMP-GEO-'.$id,
            'name' => 'Geo Employee '.$id,
            'email' => $user->email,
            'cnic' => $id,
            'square_team_member_id' => null,
        ]);

        return [$user, $employee];
    }

    public function test_checkin_allowed_within_radius_and_stores_audit_coordinates(): void
    {
        $this->enableGeofence();
        [$user, $employee] = $this->makeEmployeeWithUser();

        // ~45m north of Denver HQ
        $this->actingAs($user)
            ->post(route('employee.clock.action'), [
                'action' => 'checkin',
                'latitude' => 39.7396,
                'longitude' => -104.9903,
            ])
            ->assertRedirect(route('employee.clock'))
            ->assertSessionHas('success');

        $attendance = Attendance::where('employee_id', $employee->id)->firstOrFail();
        $this->assertNotNull($attendance->check_in_lat);
        $this->assertNotNull($attendance->check_in_lng);
        $this->assertNotNull($attendance->check_in_distance_meters);
        $this->assertLessThanOrEqual(150, (int) $attendance->check_in_distance_meters);
    }

    public function test_checkin_rejected_outside_radius(): void
    {
        $this->enableGeofence();
        [$user, $employee] = $this->makeEmployeeWithUser();

        // ~1.1km away from Denver HQ
        $this->actingAs($user)
            ->post(route('employee.clock.action'), [
                'action' => 'checkin',
                'latitude' => 39.7492,
                'longitude' => -104.9903,
            ])
            ->assertRedirect(route('employee.clock'))
            ->assertSessionHas('error', fn ($msg) => str_contains($msg, 'You must be within 150m of Denver HQ to checkin'));

        $this->assertFalse(Attendance::where('employee_id', $employee->id)->exists());
    }

    public function test_checkin_rejected_when_coordinates_missing_while_geofence_enabled(): void
    {
        $this->enableGeofence();
        [$user, $employee] = $this->makeEmployeeWithUser();

        $this->actingAs($user)
            ->post(route('employee.clock.action'), [
                'action' => 'checkin',
            ])
            ->assertSessionHasErrors(['latitude', 'longitude']);

        $this->assertFalse(Attendance::where('employee_id', $employee->id)->exists());
    }

    public function test_admin_time_clock_works_without_coordinates_when_geofence_enabled(): void
    {
        $this->enableGeofence();
        $id = uniqid();
        $admin = User::create([
            'name' => 'Admin Geo',
            'email' => "admin-geo-{$id}@example.test",
            'password' => Hash::make('password123'),
            'role' => 'admin',
        ]);
        [, $employee] = $this->makeEmployeeWithUser();

        $this->actingAs($admin)
            ->post(route('admin.attendance.clock.action'), [
                'employee_id' => $employee->id,
                'action' => 'checkin',
            ])
            ->assertRedirect(route('admin.attendance.clock'))
            ->assertSessionHas('success');

        $this->assertTrue(Attendance::where('employee_id', $employee->id)->exists());
    }
}
