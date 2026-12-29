<?php

namespace App\Support;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

/** Records what a person or the system changed, see App\Models\ActivityLog. */
class ActivityLogger
{
    /** Keys whose values never reach the log, at any depth. */
    private const string SENSITIVE_KEYS = '/password|secret|token/i';

    /**
     * @param  array<string, mixed>  $details
     * @param  User|null  $actor  acting instead of the logged in user
     */
    public function record(
        string $action,
        ?Model $subject = null,
        array $details = [],
        ?string $label = null,
        ?User $actor = null,
    ): ActivityLog {
        $actor ??= Auth::user();
        $actor = $actor instanceof User ? $actor : null;

        if ($label === null && $subject instanceof Model && method_exists($subject, 'activityLogLabel')) {
            $label = $subject->activityLogLabel();
        }

        return ActivityLog::create([
            'user_id' => $actor?->id,
            'actor_name' => $actor?->name,
            'action' => $action,
            'subject_type' => $subject?->getMorphClass(),
            'subject_id' => $subject instanceof Model ? (string) $subject->getKey() : null,
            'subject_label' => $label === null ? null : mb_substr($label, 0, 255),
            'details' => $details === [] ? null : $this->redact($details),
            'ip' => app()->runningInConsole() ? null : request()->ip(),
        ]);
    }

    /**
     * The fields that differ, as old and new value. An empty string and null count as the same.
     *
     * @param  array<string, mixed>  $before
     * @param  array<string, mixed>  $after
     * @return array<string, array{old: mixed, new: mixed}>
     */
    public static function diff(array $before, array $after): array
    {
        $changes = [];
        foreach (array_unique([...array_keys($before), ...array_keys($after)]) as $key) {
            $old = $before[$key] ?? null;
            $new = $after[$key] ?? null;
            if (! self::same($old, $new)) {
                $changes[$key] = ['old' => $old, 'new' => $new];
            }
        }

        return $changes;
    }

    private static function same(mixed $old, mixed $new): bool
    {
        if ($old === '' || $old === []) {
            $old = null;
        }
        if ($new === '' || $new === []) {
            $new = null;
        }

        return match (true) {
            is_numeric($old) && is_numeric($new) => (float) $old === (float) $new,
            is_scalar($old) && is_scalar($new) => (string) $old === (string) $new,
            default => $old === $new,
        };
    }

    /**
     * @param  array<array-key, mixed>  $values
     * @return array<array-key, mixed>
     */
    private function redact(array $values): array
    {
        foreach ($values as $key => $value) {
            if (is_string($key) && preg_match(self::SENSITIVE_KEYS, $key)) {
                $values[$key] = '[redacted]';
            } elseif (is_array($value)) {
                $values[$key] = $this->redact($value);
            }
        }

        return $values;
    }
}
