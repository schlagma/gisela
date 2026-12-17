<?php

namespace App\Livewire\Lending;

use App\Mail\LendingReady;
use App\Models\Group;
use App\Models\InventoryImage;
use App\Models\LendingEditHistory;
use App\Models\LendingMessage;
use App\Models\LendingRequest;
use App\Models\User;
use App\Pdf\LendingPdf;
use App\Support\RichText;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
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

    /** @var list<array{lending: int, name: string, user_id: int|null, date: string, action: string|null, text: string|null}> */
    public $messages = [];

    /** @var \Illuminate\Database\Eloquent\Collection<int, LendingEditHistory>|null */
    public $history;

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

    private function loadMessages(): void
    {
        $allMessages = LendingMessage::where('lending', $this->id)->orderBy('date')->get();
        $amessages = [];
        foreach ($allMessages as $aitem) {
            $amessages[] = [
                'lending' => $aitem->lending,
                'name' => $aitem->name,
                'user_id' => $aitem->user_id,
                'date' => $aitem->date,
                'action' => null,
                'text' => RichText::sanitize($aitem->text),
            ];
        }

        $history = LendingEditHistory::where('lending', $this->id)->get();
        $hmessages = [];
        foreach ($history as $hitem) {
            if ($hitem->action !== 'update') {
                $hmessages[] = [
                    'lending' => $hitem->lending,
                    'name' => $hitem->name,
                    'user_id' => $hitem->user_id,
                    'date' => $hitem->date,
                    'action' => $hitem->action,
                    'text' => null,
                ];
            }
        }

        $messages = array_merge($amessages, $hmessages);
        usort($messages, fn (array $a, array $b): int => strcmp($a['date'], $b['date']));
        $this->messages = $messages;
        $this->history = $history;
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

        $this->loadMessages();

        return view('livewire.lending.lendings-view', [
            'pictures' => $pictures,
        ])->title($lending->project_name);
    }

    public function setAbOk(): void
    {
        $lending = $this->lendingRequest();
        $this->authorize('approveAsLendingOfficer', $lending);

        if ($lending->hv_ok_date) {
            LendingRequest::where('id', $this->id)->update([
                'status' => 3,
                'ab_ok_date' => now(),
                'ab_name' => $this->currentUser()->name,
                'ab_user_id' => auth()->id(),
            ]);
            Mail::to($lending->email)->locale($lending->user?->locale)->send(new LendingReady($this->id, $lending->project_name));
        } else {
            LendingRequest::where('id', $this->id)->update([
                'status' => 2,
                'ab_ok_date' => now(),
                'ab_name' => $this->currentUser()->name,
                'ab_user_id' => auth()->id(),
            ]);
        }

        LendingEditHistory::create([
            'lending' => $this->id,
            'name' => $this->currentUser()->name,
            'user_id' => auth()->id(),
            'action' => 'change_status',
            'date' => now(),
        ]);

        // Refresh the page
        back();
    }

    public function setHvOk(): void
    {
        $lending = $this->lendingRequest();
        $this->authorize('approveAsBudgetOfficer', $lending);

        if ($lending->ab_ok_date) {
            LendingRequest::where('id', $this->id)->update([
                'status' => 3,
                'hv_ok_date' => now(),
                'hv_name' => $this->currentUser()->name,
                'hv_user_id' => auth()->id(),
            ]);
            Mail::to($lending->email)->locale($lending->user?->locale)->send(new LendingReady($this->id, $lending->project_name));
        } else {
            LendingRequest::where('id', $this->id)->update([
                'status' => 2,
                'hv_ok_date' => now(),
                'hv_name' => $this->currentUser()->name,
                'hv_user_id' => auth()->id(),
            ]);
        }

        LendingEditHistory::create([
            'lending' => $this->id,
            'name' => $this->currentUser()->name,
            'user_id' => auth()->id(),
            'action' => 'change_status',
            'date' => now(),
        ]);

        // Refresh the page
        back();
    }

    public function setDepositPaid(): void
    {
        $this->authorize('confirmDepositPaid', $this->lendingRequest());

        LendingRequest::where('id', $this->id)->update([
            'deposit_paid_date' => now(),
            'deposit_paid_name' => $this->currentUser()->name,
            'deposit_paid_user_id' => auth()->id(),
        ]);

        // Refresh the page
        back();
    }

    public function setStatusWithdrawn(): void
    {
        $this->authorize('withdraw', $this->lendingRequest());

        LendingRequest::where('id', $this->id)->update([
            'status' => 6,
        ]);

        LendingEditHistory::create([
            'lending' => $this->id,
            'name' => $this->currentUser()->name,
            'user_id' => auth()->id(),
            'action' => 'change_status',
            'date' => now(),
        ]);

        // Refresh the page
        back();
    }

    public function setStatusBorrowed(): void
    {
        $this->authorize('issue', $this->lendingRequest());

        LendingRequest::where('id', $this->id)->update([
            'status' => 4,
            'issued_date' => now(),
            'issued_name' => $this->currentUser()->name,
            'issued_user_id' => auth()->id(),
        ]);

        LendingEditHistory::create([
            'lending' => $this->id,
            'name' => $this->currentUser()->name,
            'user_id' => auth()->id(),
            'action' => 'change_status',
            'date' => now(),
        ]);

        // Refresh the page
        back();
    }

    public function setStatusReturned(): void
    {
        $this->authorize('takeBack', $this->lendingRequest());

        LendingRequest::where('id', $this->id)->update([
            'status' => 5,
            'returned_date' => now(),
            'returned_name' => $this->currentUser()->name,
            'returned_user_id' => auth()->id(),
        ]);

        LendingEditHistory::create([
            'lending' => $this->id,
            'name' => $this->currentUser()->name,
            'user_id' => auth()->id(),
            'action' => 'change_status',
            'date' => now(),
        ]);

        // Refresh the page
        back();
    }

    public function setStatusRejected(): void
    {
        $this->authorize('reject', $this->lendingRequest());

        LendingRequest::where('id', $this->id)->update([
            'status' => 7,
            'reject_date' => now(),
            'reject_name' => $this->currentUser()->name,
            'reject_reason' => $this->rejectReason,
        ]);

        LendingEditHistory::create([
            'lending' => $this->id,
            'name' => $this->currentUser()->name,
            'user_id' => auth()->id(),
            'action' => 'change_status',
            'date' => now(),
        ]);

        // Refresh the page
        back();
    }

    public function setRejectReason(): void
    {
        $this->authorize('reject', $this->lendingRequest());

        // Validate the reject reason input
        $this->validate([
            'rejectReason' => 'required|string|min:1',
        ]);

        // Update the reject reason in the database
        LendingRequest::where('id', $this->id)->update([
            'reject_reason' => $this->rejectReason,
        ]);

        // Refresh the page
        back();
    }

    public function setDeposit(): void
    {
        $this->authorize('setDeposit', $this->lendingRequest());

        if (is_string($this->deposit)) {
            $this->deposit = str_replace(',', '.', trim($this->deposit));
        }
        // Required, as browsers send an empty value for anything but a number
        $this->validate(
            ['deposit' => 'required|numeric|decimal:0,2|min:0|max:999999.99'],
            ['deposit' => __('lending.depositInvalid')],
        );

        LendingRequest::where('id', $this->id)->update([
            'deposit' => $this->deposit,
        ]);

        LendingEditHistory::create([
            'lending' => $this->id,
            'name' => $this->currentUser()->name,
            'user_id' => auth()->id(),
            'action' => 'set_deposit',
            'date' => now(),
        ]);

        // Refresh the page
        back();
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
        $this->authorize('delete', $this->lendingRequest());

        LendingRequest::where('id', $this->id)->delete();

        Flux::toast(variant: 'success', text: __('lending.lendingRequestDeleted'));
        $this->redirectRoute('lending-all');
    }
}
