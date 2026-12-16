<div class="px-6 pt-6 sm:px-8 overflow-y-auto flex flex-col h-full space-y-8" x-data="{ project_name: @js($projectName) }">
    <flux:heading size="xl" x-text="project_name" />

    @if ($lending->hasPendingApprovals())
        <flux:callout variant="warning" icon="circle-alert" heading="{{ __('lending.changesResetApprovals') }}" />
    @endif

    <div class="grid grid-cols-1 gap-6 sm:grid-cols-2">
        <flux:field class="col-span-full">
            <flux:label>{{ __('lending.event') }}</flux:label>
            <flux:input type="text" wire:model="projectName" x-model="project_name" />
        </flux:field>

        <flux:field>
            <flux:label>{{ __('lending.begin') }}</flux:label>
            <flux:input type="date" wire:model="projectBegin" />
        </flux:field>

        <flux:field>
            <flux:label>{{ __('lending.end') }}</flux:label>
            <flux:input type="date" wire:model="projectEnd" />
        </flux:field>

        <flux:field class="col-span-full">
            <flux:label>{{ __('lending.projectDescription') }}</flux:label>
            <flux:editor
                toolbar="bold italic underline strike | bullet ordered | subscript superscript | link"
                wire:model="projectDescription"
            />
        </flux:field>

        <flux:field class="col-span-full">
            <flux:label>{{ __('lending.organization') }}</flux:label>
            <flux:input wire:model="organization" />
        </flux:field>

        <flux:field>
            <flux:label>{{ __('lending.name') }}</flux:label>
            <flux:input wire:model="name" />
        </flux:field>
        
        <flux:field>
            <flux:label for="userId">{{ __('lending.user') }}</flux:label>
            <flux:select variant="listbox" searchable wire:model="userId" :disabled="Gate::denies('assignUser', $lending)">
                @foreach ($users as $user)
                    <flux:select.option value="{{ $user->id }}">{{ $user->name }} ({{ $user->username }})</flux:select.option>
                @endforeach
            </flux:select>
        </flux:field>

        <flux:field class="col-span-full">
            <flux:label>{{ __('lending.address') }}</flux:label>
            <flux:input wire:model="address" />
        </flux:field>

        <flux:field>
            <flux:label>{{ __('lending.emailAddress') }}</flux:label>
            <flux:input type="email" wire:model="email" />
        </flux:field>

        <flux:field>
            <flux:label>{{ __('lending.phoneNumber') }}</flux:label>
            <flux:input wire:model="phoneNumber" placeholder="+49 1234 56789" />
        </flux:field>

        <flux:field>
            <flux:label>{{ __('lending.pickup') }}</flux:label>
            <flux:input type="datetime-local" wire:model="pickup" />
        </flux:field>

        <flux:field>
            <flux:label>{{ __('lending.return') }}</flux:label>
            <flux:input type="datetime-local" wire:model="return" />
        </flux:field>

        <flux:field class="col-span-full">
            <flux:label>{{ __('lending.notes') }}</flux:label>
            <flux:editor
                toolbar="bold italic underline strike | bullet ordered | subscript superscript | link"
                wire:model="notes"
            />
        </flux:field>
    </div>

    <div class="py-6 -mx-8 mt-auto px-8 flex items-center justify-end gap-x-4 border-t border-zinc-200 dark:border-zinc-900 bg-zinc-100 dark:bg-zinc-800">
        <flux:button icon="ban" wire:navigate href="{{ route('lending-view', ['id' => $id]) }}">
            {{ __('common.cancel') }}
        </flux:button>
        <flux:button variant="primary" icon="save" wire:click="save">
            {{ __('common.save') }}
        </flux:button>
    </div>
</div>