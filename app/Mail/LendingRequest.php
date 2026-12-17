<?php

namespace App\Mail;

class LendingRequest extends LocalizedMailable
{
    /**
     * Create a new message instance.
     */
    public function __construct()
    {
        $this->link = config('app.url').'/lending/current';
    }

    protected function textKey(): string
    {
        return 'lendingRequest';
    }
}
