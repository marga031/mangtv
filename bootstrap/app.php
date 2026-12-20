<?php

use App\Http\Middleware\EnsureActiveAccount;
use App\Http\Middleware\NoStoreAuthenticatedResponses;
use App\Http\Middleware\RoleMiddleware;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Console\Scheduling\Schedule;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias(['role' => RoleMiddleware::class]);
        $middleware->appendToGroup('web', [
            NoStoreAuthenticatedResponses::class,
            EnsureActiveAccount::class,
        ]);
        $middleware->redirectGuestsTo(fn () => route('home'));
    })
    ->withSchedule(function (Schedule $schedule): void {
        $schedule->command('archives:purge-expired')->daily();
    })
    ->withExceptions(function (Exceptions $exceptions): void {})->create();
