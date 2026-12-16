<flux:modal name="info" class="max-w-lg">
    <flux:heading size="lg" class="modal-header">{{ config('app.name') }}</flux:heading>
    <div class="text-center">
        <h3 class="text-xl font-bold text-zinc-800 dark:text-white">{{ config('app.name') }} <span class="font-normal ml-1"> 1.0.0-alpha</span></h3>
        <div class="mt-2">
            <p class="text-zinc-800 dark:text-white hyphens-none"><b>G</b>emeinsames <b>I</b>nventarverwaltungs-<b>S</b>ystem für <b>e</b>ffiziente und <b>l</b>eichte <b>A</b>usleihe</p>
        </div>
        <div class="mt-6">
            <p class="text-zinc-800 dark:text-white mb-2">&copy; 2024 &ndash; {{ date('Y') }} Marc Schlagenhauf {{ __('common.and') }} <flux:link href="{{ route('contributors') }}">{{ __('common.contributors') }}</flux:link></p>
            <p class="text-zinc-800 dark:text-white">{{ __('common.licensedUnder') }} <flux:link href="https://interoperable-europe.ec.europa.eu/collection/eupl/eupl-text-eupl-12" target="_blank" rel="noopener noreferrer">{{ __('common.license') }}</flux:link>.</p>
        </div>
    </div>
</flux:modal>