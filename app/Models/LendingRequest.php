<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LendingRequest extends Model
{
    protected $table = 'lending_requests';

    protected $fillable = [
        'username',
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
        'ab_ok_date',
        'ab_name',
        'hv_ok_date',
        'hv_name',
        'reject_date',
        'reject_name',
        'reject_reason',
        'messages',
    ];
}
