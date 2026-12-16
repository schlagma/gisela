<?php

use App\Livewire\Inventory\Items\ItemsView;
use App\Livewire\Lending\NewApplication;
use App\Models\Category;
use App\Models\Group;
use App\Models\Item;
use App\Models\LendingItem;
use App\Models\LendingRequest;
use App\Models\Place;
use App\Models\User;
use Illuminate\Support\Facades\Mail;
use Livewire\Component;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;

beforeEach(function (): void {
    Mail::fake();

    $this->item = Item::create([
        'title' => 'Projector',
        'category' => Category::create(['title' => 'Category'])->id,
        'place' => Place::create(['title' => 'Place'])->id,
        'group' => Group::create(['title' => 'Group', 'email' => 'group@example.org'])->id,
        'number' => 3,
        'project' => '[]',
        'receipt' => '[]',
        'borrowable' => true,
        'image' => '[]',
    ]);
    $this->user = User::factory()->create();
});

/**
 * Open the form with one item in the cart.
 *
 * @return Testable<Component>
 */
function openLendingForm(User $user, Item $item, int|string $number = 1): Testable
{
    session()->put('cart', [['id' => $item->id, 'number' => $number]]);

    return Livewire::actingAs($user)->test(NewApplication::class);
}

/**
 * @param  Testable<Component>  $form
 * @return Testable<Component>
 */
function fillLendingForm(Testable $form): Testable
{
    return $form
        ->set('projectName', 'Summer party')
        ->set('projectDescription', str_repeat('a', 300))
        ->set('projectPeriod', ['start' => '2026-12-01', 'end' => '2026-12-02'])
        ->set('lendingPeriod', ['start' => '2026-12-01T10:00', 'end' => '2026-12-02T10:00'])
        ->set('address', 'Street 1')
        ->set('termsAccepted', true);
}

test('the steps lead to a stored lending request', function (): void {
    openLendingForm($this->user, $this->item, 2)
        ->assertSet('step', 1)
        ->assertSee('Projector')
        ->call('goToStep', 2)
        ->assertSet('step', 2)
        ->set('projectName', 'Summer party')
        ->set('projectDescription', str_repeat('a', 300))
        ->set('projectPeriod', ['start' => '2026-12-01', 'end' => '2026-12-02'])
        ->call('goToStep', 3)
        ->assertSet('step', 3)
        ->set('lendingPeriod', ['start' => '2026-12-01T10:00', 'end' => '2026-12-02T10:00'])
        ->set('pickupNotes', '<p>Back door</p>')
        ->set('returnNotes', '<p>On a pallet</p>')
        ->call('goToStep', 4)
        ->assertSet('step', 4)
        ->set('address', 'Street 1')
        ->call('goToStep', 5)
        ->assertSet('step', 5)
        ->assertSee(['Projector', 'Summer party', '01.12.2026 10:00', 'Back door', '02.12.2026 10:00', 'On a pallet', 'Street 1'])
        ->set('notes', '<p>General</p>')
        ->set('termsAccepted', true)
        ->call('sendRequest')
        ->assertHasNoErrors()
        ->assertRedirect('/lending/my');

    expect(LendingRequest::sole())->project_name->toBe('Summer party')->pickup_notes->toBe('<p>Back door</p>')->pickup->toBe('2026-12-01T10:00')->return->toBe('2026-12-02T10:00')->return_notes->toBe('<p>On a pallet</p>')->notes->toBe('<p>General</p>')
        ->and(LendingItem::sole())->number->toEqual(2);
});

test('going forward stops at the first incomplete step', function (int $target): void {
    openLendingForm($this->user, $this->item)
        ->call('goToStep', $target)
        ->call('goToStep', $target)
        ->assertSet('step', 2)
        ->assertHasErrors(['projectName', 'projectPeriod.start', 'projectPeriod.end', 'projectDescription'])
        ->assertHasNoErrors(['lendingPeriod.start', 'lendingPeriod.end', 'address', 'termsAccepted']);
})->with(['next step' => [3], 'last step' => [5], 'beyond the last step' => [99]]);

test('choosing a lending period removes its errors', function (): void {
    fillLendingForm(openLendingForm($this->user, $this->item))
        ->set('lendingPeriod')
        ->call('goToStep', 4)
        ->assertSet('step', 3)
        ->assertHasErrors(['lendingPeriod.start', 'lendingPeriod.end'])
        ->set('lendingPeriod', ['start' => '2026-12-01T10:00', 'end' => '2026-12-02T10:00'])
        ->assertHasNoErrors();
});

test('an event can last a single day', function (): void {
    fillLendingForm(openLendingForm($this->user, $this->item))
        ->set('projectPeriod', ['start' => '2026-12-01', 'end' => '2026-12-01'])
        ->call('sendRequest')
        ->assertHasNoErrors();

    expect(LendingRequest::sole())->project_begin->toBe('2026-12-01')->project_end->toBe('2026-12-01');
});

test('choosing the dates of the event keeps the errors of other fields', function (): void {
    openLendingForm($this->user, $this->item)
        ->call('goToStep', 3)
        ->set('projectPeriod', ['start' => '2026-12-01', 'end' => '2026-12-02'])
        ->assertHasNoErrors(['projectPeriod.start', 'projectPeriod.end'])
        ->assertHasErrors(['projectName', 'projectDescription']);
});

test('going back needs no valid fields and keeps the input', function (): void {
    openLendingForm($this->user, $this->item)
        ->call('goToStep', 2)
        ->set('projectName', 'Summer party')
        ->call('goToStep', 1)
        ->assertSet('step', 1)
        ->assertHasNoErrors()
        ->call('goToStep', 2)
        ->assertSet('projectName', 'Summer party');
});

test('sending an incomplete request shows the incomplete step', function (string $field, mixed $value, int $step): void {
    fillLendingForm(openLendingForm($this->user, $this->item))
        ->set($field, $value)
        ->call('sendRequest')
        ->assertSet('step', $step)
        ->assertHasErrors(str_ends_with($field, 'Period') ? $field.'.end' : $field)
        ->assertNoRedirect();

    expect(LendingRequest::count())->toBe(0);
})->with([
    'event' => ['projectName', '', 2],
    'end before begin of the event' => ['projectPeriod', ['start' => '2026-12-02', 'end' => '2026-12-01'], 2],
    'no lending period' => ['lendingPeriod', null, 3],
    'return before pickup' => ['lendingPeriod', ['start' => '2026-12-02T10:00', 'end' => '2026-12-01T10:00'], 3],
    'invalid return' => ['lendingPeriod', ['start' => '2026-12-02T10:00', 'end' => 'abc'], 3],
    'contact data' => ['address', '', 4],
    'terms' => ['termsAccepted', false, 5],
]);

test('an invalid number of items is rejected', function (int|string $number): void {
    fillLendingForm(openLendingForm($this->user, $this->item))
        ->call('changeItemNumber', $this->item->id, $number)
        ->call('goToStep', 2)
        ->assertSet('step', 1)
        ->assertSee(__('lending.itemNumberInvalid', ['item' => 'Projector', 'max' => 3]))
        ->call('sendRequest')
        ->assertSet('step', 1)
        ->assertHasErrors('items');

    expect(LendingRequest::count())->toBe(0);
})->with(['negative' => [-5], 'zero' => [0], 'above the stock' => [4], 'text' => ['abc'], 'empty' => [''], 'fraction' => ['1.5']]);

test('items that cannot be borrowed are rejected', function (array $attributes): void {
    $this->item->forceFill($attributes)->save();

    fillLendingForm(openLendingForm($this->user, $this->item))
        ->call('sendRequest')
        ->assertSet('step', 1)
        ->assertSee(__('lending.itemNotBorrowable', ['item' => 'Projector']));

    expect(LendingRequest::count())->toBe(0);
})->with([
    'not borrowable' => [['borrowable' => false]],
    'retired' => [['date_of_retirement' => '2026-01-01']],
]);

test('items that cannot be borrowed cannot be added to the cart', function (array $attributes): void {
    $this->item->forceFill($attributes)->save();

    Livewire::actingAs($this->user)
        ->test(NewApplication::class)
        ->set('selectedItems', [$this->item->id])
        ->call('addToCart');
    Livewire::actingAs($this->user)
        ->test(ItemsView::class, ['id' => $this->item->id])
        ->call('addToCart')
        ->assertForbidden();

    expect(session('cart'))->toBeNull();
})->with([
    'not borrowable' => [['borrowable' => false]],
    'retired' => [['date_of_retirement' => '2026-01-01']],
]);

test('an empty cart does not leave the first step', function (): void {
    Livewire::actingAs($this->user)
        ->test(NewApplication::class)
        ->call('goToStep', 2)
        ->assertSet('step', 1)
        ->assertSee(__('lending.cartIsEmpty'));
});

test('the summary sanitizes formatted texts', function (): void {
    fillLendingForm(openLendingForm($this->user, $this->item))
        ->set('projectDescription', '<p><strong>Bold</strong><img src=x onerror=alert(1)></p>'.str_repeat('a', 300))
        ->set('pickupNotes', '<p>Pickup note</p><img src=z onerror=alert(3)>')
        ->set('returnNotes', '<p>Return note</p><img src=y onerror=alert(2)>')
        ->call('goToStep', 5)
        ->assertSet('step', 5)
        ->assertSeeHtml('<strong>Bold</strong>')
        ->assertSee(['Pickup note', 'Return note'])
        ->assertDontSeeHtml(['<img src=x', '<img src=y', '<img src=z', 'onerror=alert(1)></p>']);
});

test('the form is reopened at the current step', function (): void {
    fillLendingForm(openLendingForm($this->user, $this->item))->call('goToStep', 3);

    Livewire::actingAs($this->user)->test(NewApplication::class)->assertSet('step', 3);
});

test('the form starts over after sending and with an empty cart', function (): void {
    fillLendingForm(openLendingForm($this->user, $this->item))->call('sendRequest')->assertHasNoErrors();
    openLendingForm($this->user, $this->item)->assertSet('step', 1)->call('goToStep', 3)->assertSet('step', 3);

    session()->forget('cart');
    Livewire::actingAs($this->user)->test(NewApplication::class)->assertSet('step', 1);
});

test('the step cannot be set from the browser', function (): void {
    openLendingForm($this->user, $this->item)->set('step', 5);
})->throws(CannotUpdateLockedPropertyException::class);
