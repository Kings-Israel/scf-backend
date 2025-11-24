<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class BankStatusChanged extends Mailable
{
    use Queueable, SerializesModels;

    public $bank;
    public $status;

    public function __construct($bank, $status)
    {
        $this->bank = $bank;
        $this->status = $status;
    }

    public function build()
    {
        return $this->subject('Bank Status Changed')
                    ->view('emails.banks.bank_status_changed');
    }
}
