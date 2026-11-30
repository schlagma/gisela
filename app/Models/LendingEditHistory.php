<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Columns added by the migration replacing usernames with user IDs:
 *
 * @property int|null $user_id
 */
#[Fillable([
    'lending',
    'name',
    'user_id',
    'action',
    'date',
])]
#[Table(name: 'lending_edit_history')]
class LendingEditHistory extends Model
{
    /**
     * The user this record belongs to.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
