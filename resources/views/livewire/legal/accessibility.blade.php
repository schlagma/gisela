<div class="legal mx-auto max-w-4xl dark:text-white">
    <div class="p-6 lg:px-8">
        @if(app()->getLocale() === "en" && $accessibility)
            {!! $accessibility->text_en !!}
        @elseif($accessibility)
            {!! $accessibility->text_de !!}
        @endif
    </div>
</div>