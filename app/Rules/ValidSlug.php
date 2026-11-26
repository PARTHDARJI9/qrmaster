<?php

namespace App\Rules;

use App\Models\Link;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class ValidSlug implements ValidationRule
{
    /**
     * @param  int|null  $ignoreId  Link ID to ignore during uniqueness check
     */
    public function __construct(protected ?int $ignoreId = null)
    {
    }

    /**
     * Run the validation rule.
     *
     * @param  \Closure(string, ?string=): \Illuminate\Translation\PotentiallyTranslatedString  $fail
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || empty($value)) {
            return;
        }

        // Allow only letters, numbers, hyphens, and underscores
        if (! preg_match('/^[a-zA-Z0-9_\-]+$/', $value)) {
            $fail('The short slug may only contain letters, numbers, hyphens, and underscores.');
            return;
        }

        // Check against reserved keywords and system routes
        $reservedSlugs = config('linkscope.reserved_slugs', [
            'login', 'logout', 'dashboard', 'links', 'analytics', 'reports', 'settings', 'health', 'api', 'admin',
        ]);

        if (in_array(strtolower($value), array_map('strtolower', $reservedSlugs), true)) {
            $fail("The slug '{$value}' is reserved by the system and cannot be used.");
            return;
        }

        // Check uniqueness in database (including soft-deleted records)
        $query = Link::withTrashed()->where('slug', $value);

        if ($this->ignoreId) {
            $query->where('id', '!=', $this->ignoreId);
        }

        if ($query->exists()) {
            $fail("The short slug '{$value}' is already taken. Please choose another.");
        }
    }
}
