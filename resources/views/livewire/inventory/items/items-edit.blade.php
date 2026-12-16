<div class="flex flex-col h-full p-6 sm:px-8 overflow-y-auto" x-data="{ dialogPicture: false }">
    <div class="space-y-8">
        <div class="flex flex-col md:flex-row">
            <div>
                <flux:heading size="xl">{{ __('inventory.editItem') }}</flux:heading>
            </div>
            <div class="flex flex-col xl:flex-row mt-4 md:mt-0 md:ml-auto gap-2">
                <flux:button icon="eye" wire:navigate href="{{ route('items-view', ['id' => $item->id]) }}" class="ml-auto">
                    {{ __('common.view') }}
                </flux:button>
            </div>
        </div>

        <div class="mt-8 grid grid-cols-1 gap-6 sm:grid-cols-1 md:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 2xl:grid-cols-5">
            <flux:field class="col-span-full">
                <flux:label>{{ __('inventory.title') }}</flux:label>
                <flux:input type="text" wire:model="title" autofocus />
                <flux:error name="title" />
            </flux:field>

            <flux:field class="col-span-full xl:col-span-2 2xl:col-span-3">
                <flux:label>{{ __('inventory.description') }}</flux:label>
                <flux:editor
                    toolbar="bold italic underline strike | bullet ordered | subscript superscript | link"
                    wire:model="description"
                    placeholder="{{ __('inventory.addDescription') }}"
                />
            </flux:field>

            <flux:field class="col-span-full xl:col-span-2 2xl:col-span-2">
                <flux:label>{{ __('inventory.condition') }}</flux:label>
                <flux:editor
                    toolbar="bold italic underline strike | bullet ordered | subscript superscript | link"
                    wire:model="condition"
                    placeholder="{{ __('inventory.describeCondition') }}"
                />
            </flux:field>

            <flux:field>
                <flux:label>{{ __('inventory.group') }}</flux:label>
                <flux:select variant="listbox" searchable wire:model="group" placeholder="{{ __('inventory.selectGroup') }}">
                    @foreach ($groups as $item)
                        <flux:select.option value="{{ $item->id }}">{{ $item->title }}</flux:select.option>
                    @endforeach
                </flux:select>
            </flux:field>

            <flux:field>
                <flux:label>{{ __('inventory.category') }}</flux:label>
                <flux:select variant="listbox" searchable wire:model="category" placeholder="{{ __('inventory.selectCategory') }}">
                    @foreach ($categories as $item)
                        <flux:select.option value="{{ $item->id }}">{{ $item->title }}</flux:select.option>
                    @endforeach
                </flux:select>
            </flux:field>

            <flux:field>
                <flux:label>{{ __('inventory.place') }}</flux:label>
                <flux:select variant="listbox" searchable wire:model="place" placeholder="{{ __('inventory.selectPlace') }}">
                    @foreach ($places as $item)
                        <flux:select.option value="{{ $item->id }}">{{ $item->title }}</flux:select.option>
                    @endforeach
                </flux:select>
            </flux:field>

            <flux:field>
                <flux:label>{{ __('inventory.number') }}</flux:label>
                <flux:input type="number" wire:model="number" />
                <flux:error name="number" />
            </flux:field>

            <flux:field>
                <flux:label>{{ __('inventory.partOf') }}</flux:label>
                <flux:select variant="listbox" searchable clearable wire:model="partOf" placeholder="{{ __('inventory.selectItem') }}">
                    @foreach($items as $item)
                        <flux:select.option value="{{ $item->id }}">{{ $item->title }} ({{ $item->id }})</flux:select.option>
                    @endforeach
                </flux:select>
            </flux:field>

            <flux:field>
                <flux:label>{{ __('inventory.dateOfReceipt') }}</flux:label>
                <flux:input type="date" wire:model="dateOfReceipt" />
            </flux:field>

            <flux:field>
                <flux:label>{{ __('inventory.dateOfRetirement') }}</flux:label>
                <flux:input type="date" wire:model="dateOfRetirement" />
            </flux:field>

            <flux:field class="md:col-span-2">
                <flux:label>{{ __('inventory.supplier') }}</flux:label>
                <flux:input type="text" wire:model="supplier" />
            </flux:field>

            <flux:field>
                <flux:label>{{ __('inventory.acquisitionCost') }}</flux:label>
                <flux:input.group>
                    <flux:select variant="listbox" searchable placeholder="{{ __('inventory.selectCurrency') }}" class="max-w-fit">
                        <flux:select.option selected>EUR</flux:select.option>
                    </flux:select>
                    <flux:input
                        type="number"
                        wire:model="acquisitionCost"
                        min="0"
                        step=".01"
                        placeholder="123.45"
                    />
                </flux:input.group>
                <flux:error name="aquisitionCost" />
            </flux:field>

            <flux:field class="md:col-span-2">
                <flux:label badge="{{ __('common.multipleSeparatedByComma') }}">{{ __('inventory.project') }}</flux:label>
                <flux:input placeholder="123,456,789" wire:model="project" />
                <flux:error name="project" />
            </flux:field>

            <flux:field class="md:col-span-2">
                <flux:label badge="{{ __('common.multipleSeparatedByComma') }}">{{ __('inventory.receipt') }}</flux:label>
                <flux:input placeholder="123,456,789" wire:model="receipt" />
                <flux:error name="receipt" />
            </flux:field>

            <flux:field>
                <flux:label>{{ __('inventory.dateOfAccounting') }}</flux:label>
                <flux:input type="date" wire:model="dateOfAccounting" />
            </flux:field>

            <flux:field>
                <flux:label>{{ __('inventory.guaranteeUntil') }}</flux:label>
                <flux:input type="date" wire:model="guaranteeUntil" />
            </flux:field>

            <flux:field>
                <flux:label>{{ __('inventory.nextTechnicalInspection') }}</flux:label>
                <flux:input type="date" wire:model="nextInspection" />
            </flux:field>

            <flux:field class="sm:col-span-2">
                <flux:label>{{ __('inventory.borrowable') }}</flux:label>
                <div class="flex">
                    <div class="flex-1 items-center border border-r-0 border-zinc-200 rounded-l-md px-3 py-2 text-zinc-500 dark:bg-white/5 dark:border-white/10 dark:text-gray-300 text-sm">{{ __('inventory.borrowableText') }}</div>
                    <div class="flex items-center border border-zinc-200 rounded-r-md px-3 py-1 text-zinc-500 dark:bg-white/5 dark:border-white/10 dark:text-gray-300">
                        <flux:switch wire:model="borrowable" />
                    </div>
                </div>
            </flux:field>
        </div>
        <div class="flex w-full justify-end gap-x-4 mt-6">
            <flux:button variant="primary" icon="save" wire:click="confirmSave" class="cursor-pointer">
                {{ __('common.save') }}
            </flux:button>
        </div>

        <flux:separator class="mt-8" />

        <div class="mt-8 grid md:grid-cols-2 gap-6">
            <div>
                <flux:heading class="text-[1.2rem] font-semibold mb-4">{{ __('inventory.images') }}</flux:heading>
                @if(count($pictures) > 0)
                    <div class="grid grid-cols-3 md:grid-cols-4 xl:grid-cols-5 gap-3 mb-6">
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
                <div x-data="cropper">
                    <flux:field class="flex flex-col">
                        <flux:label>{{ __('inventory.uploadPicture') }}</flux:label>
                        <input
                            type="file"
                            x-show="!imageIsSelected"
                            x-on:change="loadImage"
                            accept="image/jpeg,image/png"
                            class="h-[12rem] border border-zinc-200 dark:border-zinc-700 bg-white dark:bg-zinc-800 shadow-xsh rounded-lg p-2"
                        />
                        <img id="image" class="h-[12rem] w-full" x-show="imageIsSelected">
                        <flux:error name="imageInput" />
                    </flux:field>
                    <div class="flex justify-end gap-x-4 mt-3">
                        <flux:button
                            icon="ban"
                            @click="removeImage"
                            x-show="imageIsSelected"
                        >
                            {{ __('common.cancel') }}
                        </flux:button>
                        <flux:button
                            variant="primary"
                            icon="upload"
                            @click="cropImage"
                            x-bind:disabled="!imageIsSelected"
                        >
                            {{ __('inventory.upload') }}
                        </flux:button>
                    </div>
                </div>
            </div>
            <div>
                <flux:heading class="text-[1.2rem] font-semibold mb-4">{{ __('inventory.attachments') }}</flux:heading>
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
                <flux:field class="flex flex-col">
                    <flux:label>{{ __('inventory.uploadAttachments') }}</flux:label>
                    <input
                        type="file"
                        wire:model="attachmentsInput"
                        multiple
                        accept="application/pdf"
                        class="h-[12rem] border border-zinc-200 dark:border-zinc-700 bg-white dark:bg-zinc-800 shadow-xsh rounded-lg p-2"
                    />
                    <flux:error name="attachmentsInput" />
                </flux:field>
                @if(count($attachmentsInput) > 0)
                    <div class="mt-3 flex flex-col gap-2">
                        @foreach($attachmentsInput as $index => $file)
                            <flux:file-item :heading="$file->getClientOriginalName()">
                                <x-slot name="actions">
                                    <flux:file-item.remove
                                        wire:click="removeAttachmentFromInput({{ $index }})"
                                        aria-label="{{ 'Remove file: ' . $file->getClientOriginalName() }}"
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
            </div>
        </div>
    </div>

    <x-confirm-modal
        name="retire"
        :heading="__('inventory.retire')"
        :question="__('inventory.retireItemDialogQuestion', ['item' => $item->title])"
        :button="__('inventory.retire')"
        action="save"
    />
    <x-confirm-modal
        name="delete-image"
        :heading="__('inventory.deleteImage')"
        :question="__('inventory.deleteImageDialogQuestion')"
        :button="__('common.delete')"
        action="deleteImage('{{ $imageToDelete }}')"
    />
    <x-confirm-modal
        name="delete-attachment"
        :heading="__('inventory.deleteAttachment')"
        :question="__('inventory.deleteAttachmentDialogQuestion', ['attachment' => $attachmentToDeleteTitle])"
        :button="__('common.delete')"
        action="deleteAttachment('{{ $attachmentToDelete }}')"
    />
</div>

@script
<script>
Alpine.data('cropper', () => {
    return {
        img: null,
        imgInput: null,
        file: null,
        imageFile: null,
        imageIsSelected: false,
        cropper: null,
        loadImage() {
            this.img = document.getElementById('image');
            if (this.cropper != null) {
                this.cropper.destroy();
            }

            this.cropper = new Cropper(this.img, {
                aspectRatio: 1 / 1,
                zoomable: false,
            });

            this.file = event.target.files[0];

            if (this.file.type.indexOf('image/') === -1) {
                alert('Bitte wähle eine Bild-Datei aus. / Please select an image file.')
                return
            }

            if (typeof FileReader === 'function') {
                const reader = new FileReader()

                reader.onload = (event) => {
                    this.imageFile = event.target?.result
                    this.cropper.replace(event.target?.result)
                };

                reader.readAsDataURL(this.file);
                this.imageIsSelected = true;
                console.log(1);
            } else {
                alert('Dein Browser scheint die FileReader-API nicht zu unterstützen. / Your browser does not seem to support the FileReader API.')
            }
        },
        cropImage() {
            const croppedImage = this.cropper.getCroppedCanvas().toDataURL('image/jpeg');
            $wire.uploadImage(croppedImage);

            this.file = null
            this.imageFile = null
            if (this.cropper != null) {
                this.cropper.destroy()
            }
            this.imageIsSelected = false
        },
        removeImage() {
            this.file = null
            this.imageFile = null
            if (this.cropper != null) {
                this.cropper.destroy()
            }
            this.imageIsSelected = false
        },
    }
})
</script>
@endscript