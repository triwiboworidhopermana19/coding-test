<?php

namespace App\Http\Requests\Couriers\Concerns;

use Illuminate\Foundation\Http\FormRequest;
use Override;
use RuntimeException;

trait NormalizeInput
{
    #[Override]
    protected function prepareForValidation()
    {
        if (!($this instanceof FormRequest)) {
            throw new RuntimeException('This trait must be used by FormRequest');
        }

        // Enfore static analysis untuk mengenali bahwa trait ini digunakan 
        // pada FormRequest instance, sehingga lint tidak error.

        $inputs = $this->only(array_keys($this->rules()));

        foreach ($inputs as $key => $value) {
            if (! is_string($value)) {
                continue;
            }

            $value = trim($value);

            $inputs[$key] = match ($key) {
                'name' => preg_replace('/\s+/u', ' ', $value) ?? $value,
                'email' => mb_strtolower($value),
                'phone' => $this->normalizePhoneNumber($value),
                'level' => filter_var(
                    $value,
                    FILTER_VALIDATE_INT,
                    FILTER_NULL_ON_FAILURE
                ) ?? $value,
                default => $value,
            };
        }

        $this->merge($inputs);
    }

    /**
     * Normalize phone number
     * 
     * @param  string  $value
     * @return string
     */
    private function normalizePhoneNumber(string $value): string
    {
        $value = str_replace([' ', '-'], '', $value);
        return preg_replace(
            '/\A(?:0|62)(?=8)/',
            '+62',
            $value
        ) ?? $value;
    }
}
