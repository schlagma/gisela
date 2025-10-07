<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LendingItem extends Model
{
    protected $table = 'lending_items';

    protected $fillable = [
        'lending',
        'item',
        'number',
    ];
}
