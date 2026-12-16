<div class="px-6 pt-6 sm:px-8 flex flex-col min-h-full">
    <div class="space-y-4">
        <flux:heading size="xl">{{ __('lending.lendingRequestTitle') }}</flux:heading>
        @if ($step === 1)
            <flux:text class="text-base">{{ __('lending.lendingRequestIntro') }}</flux:text>
        @endif
    </div>

    <nav class="mt-8" aria-label="{{ __('lending.progress') }}">
        <flux:timeline horizontal class="auto-cols-fr">
            @foreach ($steps as $number => $label)
                <flux:timeline.item
                    class="relative"
                    :status="$number < $step ? 'complete' : ($number === $step ? 'current' : 'incomplete')"
                    wire:key="progress-{{ $number }}"
                >
                    <flux:timeline.indicator aria-hidden="true">
                        @if ($number < $step)
                            <flux:icon.check variant="micro" />
                        @else
                            {{ $number }}
                        @endif
                    </flux:timeline.indicator>
                    <flux:timeline.content>
                        {{-- The button covers the whole item, so the indicator can be clicked as well --}}
                        <button
                            type="button"
                            wire:click="goToStep({{ $number }})"
                            @if ($number === $step) aria-current="step" @endif
                            @class([
                                'text-center text-sm text-zinc-800 dark:text-white cursor-pointer hyphens-none',
                                'after:absolute after:inset-0 after:rounded-lg outline-none focus-visible:after:outline-2 after:outline-(--color-accent)',
                                'font-semibold' => $number === $step,
                            ])
                        >
                            <span class="sr-only">{{ $number }}.</span>
                            <span class="max-sm:sr-only">{{ $label }}</span>
                        </button>
                    </flux:timeline.content>
                </flux:timeline.item>
            @endforeach
        </flux:timeline>
    </nav>

    <div class="mt-8 pb-12 max-w-4xl w-full" wire:key="step-{{ $step }}">
        @if ($step === 1)
            <flux:heading level="2" class="text-[1.2rem] font-semibold mb-4">{{ __('lending.items') }}</flux:heading>
            <div class="space-y-6">
                @foreach($items as $subitems)
                    <div class="overflow-hidden shadow-sm ring-1 ring-zinc-200 dark:ring-zinc-700 rounded-lg">
                        <flux:table>
                            <flux:table.columns>
                                <flux:table.column colspan="3" class="bg-zinc-100 dark:bg-zinc-800 border-zinc-200 dark:border-zinc-700 !pl-3 !py-2">{{ $subitems[0]->group_title }}</flux:table.column>
                            </flux:table.columns>
                            <flux:table.rows>
                                @foreach ($subitems as $item)
                                <flux:table.row>
                                    <flux:table.cell class="w-[4.75rem] !pl-3 !pr-0">
                                        @if($item->image_url)
                                            <img src="{{ $item->image_url }}" class="size-[3.5rem] border border-zinc-300 dark:border-zinc-700 rounded-md">
                                        @else
                                            <div class="size-[3.5rem] bg-zinc-200 dark:bg-zinc-800 border border-zinc-300 dark:border-zinc-700 rounded-md flex">
                                                <flux:icon.image class="text-zinc-400 dark:text-zinc-500 size-8 m-auto" />
                                            </div>
                                        @endif
                                    </flux:table.cell>
                                    <flux:table.cell class="flex flex-col gap-2">
                                        <flux:link wire:navigate href="{{ route('items-view', ['id' => $item->id]) }}">{{ $item->title }}</flux:link>
                                        <span class="text-sm">{{ $item->id }}&nbsp; &middot;&nbsp; <flux:link wire:navigate href="{{ route('places-view', ['id' => $item->place]) }}">{{ $item->place_title }}</flux:link></span>
                                    </flux:table.cell>
                                    <flux:table.cell class="whitespace-nowrap text-right w-[7.2rem] pr-3!">
                                        <div class="flex gap-2">
                                            @if($item->number > 1 || $item->cart_number != 1)
                                                <flux:input type="number" class="!w-[6rem]" wire:key="number-{{ $item->id }}" wire:change="changeItemNumber({{ $item->id }}, $event.target.value)" value="{{ $item->cart_number }}" min="1" max="{{ $item->number }}" />
                                            @else
                                                <flux:input type="number" class="!w-[6rem]" value="{{ $item->cart_number }}" min="1" max="{{ $item->number }}" disabled />
                                            @endif
                                            <flux:button icon="trash-2" wire:click="removeFromCart({{ $item->id }})" title="{{ __('common.remove') }}" />
                                        </div>
                                    </flux:table.cell>
                                </flux:table.row>
                                @endforeach
                            </flux:table.rows>
                        </flux:table>
                </div>
                @endforeach
            </div>

            @foreach ($errors->get('items') as $message)
                <flux:error class="mt-3" :message="$message" />
            @endforeach

            <div class="mt-6 flex flex-col sm:flex-row gap-2">
                <flux:pillbox wire:model="selectedItems" multiple searchable placeholder="{{ __('inventory.selectItems') }}">
                    @foreach($selectableItems as $item)
                        <flux:pillbox.option value="{{ $item->id }}">{{ $item->title }} ({{ $item->id }})</flux:pillbox.option>
                    @endforeach
                </flux:pillbox>
                <flux:button
                    variant="primary"
                    icon="plus"
                    wire:click="addToCart"
                    title="{{ __('common.add') }}"
                />
            </div>
        @elseif ($step === 2)
            <flux:heading level="2" class="text-[1.2rem] font-semibold mb-4">{{ __('lending.event') }}</flux:heading>
            <div class="grid grid-cols-1 gap-6 sm:grid-cols-2">
                <flux:field class="col-span-full">
                    <flux:label badge="{{ __('common.required') }}">{{ __('lending.name') }}</flux:label>
                    <flux:input icon="party-popper" wire:model.live="projectName" />
                    <flux:error name="projectName" />
                </flux:field>

                <flux:field class="col-span-full">
                    <flux:label badge="{{ __('common.required') }}">{{ __('lending.projectPeriod') }}</flux:label>
                    <flux:date-picker
                        mode="range"
                        wire:model.live="projectPeriod"
                        placeholder="{{ __('lending.selectProjectPeriod') }}"
                    />
                    <flux:error name="projectPeriod" />
                </flux:field>

                <flux:field class="col-span-full">
                    <flux:label badge="{{ __('common.required') }}">{{ __('lending.projectDescription') }}</flux:label>
                    <flux:description>(mind. 300 Zeichen)</flux:description>
                    <flux:editor
                        toolbar="bold italic underline strike | bullet ordered | subscript superscript | link"
                        wire:model.live="projectDescription"
                        placeholder="{{ __('lending.describeYourProject') }}"
                    />
                    <flux:error name="projectDescription" />
                </flux:field>
            </div>
        @elseif ($step === 3)
            <flux:heading level="2" class="text-[1.2rem] font-semibold mb-4">{{ __('lending.pickupAndReturn') }}</flux:heading>
            <div class="grid grid-cols-1 gap-x-6 gap-y-8 sm:grid-cols-2">
                <flux:field class="col-span-full">
                    <flux:label badge="{{ __('common.required') }}">{{ __('lending.lendingPeriod') }}</flux:label>
                    <flux:datetime-picker
                        mode="range"
                        wire:model.live="lendingPeriod"
                        placeholder="{{ __('lending.selectLendingPeriod') }}"
                    />
                    <flux:error name="lendingPeriod" />
                </flux:field>

                <flux:field class="col-span-full">
                    <flux:label>{{ __('lending.pickupNotes') }}</flux:label>
                    <flux:editor
                        toolbar="bold italic underline strike | bullet ordered | subscript superscript | link"
                        wire:model.live="pickupNotes"
                        placeholder="{{ __('lending.pickupNotesPlaceholder') }}"
                    />
                </flux:field>

                <flux:field class="col-span-full">
                    <flux:label>{{ __('lending.returnNotes') }}</flux:label>
                    <flux:editor
                        toolbar="bold italic underline strike | bullet ordered | subscript superscript | link"
                        wire:model.live="returnNotes"
                        placeholder="{{ __('lending.returnNotesPlaceholder') }}"
                    />
                </flux:field>
            </div>
        @elseif ($step === 4)
            <flux:heading level="2" class="text-[1.2rem] font-semibold mb-4">{{ __('lending.contactData') }}</flux:heading>
            <div class="grid grid-cols-1 gap-6 sm:grid-cols-2">
                <div class="space-y-2">
                    <flux:heading>{{ __('lending.name') }}</flux:heading>
                    <flux:text class="text-base break-words">{{ $user->name }}</flux:text>
                </div>

                <div class="space-y-2">
                    <flux:heading>{{ __('lending.emailAddress') }}</flux:heading>
                    <flux:text class="text-base break-words">{{ $user->email ?: '–' }}</flux:text>
                    <flux:error name="email" />
                </div>

                <flux:field>
                    <flux:label>{{ __('lending.organization') }}</flux:label>
                    <flux:input icon="landmark" wire:model.live="organization" placeholder="{{ __('lending.organizationPlaceholder') }}" />
                </flux:field>

                <flux:field>
                    <flux:label badge="{{ __('common.required') }}">{{ __('lending.address') }}</flux:label>
                    <flux:input icon="map-pin-house" wire:model.live="address" placeholder="Max-Planck-Ring 7, 98693 Ilmenau" />
                    <flux:error name="address" />
                </flux:field>

                <flux:field>
                    <flux:label>{{ __('lending.phoneNumber') }}</flux:label>
                    <flux:input icon="phone" wire:model.live="phoneNumber" placeholder="+49 1234 56789" />
                </flux:field>
            </div>
        @else
            <flux:heading level="2" class="text-[1.2rem] font-semibold mb-4">{{ __('lending.reviewAndSend') }}</flux:heading>
            <div class="space-y-8">
                <section>
                    <div class="flex items-center justify-between gap-4 mb-2">
                        <flux:heading level="3" class="text-base! font-semibold">{{ __('lending.items') }}</flux:heading>
                        <flux:button size="sm" icon="pencil" wire:click="goToStep(1)">{{ __('common.edit') }}</flux:button>
                    </div>
                    <ul class="list-disc ml-5 text-zinc-800 dark:text-zinc-300">
                        @foreach ($items as $subitems)
                            @foreach ($subitems as $item)
                                <li>{{ $item->cart_number }} &times; {{ $item->title }} ({{ $subitems[0]->group_title }})</li>
                            @endforeach
                        @endforeach
                    </ul>
                </section>

                <section>
                    <div class="flex items-center justify-between gap-4 mb-2">
                        <flux:heading level="3" class="text-base! font-semibold">{{ __('lending.event') }}</flux:heading>
                        <flux:button size="sm" icon="pencil" wire:click="goToStep(2)">{{ __('common.edit') }}</flux:button>
                    </div>
                    <dl class="grid grid-cols-1 sm:grid-cols-[12rem_1fr] gap-x-4 gap-y-1 sm:gap-y-2 text-zinc-800 dark:text-zinc-300">
                        <dt class="font-semibold">{{ __('lending.name') }}</dt>
                        <dd class="min-w-0 break-words mb-2 sm:mb-0">{{ $projectName }}</dd>
                        <dt class="font-semibold">{{ __('lending.projectPeriod') }}</dt>
                        <dd class="min-w-0 break-words mb-2 sm:mb-0">{{ \Carbon\Carbon::parse($projectPeriod['start'] ?? null)->format('d.m.Y') }} &ndash; {{ \Carbon\Carbon::parse($projectPeriod['end'] ?? null)->format('d.m.Y') }}</dd>
                        <dt class="font-semibold">{{ __('lending.projectDescription') }}</dt>
                        <dd class="min-w-0 break-words mb-2 sm:mb-0"><div class="text">{!! \App\Support\RichText::sanitize($projectDescription) !!}</div></dd>
                    </dl>
                </section>

                <section>
                    <div class="flex items-center justify-between gap-4 mb-2">
                        <flux:heading level="3" class="text-base! font-semibold">{{ __('lending.pickupAndReturn') }}</flux:heading>
                        <flux:button size="sm" icon="pencil" wire:click="goToStep(3)">{{ __('common.edit') }}</flux:button>
                    </div>
                    <dl class="grid grid-cols-1 sm:grid-cols-[12rem_1fr] gap-x-4 gap-y-1 sm:gap-y-2 text-zinc-800 dark:text-zinc-300">
                        <dt class="font-semibold">{{ __('lending.pickup') }}</dt>
                        <dd class="min-w-0 break-words mb-2 sm:mb-0">{{ \Carbon\Carbon::parse($lendingPeriod['start'] ?? null)->format('d.m.Y H:i') }}</dd>
                        @if (trim(strip_tags($pickupNotes ?? '')) !== '')
                            <dt class="font-semibold">{{ __('lending.pickupNotes') }}</dt>
                            <dd class="min-w-0 break-words mb-2 sm:mb-0"><div class="text">{!! \App\Support\RichText::sanitize($pickupNotes) !!}</div></dd>
                        @endif
                        <dt class="font-semibold">{{ __('lending.return') }}</dt>
                        <dd class="min-w-0 break-words mb-2 sm:mb-0">{{ \Carbon\Carbon::parse($lendingPeriod['end'] ?? null)->format('d.m.Y H:i') }}</dd>
                        @if (trim(strip_tags($returnNotes ?? '')) !== '')
                            <dt class="font-semibold">{{ __('lending.returnNotes') }}</dt>
                            <dd class="min-w-0 break-words mb-2 sm:mb-0"><div class="text">{!! \App\Support\RichText::sanitize($returnNotes) !!}</div></dd>
                        @endif
                    </dl>
                </section>

                <section>
                    <div class="flex items-center justify-between gap-4 mb-2">
                        <flux:heading level="3" class="text-base! font-semibold">{{ __('lending.contactData') }}</flux:heading>
                        <flux:button size="sm" icon="pencil" wire:click="goToStep(4)">{{ __('common.edit') }}</flux:button>
                    </div>
                    <dl class="grid grid-cols-1 sm:grid-cols-[12rem_1fr] gap-x-4 gap-y-1 sm:gap-y-2 text-zinc-800 dark:text-zinc-300">
                        <dt class="font-semibold">{{ __('lending.name') }}</dt>
                        <dd class="min-w-0 break-words mb-2 sm:mb-0">{{ $user->name }}</dd>
                        <dt class="font-semibold">{{ __('lending.emailAddress') }}</dt>
                        <dd class="min-w-0 break-words mb-2 sm:mb-0">{{ $user->email }}</dd>
                        @if ($organization)
                            <dt class="font-semibold">{{ __('lending.organization') }}</dt>
                            <dd class="min-w-0 break-words mb-2 sm:mb-0">{{ $organization }}</dd>
                        @endif
                        <dt class="font-semibold">{{ __('lending.address') }}</dt>
                        <dd class="min-w-0 break-words mb-2 sm:mb-0">{{ $address }}</dd>
                        @if ($phoneNumber)
                            <dt class="font-semibold">{{ __('lending.phoneNumber') }}</dt>
                            <dd class="min-w-0 break-words mb-2 sm:mb-0">{{ $phoneNumber }}</dd>
                        @endif
                    </dl>
                </section>

                <flux:field class="col-span-full">
                    <flux:label>{{ __('lending.notes') }}</flux:label>
                    <flux:editor
                        toolbar="bold italic underline strike | bullet ordered | subscript superscript | link"
                        wire:model.live="notes"
                        placeholder="{{ __('lending.notesPlaceholder') }}"
                    />
                </flux:field>

                <flux:field class="col-span-full">
                    <flux:label badge="{{ __('common.required') }}">{{ __('lending.lendingRegulations') }}</flux:label>
                    <div class="flex">
                        <div class="items-center border border-r-0 border-zinc-200 rounded-l-md px-3 py-2 text-zinc-500 dark:bg-white/5 dark:border-white/10 dark:text-gray-300">
                            <flux:checkbox wire:model.change="termsAccepted" />
                        </div>
                        <div class="flex-1 items-center border border-zinc-200 rounded-r-md px-3 py-2 text-zinc-800 dark:bg-white/5 dark:border-white/10 dark:text-gray-300">
                            <flux:label>{{ __('lending.lendingRegulationsText') }}</flux:label>
                            <div class="flex flex-wrap gap-2">
                                <flux:button size="sm" icon="external-link" href="{{ route('lending-regulations') }}" target="_blank">{{ __('lending.lendingRegulations') }}</flux:button>
                                <flux:button size="sm" icon="external-link" href="{{ route('privacy') }}" target="_blank">{{ __('common.privacyPolicy') }}</flux:button>
                            </div>
                        </div>
                    </div>
                    <flux:error name="termsAccepted" />
                </flux:field>
            </div>
        @endif
    </div>

    <div class="py-6 -mx-6 sm:-mx-8 mt-auto px-6 sm:px-8 flex flex-wrap items-center justify-end gap-4 border-t border-zinc-200 dark:border-zinc-700 bg-zinc-100 dark:bg-zinc-800">
        <flux:button icon="ban" wire:navigate href="{{ route('items-index') }}" class="mr-auto">
            {{ __('common.cancel') }}
        </flux:button>
        @if ($step > 1)
            <flux:button icon="arrow-left" wire:click="goToStep({{ $step - 1 }})">
                {{ __('common.back') }}
            </flux:button>
        @endif
        @if ($step < count($steps))
            <flux:button variant="primary" icon:trailing="arrow-right" wire:click="goToStep({{ $step + 1 }})">
                {{ __('common.next') }}
            </flux:button>
        @else
            <flux:button variant="primary" icon="send" wire:click="sendRequest">
                {{ __('lending.sendRequest') }}
            </flux:button>
        @endif
    </div>
</div>

@script
<script>
// The page is scrolled inside <main>, so a new step would start in the middle
$wire.on('step-changed', () => document.querySelector('main')?.scrollTo(0, 0));
</script>
@endscript