@props(['lending'])

@php
    $status = (int) $lending->status;
    $ended = in_array($status, [6, 7], true);
    // The status before the end is not stored, the approvals show how far it got
    $endedAt = match (true) {
        ! $ended => null,
        $lending->ab_ok_date && $lending->hv_ok_date => 3,
        $lending->ab_ok_date || $lending->hv_ok_date => 2,
        default => 1,
    };
    $reached = $endedAt ?? $status;

    $labels = [
        1 => __('lending.submitted'),
        2 => __('lending.inProcess'),
        3 => __('lending.ready'),
        4 => __('lending.borrowed'),
        5 => __('lending.returned'),
        6 => __('lending.withdrawn'),
        7 => __('lending.rejected'),
    ];
    // The colours of the lending legend
    $dots = [
        1 => 'bg-zinc-700 border-zinc-700 dark:bg-zinc-400 dark:border-zinc-400',
        2 => 'bg-amber-600 border-amber-600',
        3 => 'bg-green-600 border-green-600',
        4 => 'bg-sky-600 border-sky-600',
        5 => 'bg-purple-700 border-purple-700',
    ];
    $badges = [1 => 'zinc', 2 => 'amber', 3 => 'green', 4 => 'sky', 5 => 'purple', 6 => 'red', 7 => 'pink'];

    $approvals = [
        ['label' => __('lending.lendingOfficerOk'), 'date' => $lending->ab_ok_date, 'ability' => 'approveAsLendingOfficer', 'action' => 'setAbOk'],
        ['label' => __('lending.budgetOfficerOk'), 'date' => $lending->hv_ok_date, 'ability' => 'approveAsBudgetOfficer', 'action' => 'setHvOk'],
    ];
    $actions = [
        4 => ['ability' => 'issue', 'action' => 'setStatusBorrowed', 'label' => __('lending.confirmIssue')],
        5 => ['ability' => 'takeBack', 'action' => 'setStatusReturned', 'label' => __('lending.confirmReturn')],
    ];
    $depositMissing = $status === 3 && $lending->deposit > 0 && ! $lending->deposit_paid_date;

    $canWithdraw = auth()->user()?->can('withdraw', $lending) ?? false;
    $canReject = auth()->user()?->can('reject', $lending) ?? false;
@endphp

<fieldset>
    <legend class="flex items-center gap-4">
        <span>{{ __('lending.status') }}</span>
        <flux:badge size="sm" :color="$badges[$status] ?? 'zinc'" class="ml-auto">{{ $labels[$status] ?? '' }}</flux:badge>
    </legend>

    <div class="p-4 sm:p-6 space-y-6">
        <ol class="grid lg:grid-cols-5">
            @foreach ([1, 2, 3, 4, 5] as $step)
                @php
                    $skipped = $ended && $step > $endedAt;
                    $done = ! $skipped && ($step < $reached || $step === $endedAt);
                    $current = ! $ended && $step === $status;
                    $action = $actions[$step] ?? null;
                @endphp
                <li @class(['flex gap-3.5 lg:flex-col lg:gap-3', 'opacity-50' => $skipped]) @if ($current) aria-current="step" @endif>
                    <div class="flex flex-col items-center lg:flex-row lg:gap-2" aria-hidden="true">
                        <span @class([
                            'size-7 shrink-0 rounded-full border-2 flex items-center justify-center',
                            'bg-zinc-800 border-zinc-800 dark:bg-white dark:border-white' => $done,
                            $dots[$step] => $current,
                            'bg-white border-zinc-300 dark:bg-zinc-900 dark:border-zinc-600' => ! $done && ! $current,
                        ])>
                            @if ($done)
                                <flux:icon.check variant="micro" class="text-white dark:text-zinc-800" />
                            @elseif ($current)
                                <span class="size-2 rounded-full bg-white"></span>
                            @endif
                        </span>
                        @if ($step < 5)
                            <span @class([
                                'flex-1 w-0.5 min-h-4 my-1 rounded-full lg:w-auto lg:h-0.5 lg:min-h-0 lg:my-0 lg:me-2',
                                'bg-zinc-800 dark:bg-white' => $step < $reached,
                                'bg-zinc-200 dark:bg-zinc-700' => $step >= $reached,
                            ])></span>
                        @endif
                    </div>

                    <div @class(['flex-1 min-w-0 pt-1 lg:p-0 lg:pe-3 flex flex-col items-start gap-2', 'pb-6' => $step < 5])>
                        <div class="w-full flex items-baseline justify-between gap-2 lg:flex-col lg:justify-start">
                            <span @class([
                                'text-sm',
                                'font-semibold text-zinc-800 dark:text-white' => $current,
                                'font-medium text-zinc-700 dark:text-zinc-300' => $done,
                                'font-medium text-zinc-500 dark:text-zinc-400' => ! $done && ! $current,
                            ])>{{ $labels[$step] }}</span>
                            @unless ($current)
                                <span class="text-sm text-zinc-500 dark:text-zinc-400">
                                    {{ $skipped ? __('lending.stepSkipped') : ($done ? __('lending.stepDone') : __('lending.pending')) }}
                                </span>
                            @endunless
                        </div>

                        @if ($step === 2)
                            <div class="w-full flex flex-col gap-2">
                                @foreach ($approvals as $approval)
                                    @if ($approval['date'])
                                        <span class="inline-flex items-center gap-1.5 text-sm text-zinc-700 dark:text-zinc-300">
                                            <flux:icon.check variant="micro" class="text-green-600 dark:text-green-400" />
                                            {{ __('lending.approvalGiven', ['approval' => $approval['label']]) }}
                                        </span>
                                    @elseif (auth()->user()?->can($approval['ability'], $lending))
                                        <flux:button variant="primary" class="w-full lg:w-auto" wire:click="{{ $approval['action'] }}">
                                            {{ __('lending.giveApproval', ['approval' => $approval['label']]) }}
                                        </flux:button>
                                    @else
                                        <span class="inline-flex items-center gap-1.5 text-sm text-zinc-500 dark:text-zinc-400">
                                            <span class="size-3 rounded-full border-[1.5px] border-dashed border-zinc-400" aria-hidden="true"></span>
                                            {{ __($ended || $status > 2 ? 'lending.approvalSkipped' : 'lending.approvalPending', ['approval' => $approval['label']]) }}
                                        </span>
                                    @endif
                                @endforeach
                            </div>
                        @endif

                        @if ($step === 4 && $depositMissing)
                            <span class="text-sm text-amber-700 dark:text-amber-400">{{ __('lending.depositNotPaid') }}</span>
                        @endif

                        @if ($action && auth()->user()?->can($action['ability'], $lending))
                            <flux:button variant="primary" icon:trailing="arrow-right" class="w-full lg:w-auto" wire:click="{{ $action['action'] }}">
                                {{ $action['label'] }}
                            </flux:button>
                        @endif
                    </div>
                </li>
            @endforeach
        </ol>

        @if ($ended || $canWithdraw || $canReject)
            <div class="pt-5 border-t border-zinc-200 dark:border-zinc-700 flex flex-col gap-3 sm:flex-row sm:items-center">
                @if ($ended)
                    <flux:text>{{ __('lending.endedAs', ['status' => $labels[$status]]) }}</flux:text>
                @else
                    <flux:text class="sm:me-auto">{{ __('lending.endEarly') }}</flux:text>
                    <div class="flex gap-2">
                        @if ($canWithdraw)
                            <flux:button class="flex-1 sm:flex-none" wire:click="setStatusWithdrawn">{{ __('lending.withdraw') }}</flux:button>
                        @endif
                        @if ($canReject)
                            <flux:button class="flex-1 sm:flex-none text-red-700! dark:text-red-400!" wire:click="setStatusRejected">{{ __('lending.reject') }}</flux:button>
                        @endif
                    </div>
                @endif
            </div>
        @endif
    </div>
</fieldset>
