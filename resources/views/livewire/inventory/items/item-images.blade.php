<div>
    <flux:modal.trigger name="item-images">
        @if($iconOnly)
            <flux:button icon="image" title="{{ __('inventory.images') }}" aria-label="{{ __('inventory.images') }}" />
        @else
            <flux:button icon="image">{{ __('inventory.images') }}</flux:button>
        @endif
    </flux:modal.trigger>

    <flux:modal name="item-images" variant="flyout" class="w-full sm:w-[40rem] p-6!">
        <flux:heading size="lg" class="modal-header">{{ __('inventory.images') }}</flux:heading>

        @if(count($pictures) > 0)
            <div class="grid grid-cols-3 sm:grid-cols-4 gap-3 mb-6">
                @foreach($pictures as $index => $picture)
                    <div class="relative rounded-lg overflow-hidden border border-zinc-200 dark:border-zinc-700">
                        <img
                            src="{{ $picture['url'] }}"
                            class="block rounded-lg shadow-xs"
                            alt="{{ __('inventory.image') . ' ' . $index + 1 }}"
                        />
                        <button
                            wire:click="prepareDeleteImage('{{ $picture['filename'] }}')"
                            title="{{ __('inventory.deleteImage') }}"
                            class="absolute flex items-center justify-center w-full h-full inset-0 opacity-0 hover:opacity-100 focus:opacity-100 bg-zinc-50/50 dark:bg-zinc-900/50 backdrop-blur-sm z-10 cursor-pointer ease-in-out duration-300"
                        >
                            <div class="block p-3">
                                <flux:icon.trash-2 class="size-8" />
                            </div>
                        </button>
                    </div>
                @endforeach
            </div>
        @endif
        <flux:heading class="mb-2">{{ __('inventory.uploadPicture') }}</flux:heading>
        @if($imageUpload && $imageUpload->isPreviewable() && ! $errors->has('imageUpload'))
            <div x-data="cropper" wire:key="cropper-{{ $imageUpload->getFilename() }}">
                <div wire:ignore>
                    <cropper-canvas x-ref="canvas" x-init="initCropper()" background class="h-[15rem] xl:h-[20rem]">
                        <cropper-image src="{{ $imageUpload->temporaryUrl() }}" alt="{{ __('inventory.image') }}"></cropper-image>
                        <cropper-shade hidden></cropper-shade>
                        <cropper-handle action="select" plain></cropper-handle>
                        <cropper-selection x-ref="selection" aspect-ratio="1" movable resizable>
                            <cropper-grid role="grid" bordered covered></cropper-grid>
                            <cropper-crosshair centered></cropper-crosshair>
                            <cropper-handle action="move" theme-color="rgba(255, 255, 255, 0.35)"></cropper-handle>
                            @foreach(['n', 'e', 's', 'w', 'ne', 'nw', 'se', 'sw'] as $direction)
                                <cropper-handle action="{{ $direction }}-resize"></cropper-handle>
                            @endforeach
                        </cropper-selection>
                    </cropper-canvas>
                </div>
                <div class="flex justify-end gap-x-4 mt-3">
                    <flux:button icon="ban" wire:click="cancelImageUpload" x-bind:disabled="saving">
                        {{ __('common.cancel') }}
                    </flux:button>
                    <flux:button
                        variant="primary"
                        icon="save"
                        loading
                        x-bind:data-loading="saving || null"
                        x-bind:disabled="saving"
                        x-on:click="cropImage()"
                    >
                        {{ __('common.save') }}
                    </flux:button>
                </div>
            </div>
        @else
            <flux:file-upload wire:model="imageUpload" accept="image/jpeg,image/png,image/webp,image/avif">
                <flux:file-upload.dropzone
                    :heading="__('common.dropFileHere')"
                    text="JPEG, PNG, WebP, AVIF"
                    class="h-[12rem]"
                />
            </flux:file-upload>
            <flux:error name="imageUpload" />
        @endif
    </flux:modal>

    <x-confirm-modal
        name="delete-image"
        :heading="__('inventory.deleteImage')"
        :question="__('inventory.deleteImageDialogQuestion')"
        :button="__('common.delete')"
        action="deleteImage('{{ $imageToDelete }}')"
    />
</div>
