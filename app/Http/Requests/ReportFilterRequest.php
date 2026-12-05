<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\ValidatesDateRange;
use App\StockTransactionType;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class ReportFilterRequest extends FormRequest
{
    use ValidatesDateRange;

    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->is_admin === true;
    }

    /**
     * Normalize filter inputs before validation.
     */
    protected function prepareForValidation(): void
    {
        $keys = [
            'search',
            'product_id',
            'category_id',
            'supplier_id',
            'type',
            'date_from',
            'date_to',
            'stock_status',
        ];

        $payload = [];

        foreach ($keys as $key) {
            if (! $this->query->has($key)) {
                continue;
            }

            $value = $this->query($key);

            if (! is_string($value)) {
                $payload[$key] = $value;

                continue;
            }

            $trimmed = trim($value);
            $payload[$key] = $trimmed === '' ? null : $trimmed;
        }

        if ($payload !== []) {
            $this->merge($payload);
        }
    }

    /**
     * Get the validation rules for report filters.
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
            'type' => [
                'nullable',
                Rule::in(array_map(
                    static fn (StockTransactionType $type): string => $type->value,
                    StockTransactionType::cases()
                )),
            ],
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date'],
            'stock_status' => ['nullable', Rule::in(['all', 'low_stock', 'out_of_stock', 'in_stock'])],
        ];
    }

    /**
     * Validate inclusive date range ordering when both bounds are provided.
     */
    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $this->validateInclusiveDateOrder($validator);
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
            'search.max' => 'Search term may not exceed 100 characters.',
            'product_id.integer' => 'Please select a valid product.',
            'product_id.exists' => 'The selected product does not exist.',
            'category_id.integer' => 'Please select a valid category.',
            'category_id.exists' => 'The selected category does not exist.',
            'supplier_id.integer' => 'Please select a valid supplier.',
            'supplier_id.exists' => 'The selected supplier does not exist.',
            'type.in' => 'Please select a valid transaction type.',
            'date_from.date' => 'Please enter a valid start date.',
            'date_to.date' => 'Please enter a valid end date.',
            'stock_status.in' => 'Please select a valid stock status filter.',
        ];
    }

    /**
     * Redirect invalid filter queries back to the clean report URL without query parameters.
     */
    protected function getRedirectUrl(): string
    {
        $routeName = $this->route()?->getName();

        if (is_string($routeName) && str_ends_with($routeName, '.export')) {
            $baseRoute = substr($routeName, 0, -strlen('.export'));

            if (app('router')->has($baseRoute)) {
                return route($baseRoute);
            }
        }

        return $this->url();
    }

    /**
     * Return strongly typed normalized filter values.
     *
     * @return array{
     *     search: ?string,
     *     product_id: ?int,
     *     category_id: ?int,
     *     supplier_id: ?int,
     *     type: ?string,
     *     date_from: ?string,
     *     date_to: ?string,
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
            'type' => isset($validated['type']) && $validated['type'] !== '' ? (string) $validated['type'] : null,
            'date_from' => isset($validated['date_from']) && $validated['date_from'] !== '' ? (string) $validated['date_from'] : null,
            'date_to' => isset($validated['date_to']) && $validated['date_to'] !== '' ? (string) $validated['date_to'] : null,
            'stock_status' => isset($validated['stock_status']) && $validated['stock_status'] !== '' ? (string) $validated['stock_status'] : null,
        ];
    }
}
