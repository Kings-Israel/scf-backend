<?php

namespace App\Mail;

use App\Models\Document;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class DocumentUpdated extends Mailable
{
    use Queueable, SerializesModels;

    /**
     * Create a new message instance.
     */
    public function __construct(
        public string $user_name,
        public $document,
        public string $status,
        public string $url
    )
    {
        //
    }

    /**
     * Get the message envelope.
     */
    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'YoFinvoice Document Updated',
        );
    }

    /**
     * Get the message content definition.
     */
    public function content(): Content
    {
        $document = null;

        $document = Document::find($this->document->id);

        return new Content(
            markdown: 'mail.document-updated',
            with: [
                'user_name' => $this->user_name,
                'document' => $document,
                'status' => $this->status,
                'url' => $this->url
              ]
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
