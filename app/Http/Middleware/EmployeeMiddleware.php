<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class EmployeeMiddleware
{
    public function handle(Request $request, Closure $next)
    {
        if (! Auth::check()) {
            return redirect()->guest(route('login'))
                ->with('error', 'Please sign in with your employee credentials to access the employee portal.');
        }

        $user = Auth::user();
        $employee = $user->employee;

        if (! $user->isEmployee() || ! $employee || $employee->is_resigned) {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'Access denied. An active linked employee account is required.',
                ], 403);
            }

            abort(403, 'Access denied. An active linked employee account is required.');
        }

        $response = $next($request);

        // Prevent browser & LiteSpeed/proxy caching on employee portal pages
        if (! $response instanceof \Symfony\Component\HttpFoundation\BinaryFileResponse
            && ! $response instanceof \Symfony\Component\HttpFoundation\StreamedResponse) {
            $response->headers->set('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0');
            $response->headers->set('Pragma', 'no-cache');
            $response->headers->set('Expires', 'Sat, 01 Jan 2000 00:00:00 GMT');
            $response->headers->set('X-LiteSpeed-Cache-Control', 'no-cache');
        }

        return $response;
    }
}
