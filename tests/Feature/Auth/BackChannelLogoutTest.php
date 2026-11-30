<?php

use App\Models\OidcSession;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Laravel\Socialite\Facades\Socialite;
use Mockery\MockInterface;

beforeEach(function (): void {
    // Sessions the back-channel logout has to end, kept where production keeps them
    config(['session.driver' => 'database']);

    $this->user = User::factory()->create(['sub' => 'sub-123']);
    $this->otherUser = User::factory()->create(['sub' => 'sub-456']);

    foreach (['laravel-a' => $this->user, 'laravel-b' => $this->user, 'laravel-c' => $this->otherUser] as $id => $user) {
        DB::table('sessions')->insert(['id' => $id, 'user_id' => $user->id, 'payload' => '', 'last_activity' => time()]);
    }

    OidcSession::create(['sid' => 'sid-a', 'session_id' => 'laravel-a', 'user_id' => $this->user->id]);
    OidcSession::create(['sid' => 'sid-b', 'session_id' => 'laravel-b', 'user_id' => $this->user->id]);
    OidcSession::create(['sid' => 'sid-c', 'session_id' => 'laravel-c', 'user_id' => $this->otherUser->id]);
});

/**
 * @param  array<string, mixed>  $claims
 */
function fakeLogoutToken(array $claims): void
{
    fakeOidcProvider()->shouldReceive('verifyLogoutToken')->with('logout-token')->andReturn($claims);
}

/**
 * @return list<string>
 */
function remainingSessions(): array
{
    return array_values(array_map(strval(...), DB::table('sessions')->orderBy('id')->pluck('id')->all()));
}

test('a logout with sid ends only that session', function (): void {
    fakeLogoutToken(['sub' => 'sub-123', 'sid' => 'sid-a']);

    $this->post('/auth/backchannel-logout', ['logout_token' => 'logout-token'])
        ->assertOk()
        ->assertHeader('Cache-Control', 'no-store, private');

    expect(remainingSessions())->toBe(['laravel-b', 'laravel-c'])
        ->and(OidcSession::pluck('sid')->sort()->values()->all())->toBe(['sid-b', 'sid-c']);
});

test('a logout with only sub ends all sessions of that user', function (): void {
    fakeLogoutToken(['sub' => 'sub-123']);

    $this->post('/auth/backchannel-logout', ['logout_token' => 'logout-token'])->assertOk();

    expect(remainingSessions())->toBe(['laravel-c'])
        ->and(OidcSession::pluck('sid')->all())->toBe(['sid-c']);
});

test('an invalid logout token ends no session', function (Throwable $error): void {
    fakeOidcProvider()->shouldReceive('verifyLogoutToken')->andThrow($error);

    $this->post('/auth/backchannel-logout', ['logout_token' => 'logout-token'])->assertBadRequest();

    expect(remainingSessions())->toBe(['laravel-a', 'laravel-b', 'laravel-c']);
})->with([
    'forged or expired' => [new InvalidArgumentException('Logout token: invalid audience.')],
    'bad signature' => [new UnexpectedValueException('Signature verification failed')],
]);

test('a request without logout token is rejected', function (): void {
    $this->post('/auth/backchannel-logout')->assertBadRequest();

    expect(remainingSessions())->toBe(['laravel-a', 'laravel-b', 'laravel-c']);
});

test('the endpoint runs without session, cookies and CSRF protection', function (): void {
    expect(Route::getRoutes()->getByName('oidc.backchannel-logout')?->gatherMiddleware())->toBe([]);

    fakeLogoutToken(['sub' => 'sub-123', 'sid' => 'sid-a']);

    $response = $this->post('/auth/backchannel-logout', ['logout_token' => 'logout-token']);

    expect($response->headers->getCookies())->toBe([])
        ->and(remainingSessions())->not->toContain('laravel-a');
});

test('the login remembers the session at the provider', function (): void {
    fakeOidcUser(['sub' => 'sub-789', 'preferred_username' => 'new-user', 'email' => 'new@example.org', 'sid' => 'sid-login']);

    $this->get('/auth/callback');

    $mapping = OidcSession::find('sid-login');
    expect($mapping)->not->toBeNull()
        ->and($mapping?->user_id)->toBe(User::firstWhere('sub', 'sub-789')?->id)
        ->and($mapping?->session_id)->toBe(session()->getId());
});

test('the local logout forgets the session at the provider', function (): void {
    fakeOidcUser(['sub' => 'sub-123', 'sid' => 'sid-login']);
    $this->get('/auth/callback');
    $sessionId = OidcSession::findOrFail('sid-login')->session_id;

    // the same provider mock the login used
    $provider = Socialite::driver('openidconnect');
    assert($provider instanceof MockInterface);
    $provider->shouldReceive('logout')->andReturn(redirect('https://idp.example.org/logout'));

    // The browser comes back with the session cookie of its login
    $this->withCookie((string) config('session.cookie'), $sessionId)
        ->get(route('logout'))
        ->assertRedirect('https://idp.example.org/logout');

    expect(OidcSession::find('sid-login'))->toBeNull()
        ->and(OidcSession::find('sid-a'))->not->toBeNull();
});
