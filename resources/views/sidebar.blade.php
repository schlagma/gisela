<flux:sidebar collapsible="mobile" class="w-[22rem]! p-0! flex flex-col gap-0! h-full grow bg-zinc-100 dark:bg-zinc-800">
    <flux:sidebar.header class="flex h-[4rem] px-6 shrink-0 items-center bg-zinc-100 dark:bg-zinc-800 border-b border-zinc-200 dark:border-zinc-700 border-r lg:border-r-0 border-r-zinc-300  dark:border-r-zinc-700 z-10">
        <a wire:navigate href="{{ route('items-index') }}" class="h-full flex flex-1 items-center justify-start lg:justify-center">
            @include('partials.brand')
        </a>
        <flux:sidebar.collapse class="lg:hidden" />
    </flux:sidebar.header>

    <flux:sidebar.nav class="grow overflow-y-auto border-r border-zinc-200 dark:border-zinc-700 px-6 py-4">
        @auth
            <div class="font-semibold leading-6 text-zinc-600 dark:text-zinc-300 mb-2">{{ __('inventory.inventory') }}</div>
            <flux:sidebar.item
                icon="list"
                href="{{ route('items-index') }}"
                :current="request()->is('inventory/items*')"
            >
                {{ __('inventory.inventoryTitle') }}
            </flux:sidebar.item>
            <flux:sidebar.item
                icon="shapes"
                wire:navigate
                href="{{ route('categories-index') }}"
                :current="request()->is('inventory/categories*')"
            >
                {{ __('inventory.categoriesTitle') }}
            </flux:sidebar.item>
            <flux:sidebar.item
                icon="map-pin"
                wire:navigate
                href="{{ route('places-index') }}"
                :current="request()->is('inventory/places*')"
            >
                {{ __('inventory.placesTitle') }}
            </flux:sidebar.item>
            <flux:sidebar.item
                icon="network"
                wire:navigate
                href="{{ route('groups-index') }}"
                :current="request()->is('inventory/groups*')"
            >
                {{ __('inventory.groupsTitle') }}
            </flux:sidebar.item>
            @can('items.export')
                <flux:sidebar.item
                    icon="download"
                    wire:navigate
                    href="{{ route('export') }}"
                >
                    {{ __('inventory.exportDataTitle') }}
                </flux:sidebar.item>
            @endcan

            @canany(['items.mass-actions', 'items.technical-inspection'])
                <div class="font-semibold leading-6 text-zinc-600 dark:text-zinc-300 mt-6 mb-2">{{ __('inventory.inventoryManagement') }}</div>
            @endcanany
            @can('items.mass-actions')
                <flux:sidebar.item
                    icon="square-pen"
                    wire:navigate
                    href="{{ route('mass-actions') }}"
                >
                    {{ __('inventory.massActionsTitle') }}
                </flux:sidebar.item>
            @endcan
            @can('items.technical-inspection')
                <flux:sidebar.item
                    icon="zap"
                    wire:navigate
                    href="{{ route('technical-inspection') }}"
                >
                    {{ __('inventory.technicalInspection') }}
                </flux:sidebar.item>
            @endcan

            <div class="font-semibold leading-6 text-zinc-600 dark:text-zinc-300 mt-6 mb-2">{{ __('lending.lending') }}</div>
            <flux:sidebar.item
                icon="file-user"
                wire:navigate
                href="{{ route('lending-my') }}"
                :current="request()->is('lending/my*')"
            >
                {{ __('lending.myLendingsTitle') }}
            </flux:sidebar.item>
            @can('lendings.view-managed')
                <flux:sidebar.item
                    icon="files"
                    wire:navigate
                    href="{{ route('lending-all') }}"
                    :current="request()->is('lending/*') && !request()->is('lending/my*')"
                >
                    {{ __('lending.lendingRequestsTitle') }}
                </flux:sidebar.item>
            @endcan

            @can('legal.update')
                <div class="font-semibold leading-6 text-zinc-600 dark:text-zinc-300 mt-6 mb-2">{{ __('legal.legal') }}</div>
                <flux:sidebar.item
                    icon="file-pen"
                    wire:navigate
                    href="{{ route('legal.edit') }}"
                >
                    {{ __('legal.editLegalTexts') }}
                </flux:sidebar.item>
            @endcan

            @can('activity-log.view')
                <div class="font-semibold leading-6 text-zinc-600 dark:text-zinc-300 mt-6 mb-2">{{ __('activity_log.administration') }}</div>
                <flux:sidebar.item
                    icon="history"
                    wire:navigate
                    href="{{ route('activity-log') }}"
                    :current="request()->is('activity-log*')"
                >
                    {{ __('activity_log.title') }}
                </flux:sidebar.item>
            @endcan
        @endauth
    </flux:sidebar.nav>
</flux:sidebar>