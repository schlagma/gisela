<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class LendingMessage extends Mailable
{
    use Queueable, SerializesModels;

    public $projectName;
    public $message;
    public $link;

    /**
     * Create a new message instance.
     */
    public function __construct(public $id, public $projectTitle, public $newMessage)
    {
        $this->projectName = $projectTitle;
        $this->message = $newMessage;
        $this->link = config('app.url') . '/lending/' . $id;
    }

    /**
     * Get the message envelope.
     */
    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Lending Message',
        );
    }

    /**
     * Get the message content definition.
     */
    public function content(): Content
    {
        return new Content(
            view: 'emails.lending-message-html',
            text: 'emails.lending-message-text',
        );
    }

    /**
     * Get the attachments for the message.
     *
     * @return array<int, \Illuminate\Mail\Mailables\Attachment>
     */
    public function attachments(): array
    {
        return [];
    }
}
