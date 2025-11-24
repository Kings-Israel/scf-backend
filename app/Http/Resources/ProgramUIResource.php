<?php
namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use App\Models\Payment;
use App\Models\Invoice;
use App\Models\Program;
use Illuminate\Support\Facades\Auth;

class ProgramUIResource extends JsonResource
{
    /**
     * The resource that this resource collects.
     *
     * @var string
     */
    public $collects = Program::class;

    public function toArray(Request $request): array
    {
        $programLimit = $this->program_limit;
        $utilizationAmount = $this->utilized_amount;

        $pipelineAmount = $this->pipeline_amount;

        $programsLimitUtilizationPercentage = $programLimit > 0 ? (($utilizationAmount + $pipelineAmount) / $programLimit) * 100 : 0;
        $currentUserId = Auth::id();

        $checkerStatus = $this->changes->isNotEmpty() && $this->changes->contains(function ($change) use ($currentUserId) {
            return $change->user_id !== $currentUserId;
        });

        $usercheckerStatus = $this->changes->isNotEmpty() && $this->changes->contains(function ($change) use ($currentUserId) {
            return $change->user_id !== $currentUserId;
        });

        return [
            'id' => $this->id,
            'bank' => $this->bank->name,
            'name' => $this->name,
            'code' => $this->code,
            'eligibility' => $this->eligibility,
            'invoice_margin' => $this->invoice_margin,
            'program_limit' => $programLimit,
            'approved_date' => $this->approved_date,
            'limit_expiry_date' => $this->limit_expiry_date,
            'max_limit_per_account' => 'KES ' . number_format($this->max_limit_per_account, 0),
            'min_financing_days' => $this->min_financing_days,
            'recourse' => $this->recourse,
            'max_financing_days' => $this->max_financing_days,
            'program_type' => optional($this->programType)->name ?? '',
            'program_code' => optional($this->programCode)->name ?? '',
            'account_status' => $this->account_status,
            'status' => $this->status,
            'anchor' => $this->getAnchor($this->anchor),
            'pipeline_amount' => $pipelineAmount,
            'utilized_amount' => $utilizationAmount,
            'program_changes' => $this->changes->isNotEmpty() ? $this->changes->map(function ($change) {
                return [
                    'id' => $change->id,
                    'user_id' => $change->user_id,
                    'changes' => $change->changes,
                    'created_at' => $change->created_at,
                    'updated_at' => $change->updated_at,
                ];
            }) : null,
            'checker_status' => $checkerStatus,
            'programs_limit_utilization_percentage' => round($programsLimitUtilizationPercentage, 2),
            'program_alert' => $programsLimitUtilizationPercentage >= 90,
            'user_checker_status' => $usercheckerStatus,
        ];
    }


    public function getAnchor($data)
    {
        return [
            'id' => $data->id,
            'branch_code' => $data->branch_code,
            'organization_type' => $data->organization_type,
            'approval_status' => $data->approval_status,
            'status' => $data->status,
            'customer_type' => $data->customer_type,
            'anchor_name' => $data->name,
        ];
    }


}
