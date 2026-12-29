<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\MassPrunable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Date;
use LogicException;

/**
 * One change a person or the system made, written by App\Support\ActivityLogger.
 *
 * @property int $id
 * @property int|null $user_id
 * @property string|null $actor_name
 * @property string $action
 * @property string|null $subject_type
 * @property string|null $subject_id
 * @property string|null $subject_label
 * @property array<string, mixed>|null $details
 * @property string|null $ip
 * @property CarbonImmutable|Carbon $created_at
 */
#[Fillable([
    'user_id',
    'actor_name',
    'action',
    'subject_type',
    'subject_id',
    'subject_label',
    'details',
    'ip',
])]
class ActivityLog extends Model
{
    use MassPrunable;

    public const null UPDATED_AT = null;

    protected static function booted(): void
    {
        static::updating(fn (): never => throw new LogicException('Activity log entries are never changed.'));
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * The entries about one record, oldest first.
     *
     * @param  Builder<static>  $query
     */
    protected function scopeAbout(Builder $query, Model $subject): void
    {
        $query->where('subject_type', $subject->getMorphClass())
            ->where('subject_id', (string) $subject->getKey())->oldest()
            ->orderBy('id');
    }

    /** @return Builder<static> */
    public function prunable(): Builder
    {
        $days = config('activity_log.retention_days');
        $authDays = config('activity_log.auth_retention_days');

        return static::query()->where(function (Builder $query) use ($days, $authDays): void {
            $query->whereRaw('1 = 0')
                ->when($days !== null, fn (Builder $q) => $q->orWhere('created_at', '<', Date::now()->subDays($days)))
                ->when($authDays !== null, fn (Builder $q) => $q->orWhere(fn (Builder $q) => $q
                    ->where('action', 'like', 'auth.%')
                    ->where('created_at', '<', Date::now()->subDays($authDays))));
        });
    }

    protected function casts(): array
    {
        return [
            'details' => 'array',
            'created_at' => 'datetime',
        ];
    }
}
