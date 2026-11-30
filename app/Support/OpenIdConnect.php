<?php

namespace App\Support;

use Laravel\Socialite\Facades\Socialite;
use RuntimeException;
use SocialiteProviders\OpenIDConnect\Provider;

class OpenIdConnect
{
    /**
     * The OpenID Connect provider users log in with.
     */
    public static function provider(): Provider
    {
        $provider = Socialite::driver('openidconnect');

        if (! $provider instanceof Provider) {
            throw new RuntimeException('The "openidconnect" Socialite driver is not an OpenID Connect provider.');
        }

        return $provider;
    }
}
