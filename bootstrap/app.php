<?php

use App\Http\Middleware\CheckSubscription;
use App\Http\Middleware\EnforcePageLock;
use App\Http\Middleware\EnsureCompanySelected;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->alias([
            'company'        => EnsureCompanySelected::class,
            'subscribed'     => CheckSubscription::class,
            'page.lock'      => EnforcePageLock::class,
        ]);

        // Razorpay calls this with no CSRF token; it is verified by HMAC signature instead.
        $middleware->validateCsrfTokens(except: ['razorpay-webhook']);

        $middleware->redirectGuestsTo(fn () => route('login'));
        $middleware->redirectUsersTo(fn () => route('dashboard'));
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();
