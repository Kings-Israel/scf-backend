<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ExpenseApproved extends Notification
{
    use Queueable;

    protected $expense;

    /**
     * Create a new notification instance.
     *
     * @return void
     */
    public function __construct($expense)
    {
        $this->expense = $expense;
    }

    /**
     * Get the notification's delivery channels.
     *
     * @param  mixed  $notifiable
     * @return array
     */
    public function via($notifiable)
    {
        return ['mail'];
    }

    /**
     * Get the mail representation of the notification.
     *
     * @param  mixed  $notifiable
     * @return \Illuminate\Notifications\Messages\MailMessage
     */
    public function toMail($notifiable)
    {
        return (new MailMessage)
                    ->line('Your expense request has been approved.')
                    ->line('Expense ID: ' . $this->expense->id)
                    ->line('Amount: ' . $this->expense->amount)
                    ->line('Approved Date: ' . now())
                    ->action('View Expense', url('/expenses/' . $this->expense->id))
                    ->line('Thank you for using our application!');
    }
}

