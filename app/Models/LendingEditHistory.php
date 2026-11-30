<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LendingEditHistory extends Model
{
    protected $table = 'lending_edit_history';

    protected $fillable = [
        'lending',
        'name',
        'username',
        'action',
        'date',
    ];
}
