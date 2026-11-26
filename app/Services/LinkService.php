<?php

namespace App\Services;

use App\Models\Link;
use App\Models\LinkTag;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use RuntimeException;

class LinkService
{
    /**
     * Palette of distinct accessible tag colors.
     */
    protected array $tagColors = [
        '#1e40af', // Royal Blue
        '#059669', // Emerald
        '#7c3aed', // Purple
        '#d97706', // Amber
        '#dc2626', // Red
        '#0284c7', // Sky Blue
        '#4b5563', // Slate
    ];

    /**
     * Generate a cryptographically secure random unique slug.
     */
    public function generateUniqueSlug(int $length = 6): string
    {
        // Unambiguous alphanumeric alphabet (excludes easily confused chars 0, O, 1, l, I)
        $alphabet = '23456789abcdefghjkmnpqrstuvwxyzABCDEFGHJKLMNPQRSTUVWXYZ';
        $alphabetLength = strlen($alphabet);
        $maxAttempts = 15;

        for ($attempt = 0; $attempt < $maxAttempts; $attempt++) {
            $slug = '';
            $randomBytes = random_bytes($length);
            for ($i = 0; $i < $length; $i++) {
                $slug .= $alphabet[ord($randomBytes[$i]) % $alphabetLength];
            }

            if ($this->isSlugAvailable($slug)) {
                return $slug;
            }
        }

        // Retry with increased length if collisions persist
        return $this->generateUniqueSlug($length + 1);
    }

    /**
     * Check if a given slug is available and not reserved.
     */
    public function isSlugAvailable(string $slug, ?int $ignoreId = null): bool
    {
        $reservedSlugs = config('linkscope.reserved_slugs', [
            'login', 'logout', 'dashboard', 'links', 'analytics', 'reports', 'settings', 'health', 'api', 'admin',
        ]);

        if (in_array(strtolower($slug), array_map('strtolower', $reservedSlugs), true)) {
            return false;
        }

        $query = Link::withTrashed()->where('slug', $slug);

        if ($ignoreId) {
            $query->where('id', '!=', $ignoreId);
        }

        return ! $query->exists();
    }

    /**
     * Retrieve paginated links with search, status filters, and sorting.
     */
    public function getFilteredLinks(array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        $query = Link::with(['tags', 'user'])->withCount('clicks');

        // Search by title, slug, or destination URL
        if (! empty($filters['search'])) {
            $search = trim($filters['search']);
            $query->where(function (Builder $q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('slug', 'like', "%{$search}%")
                    ->orWhere('original_url', 'like', "%{$search}%");
            });
        }

        // Filter by status
        if (! empty($filters['status'])) {
            $status = $filters['status'];
            if ($status === 'active') {
                $query->where('status', 'active')
                    ->where(fn ($q) => $q->whereNull('expires_at')->orWhere('expires_at', '>', now()));
            } elseif ($status === 'inactive') {
                $query->where('status', 'inactive');
            } elseif ($status === 'expired') {
                $query->whereNotNull('expires_at')->where('expires_at', '<=', now());
            } elseif ($status === 'protected') {
                $query->whereNotNull('password_hash');
            }
        }

        // Filter by tag
        if (! empty($filters['tag'])) {
            $tag = $filters['tag'];
            $query->whereHas('tags', function (Builder $q) use ($tag) {
                $q->where('name', $tag);
            });
        }

        // Sorting
        $sort = $filters['sort'] ?? 'newest';
        switch ($sort) {
            case 'oldest':
                $query->orderBy('created_at', 'asc');
                break;
            case 'clicks_desc':
                $query->orderBy('total_clicks', 'desc');
                break;
            case 'clicks_asc':
                $query->orderBy('total_clicks', 'asc');
                break;
            case 'title':
                $query->orderBy('title', 'asc');
                break;
            case 'newest':
            default:
                $query->orderBy('created_at', 'desc');
                break;
        }

        return $query->paginate($perPage)->withQueryString();
    }

    /**
     * Create a new link with tags and optional password hashing.
     */
    public function createLink(array $data, User $user): Link
    {
        return DB::transaction(function () use ($data, $user) {
            $slug = ! empty($data['slug']) ? trim($data['slug']) : $this->generateUniqueSlug();

            if (! $this->isSlugAvailable($slug)) {
                throw new RuntimeException("The slug '{$slug}' is reserved or already in use.");
            }

            $passwordHash = ! empty($data['password']) ? Hash::make($data['password']) : null;

            /** @var Link $link */
            $link = $user->links()->create([
                'title' => $data['title'],
                'original_url' => $data['original_url'],
                'slug' => $slug,
                'description' => $data['description'] ?? null,
                'status' => $data['status'] ?? 'active',
                'expires_at' => ! empty($data['expires_at']) ? $data['expires_at'] : null,
                'password_hash' => $passwordHash,
                'total_clicks' => 0,
            ]);

            if (isset($data['tags'])) {
                $this->syncTags($link, $data['tags']);
            }

            return $link;
        });
    }

    /**
     * Update an existing link.
     */
    public function updateLink(Link $link, array $data): Link
    {
        return DB::transaction(function () use ($link, $data) {
            $slug = ! empty($data['slug']) ? trim($data['slug']) : $link->slug;

            if ($slug !== $link->slug && ! $this->isSlugAvailable($slug, $link->id)) {
                throw new RuntimeException("The slug '{$slug}' is reserved or already in use.");
            }

            $attributes = [
                'title' => $data['title'],
                'original_url' => $data['original_url'],
                'slug' => $slug,
                'description' => $data['description'] ?? null,
                'status' => $data['status'] ?? $link->status,
                'expires_at' => ! empty($data['expires_at']) ? $data['expires_at'] : null,
            ];

            // Password handling
            if (! empty($data['password'])) {
                $attributes['password_hash'] = Hash::make($data['password']);
            } elseif (! empty($data['remove_password'])) {
                $attributes['password_hash'] = null;
            }

            $link->update($attributes);

            if (isset($data['tags'])) {
                $this->syncTags($link, $data['tags']);
            }

            return $link->fresh(['tags', 'user']);
        });
    }

    /**
     * Synchronize tags for a link from comma-separated string or array.
     */
    public function syncTags(Link $link, array|string|null $tagInput): void
    {
        if (is_string($tagInput)) {
            $tagNames = array_map('trim', explode(',', $tagInput));
        } elseif (is_array($tagInput)) {
            $tagNames = $tagInput;
        } else {
            $tagNames = [];
        }

        // Filter out empty entries and deduplicate
        $tagNames = array_values(array_unique(array_filter($tagNames, fn ($name) => ! empty($name))));

        $tagIds = [];
        foreach ($tagNames as $index => $name) {
            $color = $this->tagColors[$index % count($this->tagColors)];
            $tag = LinkTag::firstOrCreate(
                ['name' => $name],
                ['color' => $color]
            );
            $tagIds[] = $tag->id;
        }

        $link->tags()->sync($tagIds);
    }

    /**
     * Delete (soft-delete) a link.
     */
    public function deleteLink(Link $link): bool
    {
        return (bool) $link->delete();
    }
}
