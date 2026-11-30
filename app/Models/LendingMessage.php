<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LendingMessage extends Model
{
    protected $table = 'lending_messages';

    protected $fillable = [
        'lending',
        'name',
        'user_id',
        'date',
        'text',
    ];

    /**
     * The user this record belongs to.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
