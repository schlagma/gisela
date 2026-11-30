<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ItemEditHistory extends Model
{
    protected $table = 'item_edit_history';

    protected $fillable = [
        'item',
        'name',
        'user_id',
        'action',
        'date',
    ];

    /**
     * The user this record belongs to.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
