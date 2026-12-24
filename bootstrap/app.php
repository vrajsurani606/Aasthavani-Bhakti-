<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->validateCsrfTokens(except: [
            // F-11 FIX: Exact paths only — no wildcards. Each exemption is a specific webhook receiver.
            'payment/api/webhook',
            'payment/api/redirect',
            'payment/webhook',
            'api/v1/payments/webhook',
            'api/v1/webhooks/plan-activation',
            'webhook',
        ]);
        $middleware->web(append: [
            \App\Http\Middleware\SetLocale::class,
            \App\Http\Middleware\EnsureActiveWebUser::class,
        ]);
        $middleware->redirectGuestsTo(function (\Illuminate\Http\Request $request) {
            return $request->is('admin', 'admin/*') ? route('admin.login') : route('client.home');
        });
        if ($proxies = env('TRUSTED_PROXIES')) {
            $middleware->trustProxies(at: array_map('trim', explode(',', (string) $proxies)));
        }
        $middleware->append(\App\Http\Middleware\SecureHeaders::class);
        $middleware->alias([
            'admin' => \App\Http\Middleware\AdminOnly::class,
            'admin.role' => \App\Http\Middleware\EnsureAdminRole::class,
            'entitlement' => \App\Http\Middleware\EnforceEntitlement::class,
            'signed.stream' => \App\Http\Middleware\VerifySignedStream::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->render(function (\Illuminate\Auth\AuthenticationException $e, \Illuminate\Http\Request $request) {
            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthenticated access.',
                ], 401);
            }
            return redirect()->guest($request->is('admin', 'admin/*') ? route('admin.login') : route('client.home'));
        });
    })->create();
