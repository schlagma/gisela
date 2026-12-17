{{-- Plain text: escaping would show up as &amp; --}}
{!! trans($textKey.'.text', ['project' => $projectName], $locale) !!}
{!! trans('mail.view', [], $locale) !!}: {!! $link !!}
