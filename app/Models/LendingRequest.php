<?php

namespace App\Models;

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
}
