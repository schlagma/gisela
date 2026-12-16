<?php

namespace App\Pdf;

use App\Models\LendingMessage;
use App\Models\LendingRequest;
use App\Support\RichText;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Number;

/**
 * The record of a lending request: project, applicant, dates, the items
 * lent, approvals, rejection, deposit, issuing and return, and the messages.
 *
 * @phpstan-import-type Cell from PdfDocument
 */
final class LendingPdf extends PdfDocument
{
    /**
     * @param  iterable<\stdClass>  $items  the items as LendingsView loads
     *                                      them: id, title, place_title, number
     * @param  iterable<LendingMessage>  $messages
     */
    public function render(LendingRequest $lending, iterable $items, iterable $messages = []): string
    {
        $title = __('lending.lending').' '.$lending->id;

        $this->begin($title.' – '.$lending->project_name);
        $this->documentTitle($title);
        $this->cursorY += self::PARAGRAPH_GAP;

        $this->keyValues([
            [__('lending.project'), (string) $lending->project_name],
            [__('lending.projectPeriod'), $lending->project_begin.' – '.$lending->project_end],
            [__('lending.projectDescription'), ['html' => RichText::sanitize($lending->project_description)]],
        ]);

        $contact = [];
        if ($lending->organization) {
            $contact[] = [__('lending.organization'), (string) $lending->organization];
        }
        $contact[] = [__('lending.name'), (string) $lending->name];
        $contact[] = [__('lending.address'), (string) $lending->address];
        $contact[] = [__('lending.emailAddress'), self::mailLink((string) $lending->email)];
        if ($lending->phone) {
            $contact[] = [__('lending.phoneNumber'), (string) $lending->phone];
        }
        $this->section(__('lending.contactData'), $contact);

        $this->section(__('lending.pickupAndReturn'), [
            [__('lending.pickup'), $this->date($lending->pickup, 'Y-m-d H:i')],
            [__('lending.return'), $this->date($lending->return, 'Y-m-d H:i')],
        ]);

        $notesByTitle = [
            'lending.pickupNotes' => $lending->pickup_notes,
            'lending.returnNotes' => $lending->return_notes,
            'lending.notes' => $lending->notes,
        ];
        foreach ($notesByTitle as $title => $notes) {
            if (trim(strip_tags((string) $notes)) !== '') {
                $this->sectionHeading(__($title), $this->lineHeight(self::BODY_FONT_SIZE));
                $this->richParagraph(RichText::sanitize($notes));
                $this->cursorY -= self::PARAGRAPH_GAP;
            }
        }

        $this->itemsTable($items);

        $this->section(__('lending.approval'), [
            ['AB-OK', $this->signedOff($lending->ab_name, $lending->ab_ok_date, 'Y-m-d H:i:s')],
            ['HV-OK', $this->signedOff($lending->hv_name, $lending->hv_ok_date, 'Y-m-d H:i:s')],
        ]);

        if ($lending->reject_date || trim(strip_tags((string) $lending->reject_reason)) !== '') {
            $rejection = [];
            if ($lending->reject_date) {
                $rejection[] = [__('lending.rejection'), $this->signedOff($lending->reject_name, $lending->reject_date)];
            }
            if (trim(strip_tags((string) $lending->reject_reason)) !== '') {
                $rejection[] = [__('lending.reasonForRejection'), ['html' => RichText::sanitize($lending->reject_reason)]];
            }
            $this->section(__('lending.rejection'), $rejection);
        }

        $deposit = [[
            __('lending.depositAmount'),
            (string) Number::currency((float) $lending->deposit, in: 'EUR', locale: app()->getLocale()),
        ]];
        if ($lending->deposit > 0) {
            $deposit[] = [__('lending.depositPaid'), $this->signedOff($lending->deposit_paid_name, $lending->deposit_paid_date, 'Y-m-d H:i:s')];
        }
        $this->section(__('lending.deposit'), $deposit);

        $status = (int) $lending->status;
        $issuedDate = $lending->getAttribute('issued_date');
        $returnedDate = $lending->getAttribute('returned_date');
        if ($issuedDate || in_array($status, [3, 4, 5], true)) {
            $handover = [[__('lending.issued'), $this->signedOff($lending->getAttribute('issued_name'), $issuedDate)]];
            if ($returnedDate || in_array($status, [4, 5], true)) {
                $handover[] = [__('lending.takenBack'), $this->signedOff($lending->getAttribute('returned_name'), $returnedDate)];
            }
            $this->section(__('lending.issuingAndReturning'), $handover);
        }

        $this->messages($messages);

        return $this->finish();
    }

    /**
     * A section heading followed by a key-value block, kept together.
     *
     * @param  list<array{0: string, 1: Cell}>  $rows
     */
    private function section(string $heading, array $rows): void
    {
        $this->sectionHeading($heading, $this->keyValuesMinimum($rows));
        $this->keyValues($rows);
    }

    /**
     * @param  iterable<\stdClass>  $items
     */
    private function itemsTable(iterable $items): void
    {
        $locale = app()->getLocale();

        $rows = [];
        foreach ($items as $item) {
            $rows[] = [
                'id' => (string) $item->id,
                'title' => (string) $item->title,
                'place' => (string) $item->place_title,
                'number' => (string) Number::format((int) $item->number, locale: $locale),
            ];
        }

        $columns = $this->placeColumns([
            ['key' => 'id', 'label' => __('inventory.inventoryNumberShort'), 'fit' => true],
            ['key' => 'title', 'label' => __('inventory.title'), 'weight' => 3.0],
            ['key' => 'place', 'label' => __('inventory.place'), 'weight' => 2.0],
            ['key' => 'number', 'label' => __('inventory.number'), 'fit' => true, 'align' => 'R'],
        ], $rows);

        $this->sectionHeading(__('lending.items'), $this->tableMinimum($columns, $rows));
        $this->table($columns, $rows);
    }

    /**
     * The messages, oldest first: who and when in a line of its own, the
     * message below it.
     *
     * @param  iterable<LendingMessage>  $messages
     */
    private function messages(iterable $messages): void
    {
        $first = true;
        foreach ($messages as $message) {
            $byline = $message->name.' ('.$this->date($message->date, 'Y-m-d H:i:s').')';

            $this->font('B', self::BODY_FONT_SIZE);
            $bylineHeight = $this->measure($byline, $this->contentWidth);
            $keep = $bylineHeight + self::SPACE + $this->lineHeight(self::BODY_FONT_SIZE);

            if ($first) {
                $this->sectionHeading(__('lending.messages'), $keep);
                $first = false;
            } else {
                $this->cursorY += self::BLOCK_GAP;
                $this->ensureSpace($keep);
            }

            $this->beginTag('Div');

            $this->font('B', self::BODY_FONT_SIZE);
            $this->beginTag('P');
            $this->text($byline, self::MARGIN_LEFT, $this->cursorY, $this->contentWidth, color: self::COLOR_ZINC_700);
            $this->endTag();
            $this->cursorY += $bylineHeight + self::SPACE;

            $this->cursorY = $this->html(RichText::sanitize($message->text), self::BODY_FONT_SIZE);

            $this->endTag();
        }
    }

    /**
     * "Name (date)" for a step someone signed off, or "Pending" while nobody has.
     */
    private function signedOff(mixed $name, mixed $date, string $format = 'Y-m-d H:i'): string
    {
        if (! $date) {
            return __('lending.pending');
        }

        return trim((is_scalar($name) ? (string) $name : '').' ('.$this->date($date, $format).')');
    }

    private function date(mixed $value, string $format): string
    {
        if ($value === null || $value === '') {
            return '';
        }

        if (! $value instanceof \DateTimeInterface && ! is_string($value)) {
            return '';
        }

        return Date::parse($value)->format($format);
    }
}
