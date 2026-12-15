<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\NormalizesRequestInputs;
use App\Models\Product;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreProductRequest extends FormRequest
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
     * Normalize whitespace and optional fields before validation.
     */
    protected function prepareForValidation(): void
    {
        $payload = [
            'name' => $this->trimInput('name'),
            'sku' => $this->trimInput('sku'),
            'description' => $this->trimInput('description', emptyToNull: true),
            'purchase_price' => $this->trimInput('purchase_price'),
            'selling_price' => $this->trimInput('selling_price'),
        ];

        if ($this->has('low_stock_threshold')) {
            $payload['low_stock_threshold'] = $this->trimInput('low_stock_threshold', emptyToNull: true);
        }

        $this->merge($payload);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $product = $this->route('product');

        return [
            'name' => ['required', 'string', 'max:180'],
            'sku' => [
                'required',
                'string',
                'max:64',
                Rule::unique('products', 'sku')->ignore($product),
            ],
            'category_id' => ['required', 'integer', Rule::exists('categories', 'id')],
            'supplier_id' => ['required', 'integer', Rule::exists('suppliers', 'id')->withoutTrashed()],
            'description' => ['nullable', 'string', 'max:5000'],
            'purchase_price' => ['required', 'numeric', 'min:0', 'max:9999999999.99', 'decimal:0,2'],
            'selling_price' => ['required', 'numeric', 'min:0', 'max:9999999999.99', 'decimal:0,2'],
            'low_stock_threshold' => ['sometimes', 'nullable', 'integer', 'min:0', 'max:1000000'],
        ];
    }

    /**
     * Configure the validator instance with case-insensitive SKU uniqueness protection.
     */
    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if ($validator->errors()->has('sku')) {
                return;
            }

            $sku = $this->input('sku');

            if (! is_string($sku) || $sku === '') {
                return;
            }

            $product = $this->route('product');

            if (Product::skuExists($sku, $product instanceof Product ? $product->id : null)) {
                $validator->errors()->add('sku', 'A product with this SKU already exists.');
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
            'name.required' => 'The product name is required.',
            'name.max' => 'The product name may not exceed 180 characters.',
            'sku.required' => 'The SKU is required.',
            'sku.unique' => 'A product with this SKU already exists.',
            'sku.max' => 'The SKU may not exceed 64 characters.',
            'category_id.required' => 'Please select a category.',
            'category_id.integer' => 'Please select a valid category.',
            'category_id.exists' => 'The selected category does not exist.',
            'supplier_id.required' => 'Please select a supplier.',
            'supplier_id.integer' => 'Please select a valid supplier.',
            'supplier_id.exists' => 'The selected supplier does not exist.',
            'description.max' => 'The description may not exceed 5000 characters.',
            'purchase_price.required' => 'The purchase price is required.',
            'purchase_price.numeric' => 'The purchase price must be a valid number.',
            'purchase_price.min' => 'The purchase price cannot be negative.',
            'purchase_price.max' => 'The purchase price exceeds the maximum allowed value.',
            'purchase_price.decimal' => 'The purchase price may have at most 2 decimal places.',
            'selling_price.required' => 'The selling price is required.',
            'selling_price.numeric' => 'The selling price must be a valid number.',
            'selling_price.min' => 'The selling price cannot be negative.',
            'selling_price.max' => 'The selling price exceeds the maximum allowed value.',
            'selling_price.decimal' => 'The selling price may have at most 2 decimal places.',
            'low_stock_threshold.integer' => 'The low stock threshold must be a whole number.',
            'low_stock_threshold.min' => 'The low stock threshold cannot be negative.',
            'low_stock_threshold.max' => 'The low stock threshold exceeds the maximum allowed value.',
        ];
    }
}
