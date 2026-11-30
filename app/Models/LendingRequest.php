<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LendingRequest extends Model
{
    protected $table = 'lending_requests';

    protected $fillable = [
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
    ];

    /**
     * The user this record belongs to.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Limit the query to the lending requests the user may update, matching LendingRequestPolicy::update().
     */
    public function scopeManagedBy(Builder $query, User $user): void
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
