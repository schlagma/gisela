<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Socialite\Facades\Socialite;
use Mockery\MockInterface;
use SocialiteProviders\Manager\OAuth2\User as SocialiteUser;
use SocialiteProviders\OpenIDConnect\Provider;
use Tests\TestCase;

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
*/

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature');

/**
 * Let the "openidconnect" Socialite driver return a mock of the OpenID Connect provider.
 */
function fakeOidcProvider(): MockInterface&Provider
{
    $provider = Mockery::mock(Provider::class);
    Socialite::shouldReceive('driver')->with('openidconnect')->andReturn($provider);

    return $provider;
}

/**
 * @param  array<string, mixed>  $claims
 */
function fakeOidcUser(array $claims): MockInterface&Provider
{
    $claims += [
        'sub' => 'sub-123',
        'preferred_username' => 'jdoe',
        'name' => 'Jane Doe',
        'email' => 'jane@example.org',
        'groups' => ['hv'],
    ];

    $user = (new SocialiteUser)->setRaw($claims)->map([
        'id' => $claims['sub'],
        'name' => $claims['name'],
        'email' => $claims['email'],
    ])->setAccessTokenResponseBody(['id_token' => 'id-token-value']);

    $provider = fakeOidcProvider();
    $provider->shouldReceive('user')->andReturn($user);

    return $provider;
}
