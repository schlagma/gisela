<?php

use App\Models\User;
use Illuminate\Support\Facades\Route;

beforeEach(function (): void {
    $this->withoutVite();
});

test('guests get a 404 for an unknown url', function (): void {
    $this->get('/gibt-es-nicht')
        ->assertNotFound()
        ->assertSee(__('errors.404_title'))
        ->assertSee(__('common.login'))
        ->assertDontSee(__('common.logout'));
});

test('users get a 404 for an unknown url', function (): void {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get('/gibt-es-nicht')
        ->assertNotFound()
        ->assertSee(__('errors.404_title'))
        ->assertSee($user->name)
        ->assertSee(__('common.logout'));
});

test('error pages render without the web middleware', function (int $status): void {
    Route::get('/without-web-middleware', fn () => abort($status));

    $this->get('/without-web-middleware')
        ->assertStatus($status)
        ->assertSee(__("errors.{$status}_title"));
})->with([403, 404]);

test('public pages render for guests', function (string $route): void {
    $this->get(route($route))->assertOk();
})->with(['imprint', 'privacy', 'accessibility']);
