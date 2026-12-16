{{-- Bar with the actions of a page. It spans the whole page, its content is as wide as the content above. --}}
<div class="page-footer mt-auto -mx-6 sm:-mx-8 px-6 sm:px-8 py-6 border-t border-zinc-200 dark:border-zinc-700 bg-zinc-100 dark:bg-zinc-800">
    <div {{ $attributes->class('flex flex-wrap items-center justify-end gap-4') }}>
        {{ $slot }}
    </div>
</div>
