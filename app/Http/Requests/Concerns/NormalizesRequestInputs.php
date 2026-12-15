<?php

namespace App\Http\Requests\Concerns;

trait NormalizesRequestInputs
{
    /**
     * Trim a string input value, optionally converting empty strings to null or lowercasing.
     */
    protected function trimInput(string $key, bool $emptyToNull = false, bool $lowercase = false): mixed
    {
        return $this->normalizeStringValue($this->input($key), $emptyToNull, $lowercase);
    }

    /**
     * Trim present query parameters and convert empty strings to null before validation.
     *
     * @param  list<string>  $keys
     */
    protected function normalizeQueryInputs(array $keys): void
    {
        $payload = [];

        foreach ($keys as $key) {
            if (! $this->query->has($key)) {
                continue;
            }

            $payload[$key] = $this->normalizeStringValue($this->query($key), emptyToNull: true);
        }

        if ($payload !== []) {
            $this->merge($payload);
        }
    }

    /**
     * Normalize a scalar string value while leaving non-string values untouched.
     */
    private function normalizeStringValue(mixed $value, bool $emptyToNull = false, bool $lowercase = false): mixed
    {
        if (! is_string($value)) {
            return $value;
        }

        $trimmed = trim($value);

        if ($emptyToNull && $trimmed === '') {
            return null;
        }

        return $lowercase ? mb_strtolower($trimmed) : $trimmed;
    }
}
