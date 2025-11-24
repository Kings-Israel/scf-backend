<?php

namespace App\Http\Resources;

use App\Models\Program;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ProgramDetailsResource extends JsonResource
{
    public $collects = Program::class;

    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'program_type' => $this->programType->name,
            'program_code' => $this->programCode->name ?? null,
            'code' => $this->code,
            'eligibility' => $this->eligibility,
            'approved_date' => $this->approved_date ? Carbon::parse($this->approved_date)->format('d M Y') : null,
            'created_at' => $this->created_at->format('d M Y'),
            'status' => $this->status,
            'account_status' => $this->account_status,
            'utilized_amount' => $this->utilized_amount,
            'pipeline_amount' => $this->pipeline_amount,
            'program_limit' => $this->program_limit,
            'request_auto_finance' => $this->request_auto_finance,
            'stale_invoice_period' => $this->stale_invoice_period,
            'fldg_days' => $this->fldg_days,
            'max_limit_per_account' => $this->max_limit_per_account,
            'min_financing_days' => $this->min_financing_days,
            'max_financing_days' => $this->max_financing_days,
            'auto_debit_anchor_for_financed_invoices' => $this->auto_debit_anchor_for_financed_invoices,
            'auto_debit_anchor_for_non_financed_invoices' => $this->auto_debit_anchor_for_non_financed_invoices,
            'anchor_can_change_due_date' => $this->anchor_can_change_due_date,
            'max_days_due_date_extension' => $this->max_days_due_date_extension,
            'days_limit_for_due_date_change' => $this->days_limit_for_due_date_change,
            'default_payment_terms' => $this->default_payment_terms,
            'repayment_appropriation' => $this->repayment_approriation,
            'recourse' => $this->recourse,
            'due_date_calculated_from' => $this->due_date_calculated_from,
            'limit_expiry_date' => $this->limit_expiry_date,
            'anchor' => $this->whenLoaded('anchor'),
            'bank' => $this->whenLoaded('bank'),
            'discount_details' => $this->whenLoaded('discountDetails'),
            'dealer_discount_details' => $this->whenLoaded('dealerDiscountDetails'),
            'fees' => $this->whenLoaded('fees'),
            'bank_details' => $this->whenLoaded('bankDetails'),
            'bank_user_details' => $this->whenLoaded('bankUserDetails'),
        ];
    }
}
