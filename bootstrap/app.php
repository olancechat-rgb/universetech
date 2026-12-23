<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        then: function (): void {
            // Additional route files (loaded with web middleware)
            foreach (['account', 'vendor', 'admin'] as $group) {
                Route::middleware('web')
                    ->prefix($group)
                    ->group(__DIR__.'/../routes/'.$group.'.php');
            }
        },
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->web(append: [\App\Http\Middleware\SecurityHeaders::class]);

        // Phase 24 QA fix — guests hitting the admin or vendor console are sent to the right sign-in page
        // (before this they were always sent to the customer /login screen).
        $middleware->redirectGuestsTo(function (Request $request): string {
            if ($request->is('admin', 'admin/*')) {
                return route('admin.login');
            }
            if ($request->is('vendor', 'vendor/*')) {
                return route('vendor.login');
            }

            return route('login');
        });
        // Payment gateway callbacks (success / fail / cancel / ipn) are server-to-server or gateway redirects — no CSRF token.
        $middleware->validateCsrfTokens(except: ['payment/*']);
        $middleware->alias([
            'role' => \App\Http\Middleware\EnsureGuardRole::class,
            'vendor.approved' => \App\Http\Middleware\EnsureVendorApproved::class,
            'admin.can' => \App\Http\Middleware\EnsureAdminPermission::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
