<?php

namespace App\Policies;

use App\Models\Item;
use App\Models\User;

/**
 * Checks the actions on items. Which roles may perform an action is
 * configured in config/permissions.php.
 */
class ItemPolicy
{
    public function create(User $user): bool
    {
        return $user->hasPermission('items.create');
    }

    public function update(User $user, Item $item): bool
    {
        return $this->allows($user, 'update', $item);
    }

    public function retire(User $user, Item $item): bool
    {
        return $this->allows($user, 'retire', $item);
    }

    public function viewHistory(User $user, Item $item): bool
    {
        return $this->allows($user, 'view-history', $item);
    }

    public function viewLendings(User $user, Item $item): bool
    {
        return $this->allows($user, 'view-lendings', $item);
    }

    /**
     * Whether the user may perform the action, as lending officer of the item's group where applicable.
     */
    private function allows(User $user, string $action, Item $item): bool
    {
        return $user->hasPermission('items.'.$action, $item->group);
    }
}
