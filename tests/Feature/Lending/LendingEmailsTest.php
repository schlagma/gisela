<?php

use App\Livewire\Lending\NewApplication;
use App\Models\Category;
use App\Models\Group;
use App\Models\Item;
use App\Models\LendingRequest;
use App\Models\Place;
use App\Models\User;
use Illuminate\Support\Facades\Mail;
use Livewire\Component;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;

beforeEach(function (): void {
    Mail::fake();

    $this->item = Item::create([
        'title' => 'Projector',
        'category' => Category::create(['title' => 'Category'])->id,
        'place' => Place::create(['title' => 'Place'])->id,
        'group' => Group::create(['title' => 'Group', 'email' => 'group@example.org'])->id,
        'number' => 1,
        'project' => '[]',
        'receipt' => '[]',
        'borrowable' => true,
        'image' => '[]',
    ]);
    $this->user = User::factory()->create(['name' => 'Erika Mustermann', 'email' => 'account@example.org']);
});

/**
 * @return Testable<Component>
 */
function submitLendingRequest(User $user, Item $item): Testable
{
    session()->put('cart', [['id' => $item->id, 'number' => 1]]);

    return Livewire::actingAs($user)
        ->test(NewApplication::class)
        ->set('address', 'Street 1')
        ->set('projectName', 'Project')
        ->set('projectDescription', str_repeat('a', 300))
        ->set('projectPeriod', ['start' => '2026-12-01', 'end' => '2026-12-02'])
        ->set('lendingPeriod', ['start' => '2026-12-01T10:00', 'end' => '2026-12-02T10:00'])
        ->set('termsAccepted', true)
        ->call('sendRequest');
}

test('a lending request uses the name and email address of the account', function (): void {
    // Values remembered from the former input fields are ignored
    session()->put(['name' => 'Stranger', 'email' => 'stranger@example.com']);

    submitLendingRequest($this->user, $this->item)->assertHasNoErrors();

    expect(LendingRequest::sole())
        ->name->toBe('Erika Mustermann')
        ->email->toBe('account@example.org');
});

test('the form shows the name and address of the account without inputs for them', function (): void {
    session()->put('cart', [['id' => $this->item->id, 'number' => 1]]);

    Livewire::actingAs($this->user)
        ->test(NewApplication::class)
        ->set('projectName', 'Project')
        ->set('projectDescription', str_repeat('a', 300))
        ->set('projectPeriod', ['start' => '2026-12-01', 'end' => '2026-12-02'])
        ->set('lendingPeriod', ['start' => '2026-12-01T10:00', 'end' => '2026-12-02T10:00'])
        ->call('goToStep', 4)
        ->assertSet('step', 4)
        ->assertSee(['Erika Mustermann', 'account@example.org'])
        ->assertDontSeeHtml(['wire:model.live="name"', 'wire:model.live="email"']);
});

test('an account without email address cannot submit a lending request', function (?string $email): void {
    $this->user->update(['email' => $email]);

    submitLendingRequest($this->user, $this->item)
        ->assertHasErrors('email')
        ->assertSee(__('lending.accountWithoutEmail'));

    expect(LendingRequest::count())->toBe(0);
})->with(['missing' => [null], 'empty' => ['']]);
