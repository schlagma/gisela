<div class="legal mx-auto max-w-4xl dark:text-white">
    <div class="p-6 lg:px-8">
        @if(app()->getLocale() === "de" && $accessibility)
            {!! $accessibility->text_de !!}
        @elseif(app()->getLocale() === "en" && $accessibility)
            {!! $accessibility->text_en !!}
        @elseif(app()->getLocale() === "nl" && $accessibility)
            {!! $accessibility->text_nl !!}
        @endif
    </div>
</div>