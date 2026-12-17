{{-- Tables and inline styles, as many mail clients ignore flexbox and style elements --}}
@php($font = "font-family: 'Adwaita Sans', system-ui, -apple-system, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif;")
<!DOCTYPE html>
<html lang="{{ $locale }}">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="color-scheme" content="light dark">
        <meta name="supported-color-schemes" content="light dark">
        <title>{{ trans($textKey.'.title', [], $locale) }}</title>
        <style>
            :root {
                color-scheme: light dark;
            }

            .button-link:hover {
                text-decoration: underline !important;
            }

            @media (prefers-color-scheme: dark) {
                .page { background-color: #18181b !important; }
                .card { background-color: #27272a !important; border-color: #3f3f46 !important; }
                .heading { color: #ffffff !important; }
                .text { color: #d4d4d8 !important; }
                .muted { color: #a1a1aa !important; }
                .accent { color: #ffdf20 !important; }
                .button { background-color: #fcc800 !important; }
                .button-link { color: #432004 !important; }
            }
        </style>
    </head>

    <body class="page" style="margin: 0; padding: 0; background-color: #f4f4f5;">
        <table role="presentation" class="page" width="100%" cellpadding="0" cellspacing="0" border="0" style="background-color: #f4f4f5;">
            <tr>
                <td align="center" style="padding: 32px 16px;">
                    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="max-width: 560px;">
                        <tr>
                            <td class="accent" style="{{ $font }} padding: 0 4px 16px; font-size: 22px; font-weight: 700; letter-spacing: 1px; color: #0069a8;">
                                {{ config('app.name') }}
                            </td>
                        </tr>
                        <tr>
                            <td class="card" style="padding: 32px 28px; background-color: #ffffff; border: 1px solid #e4e4e7; border-radius: 12px;">
                                <h1 class="heading" style="{{ $font }} margin: 0 0 12px; font-size: 22px; line-height: 1.3; font-weight: 600; color: #27272a;">{{ trans($textKey.'.title', [], $locale) }}</h1>
                                <p class="text" style="{{ $font }} margin: 0; font-size: 16px; line-height: 1.6; color: #3f3f46; word-break: break-word;">{!! trans($textKey.'.text', ['project' => '<strong>'.e($projectName).'</strong>'], $locale) !!}</p>

                                <table role="presentation" cellpadding="0" cellspacing="0" border="0" style="margin-top: 28px;">
                                    <tr>
                                        <td class="button" bgcolor="#0069a8" style="background-color: #0069a8; border-radius: 8px; mso-padding-alt: 12px 24px;">
                                            <a class="button-link" href="{{ $link }}" style="{{ $font }} display: inline-block; padding: 12px 24px; font-size: 16px; font-weight: 600; color: #ffffff; text-decoration: none;">{{ trans('mail.view', [], $locale) }}</a>
                                        </td>
                                    </tr>
                                </table>
                            </td>
                        </tr>
                        <tr>
                            <td class="muted" style="{{ $font }} padding: 20px 4px 0; font-size: 13px; line-height: 1.6; color: #62626b;">
                                {{ trans('mail.automaticallySent', [], $locale) }}
                            </td>
                        </tr>
                    </table>
                </td>
            </tr>
        </table>
    </body>
</html>
