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
            'payment/api/*',
            'payment/api/webhook',
            'payment/api/redirect',
            'payment/webhook',
            'api/v1/payments/webhook',
            'api/v1/webhooks/*',
            'api/webhooks/*',
            'webhooks/*',
            'webhook',
        ]);
        $middleware->web(append: [
            \App\Http\Middleware\SetLocale::class,
        ]);
        $middleware->redirectGuestsTo(fn (\Illuminate\Http\Request $request) => route('admin.login'));
        $middleware->append(\App\Http\Middleware\SecureHeaders::class);
        $middleware->alias([
            'admin' => \App\Http\Middleware\AdminOnly::class,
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
            return redirect()->guest(route('admin.login'));
        });
    })->create();
