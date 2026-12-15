<?php

namespace App\Pdf;

use App\Support\RichText;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Number;

/**
 * The inventory list of the export page: one row per item with the columns
 * the user selected, and the sum of the acquisition costs when that column
 * is part of it.
 *
 * The page turns to landscape once the selected columns no longer fit side
 * by side on a portrait page, and the type steps down while they do not fit
 * a landscape one. Description and condition, the long rich text columns,
 * take the largest share of the spare width.
 *
 * @phpstan-import-type Cell from PdfDocument
 * @phpstan-import-type Column from PdfDocument
 */
final class InventoryExportPdf extends PdfDocument
{
    /** Columns in the order the list shows them. */
    public const array COLUMNS = [
        'id',
        'title',
        'description',
        'condition',
        'category',
        'place',
        'group',
        'number',
        'date_of_receipt',
        'date_of_retirement',
        'date_of_accounting',
        'acquisition_cost',
        'project',
        'receipt',
        'supplier',
        'guarantee_until',
        'next_technical_inspection',
        'borrowable',
        'parent_item',
    ];

    /**
     * Font sizes the list may be set in, in pt, largest first. The list is
     * denser than a data sheet - many columns, many rows - so it starts a step
     * below the body text, and it steps down further while the selected
     * columns still do not fit across a landscape page.
     */
    private const array EXPORT_FONT_SIZES = [9.0, 8.0, 7.0];

    /** Width of the text column on an A4 page, portrait and landscape, in mm. */
    private const float PORTRAIT_WIDTH = 210.0 - self::MARGIN_LEFT - self::MARGIN_RIGHT;

    private const float LANDSCAPE_WIDTH = 297.0 - self::MARGIN_LEFT - self::MARGIN_RIGHT;

    /**
     * @param  iterable<\stdClass>  $items  rows of the export query
     * @param  list<string>  $columns  keys of self::COLUMNS to show
     * @param  list<string>  $filters  what the list was filtered by, for the
     *                                 line under the title
     */
    public function render(iterable $items, array $columns, array $filters = []): string
    {
        $definitions = $this->columnDefinitions(array_values(array_filter(
            self::COLUMNS,
            static fn (string $key): bool => in_array($key, $columns, true),
        )));

        $rows = [];
        $total = 0.0;
        foreach ($items as $item) {
            $rows[] = $this->row($item, $definitions);
            $total += (float) ($item->acquisition_cost ?? 0);
        }

        $footer = in_array('acquisition_cost', $columns, true)
            ? ['acquisition_cost' => $this->currency($total)]
            : null;

        $title = __('inventory.inventory');

        // Measuring needs a document to measure in; it is started again in
        // portrait below when the table turns out to fit one.
        $this->begin($title, 'L');
        $size = $this->fontSize($definitions, $rows, $footer);

        if ($this->minimumTableWidth($definitions, $rows, $size, $footer) <= self::PORTRAIT_WIDTH) {
            $this->begin($title, 'P');
        }

        $this->documentTitle($title);
        $this->paragraph(implode(' | ', [date('Y-m-d H:i'), ...$filters]), self::COLOR_ZINC_600);
        $this->cursorY += self::PARAGRAPH_GAP;

        if ($rows === [] || $definitions === []) {
            $this->paragraph(__('common.noEntriesFound'));

            return $this->finish();
        }

        $this->table($this->placeColumns($definitions, $rows, $size, $footer), $rows, $footer, $size);

        return $this->finish();
    }

    /**
     * The largest size at which every selected column fits across a
     * landscape page with the text columns at their floor. When none does,
     * the smallest size it is, and the columns shrink in proportion.
     *
     * @param  list<Column>  $definitions
     * @param  list<array<string, Cell>>  $rows
     * @param  array<string, Cell>|null  $footer
     */
    private function fontSize(array $definitions, array $rows, ?array $footer): float
    {
        foreach (self::EXPORT_FONT_SIZES as $size) {
            if ($this->minimumTableWidth($definitions, $rows, $size, $footer) <= self::LANDSCAPE_WIDTH) {
                return $size;
            }
        }

        return self::EXPORT_FONT_SIZES[count(self::EXPORT_FONT_SIZES) - 1];
    }

    /**
     * Dates, numbers and amounts are fitted to their widest value; text
     * columns get a minimum (in mm at the table size, following the type) and
     * a share of the rest.
     *
     * @param  list<string>  $keys
     * @return list<Column>
     */
    private function columnDefinitions(array $keys): array
    {
        $fit = ['fit' => true];
        $text = ['weight' => 1.0, 'min' => 18.0];
        $rich = ['weight' => 3.0, 'min' => 36.0];

        $definitions = [
            'id' => ['label' => __('inventory.inventoryNumberShort')] + $fit,
            'title' => ['label' => __('inventory.title'), 'weight' => 1.5, 'min' => 26.0],
            'description' => ['label' => __('inventory.description')] + $rich,
            'condition' => ['label' => __('inventory.condition')] + $rich,
            'category' => ['label' => __('inventory.category')] + $text,
            'place' => ['label' => __('inventory.place')] + $text,
            'group' => ['label' => __('inventory.group')] + $text,
            'number' => ['label' => __('inventory.number'), 'align' => 'R'] + $fit,
            'date_of_receipt' => ['label' => __('inventory.dateOfReceipt')] + $fit,
            'date_of_retirement' => ['label' => __('inventory.dateOfRetirement')] + $fit,
            'date_of_accounting' => ['label' => __('inventory.dateOfAccounting')] + $fit,
            'acquisition_cost' => ['label' => __('inventory.acquisitionCostShort'), 'align' => 'R'] + $fit,
            'project' => ['label' => __('inventory.project'), 'weight' => 1.0, 'min' => 12.0],
            'receipt' => ['label' => __('inventory.receipt'), 'weight' => 1.0, 'min' => 12.0],
            'supplier' => ['label' => __('inventory.supplier')] + $text,
            'guarantee_until' => ['label' => __('inventory.guaranteeUntil')] + $fit,
            'next_technical_inspection' => ['label' => __('inventory.nextTechnicalInspection')] + $fit,
            'borrowable' => ['label' => __('inventory.borrowable')] + $fit,
            'parent_item' => ['label' => __('inventory.partOf')] + $fit,
        ];

        $columns = [];
        foreach ($keys as $key) {
            $columns[] = ['key' => $key] + $definitions[$key];
        }

        return $columns;
    }

    /**
     * @param  list<Column>  $columns
     * @return array<string, Cell>
     */
    private function row(\stdClass $item, array $columns): array
    {
        $row = [];
        foreach ($columns as $column) {
            $key = $column['key'];
            $value = $item->{$key} ?? null;

            $row[$key] = match ($key) {
                'description', 'condition' => ['html' => RichText::sanitize(is_string($value) ? $value : null)],
                'acquisition_cost' => $value === null ? '' : $this->currency((float) $value),
                'project', 'receipt' => implode(', ', array_map(
                    static fn (mixed $entry): string => is_scalar($entry) ? (string) $entry : '',
                    self::decodeList($value),
                )),
                'guarantee_until', 'next_technical_inspection' => is_string($value) && $value !== ''
                    ? Date::parse($value)->format('Y-m-d')
                    : '',
                'borrowable' => $value ? __('common.yes') : __('common.no'),
                default => is_scalar($value) ? (string) $value : '',
            };
        }

        return $row;
    }

    private function currency(float $amount): string
    {
        return (string) Number::currency($amount, in: 'EUR', locale: app()->getLocale());
    }
}
