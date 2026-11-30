<?php

namespace App\Livewire\Lending;

use App\Mail\LendingReady;
use App\Models\Group;
use App\Models\InventoryImage;
use App\Models\LendingEditHistory;
use App\Models\LendingItem;
use App\Models\LendingMessage;
use App\Models\LendingRequest;
use Flux\Flux;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Request;
use Illuminate\Support\Facades\Storage;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Barryvdh\DomPDF\Facade\Pdf;

class LendingsView extends Component
{
    #[Locked]
    public $id;

    #[Locked]
    public $lending;

    #[Locked]
    public $items;

    public $rejectReason;

    public $deposit;

    public $lastEdited;

    public $messages;

    public $history;

    public $newMessageText;

    public function mount($id)
    {
        $this->id = $id;
    }

    /**
     * Load the lending request from the database, so authorization never relies on client state.
     */
    private function lendingRequest(): LendingRequest
    {
        return LendingRequest::findOrFail($this->id);
    }

    public function getMessages()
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
                'text' => strip_tags($aitem->text, '<p><br><ul><ol><li><a><strong><em><u><s><sup><sub>'),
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
        usort($messages, fn($a, $b) => strcmp($a['date'], $b['date']));
        $this->messages = $messages;
        $this->history = $history;
    }
    
    public function render()
    {
        $lending = $this->lendingRequest();
        $this->authorize('view', $lending);

        $lending->project_description = strip_tags($lending->project_description, '<p><br><ul><ol><li><a><strong><em><u><s><sup><sub>');
        $lending->notes = strip_tags($lending->notes, '<p><br><ul><ol><li><a><strong><em><u><s><sup><sub>');
        $lending->reject_reason = strip_tags($lending->reject_reason, '<p><br><ul><ol><li><a><strong><em><u><s><sup><sub>');
        $this->lending = $lending;

        $this->items = DB::table('lending_items')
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

        $pictures = [];
        foreach ($this->items as $item) {
            $filename = InventoryImage::select('filename')->where('item_id', $item->id)->first();
            if ($filename) {
                $pictureUrl = Storage::temporaryUrl('item-images/' . $filename->filename . '_200.avif', now()->addMinutes(3005));
                $pictures[] = $pictureUrl;
            } else {
                $pictures[] = null;
            }
        }

        $this->rejectReason = $this->lending->reject_reason;
        $this->deposit = $this->lending->deposit;
        if ($this->lending->edit_history) {
            $historyArray = json_decode($lending->edit_history, true);
            $this->lastEdited = end($historyArray);
        }

        $this->getMessages();

        return view('livewire.lending.lendings-view', [
            'pictures' => $pictures,
        ])->title($lending->project_name);
    }

    public function setAbOk()
    {
        $this->authorize('approveAsLendingOfficer', $this->lendingRequest());

        if ($this->lending->hv_ok_date) {
            LendingRequest::where('id', $this->id)->update([
                'status' => 3,
                'ab_ok_date' => now(),
                'ab_name' => auth()->user()->name,
                'ab_user_id' => auth()->id(),
            ]);
            Mail::to($this->lending->email)->send(new LendingReady($this->id, $this->lending->project_name));
        } else {
            LendingRequest::where('id', $this->id)->update([
                'status' => 2,
                'ab_ok_date' => now(),
                'ab_name' => auth()->user()->name,
                'ab_user_id' => auth()->id(),
            ]);
        }

        LendingEditHistory::create([
            'lending' => $this->id,
            'name' => auth()->user()->name,
            'user_id' => auth()->id(),
            'action' => 'change_status',
            'date' => now(),
        ]);

        // Refresh the page
        back();
    }

    public function setHvOk()
    {
        $this->authorize('approveAsBudgetOfficer', $this->lendingRequest());

        if ($this->lending->ab_ok_date) {
            LendingRequest::where('id', $this->id)->update([
                'status' => 3,
                'hv_ok_date' => now(),
                'hv_name' => auth()->user()->name,
                'hv_user_id' => auth()->id(),
            ]);
            Mail::to($this->lending->email)->send(new LendingReady($this->id, $this->lending->project_name));
        } else {
            LendingRequest::where('id', $this->id)->update([
                'status' => 2,
                'hv_ok_date' => now(),
                'hv_name' => auth()->user()->name,
                'hv_user_id' => auth()->id(),
            ]);
        }

        LendingEditHistory::create([
            'lending' => $this->id,
            'name' => auth()->user()->name,
            'user_id' => auth()->id(),
            'action' => 'change_status',
            'date' => now(),
        ]);

        // Refresh the page
        back();
    }

    public function setDepositPaid()
    {
        $this->authorize('confirmDepositPaid', $this->lendingRequest());

        LendingRequest::where('id', $this->id)->update([
            'deposit_paid_date' => now(),
            'deposit_paid_name' => auth()->user()->name,
            'deposit_paid_user_id' => auth()->id(),
        ]);

        // Refresh the page
        back();
    }

    public function setStatusWithdrawn()
    {
        $this->authorize('withdraw', $this->lendingRequest());

        LendingRequest::where('id', $this->id)->update([
            'status' => 6,
        ]);

        LendingEditHistory::create([
            'lending' => $this->id,
            'name' => auth()->user()->name,
            'user_id' => auth()->id(),
            'action' => 'change_status',
            'date' => now(),
        ]);

        // Refresh the page
        back();
    }

    public function setStatusBorrowed()
    {
        $this->authorize('issue', $this->lendingRequest());

        LendingRequest::where('id', $this->id)->update([
            'status' => 4,
            'issued_date' => now(),
            'issued_name' => auth()->user()->name,
            'issued_user_id' => auth()->id(),
        ]);

        LendingEditHistory::create([
            'lending' => $this->id,
            'name' => auth()->user()->name,
            'user_id' => auth()->id(),
            'action' => 'change_status',
            'date' => now(),
        ]);

        // Refresh the page
        back();
    }

    public function setStatusReturned()
    {
        $this->authorize('takeBack', $this->lendingRequest());

        LendingRequest::where('id', $this->id)->update([
            'status' => 5,
            'returned_date' => now(),
            'returned_name' => auth()->user()->name,
            'returned_user_id' => auth()->id(),
        ]);

        LendingEditHistory::create([
            'lending' => $this->id,
            'name' => auth()->user()->name,
            'user_id' => auth()->id(),
            'action' => 'change_status',
            'date' => now(),
        ]);

        // Refresh the page
        back();
    }

    public function setStatusRejected()
    {
        $this->authorize('reject', $this->lendingRequest());

        LendingRequest::where('id', $this->id)->update([
            'status' => 7,
            'reject_date' => now(),
            'reject_name' => auth()->user()->name,
            'reject_reason' => $this->rejectReason,
        ]);

        LendingEditHistory::create([
            'lending' => $this->id,
            'name' => auth()->user()->name,
            'user_id' => auth()->id(),
            'action' => 'change_status',
            'date' => now(),
        ]);

        // Refresh the page
        back();
    }

    public function setRejectReason()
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

    public function setDeposit()
    {
        $this->authorize('setDeposit', $this->lendingRequest());

        // Update the deposit in the database
        LendingRequest::where('id', $this->id)->update([
            'deposit' => str_replace(',', '.', $this->deposit),
        ]);

        LendingEditHistory::create([
            'lending' => $this->id,
            'name' => auth()->user()->name,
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
    public function sendMessage()
    {
        $this->authorize('view', $this->lendingRequest());

        // Check if the new message text is not empty
        if (!empty($this->newMessageText)) {   
            LendingMessage::create([
                'lending' => $this->id,
                'name' => auth()->user()->name,
                'user_id' => auth()->id(),
                'date' => now(),
                'text' => $this->newMessageText,
            ]);
            
            // Clear the message input
            $this->newMessageText = '';

            $abEmail = Group::select('email')->where('id', $this->lending->group_id)->first();
            foreach ([$this->lending->email, $abEmail->email, env('EMAIL_HV'), env('EMAIL_KV')] as $recipient) {
                Mail::to($recipient)->send(new \App\Mail\LendingMessage($this->id, $this->lending->project_name, []));
            }

            // Refresh the page
            back();
        }
    }

    public function generatePdf()
    {
        $this->authorize('exportPdf', $this->lendingRequest());

        $pdf = Pdf::loadView('pdfs.lending', [
            'lending' => $this->lending,
            'items' => $this->items,
        ]);

        return response()->streamDownload(function () use ($pdf) {
            echo $pdf->stream();
        }, strtolower(__('lending.lending')) . '_' . $this->id . '_' . date("Ymd") . date("His") . '.pdf');
    }

    public function delete()
    {
        $this->authorize('delete', $this->lendingRequest());

        LendingItem::where('lending', $this->id)->delete();
        LendingEditHistory::where('lending', $this->id)->delete();
        LendingRequest::where('id', $this->id)->delete();

        LendingEditHistory::create([
            'lending' => $this->id,
            'name' => auth()->user()->name,
            'user_id' => auth()->id(),
            'action' => 'delete',
            'date' => now(),
        ]);
        
        Flux::toast(variant: 'success', text: __('lending.lendingRequestDeleted'));
        $this->redirectRoute('lending-all'); 
    }
}
