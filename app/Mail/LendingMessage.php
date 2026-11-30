<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class LendingMessage extends Mailable
{
    use Queueable, SerializesModels;

    public string $projectName;

    /**
     * @var array<mixed>
     */
    public array $message;

    public string $link;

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
     * @return array<int, Attachment>
     */
    public function attachments(): array
    {
        return [];
    }
}
