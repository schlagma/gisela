<?php

use App\Livewire\Inventory\Groups\GroupsEdit;
use App\Livewire\Lending\LendingsEdit;
use App\Livewire\Lending\LendingsEditItems;
use App\Livewire\Lending\LendingsView;
use App\Models\Category;
use App\Models\Group;
use App\Models\GroupRoles;
use App\Models\Item;
use App\Models\LendingEditHistory;
use App\Models\LendingItem;
use App\Models\LendingRequest;
use App\Models\Place;
use App\Models\User;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;

beforeEach(function (): void {
    Mail::fake();

    $this->group = Group::create(['title' => 'Group', 'email' => 'group@example.org']);
    GroupRoles::create(['group' => $this->group->id, 'role' => 'officers']);
    $category = Category::create(['title' => 'Category']);
    $place = Place::create(['title' => 'Place']);
    $this->createItem = fn (string $title): Item => Item::create([
        'title' => $title,
        'category' => $category->id,
        'place' => $place->id,
        'group' => $this->group->id,
        'number' => 3,
        'project' => '[]',
        'receipt' => '[]',
        'borrowable' => true,
        'image' => '[]',
    ]);
    $this->item = ($this->createItem)('Projector');

    $this->lending = LendingRequest::create([
        'user_id' => User::factory()->create()->id,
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
    LendingItem::create(['lending' => $this->lending->id, 'item' => $this->item->id, 'number' => 1]);

    $this->approved = ['status' => '3', 'ab_ok_date' => '2026-11-01 10:00', 'hv_ok_date' => '2026-11-02 10:00'];
    $this->admin = User::factory()->withGroups(['admin'])->create();
    $this->officer = User::factory()->withGroups(['officers'])->create();
    $this->hv = User::factory()->withGroups(['hv'])->create();
});

function expectApprovalsReset(LendingRequest $lending): void
{
    $lending->refresh();
    expect((int) $lending->status)->toBe(1)
        ->and($lending->ab_ok_date)->toBeNull()
        ->and($lending->hv_ok_date)->toBeNull()
        ->and(LendingEditHistory::where('lending', $lending->id)->where('action', 'change_status')->count())->toBe(1);
}

test('a lending goes through all steps in order', function (): void {
    $kv = User::factory()->withGroups(['kv'])->create();
    $steps = [
        [$this->officer, 'setAbOk', 2],
        [$this->hv, 'setHvOk', 3],
        [$kv, 'setDepositPaid', 3],
        [$this->officer, 'setStatusBorrowed', 4],
        [$this->officer, 'setStatusReturned', 5],
    ];
    $this->lending->update(['deposit' => 50]);

    foreach ($steps as [$user, $action, $status]) {
        Livewire::actingAs($user)->test(LendingsView::class, ['id' => $this->lending->id])->call($action)->assertOk();
        expect((int) $this->lending->refresh()->status)->toBe($status);
    }
});

test('steps cannot be skipped or repeated', function (string $action, array $state): void {
    $this->lending->update($state);
    $before = $this->lending->refresh()->toArray();

    // Admins may perform every step, so only the state can be the reason
    Livewire::actingAs($this->admin)
        ->test(LendingsView::class, ['id' => $this->lending->id])
        ->call($action)
        ->assertForbidden();

    expect($this->lending->refresh()->toArray())->toBe($before);
})->with([
    'issue without approvals' => ['setStatusBorrowed', ['status' => '1']],
    'issue with one approval' => ['setStatusBorrowed', ['status' => '2', 'ab_ok_date' => '2026-11-01']],
    'issue without deposit' => ['setStatusBorrowed', ['status' => '3', 'ab_ok_date' => '2026-11-01', 'hv_ok_date' => '2026-11-01', 'deposit' => 50]],
    'take back before issuing' => ['setStatusReturned', ['status' => '3']],
    'reject after issuing' => ['setStatusRejected', ['status' => '4']],
    'approve a rejected request' => ['setHvOk', ['status' => '7', 'ab_ok_date' => '2026-11-01']],
    'approve a withdrawn request' => ['setAbOk', ['status' => '6']],
    'approve twice' => ['setAbOk', ['status' => '2', 'ab_ok_date' => '2026-11-01']],
    'change the deposit after approval' => ['setDeposit', ['status' => '3']],
    'confirm a deposit twice' => ['setDepositPaid', ['status' => '3', 'deposit' => 50, 'deposit_paid_date' => '2026-11-01']],
]);

test('changing what was approved resets the approvals', function (string $property, string $value): void {
    $this->lending->update($this->approved);

    Livewire::actingAs($this->officer)
        ->test(LendingsEdit::class, ['id' => $this->lending->id])
        ->assertSee(__('lending.changesResetApprovals'))
        ->set($property, $value)
        ->call('save');

    expectApprovalsReset($this->lending);
})->with([
    'project' => ['projectName', 'Other project'],
    'description' => ['projectDescription', 'Other description'],
    'end' => ['projectPeriod.end', '2026-12-31'],
    'return' => ['lendingPeriod.end', '2026-12-31T10:00'],
]);

test('changing contact details or nothing keeps the approvals', function (string $property, string $value): void {
    $this->lending->update($this->approved);

    Livewire::actingAs($this->officer)
        ->test(LendingsEdit::class, ['id' => $this->lending->id])
        ->set($property, $value)
        ->call('save');

    expect((int) $this->lending->refresh()->status)->toBe(3)
        ->and($this->lending->hv_ok_date)->not->toBeNull();
})->with([
    'phone' => ['phoneNumber', '+49 351 123456'],
    'email' => ['email', 'new@example.org'],
    'same date in browser format' => ['lendingPeriod.end', '2026-12-02T10:00'],
]);

test('the return date of issued items can be changed without a new approval', function (): void {
    $this->lending->update(['status' => '4'] + $this->approved);

    Livewire::actingAs($this->officer)
        ->test(LendingsEdit::class, ['id' => $this->lending->id])
        ->set('lendingPeriod.end', '2026-12-05T10:00')
        ->call('save');

    expect((int) $this->lending->refresh()->status)->toBe(4)
        ->and($this->lending->hv_ok_date)->not->toBeNull();
});

test('an invalid period is not saved', function (string $property, ?array $period): void {
    $before = $this->lending->refresh()->getAttributes();

    Livewire::actingAs($this->officer)
        ->test(LendingsEdit::class, ['id' => $this->lending->id])
        ->set($property, $period)
        ->call('save')
        ->assertHasErrors($property.'.end')
        ->assertNoRedirect();

    expect($this->lending->refresh()->getAttributes())->toBe($before);
})->with([
    'no lending period' => ['lendingPeriod', null],
    'no project period' => ['projectPeriod', null],
    'end before begin' => ['projectPeriod', ['start' => '2026-12-02', 'end' => '2026-12-01']],
    'return before pickup' => ['lendingPeriod', ['start' => '2026-12-02T10:00', 'end' => '2026-12-01T10:00']],
]);

test('changing the items resets the approvals', function (string $action): void {
    $this->lending->update($this->approved);
    $other = ($this->createItem)('Speaker');

    $calls = [
        'save' => ['items.0.number' => 3],
        'addItems' => ['selectedItems' => [(string) $other->id]],
        'removeItem' => [],
    ];
    Livewire::actingAs($this->officer)
        ->test(LendingsEditItems::class, ['id' => $this->lending->id])
        ->update(
            calls: [['method' => $action, 'params' => $action === 'removeItem' ? [$this->item->id] : [], 'path' => '']],
            updates: $calls[$action],
        );

    expectApprovalsReset($this->lending);
})->with(['save', 'addItems', 'removeItem']);

test('saving unchanged items keeps the approvals', function (): void {
    $this->lending->update($this->approved);

    Livewire::actingAs($this->officer)
        ->test(LendingsEditItems::class, ['id' => $this->lending->id])
        ->call('save')
        ->assertHasNoErrors();

    expect((int) $this->lending->refresh()->status)->toBe(3);
});

test('budget officers cannot assign lending officer roles', function (): void {
    $role = GroupRoles::sole();

    Livewire::actingAs($this->hv)
        ->test(GroupsEdit::class, ['id' => $this->group->id])
        ->assertSee('officers')
        ->assertDontSeeHtml('wire:click="addRole"')
        ->set('newRole', 'hv')
        ->call('addRole')
        ->assertForbidden();
    Livewire::actingAs($this->hv)
        ->test(GroupsEdit::class, ['id' => $this->group->id])
        ->call('removeRole', $role->id)
        ->assertForbidden();

    expect(GroupRoles::sole()->role)->toBe('officers');
});

test('officers still see the reason of a rejection', function (): void {
    $this->lending->update(['status' => '7', 'reject_date' => '2026-11-01', 'reject_name' => 'HV', 'reject_reason' => '<p>Already lent</p>']);

    Livewire::actingAs($this->officer)
        ->test(LendingsView::class, ['id' => $this->lending->id])
        ->assertSee('Already lent');
});

test('the status flow offers the changes the user may make', function (string $user, array $state, array $actions): void {
    $this->lending->update($state);
    $users = ['officer' => $this->officer, 'hv' => $this->hv, 'applicant' => User::findOrFail($this->lending->user_id)];
    $this->actingAs($users[$user]);

    $view = $this->blade('<x-lending-status-flow :lending="$lending" />', ['lending' => $this->lending->refresh()]);

    foreach (['setAbOk', 'setHvOk', 'setStatusBorrowed', 'setStatusReturned', 'setStatusWithdrawn', 'setStatusRejected'] as $action) {
        in_array($action, $actions, true)
            ? $view->assertSee('wire:click="'.$action.'"', false)
            : $view->assertDontSee('wire:click="'.$action.'"', false);
    }
})->with([
    'lending officer, submitted' => ['officer', [], ['setAbOk', 'setStatusRejected']],
    'budget officer, submitted' => ['hv', [], ['setHvOk', 'setStatusRejected']],
    'applicant, submitted' => ['applicant', [], ['setStatusWithdrawn']],
    'lending officer, ready' => ['officer', ['status' => '3', 'ab_ok_date' => '2026-11-01', 'hv_ok_date' => '2026-11-02'], ['setStatusBorrowed', 'setStatusRejected']],
    'lending officer, borrowed' => ['officer', ['status' => '4', 'ab_ok_date' => '2026-11-01', 'hv_ok_date' => '2026-11-02'], ['setStatusReturned']],
    'lending officer, returned' => ['officer', ['status' => '5', 'ab_ok_date' => '2026-11-01', 'hv_ok_date' => '2026-11-02'], []],
]);

test('the status flow waits for the deposit before issuing', function (): void {
    $this->lending->update(['status' => '3', 'ab_ok_date' => '2026-11-01', 'hv_ok_date' => '2026-11-02', 'deposit' => 50]);

    $this->actingAs($this->officer)
        ->blade('<x-lending-status-flow :lending="$lending" />', ['lending' => $this->lending->refresh()])
        ->assertSee(__('lending.depositNotPaid'))
        ->assertDontSee('wire:click="setStatusBorrowed"', false);
});

test('the status flow shows where an ended lending stopped', function (): void {
    $this->lending->update(['status' => '7', 'ab_ok_date' => '2026-11-01']);

    $this->actingAs($this->officer)
        ->blade('<x-lending-status-flow :lending="$lending" />', ['lending' => $this->lending->refresh()])
        ->assertSee(__('lending.endedAs', ['status' => __('lending.rejected')]))
        ->assertSeeInOrder([__('lending.submitted'), __('lending.stepDone'), __('lending.inProcess'), __('lending.stepDone'), __('lending.ready'), __('lending.stepSkipped')])
        ->assertDontSee('wire:click', false);
});
