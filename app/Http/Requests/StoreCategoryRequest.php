<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\NormalizesRequestInputs;
use App\Models\Category;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreCategoryRequest extends FormRequest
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
     * Prepare the data for validation.
     */
    protected function prepareForValidation(): void
    {
        $this->merge([
            'name' => $this->trimInput('name'),
            'description' => $this->trimInput('description', emptyToNull: true),
        ]);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $category = $this->route('category');

        return [
            'name' => [
                'required',
                'string',
                'max:120',
                Rule::unique('categories', 'name')->ignore($category),
            ],
            'description' => ['nullable', 'string', 'max:2000'],
        ];
    }

    /**
     * Configure the validator instance with case-insensitive uniqueness protection.
     */
    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if ($validator->errors()->has('name')) {
                return;
            }

            $name = $this->input('name');

            if (! is_string($name) || $name === '') {
                return;
            }

            $category = $this->route('category');

            $duplicateExists = Category::query()
                ->when($category instanceof Category, fn ($query) => $query->whereKeyNot($category->id))
                ->whereRaw('LOWER(name) = ?', [mb_strtolower($name)])
                ->exists();

            if ($duplicateExists) {
                $validator->errors()->add('name', 'A category with this name already exists.');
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
            'name.required' => 'The category name is required.',
            'name.unique' => 'A category with this name already exists.',
            'name.max' => 'The category name may not exceed 120 characters.',
            'description.max' => 'The description may not exceed 2000 characters.',
        ];
    }
}
