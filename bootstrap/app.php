<?php

use App\Http\Middleware\SetLocale;
use App\Models\ActivityLog;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Support\Facades\Route;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        health: '/up',
        then: function (): void {
            Route::group([], base_path('routes/oidc.php'));
        },
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->append(SetLocale::class);
    })
    ->withSchedule(function (Schedule $schedule): void {
        $schedule->command('model:prune', ['--model' => [ActivityLog::class]])->dailyAt('04:00')
            ->when(fn (): bool => config('activity_log.retention_days') !== null || config('activity_log.auth_retention_days') !== null);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();
