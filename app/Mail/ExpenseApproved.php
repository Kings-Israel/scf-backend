<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class ExpenseApproved extends Mailable
{
    use Queueable, SerializesModels;

    public $expense;
    public $user;

    /**
     * Create a new message instance.
     *
     * @return void
     */
    public function __construct($expense, $user)
    {
        $this->expense = $expense;
        $this->user = $user;
    }

    /**
     * Get the message envelope.
     */
    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Expense Approved',
        );
    }

    /**
     * Build the message.
     *
     * @return $this
     */
    public function content(): Content
    {
        return new Content(
            markdown: 'emails.expense.expense_approved',
            with: [
                'expense' => $this->expense,
                'user' => $this->user,
            ]
        );
    }
}
