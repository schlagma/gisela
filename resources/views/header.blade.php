<flux:navbar class="flex h-[4rem] shrink-0 items-center gap-x-4 border-b border-zinc-200 dark:border-zinc-700 bg-zinc-100 dark:bg-zinc-800 px-4 sm:gap-x-6 sm:px-6 lg:px-8 z-10 print:hidden">
    <flux:sidebar.toggle class="lg:hidden" icon="menu" />
    <div class="hidden md:inline">
        @if (Breadcrumbs::exists())
            {{ Breadcrumbs::render() }}
        @endif
    </div>
    <div class="flex items-center gap-x-2 ml-auto">
        @auth
            <livewire:cart-button />
        @endauth

        <flux:dropdown align="end">
            <flux:button variant="ghost" class="gap-1! px-2!" title="{{ __('common.infoMenu') }}" aria-label="{{ __('common.infoMenu') }}">
                <flux:icon.info class="size-5" />
                <flux:icon.chevron-down class="size-4" />
            </flux:button>
            <flux:menu>
                <flux:modal.trigger name="info">
                    <flux:menu.item icon="info">{{ __('common.about') }} {{ config('app.name') }} &hellip;</flux:menu.item>
                </flux:modal.trigger>
                <flux:menu.item icon="notebook-text" href="{{ route('documentation') }}" target="_blank" rel="noopener noreferrer">{{ __('common.documentation') }}</flux:menu.item>
                <flux:menu.separator />
                <flux:menu.item icon="badge-info" wire:navigate href="{{ route('imprint') }}">{{ __('common.imprint') }}</flux:menu.item>
                <flux:menu.item icon="hat-glasses" wire:navigate href="{{ route('privacy') }}">{{ __('common.privacyPolicy') }}</flux:menu.item>
                <flux:menu.item icon="accessibility" wire:navigate href="{{ route('accessibility') }}">{{ __('common.accessibility') }}</flux:menu.item>
            </flux:menu>
        </flux:dropdown>

        <flux:dropdown>
            @auth
                <flux:profile :chevron="false" avatar:name="{{ auth()->user()->name }}" />
            @else
                <flux:profile :chevron="false" avatar:icon="user" avatar:icon:variant="outline" aria-label="{{ __('common.login') }}" />
            @endauth

            <flux:navmenu class="w-64">
                @auth
                    <div class="px-2 py-1.5" role="none">
                        <p class="truncate text-zinc-800 dark:text-white font-semibold" role="none">{{ auth()->user()->name }}</p>
                        @if (Auth::user()->hasRole('admin'))
                            <p class="text-sm text-zinc-500 dark:text-zinc-400" role="none">{{ __('roles.admin') }}</p>
                        @elseif (Auth::user()->hasRole('hv'))
                            <p class="text-sm text-zinc-500 dark:text-zinc-400" role="none">{{ __('roles.hv') }}</p>
                        @elseif (Auth::user()->hasRole('ab') || Auth::user()->hasRole('lending_officer'))
                            <p class="text-sm text-zinc-500 dark:text-zinc-400" role="none">{{ __('roles.ab') }}</p>
                        @elseif (Auth::user()->hasRole('kv'))
                            <p class="text-sm text-zinc-500 dark:text-zinc-400" role="none">{{ __('roles.kv') }}</p>
                        @else
                            <p class="text-sm text-zinc-500 dark:text-zinc-400" role="none">{{ __('roles.user') }}</p>
                        @endif
                    </div>

                    <flux:navmenu.separator />
                @endauth

                @guest
                    <flux:navmenu.item
                        icon="log-in"
                        href="/auth/login"
                    >
                        {{ __('common.login') }}
                    </flux:navmenu.item>
                @endguest
                @auth
                    <flux:navmenu.item
                        icon="log-out"
                        href="/auth/logout"
                    >
                        {{ __('common.logout') }}
                    </flux:navmenu.item>
                @endauth
            </flux:navmenu>
        </flux:dropdown>

        {{-- Outside the dropdown, as it would close together with the menu --}}
        @include('info')
    </div>
</flux:navbar>