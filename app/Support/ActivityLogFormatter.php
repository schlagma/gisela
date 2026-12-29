<?php

namespace App\Support;

use Illuminate\Support\Facades\Lang;

/** How activity log entries read on the page and in the histories. */
class ActivityLogFormatter
{
    /** Fields stored as 0 and 1 or as booleans. */
    private const array BOOLEAN_FIELDS = ['borrowable', 'terms_accepted'];

    public static function action(string $action): string
    {
        return Lang::has('activity_log.actions.'.$action) ? __('activity_log.actions.'.$action) : $action;
    }

    public static function icon(string $action): string
    {
        return match (explode('.', $action, 2)[1] ?? '') {
            'created', 'role_added', 'items_added' => 'plus',
            'image_added' => 'image-plus',
            'image_removed' => 'image-minus',
            'attachment_added' => 'file-plus-corner',
            'attachment_removed' => 'file-minus-corner',
            'retired', 'deleted', 'role_removed', 'items_removed' => 'trash-2',
            'deposit_set', 'deposit_paid' => 'coins',
            'status_changed', 'approved_by_lending_officer', 'approved_by_budget_officer', 'issued', 'returned' => 'chevrons-right',
            'approvals_reset', 'withdrawn' => 'undo-2',
            'rejected' => 'ban',
            'message_sent' => 'send',
            'login' => 'log-in',
            'logout', 'backchannel_logout' => 'log-out',
            default => 'pencil',
        };
    }

    /** The field's translated name, its key when there is none. */
    public static function field(string $field): string
    {
        return Lang::has('activity_log.fields.'.$field) ? __('activity_log.fields.'.$field) : $field;
    }

    /** A logged value as text. */
    public static function value(string $field, mixed $value): string
    {
        if ($field === 'status' && is_numeric($value)) {
            return self::status((int) $value);
        }
        if (in_array($field, self::BOOLEAN_FIELDS, true) && ($value === null || is_bool($value) || is_numeric($value))) {
            return __((bool) $value ? 'common.yes' : 'common.no');
        }
        // the project and receipt numbers of an item are stored as JSON lists
        if (is_string($value) && str_starts_with($value, '[') && is_array($list = json_decode($value, true))) {
            $value = $list;
        }

        return match (true) {
            $value === null, $value === '', $value === [] => '–',
            is_bool($value) => __($value ? 'common.yes' : 'common.no'),
            is_array($value) => implode(', ', array_map(
                fn (mixed $item): string => is_scalar($item) ? (string) $item : (string) json_encode($item, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                $value,
            )),
            default => (string) $value,
        };
    }

    /** Whether a detail holds an old and a new value. */
    public static function isChange(mixed $value): bool
    {
        return is_array($value) && count($value) === 2 && array_key_exists('old', $value) && array_key_exists('new', $value);
    }

    private static function status(int $status): string
    {
        return match ($status) {
            1 => __('lending.submitted'),
            2 => __('lending.inProcess'),
            3 => __('lending.ready'),
            4 => __('lending.borrowed'),
            5 => __('lending.returned'),
            6 => __('lending.withdrawn'),
            7 => __('lending.rejected'),
            default => (string) $status,
        };
    }
}
