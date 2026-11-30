<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class SafePublicUrl implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! self::allows($value)) {
            $fail('Use a local path beginning with / or a complete HTTPS URL.');
        }
    }

    public static function allows(mixed $value): bool
    {
        if (! is_string($value) || $value === '' || preg_match('/[\x00-\x20\\\\]/', $value)) {
            return false;
        }

        if (str_starts_with($value, '/') && ! str_starts_with($value, '//') && ! preg_match('/%(?:0[0-9a-f]|1[0-9a-f]|20|5c)/i', $value)) {
            return true;
        }

        return filter_var($value, FILTER_VALIDATE_URL) !== false
            && parse_url($value, PHP_URL_SCHEME) === 'https'
            && parse_url($value, PHP_URL_USER) === null
            && parse_url($value, PHP_URL_PASS) === null;
    }
}
