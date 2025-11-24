<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class CompanyStatusChanged extends Mailable
{
    use Queueable, SerializesModels;

    public $company;
    public $status;

    public function __construct($company, $status)
    {
        $this->company = $company;
        $this->status = $status;
    }

    public function build()
    {
        return $this->subject('Company Status Changed')
                    ->view('emails.company.company_status_changed');
    }
}
