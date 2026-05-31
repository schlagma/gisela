<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LegalText extends Model
{
    protected $table = 'legal_texts';

    protected $fillable = [
        'type',
        'text_de',
        'text_en',
        'text_nl',
    ];
}
