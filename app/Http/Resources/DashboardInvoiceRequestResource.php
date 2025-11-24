<?php

namespace App\Http\Resources;

use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Str;

class DashboardInvoiceRequestResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $calculatedAmount = $this->total_amount ?? 0;

        if ($calculatedAmount == 0) {
            $calculatedAmount = $this->items->sum(function ($item) {
                return $item->quantity * $item->price_per_quantity;
            });
        }

        $formattedAmount = number_format($calculatedAmount, 0);
        $paymentRequest = $this->paymentRequests->first(); // Sort by date to get the earliest one
        $discountAmount = 0;

        if ($paymentRequest) {
            $paymentAccount = $paymentRequest->paymentAccounts->firstWhere('type', 'discount');
            if ($paymentAccount) {
                $discountAmount = $paymentAccount->amount ?? 0;
            }
        }

        $formattedDiscountAmount = number_format($discountAmount, 0);
        $dueDate = Carbon::parse($this->due_date);
        $invoiceDate = Carbon::parse($this->invoice_date);
        $requestedDate = $this->paymentRequests->count() > 0
            ? Carbon::createFromFormat('Y-m-d', $this->paymentRequests->first()->payment_request_date)->format('d M Y')
            : null;

        // Calculate the expiry date based on min_financing_days
        $minFinancingDays = $this->program->min_financing_days ?? 0;
        $expiryDate = $dueDate->copy()->subDays($minFinancingDays);

        $status = $this->status;
        $approvalCount = $this->approvals()->count();

        switch ($status) {
            case 'submitted':
                $status = $approvalCount >= 2 ? 'Pending Approval' : 'Submitted';
                break;
            case 'approved':
                $status = 'Approved';
                break;
            case 'denied':
                $status = 'Rejected';
                break;
            case 'disbursed':
                $status = $this->financing_status === 'closed' ? 'Closed' : 'Disbursed';
                break;
        }

        // Map approvals with user details
        $approvals = $this->approvals->map(function ($approval) {
            return [
                'id' => $approval->id,
                'approved_by' => [
                    'user_id' => $approval->user->id,
                    'name' => $approval->user->name,
                    'email' => $approval->user->email,
                ],
                'approval_date' => $approval->created_at ? Carbon::parse($approval->created_at)->format('d M Y') : null,
                'status' => $approval->status,
            ];
        });

        return [
            'id' => $this->id,
            'invoice_number' => $this->invoice_number,
            'vendor_id' => $this->company_id,
            'vendor' => $this->company->name ?? '',
            'pi_number' => $this->pi_number,
            'bank' => $this->bank,
            'reason' => $this->rejected_reason,
            'anchor' => $this->program->name ?? '',
            'date_requested' => $requestedDate,
            'amount' => $formattedAmount,
            'discount_amount' => $formattedDiscountAmount,
            'expiry_date' => $expiryDate->format('d M Y'),
            'due_date' => $dueDate->format('d M Y'),
            'invoice_date' => $invoiceDate->format('d M Y'),
            'status' => $status,
            'financial_approval_status' => Str::headline($this->financing_status) ?? '',
            'approvals' => $approvals,
            'items' => $this->invoiceItems,
            'fees' => $this->invoiceFees,
            'taxes' => $this->invoiceTaxes,
            'program_fees' => $this->program_fees,
            // 'approval_stage' => $this->approval_stage,
            'approval_stage' => Str::headline($this->stage),
        ];
    }

}
