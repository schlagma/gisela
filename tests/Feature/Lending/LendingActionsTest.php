<?php

use App\Livewire\Lending\LendingsMyPast;
use App\Livewire\Lending\LendingsView;
use App\Mail\LendingMessage as LendingMessageMail;
use App\Mail\LendingReady;
use App\Models\ActivityLog;
use App\Models\Category;
use App\Models\Group;
use App\Models\GroupRoles;
use App\Models\Item;
use App\Models\LendingItem;
use App\Models\LendingMessage;
use App\Models\LendingRequest;
use App\Models\Place;
use App\Models\User;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;

beforeEach(function (): void {
    Mail::fake();
    config(['app.emails.hv' => 'hv@example.org', 'app.emails.kv' => null]);

    $this->group = Group::create(['title' => 'Group', 'email' => 'group@example.org']);
    GroupRoles::create(['group' => $this->group->id, 'role' => 'officers']);
    $this->item = Item::create([
        'title' => 'Projector',
        'category' => Category::create(['title' => 'Category'])->id,
        'place' => Place::create(['title' => 'Place'])->id,
        'group' => $this->group->id,
        'number' => 3,
        'project' => '[]',
        'receipt' => '[]',
        'borrowable' => true,
        'image' => '[]',
    ]);

    $this->applicant = User::factory()->create();
    $this->officer = User::factory()->withGroups(['officers'])->create(['name' => 'Olivia Officer']);
    $this->hv = User::factory()->withGroups(['hv'])->create();
    $this->admin = User::factory()->withGroups(['admin'])->create();

    $this->createLending = fn (array $attributes = []): LendingRequest => LendingRequest::create($attributes + [
        'user_id' => $this->applicant->id,
        'name' => 'Applicant',
        'email' => 'applicant@example.org',
        'address' => 'Street 1',
        'project_name' => 'Project',
        'project_description' => 'Description',
        'project_begin' => '2026-12-01',
        'project_end' => '2026-12-02',
        'pickup' => '2026-12-01 10:00',
        'return' => '2026-12-02 10:00',
        'terms_accepted' => true,
        'group_id' => $this->group->id,
        'deposit' => 0,
        'status' => '1',
    ]);
    $this->lending = ($this->createLending)();
    LendingItem::create(['lending' => $this->lending->id, 'item' => $this->item->id, 'number' => 1]);
});

test('a lending request is rejected with a reason', function (): void {
    Livewire::actingAs($this->officer)
        ->test(LendingsView::class, ['id' => $this->lending->id])
        ->set('rejectReason', '<p>Already lent</p>')
        ->call('setStatusRejected')
        ->assertOk();

    $this->lending->refresh();
    expect((int) $this->lending->status)->toBe(7)
        ->and($this->lending->reject_reason)->toBe('<p>Already lent</p>')
        ->and($this->lending->reject_name)->toBe('Olivia Officer')
        ->and($this->lending->reject_date)->not->toBeNull()
        ->and(ActivityLog::about($this->lending)->pluck('action')->all())->toBe(['lending.rejected'])
        ->and(ActivityLog::sole()->details)->toBe([
            'status' => ['old' => '1', 'new' => 7],
            'reject_reason' => ['old' => null, 'new' => 'Already lent'],
        ]);
});

test('the reason of a rejection can be saved without rejecting', function (): void {
    $page = Livewire::actingAs($this->officer)
        ->test(LendingsView::class, ['id' => $this->lending->id])
        ->set('rejectReason', '')
        ->call('setRejectReason')
        ->assertHasErrors(['rejectReason' => 'required']);
    expect($this->lending->refresh()->reject_reason)->toBeNull();

    $page->set('rejectReason', '<p>Draft</p>')->call('setRejectReason')->assertHasNoErrors();
    expect($this->lending->refresh()->reject_reason)->toBe('<p>Draft</p>')
        ->and((int) $this->lending->status)->toBe(1);
});

test('the applicant cannot decide about their own request', function (string $action): void {
    $before = $this->lending->refresh()->toArray();

    Livewire::actingAs($this->applicant)
        ->test(LendingsView::class, ['id' => $this->lending->id])
        ->set('rejectReason', 'No')
        ->set('deposit', '0')
        ->call($action)
        ->assertForbidden();

    expect($this->lending->refresh()->toArray())->toBe($before);
})->with(['setStatusRejected', 'setRejectReason', 'setDeposit', 'delete']);

test('only the applicant can withdraw a request', function (): void {
    Livewire::actingAs($this->officer)
        ->test(LendingsView::class, ['id' => $this->lending->id])
        ->call('setStatusWithdrawn')
        ->assertForbidden();
    expect((int) $this->lending->refresh()->status)->toBe(1);

    Livewire::actingAs($this->applicant)
        ->test(LendingsView::class, ['id' => $this->lending->id])
        ->call('setStatusWithdrawn')
        ->assertOk();
    expect((int) $this->lending->refresh()->status)->toBe(6);
});

test('the deposit can be entered with a decimal comma', function (): void {
    Livewire::actingAs($this->hv)
        ->test(LendingsView::class, ['id' => $this->lending->id])
        ->set('deposit', '12,50')
        ->call('setDeposit')
        ->assertOk();

    expect((float) $this->lending->refresh()->deposit)->toBe(12.5)
        ->and(ActivityLog::about($this->lending)->pluck('action')->all())->toBe(['lending.deposit_set']);
});

test('an invalid deposit is not saved', function (mixed $deposit, string $rule): void {
    $this->lending->update(['deposit' => 20]);

    Livewire::actingAs($this->hv)
        ->test(LendingsView::class, ['id' => $this->lending->id])
        ->set('deposit', $deposit)
        ->call('setDeposit')
        ->assertHasErrors(['deposit' => $rule])
        ->assertSee(__('lending.depositInvalid'));

    expect((float) $this->lending->refresh()->deposit)->toBe(20.0)
        ->and(ActivityLog::count())->toBe(0);
})->with([
    'empty' => ['', 'required'],
    'null' => [null, 'required'],
    'text' => ['a lot', 'numeric'],
    'thousands separator' => ['1.234,50', 'numeric'],
    'list' => [['50'], 'numeric'],
    'fraction of a cent' => ['10.005', 'decimal'],
    'negative' => ['-5', 'min'],
    'too large' => ['1000000', 'max'],
]);

test('a deposit can be removed with zero', function (): void {
    $this->lending->update(['deposit' => 20]);

    Livewire::actingAs($this->hv)
        ->test(LendingsView::class, ['id' => $this->lending->id])
        ->set('deposit', '0')
        ->call('setDeposit')
        ->assertHasNoErrors();

    expect((float) $this->lending->refresh()->deposit)->toBe(0.0);
});

test('the applicant is notified once both approvals are given', function (array $order): void {
    $this->applicant->update(['locale' => 'en']);

    foreach ($order as $index => [$user, $action]) {
        Mail::assertNothingSent();
        Livewire::actingAs($this->{$user})
            ->test(LendingsView::class, ['id' => $this->lending->id])
            ->call($action)
            ->assertOk();
        expect((int) $this->lending->refresh()->status)->toBe($index + 2);
    }

    Mail::assertSentCount(1);
    Mail::assertSent(LendingReady::class, fn (LendingReady $mail): bool => $mail->hasTo('applicant@example.org') && $mail->locale === 'en');
})->with([
    'lending officer first' => [[['officer', 'setAbOk'], ['hv', 'setHvOk']]],
    'budget officer first' => [[['hv', 'setHvOk'], ['officer', 'setAbOk']]],
]);

test('a message is stored and sent to everyone involved', function (): void {
    Livewire::actingAs($this->applicant)
        ->test(LendingsView::class, ['id' => $this->lending->id])
        ->set('newMessageText', '<p>Can I come earlier?</p>')
        ->call('sendMessage')
        ->assertSet('newMessageText', '')
        ->assertSee('Can I come earlier?');

    expect(LendingMessage::sole())
        ->lending->toBe($this->lending->id)
        ->user_id->toBe($this->applicant->id)
        ->text->toBe('<p>Can I come earlier?</p>');

    // No mail for the address that is not configured
    Mail::assertSentCount(3);
    foreach (['applicant@example.org', 'group@example.org', 'hv@example.org'] as $recipient) {
        Mail::assertSent(LendingMessageMail::class, $recipient);
    }
});

test('every recipient gets the message in their language', function (): void {
    $this->applicant->update(['locale' => 'en']);
    $this->group->update(['locale' => 'de']);
    config(['app.emails.kv' => 'kv@example.org', 'app.email_locales.hv' => 'en', 'app.email_locales.kv' => null]);

    Livewire::actingAs($this->applicant)
        ->test(LendingsView::class, ['id' => $this->lending->id])
        ->set('newMessageText', 'Hello')
        ->call('sendMessage');

    $locales = ['applicant@example.org' => 'en', 'group@example.org' => 'de', 'hv@example.org' => 'en', 'kv@example.org' => null];
    foreach ($locales as $recipient => $locale) {
        Mail::assertSent(LendingMessageMail::class, fn (LendingMessageMail $mail): bool => $mail->hasTo($recipient) && $mail->locale === $locale);
    }
});

test('new messages of others are loaded on demand', function (): void {
    $page = Livewire::actingAs($this->applicant)
        ->test(LendingsView::class, ['id' => $this->lending->id])
        ->assertSeeHtml('wire:click="$refresh"');
    LendingMessage::create([
        'lending' => $this->lending->id,
        'name' => 'Olivia Officer',
        'user_id' => $this->officer->id,
        'date' => now(),
        'text' => '<p>Yes, at nine</p>',
    ]);

    $page->assertDontSee('Yes, at nine')->call('$refresh')->assertSee('Yes, at nine');
});

test('an empty message is not sent', function (): void {
    Livewire::actingAs($this->applicant)
        ->test(LendingsView::class, ['id' => $this->lending->id])
        ->set('newMessageText', '')
        ->call('sendMessage')
        ->assertOk();

    expect(LendingMessage::count())->toBe(0);
    Mail::assertNothingSent();
});

test('deleting a lending request deletes everything belonging to it, but no other request', function (): void {
    $other = ($this->createLending)();
    LendingItem::create(['lending' => $other->id, 'item' => $this->item->id, 'number' => 2]);
    foreach ([$this->lending, $other] as $lending) {
        LendingMessage::create(['lending' => $lending->id, 'name' => 'Applicant', 'user_id' => $this->applicant->id, 'date' => now(), 'text' => 'Hello']);
    }

    Livewire::actingAs($this->admin)
        ->test(LendingsView::class, ['id' => $this->lending->id])
        ->call('delete')
        ->assertRedirectToRoute('lending-all');

    expect(LendingRequest::pluck('id')->all())->toBe([$other->id])
        ->and(LendingItem::pluck('lending')->all())->toBe([$other->id])
        ->and(LendingMessage::pluck('lending')->all())->toBe([$other->id])
        // the activity log keeps the deletion, with the name the request had
        ->and(ActivityLog::sole()->only(['action', 'subject_id', 'subject_label', 'actor_name']))
        ->toBe(['action' => 'lending.deleted', 'subject_id' => (string) $this->lending->id, 'subject_label' => 'Project', 'actor_name' => $this->admin->name]);
});

test('my past lendings only list finished requests of the current user', function (): void {
    foreach (['5' => 'Returned', '6' => 'Withdrawn', '7' => 'Rejected', '4' => 'Issued'] as $status => $name) {
        ($this->createLending)(['status' => (string) $status, 'project_name' => $name]);
    }
    ($this->createLending)(['status' => '5', 'project_name' => 'Foreign', 'user_id' => $this->admin->id]);

    $this->actingAs($this->applicant)->get(route('lending-my-past'))->assertOk()->assertSee('Returned');

    expect(Livewire::test(LendingsMyPast::class)->viewData('lendingsPast')->pluck('project_name')->sort()->values()->all())
        ->toBe(['Rejected', 'Returned', 'Withdrawn']);
});
