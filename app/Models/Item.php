<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;

#[Fillable([
    'title',
    'description',
    'condition',
    'category',
    'place',
    'group',
    'number',
    'date_of_receipt',
    'date_of_retirement',
    'date_of_accounting',
    'acquisition_cost',
    'project',
    'receipt',
    'supplier',
    'guarantee_until',
    'next_technical_inspection',
    'borrowable',
    'image',
    'parent_item',
])]
#[Table(name: 'items')]
class Item extends Model {}
