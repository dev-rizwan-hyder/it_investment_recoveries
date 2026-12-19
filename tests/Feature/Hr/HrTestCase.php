<?php

namespace Tests\Feature\Hr;

use App\Models\Employee;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Carbon;
use Tests\TestCase;

abstract class HrTestCase extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::create([
            'name' => 'HR Admin',
            'email' => 'hr-admin-'.uniqid().'@example.test',
            'password' => 'secret-password',
            'role' => 'admin',
        ]));
    }

    protected function employee(array $attributes = []): Employee
    {
        $id = uniqid();

        return Employee::create($attributes + [
            'employee_id' => 'EMP-'.$id,
            'name' => 'Test Employee',
            'email' => $id.'@example.test',
            'cnic' => $id,
        ]);
    }

    /** Freeze the clock at a Denver wall-clock time. */
    protected function atDenver(string $dateTime): void
    {
        $this->travelTo(Carbon::parse($dateTime, 'America/Denver'));
    }
}
