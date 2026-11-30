<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LendingEditHistory extends Model
{
    protected $table = 'lending_edit_history';

    protected $fillable = [
        'lending',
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
