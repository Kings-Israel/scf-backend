<?php

namespace App\Http\Resources;

use App\Models\Currency;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Str;

class BankResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $products = explode(',', $this->adminConfiguration->product_type) ?? [];
        $default_currency = Currency::find($this->adminConfiguration->defaultCurrency);

        $selected_currencies = [];
        if (count(explode(',', $this->adminConfiguration->selectedCurrencyIds)) > 0) {
            foreach(explode(',', $this->adminConfiguration->selectedCurrencyIds) as $selected_currency) {
                array_push($selected_currencies, Currency::find(str_replace('"', '', $selected_currency))?->name);
            }
        }

        return [
            'id' => $this->id,
            'name' => $this->name,
            'url' => $this->url,
            'email' => $this->email,
            'contact_person' => $this->Admin->name ?? 'Not Admin',
            'status' => $this->status,
            'maker_checker_status' => $this->maker_checker_status,
            'approval_status' => $this->approval_status,
            'created_at' => $this->created_at->format('d M Y'),
            'created_by' => User::find($this->created_by),
            'current_reason' => $this->current_reason,
            'admin' => $this->Admin,
            'programs' => AllProgramResource::collection($this->whenLoaded('programs')),
            'companies' => CompanyResource::collection($this->whenLoaded('companies')),
            'admin_configuration' => $this->whenLoaded('adminConfiguration'),
            'products' => count($products) > 0 ?collect($products)->map(fn ($product) => str_replace('_', ' ', Str::headline($product))) : [],
            'companies_count' => $this->whenCounted('companies'),
            'programs_count' => $this->whenCounted('programs'),
            'default_currency' => $default_currency?->name,
            'selected_currencies' => $selected_currencies,
        ];
    }
}
