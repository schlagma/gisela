<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;

#[Fillable([
    'lending',
    'item',
    'number',
])]
#[Table(name: 'lending_items')]
class LendingItem extends Model {}
