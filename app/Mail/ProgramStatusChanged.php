<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class ProgramStatusChanged extends Mailable
{
    use Queueable, SerializesModels;

    public $program;
    public $status;

    public function __construct($program, $status)
    {
        $this->program = $program;
        $this->status = $status;
    }

    public function build()
    {
        return $this->subject('Program Status Changed')
                    ->view('emails.programs.program_status_changed');
    }
}
