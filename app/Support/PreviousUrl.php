<?php

namespace App\Support;

use Illuminate\Support\Str;

class PreviousUrl
{
    /**
     * The page the user came from if it belongs to this application, otherwise the home page.
     *
     * url()->previous() returns the Referer header as it is, so a link on
     * another website could send users back there after they logged in.
     */
    public static function withinApp(): string
    {
        $previous = url()->previous();

        // With the trailing slash, https://app.example.org.evil.example does not match
        $isWithinApp = Str::startsWith($previous.'/', [
            Str::finish(url('/'), '/'),
            Str::finish((string) config('app.url'), '/'),
        ]);

        return $isWithinApp ? $previous : route('home');
    }
}
