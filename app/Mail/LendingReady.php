<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class LendingReady extends Mailable
{
    use Queueable, SerializesModels;

    public string $projectName;

    public string $link;

    /**
     * Create a new message instance.
     */
    public function __construct(public int|string $id, public string $projectTitle)
    {
        $this->projectName = $projectTitle;
        $this->link = config('app.url').'/lending/'.$id;
    }

    /**
     * Get the message envelope.
     */
    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Ausleihe bereit | Lending ready',
        );
    }

    /**
     * Get the message content definition.
     */
    public function content(): Content
    {
        return new Content(
            view: 'emails.lending-ready-html',
            text: 'emails.lending-ready-text',
        );
    }

    /**
     * Get the attachments for the message.
     *
     * @return array<int, Attachment>
     */
    public function attachments(): array
    {
        return [];
    }
}
