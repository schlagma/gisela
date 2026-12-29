<?php

use App\Livewire\ActivityLog\ActivityLogIndex;
use App\Livewire\Inventory\Groups\GroupsEdit;
use App\Livewire\Inventory\Items\ItemsEdit;
use App\Livewire\Inventory\Items\ItemsView;
use App\Livewire\Inventory\MassActions;
use App\Livewire\Legal\Edit;
use App\Livewire\Lending\LendingsEditItems;
use App\Livewire\Lending\LendingsView;
use App\Models\ActivityLog;
use App\Models\Category;
use App\Models\Group;
use App\Models\GroupRoles;
use App\Models\Item;
use App\Models\LendingItem;
use App\Models\LendingRequest;
use App\Models\Place;
use App\Models\User;
use App\Support\ActivityLogger;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;

beforeEach(function (): void {
    Mail::fake();

    $this->category = Category::create(['title' => 'Audio']);
    $this->place = Place::create(['title' => 'Basement']);
    $this->group = Group::create(['title' => 'Media', 'email' => 'media@example.org']);
    $this->otherGroup = Group::create(['title' => 'Events', 'email' => 'events@example.org']);
    $this->item = Item::create([
        'title' => 'Projector',
        'description' => '<p>Bright</p>',
        'category' => $this->category->id,
        'place' => $this->place->id,
        'group' => $this->group->id,
        'number' => 2,
        'project' => '[]',
        'receipt' => '[]',
        'borrowable' => true,
        'image' => '[]',
    ]);

    $this->admin = User::factory()->withGroups(['admin'])->create(['name' => 'Ada Admin']);
    $this->applicant = User::factory()->create(['name' => 'Alex Applicant']);
    $this->lending = LendingRequest::create([
        'user_id' => $this->applicant->id,
        'name' => 'Alex Applicant',
        'email' => 'alex@example.org',
        'address' => 'Street 1',
        'project_name' => 'Summer party',
        'project_description' => 'Party',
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
});

test('changing an item logs only the changed fields, with the names of referenced records', function (): void {
    Livewire::actingAs($this->admin)
        ->test(ItemsEdit::class, ['id' => $this->item->id])
        ->set('title', 'Beamer')
        ->set('group', $this->otherGroup->id)
        ->set('description', '<p>Very <strong>bright</strong></p>')
        ->call('save')
        ->assertHasNoErrors();

    $log = ActivityLog::sole();
    expect($log->only(['action', 'subject_type', 'subject_id', 'subject_label', 'user_id', 'actor_name']))->toBe([
        'action' => 'item.updated',
        'subject_type' => 'item',
        'subject_id' => (string) $this->item->id,
        'subject_label' => 'Beamer',
        'user_id' => $this->admin->id,
        'actor_name' => 'Ada Admin',
    ])->and($log->details)->toBe([
        'title' => ['old' => 'Projector', 'new' => 'Beamer'],
        'description' => ['old' => 'Bright', 'new' => 'Very bright'],
        'group' => ['old' => 'Media (#'.$this->group->id.')', 'new' => 'Events (#'.$this->otherGroup->id.')'],
    ]);
});

test('saving an item without changes logs nothing', function (): void {
    Livewire::actingAs($this->admin)
        ->test(ItemsEdit::class, ['id' => $this->item->id])
        ->call('save')
        ->assertHasNoErrors();

    expect(ActivityLog::count())->toBe(0);
});

test('a mass action logs every changed item', function (): void {
    $other = $this->item->replicate()->fill(['title' => 'Speaker']);
    $other->save();

    Livewire::actingAs($this->admin)
        ->test(MassActions::class)
        ->set('items', [$this->item->id, $other->id])
        ->set('action', 'borrowability')
        ->set('borrowability', false)
        ->call('save');

    expect(ActivityLog::orderBy('id')->pluck('subject_label')->all())->toBe(['Projector', 'Speaker'])
        ->and(ActivityLog::pluck('details')->unique()->values()->all())->toBe([['borrowable' => ['old' => 1, 'new' => false]]]);
});

test('every step of a lending is logged with its own action', function (): void {
    $hv = User::factory()->withGroups(['hv'])->create(['name' => 'Hanna Budget']);
    $kv = User::factory()->withGroups(['kv'])->create();

    Livewire::actingAs($this->admin)->test(LendingsView::class, ['id' => $this->lending->id])->call('setAbOk');
    Livewire::actingAs($hv)->test(LendingsView::class, ['id' => $this->lending->id])->set('deposit', '20')->call('setDeposit')->call('setHvOk');
    Livewire::actingAs($kv)->test(LendingsView::class, ['id' => $this->lending->id])->call('setDepositPaid');
    Livewire::actingAs($this->admin)->test(LendingsView::class, ['id' => $this->lending->id])->call('setStatusBorrowed')->call('setStatusReturned');

    expect(ActivityLog::about($this->lending)->pluck('action')->all())->toBe([
        'lending.approved_by_lending_officer',
        'lending.deposit_set',
        'lending.approved_by_budget_officer',
        'lending.deposit_paid',
        'lending.issued',
        'lending.returned',
    ])->and(ActivityLog::about($this->lending)->where('action', 'lending.deposit_set')->sole()->details)
        ->toBe(['deposit' => ['old' => 0, 'new' => '20']])
        ->and(ActivityLog::about($this->lending)->where('action', 'lending.issued')->sole()->details)
        ->toEqual(['status' => ['old' => 3, 'new' => 4]]);

    Livewire::actingAs($this->applicant)
        ->test(LendingsView::class, ['id' => $this->lending->id])
        ->assertSee('Hanna Budget')
        ->assertSee(__('activity_log.actions.lending.approved_by_budget_officer'))
        ->assertSee(__('activity_log.actions.lending.returned'))
        // the history with all details is for administrators
        ->assertViewHas('history', fn (mixed $history): bool => $history === null);
});

test('changes to the items of a lending are logged with their titles', function (): void {
    $mixer = $this->item->replicate()->fill(['title' => 'Mixer']);
    $mixer->save();

    $page = Livewire::actingAs($this->admin)
        ->test(LendingsEditItems::class, ['id' => $this->lending->id])
        ->set('selectedItems', [$mixer->id])
        ->call('addItems');
    $page->set('items.0.number', 2)->call('save');
    $page->call('removeItem', $mixer->id);

    expect(ActivityLog::about($this->lending)->get()->map->only(['action', 'details'])->all())->toBe([
        ['action' => 'lending.items_added', 'details' => ['items' => ['Mixer']]],
        ['action' => 'lending.items_changed', 'details' => ['numbers' => ['Projector' => ['old' => 1, 'new' => 2]]]],
        ['action' => 'lending.items_removed', 'details' => ['items' => ['Mixer']]],
    ]);
});

test('roles of a group and legal texts are logged', function (): void {
    $page = Livewire::actingAs($this->admin)->test(GroupsEdit::class, ['id' => $this->group->id])->set('newRole', ' media-officers ')->call('addRole');
    $page->call('removeRole', GroupRoles::sole()->id);

    Livewire::actingAs($this->admin)->test(Edit::class)->set('imprintText_de', '<p>Impressum</p>')->call('save')->call('save');

    expect(ActivityLog::orderBy('id')->get()->map->only(['action', 'subject_label', 'details'])->all())->toBe([
        ['action' => 'group.role_added', 'subject_label' => 'Media', 'details' => ['role' => 'media-officers']],
        ['action' => 'group.role_removed', 'subject_label' => 'Media', 'details' => ['role' => 'media-officers']],
        ['action' => 'legal_text.created', 'subject_label' => __('common.imprint', locale: config('app.locale')), 'details' => ['text_de' => 'Impressum']],
        ['action' => 'legal_text.created', 'subject_label' => __('common.privacyPolicy', locale: config('app.locale')), 'details' => null],
        ['action' => 'legal_text.created', 'subject_label' => __('common.accessibility', locale: config('app.locale')), 'details' => null],
    ]);
});

test('logins and logouts are logged', function (): void {
    fakeOidcUser([]);
    $this->get('/auth/callback');
    $user = User::where('sub', 'sub-123')->sole();

    fakeOidcProvider()->shouldReceive('logout')->andReturn(redirect('https://idp.example.org/logout'));
    $this->get(route('logout'));

    expect(ActivityLog::orderBy('id')->get()->map->only(['action', 'user_id', 'subject_type', 'subject_id'])->all())->toBe([
        ['action' => 'auth.login', 'user_id' => $user->id, 'subject_type' => 'user', 'subject_id' => (string) $user->id],
        ['action' => 'auth.logout', 'user_id' => $user->id, 'subject_type' => 'user', 'subject_id' => (string) $user->id],
    ]);
});

test('only administrators open the activity log', function (): void {
    $this->actingAs($this->applicant)->get(route('activity-log'))->assertForbidden();
    $this->actingAs(User::factory()->withGroups(['hv'])->create())->get(route('activity-log'))->assertForbidden();

    $this->actingAs($this->admin)->get(route('activity-log'))->assertOk()->assertSee(__('activity_log.title'));
});

test('the activity log lists the entries newest first, filtered, with links to existing subjects', function (): void {
    $this->actingAs($this->admin);
    $logger = resolve(ActivityLogger::class);
    $logger->record('item.updated', $this->item, ['title' => ['old' => 'Old', 'new' => 'Projector']]);
    $logger->record('lending.rejected', $this->lending);
    $gone = Place::create(['title' => 'Attic']);
    $gone->delete();
    $gone->recordAction('deleted');

    $page = Livewire::test(ActivityLogIndex::class);
    expect($page->viewData('logs')->pluck('action')->all())->toBe(['place.deleted', 'lending.rejected', 'item.updated'])
        ->and(array_values($page->viewData('subjectUrls')))->toEqualCanonicalizing([
            route('lending-view', ['id' => $this->lending->id]),
            route('items-view', ['id' => $this->item->id]),
        ]);
    $page->assertSee('Old → Projector')->assertSee('Attic');

    $page->set('actions', ['item.updated']);
    expect($page->viewData('logs')->pluck('action')->all())->toBe(['item.updated']);

    $page->set('actions', [])->set('search', 'summer');
    expect($page->viewData('logs')->pluck('action')->all())->toBe(['lending.rejected']);

    $page->set('search', '')->set('until', now()->subDay()->format('Y-m-d'));
    expect($page->viewData('logs'))->toHaveCount(0);
});

test('the history of an item shows its entries with the details', function (): void {
    Livewire::actingAs($this->admin)
        ->test(ItemsEdit::class, ['id' => $this->item->id])
        ->set('number', 5)
        ->call('save');

    Livewire::actingAs($this->admin)
        ->test(ItemsView::class, ['id' => $this->item->id])
        ->assertSee(__('activity_log.actions.item.updated'))
        ->assertSee('2 → 5');
});

test('old entries are pruned after the retention', function (): void {
    config(['activity_log.retention_days' => 365, 'activity_log.auth_retention_days' => 30]);
    $logger = resolve(ActivityLogger::class);

    $this->travel(-400)->days();
    $logger->record('item.updated', $this->item);
    $this->travelBack();
    $this->travel(-40)->days();
    $logger->record('auth.login', $this->admin);
    $logger->record('item.retired', $this->item);
    $this->travelBack();
    $logger->record('auth.login', $this->admin);

    Artisan::call('model:prune', ['--model' => [ActivityLog::class]]);

    expect(ActivityLog::orderBy('id')->pluck('action')->all())->toBe(['item.retired', 'auth.login']);
});

test('nothing is pruned without a retention', function (): void {
    config(['activity_log.retention_days' => null, 'activity_log.auth_retention_days' => null]);
    $this->travel(-4000)->days();
    resolve(ActivityLogger::class)->record('auth.login', $this->admin);
    $this->travelBack();

    Artisan::call('model:prune', ['--model' => [ActivityLog::class]]);

    expect(ActivityLog::count())->toBe(1);
});

test('entries are never changed', function (): void {
    $log = resolve(ActivityLogger::class)->record('item.updated', $this->item);

    expect(fn () => $log->update(['action' => 'item.created']))->toThrow(LogicException::class);
});

test('the old edit histories are moved into the activity log', function (): void {
    expect(Artisan::call('migrate:rollback', ['--step' => 1]))->toBe(0);

    DB::table('item_edit_history')->insert([
        ['item' => $this->item->id, 'name' => 'Ada Admin', 'user_id' => $this->admin->id, 'action' => 'add_image', 'date' => '2026-01-02 03:04:05'],
    ]);
    DB::table('lending_edit_history')->insert([
        ['lending' => $this->lending->id, 'name' => 'Former User', 'user_id' => null, 'action' => 'change_status', 'date' => '2026-02-03 04:05:06'],
    ]);

    expect(Artisan::call('migrate'))->toBe(0);

    expect(ActivityLog::orderBy('id')->get()->map(fn (ActivityLog $log): array => [
        ...$log->only(['user_id', 'actor_name', 'action', 'subject_type', 'subject_id', 'subject_label']),
        'created_at' => $log->created_at->format('Y-m-d H:i:s'),
    ])->all())->toBe([
        ['user_id' => $this->admin->id, 'actor_name' => 'Ada Admin', 'action' => 'item.image_added', 'subject_type' => 'item', 'subject_id' => (string) $this->item->id, 'subject_label' => 'Projector', 'created_at' => '2026-01-02 03:04:05'],
        ['user_id' => null, 'actor_name' => 'Former User', 'action' => 'lending.status_changed', 'subject_type' => 'lending', 'subject_id' => (string) $this->lending->id, 'subject_label' => 'Summer party', 'created_at' => '2026-02-03 04:05:06'],
    ]);
});
