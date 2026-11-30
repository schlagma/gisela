<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\WithoutIncrementing;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Links a session at the OpenID Connect provider (its "sid") to the Laravel
 * session it was used to log in, so a back-channel logout can end it.
 *
 * @property string $sid
 * @property string $session_id
 * @property int $user_id
 */
#[Fillable(['sid', 'session_id', 'user_id'])]
#[WithoutIncrementing]
class OidcSession extends Model
{
    protected $primaryKey = 'sid';

    protected $keyType = 'string';

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
