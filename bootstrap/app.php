<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

require_once __DIR__.'/prepare.php';

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->web(prepend: [\App\Http\Middleware\EnsureInstalled::class], append: [
            \App\Http\Middleware\SetLocale::class,
            \App\Http\Middleware\NotBanned::class,
            \App\Http\Middleware\TrackDevice::class,
            \App\Http\Middleware\DemoGuard::class,
            \App\Http\Middleware\PseudoCron::class,
        ]);
        $middleware->encryptCookies(except: ['dfp']);
        $middleware->alias(['admin' => \App\Http\Middleware\AdminOnly::class, 'email.verified' => \App\Http\Middleware\EnsureEmailVerified::class, 'feature' => \App\Http\Middleware\FeatureEnabled::class]);
        $middleware->validateCsrfTokens(except: ['postback/*', 'payment/*']);
        $middleware->trustProxies(at: '*');
        $middleware->redirectGuestsTo(fn () => route('login'));
        $middleware->redirectUsersTo(fn () => route('dashboard'));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
