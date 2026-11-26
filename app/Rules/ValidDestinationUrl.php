<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class ValidDestinationUrl implements ValidationRule
{
    /**
     * Run the validation rule.
     *
     * @param  \Closure(string, ?string=): \Illuminate\Translation\PotentiallyTranslatedString  $fail
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || empty($value)) {
            $fail('The destination URL is required.');
            return;
        }

        // Validate basic URL structure
        if (filter_var($value, FILTER_VALIDATE_URL) === false) {
            $fail('The destination URL must be a valid, well-formed URL.');
            return;
        }

        $parsed = parse_url($value);

        if (! is_array($parsed) || empty($parsed['scheme']) || empty($parsed['host'])) {
            $fail('The destination URL must include a valid protocol and hostname.');
            return;
        }

        $scheme = strtolower($parsed['scheme']);

        // Strict allowlist: Only HTTP and HTTPS are permitted
        if (! in_array($scheme, ['http', 'https'], true)) {
            $fail('The destination URL must use the HTTP or HTTPS protocol.');
            return;
        }

        // Explicit rejection of dangerous pseudo-schemes
        $dangerousPatterns = ['javascript:', 'data:', 'file:', 'vbscript:', 'blob:'];
        $lowercaseValue = strtolower($value);
        foreach ($dangerousPatterns as $pattern) {
            if (str_contains($lowercaseValue, $pattern)) {
                $fail('The destination URL contains an insecure protocol scheme.');
                return;
            }
        }
    }
}
