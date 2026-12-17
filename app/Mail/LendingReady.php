<?php

namespace App\Mail;

class LendingReady extends LocalizedMailable
{
    /**
     * Create a new message instance.
     */
    public function __construct(public int|string $id, public string $projectTitle)
    {
        $this->projectName = $projectTitle;
        $this->link = config('app.url').'/lending/'.$id;
    }

    protected function textKey(): string
    {
        return 'lendingReady';
    }
}
