<?php

namespace App\Models;

use App\Models\Concerns\RecordsActions;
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
class Item extends Model
{
    use RecordsActions;

    protected function activityLogName(): string
    {
        return 'item';
    }

    /** @return list<string> */
    protected function activityLogExcept(): array
    {
        // unused, the images live in inventory_images
        return ['image'];
    }

    /** @return array<string, class-string<Model>> */
    protected function activityLogReferences(): array
    {
        return [
            'group' => Group::class,
            'category' => Category::class,
            'place' => Place::class,
            'parent_item' => Item::class,
        ];
    }
}
