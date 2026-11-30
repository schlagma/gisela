<?php

namespace App\Policies;

use App\Models\LendingRequest;
use App\Models\User;

/**
 * Checks the actions on lending requests. Which roles may perform an action
 * is configured in config/permissions.php; this policy adds the conditions
 * resulting from the state of the lending request.
 */
class LendingRequestPolicy
{
    public function view(User $user, LendingRequest $lending): bool
    {
        return $this->allows($user, 'view', $lending);
    }

    public function update(User $user, LendingRequest $lending): bool
    {
        return $this->allows($user, 'update', $lending);
    }

    /**
     * Items can only be changed until the lending is ready for pickup.
     */
    public function updateItems(User $user, LendingRequest $lending): bool
    {
        return $this->allows($user, 'update-items', $lending) && (int) $lending->status <= 3;
    }

    public function assignUser(User $user, LendingRequest $lending): bool
    {
        return $this->allows($user, 'assign-user', $lending);
    }

    public function approveAsLendingOfficer(User $user, LendingRequest $lending): bool
    {
        return $this->allows($user, 'approve-as-lending-officer', $lending);
    }

    public function approveAsBudgetOfficer(User $user, LendingRequest $lending): bool
    {
        return $this->allows($user, 'approve-as-budget-officer', $lending);
    }

    public function reject(User $user, LendingRequest $lending): bool
    {
        return $this->allows($user, 'reject', $lending);
    }

    public function setDeposit(User $user, LendingRequest $lending): bool
    {
        return $this->allows($user, 'set-deposit', $lending);
    }

    public function confirmDepositPaid(User $user, LendingRequest $lending): bool
    {
        return $this->allows($user, 'confirm-deposit-paid', $lending);
    }

    public function issue(User $user, LendingRequest $lending): bool
    {
        return $this->allows($user, 'issue', $lending);
    }

    public function takeBack(User $user, LendingRequest $lending): bool
    {
        return $this->allows($user, 'take-back', $lending);
    }

    /**
     * A lending request can only be withdrawn until it is ready for pickup.
     */
    public function withdraw(User $user, LendingRequest $lending): bool
    {
        return $this->allows($user, 'withdraw', $lending) && in_array((int) $lending->status, [1, 2], true);
    }

    public function exportPdf(User $user, LendingRequest $lending): bool
    {
        return $this->allows($user, 'export-pdf', $lending);
    }

    public function viewHistory(User $user, LendingRequest $lending): bool
    {
        return $this->allows($user, 'view-history', $lending);
    }

    public function delete(User $user, LendingRequest $lending): bool
    {
        return $this->allows($user, 'delete', $lending);
    }

    /**
     * Whether the user may perform the action, as lending officer of the
     * lending's group and as applicant where applicable.
     */
    private function allows(User $user, string $action, LendingRequest $lending): bool
    {
        $isApplicant = $lending->user_id !== null && (int) $lending->user_id === (int) $user->id;

        return $user->hasPermission('lendings.'.$action, $lending->group_id, $isApplicant ? ['applicant'] : []);
    }
}
