<?php

namespace Tests\Feature\Hr;

use App\Models\Employee;
use App\Models\Policy;
use App\Services\Hr\SquareHrClient;
use Illuminate\Support\Facades\Storage;

class EmployeeSquareCreateTest extends HrTestCase
{
    private FakeSquareHttp $square;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');

        config([
            'services.square.environment' => 'sandbox',
            'services.square.token' => 'test-token',
            'services.square.location_id' => 'LOC-123',
        ]);

        $this->square = new FakeSquareHttp;
        $this->app->instance(SquareHrClient::class, new SquareHrClient($this->square));
    }

    private function validPayload(array $overrides = []): array
    {
        $policy = Policy::create([
            'name' => 'General Policy',
            'department' => 'Operations',
        ]);

        $pngBase64 = 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=';

        return array_merge([
            'employee_id' => 'EMP-901',
            'name' => 'John Doe',
            'email' => 'john.doe@example.test',
            'cnic' => '35202-1234567-1',
            'mobile_number' => '(303) 555-0142',
            'policy_id' => $policy->id,
            'application' => [
                'policy_signature' => $pngBase64,
                'applicant_signature' => $pngBase64,
            ],
        ], $overrides);
    }

    public function test_creating_employee_saves_in_db_and_creates_square_team_member(): void
    {
        $this->square->reply([
            'team_member' => [
                'id' => 'TM-NEW-001',
                'reference_id' => 'EMP-901',
                'status' => 'ACTIVE',
                'given_name' => 'John',
                'family_name' => 'Doe',
                'email_address' => 'john.doe@example.test',
                'phone_number' => '+13035550142',
            ],
        ]);

        $response = $this->post(route('admin.employees.store'), $this->validPayload());

        $response->assertRedirect(route('admin.employees.index'));
        $response->assertSessionHas('success', 'Employee created and synced to Square successfully.');
        $response->assertSessionMissing('warning');

        $employee = Employee::where('employee_id', 'EMP-901')->first();
        $this->assertNotNull($employee);
        $this->assertSame('TM-NEW-001', $employee->square_team_member_id);
        $this->assertNotNull($employee->square_synced_at);
        $this->assertNull($employee->square_link_locked_at);

        $this->assertCount(1, $this->square->requests);
        $request = $this->square->requests[0];
        $this->assertSame('POST', $request->getMethod());
        $this->assertStringEndsWith('/v2/team-members', (string) $request->getUri());

        $body = json_decode((string) $request->getBody(), true);
        $this->assertNotEmpty($body['idempotency_key']);
        $this->assertSame('EMP-901', $body['team_member']['reference_id']);
        $this->assertSame('ACTIVE', $body['team_member']['status']);
        $this->assertSame('John', $body['team_member']['given_name']);
        $this->assertSame('Doe', $body['team_member']['family_name']);
        $this->assertSame('john.doe@example.test', $body['team_member']['email_address']);
        $this->assertSame('+13035550142', $body['team_member']['phone_number']);
        $this->assertSame('ALL_CURRENT_AND_FUTURE_LOCATIONS', $body['team_member']['assigned_locations']['assignment_type']);
    }

    public function test_single_word_name_and_short_phone_are_handled_safely_for_square(): void
    {
        $this->square->reply([
            'team_member' => [
                'id' => 'TM-SINGLE-1',
                'status' => 'ACTIVE',
                'given_name' => 'Cher',
                'family_name' => 'Cher',
            ],
        ]);

        $response = $this->post(route('admin.employees.store'), $this->validPayload([
            'employee_id' => 'EMP-902',
            'name' => 'Cher',
            'email' => 'cher@example.test',
            'cnic' => '35202-1234567-2',
            'mobile_number' => '12345',
        ]));

        $response->assertRedirect(route('admin.employees.index'));

        $body = json_decode((string) $this->square->requests[0]->getBody(), true);
        $this->assertSame('Cher', $body['team_member']['given_name']);
        $this->assertSame('Cher', $body['team_member']['family_name']);
        $this->assertArrayNotHasKey('phone_number', $body['team_member']);
    }

    public function test_employee_is_still_saved_in_db_when_square_fails(): void
    {
        $this->square->reply([
            'errors' => [['category' => 'AUTHENTICATION_ERROR', 'code' => 'UNAUTHORIZED']],
        ], 401);

        $response = $this->post(route('admin.employees.store'), $this->validPayload([
            'employee_id' => 'EMP-903',
            'email' => 'fail.square@example.test',
            'cnic' => '35202-1234567-3',
        ]));

        $response->assertRedirect(route('admin.employees.index'));
        $response->assertSessionHas('success', 'Employee created successfully.');
        $response->assertSessionHas('warning');

        $employee = Employee::where('employee_id', 'EMP-903')->first();
        $this->assertNotNull($employee);
        $this->assertNull($employee->square_team_member_id);
        $this->assertNull($employee->square_synced_at);
    }

    public function test_create_page_renders_policy_effective_date_inputs_disabled_until_selected(): void
    {
        Policy::create(['name' => 'Policy A', 'department' => 'Dept A']);
        Policy::create(['name' => 'Policy B', 'department' => 'Dept B']);

        $response = $this->get(route('admin.employees.create'));

        $response->assertOk();
        $response->assertSee('policy-effective-date-input', false);
        $response->assertSee('syncSelectedPolicy', false);
    }
}
