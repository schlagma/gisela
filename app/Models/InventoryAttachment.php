<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class InventoryAttachment extends Model
{
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'inventory_attachments';

    /**
     * @var array
     */
    protected $fillable = [
        'item_id',
        'title',
        'filename',
    ];
}
