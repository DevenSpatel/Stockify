<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\NormalizesRequestInputs;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreValuationPdfExportRequest extends FormRequest
{
    use NormalizesRequestInputs;

    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->is_admin === true;
    }

    /**
     * Trim valuation filter inputs from the request body and convert empty strings to null.
     */
    protected function prepareForValidation(): void
    {
        $payload = [];

        foreach (['search', 'product_id', 'category_id', 'supplier_id', 'stock_status'] as $key) {
            if (! $this->exists($key)) {
                continue;
            }

            $payload[$key] = $this->trimInput($key, emptyToNull: true);
        }

        if ($payload !== []) {
            $this->merge($payload);
        }
    }

    /**
     * Get the validation rules for queued valuation PDF export filters.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'search' => ['nullable', 'string', 'max:100'],
            'product_id' => ['nullable', 'integer', Rule::exists('products', 'id')],
            'category_id' => ['nullable', 'integer', Rule::exists('categories', 'id')],
            'supplier_id' => ['nullable', 'integer', Rule::exists('suppliers', 'id')],
            'stock_status' => ['nullable', Rule::in(['all', 'low_stock', 'out_of_stock', 'in_stock'])],
        ];
    }

    /**
     * Get custom validation error messages.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'search.max' => 'Search term may not exceed 100 characters.',
            'product_id.integer' => 'Please select a valid product.',
            'product_id.exists' => 'The selected product does not exist.',
            'category_id.integer' => 'Please select a valid category.',
            'category_id.exists' => 'The selected category does not exist.',
            'supplier_id.integer' => 'Please select a valid supplier.',
            'supplier_id.exists' => 'The selected supplier does not exist.',
            'stock_status.in' => 'Please select a valid stock status filter.',
        ];
    }

    /**
     * Redirect invalid export filter submissions back to the valuation report page.
     */
    protected function getRedirectUrl(): string
    {
        return route('reports.valuation');
    }

    /**
     * Return strongly typed normalized valuation filter values.
     *
     * @return array{
     *     search: ?string,
     *     product_id: ?int,
     *     category_id: ?int,
     *     supplier_id: ?int,
     *     stock_status: ?string,
     * }
     */
    public function filters(): array
    {
        $validated = $this->validated();

        return [
            'search' => isset($validated['search']) && $validated['search'] !== '' ? (string) $validated['search'] : null,
            'product_id' => isset($validated['product_id']) ? (int) $validated['product_id'] : null,
            'category_id' => isset($validated['category_id']) ? (int) $validated['category_id'] : null,
            'supplier_id' => isset($validated['supplier_id']) ? (int) $validated['supplier_id'] : null,
            'stock_status' => isset($validated['stock_status']) && $validated['stock_status'] !== '' ? (string) $validated['stock_status'] : null,
        ];
    }
}
