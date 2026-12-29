@props(['details'])

@use(App\Support\ActivityLogFormatter)

@if($details)
    <dl {{ $attributes->class('text-xs space-y-1 whitespace-normal wrap-anywhere') }}>
        @foreach($details as $field => $value)
            <div>
                <dt class="inline font-medium">{{ ActivityLogFormatter::field($field) }}:</dt>
                <dd class="inline">
                    @if(ActivityLogFormatter::isChange($value))
                        {{ ActivityLogFormatter::value($field, $value['old']) }} → {{ ActivityLogFormatter::value($field, $value['new']) }}
                    @elseif(is_array($value) && $value !== [] && ! array_is_list($value) && array_all($value, ActivityLogFormatter::isChange(...)))
                        {{-- changes of several named things, e.g. the numbers of the items of a lending --}}
                        @foreach($value as $name => $change)
                            {{ $name }}: {{ ActivityLogFormatter::value($field, $change['old']) }} → {{ ActivityLogFormatter::value($field, $change['new']) }}@if(! $loop->last); @endif
                        @endforeach
                    @else
                        {{ ActivityLogFormatter::value($field, $value) }}
                    @endif
                </dd>
            </div>
        @endforeach
    </dl>
@endif
