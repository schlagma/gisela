<div class="flex flex-col h-full grow bg-zinc-100 dark:bg-zinc-800">
    <a wire:navigate href="{{ route('items-index') }}" class="flex h-[4rem] px-6 shrink-0 items-center bg-zinc-200 dark:bg-zinc-800 border-b border-zinc-300 dark:border-zinc-700 z-10">
        <span class="mx-auto text-zinc-800 dark:text-white text-xl font-semibold">GISELA</span>
    </a>

    <div class="flex grow flex-col gap-y-5 overflow-y-auto lg:border-r lg:border-zinc-200 px-6 py-4 lg:dark:border-zinc-700">
        <nav class="flex flex-1 flex-col">
            @auth
            <ul role="list" class="flex flex-1 flex-col gap-y-7">
                <li>
                    <div class="font-semibold leading-6 text-zinc-600 dark:text-zinc-300 mb-2">{{ __('inventory.inventory') }}</div>
                    <ul role="list" class="-mx-2 space-y-1">
                        <li>
                            <a
                                wire:navigate
                                href="{{ route('items-index') }}"
                                class="sidebar-nav-button {{ request()->is('inventory/items*') ? 'active' : ''}}"
                            >
                                <flux:icon.list />
                                {{ __('inventory.inventoryTitle') }}
                            </a>
                        </li>
                        <li>
                            <a
                                wire:navigate
                                href="{{ route('categories-index') }}"
                                class="sidebar-nav-button {{ request()->is('inventory/categories*') ? 'active' : ''}}"
                            >
                                <flux:icon.shapes />
                                {{ __('inventory.categoriesTitle') }}
                            </a>
                        </li>
                        <li>
                            <a
                                wire:navigate
                                href="{{ route('places-index') }}"
                                class="sidebar-nav-button {{ request()->is('inventory/places*') ? 'active' : ''}}"
                            >
                                <flux:icon.map-pin />
                                {{ __('inventory.placesTitle') }}
                            </a>
                        </li>
                        <li>
                            <a
                                wire:navigate
                                href="{{ route('groups-index') }}"
                                class="sidebar-nav-button {{ request()->is('inventory/groups*') ? 'active' : ''}}"
                            >
                                <flux:icon.network />
                                {{ __('inventory.groupsTitle') }}
                            </a>
                        </li>
                        @can('editor', Auth::user())
                            <li>
                                <a
                                    wire:navigate
                                    href="{{ route('export') }}"
                                    class="sidebar-nav-button {{ request()->is('inventory/export*') ? 'active' : ''}}"
                                >
                                    <flux:icon.download />
                                    {{ __('inventory.exportDataTitle') }}
                                </a>
                            </li>
                        @endcan
                    </ul>
                </li>
                @can('editor', Auth::user())
                <li>
                    <div class="font-semibold leading-6 text-zinc-600 dark:text-zinc-300 mb-2">{{ __('inventory.inventoryManagement') }}</div>
                    <ul role="list" class="-mx-2 space-y-1">
                        <li>
                            <a
                                wire:navigate
                                href="{{ route('mass-actions') }}"
                                class="sidebar-nav-button {{ request()->is('inventory/mass-actions*') ? 'active' : ''}}"
                            >
                                <flux:icon.square-pen />
                                {{ __('inventory.massActionsTitle') }}
                            </a>
                        </li>
                        <li>
                            <a
                                wire:navigate
                                href="{{ route('technical-inspection') }}"
                                class="sidebar-nav-button {{ request()->is('inventory/technical-inspection*') ? 'active' : ''}}"
                            >
                                <flux:icon.zap />
                                {{ __('inventory.technicalInspection') }}
                            </a>
                        </li>
                        @canany(['admin', 'hv'], Auth::user())
                        <!--<li>
                            <a
                                wire:navigate
                                href="{{ route('stocktaking') }}"
                                class="sidebar-nav-button {{ request()->is('stocktaking*') ? 'active' : ''}}"
                            >
                                {{ __('stocktaking.stocktaking') }}
                            </a>
                        </li>-->
                        @endcanany
                    </ul>
                </li>
                @endcan
                <li>
                    <div class="font-semibold leading-6 text-zinc-600 dark:text-zinc-300 mb-2">{{ __('lending.lending') }}</div>
                    <ul role="list" class="-mx-2 space-y-1">
                        <li>
                            <a
                                wire:navigate
                                href="{{ route('lending-my') }}"
                                class="sidebar-nav-button {{ request()->is('lending/my') ? 'active' : ''}}"
                            >
                                <flux:icon.file-user />
                                {{ __('lending.myLendingsTitle') }}
                            </a>
                        </li>
                        @can('editor', Auth::user())
                        <li>
                            <a
                                wire:navigate
                                href="{{ route('lending-all') }}"
                                class="sidebar-nav-button {{ request()->is('lending/requests*') ? 'active' : ''}}"
                            >
                                <flux:icon.files />
                                {{ __('lending.lendingRequestsTitle') }}
                            </a>
                        </li>
                        @endcan
                    </ul>
                </li>
            </ul>
            @endauth
        </nav>
    </div>
</div>