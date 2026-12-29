<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->validateCsrfTokens(except: [
            'api/ebay/account-deletion',
            'ebay/account-deletion',
            'api/square/webhook',
        ]);

        $middleware->alias([
            'admin' => \App\Http\Middleware\AdminMiddleware::class,
            'employee' => \App\Http\Middleware\EmployeeMiddleware::class,
        ]);

        $middleware->redirectTo(
            guests: '/login',
            users: function (Request $request) {
                $user = \Illuminate\Support\Facades\Auth::user();
                if ($user?->role === 'admin') {
                    return route('admin.dashboard');
                }
                if ($user?->role === 'employee') {
                    return route('employee.dashboard');
                }
                return route('dashboard');
            }
        );
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        $exceptions->render(function (\Illuminate\Http\Exceptions\PostTooLargeException $e, $request) {
            return response()->json([
                'success' => false,
                'message' => 'The total upload size is too large for the server. Please reduce the number or size of files.',
                'error' => 'PostTooLarge'
            ], 413);
        });
    })->create();
