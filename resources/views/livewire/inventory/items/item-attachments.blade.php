<div>
    <flux:modal.trigger name="item-attachments">
        @if($iconOnly)
            <flux:button icon="paperclip" title="{{ __('inventory.attachments') }}" aria-label="{{ __('inventory.attachments') }}" />
        @else
            <flux:button icon="paperclip">{{ __('inventory.attachments') }}</flux:button>
        @endif
    </flux:modal.trigger>

    <flux:modal name="item-attachments" variant="flyout" class="w-full sm:w-[40rem] p-6!">
        <flux:heading size="lg" class="modal-header">{{ __('inventory.attachments') }}</flux:heading>

        @if(count($attachments) > 0)
            <div class="flex flex-col gap-3 w-full mb-6">
                @foreach($attachments as $key => $file)
                    <div class="flex gap-3">
                        <flux:input
                            wire:model="attachments.{{ $key }}.title"
                            wire:change="updateAttachmentTitle({{ $key }})"
                            class="flex-1"
                            placeholder="{{ __('inventory.title') }}"
                        />
                        <flux:button
                            icon="eye"
                            wire:click="downloadAttachment('{{ $file->filename }}')"
                            title="{{ __('common.view') }}: {{ $file->title }}"
                            class="w-[2.5rem] cursor-pointer"
                        />
                        <flux:button
                            icon="trash-2"
                            wire:click="prepareDeleteAttachment('{{ $file->filename }}')"
                            title="{{ __('common.delete') }}: {{ $file->title }}"
                            class="w-[2.5rem] cursor-pointer"
                        />
                    </div>
                @endforeach
            </div>
        @endif
        <flux:heading class="mb-2">{{ __('inventory.uploadAttachments') }}</flux:heading>
        <flux:file-upload
            wire:model="attachmentsInput"
            multiple
            accept="application/pdf"
            x-on:livewire-upload-finish="$el.clear()"
        >
            <flux:file-upload.dropzone
                :heading="__('common.dropFilesHere')"
                text="PDF"
                class="h-[12rem]"
            />
        </flux:file-upload>
        <flux:error name="attachmentsInput" />
        @if(count($attachmentsInput) > 0)
            <div class="mt-3 flex flex-col gap-2">
                @foreach($attachmentsInput as $index => $file)
                    <flux:file-item
                        :heading="$file->getClientOriginalName()"
                        :size="$file->getSize()"
                        :invalid="$errors->has('attachmentsInput.'.$index)"
                        wire:key="attachment-{{ $file->getFilename() }}"
                    >
                        <x-slot name="actions">
                            <flux:file-item.remove
                                wire:click="removeAttachmentFromInput({{ $index }})"
                                aria-label="{{ __('Remove file') }}: {{ $file->getClientOriginalName() }}"
                            />
                        </x-slot>
                    </flux:file-item>
                @endforeach
            </div>
        @endif
        <div class="flex justify-end gap-x-4 mt-3">
            <flux:button variant="primary" icon="upload" wire:click="uploadAttachments" :disabled="!count($attachmentsInput) > 0">
                {{ __('inventory.upload') }}
            </flux:button>
        </div>
    </flux:modal>

    <x-confirm-modal
        name="delete-attachment"
        :heading="__('inventory.deleteAttachment')"
        :question="__('inventory.deleteAttachmentDialogQuestion', ['attachment' => $attachmentToDeleteTitle])"
        :button="__('common.delete')"
        action="deleteAttachment('{{ $attachmentToDelete }}')"
    />
</div>
