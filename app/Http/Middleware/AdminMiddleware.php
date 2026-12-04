<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AdminMiddleware
{
    public function handle(Request $request, Closure $next)
    {
        if (Auth::check() && Auth::user()->role === 'admin') {
            $response = $next($request);

            // Prevent browser & LiteSpeed/proxy caching on admin pages so UI/script updates show immediately
            if (!$response instanceof \Symfony\Component\HttpFoundation\BinaryFileResponse
                && !$response instanceof \Symfony\Component\HttpFoundation\StreamedResponse) {
                $response->headers->set('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0');
                $response->headers->set('Pragma', 'no-cache');
                $response->headers->set('Expires', 'Sat, 01 Jan 2000 00:00:00 GMT');
                $response->headers->set('X-LiteSpeed-Cache-Control', 'no-cache');
            }

            return $response;
        }

        if (!Auth::check()) {
            return redirect()->guest(route('login'))
                ->with('error', 'Please sign in with administrator credentials to access the admin area.');
        }

        return redirect('/dashboard')->with('error', 'Access denied. Administrator privileges required.');
    }
}