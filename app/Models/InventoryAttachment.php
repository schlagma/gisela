<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;

#[Fillable([
    'item_id',
    'title',
    'filename',
])]
#[Table(name: 'inventory_attachments')]
class InventoryAttachment extends Model {}
