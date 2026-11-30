<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class InventoryImage extends Model
{
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'inventory_images';

    /**
     * @var array
     */
    protected $fillable = [
        'item_id',
        'filename',
    ];
}
