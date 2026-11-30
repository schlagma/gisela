<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LendingMessage extends Model
{
    protected $table = 'lending_messages';

    protected $fillable = [
        'lending',
        'name',
        'username',
        'date',
        'text',
    ];
}
