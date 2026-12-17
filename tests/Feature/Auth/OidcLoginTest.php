<?php

use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;

test('the login redirects to the provider', function (): void {
    fakeOidcProvider()->shouldReceive('redirect')->andReturn(redirect('https://idp.example.org/auth'));

    $this->get(route('login'))->assertRedirect('https://idp.example.org/auth');
});

test('a new user is created with the sub as identifier', function (): void {
    fakeOidcUser([]);

    $this->get('/auth/callback')->assertRedirect();

    $user = User::sole();
    expect($user->sub)->toBe('sub-123')
        ->and($user->username)->toBe('jdoe')
        ->and($user->name)->toBe('Jane Doe')
        ->and($user->email)->toBe('jane@example.org')
        ->and(json_decode($user->groups))->toBe(['hv'])
        ->and(session('oidc_id_token'))->toBe('id-token-value');
    $this->assertAuthenticatedAs($user);
});

test('an existing user is found by sub even if the username changed', function (): void {
    $user = User::factory()->create(['sub' => 'sub-123', 'username' => 'old-name']);

    fakeOidcUser(['preferred_username' => 'new-name']);

    $this->get('/auth/callback');

    expect(User::count())->toBe(1)
        ->and($user->refresh()->username)->toBe('new-name');
    $this->assertAuthenticatedAs($user);
});

test('the language of the browser is stored at every login', function (): void {
    fakeOidcUser([]);

    $this->get('/auth/callback', ['Accept-Language' => 'en-GB,de;q=0.5']);
    expect(User::sole()->locale)->toBe('en');

    $this->get('/auth/callback', ['Accept-Language' => 'de-DE,en;q=0.5']);
    expect(User::sole()->locale)->toBe('de');
});

test('a user without sub is linked by username on the first login', function (): void {
    $user = User::factory()->create(['sub' => null, 'username' => 'jdoe']);

    fakeOidcUser([]);

    $this->get('/auth/callback');

    expect(User::count())->toBe(1)
        ->and($user->refresh()->sub)->toBe('sub-123');
    $this->assertAuthenticatedAs($user);
});

test('a user that already has another sub is not taken over by username', function (): void {
    $other = User::factory()->create(['sub' => 'other-sub', 'username' => 'jdoe']);

    fakeOidcUser(['preferred_username' => 'jdoe']);

    $this->withoutExceptionHandling();

    expect(fn () => $this->get('/auth/callback'))
        ->toThrow(UniqueConstraintViolationException::class);

    expect($other->refresh()->sub)->toBe('other-sub');
    $this->assertGuest();
});

test('the logout ends the session at the provider', function (): void {
    $user = User::factory()->create();

    fakeOidcProvider()->shouldReceive('logout')
        ->once()
        ->with('stored-id-token', Mockery::any())
        ->andReturn(redirect('https://idp.example.org/logout'));

    $this->actingAs($user)
        ->withSession(['oidc_id_token' => 'stored-id-token'])
        ->get(route('logout'))
        ->assertRedirect('https://idp.example.org/logout');

    $this->assertGuest();
});

dataset('previous pages', [
    'page of the application' => ['http://app.example.org/inventory/items?title=a', 'http://app.example.org/inventory/items?title=a'],
    'start page' => ['http://app.example.org', 'http://app.example.org'],
    'other website' => ['https://evil.example/phishing', 'http://app.example.org'],
    'host starting with the own host' => ['http://app.example.org.evil.example/', 'http://app.example.org'],
    'own host as user name' => ['http://app.example.org@evil.example/', 'http://app.example.org'],
    'no referer' => [null, 'http://app.example.org'],
]);

test('the login only returns to pages of the application', function (?string $referer, string $expected): void {
    config(['app.url' => 'http://app.example.org']);
    fakeOidcUser([])->shouldReceive('redirect')->andReturn(redirect('https://idp.example.org/auth'));

    $this->get('http://app.example.org/auth/login', $referer === null ? [] : ['referer' => $referer]);

    expect($this->get('http://app.example.org/auth/callback')->headers->get('Location'))->toBe($expected);
})->with('previous pages');

test('the logout only returns to pages of the application', function (?string $referer, string $expected): void {
    config(['app.url' => 'http://app.example.org']);
    fakeOidcProvider()->shouldReceive('logout')
        ->once()
        ->with(null, $expected)
        ->andReturn(redirect('https://idp.example.org/logout'));

    $this->actingAs(User::factory()->create())
        ->get('http://app.example.org/auth/logout', $referer === null ? [] : ['referer' => $referer])
        ->assertRedirect('https://idp.example.org/logout');
})->with('previous pages');

test('the page that required the login is opened after it', function (): void {
    fakeOidcUser([])->shouldReceive('redirect')->andReturn(redirect('https://idp.example.org/auth'));

    $this->get(route('lending-my'))->assertRedirect(route('login'));
    $this->get(route('login'), ['referer' => 'https://other.example/']);

    $this->get('/auth/callback')->assertRedirect(route('lending-my'));
});
