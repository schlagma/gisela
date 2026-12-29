import { joinClassNames } from 'fullcalendar';

const line = 'border-zinc-200 dark:border-zinc-700';
const focus = 'focus-visible:outline-2 outline-accent';
const muted = 'text-zinc-500 dark:text-zinc-400';

// Paths from Lucide
const chevron = (path) => () => {
    const icon = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
    for (const [key, value] of Object.entries({
        viewBox: '0 0 24 24', fill: 'none', stroke: 'currentColor', 'stroke-width': '2',
        'stroke-linecap': 'round', 'stroke-linejoin': 'round', 'aria-hidden': 'true', class: 'size-5',
    })) {
        icon.setAttribute(key, value);
    }
    icon.innerHTML = `<path d="${path}"/>`;

    return { domNodes: [icon] };
};

export default {
    name: 'calendar-theme',
    optionDefaults: {
        className: 'gap-4 text-sm',
        viewClass: joinClassNames('overflow-clip rounded-lg border bg-(--calendar-bg) shadow-xs', line),

        toolbarClass: 'flex flex-wrap items-center justify-between gap-3',
        toolbarSectionClass: 'flex items-center gap-3',
        toolbarTitleClass: 'text-lg font-semibold',
        buttonGroupClass: 'flex rounded-lg shadow-xs',
        // Like the buttons of Flux
        buttonClass: ({ buttonGroup, isIconOnly, isDisabled }) => joinClassNames(
            'flex h-10 items-center justify-center border border-zinc-200 border-b-zinc-300/80 bg-white text-sm font-medium whitespace-nowrap text-zinc-800 transition-colors hover:bg-zinc-50 focus-visible:z-10 dark:border-zinc-600 dark:bg-zinc-700 dark:text-white dark:hover:bg-zinc-600/75',
            focus,
            isDisabled && 'pointer-events-none opacity-75',
            isIconOnly ? 'w-10' : 'px-4',
            buttonGroup ? 'relative not-first:border-s-0 first:rounded-s-lg last:rounded-e-lg' : 'rounded-lg shadow-xs',
        ),
        buttons: {
            prev: { iconContent: chevron('m15 18-6-6 6-6') },
            next: { iconContent: chevron('m9 18 6-6-6-6') },
        },

        eventColor: 'var(--color-accent)',
        eventClass: focus,
        blockEventClass: 'bg-[color-mix(in_oklab,var(--fc-event-color)_18%,var(--calendar-bg))] transition-colors [a&]:hover:bg-[color-mix(in_oklab,var(--fc-event-color)_28%,var(--calendar-bg))]',
        blockEventInnerClass: 'text-[color-mix(in_oklab,var(--fc-event-color)_60%,black)] dark:text-[color-mix(in_oklab,var(--fc-event-color)_35%,white)]',
        rowEventClass: ({ isStart, isEnd }) => joinClassNames(
            'mb-px',
            isStart && 'ms-0.5 rounded-s-md',
            isEnd && 'me-0.5 rounded-e-md',
        ),
        rowEventInnerClass: 'flex px-1.5 py-0.5 text-xs font-medium',
        rowEventTitleClass: 'min-w-0 overflow-hidden whitespace-nowrap',

        dayHeaderRowClass: joinClassNames('border', line),
        dayHeaderAlign: 'center',
        dayHeaderClass: joinClassNames('border', line),
        dayHeaderInnerClass: joinClassNames('px-1 py-2 font-medium', muted),
        dayHeaderDividerClass: joinClassNames('border-b', line),
        dayRowClass: joinClassNames('border', line),
        dayCellClass: ({ isOther, isToday }) => joinClassNames(
            'border', line,
            isOther && 'bg-zinc-800/2 dark:bg-black/10',
            isToday && 'bg-accent/4',
        ),
        dayCellTopClass: 'flex justify-end',
        dayCellTopInnerClass: ({ isOther, isToday }) => joinClassNames(
            'm-1 flex h-6 min-w-6 items-center justify-center rounded-md px-1 tabular-nums',
            isToday && 'bg-accent font-medium text-accent-foreground',
            !isToday && (isOther ? 'text-zinc-400 dark:text-zinc-500' : 'text-zinc-800 dark:text-white'),
        ),
        fillerClass: joinClassNames('border opacity-50', line),

        listDayClass: ({ isLast }) => !isLast && joinClassNames('border-b', line),
        listDayHeaderClass: joinClassNames(
            'flex flex-wrap justify-between gap-x-3 border-b bg-[color-mix(in_oklab,var(--color-zinc-800)_3%,var(--calendar-bg))] px-3.5 py-2 dark:bg-[color-mix(in_oklab,white_5%,var(--calendar-bg))]',
            line,
        ),
        listDayHeaderInnerClass: ({ level }) => (level ? muted : 'font-medium text-zinc-800 dark:text-white'),
        noEventsClass: 'flex items-center justify-center',
        noEventsInnerClass: joinClassNames('px-3 py-16 text-center', muted),
    },
    views: {
        dayGrid: { dayCellBottomClass: 'min-h-px' },
        list: {
            listItemEventClass: ({ isFirst }) => joinClassNames(
                'gap-3 px-3.5 py-2 transition-colors [a&]:hover:bg-zinc-800/5 dark:[a&]:hover:bg-white/10',
                !isFirst && 'border-t',
                line,
            ),
            listItemEventBeforeClass: 'mt-1.25 size-2.5 shrink-0 rounded-full bg-(--fc-event-color)',
            listItemEventInnerClass: 'min-w-0',
        },
    },
};
