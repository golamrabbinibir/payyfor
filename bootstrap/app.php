<?php

use App\Http\Middleware\AccountReady;
use App\Http\Middleware\Role;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias(['ready' => AccountReady::class, 'visitor' => \App\Http\Middleware\Visitor::class, 'role' => Role::class, 'team' => \App\Http\Middleware\TeamAccess::class]);
        $middleware->redirectUsersTo('/home');
        $middleware->redirectGuestsTo(fn ($request) => route(match (true) {
            $request->is('admin', 'admin/*') => 'admin.login',
            default => 'login',
        }));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Never keep a full card number in the session after a validation error.
        $exceptions->dontFlash(['card_number', 'current_password', 'password', 'password_confirmation']);
    })->create();
