<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * A mail in the language of the recipient, or in the default one if it is unknown.
 */
abstract class LocalizedMailable extends Mailable
{
    use Queueable, SerializesModels;

    public string $link;

    public string $projectName = '';

    /**
     * Key of the texts in lang/{locale}/mail.php.
     */
    abstract protected function textKey(): string;

    public function envelope(): Envelope
    {
        return new Envelope(subject: trans('mail.'.$this->textKey().'.title', [], $this->textLocale()));
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.localized-html',
            text: 'emails.localized-text',
            with: [
                'locale' => $this->textLocale(),
                'textKey' => 'mail.'.$this->textKey(),
            ],
        );
    }

    private function textLocale(): string
    {
        return in_array($this->locale, config('app.available_locales'), true)
            ? $this->locale
            : config('app.email_locales.default');
    }
}
