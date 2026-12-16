<?php

use App\Livewire\Lending\LendingsView;
use App\Models\Group;
use App\Models\GroupRoles;
use App\Models\LendingRequest;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Livewire\Livewire;

beforeEach(function (): void {
    $this->group = Group::create(['title' => 'Technik', 'email' => 'technik@example.org']);
    $this->otherGroup = Group::create(['title' => 'Kultur', 'email' => 'kultur@example.org']);
    GroupRoles::create(['group' => $this->group->id, 'role' => 'ab-technik']);
    GroupRoles::create(['group' => $this->otherGroup->id, 'role' => 'ab-kultur']);

    $this->applicant = User::factory()->create();
    $this->lending = LendingRequest::create([
        'user_id' => $this->applicant->id,
        'name' => $this->applicant->name,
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
        'status' => '1',
    ]);
});

/**
 * @param  list<string>  $groups
 */
function userWithGroups(array $groups): User
{
    return User::factory()->withGroups($groups)->create();
}

dataset('lending actions', [
    // action, users allowed (by key), users denied (by key), state of the lending request the action requires
    'view' => ['view', ['admin', 'hv', 'kv', 'officer', 'applicant'], ['otherOfficer', 'user']],
    'update' => ['update', ['admin', 'hv', 'kv', 'officer'], ['otherOfficer', 'applicant', 'user']],
    'approve as lending officer' => ['approveAsLendingOfficer', ['admin', 'officer'], ['hv', 'kv', 'otherOfficer', 'applicant']],
    'approve as budget officer' => ['approveAsBudgetOfficer', ['admin', 'hv'], ['kv', 'officer', 'applicant']],
    'reject' => ['reject', ['admin', 'hv', 'officer'], ['kv', 'otherOfficer', 'applicant']],
    'set deposit' => ['setDeposit', ['admin', 'hv'], ['kv', 'officer', 'applicant']],
    'confirm deposit paid' => ['confirmDepositPaid', ['admin', 'kv'], ['hv', 'officer', 'applicant'], ['status' => '3', 'deposit' => 50]],
    'issue' => ['issue', ['admin', 'officer'], ['hv', 'kv', 'otherOfficer', 'applicant'], ['status' => '3', 'ab_ok_date' => '2026-11-01', 'hv_ok_date' => '2026-11-01']],
    'take back' => ['takeBack', ['admin', 'officer'], ['hv', 'kv', 'otherOfficer', 'applicant'], ['status' => '4']],
    'withdraw' => ['withdraw', ['applicant'], ['admin', 'hv', 'officer', 'user']],
    'assign user' => ['assignUser', ['admin'], ['hv', 'kv', 'officer']],
    'delete' => ['delete', ['admin'], ['hv', 'kv', 'officer', 'applicant']],
]);

test('lending actions are allowed for the configured roles only', function (string $action, array $allowed, array $denied, array $state = []): void {
    $this->lending->update($state);
    $users = [
        'admin' => userWithGroups(['admin']),
        'hv' => userWithGroups(['hv']),
        'kv' => userWithGroups(['kv']),
        'officer' => userWithGroups(['ab-technik']),
        'otherOfficer' => userWithGroups(['ab-kultur']),
        'applicant' => $this->applicant,
        'user' => userWithGroups([]),
    ];

    foreach ($allowed as $key) {
        expect($users[$key]->can($action, $this->lending))->toBeTrue("{$key} should be allowed to {$action}");
    }
    foreach ($denied as $key) {
        expect($users[$key]->can($action, $this->lending))->toBeFalse("{$key} should not be allowed to {$action}");
    }
})->with('lending actions');

test('a lending request cannot be withdrawn once it is ready', function (): void {
    $this->lending->update(['status' => '3']);

    expect($this->applicant->can('withdraw', $this->lending))->toBeFalse();
});

test('items cannot be changed once the lending is issued', function (): void {
    $officer = userWithGroups(['ab-technik']);
    expect($officer->can('updateItems', $this->lending))->toBeTrue();

    $this->lending->update(['status' => '4']);
    expect($officer->can('updateItems', $this->lending->fresh()))->toBeFalse();
});

test('the applicant cannot approve their own lending request', function (): void {
    $this->withoutExceptionHandling();

    expect(fn () => Livewire::actingAs($this->applicant)
        ->test(LendingsView::class, ['id' => $this->lending->id])
        ->call('setHvOk'))
        ->toThrow(AuthorizationException::class);

    expect($this->lending->refresh()->hv_ok_date)->toBeNull();
});

test('the managed lending list only contains lending requests the user may update', function (): void {
    expect(LendingRequest::managedBy(userWithGroups(['hv']))->count())->toBe(1)
        ->and(LendingRequest::managedBy(userWithGroups(['ab-technik']))->count())->toBe(1)
        ->and(LendingRequest::managedBy(userWithGroups(['ab-kultur']))->count())->toBe(0)
        ->and(LendingRequest::managedBy(userWithGroups([]))->count())->toBe(0);
});

test('every action used by a policy is configured', function (): void {
    foreach (['view', 'update', 'update-items', 'assign-user', 'approve-as-lending-officer', 'approve-as-budget-officer', 'reject', 'set-deposit', 'confirm-deposit-paid', 'issue', 'take-back', 'withdraw', 'export-pdf', 'view-history', 'delete'] as $action) {
        expect(config("permissions.lendings.{$action}"))->toBeArray();
    }

    expect(fn (): bool => userWithGroups([])->hasPermission('lendings.unknown'))->toThrow(InvalidArgumentException::class);
});
