<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class LoginThrottleTest extends TestCase
{
    use DatabaseTransactions;

    protected User $user;
    protected User $otherUser;

    protected function setUp(): void
    {
        parent::setUp();

        Cache::flush();

        $this->user = User::create([
            'name' => 'Throttle Test Admin',
            'email' => 'throttle_admin@example.com',
            'password' => Hash::make('CorrectPass123!'),
            'role' => 'admin',
        ]);

        $this->otherUser = User::create([
            'name' => 'Throttle Test User',
            'email' => 'throttle_other@example.com',
            'password' => Hash::make('OtherPass123!'),
            'role' => 'user',
        ]);
    }

    public function test_successful_login_works_and_regenerates_session(): void
    {
        $oldSessionId = session()->getId();

        $response = $this->post('/login', [
            'email' => $this->user->email,
            'password' => 'CorrectPass123!',
        ]);

        $response->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticatedAs($this->user);
        $this->assertNotSame($oldSessionId, session()->getId());
    }

    public function test_first_four_failures_show_generic_error_and_fifth_triggers_60s_lockout(): void
    {
        $expectedMessages = [
            1 => 'Invalid email or password. 4 attempts left.',
            2 => 'Invalid email or password. 3 attempts left.',
            3 => 'Invalid email or password. 2 attempts left.',
            4 => 'Invalid email or password. 1 attempt left.',
        ];

        for ($i = 1; $i <= 4; $i++) {
            $response = $this->post('/login', [
                'email' => $this->user->email,
                'password' => 'WrongPass!' . $i,
            ]);

            $response->assertSessionHasErrors([
                'email' => $expectedMessages[$i],
            ]);
            $this->assertGuest();
        }

        // 5th consecutive failed attempt triggers 1-minute (60s) lockout
        $fifthResponse = $this->post('/login', [
            'email' => $this->user->email,
            'password' => 'WrongPass!5',
        ]);

        $fifthResponse->assertSessionHasErrors([
            'email' => 'Too many failed login attempts. Please try again in 60 seconds.',
        ]);
        $fifthResponse->assertSessionHas('lockout_seconds', 60);
        $this->assertGuest();
    }

    public function test_refreshing_login_page_keeps_lockout_timer_running(): void
    {
        $this->failLoginTimes($this->user->email, 5);

        $this->travel(15)->seconds();

        $response = $this->get('/login');
        $response->assertStatus(200);
        $response->assertViewHas('lockoutSeconds', fn ($secs) => $secs >= 44 && $secs <= 46);
        $response->assertSee('data-lockout-seconds="', false);
        $response->assertSee('Too many failed login attempts. Please try again in', false);
    }

    public function test_login_is_blocked_during_lockout_even_with_valid_password_and_shows_dynamic_time(): void
    {
        $this->failLoginTimes($this->user->email, 5);

        $this->travel(20)->seconds();

        $response = $this->post('/login', [
            'email' => $this->user->email,
            'password' => 'CorrectPass123!',
        ]);

        $response->assertSessionHasErrors(['email']);
        $error = session('errors')->first('email');
        $this->assertMatchesRegularExpression('/Too many failed login attempts\. Please try again in (3[89]|4[01]) seconds\./', $error);
        $this->assertGuest();
    }

    public function test_login_succeeds_after_lockout_expires(): void
    {
        $this->failLoginTimes($this->user->email, 5);

        $this->travel(61)->seconds();

        $response = $this->post('/login', [
            'email' => $this->user->email,
            'password' => 'CorrectPass123!',
        ]);

        $response->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticatedAs($this->user);
    }

    public function test_progressive_lockout_durations_escalate_correctly(): void
    {
        // 1st lockout: 1 minute (60s)
        $r1 = $this->failLoginTimes($this->user->email, 5);
        $r1->assertSessionHasErrors([
            'email' => 'Too many failed login attempts. Please try again in 60 seconds.',
        ]);

        // Wait for 1st lockout to expire, then trigger 2nd lockout: 5 minutes (300s)
        $this->travel(61)->seconds();
        $r2 = $this->failLoginTimes($this->user->email, 5);
        $r2->assertSessionHasErrors([
            'email' => 'Too many failed login attempts. Please try again in 300 seconds.',
        ]);

        // Wait for 2nd lockout to expire, then trigger 3rd lockout: 15 minutes (900s)
        $this->travel(301)->seconds();
        $r3 = $this->failLoginTimes($this->user->email, 5);
        $r3->assertSessionHasErrors([
            'email' => 'Too many failed login attempts. Please try again in 900 seconds.',
        ]);

        // Wait for 3rd lockout to expire, then trigger 4th lockout: 30 minutes (1800s)
        $this->travel(901)->seconds();
        $r4 = $this->failLoginTimes($this->user->email, 5);
        $r4->assertSessionHasErrors([
            'email' => 'Too many failed login attempts. Please try again in 1800 seconds.',
        ]);

        // Wait for 4th lockout to expire, then trigger 5th lockout: still capped at 30 minutes (1800s)
        $this->travel(1801)->seconds();
        $r5 = $this->failLoginTimes($this->user->email, 5);
        $r5->assertSessionHasErrors([
            'email' => 'Too many failed login attempts. Please try again in 1800 seconds.',
        ]);
    }

    public function test_successful_login_resets_failed_attempts_and_lockout_level(): void
    {
        // Trigger 1st lockout (60s)
        $this->failLoginTimes($this->user->email, 5);
        $this->travel(61)->seconds();

        // Successful login resets counters & escalation level
        $ok = $this->post('/login', [
            'email' => $this->user->email,
            'password' => 'CorrectPass123!',
        ]);
        $ok->assertRedirect(route('admin.dashboard'));
        $this->post('/logout');

        // Next 5 failures should trigger 1st lockout (60s) again, not 300s
        $nextLockout = $this->failLoginTimes($this->user->email, 5);
        $nextLockout->assertSessionHasErrors([
            'email' => 'Too many failed login attempts. Please try again in 60 seconds.',
        ]);
    }

    public function test_changing_ip_address_cannot_bypass_account_lockout(): void
    {
        $this->failLoginTimes($this->user->email, 5, '192.0.2.10');

        // Attacker rotates to a brand new IP address
        $response = $this->withServerVariables(['REMOTE_ADDR' => '198.51.100.77'])
            ->post('/login', [
                'email' => $this->user->email,
                'password' => 'CorrectPass123!',
            ]);

        $response->assertSessionHasErrors(['email']);
        $this->assertStringContainsString('Too many failed login attempts.', session('errors')->first('email'));
        $this->assertGuest();
    }

    public function test_different_user_can_still_log_in_from_same_ip(): void
    {
        $this->failLoginTimes($this->user->email, 5, '203.0.113.5');

        $response = $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.5'])
            ->post('/login', [
                'email' => $this->otherUser->email,
                'password' => 'OtherPass123!',
            ]);

        $response->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($this->otherUser);
    }

    public function test_nonexistent_email_is_throttled_identically_without_user_enumeration(): void
    {
        $missingEmail = 'does_not_exist@example.com';

        $expectedMessages = [
            1 => 'Invalid email or password. 4 attempts left.',
            2 => 'Invalid email or password. 3 attempts left.',
            3 => 'Invalid email or password. 2 attempts left.',
            4 => 'Invalid email or password. 1 attempt left.',
        ];

        for ($i = 1; $i <= 4; $i++) {
            $response = $this->post('/login', [
                'email' => $missingEmail,
                'password' => 'AnyPassword',
            ]);
            $response->assertSessionHasErrors([
                'email' => $expectedMessages[$i],
            ]);
        }

        $fifth = $this->post('/login', [
            'email' => $missingEmail,
            'password' => 'AnyPassword',
        ]);
        $fifth->assertSessionHasErrors([
            'email' => 'Too many failed login attempts. Please try again in 60 seconds.',
        ]);
    }

    public function test_json_login_request_returns_429_when_locked_out(): void
    {
        $this->failLoginTimes($this->user->email, 5);

        $response = $this->postJson('/login', [
            'email' => $this->user->email,
            'password' => 'CorrectPass123!',
        ]);

        $response->assertStatus(429);
        $response->assertJsonStructure(['message', 'errors' => ['email']]);
    }

    private function failLoginTimes(string $email, int $times, string $ip = '127.0.0.1')
    {
        $lastResponse = null;
        for ($i = 0; $i < $times; $i++) {
            $lastResponse = $this->withServerVariables(['REMOTE_ADDR' => $ip])
                ->post('/login', [
                    'email' => $email,
                    'password' => 'WrongPassword!' . $i,
                ]);
        }

        return $lastResponse;
    }
}
