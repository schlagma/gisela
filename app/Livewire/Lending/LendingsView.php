<?php

namespace App\Livewire\Lending;

use App\Mail\LendingReady;
use App\Models\ActivityLog;
use App\Models\Group;
use App\Models\InventoryImage;
use App\Models\LendingMessage;
use App\Models\LendingRequest;
use App\Models\User;
use App\Pdf\LendingPdf;
use App\Support\RichText;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Symfony\Component\HttpFoundation\StreamedResponse;

class LendingsView extends Component
{
    #[Locked]
    public int $id;

    #[Locked]
    public ?LendingRequest $lending = null;

    /** @var Collection<int, \stdClass>|null */
    #[Locked]
    public ?Collection $items = null;

    /** @var string|null */
    public $rejectReason;

    /** @var string|float|null */
    public $deposit;

    /** @var array<string, mixed>|null */
    public $lastEdited;

    /** @var list<array{name: string|null, user_id: int|null, date: string, action: string|null, text: string|null}> */
    public $messages = [];

    /**
     * The actions shown between the messages, to everyone who may view the lending request.
     */
    private const array TIMELINE_ACTIONS = [
        'lending.created',
        'lending.status_changed',
        'lending.approved_by_lending_officer',
        'lending.approved_by_budget_officer',
        'lending.approvals_reset',
        'lending.deposit_set',
        'lending.deposit_paid',
        'lending.issued',
        'lending.returned',
        'lending.withdrawn',
        'lending.rejected',
    ];

    /** @var string|null */
    public $newMessageText;

    public function mount(int $id): void
    {
        $this->id = $id;

        $lending = $this->lendingRequest();
        $this->authorize('view', $lending);

        // Initialise the inputs once; render() must not overwrite unsaved input
        $this->rejectReason = RichText::sanitize($lending->reject_reason);
        $this->deposit = $lending->deposit;
    }

    /**
     * Return the authenticated user; all routes of this component require authentication.
     */
    private function currentUser(): User
    {
        return auth()->user() ?? abort(401);
    }

    /**
     * Load the lending request from the database, so authorization never relies on client state.
     */
    private function lendingRequest(): LendingRequest
    {
        return LendingRequest::findOrFail($this->id);
    }

    /**
     * The items of this lending request with their place.
     *
     * @return Collection<int, \stdClass>
     */
    private function lendingItems(): Collection
    {
        return DB::table('lending_items')
            ->where('lending', $this->id)
            ->join('items', 'items.id', '=', 'lending_items.item')
            ->join('places', 'places.id', '=', 'items.place')
            ->select(
                'items.id',
                'items.title',
                'items.image',
                'items.number as max_number',
                'places.id as place_id',
                'places.title as place_title',
                'lending_items.number',
            )
            ->get();
    }

    private function loadMessages(LendingRequest $lending): void
    {
        $messages = [];
        foreach (LendingMessage::where('lending', $this->id)->orderBy('date')->get() as $message) {
            $messages[] = [
                'name' => $message->name,
                'user_id' => $message->user_id,
                'date' => (string) $message->date,
                'action' => null,
                'text' => RichText::sanitize($message->text),
            ];
        }

        foreach (ActivityLog::about($lending)->whereIn('action', self::TIMELINE_ACTIONS)->get() as $entry) {
            $messages[] = [
                'name' => $entry->actor_name,
                'user_id' => $entry->user_id,
                'date' => $entry->created_at->format('Y-m-d H:i:s'),
                'action' => $entry->action,
                'text' => null,
            ];
        }

        usort($messages, fn (array $a, array $b): int => strcmp($a['date'], $b['date']));
        $this->messages = $messages;
    }

    public function render(): View
    {
        $lending = $this->lendingRequest();
        $this->authorize('view', $lending);

        $lending->project_description = RichText::sanitize($lending->project_description);
        $lending->pickup_notes = RichText::sanitize($lending->pickup_notes);
        $lending->return_notes = RichText::sanitize($lending->return_notes);
        $lending->notes = RichText::sanitize($lending->notes);
        $lending->reject_reason = RichText::sanitize($lending->reject_reason);
        $this->lending = $lending;

        $this->items = $this->lendingItems();

        $pictures = [];
        foreach ($this->items as $item) {
            $filename = InventoryImage::select('filename')->where('item_id', $item->id)->first();
            if ($filename) {
                $pictureUrl = Storage::temporaryUrl('item-images/'.$filename->filename.'_200.avif', now()->addMinutes(3005));
                $pictures[] = $pictureUrl;
            } else {
                $pictures[] = null;
            }
        }

        $this->loadMessages($lending);

        return view('livewire.lending.lendings-view', [
            'pictures' => $pictures,
            'history' => Gate::allows('viewHistory', $lending) ? ActivityLog::about($lending)->get() : null,
        ])->title($lending->project_name);
    }

    public function setAbOk(): void
    {
        $lending = $this->lendingRequest();
        $this->authorize('approveAsLendingOfficer', $lending);

        $this->changeLending($lending, 'approved_by_lending_officer', [
            'status' => $lending->hv_ok_date ? 3 : 2,
            'ab_ok_date' => now(),
            'ab_name' => $this->currentUser()->name,
            'ab_user_id' => auth()->id(),
        ]);
        if ($lending->hv_ok_date) {
            Mail::to($lending->email)->locale($lending->user?->locale)->send(new LendingReady($this->id, $lending->project_name));
        }

        // Refresh the page
        back();
    }

    public function setHvOk(): void
    {
        $lending = $this->lendingRequest();
        $this->authorize('approveAsBudgetOfficer', $lending);

        $this->changeLending($lending, 'approved_by_budget_officer', [
            'status' => $lending->ab_ok_date ? 3 : 2,
            'hv_ok_date' => now(),
            'hv_name' => $this->currentUser()->name,
            'hv_user_id' => auth()->id(),
        ]);
        if ($lending->ab_ok_date) {
            Mail::to($lending->email)->locale($lending->user?->locale)->send(new LendingReady($this->id, $lending->project_name));
        }

        // Refresh the page
        back();
    }

    public function setDepositPaid(): void
    {
        $lending = $this->lendingRequest();
        $this->authorize('confirmDepositPaid', $lending);

        $this->changeLending($lending, 'deposit_paid', [
            'deposit_paid_date' => now(),
            'deposit_paid_name' => $this->currentUser()->name,
            'deposit_paid_user_id' => auth()->id(),
        ]);

        // Refresh the page
        back();
    }

    public function setStatusWithdrawn(): void
    {
        $lending = $this->lendingRequest();
        $this->authorize('withdraw', $lending);

        $this->changeLending($lending, 'withdrawn', [
            'status' => 6,
        ]);

        // Refresh the page
        back();
    }

    public function setStatusBorrowed(): void
    {
        $lending = $this->lendingRequest();
        $this->authorize('issue', $lending);

        $this->changeLending($lending, 'issued', [
            'status' => 4,
            'issued_date' => now(),
            'issued_name' => $this->currentUser()->name,
            'issued_user_id' => auth()->id(),
        ]);

        // Refresh the page
        back();
    }

    public function setStatusReturned(): void
    {
        $lending = $this->lendingRequest();
        $this->authorize('takeBack', $lending);

        $this->changeLending($lending, 'returned', [
            'status' => 5,
            'returned_date' => now(),
            'returned_name' => $this->currentUser()->name,
            'returned_user_id' => auth()->id(),
        ]);

        // Refresh the page
        back();
    }

    public function setStatusRejected(): void
    {
        $lending = $this->lendingRequest();
        $this->authorize('reject', $lending);

        $this->changeLending($lending, 'rejected', [
            'status' => 7,
            'reject_date' => now(),
            'reject_name' => $this->currentUser()->name,
            'reject_reason' => $this->rejectReason,
        ]);

        // Refresh the page
        back();
    }

    public function setRejectReason(): void
    {
        $lending = $this->lendingRequest();
        $this->authorize('reject', $lending);

        // Validate the reject reason input
        $this->validate([
            'rejectReason' => 'required|string|min:1',
        ]);

        $lending->update([
            'reject_reason' => $this->rejectReason,
        ]);
        $lending->recordAction('updated');

        // Refresh the page
        back();
    }

    public function setDeposit(): void
    {
        $lending = $this->lendingRequest();
        $this->authorize('setDeposit', $lending);

        if (is_string($this->deposit)) {
            $this->deposit = str_replace(',', '.', trim($this->deposit));
        }
        // Required, as browsers send an empty value for anything but a number
        $this->validate(
            ['deposit' => 'required|numeric|decimal:0,2|min:0|max:999999.99'],
            ['deposit' => __('lending.depositInvalid')],
        );

        $this->changeLending($lending, 'deposit_set', [
            'deposit' => $this->deposit,
        ]);

        // Refresh the page
        back();
    }

    /**
     * Update the lending request and log the step with the fields it changed.
     *
     * @param  array<string, mixed>  $data
     */
    private function changeLending(LendingRequest $lending, string $event, array $data): void
    {
        $before = $lending->activityLogSnapshot();
        $lending->update($data);
        $lending->recordAction($event, before: $before);
    }

    /**
     * Add a new message to the lending request.
     */
    public function sendMessage(): void
    {
        $lending = $this->lendingRequest();
        $this->authorize('view', $lending);

        // Check if the new message text is not empty
        if (! empty($this->newMessageText)) {
            LendingMessage::create([
                'lending' => $this->id,
                'name' => $this->currentUser()->name,
                'user_id' => auth()->id(),
                'date' => now(),
                'text' => $this->newMessageText,
            ]);

            $lending->recordAction('message_sent');

            // Clear the message input
            $this->newMessageText = '';

            $group = Group::select('email', 'locale')->where('id', $lending->group_id)->first();
            $recipients = [
                [$lending->email, $lending->user?->locale],
                [$group?->email, $group?->locale],
                [config('app.emails.hv'), config('app.email_locales.hv')],
                [config('app.emails.kv'), config('app.email_locales.kv')],
            ];
            foreach ($recipients as [$email, $locale]) {
                if (! $email) {
                    continue;
                }

                Mail::to($email)->locale($locale)->send(new \App\Mail\LendingMessage($this->id, $lending->project_name, []));
            }

            // Refresh the page
            back();
        }
    }

    public function generatePdf(): StreamedResponse
    {
        $lending = $this->lendingRequest();
        $this->authorize('exportPdf', $lending);

        $pdf = new LendingPdf()->render(
            $lending,
            $this->lendingItems(),
            LendingMessage::where('lending', $this->id)->orderBy('date')->get(),
        );

        return response()->streamDownload(function () use ($pdf): void {
            echo $pdf;
        }, strtolower(__('lending.lending')).'_'.$this->id.'_'.date('Ymd').date('His').'.pdf', ['Content-Type' => 'application/pdf']);
    }

    public function delete(): void
    {
        $lending = $this->lendingRequest();
        $this->authorize('delete', $lending);

        $lending->delete();
        $lending->recordAction('deleted');

        Flux::toast(variant: 'success', text: __('lending.lendingRequestDeleted'));
        $this->redirectRoute('lending-all');
    }
}
