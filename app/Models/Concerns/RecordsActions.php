<?php

namespace App\Models\Concerns;

use App\Support\ActivityLogger;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;

/**
 * Activity log entries for a database row: created and deleted with all its fields,
 * updated with only the fields that changed.
 *
 * @phpstan-require-extends Model
 */
trait RecordsActions
{
    /** Longer texts, mostly rich text, are logged shortened to plain text. */
    private static int $activityLogMaxLength = 200;

    /** Prefix of the logged actions, e.g. "item" for item.created. */
    abstract protected function activityLogName(): string;

    /** The name the entries show, kept once the record is gone. */
    public function activityLogLabel(): ?string
    {
        $label = $this->getAttribute('title');

        return $label === null ? null : (string) $label;
    }

    /**
     * Fields that are not logged, besides the key and the timestamps.
     *
     * @return list<string>
     */
    protected function activityLogExcept(): array
    {
        return [];
    }

    /**
     * Fields holding the key of another record, logged with that record's name.
     *
     * @return array<string, class-string<Model>>
     */
    protected function activityLogReferences(): array
    {
        return [];
    }

    /**
     * Call after the change; "saved" logs created or updated, whichever happened.
     * Other events, e.g. "retired", log $details and, given $before, the changed fields.
     *
     * @param  array<string, mixed>  $details  added to the fields
     * @param  ?array<string, mixed>  $before  activityLogSnapshot() from before the change
     */
    public function recordAction(string $event, array $details = [], ?array $before = null): void
    {
        if ($event === 'saved') {
            $event = $this->wasRecentlyCreated ? 'created' : 'updated';
        }

        $fields = match ($event) {
            'created', 'deleted' => array_filter($this->activityLogSnapshot(), fn (mixed $value): bool => $value !== null && $value !== ''),
            'updated' => ActivityLogger::diff($before ?? $this->activityLogSnapshotOf($this->getPrevious() + $this->getAttributes()), $this->activityLogSnapshot()),
            default => $before === null ? [] : ActivityLogger::diff($before, $this->activityLogSnapshot()),
        };
        if ($event === 'updated' && $fields === [] && $details === []) {
            return;
        }

        resolve(ActivityLogger::class)->record("{$this->activityLogName()}.{$event}", $this, [...$fields, ...$details]);
    }

    /**
     * The logged fields as they are now.
     *
     * @return array<string, mixed>
     */
    public function activityLogSnapshot(): array
    {
        return $this->activityLogSnapshotOf($this->getAttributes());
    }

    /**
     * @param  array<string, mixed>  $attributes
     * @return array<string, mixed>
     */
    private function activityLogSnapshotOf(array $attributes): array
    {
        $except = [$this->getKeyName(), $this->getCreatedAtColumn(), $this->getUpdatedAtColumn(), ...$this->getHidden(), ...$this->activityLogExcept()];
        $references = $this->activityLogReferences();

        $snapshot = [];
        foreach (Arr::except($attributes, array_filter($except)) as $field => $value) {
            $snapshot[$field] = isset($references[$field])
                ? self::activityLogReference($references[$field], $value)
                : self::activityLogValue($value);
        }

        return $snapshot;
    }

    /**
     * @param  class-string<Model>  $class
     */
    private static function activityLogReference(string $class, mixed $key): ?string
    {
        if ($key === null || $key === '') {
            return null;
        }

        $record = $class::query()->whereKey($key)->first();
        $label = match (true) {
            $record === null => null,
            method_exists($record, 'activityLogLabel') => $record->activityLogLabel(),
            default => $record->getAttribute('name') ?? $record->getAttribute('title'),
        };

        return $label === null ? '#'.$key : $label.' (#'.$key.')';
    }

    private static function activityLogValue(mixed $value): mixed
    {
        if (! is_string($value)) {
            return $value;
        }

        if ($value !== strip_tags($value)) {
            $value = trim(html_entity_decode(strip_tags(str_replace(['</p>', '<br>', '</li>'], ' ', $value)), ENT_QUOTES | ENT_HTML5));
            $value = (string) preg_replace('/\s+/u', ' ', $value);
        }

        return Str::limit($value, self::$activityLogMaxLength);
    }
}
