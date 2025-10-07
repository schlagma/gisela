<div class="flex flex-col h-full p-6 sm:p-8 overflow-y-auto" x-data="{ dialogPicture: false }">
    <div class="space-y-12">
        <div>
            <flux:heading size="xl">{{ __('inventory.editItem') }}</flux:heading>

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
                    <flux:select variant="listbox" searchable wire:model="partOf" placeholder="{{ __('inventory.selectItem') }}">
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
                    <flux:input
                            type="number"
                            wire:model="acquisitionCost"
                            min="0"
                            step=".01"
                    />
                    <flux:error name="aquisitionCost" />
                </flux:field>

                <flux:field class="md:col-span-2">
                    <flux:label>{{ __('inventory.project') }}</flux:label>
                    <flux:description>({{ __('common.multipleSeparatedByComma') }})</flux:description>
                    <flux:input type="text" wire:model="project" />
                    <flux:error name="project" />
                </flux:field>

                <flux:field class="md:col-span-2">
                    <flux:label>{{ __('inventory.receipt') }}</flux:label>
                    <flux:description>({{ __('common.multipleSeparatedByComma') }})</flux:description>
                    <flux:input type="text" wire:model="receipt" />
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
                        <div class="flex-1 items-center border border-r-0 border-zinc-300 rounded-l-md px-3 py-2 text-zinc-500 dark:bg-white/5 dark:border-white/10 dark:text-gray-300">{{ __('inventory.borrowableText') }}</div>
                        <div class="flex items-center border border-zinc-300 rounded-r-md px-3 py-1 text-zinc-500 dark:bg-white/5 dark:border-white/10 dark:text-gray-300">
                            <flux:switch wire:model="borrowable" />
                        </div>
                    </div>
                </flux:field>
            </div>
            <div class="flex w-full justify-end gap-x-4 mt-6">
                <flux:button icon="ban" wire:navigate href="{{ url()->previous() }}">
                    {{ __('common.cancel') }}
                </flux:button>
                <flux:button variant="primary" icon="save" wire:click="save">
                    {{ __('common.save') }}
                </flux:button>
            </div>
            <div class="mt-8">
                <flux:heading class="text-[1.2rem] font-semibold mb-4">{{ __('inventory.image') }}</flux:heading>
                <div x-data="cropper">
                    <div>
                        <input
                            id="imageInput"
                            type="file"
                            accept="image/*"
                            class="w-full h-[15rem] px-3 py-2 border border-zinc-200 rounded-md cursor-pointer"
                            :value="imageCropped"
                            x-show="!imageIsSelected"
                            x-on:change="loadImage"
                        >
                        <img id="image" class="h-full" x-show="imageIsSelected">
                    </div>
                    <div class="flex justify-end gap-x-4 mt-6">
                        <flux:button icon="ban" @click="removeImage">
                            {{ __('common.cancel') }}
                        </flux:button>
                        <flux:button variant="primary" icon="crop" @click="cropImage">
                            {{ __('inventory.crop') }}
                        </flux:button>
                    </div>
                </div>
            </div>
            <div class="mt-8">
                <flux:heading class="text-[1.2rem] font-semibold mb-4">{{ __('inventory.attachments') }}</flux:heading>

                <input
                    type="file"
                    multiple
                    wire:model="attachments"
                    class="w-full h-[8rem] px-3 py-2 border border-zinc-200 rounded-md cursor-pointer"
                />
                <div class="flex justify-end gap-x-4 mt-6">
                    <flux:button icon="ban" @click="removeImage">
                        {{ __('common.cancel') }}
                    </flux:button>
                    <flux:button variant="primary" icon="upload" @click="cropImage">
                        {{ __('inventory.upload') }}
                    </flux:button>
                </div>
            </div>
        </div>
    </div>
</div>

@assets
<link rel="stylesheet" href="/libs/cropperjs/dist/cropper.min.css">
<script src="/libs/cropperjs/dist/cropper.min.js"></script>
@endassets

@script
<script>
Alpine.data('cropper', () => {
    return {
        img: null,
        imgInput: null,
        file: null,
        imageFile: null,
        imageCropped: null,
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

            this.file = event.target.files[0]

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
            } else {
                alert('Dein Browser scheint die FileReader-API nicht zu unterstützen. / Your browser does not seem to support the FileReader API.')
            }
        },
        cropImage() {
            $wire.image = this.cropper.getCroppedCanvas().toDataURL('image/jpeg')
            $wire.hasNewImage = true
            this.imageAdded = true
            this.dialogPicture = false
        },
        removeImage() {
            this.file = null
            this.imageFile = null
            this.imageCropped = null
            if (this.cropper != null) {
                this.cropper.destroy()
            }
            this.imageIsSelected = false
            $wire.image = null
            this.dialogPicture = false
        },
    }
})
</script>
@endscript