<?php

namespace App\Providers;

use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Register a gate for every action in config/permissions.php, e.g. "items.create"
        foreach (config('permissions') as $subject => $actions) {
            foreach (array_keys($actions) as $action) {
                $permission = $subject.'.'.$action;
                Gate::define($permission, fn (User $user): bool => $user->hasPermission($permission));
            }
        }
    }
}
