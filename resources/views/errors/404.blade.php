<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" class="h-full">
    <head>
        @if (request()->is('inventory*'))
        <title>{{ __('inventory.inventoryManagement') }} | {{ config('app.name') }}</title>
        @elseif (request()->is('lending*'))
        <title>{{ __('lending.lending') }} | {{ config('app.name') }}</title>
        @elseif (request()->is('imprint'))
        <title>{{ __('common.imprint') }} | {{ config('app.name') }}</title>
        @elseif (request()->is('privacy'))
        <title>{{ __('common.privacyPolicy') }} | {{ config('app.name') }}</title>
        @elseif (request()->is('accessibility'))
        <title>{{ __('common.accessibility') }} | {{ config('app.name') }}</title>
        @else
        <title>{{ config('app.name') }}</title>
        @endif
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <meta name="description" content="">
        <meta name="theme-color" content="#27272a">
        <link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}">
        <link rel="icon" type="image/png" href="{{ asset('favicon.png') }}">
        <link rel="shortcut icon" href="{{ asset('favicon.ico') }}">
        @livewireStyles
        @fluxAppearance
        @vite('resources/css/app.css')
        @vite('resources/css/theme.css')
        @vite('resources/js/app.js')
    </head>
    <body class="flex w-full h-full">
        @include('sidebar')
        <div class="flex flex-col w-full h-full">
            @include('header')
            <main class="flex h-full">
                <div class="flex flex-col m-auto p-6 sm:px-8">
                    <div class="mx-auto mb-6 text-zinc-500" aria-hidden="true"><flux:icon.circle-alert class="size-14" /></div>
                    <p class="mx-auto text-2xl dark:text-white max-w-[40rem] text-center font-semibold mb-4">{{ __('errors.404_title') }}</p>
                    <p class="mx-auto dark:text-white max-w-[40rem] text-center">{{ __('errors.404_text') }}</p>
                    <div class="mt-8 text-center flex flex-wrap gap-2 justify-center">
                        <flux:button
                            variant="primary"
                            icon="list"
                            wire:navigate
                            href="{{ route('items-index') }}"
                        >
                            {{ __('inventory.inventoryTitle') }}
                        </flux:button>
                        @canany(['ab', 'hv', 'kv'], Auth::user())
                            <flux:button
                                variant="primary"
                                icon="files"
                                wire:navigate
                                href="{{ route('lending-all') }}"
                            >
                                {{ __('lending.lendingRequestsTitle') }}
                            </flux:button>
                        @endcanany
                    </div>
                </div>
            </main>
        </div>

        @persist('toast')
            <flux:toast.group position="top end">
                <flux:toast />
            </flux:toast.group>
        @endpersist

        @livewireScripts
        @fluxScripts
    </body>
</html>
