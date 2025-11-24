<?php

namespace App\Jobs;

use App\Mail\AccountCreated;
use App\Mail\ResetPassword;
use App\Mail\CRM_AccountCreated;
use App\Mail\CRM_ResetPassword;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Mail;
use App\Mail\Admin_AccountCreated;
use App\Mail\Admin_ResetPassword;
use App\Mail\AdminResetPasswordMail;
use App\Mail\DocumentsUploadMail;
use App\Mail\DocumentUpdated;
use App\Mail\ExpenseApproved;
use App\Mail\ExpenseClosed;
use App\Mail\ExpenseStatusUpdate;
use App\Mail\PipelineReassigned;
use App\Mail\ResetPasswordMail;
use App\Models\Document;
use App\Models\ExpenseManagement;
use App\Models\User;

class SendMail implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(public string $to, public string $mailable, public array $content)
    {
        //
    }

    public function handle()
    {
        if (config('app.env') == 'uat' || config('app.env') == 'development') {
            return true;
        }

        if ($this->to === 'admin@yofinvoice.com' || $this->to === 'adm@yofinvoice.com') {
            return true;
        }

        if (!filter_var($this->to, FILTER_VALIDATE_EMAIL)) {
            return true;
        }

        switch ($this->mailable) {
            case 'ResetPassword':
                Mail::to($this->to)->send(new ResetPassword($this->content['link']));
                break;
            case 'ResetPasswordMail':
                Mail::to($this->to)->send(new ResetPasswordMail($this->content['token']));
                break;
            case 'AdminResetPasswordMail':
                Mail::to($this->to)->send(new AdminResetPasswordMail($this->content['token']));
                break;
            case 'AccountCreated':
                Mail::to($this->to)->send(new AccountCreated($this->content['name']));
                break;
            case 'CRM_ResetPassword':
                Mail::to($this->to)->send(new CRM_ResetPassword($this->content['link']));
                break;
            case 'CRM_AccountCreated':
                Mail::to($this->to)->send(new CRM_AccountCreated($this->content['name']));
                break;
            case 'Admin_AccountCreated':
                Mail::to($this->to)->send(new Admin_AccountCreated($this->content['name']));
                break;
            case 'Admin_ResetPassword':
                Mail::to($this->to)->send(new Admin_ResetPassword($this->content['link']));
                break;
            case 'NotificationBankUploadedDocuments':
                Mail::to($this->to)->send(new \App\Mail\NotificationBankUploadedDocuments($this->content['company'], $this->content['documents'], $this->content['id']));
                break;
            case 'DocumentUploadedSuccessfullyMail':
                Mail::to($this->to)->send(new \App\Mail\DocumentUploadedSuccessfullyMail($this->content['company'], $this->content['documents']));
                break;
            case 'DocumentUpdated':
                $document = Document::find($this->content['document_id']);
                Mail::to($this->to)->send(
                        new DocumentUpdated(
                        $this->content['user_name'],
                        $document,
                        $this->content['status'],
                        $this->content['url']
                    )
                );
                break;
            case 'ExpenseClosed':
                $expense = ExpenseManagement::find($this->content['expense']);
                $user = User::find($expense->user_id);
                Mail::to($this->to)->send(new ExpenseClosed($expense, $user));
                break;
            case 'ExpenseApproved':
                $expense = ExpenseManagement::find($this->content['expense']);
                $user = User::find($expense->user_id);
                Mail::to($this->to)->send(new ExpenseApproved($expense, $user));
                break;
            case 'ExpenseUpdated':
                $expense = ExpenseManagement::find($this->content['expense']);
                $user = User::find($expense->user_id);
                Mail::to($this->to)->send(new ExpenseStatusUpdate($expense, $user, $this->content['status']));
                break;
            case 'DocumentsUploadMail':
                Mail::to($this->to)->send(new DocumentsUploadMail($this->content['name'], $this->content['url'], $this->content['documents'], $this->content['pipeline_id']));
                break;
            case 'PipelineReassigned':
                Mail::to($this->to)->send(new PipelineReassigned($this->to, $this->content['pipeline_id']));
            default:
                // code
                break;
        }
    }
}
