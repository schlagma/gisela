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
    'email',
    'locale',
])]
#[Table(name: 'groups')]
class Group extends Model
{
    use RecordsActions;

    protected function activityLogName(): string
    {
        return 'group';
    }
}
