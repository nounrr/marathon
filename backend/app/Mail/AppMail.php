<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Attachment;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Email générique traduit dans les 5 langues.
 *
 * Les textes viennent des clés `mail.{type}.subject`, `mail.{type}.line`
 * et, si elle existe, `mail.{type}.footer`.
 */
class AppMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    /**
     * @param  array<string, string|int>  $params
     * @param  array{disk: string, path: string, name: string}|null  $file
     */
    public function __construct(
        public string $type,
        public array $params = [],
        public ?array $file = null,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: __("mail.{$this->type}.subject", $this->params));
    }

    public function content(): Content
    {
        $footerKey = "mail.{$this->type}.footer";

        return new Content(markdown: 'mail.generic', with: [
            'heading' => __("mail.{$this->type}.subject", $this->params),
            'line' => __("mail.{$this->type}.line", $this->params),
            'footer' => __($footerKey) === $footerKey ? null : __($footerKey, $this->params),
            'rtl' => in_array(app()->getLocale(), config('deuxmers.rtl_locales'), true),
        ]);
    }

    /**
     * @return list<Attachment>
     */
    public function attachments(): array
    {
        if ($this->file === null) {
            return [];
        }

        return [Attachment::fromStorageDisk($this->file['disk'], $this->file['path'])->as($this->file['name'])];
    }
}
