<?php

namespace App\Http\Requests\Concerns;

use Carbon\CarbonImmutable;
use Illuminate\Validation\Validator;
use Throwable;

trait ValidatesDateRange
{
    /**
     * Validate that date_to is on or after date_from when both dates are present.
     */
    protected function validateInclusiveDateOrder(Validator $validator, string $fromKey = 'date_from', string $toKey = 'date_to'): void
    {
        if ($validator->errors()->has($fromKey) || $validator->errors()->has($toKey)) {
            return;
        }

        $rawFrom = $this->input($fromKey);
        $rawTo = $this->input($toKey);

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
            $validator->errors()->add($toKey, 'The end date must be on or after the start date.');
        }
    }
}
