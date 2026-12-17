<?php

namespace App\Livewire\Lending;

use App\Models\Group;
use App\Models\InventoryImage;
use App\Models\Item;
use App\Models\LendingEditHistory;
use App\Models\LendingItem;
use App\Models\LendingRequest;
use App\Models\User;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Session;
use Livewire\Attributes\Validate;
use Livewire\Component;

class NewApplication extends Component
{
    /**
     * The steps of the form with the fields that have to be valid to leave them.
     */
    private const array STEPS = [
        1 => [],
        2 => ['projectName', 'projectPeriod.start', 'projectPeriod.end', 'projectDescription'],
        3 => ['lendingPeriod.start', 'lendingPeriod.end'],
        4 => ['address'],
        5 => ['termsAccepted'],
    ];

    #[Locked]
    #[Session]
    public int $step = 1;

    /** @var list<list<\stdClass>> */
    public $items = [];

    /** @var string|null */
    #[Session]
    public $phoneNumber;

    /** @var string|null */
    #[Session]
    #[Validate('required')]
    public $address;

    /** @var string|null */
    #[Session]
    public $organization;

    /** @var string|null */
    #[Session]
    #[Validate('required')]
    public $projectName;

    /** @var string|null */
    #[Session]
    #[Validate('required|min:300')]
    public $projectDescription;

    /**
     * Begin and end of the event, as sent by the range picker.
     *
     * @var array{start?: string, end?: string}|null
     */
    #[Session]
    #[Validate([
        'projectPeriod.start' => 'required|date',
        'projectPeriod.end' => 'required|date|after_or_equal:projectPeriod.start',
    ])]
    public $projectPeriod;

    /**
     * Pickup and return, as sent by the range picker.
     *
     * @var array{start?: string, end?: string}|null
     */
    #[Session]
    #[Validate([
        'lendingPeriod.start' => 'required|date',
        'lendingPeriod.end' => 'required|date|after:lendingPeriod.start',
    ])]
    public $lendingPeriod;

    /** @var string|null */
    #[Session]
    public $pickupNotes;

    /** @var string|null */
    #[Session]
    public $returnNotes;

    /** @var string|null */
    #[Session]
    public $notes;

    #[Session]
    #[Validate('accepted')]
    public bool $termsAccepted = false;

    /** @var array<int, string>|null */
    public $selectedItems;

    private function updateCart(): void
    {
        $this->items = [];

        // Get cart from session and check if it exists and is not empty
        $cart = session()->get('cart');
        if ($cart != null) {
            if (count($cart) > 0) {
                // Collect all item IDs from the cart
                $arrayOfIDs = [];
                foreach ($cart as $cartItem) {
                    $arrayOfIDs[] = $cartItem['id'];
                }

                // Get items from the database
                $query = DB::table('items')->whereIn('items.id', $arrayOfIDs)->orderBy('group');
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
                    'items.borrowable',
                    'items.date_of_retirement',
                );
                $items = $query->get();

                foreach ($items as $item) {
                    // Add the number of items in the cart to the item
                    $searchResult = array_filter($cart, fn (array $subarray): bool => isset($subarray['id']) && $subarray['id'] == $item->id);
                    $searchResultItem = array_slice($searchResult, 0, 1)[0];
                    $item->cart_number = $searchResultItem['number'];

                    // Add a temporary image url if an image is associated with the item
                    $filename = InventoryImage::select('filename')->where('item_id', $item->id)->first();
                    if ($filename) {
                        $item->image_url = Storage::temporaryUrl('item-images/'.$filename->filename.'_200.avif', now()->addMinutes(3005));
                    } else {
                        $item->image_url = null;
                    }

                    // Put items into arrays by group
                    $itemsLength = count($this->items);
                    if ($itemsLength === 0) {
                        $this->items[] = [$item];
                    } elseif ($this->items[$itemsLength - 1][0]->group == $item->group) {
                        $this->items[$itemsLength - 1][] = $item;
                    } else {
                        $this->items[] = [$item];
                    }
                }

            }
        }
    }

    /**
     * Return the authenticated user; all routes of this component require authentication.
     */
    private function currentUser(): User
    {
        return auth()->user() ?? abort(401);
    }

    public function mount(): void
    {
        // The remembered step is of no use once the cart is empty
        if (! session()->get('cart')) {
            $this->step = 1;
        }
    }

    public function render(): View
    {
        // Update the cart list
        $this->updateCart();

        $itemsInCart = [];
        if (session()->get('cart')) {
            foreach (session()->get('cart') as $item) {
                $itemsInCart[] = $item['id'];
            }
        }

        $selectableItems = Item::select('id', 'title')
            ->where('borrowable', true)
            ->whereNull('date_of_retirement')
            ->whereNotIn('id', $itemsInCart)
            ->orderBy('title')
            ->get();

        return view('livewire.lending.new-application', [
            'selectableItems' => $selectableItems,
            'steps' => [
                1 => __('lending.items'),
                2 => __('lending.event'),
                3 => __('lending.pickupAndReturn'),
                4 => __('lending.contactData'),
                5 => __('lending.reviewAndSend'),
            ],
            'user' => $this->currentUser(),
        ])->title(__('lending.lendingRequestTitle'));
    }

    /**
     * Livewire does not check the nested rules when a range picker sets the whole period.
     */
    public function updatedProjectPeriod(): void
    {
        $this->validateOnly('projectPeriod.start');
        $this->validateOnly('projectPeriod.end');
    }

    public function updatedLendingPeriod(): void
    {
        $this->validateOnly('lendingPeriod.start');
        $this->validateOnly('lendingPeriod.end');
    }

    /**
     * Go to another step. Going forward stops at the first step that is incomplete.
     */
    public function goToStep(int $step): void
    {
        $step = max(1, min($step, count(self::STEPS)));

        $this->resetErrorBag();
        $this->updateCart();
        for ($current = $this->step; $current < $step; $current++) {
            $this->validateStep($current);
        }

        $this->step = $step;
        $this->dispatch('step-changed');
    }

    /**
     * Show the step and check its fields, so errors are always visible.
     */
    private function validateStep(int $step): void
    {
        $this->step = $step;

        if ($step === 1) {
            $this->validateCart();
        }

        if (self::STEPS[$step] !== []) {
            $this->validate(Arr::only($this->getRules(), self::STEPS[$step]));
        }

        // Not every account of the OpenID Connect provider has an address
        if ($step === 4 && in_array($this->currentUser()->email, [null, ''], true)) {
            throw ValidationException::withMessages(['email' => __('lending.accountWithoutEmail')]);
        }
    }

    /**
     * Check the items against the inventory: the cart lives in the session,
     * so the items can have changed, and the numbers come from the browser.
     */
    private function validateCart(): void
    {
        $errors = [];
        foreach (array_merge(...$this->items) as $item) {
            if (! $item->borrowable || $item->date_of_retirement !== null) {
                $errors[] = __('lending.itemNotBorrowable', ['item' => $item->title]);
            } elseif (filter_var($item->cart_number, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => $item->number]]) === false) {
                $errors[] = __('lending.itemNumberInvalid', ['item' => $item->title, 'max' => $item->number]);
            }
        }

        if ($this->items === []) {
            $errors[] = __('lending.cartIsEmpty');
        }

        if ($errors !== []) {
            throw ValidationException::withMessages(['items' => $errors]);
        }
    }

    public function changeItemNumber(int|string $id, int|string $number): void
    {
        $cart = session()->get('cart');
        for ($i = 0; $i < count($cart); $i++) {
            if ($cart[$i]['id'] == $id) {
                $cart[$i]['number'] = $number;
                session()->put('cart', $cart);
            }
        }
    }

    public function removeFromCart(int|string $id): void
    {
        $cart = session()->get('cart');
        $cart = array_values($cart);
        for ($i = 0; $i < count($cart); $i++) {
            if ($cart[$i]['id'] == $id) {
                unset($cart[$i]);
                $cart = array_values($cart);
                session()->put('cart', $cart);
            }
        }
        $this->dispatch('cart-updated');
    }

    public function addToCart(): void
    {
        foreach ($this->selectedItems ?? [] as $id) {
            $itemSelected = DB::table('items')->where('id', $id)->first();
            if ($itemSelected?->borrowable == 1 && $itemSelected->date_of_retirement === null) {
                $cart = session()->get('cart');
                if (! $cart) {
                    $cart = [['id' => $id, 'number' => 1]];
                    session()->put('cart', $cart);
                    $this->dispatch('cart-updated');
                } else {
                    $searchResult = array_filter($cart, fn (array $subarray): bool => isset($subarray['id']) && $subarray['id'] == $id);
                    if ($searchResult === []) {
                        $newCartItem = ['id' => $id, 'number' => 1];
                        $cart[] = $newCartItem;
                        session()->put('cart', $cart);
                        $this->dispatch('cart-updated');
                    }
                }
            }
        }
        $this->selectedItems = [];
    }

    public function sendRequest(): void
    {
        $this->updateCart();

        // Earlier steps can be incomplete again, e.g. after the cart was emptied in another tab
        foreach (array_keys(self::STEPS) as $step) {
            $this->validateStep($step);
        }

        $phoneNumberFormatted = str_replace(['-', '/', ' '], '', $this->phoneNumber ?? '');

        foreach ($this->items as $subitems) {
            $request = LendingRequest::create([
                'user_id' => auth()->id(),
                'name' => $this->currentUser()->name,
                // Notifications go to the address of the account, never to one entered
                // in the form: otherwise anyone could have emails sent to strangers
                'email' => $this->currentUser()->email,
                'phone' => $phoneNumberFormatted,
                'address' => $this->address,
                'organization' => $this->organization,
                'project_name' => $this->projectName,
                'project_description' => $this->projectDescription,
                'project_begin' => $this->projectPeriod['start'] ?? null,
                'project_end' => $this->projectPeriod['end'] ?? null,
                'pickup' => $this->lendingPeriod['start'] ?? null,
                'pickup_notes' => $this->pickupNotes,
                'return' => $this->lendingPeriod['end'] ?? null,
                'return_notes' => $this->returnNotes,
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
                'name' => $this->currentUser()->name,
                'user_id' => auth()->id(),
                'action' => 'create',
                'date' => now(),
            ]);

            $group = Group::select('email', 'locale')->where('id', $subitems[0]->group)->first();
            $recipients = [
                [$group?->email, $group?->locale],
                [config('app.emails.hv'), config('app.email_locales.hv')],
            ];
            foreach ($recipients as [$email, $locale]) {
                if (! $email) {
                    continue;
                }

                Mail::to($email)->locale($locale)->send(new \App\Mail\LendingRequest);
            }

            Flux::toast(variant: 'success', text: __('lending.lendingRequestReceived'));
        }

        session()->forget('cart');
        $this->step = 1;
        $this->redirect('/lending/my', navigate: true);
    }
}
