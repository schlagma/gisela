<?php

use App\Livewire\Lending\LendingsEdit;
use App\Livewire\Lending\MyApplications;
use App\Models\Group;
use App\Models\LendingRequest;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Livewire\Livewire;

/**
 * @param  array<string, mixed>  $attributes
 */
function createLending(User $owner, array $attributes = []): LendingRequest
{
    $group = Group::firstOrCreate(['title' => 'Group'], ['email' => 'group@example.org']);

    return LendingRequest::create($attributes + [
        'user_id' => $owner->id,
        'name' => $owner->name,
        'email' => 'lender@example.org',
        'address' => 'Street 1',
        'project_name' => 'Project of '.$owner->username,
        'project_description' => 'Description',
        'project_begin' => '2026-12-01',
        'project_end' => '2026-12-02',
        'pickup' => '2026-12-01 10:00',
        'return' => '2026-12-02 10:00',
        'terms_accepted' => true,
        'group_id' => $group->id,
        'status' => '1',
    ]);
}

test('my applications only lists lending requests of the current user', function (): void {
    $me = User::factory()->create();
    $other = User::factory()->create();
    createLending($me);
    createLending($other);

    Livewire::actingAs($me)
        ->test(MyApplications::class)
        ->assertSee('Project of '.$me->username)
        ->assertDontSee('Project of '.$other->username);
});

test('admins can assign a lending request to another user', function (): void {
    $admin = User::factory()->withGroups([config('app.groups.admin')])->create();
    $owner = User::factory()->create();
    $newOwner = User::factory()->create();
    $lending = createLending($owner);

    Livewire::actingAs($admin)
        ->test(LendingsEdit::class, ['id' => $lending->id])
        ->set('userId', $newOwner->id)
        ->call('save');

    expect($lending->refresh()->user_id)->toBe($newOwner->id);
});

test('other lending officers cannot assign a lending request to another user', function (): void {
    $officer = User::factory()->withGroups([config('app.groups.hv')])->create();
    $owner = User::factory()->create();
    $newOwner = User::factory()->create();
    $lending = createLending($owner);

    Livewire::actingAs($officer)
        ->test(LendingsEdit::class, ['id' => $lending->id])
        ->set('userId', $newOwner->id)
        ->call('save');

    expect($lending->refresh()->user_id)->toBe($owner->id);
});

test('users without a lending role cannot edit a lending request', function (): void {
    $owner = User::factory()->create();
    $lending = createLending($owner);

    $this->withoutExceptionHandling();

    expect(fn () => Livewire::actingAs($owner)->test(LendingsEdit::class, ['id' => $lending->id]))
        ->toThrow(AuthorizationException::class);
});
