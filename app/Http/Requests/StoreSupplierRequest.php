<?php

namespace App\Http\Requests;

use App\Models\Supplier;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreSupplierRequest extends FormRequest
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
        $normalizeNullable = function (string $key, bool $lowercase = false): mixed {
            $value = $this->input($key);

            if (! is_string($value)) {
                return $value;
            }

            $trimmed = trim($value);

            if ($trimmed === '') {
                return null;
            }

            return $lowercase ? mb_strtolower($trimmed) : $trimmed;
        };

        $name = $this->input('name');

        $this->merge([
            'name' => is_string($name) ? trim($name) : $name,
            'company_name' => $normalizeNullable('company_name'),
            'contact_person' => $normalizeNullable('contact_person'),
            'email' => $normalizeNullable('email', true),
            'phone' => $normalizeNullable('phone'),
            'address' => $normalizeNullable('address'),
            'notes' => $normalizeNullable('notes'),
        ]);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $supplier = $this->route('supplier');

        return [
            'name' => ['required', 'string', 'max:150'],
            'company_name' => ['nullable', 'string', 'max:150'],
            'contact_person' => ['nullable', 'string', 'max:120'],
            'email' => [
                'nullable',
                'string',
                'email',
                'max:150',
                Rule::unique('suppliers', 'email')->ignore($supplier),
            ],
            'phone' => [
                'nullable',
                'string',
                'max:40',
                function (string $attribute, mixed $value, Closure $fail): void {
                    if (! is_string($value) || $value === '') {
                        return;
                    }

                    $digits = preg_replace('/\D/', '', $value) ?? '';

                    if (! preg_match('/^\+?[\d\s().-]+$/', $value) || strlen($digits) < 7 || strlen($digits) > 20) {
                        $fail('Please enter a valid phone number (7 to 20 digits; spaces, dashes, parentheses, and a leading + are allowed).');
                    }
                },
            ],
            'address' => ['nullable', 'string', 'max:1000'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }

    /**
     * Prevent duplicate supplier records by name/company combination or email.
     */
    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $supplier = $this->route('supplier');

            if (! $validator->errors()->has('name')) {
                $name = $this->input('name');
                $companyName = $this->input('company_name');

                if (is_string($name) && $name !== '') {
                    $duplicateRecord = Supplier::withTrashed()
                        ->when($supplier instanceof Supplier, fn ($query) => $query->whereKeyNot($supplier->id))
                        ->whereRaw('LOWER(name) = ?', [mb_strtolower($name)])
                        ->when(
                            is_string($companyName) && $companyName !== '',
                            fn ($query) => $query->whereRaw('LOWER(company_name) = ?', [mb_strtolower($companyName)]),
                            fn ($query) => $query->where(function ($subQuery): void {
                                $subQuery->whereNull('company_name')->orWhere('company_name', '');
                            })
                        )
                        ->exists();

                    if ($duplicateRecord) {
                        $message = is_string($companyName) && $companyName !== ''
                            ? 'A supplier with this name and company name already exists.'
                            : 'A supplier with this name already exists.';

                        $validator->errors()->add('name', $message);
                    }
                }
            }

            if (! $validator->errors()->has('email')) {
                $email = $this->input('email');

                if (is_string($email) && $email !== '') {
                    $duplicateEmail = Supplier::withTrashed()
                        ->when($supplier instanceof Supplier, fn ($query) => $query->whereKeyNot($supplier->id))
                        ->whereRaw('LOWER(email) = ?', [mb_strtolower($email)])
                        ->exists();

                    if ($duplicateEmail) {
                        $validator->errors()->add('email', 'A supplier with this email address already exists.');
                    }
                }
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
            'name.required' => 'The supplier name is required.',
            'name.max' => 'The supplier name may not exceed 150 characters.',
            'company_name.max' => 'The company name may not exceed 150 characters.',
            'contact_person.max' => 'The contact person may not exceed 120 characters.',
            'email.email' => 'Please enter a valid email address.',
            'email.unique' => 'A supplier with this email address already exists.',
            'email.max' => 'The email address may not exceed 150 characters.',
            'phone.max' => 'The phone number may not exceed 40 characters.',
            'address.max' => 'The address may not exceed 1000 characters.',
            'notes.max' => 'The notes may not exceed 2000 characters.',
        ];
    }
}
