<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class BankUserMapped extends Mailable
{
    use Queueable, SerializesModels;

    public $user;
    public $bank;

    /**
     * Create a new message instance.
     *
     * @param \App\Models\User $user
     * @param \App\Models\BankUser $bank
     */
    public function __construct($user, $bank)
    {
        $this->user = $user;
        $this->bank = $bank;
    }

    /**
     * Build the message.
     *
     * @return $this
     */
    public function build()
    {
        return $this->subject('Bank User Mapped')
                    ->view('emails.banks.bank_user_mapped')
                    ->with([
                        'userName' => $this->user->name,
                        'bankId' => $this->bank->bank_id,
                        'bankName' => $this->bank->name, 
                    ]);
    }
}
