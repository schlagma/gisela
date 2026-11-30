<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;

#[Fillable([
    'title',
    'description',
    'latitude',
    'longitude',
])]
#[Table(name: 'places')]
class Place extends Model {}
