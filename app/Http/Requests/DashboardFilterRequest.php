<?php

namespace App\Http\Requests;

use Carbon\CarbonImmutable;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;
use Throwable;

class DashboardFilterRequest extends FormRequest
{
    public const DEFAULT_DAYS = 14;

    public const MAX_DAYS = 366;

    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->is_admin === true;
    }

    /**
     * Normalize date query parameters before validation.
     */
    protected function prepareForValidation(): void
    {
        $normalize = function (string $key): ?string {
            $value = $this->query($key);

            if (! is_string($value)) {
                return null;
            }

            $trimmed = trim($value);

            return $trimmed === '' ? null : $trimmed;
        };

        $payload = [];

        if ($this->query->has('date_from')) {
            $payload['date_from'] = $normalize('date_from');
        }

        if ($this->query->has('date_to')) {
            $payload['date_to'] = $normalize('date_to');
        }

        if ($payload !== []) {
            $this->merge($payload);
        }
    }

    /**
     * Get the validation rules that apply to dashboard analytics filters.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date'],
        ];
    }

    /**
     * Ensure end date is not before start date and span stays bounded.
     */
    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if ($validator->errors()->has('date_from') || $validator->errors()->has('date_to')) {
                return;
            }

            $rawFrom = $this->input('date_from');
            $rawTo = $this->input('date_to');

            if (! is_string($rawFrom) || ! is_string($rawTo) || $rawFrom === '' || $rawTo === '') {
                return;
            }

            $timezone = (string) config('app.timezone', 'UTC');

            try {
                $from = CarbonImmutable::parse($rawFrom, $timezone)->startOfDay();
                $to = CarbonImmutable::parse($rawTo, $timezone)->endOfDay();
            } catch (Throwable) {
                return;
            }

            if ($to->lt($from)) {
                $validator->errors()->add('date_to', 'The end date must be on or after the start date.');

                return;
            }

            if ($from->diffInDays($to) > self::MAX_DAYS) {
                $validator->errors()->add('date_to', 'Please select a date range of '.self::MAX_DAYS.' days or fewer.');
            }
        });
    }

    /**
     * Get custom validation messages.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'date_from.date' => 'Please enter a valid start date.',
            'date_to.date' => 'Please enter a valid end date.',
        ];
    }

    /**
     * Redirect validation failures back to the clean dashboard URL to prevent query loops.
     */
    protected function getRedirectUrl(): string
    {
        return route('dashboard');
    }

    /**
     * Resolve the effective inclusive date range in the configured application timezone.
     *
     * @return array{
     *     from: CarbonImmutable,
     *     to: CarbonImmutable,
     *     is_custom: bool,
     * }
     */
    public function dateRange(): array
    {
        $timezone = (string) config('app.timezone', 'UTC');
        $today = CarbonImmutable::now($timezone);

        $rawFrom = $this->validated('date_from');
        $rawTo = $this->validated('date_to');

        $hasFrom = is_string($rawFrom) && $rawFrom !== '';
        $hasTo = is_string($rawTo) && $rawTo !== '';

        if (! $hasFrom && ! $hasTo) {
            return [
                'from' => $today->subDays(self::DEFAULT_DAYS - 1)->startOfDay(),
                'to' => $today->endOfDay(),
                'is_custom' => false,
            ];
        }

        if ($hasFrom && ! $hasTo) {
            $from = CarbonImmutable::parse($rawFrom, $timezone)->startOfDay();
            $to = ($from->gt($today) ? $from : $today)->endOfDay();

            if ($from->diffInDays($to) > self::MAX_DAYS) {
                $to = $from->addDays(self::MAX_DAYS - 1)->endOfDay();
            }

            return [
                'from' => $from,
                'to' => $to,
                'is_custom' => true,
            ];
        }

        if (! $hasFrom && $hasTo) {
            $to = CarbonImmutable::parse($rawTo, $timezone)->endOfDay();
            $from = $to->subDays(self::DEFAULT_DAYS - 1)->startOfDay();

            return [
                'from' => $from,
                'to' => $to,
                'is_custom' => true,
            ];
        }

        return [
            'from' => CarbonImmutable::parse($rawFrom, $timezone)->startOfDay(),
            'to' => CarbonImmutable::parse($rawTo, $timezone)->endOfDay(),
            'is_custom' => true,
        ];
    }
}
