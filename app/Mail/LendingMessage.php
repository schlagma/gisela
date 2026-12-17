<?php

namespace App\Mail;

class LendingMessage extends LocalizedMailable
{
    /**
     * @var array<mixed>
     */
    public array $message;

    /**
     * Create a new message instance.
     *
     * @param  array<mixed>  $newMessage
     */
    public function __construct(public int|string $id, public string $projectTitle, public array $newMessage)
    {
        $this->projectName = $projectTitle;
        $this->message = $newMessage;
        $this->link = config('app.url').'/lending/'.$id;
    }

    protected function textKey(): string
    {
        return 'lendingMessage';
    }
}
