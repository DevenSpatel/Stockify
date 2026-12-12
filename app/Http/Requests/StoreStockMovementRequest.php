<?php

namespace App\Http\Requests;

use App\Models\StockTransaction;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

abstract class StoreStockMovementRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->is_admin === true;
    }

    /**
     * Normalize whitespace and optional fields before validation.
     */
    protected function prepareForValidation(): void
    {
        $this->merge([
            'product_id' => $this->trimInput('product_id'),
            'quantity' => $this->trimInput('quantity'),
            'reference_number' => $this->trimInput('reference_number', true),
            'transaction_date' => $this->trimInput('transaction_date'),
            'notes' => $this->trimInput('notes', true),
            'corrected_transaction_id' => $this->trimInput('corrected_transaction_id', true),
        ]);
    }

    /**
     * Get the shared validation rules for stock movement requests.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    protected function baseRules(): array
    {
        return [
            'product_id' => ['required', 'integer', Rule::exists('products', 'id')->withoutTrashed()],
            'quantity' => ['required', 'integer', 'min:1', 'max:100000000'],
            'reference_number' => ['nullable', 'string', 'max:100'],
            'transaction_date' => ['required', 'date'],
            'notes' => [
                'nullable',
                'string',
                'max:2000',
                Rule::requiredIf(fn (): bool => $this->filled('corrected_transaction_id')),
            ],
            'corrected_transaction_id' => ['nullable', 'integer', Rule::exists('stock_transactions', 'id')],
        ];
    }

    /**
     * Validate that a compensating movement references a transaction for the same product.
     */
    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if ($validator->errors()->has('corrected_transaction_id') || $validator->errors()->has('product_id')) {
                return;
            }

            $correctedId = $this->input('corrected_transaction_id');

            if ($correctedId === null || $correctedId === '') {
                return;
            }

            $original = StockTransaction::query()->find((int) $correctedId);

            if ($original instanceof StockTransaction && $original->product_id !== (int) $this->input('product_id')) {
                $validator->errors()->add(
                    'product_id',
                    'A compensating movement must target the same product as the original transaction.'
                );
            }
        });
    }

    /**
     * Get custom validation error messages.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'product_id.required' => 'Please select a product.',
            'product_id.integer' => 'Please select a valid product.',
            'product_id.exists' => 'The selected product does not exist.',
            'supplier_id.required' => 'Please select a supplier.',
            'supplier_id.integer' => 'Please select a valid supplier.',
            'supplier_id.exists' => 'The selected supplier does not exist.',
            'quantity.required' => 'Please enter a movement quantity.',
            'quantity.integer' => 'The quantity must be a whole number.',
            'quantity.min' => 'The quantity must be greater than zero.',
            'quantity.max' => 'The quantity exceeds the maximum allowed movement limit.',
            'reference_number.max' => 'The reference number may not exceed 100 characters.',
            'transaction_date.required' => 'Please select a transaction date.',
            'transaction_date.date' => 'Please enter a valid transaction date.',
            'notes.required' => 'Please provide an explanation in notes when recording a compensating movement.',
            'notes.max' => 'Notes may not exceed 2000 characters.',
            'corrected_transaction_id.integer' => 'The referenced transaction is invalid.',
            'corrected_transaction_id.exists' => 'The referenced transaction does not exist.',
        ];
    }

    /**
     * Trim string input values and optionally convert empty strings to null.
     */
    protected function trimInput(string $key, bool $emptyToNull = false): mixed
    {
        $value = $this->input($key);

        if (! is_string($value)) {
            return $value;
        }

        $trimmed = trim($value);

        if ($emptyToNull && $trimmed === '') {
            return null;
        }

        return $trimmed;
    }
}
