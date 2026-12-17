<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;

#[Fillable([
    'id',
    'title',
    'description',
    'email',
    'locale',
])]
#[Table(name: 'groups')]
class Group extends Model {}
