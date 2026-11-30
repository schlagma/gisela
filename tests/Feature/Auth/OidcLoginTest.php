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
