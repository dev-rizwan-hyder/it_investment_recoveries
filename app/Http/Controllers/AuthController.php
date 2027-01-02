<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\LoginThrottleService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Laravel\Socialite\Facades\Socialite;

class AuthController extends Controller
{
    public function showLogin(Request $request, LoginThrottleService $loginThrottle)
    {
        $lockoutSeconds = 0;
        $lockedEmail = (string) ($request->session()->get('login_lockout_email') ?? old('email', ''));
        if ($lockedEmail !== '') {
            $lockoutSeconds = $loginThrottle->remainingLockoutSeconds($lockedEmail, (string) ($request->ip() ?? 'unknown'));
            if ($lockoutSeconds <= 0) {
                $request->session()->forget('login_lockout_email');
            }
        }

        return view('auth.login', [
            'lockoutSeconds' => $lockoutSeconds,
            'lockoutUntil' => $lockoutSeconds > 0 ? now()->timestamp + $lockoutSeconds : 0,
        ]);
    }

    public function showRegister()
    {
        return view('auth.register');
    }

    public function login(Request $request, LoginThrottleService $loginThrottle)
    {
        $request->validate([
            'email' => 'required|email',
            'password' => 'required',
        ]);

        $email = strtolower(trim($request->input('email')));
        $password = $request->input('password');
        $remember = $request->boolean('remember');
        $ip = (string) ($request->ip() ?? 'unknown');

        $remainingSeconds = $loginThrottle->remainingLockoutSeconds($email, $ip);
        if ($remainingSeconds > 0) {
            $request->session()->put('login_lockout_email', $email);
            return $this->throttleResponse($request, $loginThrottle->lockoutMessage($remainingSeconds), $remainingSeconds);
        }

        // Attempt the login
        if (Auth::attempt(['email' => $email, 'password' => $password], $remember)) {
            $loginThrottle->clear($email, $ip);
            $request->session()->forget('login_lockout_email');
            $request->session()->regenerate();
            $user = Auth::user();

            // Safe explicit redirect check
            $redirectTo = $this->safeRedirectPath($request->input('redirect'));
            if ($redirectTo) {
                if ((str_starts_with($redirectTo, '/admin') && $user->role !== 'admin')
                    || (str_starts_with($redirectTo, '/employee') && $user->role !== 'employee')) {
                    $redirectTo = null;
                } else {
                    return redirect($redirectTo);
                }
            }

            // Check intended URL if available
            $intended = session()->get('url.intended');
            if ($intended) {
                $safeIntended = $this->safeRedirectPath($intended);
                if ($safeIntended) {
                    if ((str_starts_with($safeIntended, '/admin') && $user->role !== 'admin')
                        || (str_starts_with($safeIntended, '/employee') && $user->role !== 'employee')) {
                        // ignore unauthorized intended URL
                    } else {
                        return redirect()->intended($this->defaultDashboardRoute($user));
                    }
                }
            }

            return redirect()->route($this->defaultDashboardRouteName($user));
        }

        $failure = $loginThrottle->recordFailure($email, $ip);
        if ($failure['lockout_seconds'] > 0) {
            $request->session()->put('login_lockout_email', $email);
            return $this->throttleResponse(
                $request,
                $loginThrottle->lockoutMessage($failure['lockout_seconds']),
                $failure['lockout_seconds']
            );
        }

        return back()
            ->withErrors(['email' => $loginThrottle->invalidCredentialsMessage($failure['remaining_attempts'])])
            ->withInput($request->only('email', 'redirect'));
    }

    private function throttleResponse(Request $request, string $message, int $seconds = 0)
    {
        if ($request->expectsJson()) {
            return response()->json([
                'message' => $message,
                'retry_after' => $seconds,
                'errors' => ['email' => [$message]],
            ], 429);
        }

        return back()
            ->withErrors(['email' => $message])
            ->with('lockout_seconds', $seconds)
            ->withInput($request->only('email', 'redirect'));
    }

    public function register(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email',
            'password' => 'required|string|min:6|confirmed',
        ]);

        // Create new user with 'user' role
        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
            'role' => 'user', // Default role for new registrations
        ]);

        // Auto-login the user after registration
        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('dashboard');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/login')->with('success', 'You have been logged out successfully.');
    }

    /**
     * Redirect user to Google for authentication
     */
    public function redirectToGoogle(Request $request)
    {
        $redirectTo = $this->safeRedirectPath($request->query('redirect'));
        if ($redirectTo) {
            $request->session()->put('login.redirect_to', $redirectTo);
        } else {
            $request->session()->forget('login.redirect_to');
        }

        return Socialite::driver('google')->redirect();
    }

    /**
     * Handle Google authentication callback
     */
    public function handleGoogleCallback(Request $request)
    {
        try {
            $googleUser = Socialite::driver('google')->user();

            // Check if user exists by email
            $user = User::where('email', $googleUser->getEmail())->first();

            if ($user) {
                // Update user with Google info if needed
                $user->update([
                    'google_id' => $googleUser->getId(),
                    'google_token' => $googleUser->token,
                    'google_refresh_token' => $googleUser->refreshToken,
                ]);
            } else {
                // Create new user (default to user role)
                $user = User::create([
                    'name' => $googleUser->getName() ?? $googleUser->getEmail(),
                    'email' => $googleUser->getEmail(),
                    'google_id' => $googleUser->getId(),
                    'google_token' => $googleUser->token,
                    'google_refresh_token' => $googleUser->refreshToken,
                    'password' => Hash::make(uniqid()), // Random password
                    'role' => 'user',
                    'email_verified_at' => now(),
                ]);
            }

            Auth::login($user, remember: true);
            $request->session()->regenerate();

            $redirectTo = $this->safeRedirectPath($request->session()->pull('login.redirect_to'));
            if ($redirectTo) {
                if ((str_starts_with($redirectTo, '/admin') && $user->role !== 'admin')
                    || (str_starts_with($redirectTo, '/employee') && $user->role !== 'employee')) {
                    $redirectTo = null;
                } else {
                    return redirect($redirectTo);
                }
            }

            return redirect()->route($this->defaultDashboardRouteName($user));
        } catch (\Exception $e) {
            $redirectTo = $this->safeRedirectPath($request->session()->get('login.redirect_to'));

            return redirect()
                ->route('login', $redirectTo ? ['redirect' => $redirectTo] : [])
                ->withErrors(['google' => 'Unable to login with Google. Please try again.']);
        }
    }

    private function defaultDashboardRouteName(User $user): string
    {
        return match ($user->role) {
            'admin' => 'admin.dashboard',
            'employee' => 'employee.dashboard',
            default => 'dashboard',
        };
    }

    private function defaultDashboardRoute(User $user): string
    {
        return route($this->defaultDashboardRouteName($user));
    }

    private function safeRedirectPath(?string $redirect): ?string
    {
        if (!$redirect) {
            return null;
        }

        $redirect = trim($redirect);

        if (
            $redirect === '' ||
            !str_starts_with($redirect, '/') ||
            str_starts_with($redirect, '//') ||
            str_contains($redirect, "\n") ||
            str_contains($redirect, "\r")
        ) {
            return null;
        }

        return $redirect;
    }
}
