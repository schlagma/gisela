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

    /**
     * An approval is given once, while the lending request is being processed.
     */
    public function approveAsLendingOfficer(User $user, LendingRequest $lending): bool
    {
        return $this->allows($user, 'approve-as-lending-officer', $lending)
            && $this->hasStatus($lending, 1, 2)
            && $lending->ab_ok_date === null;
    }

    /**
     * An approval is given once, while the lending request is being processed.
     */
    public function approveAsBudgetOfficer(User $user, LendingRequest $lending): bool
    {
        return $this->allows($user, 'approve-as-budget-officer', $lending)
            && $this->hasStatus($lending, 1, 2)
            && $lending->hv_ok_date === null;
    }

    /**
     * A lending request can only be rejected until the items are issued.
     */
    public function reject(User $user, LendingRequest $lending): bool
    {
        return $this->allows($user, 'reject', $lending)
            && $this->hasStatus($lending, 1, 2, 3);
    }

    /**
     * Who may reject a lending request may also see why it was rejected.
     */
    public function viewRejection(User $user, LendingRequest $lending): bool
    {
        return $this->allows($user, 'reject', $lending);
    }

    /**
     * The deposit is fixed once the lending is ready for pickup or the deposit is paid.
     */
    public function setDeposit(User $user, LendingRequest $lending): bool
    {
        return $this->allows($user, 'set-deposit', $lending)
            && $this->hasStatus($lending, 1, 2)
            && $lending->deposit_paid_date === null;
    }

    /**
     * A deposit can be paid once, after the lending request was approved.
     */
    public function confirmDepositPaid(User $user, LendingRequest $lending): bool
    {
        return $this->allows($user, 'confirm-deposit-paid', $lending)
            && $this->hasStatus($lending, 3, 4, 5)
            && $lending->deposit > 0
            && $lending->deposit_paid_date === null;
    }

    /**
     * Items are only issued with both approvals and after the deposit, if any, was paid.
     */
    public function issue(User $user, LendingRequest $lending): bool
    {
        return $this->allows($user, 'issue', $lending)
            && $this->hasStatus($lending, 3)
            && $lending->ab_ok_date !== null
            && $lending->hv_ok_date !== null
            && ($lending->deposit <= 0 || $lending->deposit_paid_date !== null);
    }

    /**
     * Only issued items can be taken back.
     */
    public function takeBack(User $user, LendingRequest $lending): bool
    {
        return $this->allows($user, 'take-back', $lending)
            && $this->hasStatus($lending, 4);
    }

    /**
     * A lending request can only be withdrawn until it is ready for pickup.
     */
    public function withdraw(User $user, LendingRequest $lending): bool
    {
        return $this->allows($user, 'withdraw', $lending) && $this->hasStatus($lending, 1, 2);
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

    private function hasStatus(LendingRequest $lending, int ...$statuses): bool
    {
        return in_array((int) $lending->status, $statuses, true);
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
