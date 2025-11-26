<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ItemEditHistory extends Model
{
    protected $table = 'item_edit_history';

    protected $fillable = [
        'item',
        'name',
        'username',
        'action',
        'date',
    ];
}
