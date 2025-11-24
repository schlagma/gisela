<?php

namespace App\Providers;

use App\Models\GroupRoles;
use App\Models\User;
use Illuminate\Support\Facades\Event;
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
        Event::listen(function (\SocialiteProviders\Manager\SocialiteWasCalled $event) {
            $event->extendSocialite('keycloak', \SocialiteProviders\Keycloak\Provider::class);
        });

        Gate::define('admin', function (User $user) {
            if (in_array(env('GROUP_ADMIN', 'admin'), json_decode($user->groups))) {
                return true;
            }
            return false;
        });

        Gate::define('ab', function (User $user) {
            $groups = GroupRoles::select('role')->get();
            $roles = [];
            foreach ($groups as $group) {
                array_push($roles, $group->role);
            }

            if (
                in_array(env('GROUP_ADMIN', 'admin'), json_decode($user->groups)) ||
                in_array(env('GROUP_AB', 'ab'), json_decode($user->groups)) ||
                count(array_intersect($roles, json_decode($user->groups))) > 0
            ) {
                return true;
            }
            return false;
        });

        Gate::define('hv', function (User $user) {
            if (
                in_array(env('GROUP_ADMIN', 'admin'), json_decode($user->groups)) ||
                in_array(env('GROUP_HV', 'hv'), json_decode($user->groups))
            ) {
                return true;
            }
            return false;
        });

        Gate::define('kv', function (User $user) {
            if (
                in_array(env('GROUP_ADMIN', 'admin'), json_decode($user->groups)) ||
                in_array(env('GROUP_KV', 'kv'), json_decode($user->groups))
            ) {
                return true;
            }
            return false;
        });

        Gate::define('editor', function (User $user) {
            $groups = GroupRoles::select('role')->get();
            $roles = [];
            foreach ($groups as $group) {
                array_push($roles, $group->role);
            }

            if (
                in_array(env('GROUP_ADMIN', 'admin'), json_decode($user->groups)) ||
                in_array(env('GROUP_AB', 'ab'), json_decode($user->groups)) ||
                in_array(env('GROUP_HV', 'hv'), json_decode($user->groups)) ||
                in_array(env('GROUP_KV', 'kv'), json_decode($user->groups)) ||
                count(array_intersect($roles, json_decode($user->groups))) > 0
            ) {
                return true;
            }
            return false;
        });
    }
}
