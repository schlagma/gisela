@props(['entries'])

@use(App\Support\ActivityLogFormatter)

<div class="flex flex-col -mt-5 -mb-4 -mx-2 divide-y divide-zinc-200 dark:divide-zinc-700">
    @forelse($entries as $entry)
        <div class="flex gap-4 py-2" wire:key="history-{{ $entry->id }}">
            <div class="flex pt-0.5">
                <flux:icon :name="ActivityLogFormatter::icon($entry->action)" variant="mini" />
            </div>
            <div class="flex-1 min-w-0">
                <div><strong>{{ ActivityLogFormatter::action($entry->action) }}</strong></div>
                <div class="text-sm">{{ $entry->actor_name ?? __('activity_log.system') }} &middot; {{ $entry->created_at->format('Y-m-d H:i') }}</div>
                <x-activity-log-details :details="$entry->details" class="mt-1" />
            </div>
        </div>
    @empty
        <flux:text class="py-2">{{ __('common.noEntriesFound') }}</flux:text>
    @endforelse
</div>
