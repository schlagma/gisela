<?php

namespace App\Pdf;

use App\Models\Item;
use Illuminate\Support\Number;

/**
 * The data sheet of a single inventory item.
 *
 * @phpstan-import-type Cell from PdfDocument
 */
final class ItemPdf extends PdfDocument
{
    /**
     * @param  Item  $item  the item as ItemsView loads it: category, place and
     *                      group hold the joined titles instead of the ids
     */
    public function render(Item $item, ?Item $parentItem = null): string
    {
        $title = (string) $item->title;

        $this->begin($title);
        $this->documentTitle($title);
        $this->cursorY += self::PARAGRAPH_GAP;
        $this->keyValues($this->rows($item, $parentItem));

        return $this->finish();
    }

    /**
     * @return list<array{0: string, 1: Cell}>
     */
    private function rows(Item $item, ?Item $parentItem): array
    {
        $locale = app()->getLocale();

        $rows = [[__('inventory.inventoryNumber'), (string) Number::format((int) $item->id, locale: $locale)]];

        if ($item->description) {
            $rows[] = [__('inventory.description'), ['html' => (string) $item->description]];
        }

        if ($item->condition) {
            $rows[] = [__('inventory.condition'), ['html' => (string) $item->condition]];
        }

        $rows[] = [__('inventory.category'), (string) $item->getAttribute('category')];
        $rows[] = [__('inventory.place'), (string) $item->getAttribute('place')];
        $rows[] = [__('inventory.group'), (string) $item->getAttribute('group')];
        $rows[] = [__('inventory.number'), (string) Number::format((int) $item->number, locale: $locale)];

        foreach ([
            'date_of_receipt' => 'inventory.dateOfReceipt',
            'date_of_retirement' => 'inventory.dateOfRetirement',
            'date_of_accounting' => 'inventory.dateOfAccounting',
        ] as $attribute => $label) {
            if ($item->getAttribute($attribute)) {
                $rows[] = [__($label), (string) $item->getAttribute($attribute)];
            }
        }

        if ($item->acquisition_cost) {
            $rows[] = [
                __('inventory.acquisitionCost'),
                (string) Number::currency((float) $item->acquisition_cost, in: 'EUR', locale: $locale),
            ];
        }

        $projects = self::decodeList($item->getAttribute('project'));
        if ($projects !== []) {
            $rows[] = [__('inventory.project'), self::links($projects, self::configString('app.project_base_url'))];
        }

        $receipts = self::decodeList($item->getAttribute('receipt'));
        if ($receipts !== []) {
            $rows[] = [__('inventory.receipt'), self::links($receipts, self::configString('app.receipt_base_url'))];
        }

        if ($item->supplier) {
            $rows[] = [__('inventory.supplier'), (string) $item->supplier];
        }

        if ($item->guarantee_until) {
            $rows[] = [__('inventory.guaranteeUntil'), (string) $item->guarantee_until];
        }

        $rows[] = [__('inventory.borrowable'), $item->borrowable ? __('common.yes') : __('common.no')];

        if ($item->parent_item) {
            $rows[] = [__('inventory.partOf'), trim(($parentItem->title ?? '').' ('.$item->parent_item.')')];
        }

        return $rows;
    }
}
