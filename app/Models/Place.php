<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use MatanYadaev\EloquentSpatial\Objects\Point;
use MatanYadaev\EloquentSpatial\Traits\HasSpatial;

class Place extends Model
{
    protected $table = 'places';

    protected $fillable = [
        'title',
        'description',
        'latitude',
        'logitude',
    ];
}
