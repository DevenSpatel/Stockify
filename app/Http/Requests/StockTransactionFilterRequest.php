<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\NormalizesRequestInputs;
use App\Http\Requests\Concerns\ValidatesDateRange;
use App\StockTransactionType;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StockTransactionFilterRequest extends FormRequest
{
    use NormalizesRequestInputs;
    use ValidatesDateRange;

    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->is_admin === true;
    }

    /**
     * Normalize transaction ledger query parameters before validation.
     */
    protected function prepareForValidation(): void
    {
        $this->normalizeQueryInputs([
            'search',
            'type',
            'date_from',
            'date_to',
        ]);
    }

    /**
     * Get the validation rules for transaction history filters.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'search' => ['nullable', 'string', 'max:100'],
            'type' => [
                'nullable',
                Rule::in(array_map(
                    static fn (StockTransactionType $type): string => $type->value,
                    StockTransactionType::cases()
                )),
            ],
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date'],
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
            'type.in' => 'Please select a valid movement type.',
            'date_from.date' => 'Please enter a valid start date.',
            'date_to.date' => 'Please enter a valid end date.',
        ];
    }

    /**
     * Redirect invalid filter queries back to the clean transaction history URL.
     */
    protected function getRedirectUrl(): string
    {
        return route('stock-transactions.index');
    }

    /**
     * Return strongly typed normalized filter values.
     *
     * @return array{
     *     search: string,
     *     type: string,
     *     date_from: string,
     *     date_to: string,
     * }
     */
    public function filters(): array
    {
        $validated = $this->validated();

        return [
            'search' => isset($validated['search']) ? (string) $validated['search'] : '',
            'type' => isset($validated['type']) ? (string) $validated['type'] : '',
            'date_from' => isset($validated['date_from']) ? (string) $validated['date_from'] : '',
            'date_to' => isset($validated['date_to']) ? (string) $validated['date_to'] : '',
        ];
    }
}
