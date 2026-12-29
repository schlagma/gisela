@use(App\Support\ActivityLogFormatter)

<div class="p-6 sm:px-8 flex flex-col h-full space-y-8">
    <div class="space-y-4">
        <flux:heading size="xl">{{ __('activity_log.title') }}</flux:heading>
        <flux:text class="text-base">{{ __('activity_log.explanation') }}</flux:text>
    </div>

    <div class="grid sm:grid-cols-2 xl:grid-cols-5 gap-6">
        <flux:input icon="search" clearable wire:model.live.debounce="search" :label="__('activity_log.search')" />
        <flux:input icon="search" clearable wire:model.live.debounce="actor" :label="__('activity_log.actor')" />
        <flux:field>
            <flux:label>{{ __('activity_log.action') }}</flux:label>
            <flux:pillbox multiple searchable wire:model.live="actions" :placeholder="__('activity_log.allActions')">
                @foreach($actionOptions as $key => $label)
                    <flux:pillbox.option value="{{ $key }}">{{ $label }}</flux:pillbox.option>
                @endforeach
            </flux:pillbox>
        </flux:field>
        <flux:input type="date" wire:model.live="from" :label="__('activity_log.from')" />
        <flux:input type="date" wire:model.live="until" :label="__('activity_log.until')" />
    </div>

    @if($logs->isNotEmpty())
        <div>
            <flux:table>
                <flux:table.columns>
                    <flux:table.column>{{ __('activity_log.time') }}</flux:table.column>
                    <flux:table.column>{{ __('activity_log.actor') }}</flux:table.column>
                    <flux:table.column>{{ __('activity_log.action') }}</flux:table.column>
                    <flux:table.column>{{ __('activity_log.subject') }}</flux:table.column>
                    <flux:table.column>{{ __('activity_log.details') }}</flux:table.column>
                </flux:table.columns>
                <flux:table.rows>
                    @foreach($logs as $log)
                        <flux:table.row wire:key="log-{{ $log->id }}">
                            <flux:table.cell class="whitespace-nowrap align-top tabular-nums">
                                {{ $log->created_at->format('Y-m-d') }}<br>{{ $log->created_at->format('H:i') }}
                            </flux:table.cell>
                            <flux:table.cell class="align-top">
                                {{ $log->actor_name ?? __('activity_log.system') }}
                                @if($log->ip)
                                    <div class="mt-1 text-xs text-zinc-500">{{ $log->ip }}</div>
                                @endif
                            </flux:table.cell>
                            <flux:table.cell class="align-top">
                                <div class="flex gap-2">
                                    <flux:icon :name="ActivityLogFormatter::icon($log->action)" variant="mini" class="shrink-0 text-zinc-500" />
                                    {{ ActivityLogFormatter::action($log->action) }}
                                </div>
                            </flux:table.cell>
                            <flux:table.cell class="align-top whitespace-normal wrap-anywhere min-w-40">
                                @if(isset($subjectUrls[$log->id]))
                                    <flux:link wire:navigate :href="$subjectUrls[$log->id]">{{ $log->subject_label ?? '#'.$log->subject_id }}</flux:link>
                                @else
                                    {{ $log->subject_label ?? '–' }}
                                @endif
                            </flux:table.cell>
                            <flux:table.cell class="align-top min-w-64">
                                <x-activity-log-details :details="$log->details" class="max-w-md" />
                            </flux:table.cell>
                        </flux:table.row>
                    @endforeach
                </flux:table.rows>
            </flux:table>

            <div class="pagination mt-6">
                <flux:pagination :paginator="$logs" />
            </div>
        </div>
    @else
        <flux:callout variant="warning" icon="circle-alert" :heading="__('common.noEntriesFound')" />
    @endif
</div>
