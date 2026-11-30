<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;

#[Fillable([
    'type',
    'text_de',
    'text_en',
    'text_nl',
])]
#[Table(name: 'legal_texts')]
class LegalText extends Model {}
