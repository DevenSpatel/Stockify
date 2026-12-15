<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\NormalizesRequestInputs;
use App\Models\Supplier;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreSupplierRequest extends FormRequest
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
        $this->merge([
            'name' => $this->trimInput('name'),
            'company_name' => $this->trimInput('company_name', emptyToNull: true),
            'contact_person' => $this->trimInput('contact_person', emptyToNull: true),
            'email' => $this->trimInput('email', emptyToNull: true, lowercase: true),
            'phone' => $this->trimInput('phone', emptyToNull: true),
            'address' => $this->trimInput('address', emptyToNull: true),
            'notes' => $this->trimInput('notes', emptyToNull: true),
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
            $ignoreId = $supplier instanceof Supplier ? $supplier->id : null;

            if (! $validator->errors()->has('name')) {
                $name = $this->input('name');
                $companyName = $this->input('company_name');
                $normalizedCompanyName = is_string($companyName) && $companyName !== '' ? $companyName : null;

                if (is_string($name) && $name !== '' && Supplier::nameAndCompanyExists($name, $normalizedCompanyName, $ignoreId)) {
                    $message = $normalizedCompanyName !== null
                        ? 'A supplier with this name and company name already exists.'
                        : 'A supplier with this name already exists.';

                    $validator->errors()->add('name', $message);
                }
            }

            if (! $validator->errors()->has('email')) {
                $email = $this->input('email');

                if (is_string($email) && Supplier::emailExists($email, $ignoreId)) {
                    $validator->errors()->add('email', 'A supplier with this email address already exists.');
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
