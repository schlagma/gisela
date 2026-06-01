<?php

namespace App\Livewire\Lending;

use App\Models\Group;
use App\Models\InventoryImage;
use App\Models\Item;
use App\Models\LendingEditHistory;
use App\Models\LendingItem;
use App\Models\LendingRequest;
use Flux\Flux;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Livewire\Attributes\Session;
use Livewire\Attributes\Validate;
use Livewire\Component;
use Masmerise\Toaster\Toaster;

class NewApplication extends Component
{
    public $items = [];

    #[Session(key:'name')]
    #[Validate('required')]
    public string $name = "";

    #[Session(key:'email')]
    #[Validate('required')]
    public string $email = "";

    #[Session]
    public $phoneNumber;

    #[Session]
    #[Validate('required')]
    public $address;
    
    #[Session]
    public $organization;

    #[Session]
    #[Validate('required')]
    public $projectName;

    #[Session]
    #[Validate('required|min:300')]
    public $projectDescription;

    #[Session]
    #[Validate('required|date')]
    public $projectBegin;

    #[Session]
    #[Validate('required|date')]
    public $projectEnd;

    #[Session]
    #[Validate('required|date')]
    public $pickup;

    #[Session]
    #[Validate('required|date')]
    public $return;

    #[Session]
    public $notes;

    #[Session]
    #[Validate('accepted')]
    public bool $termsAccepted = false;

    public $selectedItems;

    private function updateCart()
    {
        $this->items = [];
        
        // Get cart from session and check if it exists and is not empty
        $cart = session()->get('cart');
        if ($cart != null) {
            if (count($cart) > 0) {
                // Collect all item IDs from the cart
                $arrayOfIDs = [];
                foreach ($cart as $cartItem) {
                    array_push($arrayOfIDs, $cartItem['id']);
                }

                // Get items from the database
                $query = DB::table('items')->whereIn('items.id', (array) $arrayOfIDs)->orderBy('group');
                $query->join('groups', 'groups.id', '=', 'items.group');
                $query->join('places', 'places.id', '=', 'items.place');
                $query->select(
                    'items.id',
                    'items.title',
                    'items.group',
                    'items.place',
                    'groups.title as group_title',
                    'places.title as place_title',
                    'items.number',
                );
                $items = $query->get();
                
                foreach ($items as $item) {
                    // Add the number of items in the cart to the item
                    $searchResult = array_filter($cart, function($subarray) use ($item) {
                        return isset($subarray['id']) && $subarray['id'] == $item->id;
                    });
                    $searchResultItem = array_slice($searchResult, 0, 1)[0];
                    $item->cart_number = $searchResultItem['number'];

                    // Add a temporary image url if an image is associated with the item
                    $filename = InventoryImage::select('filename')->where('item_id', $item->id)->first();
                    if ($filename) {
                        $item->image_url = Storage::temporaryUrl('item-images/' . $filename->filename . '_200.avif', now()->addMinutes(3005));
                    } else {
                        $item->image_url = null;
                    }

                    // Put items into arrays by group
                    $itemsLength = count($this->items);
                    if ($itemsLength == 0) {
                        array_push($this->items, [$item]);
                    } else if ($this->items[$itemsLength - 1][0]->group == $item->group) {
                        array_push($this->items[$itemsLength - 1], $item);
                    } else {
                        array_push($this->items, [$item]);
                    }
                }

            }
        }
    }

    public function mount()
    {
        // Set the name and email of the user for the form
        if (!session()->get('name')) {
            $this->name = auth()->user()->name;
        }
        if (!session()->get('email')) {
            $this->email = auth()->user()->email;
        }
    }

    public function render()
    {
        // Update the cart list
        $this->updateCart();

        $itemsInCart = [];
        if (session()->get('cart')) {
            foreach(session()->get('cart') as $item) {
                array_push($itemsInCart, $item['id']);
            }
        }

        $selectableItems = Item::select('id', 'title')
            ->where('borrowable', true)
            ->whereNotIn('id', $itemsInCart)
            ->orderBy('title')
            ->get();

        return view('livewire.lending.new-application', [
            'selectableItems' => $selectableItems,
        ])->title(__('lending.lendingRequestTitle'));
    }

    public function changeItemNumber($id, $number)
    {
        $cart = session()->get('cart');
        for ($i = 0; $i < count($cart); $i++) {
            if ($cart[$i]['id'] == $id) {
                $cart[$i]['number'] = $number;
                session()->put('cart', $cart, 1);
            }
        }
    }

    public function removeFromCart($id)
    {
        $cart = session()->get('cart');
        $cart = array_values($cart);
        for ($i = 0; $i < count($cart); $i++) {
            if ($cart[$i]['id'] == $id) {
                unset($cart[$i]);
                $cart = array_values($cart);
                session()->put('cart', $cart, 1);
            }
        }
        $this->dispatch('cart-updated');
    }

    public function addToCart()
    {
        foreach($this->selectedItems as $id) {
            $itemSelected = DB::table('items')->where('id', $id)->get();
            if ($itemSelected[0]->borrowable == 1) {
                $cart = session()->get('cart');
                if (!$cart) {
                    $cart = [ ['id' => $id, 'number' => 1] ];
                    session()->put('cart', $cart);
                    $this->dispatch('cart-updated');
                } else {
                    $searchResult = array_filter($cart, function($subarray) use ($id) {
                        return isset($subarray['id']) && $subarray['id'] == $id;
                    });
                    if (empty($searchResult)) {
                        $newCartItem = ['id' => $id, 'number' => 1];
                        array_push($cart, $newCartItem);
                        session()->put('cart', $cart);
                        $this->dispatch('cart-updated');
                    }
                }
            }
        }
        $this->selectedItems = [];
    }

    public function sendRequest()
    {
        $this->updateCart();

        $this->validate();

        $phoneNumberFormatted = str_replace(['-', '/', ' '], '', $this->phoneNumber);

        foreach ($this->items as $subitems) {
            $request = LendingRequest::create([
                'username' => auth()->user()->username,
                'name' => $this->name,
                'email' => $this->email,
                'phone' => $phoneNumberFormatted,
                'address' => $this->address,
                'organization' => $this->organization,
                'project_name' => $this->projectName,
                'project_description' => $this->projectDescription,
                'project_begin' => $this->projectBegin,
                'project_end' => $this->projectEnd,
                'pickup' => $this->pickup,
                'return' => $this->return,
                'notes' => $this->notes,
                'terms_accepted' => $this->termsAccepted,
                'group_id' => $subitems[0]->group,
                'deposit' => 0,
                'status' => '1',
            ]);

            foreach ($subitems as $item) {
                LendingItem::create([
                    'lending' => $request->id,
                    'item' => $item->id,
                    'number' => $item->cart_number,
                ]);
            }

            LendingEditHistory::create([
                'lending' => $request->id,
                'name' => auth()->user()->name,
                'username' => auth()->user()->username,
                'action' => 'create',
                'date' => now(),
            ]);

            $abEmail = Group::select('email')->where('id', $subitems[0]->group)->first();
            foreach ([$abEmail->email, env('EMAIL_HV')] as $recipient) {
                Mail::to($recipient)->send(new \App\Mail\LendingRequest);
            }

            Flux::toast(variant: 'success', text: 'Lending request successfully received.');
        }

        session()->forget('cart');
        $this->redirect('/lending/my', navigate: true);
    }
}
