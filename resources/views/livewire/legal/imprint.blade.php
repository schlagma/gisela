<div class="legal mx-auto max-w-4xl dark:text-white">
    <div class="p-6 lg:px-8">
        @if(app()->getLocale() === "de" && $imprint)
            {!! $imprint->text_de !!}
        @elseif(app()->getLocale() === "en" && $imprint)
            {!! $imprint->text_en !!}
        @elseif(app()->getLocale() === "nl" && $imprint)
            {!! $imprint->text_nl !!}
        @endif
    </div>
</div>
