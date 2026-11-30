<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Columns added by the migration replacing usernames with user IDs:
 *
 * @property int|null $user_id
 * @property int|null $ab_user_id
 * @property int|null $hv_user_id
 * @property int|null $deposit_paid_user_id
 * @property int|null $issued_user_id
 * @property int|null $returned_user_id
 */
#[Fillable([
    'user_id',
    'name',
    'email',
    'phone',
    'address',
    'organization',
    'project_name',
    'project_description',
    'project_begin',
    'project_end',
    'pickup',
    'return',
    'notes',
    'terms_accepted',
    'items',
    'group_id',
    'status',
    'deposit',
    'deposit_paid_date',
    'deposit_paid_name',
    'deposit_paid_user_id',
    'ab_ok_date',
    'ab_name',
    'ab_user_id',
    'hv_ok_date',
    'hv_name',
    'hv_user_id',
    'reject_date',
    'reject_name',
    'reject_reason',
    'messages',
])]
#[Table(name: 'lending_requests')]
class LendingRequest extends Model
{
    /**
     * The user this record belongs to.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Limit the query to the lending requests the user may update, matching LendingRequestPolicy::update().
     *
     * @param  Builder<static>  $query
     */
    protected function scopeManagedBy(Builder $query, User $user): void
    {
        $allowedRoles = config('permissions.lendings.update');

        // A global role allows updating the lending requests of all groups
        if (array_intersect($allowedRoles, $user->globalRoles()) !== []) {
            return;
        }

        if (in_array('lending_officer', $allowedRoles, true)) {
            $query->whereIn('lending_requests.group_id', $user->lendingOfficerGroupIds());

            return;
        }

        $query->whereRaw('1 = 0');
    }
}
