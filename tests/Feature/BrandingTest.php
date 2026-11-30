<?php

use App\Models\User;
use Illuminate\Support\Facades\File;

$files = ['logo.svg', 'logo-small.svg', 'favicon.ico', 'favicon.png', 'favicon.svg', 'apple-touch-icon.png'];

beforeEach(function () use ($files): void {
    $this->withoutVite();

    // Keep whatever an instance already has in public/ and restore it afterwards
    $this->backups = [];
    foreach ($files as $file) {
        $path = public_path($file);
        if (file_exists($path)) {
            $this->backups[$file] = (string) file_get_contents($path);
            File::delete($path);
        }
    }
});

afterEach(function () use ($files): void {
    foreach ($files as $file) {
        $path = public_path($file);
        if (file_exists($path)) {
            File::delete($path);
        }

        if (isset($this->backups[$file])) {
            file_put_contents($path, $this->backups[$file]);
        }
    }
});

test('the app name and no favicons are shown without instance files', function (): void {
    $this->actingAs(User::factory()->create())
        ->get(route('items-index'))
        ->assertOk()
        ->assertSee(config('app.name'))
        ->assertDontSee('logo.svg')
        ->assertDontSee('rel="icon"', false)
        ->assertDontSee('apple-touch-icon');
});

test('the logo is shown only when both sizes exist', function (): void {
    file_put_contents(public_path('logo.svg'), '<svg xmlns="http://www.w3.org/2000/svg"/>');

    $this->actingAs(User::factory()->create())
        ->get(route('items-index'))
        ->assertDontSee('logo.svg');

    file_put_contents(public_path('logo-small.svg'), '<svg xmlns="http://www.w3.org/2000/svg"/>');

    $this->actingAs(User::factory()->create())
        ->get(route('items-index'))
        ->assertSee(asset('logo.svg'), false)
        ->assertSee(asset('logo-small.svg'), false)
        ->assertSee('alt="'.config('app.name').'"', false);
});

test('existing favicons are linked', function () use ($files): void {
    foreach (array_slice($files, 2) as $file) {
        file_put_contents(public_path($file), 'icon');
    }

    $this->actingAs(User::factory()->create())
        ->get(route('items-index'))
        ->assertSee(asset('favicon.ico'), false)
        ->assertSee(asset('favicon.png'), false)
        ->assertSee(asset('favicon.svg'), false)
        ->assertSee('rel="apple-touch-icon" href="'.asset('apple-touch-icon.png').'"', false);
});
