<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class SettingsController extends Controller
{
    /**
     * Hardcoded secret code required before changing the admin password.
     */
    private const PASSWORD_CHANGE_SECRET = 'ITR-ADMIN-2027';

    public function index()
    {
        return view('admin.settings', [
            'secretVerified' => $this->hasValidSecretSession(),
        ]);
    }

    public function verifySecret(Request $request)
    {
        $request->validate([
            'secret_code' => ['required', 'string'],
        ]);

        if (!hash_equals(self::PASSWORD_CHANGE_SECRET, (string) $request->input('secret_code'))) {
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Invalid secret code. Please try again.',
                ], 422);
            }

            return back()
                ->withErrors(['secret_code' => 'Invalid secret code. Please try again.'])
                ->withInput();
        }

        $request->session()->put('admin_password_secret_verified_at', now()->timestamp);

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => 'Secret code verified. You can now set a new password.',
            ]);
        }

        return back()->with('secret_success', 'Secret code verified. You can now set a new password.');
    }

    public function updatePassword(Request $request)
    {
        $secretCode = (string) $request->input('secret_code', '');
        $verifiedBySession = $this->hasValidSecretSession();
        $verifiedByCode = $secretCode !== '' && hash_equals(self::PASSWORD_CHANGE_SECRET, $secretCode);

        if (!$verifiedBySession && !$verifiedByCode) {
            return back()
                ->withErrors(['secret_code' => 'Please enter a valid secret code before changing the password.'])
                ->withInput();
        }

        $validated = $request->validate([
            'new_password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $user = $request->user();
        $user->password = $validated['new_password'];
        $user->save();

        $request->session()->forget('admin_password_secret_verified_at');

        return back()->with('password_success', 'Admin password updated successfully.');
    }

    private function hasValidSecretSession(): bool
    {
        $verifiedAt = (int) session('admin_password_secret_verified_at', 0);
        if ($verifiedAt <= 0) {
            return false;
        }

        // Valid for 10 minutes after verification
        return (now()->timestamp - $verifiedAt) <= 600;
    }
}
