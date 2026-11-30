<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;

#[Fillable([
    'item_id',
    'filename',
])]
#[Table(name: 'inventory_images')]
class InventoryImage extends Model {}
