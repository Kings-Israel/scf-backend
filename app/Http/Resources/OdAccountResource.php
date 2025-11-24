<?php

namespace App\Http\Resources;

use App\Models\Program;
use App\Models\ProgramBankDetails;
use App\Models\ProgramVendorBankDetail;
use App\Models\ProgramVendorConfiguration;
use App\Models\ProgramVendorDiscount;
use App\Models\ProgramVendorFee;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class OdAccountResource extends JsonResource
{
    public $collects = ProgramVendorConfiguration::class;

    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        if ($this->program->programType->name == Program::VENDOR_FINANCING) {
            if ($this->program->programCode->name == Program::VENDOR_FINANCING_RECEIVABLE) {
                $vendor_discount_details = ProgramVendorDiscount::where('company_id', $this->company_id)
                    ->where('program_id', $this->program_id)
                    ->select(
                        'id',
                        'benchmark_title',
                        'benchmark_rate',
                        'business_strategy_spread',
                        'credit_spread',
                        'total_spread',
                        'total_roi',
                        'anchor_discount_bearing',
                        'vendor_discount_bearing',
                        'penal_discount_on_principle',
                        'grace_period',
                        'grace_period_discount',
                        'maturity_handling_on_holidays',
                        'from_day',
                        'to_day'
                    )
                    ->get();
                $vendor_bank_details = ProgramVendorBankDetail::where('company_id', $this->company_id)
                    ->where('program_id', $this->program_id)
                    ->get();
                $vendor_fee_details = ProgramVendorFee::where('company_id', $this->company_id)
                    ->where('program_id', $this->program_id)
                    ->select(
                    'id',
                    'fee_name',
                    'type',
                    'value',
                    'anchor_bearing_discount',
                    'vendor_bearing_discount',
                    'taxes',
                    'dealer_bearing',
                    'per_amount'
                    )
                    ->get();
            } else {
                $vendor_discount_details = ProgramVendorDiscount::where('company_id', $this->company_id)
                    ->where('program_id', $this->program_id)
                    ->where('buyer_id', $this->buyer_id)
                    ->select(
                        'id',
                        'benchmark_title',
                        'benchmark_rate',
                        'business_strategy_spread',
                        'credit_spread',
                        'total_spread',
                        'total_roi',
                        'anchor_discount_bearing',
                        'vendor_discount_bearing',
                        'penal_discount_on_principle',
                        'grace_period',
                        'grace_period_discount',
                        'maturity_handling_on_holidays',
                        'from_day',
                        'to_day'
                    )
                    ->get();
                $vendor_fee_details = ProgramVendorFee::where('company_id', $this->company_id)
                        ->where('program_id', $this->program_id)
                        ->where('buyer_id', $this->buyer_id)
                        ->select(
                            'id',
                            'fee_name',
                            'type',
                            'value',
                            'anchor_bearing_discount',
                            'vendor_bearing_discount',
                            'taxes',
                            'dealer_bearing',
                            'per_amount'
                        )
                        ->get();
                $vendor_bank_details = ProgramVendorBankDetail::where('company_id', $this->company_id)
                    ->where('buyer_id', $this->buyer_id)
                    ->where('program_id', $this->program_id)
                    ->get();
            }
        } else {
            $vendor_bank_details = ProgramBankDetails::where('program_id', $this->program_id)->get();
            $vendor_discount_details = ProgramVendorDiscount::where('company_id', $this->company_id)
                    ->where('program_id', $this->program_id)
                    ->select(
                        'id',
                        'benchmark_title',
                        'benchmark_rate',
                        'business_strategy_spread',
                        'credit_spread',
                        'total_spread',
                        'total_roi',
                        'anchor_discount_bearing',
                        'vendor_discount_bearing',
                        'penal_discount_on_principle',
                        'grace_period',
                        'grace_period_discount',
                        'maturity_handling_on_holidays',
                        'from_day',
                        'to_day'
                    )
                    ->get();

            $vendor_fee_details = ProgramVendorFee::where('company_id', $this->company_id)
                ->where('program_id', $this->program_id)
                ->select(
                    'id',
                    'fee_name',
                    'type',
                    'value',
                    'anchor_bearing_discount',
                    'vendor_bearing_discount',
                    'taxes',
                    'dealer_bearing',
                    'per_amount'
                )
                ->get();
        }

        $utilized_percentage = 0;
        if ($this->sanctioned_limit > 0) {
            $utilized_percentage = round((($this->utilized_amount + $this->pipeline_amount) / $this->sanctioned_limit) * 100, 2);
        }

        return [
            'id' => $this->id,
            'payment_account_number' => $this->payment_account_number,
            'program_name' => $this->program->name,
            'program_id' => $this->program->id,
            'program_type' => $this->program->programType->name,
            'company_name' => $this->company->name,
            'company_id' => $this->company->id,
            'anchor_name' => $this->program->anchor->name,
            'anchor_unique_identification_number' => $this->program->anchor->unique_identification_number,
            'anchor_id' => $this->program->anchor->id,
            'buyer_name' => $this->buyer?->name,
            'buyer_id' => $this->buyer?->id,
            'sanctioned_limit' => $this->sanctioned_limit,
            'drawing_power' => $this->drawing_power,
            'limit_approved_date' => $this->limit_approved_date,
            'expiry_date' => $this->limit_expiry_date,
            'limit_review_date' => $this->limit_review_date,
            'eligibility' => $this->eligibility,
            'status' => $this->status,
            'pipeline_amount' => $this->pipeline_amount,
            'utilized_amount' => $this->utilized_amount,
            'available_amount' => $this->sanctioned_limit - ($this->pipeline_amount + $this->utilized_amount),
            'overdue_days' => $this->days_past_due,
            'paid_amount' => $this->paidAmount(),
            'vendor_discount_details' => $vendor_discount_details,
            'vendor_bank_details' => $vendor_bank_details,
            'vendor_fee_details' => $vendor_fee_details,
            'deleted_at' => $this->deleted_at,
            'deleted_by' => $this->deleted_by,
            'is_approved' => $this->is_approved,
            'user' => $this->user,
            'can_approve' => $this->can_approve,
            'utilized_percentage' => $utilized_percentage,
            'auto_request_finance' => $this->auto_request_finance,
            'is_rejected' => $this->rejected_by ? true : false,
            'rejected' => $this->rejected_by == auth()->id() ? true : false,
            'rejection_reason' => $this->rejection_reason
        ];
    }
}
