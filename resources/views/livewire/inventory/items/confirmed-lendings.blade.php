<div class="p-6 sm:px-8 overflow-y-auto dark:text-white h-full">
    <div class="space-y-8">
        <flux:heading size="xl">{{ __('inventory.confirmedLendings') }}</flux:heading>
        <div id="calendar"></div>
    </div>
</div>

@script
<script>
    const calendarEl = document.getElementById('calendar');
    const calendar = new Calendar(calendarEl, {
        initialView: 'dayGridMonth',
        locales: calendarLocales,
        locale: '{{ app()->getLocale() }}',
        firstDay: 1,
        events: @json($lendings),
    });
    calendar.render();
</script>
@endscript