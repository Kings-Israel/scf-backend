<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreExpenseManagementRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'approved_by' => 'nullable|string|max:255',
            'leadName' => 'required|string|max:255',
            'activity' => 'required|string|max:255',
            'amount' => 'required|numeric',
            'requestDate' => 'required|date',
            'document' => 'nullable|string|max:255',
            'notes' => 'nullable|string',
        ];
    }
}
