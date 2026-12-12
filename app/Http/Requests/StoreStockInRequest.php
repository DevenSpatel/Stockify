<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;

class StoreStockInRequest extends StoreStockMovementRequest
{
    /**
     * Normalize whitespace and optional fields before validation.
     */
    protected function prepareForValidation(): void
    {
        parent::prepareForValidation();

        $this->merge([
            'supplier_id' => $this->trimInput('supplier_id'),
        ]);
    }

    /**
     * Get the validation rules that apply to the Stock In request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return array_merge($this->baseRules(), [
            'supplier_id' => ['required', 'integer', Rule::exists('suppliers', 'id')->withoutTrashed()],
        ]);
    }
}
