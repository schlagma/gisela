<?php

namespace App\Models;

use App\Models\Concerns\RecordsActions;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;

#[Fillable([
    'id',
    'title',
    'description',
])]
#[Table(name: 'categories')]
class Category extends Model
{
    use RecordsActions;

    protected function activityLogName(): string
    {
        return 'category';
    }
}
