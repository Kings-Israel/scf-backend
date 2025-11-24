<?php

namespace App\Mail;

use App\Models\EmailConfiguration;
use App\Models\Pipeline;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class DocumentsUploadMail extends Mailable
{
    use Queueable, SerializesModels;

    public $email_configuration;

    /**
     * Create a new message instance.
     */
    public function __construct(
        public $name,
        public $documentsLink,
        public $documents,
        $id
    ) {
        $pipeline = Pipeline::find($id);

        $this->email_configuration = EmailConfiguration::where('user_id', $pipeline->created_by)->first()?->signature;
    }

    /**
     * Get the message envelope.
     */
    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'YoFinvoice: Upload Requested Documents',
        );
    }

    /**
     * Get the message content definition.
     */
    public function content(): Content
    {
        return new Content(
            view: 'emails.welcome',
            with: [
                'signature' => $this->email_configuration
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
