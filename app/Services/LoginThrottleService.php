<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

class LoginThrottleService
{
    /**
     * Maximum consecutive failed attempts allowed before triggering a lockout.
     */
    public const MAX_ATTEMPTS = 5;

    /**
     * Higher IP-only threshold to prevent credential spraying while avoiding
     * false lockouts for legitimate users sharing a NAT/office IP.
     */
    public const IP_MAX_ATTEMPTS = 25;

    /**
     * Progressive lockout durations in seconds:
     * 1st: 1 min, 2nd: 5 min, 3rd: 15 min, 4th+: 30 min.
     */
    public const LOCKOUT_DURATIONS = [
        60,   // 1 minute
        300,  // 5 minutes
        900,  // 15 minutes
        1800, // 30 minutes
    ];

    /**
     * How long (seconds) failed attempt counts persist before resetting naturally.
     */
    private const ATTEMPT_DECAY_SECONDS = 3600; // 1 hour

    /**
     * How long (seconds) escalation level persists so progressive lockouts apply
     * across consecutive lockout windows.
     */
    private const LEVEL_TTL_SECONDS = 7200; // 2 hours

    /**
     * Return remaining lockout seconds if the email or IP is currently locked out,
     * or 0 if login attempts are currently allowed.
     */
    public function remainingLockoutSeconds(string $email, string $ip): int
    {
        $scopes = [
            $this->accountScope($email),
            $this->pairScope($email, $ip),
            $this->ipScope($ip),
        ];

        $maxRemaining = 0;
        foreach ($scopes as $scope) {
            $lockKey = $this->lockKey($scope);
            if (RateLimiter::tooManyAttempts($lockKey, 1)) {
                $maxRemaining = max($maxRemaining, RateLimiter::availableIn($lockKey));
            }
        }

        return $maxRemaining;
    }

    /**
     * Record a failed login attempt for the given email and IP.
     * Triggers a progressive lockout when MAX_ATTEMPTS is reached.
     *
     * Returns an array with:
     * - lockout_seconds: int (lockout duration if triggered, otherwise 0)
     * - remaining_attempts: int (attempts left before lockout; 0 when locked)
     */
    public function recordFailure(string $email, string $ip): array
    {
        $accountResult = $this->hitScope($this->accountScope($email), self::MAX_ATTEMPTS);
        $pairResult = $this->hitScope($this->pairScope($email, $ip), self::MAX_ATTEMPTS);
        $ipResult = $this->hitScope($this->ipScope($ip), self::IP_MAX_ATTEMPTS);

        $lockoutSeconds = max(
            $accountResult['lockout_seconds'],
            $pairResult['lockout_seconds'],
            $ipResult['lockout_seconds']
        );

        $remainingAttempts = $lockoutSeconds > 0
            ? 0
            : min($accountResult['remaining_attempts'], $pairResult['remaining_attempts']);

        return [
            'lockout_seconds' => $lockoutSeconds,
            'remaining_attempts' => max(0, $remainingAttempts),
        ];
    }

    /**
     * Format a generic invalid-credentials message with remaining attempts left,
     * without revealing whether the email exists in the system.
     */
    public function invalidCredentialsMessage(int $remainingAttempts): string
    {
        $remainingAttempts = max(0, $remainingAttempts);
        $unit = $remainingAttempts === 1 ? 'attempt' : 'attempts';

        return "Invalid email or password. {$remainingAttempts} {$unit} left.";
    }

    /**
     * Clear failed attempts, lockout state, and escalation level for the
     * authenticated account and account+IP pair.
     */
    public function clear(string $email, string $ip): void
    {
        foreach ([$this->accountScope($email), $this->pairScope($email, $ip)] as $scope) {
            RateLimiter::clear($this->attemptKey($scope));
            RateLimiter::clear($this->lockKey($scope));
            Cache::forget($this->levelKey($scope));
        }
    }

    /**
     * Format a user-friendly lockout message without revealing account existence.
     */
    public function lockoutMessage(int $seconds): string
    {
        $seconds = max(1, $seconds);
        $unit = $seconds === 1 ? 'second' : 'seconds';

        return "Too many failed login attempts. Please try again in {$seconds} {$unit}.";
    }

    /**
     * Increment attempt count for a scope and lock it progressively once the
     * threshold is reached.
     */
    private function hitScope(string $scope, int $maxAttempts): array
    {
        $attemptKey = $this->attemptKey($scope);
        $attempts = RateLimiter::hit($attemptKey, self::ATTEMPT_DECAY_SECONDS);

        if ($attempts < $maxAttempts) {
            return [
                'lockout_seconds' => 0,
                'remaining_attempts' => $maxAttempts - $attempts,
            ];
        }

        $levelKey = $this->levelKey($scope);
        $currentLevel = (int) Cache::get($levelKey, 0);
        $nextLevel = $currentLevel + 1;
        $durationIndex = min($nextLevel - 1, count(self::LOCKOUT_DURATIONS) - 1);
        $lockoutSeconds = self::LOCKOUT_DURATIONS[$durationIndex];

        Cache::put($levelKey, $nextLevel, self::LEVEL_TTL_SECONDS);
        RateLimiter::clear($attemptKey);

        $lockKey = $this->lockKey($scope);
        RateLimiter::clear($lockKey);
        RateLimiter::hit($lockKey, $lockoutSeconds);

        return [
            'lockout_seconds' => $lockoutSeconds,
            'remaining_attempts' => 0,
        ];
    }

    private function accountScope(string $email): string
    {
        return 'acct:' . hash('sha256', $this->normalizeEmail($email));
    }

    private function pairScope(string $email, string $ip): string
    {
        return 'pair:' . hash('sha256', $this->normalizeEmail($email) . '|' . trim($ip));
    }

    private function ipScope(string $ip): string
    {
        return 'ip:' . hash('sha256', trim($ip));
    }

    private function attemptKey(string $scope): string
    {
        return "login:attempts:{$scope}";
    }

    private function lockKey(string $scope): string
    {
        return "login:lockout:{$scope}";
    }

    private function levelKey(string $scope): string
    {
        return "login:lockout_level:{$scope}";
    }

    private function normalizeEmail(string $email): string
    {
        return Str::lower(trim($email));
    }
}
