<div class="p-6 sm:px-8 w-full h-full">
    <div class="sm:flex">
        <flux:heading size="xl">{{ $lending->project_name }}</flux:heading>
        <div class="ml-auto mt-4 sm:mt-0 flex flex-wrap gap-2">
            @can('admin', Auth::user())
                <flux:button icon="file-text" wire:click="generatePdf">PDF</flux:button>
                <flux:modal.trigger name="history">
                    <flux:button icon="history">{{ __('common.history') }}</flux:button>
                </flux:modal.trigger>
                <flux:modal.trigger name="delete">
                    <flux:button icon="trash-2">{{ __('common.delete') }}</flux:button>
                </flux:modal.trigger>
            @elsecan('hv', Auth::user())
                <flux:button icon="file-text" wire:click="generatePdf">PDF</flux:button>
            @else
                @if($isLendingOfficer)
                    <flux:button icon="file-text" wire:click="generatePdf">PDF</flux:button>
                @endif
            @endcanany
        </div>
    </div>

    <div class="grid gap-8 mt-6">
        <fieldset>
            <legend>{{ __('lending.status') }}</legend>
            <div class="p-4 overflow-x-auto">
                <svg ref="applicationFlow" class="w-[384px] h-[554px] lg:w-[826px] lg:h-[154px] mx-auto">
                    <title>{{ __('lending.flowchartAltText') }}</title>
                    <g class="translate-x-[2px] translate-y-[2px]">
                        @if ($lending->status == '1')
                            <rect width="160" height="50" rx="6" ry="6" class="fill-green-300 dark:fill-green-400 stroke-green-500 dark:stroke-green-300 stroke-[1.5]" />
                            <text x="80" y="29" class="fill-zinc-800" text-anchor="middle">{{ __('lending.submitted') }}</text>
                        @else
                            <rect width="160" height="50" rx="6" ry="6" class="fill-zinc-200 dark:fill-zinc-700 stroke-[1.5] stroke-zinc-600 dark:stroke-zinc-400" />
                            <text x="80" y="29" class="fill-zinc-800 dark:fill-white" text-anchor="middle">{{ __('lending.submitted') }}</text>
                        @endif

                        <path d="M 161,25 T 214,25" class="stroke-[1.5] stroke-zinc-600 dark:stroke-zinc-400 fill-none"></path>
                        <path d="M 216,25 L 206,22 V 28 Z" class="stroke-[1.5] stroke-zinc-600 dark:stroke-zinc-400 fill-zinc-600 dark:fill-zinc-400"></path>

                        <path d="M 80,51 T 80,95" class="stroke-[1.5] stroke-zinc-600 dark:stroke-zinc-400 fill-none"></path>
                        <path d="M 80,96 L 77,86 H 83 Z" class="stroke-[1.5] stroke-zinc-600 dark:stroke-zinc-400 fill-zinc-600 dark:fill-zinc-400"></path>
                    </g>
                    <g class="translate-x-[222px] translate-y-[2px] lg:translate-x-[2px] lg:translate-y-[102px]">
                        @if ($lending->status == '6')
                            <rect width="160" height="50" rx="6" ry="6" class="fill-green-300 dark:fill-green-400 stroke-green-500 dark:stroke-green-300 stroke-[1.5] dark:stroke-zinc-400" />
                            <text x="80" y="29" class="fill-zinc-800" text-anchor="middle">{{ __('lending.withdrawn') }}</text>
                        @elseif ($lending->status == '1' && $lending->username == auth()->user()->username || $lending->status == '2' && $lending->username == auth()->user()->username)
                            <rect wire:click="setStatusWithdrawn" width="160" height="50" rx="6" ry="6" class="fill-sky-300 hover:fill-sky-400 stroke-sky-500 dark:stroke-sky-200 stroke-[1.5] cursor-pointer" />
                            <text wire:click="setStatusWithdrawn" x="80" y="29" class="fill-zinc-800 cursor-pointer" text-anchor="middle">{{ __('lending.withdrawn') }}</text>
                        @else
                            <rect width="160" height="50" rx="6" ry="6" class="fill-zinc-200 dark:fill-zinc-700 stroke-[1.5] stroke-zinc-600 dark:stroke-zinc-400" />
                            <text x="80" y="29" class="fill-zinc-800 dark:fill-white" text-anchor="middle">{{ __('lending.withdrawn') }}</text>
                        @endif

                        <path d="M 166,25 T 219,25" class="stroke-[1.5] stroke-zinc-600 dark:stroke-zinc-400 fill-none"></path>
                        <path d="M 163,25 L 173,22 V 28 Z" class="stroke-[1.5] stroke-zinc-600 dark:stroke-zinc-400 fill-zinc-600 dark:fill-zinc-400"></path>
                    </g>
                    <g class="translate-x-[2px] translate-y-[102px] lg:translate-x-[222px] lg:translate-y-[2px]">
                        @if ($lending->status == '2')
                            <rect width="160" height="150" rx="6" ry="6" class="fill-green-300 dark:fill-green-400 stroke-green-500 dark:stroke-green-300 stroke-[1.5] dark:stroke-zinc-400" />
                            <text x="80" y="29" class="fill-zinc-800" text-anchor="middle">{{ __('lending.inProcess') }}</text>
                        @else
                            <rect width="160" height="150" rx="6" ry="6" class="fill-zinc-200 dark:fill-zinc-700 stroke-[1.5] stroke-zinc-600 dark:stroke-zinc-400" />
                            <text x="80" y="29" class="fill-zinc-800 dark:fill-white" text-anchor="middle">{{ __('lending.inProcess') }}</text>
                        @endif

                        <path d="M 161,25 T 214,25" class="hidden lg:inline stroke-[1.5] stroke-zinc-600 dark:stroke-zinc-400 fill-none"></path>
                        <path d="M 216,25 L 206,22 V 28 Z" class="hidden lg:inline stroke-[1.5] stroke-zinc-600 dark:stroke-zinc-400 fill-zinc-600 dark:fill-zinc-400"></path>

                        <path d="M 161,125 T 214,125" class="hidden lg:inline stroke-[1.5] stroke-zinc-600 dark:stroke-zinc-400 fill-none"></path>
                        <path d="M 216,125 L 206,122 V 128 Z" class="hidden lg:inline stroke-[1.5] stroke-zinc-600 dark:stroke-zinc-400 fill-zinc-600 dark:fill-zinc-400"></path>

                        <path d="M 161,25 T 300,25" class="lg:hidden stroke-[1.5] stroke-zinc-600 dark:stroke-zinc-400 fill-none"></path>
                        <path d="M 300,-45 T 300,25" class="lg:hidden stroke-[1.5] stroke-zinc-600 dark:stroke-zinc-400 fill-none"></path>
                        <path d="M 300,-47 L 297,-37 H 303 Z" class="lg:hidden stroke-[1.5] stroke-zinc-600 dark:stroke-zinc-400 fill-zinc-600 dark:fill-zinc-400"></path>

                        <path d="M 80,150 T 80,195" class="lg:hidden stroke-[1.5] stroke-zinc-600 dark:stroke-zinc-400 fill-none"></path>
                        <path d="M 80,196 L 77,186 H 83 Z" class="lg:hidden stroke-[1.5] stroke-zinc-600 dark:stroke-zinc-400 fill-zinc-600 dark:fill-zinc-400"></path>

                        <path d="M 161,125 T 214,125" class="lg:hidden stroke-[1.5] stroke-zinc-600 dark:stroke-zinc-400 fill-none"></path>
                        <path d="M 216,125 L 206,122 V 128 Z" class="lg:hidden stroke-[1.5] stroke-zinc-600 dark:stroke-zinc-400 fill-zinc-600 dark:fill-zinc-400"></path>

                        <g transform="translate(20,55)">
                            @if ($lending->status == '2' && $lending->ab_ok_date)
                                <rect id="ab-ok" width="120" height="30" rx="6" ry="6" class="fill-green-300 dark:fill-green-400 stroke-green-500 dark:stroke-green-300 stroke-[1.5]" />
                                <text x="60" y="21" class="fill-zinc-800" text-anchor="middle">{{ __('lending.lendingOfficerOk') }}</text>
                            @elseif ($lending->status == '1' || $lending->status == '2' && !$lending->ab_ok_date)
                                @can('admin', Auth::user())
                                    <rect wire:click="setAbOk" id="ab-ok" width="120" height="30" rx="6" ry="6" class="fill-sky-300 hover:fill-sky-400 stroke-sky-500 dark:stroke-sky-200 stroke-[1.5] cursor-pointer" />
                                    <text wire:click="setAbOk" x="60" y="21" class="fill-zinc-800 cursor-pointer" text-anchor="middle">{{ __('lending.lendingOfficerOk') }}</text>
                                @else
                                    @if($isLendingOfficer)
                                        <rect wire:click="setAbOk" id="ab-ok" width="120" height="30" rx="6" ry="6" class="fill-sky-300 hover:fill-sky-400 stroke-sky-500 dark:stroke-sky-200 stroke-[1.5] cursor-pointer" />
                                        <text wire:click="setAbOk" x="60" y="21" class="fill-zinc-800 cursor-pointer" text-anchor="middle">{{ __('lending.lendingOfficerOk') }}</text>
                                    @else
                                        <rect id="ab-ok" width="120" height="30" rx="6" ry="6" class="fill-zinc-200 dark:fill-zinc-700 stroke-[1.5] stroke-zinc-600 dark:stroke-zinc-400" />
                                        <text x="60" y="21" class="fill-zinc-800 dark:fill-white" text-anchor="middle">{{ __('lending.lendingOfficerOk') }}</text>
                                    @endif
                                @endcanany
                            @else
                                <rect id="ab-ok" width="120" height="30" rx="6" ry="6" class="fill-zinc-200 dark:fill-zinc-700 stroke-[1.5] stroke-zinc-600 dark:stroke-zinc-400" />
                                <text x="60" y="21" class="fill-zinc-800 dark:fill-white" text-anchor="middle">{{ __('lending.lendingOfficerOk') }}</text>
                            @endif
                        </g>

                        <g transform="translate(20,100)">
                            @if ($lending->status == '2' && $lending->hv_ok_date)
                                <rect id="hv-ok" width="120" height="30" rx="6" ry="6" class="fill-green-300 dark:fill-green-400 stroke-green-500 dark:stroke-green-300 stroke-[1.5]" />
                                <text x="60" y="21" class="fill-zinc-800" text-anchor="middle">{{ __('lending.budgetOfficerOk') }}</text>
                            @elseif ($lending->status == '1' || $lending->status == '2' && !$lending->hv_ok_date)
                                @canany(['admin', 'hv'], Auth::user())
                                    <rect wire:click="setHvOk" id="hv-ok" width="120" height="30" rx="6" ry="6" class="fill-sky-300 hover:fill-sky-400 stroke-sky-500 dark:stroke-sky-200 stroke-[1.5] cursor-pointer" />
                                    <text wire:click="setHvOk" x="60" y="21" class="fill-zinc-800 cursor-pointer" text-anchor="middle">{{ __('lending.budgetOfficerOk') }}</text>
                                @else
                                    <rect id="hv-ok" width="120" height="30" rx="6" ry="6" class="fill-zinc-200 dark:fill-zinc-700 stroke-[1.5] stroke-zinc-600 dark:stroke-zinc-400" />
                                    <text x="60" y="21" class="fill-zinc-800 dark:fill-white" text-anchor="middle">{{ __('lending.budgetOfficerOk') }}</text>
                                @endcanany
                            @else
                                <rect id="hv-ok" width="120" height="30" rx="6" ry="6" class="fill-zinc-200 dark:fill-zinc-700 stroke-[1.5] stroke-zinc-600 dark:stroke-zinc-400" />
                                <text x="60" y="21" class="fill-zinc-800 dark:fill-white" text-anchor="middle">{{ __('lending.budgetOfficerOk') }}</text>
                            @endif
                        </g>
                    </g>
                    <g class="translate-x-[222px] translate-y-[202px] lg:translate-x-[442px] lg:translate-y-[102px]">
                        @if ($lending->status == '7')
                            <rect id="rejected" width="160" height="50" rx="6" ry="6" class="fill-green-300 dark:fill-green-400 stroke-green-500 dark:stroke-green-300 stroke-[1.5]" />
                            <text x="80" y="29" class="fill-zinc-800" text-anchor="middle">{{ __('lending.rejected') }}</text>
                        @elseif ($lending->status == '1' || $lending->status == '2' || $lending->status == '3')
                            @canany(['admin', 'hv'], Auth::user())
                                <rect wire:click="setStatusRejected" id="rejected" width="160" height="50" rx="6" ry="6" class="fill-sky-300 hover:fill-sky-400 stroke-sky-500 dark:stroke-sky-200 stroke-[1.5] cursor-pointer" />
                                <text wire:click="setStatusRejected" x="80" y="29" class="fill-zinc-800 cursor-pointer" text-anchor="middle">{{ __('lending.rejected') }}</text>
                            @else
                                @if($isLendingOfficer)
                                    <rect wire:click="setStatusRejected" id="rejected" width="160" height="50" rx="6" ry="6" class="fill-sky-300 hover:fill-sky-400 stroke-sky-500 dark:stroke-sky-200 stroke-[1.5] cursor-pointer" />
                                    <text wire:click="setStatusRejected" x="80" y="29" class="fill-zinc-800 cursor-pointer" text-anchor="middle">{{ __('lending.rejected') }}</text>
                                @else
                                    <rect id="rejected" width="160" height="50" rx="6" ry="6" class="fill-zinc-200 dark:fill-zinc-700 stroke-[1.5] stroke-zinc-600 dark:stroke-zinc-400" />
                                    <text x="80" y="29" class="fill-zinc-800 dark:fill-white" text-anchor="middle">{{ __('lending.rejected') }}</text>
                                @endif
                            @endcanany
                        @else
                            <rect id="rejected" width="160" height="50" rx="6" ry="6" class="fill-zinc-200 dark:fill-zinc-700 stroke-[1.5] stroke-zinc-600 dark:stroke-zinc-400" />
                            <text x="80" y="29" class="fill-zinc-800 dark:fill-white" text-anchor="middle">{{ __('lending.rejected') }}</text>
                        @endif
                    </g>
                    <g class="translate-x-[2px] translate-y-[302px] lg:translate-x-[442px] lg:translate-y-[2px]">
                        @if ($lending->status == '3')
                            <rect id="ready" width="160" height="50" rx="6" ry="6" class="fill-green-300 dark:fill-green-400 stroke-green-500 dark:stroke-green-300 stroke-[1.5]" />
                            <text x="80" y="29" class="fill-zinc-800" text-anchor="middle">{{ __('lending.ready') }}</text>
                        @else
                            <rect id="ready" width="160" height="50" rx="6" ry="6" class="fill-zinc-200 dark:fill-zinc-700 stroke-[1.5] stroke-zinc-600 dark:stroke-zinc-400" />
                            <text x="80" y="29" class="fill-zinc-800 dark:fill-white" text-anchor="middle">{{ __('lending.ready') }}</text>
                        @endif

                        <path d="M 161,25 T 214,25" class="hidden lg:inline stroke-[1.5] stroke-zinc-600 dark:stroke-zinc-400 fill-none"></path>
                        <path d="M 216,25 L 206,22 V 28 Z" class="hidden lg:inline stroke-[1.5] stroke-zinc-600 dark:stroke-zinc-400 fill-zinc-600 dark:fill-zinc-400"></path>

                        <path d="M 80,51 T 80,95" class="stroke-[1.5] stroke-zinc-600 dark:stroke-zinc-400 fill-none"></path>
                        <path d="M 80,96 L 77,86 H 83 Z" class="stroke-[1.5] stroke-zinc-600 dark:stroke-zinc-400 fill-zinc-600 dark:fill-zinc-400"></path>
                    </g>
                    <g class="translate-x-[2px] translate-y-[402px] lg:translate-x-[662px] lg:translate-y-[2px]">
                        @if ($lending->status == '4')
                            <rect id="borrowed" width="160" height="50" rx="6" ry="6" class="fill-green-300 dark:fill-green-400 stroke-green-500 dark:stroke-green-300 stroke-[1.5]" />
                            <text x="80" y="29" class="fill-zinc-800" text-anchor="middle">{{ __('lending.borrowed') }}</text>
                        @elseif ($lending->status == '3')
                            @can('admin', Auth::user())
                                @if($lending->deposit == 0 || $lending->deposit > 0 && $lending->deposit_paid_date)
                                    <rect wire:click="setStatusBorrowed" id="borrowed" width="160" height="50" rx="6" ry="6" class="fill-sky-300 hover:fill-sky-400 stroke-sky-500 dark:stroke-sky-200 stroke-[1.5] cursor-pointer" />
                                    <text wire:click="setStatusBorrowed" x="80" y="29" class="fill-zinc-800 cursor-pointer" text-anchor="middle">{{ __('lending.borrowed') }}</text>
                                @else
                                    <rect id="borrowed" width="160" height="50" rx="6" ry="6" class="fill-zinc-200 dark:fill-zinc-700 stroke-[1.5] stroke-zinc-600 dark:stroke-zinc-400" />
                                    <text x="80" y="29" class="fill-zinc-800 dark:fill-white" text-anchor="middle">{{ __('lending.borrowed') }}</text>
                                @endif
                            @else
                                @if($isLendingOfficer)
                                    @if($lending->deposit == 0 || $lending->deposit > 0 && $lending->deposit_paid_date)
                                        <rect wire:click="setStatusBorrowed" id="borrowed" width="160" height="50" rx="6" ry="6" class="fill-sky-300 hover:fill-sky-400 stroke-sky-500 dark:stroke-sky-200 stroke-[1.5] cursor-pointer" />
                                        <text wire:click="setStatusBorrowed" x="80" y="29" class="fill-zinc-800 cursor-pointer" text-anchor="middle">{{ __('lending.borrowed') }}</text>
                                    @else
                                        <rect id="borrowed" width="160" height="50" rx="6" ry="6" class="fill-zinc-200 dark:fill-zinc-700 stroke-[1.5] stroke-zinc-600 dark:stroke-zinc-400" />
                                        <text x="80" y="29" class="fill-zinc-800 dark:fill-white" text-anchor="middle">{{ __('lending.borrowed') }}</text>
                                    @endif
                                @else
                                    <rect id="borrowed" width="160" height="50" rx="6" ry="6" class="fill-zinc-200 dark:fill-zinc-700 stroke-[1.5] stroke-zinc-600 dark:stroke-zinc-400" />
                                    <text x="80" y="29" class="fill-zinc-800 dark:fill-white" text-anchor="middle">{{ __('lending.borrowed') }}</text>
                                @endif
                            @endcan
                        @else
                            <rect id="borrowed" width="160" height="50" rx="6" ry="6" class="fill-zinc-200 dark:fill-zinc-700 stroke-[1.5] stroke-zinc-600 dark:stroke-zinc-400" />
                            <text x="80" y="29" class="fill-zinc-800 dark:fill-white" text-anchor="middle">{{ __('lending.borrowed') }}</text>
                        @endif

                        <path d="M 80,51 T 80,95" class="stroke-[1.5] stroke-zinc-600 dark:stroke-zinc-400 fill-none"></path>
                        <path d="M 80,96 L 77,86 H 83 Z" class="stroke-[1.5] stroke-zinc-600 dark:stroke-zinc-400 fill-zinc-600 dark:fill-zinc-400"></path>
                    </g>
                    <g class="translate-x-[2px] translate-y-[502px] lg:translate-x-[662px] lg:translate-y-[102px]">
                        @if ($lending->status == '5')
                            <rect id="returned" width="160" height="50" rx="6" ry="6" class="fill-green-300 dark:fill-green-400 stroke-green-500 dark:stroke-green-300 stroke-[1.5]" />
                            <text x="80" y="29" class="fill-zinc-800" text-anchor="middle">{{ __('lending.returned') }}</text>
                        @elseif ($lending->status == '4')
                            @canany('admin', Auth::user())
                                <rect wire:click="setStatusReturned" id="returned" width="160" height="50" rx="6" ry="6" class="fill-sky-300 hover:fill-sky-400 stroke-sky-500 dark:stroke-sky-200 stroke-[1.5] cursor-pointer" />
                                <text wire:click="setStatusReturned" x="80" y="29" class="fill-zinc-800 cursor-pointer" text-anchor="middle">{{ __('lending.returned') }}</text>
                            @else
                                @if($isLendingOfficer)
                                    <rect wire:click="setStatusReturned" id="returned" width="160" height="50" rx="6" ry="6" class="fill-sky-300 hover:fill-sky-400 stroke-sky-500 dark:stroke-sky-200 stroke-[1.5] cursor-pointer" />
                                    <text wire:click="setStatusReturned" x="80" y="29" class="fill-zinc-800 cursor-pointer" text-anchor="middle">{{ __('lending.returned') }}</text>
                                @else
                                    <rect id="returned" width="160" height="50" rx="6" ry="6" class="fill-zinc-200 dark:fill-zinc-700 stroke-[1.5] stroke-zinc-600 dark:stroke-zinc-400" />
                                    <text x="80" y="29" class="fill-zinc-800 dark:fill-white" text-anchor="middle">{{ __('lending.returned') }}</text>
                                @endif
                            @endcan
                        @else
                            <rect id="returned" width="160" height="50" rx="6" ry="6" class="fill-zinc-200 dark:fill-zinc-700 stroke-[1.5] stroke-zinc-600 dark:stroke-zinc-400" />
                            <text x="80" y="29" class="fill-zinc-800 dark:fill-white" text-anchor="middle">{{ __('lending.returned') }}</text>
                        @endif
                    </g>
                </svg>
            </div>
            <div class="p-4 overflow-x-auto">
                <svg ref="applicationFlow" class="w-[336px] h-[40px] ml-auto">
                    <title>{{ __('common.legend') }}</title>
                    <g class="translate-x-[2px] translate-y-[2px]">
                        <rect id="" width="160" height="35" rx="6" ry="6" class="fill-green-300 dark:fill-green-400 stroke-green-500 dark:stroke-green-300 stroke-[1.5]" />
                        <text x="80" y="22" class="fill-zinc-800 text-sm" text-anchor="middle">{{ __('lending.currentStatus') }}</text>
                    </g>
                    <g class="translate-x-[172px] translate-y-[2px]">
                        <rect id="" width="160" height="35" rx="6" ry="6" class="fill-sky-300 stroke-sky-500 dark:stroke-sky-200 stroke-[1.5]" />
                        <text x="80" y="22" class="fill-zinc-800 text-sm" text-anchor="middle">{{ __('lending.changePossible') }}</text>
                    </g>
                </svg>
            </div>
        </fieldset>

        <fieldset>
            <legend>{{ __('lending.approval') }}</legend>
            <div class="p-4">
                @if($lending->status != 7)
                <div class="grid md:grid-cols-2 lg:grid-cols-[1fr_2fr] gap-6">
                    <div class="flex flex-col">
                        <span class="font-semibold">{{ __('lending.lendingOfficer') }}</span>
                        @if($lending->ab_ok_date)
                        <span>{{ $lending->ab_name }} ({{ \Carbon\Carbon::parse($lending->ab_ok_date)->format('Y-m-d H:i') }})</span>
                        @else
                            @if($lending->status < 6)
                                @if($isLendingOfficer)
                                    <flux:button variant="primary" wire:click="setAbOk" class="mt-2">{{ __('lending.lendingOfficerOk') }}</flux:button>
                                @else
                                    <span>{{ __('lending.pending') }}</span>
                                @endif
                            @endif
                        @endif
                    </div>
                    <div class="flex flex-col">
                        <span class="font-semibold">{{ __('lending.budgetOfficer') }}</span>
                        @if($lending->hv_ok_date)
                        <span>{{ $lending->hv_name }} ({{ \Carbon\Carbon::parse($lending->hv_ok_date)->format('Y-m-d H:i') }})</span>
                        @else
                            @if($lending->status < 6)
                                @can('hv', Auth::user())
                                    <flux:button variant="primary" wire:click="setHvOk" class="mt-2">{{ __('lending.factuallyChecked') }}</flux:button>
                                @else
                                    <span>{{ __('lending.pending') }}</span>
                                @endcan
                            @endif
                        @endif
                    </div>
                </div>
                @endif
                @if($lending->status < 4 || $lending->status == 7)
                    @canany(['admin', 'hv'], Auth::user())
                        @if($lending->status != 7)
                            <hr class="my-4 border-zinc-200 dark:border-zinc-600" />
                        @endif

                    <div class="grid gap-6">
                        <div class="flex flex-col">
                            <span class="font-semibold">{{ __('lending.rejection' ) }}</span>
                            @if($lending->status == '7')
                            <span>{{ $lending->reject_name }} ({{ \Carbon\Carbon::parse($lending->reject_date)->format('Y-m-d H:i') }})</span>
                            @else
                                @canany(['admin', 'hv'], Auth::user())
                                    <flux:composer wire:model="rejectReason" rows="3" label="{{ __('lending.sendMessage') }}" label:sr-only class="mt-2">
                                        <x-slot name="input">
                                            <flux:editor variant="borderless" toolbar="bold italic underline | bullet ordered | subscript superscript | link" />
                                        </x-slot>
                                        <x-slot name="actionsTrailing">
                                            <flux:button
                                                size="sm"
                                                variant="primary"
                                                wire:click="setStatusRejected"
                                            >
                                                {{ __('lending.reject') }}
                                            </flux:button>
                                        </x-slot>
                                    </flux:composer>
                                @endcanany
                            @endif
                        </div>
                        @if ($lending->reject_reason)
                        <div class="flex flex-col">
                            <span class="font-semibold">{{ __('lending.reasonForRejection') }}</span>
                            <span class="space-y-2">{!! $lending->reject_reason !!}</span>
                        </div>
                        @endif
                    </div>
                    @else
                        @if($isLendingOfficer)
                            @if($lending->status != 7)
                                <hr class="my-4 border-zinc-200 dark:border-zinc-600" />
                            @endif

                            <div class="grid gap-6">
                                <div class="flex flex-col">
                                    <span class="font-semibold">{{ __('lending.rejection' ) }}</span>
                                    @if($lending->status == '7')
                                    <span>{{ $lending->rejrect_name }} ({{ \Carbon\Carbon::parse($lending->reject_date)->format('Y-m-d H:i') }})</span>
                                    @else
                                        <flux:composer wire:model="rejectReason" rows="3" label="{{ __('lending.sendMessage') }}" label:sr-only class="mt-2">
                                            <x-slot name="input">
                                                <flux:editor variant="borderless" toolbar="bold italic underline | bullet ordered | subscript superscript | link" />
                                            </x-slot>
                                            <x-slot name="actionsTrailing">
                                                <flux:button
                                                    size="sm"
                                                    variant="primary"
                                                    wire:click="setStatusRejected"
                                                >
                                                    {{ __('lending.reject') }}
                                                </flux:button>
                                            </x-slot>
                                        </flux:composer>
                                    @endif
                                </div>
                                @if ($lending->reject_reason)
                                <div class="flex flex-col">
                                    <span class="font-semibold">{{ __('lending.reasonForRejection') }}</span>
                                    <span class="space-y-2">{!! $lending->reject_reason !!}</span>
                                </div>
                                @endif
                            </div>
                        @elseif($lending->status == 7 && $lending->reject_date)
                            @if($lending->status != 7)
                                <hr class="my-4 border-zinc-200 dark:border-zinc-600" />
                            @endif
                        <div class="grid md:grid-cols-2 lg:grid-cols-[1fr_2fr] gap-6">
                            <div class="flex flex-col">
                                <span class="font-semibold">{{ __('lending.rejection' ) }}</span>
                                <span>{{ $lending->reject_name }} ({{ \Carbon\Carbon::parse($lending->reject_date)->format('Y-m-d H:i') }})</span>
                            </div>
                            <div class="flex flex-col">
                                <span class="font-semibold">{{ __('lending.reasonForRejection') }}</span>
                                <span class="space-y-2">{!! $lending->reject_reason !!}</span>
                            </div>
                        </div>
                        @endif
                    @endcanany
                @endif
            </div>
        </fieldset>

        @if ($lending->status != '6')
        <fieldset>
            <legend>{{ __('lending.deposit') }}</legend>
            <div class="p-4">
                <div class="grid md:grid-cols-2 lg:grid-cols-[1fr_2fr] gap-6">
                    <div class="flex flex-col">
                        <span class="font-semibold">{{ __('lending.depositAmount') }}</span>
                        @if ($lending->status < 3 && !$lending->deposit_paid_date)
                            @canany(['admin', 'hv'], Auth::user())
                                <flux:input.group>
                                    <flux:input
                                        wire:model="deposit"
                                        type="number"
                                        min="0"
                                        step=".01"
                                        class="mt-2"
                                    />
                                    <flux:button
                                        variant="primary"
                                        icon="save"
                                        wire:click="setDeposit"
                                        title="{{ __('common.save') }}"
                                        class="mt-2"
                                    />
                                </flux:input.group>
                                <flux:error name="deposit" />
                            @else
                            <span>{{ $lending->deposit }} €</span>
                            @endcan
                        @else
                        <span>{{ $lending->deposit }} €</span>
                        @endif
                    </div>
                    @if ($lending->status > 2 && $lending->status < 6)
                    <div class="flex flex-col">
                        @if ($lending->deposit > 0)
                        <span class="font-semibold">{{ __('lending.depositPaid') }}</span>
                        @endif
                        @if ($lending->deposit_paid_date && $lending->deposit > 0)
                        <span>{{ $lending->deposit_paid_name }} ({{ \Carbon\Carbon::parse($lending->deposit_paid_date)->format('Y-m-d H:i') }})</span>
                        @elseif ($lending->deposit > 0)
                            @can('kv', Auth::user())
                            <flux:button variant="primary" wire:click="setDepositPaid" class="mt-2">{{ __('lending.paid') }}</flux:button>
                            @else
                            <span>{{ __('lending.pending') }}</span>
                            @endif
                        @endif
                    </div>
                    @endif
                </div>
            </div>
        </fieldset>
        @endif

        @if ($lending->status == 3 || $lending->status == '4' || $lending->status == '5')
        <fieldset>
            <legend>{{ __('lending.issuingAndReturning') }}</legend>
            <div class="p-4">
                <div class="grid md:grid-cols-2 gap-6">
                    <div class="flex flex-col">
                        <span class="font-semibold">{{ __('lending.issued') }}</span>
                        @if($lending->issued_date)
                            <span>{{ $lending->issued_name }} ({{ \Carbon\Carbon::parse($lending->issued_date)->format('Y-m-d H:i') }})</span>
                        @else
                            @if($isLendingOfficer)
                                <flux:button variant="primary" wire:click="setStatusBorrowed" class="mt-2">{{ __('lending.issued') }}</flux:button>
                            @else
                                <span>{{ __('lending.pending') }}</span>
                            @endif
                        @endif
                    </div>

                    @if ($lending->status == '4' || $lending->status == 5)
                        <div class="flex flex-col">
                            <span class="font-semibold">{{ __('lending.takenBack') }}</span>
                            @if($lending->returned_date)
                                <span>{{ $lending->returned_name }} ({{ \Carbon\Carbon::parse($lending->returned_date)->format('Y-m-d H:i') }})</span>
                            @else
                                @if($isLendingOfficer)
                                    <flux:button variant="primary" wire:click="setStatusReturned" class="mt-2">{{ __('lending.takenBack') }}</flux:button>
                                @else
                                    <span>{{ __('lending.pending') }}</span>
                                @endif
                            @endif
                        </div>
                    @endif
                </div>
            </div>
        </fieldset>
        @endif

        <fieldset>
            <legend class="flex">
                <div class="font-bold">{{ __('lending.details') }}</div>
                <div class="ml-auto">
                    @canany(['admin', 'hv'], Auth::user())
                        <flux:button
                            size="sm"
                            variant="ghost"
                            icon="pencil"
                            wire:navigate
                            href="{{ route('lending-edit', ['id' => $lending->id]) }}"
                            title="{{ __('common.edit') }}"
                            class="absolute -my-2 top-1"
                        />
                    @else
                        @if($isLendingOfficer)
                            <flux:button
                                size="sm"
                                variant="ghost"
                                icon="pencil"
                                wire:navigate
                                href="{{ route('lending-edit', ['id' => $lending->id]) }}"
                                title="{{ __('common.edit') }}"
                                class="absolute -my-2 top-1"
                            />
                        @endif
                    @endcanany
                </div>
            </legend>
            <div class="p-4 grid gap-3 divide-y divide-zinc-200 dark:divide-zinc-700 -mb-3">
                <div class="grid sm:grid-cols-[12rem_1fr] gap-1 sm:gap-4 pb-3">
                    <span class="font-semibold">{{ __('lending.project') }}</span>
                    <span>{{ $lending->project_name }}</span>
                </div>
                <div class="grid sm:grid-cols-[12rem_1fr] gap-1 sm:gap-4 pb-3">
                    <span class="font-semibold">{{ __('lending.projectPeriod') }}</span>
                    <span>{{ $lending->project_begin }} &ndash; {{ $lending->project_end }}</span>
                </div>
                <div class="grid sm:grid-cols-[12rem_1fr] gap-1 sm:gap-4 pb-3">
                    <span class="font-semibold">{{ __('lending.projectDescription') }}</span>
                    <span class="space-y-2">{!! $lending->project_description !!}</span>
                </div>
                @if ($lending->organization)
                <div class="grid sm:grid-cols-[12rem_1fr] gap-1 sm:gap-4 pb-3">
                    <span class="font-semibold">{{ __('lending.organization') }}</span>
                    <span>{{ $lending->organization }}</span>
                </div>
                @endif
                <div class="grid sm:grid-cols-[12rem_1fr] gap-1 sm:gap-4 pb-3">
                    <span class="font-semibold">{{ __('lending.name') }}</span>
                    <span>{{ $lending->name }}</span>
                </div>
                <div class="grid sm:grid-cols-[12rem_1fr] gap-1 sm:gap-4 pb-3">
                    <span class="font-semibold">{{ __('lending.address') }}</span>
                    <span>{{ $lending->address }}</span>
                </div>
                <div class="grid sm:grid-cols-[12rem_1fr] gap-1 sm:gap-4 pb-3">
                    <span class="font-semibold">{{ __('lending.emailAddress') }}</span>
                    <span><flux:link href="mailto:{{ $lending->email }}">{{ $lending->email }}</flux:link></span>
                </div>
                @if ($lending->phone)
                <div class="grid sm:grid-cols-[12rem_1fr] gap-1 sm:gap-4 pb-3">
                    <span class="font-semibold">{{ __('lending.phoneNumber') }}</span>
                    <span><flux:link href="tel:{{ $lending->phone }}">{{ $lending->phone }}</flux:link></span>
                </div>
                @endif
                <div class="grid sm:grid-cols-[12rem_1fr] gap-x-4 pb-3">
                    <span class="font-semibold">{{ __('lending.pickup') }}</span>
                    <span>{{ \Carbon\Carbon::parse($lending->pickup)->format('Y-m-d H:i') }}</span>
                </div>
                <div class="grid sm:grid-cols-[12rem_1fr] gap-x-4 pb-3">
                    <span class="font-semibold">{{ __('lending.return') }}</span>
                    <span>{{ \Carbon\Carbon::parse($lending->return)->format('Y-m-d H:i') }}</span>
                </div>
                @if ($lending->notes)
                <div class="grid sm:grid-cols-[12rem_1fr] gap-1 sm:gap-4 pb-3">
                    <span class="font-semibold">{{ __('lending.notes') }}</span>
                    <span>{!! $lending->notes !!}</span>
                </div>
                @endif
            </div>
        </fieldset>

        <fieldset>
            <legend class="flex">
                <div class="font-bold">{{ __('lending.items') }}</div>

                @if($lending->status < 4)
                    <div class="ml-auto">
                        @canany(['admin', 'hv'], Auth::user())
                            <flux:button
                                size="sm"
                                variant="ghost"
                                icon="pencil"
                                wire:navigate
                                href="{{ route('lending-edit-items', ['id' => $lending->id]) }}"
                                title="{{ __('common.edit') }}"
                                class="absolute -my-2 top-1"
                            />
                        @else
                            @if($isLendingOfficer)
                                <flux:button
                                    size="sm"
                                    variant="ghost"
                                    icon="pencil"
                                    wire:navigate
                                    href="{{ route('lending-edit-items', ['id' => $lending->id]) }}"
                                    title="{{ __('common.edit') }}"
                                    class="absolute -my-2 top-1"
                                />
                            @endif
                        @endcanany
                    </div>
                @endif
            </legend>
            <div class="overflow-x-auto">
                <flux:table>
                    <flux:table.columns>
                        <flux:table.column aria-hidden="true"></flux:table.column>
                        <flux:table.column>{{ __('inventory.inventoryNumberShort')}}</flux:table.column>
                        <flux:table.column>{{ __('inventory.title') }}</flux:table.column>
                        <flux:table.column>{{ __('inventory.place') }}</flux:table.column>
                        <flux:table.column>{{ __('inventory.number') }}</flux:table.column>
                    </flux:table.columns>
                    <flux:table.rows>
                        @foreach($items as $index => $item)
                        <flux:table.row>
                            <flux:table.cell class="w-[4.75rem] !pl-3 !pr-0" aria-hidden="true">
                                @if($pictures[$index])
                                    <img src="{{ $pictures[$index] }}" class="size-[3.5rem] border border-zinc-300 dark:border-zinc-700 rounded-md">
                                @else
                                    <div class="size-[3.5rem] bg-zinc-200 dark:bg-zinc-800 border border-zinc-300 dark:border-zinc-700 rounded-md flex">
                                        <flux:icon.image class="text-zinc-400 dark:text-zinc-500 size-8 m-auto" />
                                    </div>
                                @endif
                            </flux:table.cell>
                            <flux:table.cell class="w-[9rem] min-w-[9rem]">{{ $item->id }}</flux:table.cell>
                            <flux:table.cell class="min-w-[10rem]">
                                <flux:link wire:navigate href="{{ route('items-view', ['id' => $item->id]) }}">{{ $item->title }}</flux:link>
                            </flux:table.cell>
                            <flux:table.cell class="min-w-[10rem]">
                                <flux:link wire:navigate href="{{ route('places-view', ['id' => $item->place_id]) }}">{{ $item->place_title }}</flux:link>
                            </flux:table.cell>
                            <flux:table.cell>{{ $item->number }}</flux:table.cell>
                        </flux:table.row>
                        @endforeach
                    </flux:table.rows>
                </flux:table>
            </div>
        </fieldset>

        <fieldset>
            <legend class="flex">
                <div class="font-bold">{{ __('lending.messages') }}</div>
                <div class="ml-auto">
                    <flux:button
                        size="sm"
                        variant="ghost"
                        icon="refresh-cw"
                        wire:click="getMessages"
                        title="{{ __('lending.refreshMessages') }}"
                        class="absolute -my-2 top-1"
                    />
                </div>
            </legend>
            <div class="p-4 overflow-x-auto ">
                <flux:timeline>
                    @if(count($messages) > 0)
                        @foreach($messages as $message)
                            @if($message['action'])
                                <flux:timeline.item>
                                    <flux:timeline.indicator>
                                        @if($message['action'] === 'create')
                                            <flux:icon name="plus" variant="micro" />
                                        @elseif($message['action'] === 'change_status')
                                            <flux:icon name="chevrons-right" variant="micro" />
                                        @elseif($message['action'] === 'set_deposit')
                                            <flux:icon name="coins" variant="micro" />
                                        @endif
                                    </flux:timeline.indicator>
                                    <flux:timeline.content>
                                        <flux:heading>
                                            {{ $message['name'] }}
                                            <flux:text inline>
                                                ·
                                                @if($message['action'] === 'create')
                                                    {{ __('common.created') }}
                                                @elseif($message['action'] === 'change_status')
                                                    {{ __('lending.statusChanged') }}
                                                @elseif($message['action'] === 'set_deposit')
                                                    {{ __('lending.depositSet') }}
                                                @endif
                                                · {{ \Carbon\Carbon::parse($message['date'])->format('Y-m-d H:i') }}
                                            </flux:text>
                                        </flux:heading>
                                    </flux:timeline.content>
                                </flux:timeline.item>
                            @else
                                <flux:timeline.item>
                                    <flux:timeline.indicator>
                                        @if($message['username'] === auth()->user()->username)
                                            <flux:avatar size="sm" color="sky" circle name="{{ $message['name'] }}" />
                                        @else
                                            <flux:avatar size="sm" circle name="{{ $message['name'] }}" />
                                        @endif
                                    </flux:timeline.indicator>
                                    <flux:timeline.content>
                                        <flux:callout>
                                            <flux:callout.heading class="flex">
                                                <span class="text-base">{{ $message['name'] }}</span>
                                                <span class="text-base ml-auto text-(--callout-text)">{{ \Carbon\Carbon::parse($message['date'])->format('Y-m-d H:i') }}</span>
                                            </flux:callout.heading>
                                            <flux:callout.text class="text-base!">{!! $message['text'] !!}</flux:callout.text>
                                        </flux:callout>
                                    </flux:timeline.content>
                                </flux:timeline.item>
                            @endif
                        @endforeach
                    @endif

                    <flux:timeline.item>
                        <flux:timeline.indicator>
                            <flux:avatar size="sm" color="sky" circle name="{{ auth()->user()->name }}" />
                        </flux:timeline.indicator>
                        <flux:timeline.content>
                            <flux:composer wire:model="newMessageText" rows="3" label="{{ __('lending.sendMessage') }}" label:sr-only>
                                <x-slot name="input">
                                    <flux:editor variant="borderless" toolbar="bold italic underline | bullet ordered | subscript superscript | link" />
                                </x-slot>
                                <x-slot name="actionsTrailing">
                                    <flux:button
                                        size="sm"
                                        variant="primary"
                                        icon="send-horizontal"
                                        wire:click="sendMessage"
                                    >
                                        {{ __('lending.sendMessage') }}
                                    </flux:button>
                                </x-slot>
                            </flux:composer>
                        </flux:timeline.content>
                    </flux:timeline.item>
                </flux:timeline>
            </div>
        </fieldset>
        <div class="block h-[.1rem]"></div>
    </div>

    @can('admin', Auth::user())
        <flux:modal name="history" class="md:w-96">
            <div class="space-y-8">
                <flux:heading size="lg" class="modal-header">{{ __('common.history') }}</flux:heading>

                <div class="flex flex-col -mt-5 -mb-4 -mx-2 divide-y divide-zinc-200 dark:divide-zinc-700">
                    @foreach($history as $hitem)
                        <div class="flex gap-4 py-2">
                            <div class="flex items-center">
                                @if($hitem->action === 'create')
                                    <flux:icon name="plus" variant="mini" />
                                @elseif($hitem->action === 'change_status')
                                    <flux:icon name="chevrons-right" variant="mini" />
                                @elseif($hitem->action === 'set_deposit')
                                    <flux:icon name="coins" variant="mini" />
                                @else
                                    <flux:icon name="pencil" variant="mini" />
                                @endif
                            </div>
                            <div class="flex-1">
                                <div>
                                    @if($hitem->action === 'create')
                                        <strong>{{ __('common.created') }}</strong>
                                    @elseif($hitem->action === 'change_status')
                                        <strong>{{ __('lending.statusChanged') }}</strong>
                                    @elseif($hitem->action === 'set_deposit')
                                        <strong>{{ __('lending.depositSet') }}</strong>
                                    @else
                                        <strong>{{ __('common.updated') }}</strong>
                                    @endif
                                </div>
                                <div class="text-sm">{{ $hitem->name }} &middot;  {{ \Carbon\Carbon::parse($hitem->date)->format('Y-m-d H:i') }}</div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </flux:modal>
    @endcan

    <flux:modal name="delete" class="md:w-96">
        <div class="space-y-8">
            <div>
                <flux:heading size="lg" class="modal-header">{{ __('common.delete') }}</flux:heading>
                <flux:text class="mt-2">{{ __('lending.deleteLendingDialogQuestion') }}</flux:text>
            </div>

            <div class="flex">
                <flux:spacer />
                <flux:button variant="primary" icon="trash-2" wire:click="delete">{{ __('common.delete') }}</flux:button>
            </div>
        </div>
    </flux:modal>
</div>
