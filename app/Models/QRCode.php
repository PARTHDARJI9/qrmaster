<?php

namespace App\Models;

use Database\Factories\QRCodeFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class QRCode extends Model
{
    /** @use HasFactory<QRCodeFactory> */
    use HasFactory, SoftDeletes;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'qr_codes';

    /**
     * The model's default attribute values.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'mode' => 'static',
        'status' => 'active',
        'scan_count' => 0,
        'format' => 'svg',
        'is_favorite' => false,
        'file_path' => null,
    ];

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'link_id',
        'uuid',
        'public_id',
        'name',
        'type',
        'mode',
        'destination_url',
        'content_payload',
        'status',
        'scan_count',
        'scan_limit',
        'expires_at',
        'password_hash',
        'category_id',
        'folder_id',
        'design_id',
        'is_favorite',
        'file_path',
        'format',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password_hash',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'mode' => 'string',
            'status' => 'string',
            'scan_count' => 'integer',
            'scan_limit' => 'integer',
            'expires_at' => 'datetime',
            'is_favorite' => 'boolean',
        ];
    }

    /**
     * Auto-generate UUID and unique public redirect ID upon creation if not provided.
     */
    protected static function booted(): void
    {
        static::creating(function (QRCode $qrCode) {
            if (empty($qrCode->uuid)) {
                $qrCode->uuid = (string) Str::uuid();
            }

            if (empty($qrCode->public_id)) {
                $qrCode->public_id = self::generateUniquePublicId();
            }
        });
    }

    /**
     * Generate a collision-resistant, URL-safe short identifier.
     */
    public static function generateUniquePublicId(int $length = 8): string
    {
        do {
            // Unambiguous, URL-safe alphanumeric charset (excludes 0, O, I, l)
            $chars = '23456789abcdefghjkmnpqrstuvwxyzABCDEFGHJKMNPQRSTUVWXYZ';
            $publicId = '';
            $max = strlen($chars) - 1;
            for ($i = 0; $i < $length; $i++) {
                $publicId .= $chars[random_int(0, $max)];
            }
        } while (static::where('public_id', $publicId)->exists());

        return $publicId;
    }

    /*
    |--------------------------------------------------------------------------
    | Relationships
    |--------------------------------------------------------------------------
    */

    /**
     * Associated Link for legacy LinkScope redirection.
     */
    public function link(): BelongsTo
    {
        return $this->belongsTo(Link::class);
    }

    /**
     * Primary organizational Category.
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(QRCategory::class, 'category_id');
    }

    /**
     * Hierarchical folder assignment.
     */
    public function folder(): BelongsTo
    {
        return $this->belongsTo(QRFolder::class, 'folder_id');
    }

    /**
     * Custom visual design styling.
     */
    public function design(): BelongsTo
    {
        return $this->belongsTo(QRDesign::class, 'design_id');
    }

    /**
     * Structured typed content payload (vCard, Wi-Fi, UPI, etc.).
     */
    public function content(): HasOne
    {
        return $this->hasOne(QRCodeContent::class, 'qr_code_id');
    }

    /**
     * Multi-label tags.
     */
    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(QRTag::class, 'qr_code_tag', 'qr_code_id', 'tag_id');
    }

    /**
     * Privacy-preserving scan tracking events.
     */
    public function scans(): HasMany
    {
        return $this->hasMany(QRScan::class, 'qr_code_id');
    }

    /**
     * Audit log of destination changes.
     */
    public function redirectHistories(): HasMany
    {
        return $this->hasMany(QRRedirectHistory::class, 'qr_code_id');
    }

    /**
     * Hosted files attached to this QR code.
     */
    public function files(): HasMany
    {
        return $this->hasMany(UploadedFile::class, 'qr_code_id');
    }

    /*
    |--------------------------------------------------------------------------
    | Scopes
    |--------------------------------------------------------------------------
    */

    /**
     * Scope to active and accessible QR codes.
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', 'active')
            ->where(function (Builder $q) {
                $q->whereNull('expires_at')
                  ->orWhere('expires_at', '>', now());
            })
            ->where(function (Builder $q) {
                $q->whereNull('scan_limit')
                  ->orWhereColumn('scan_count', '<', 'scan_limit');
            });
    }

    /**
     * Scope to static QR codes.
     */
    public function scopeStatic(Builder $query): Builder
    {
        return $query->where('mode', 'static');
    }

    /**
     * Scope to dynamic redirectable QR codes.
     */
    public function scopeDynamic(Builder $query): Builder
    {
        return $query->where('mode', 'dynamic');
    }

    /**
     * Scope to starred favorites.
     */
    public function scopeFavorites(Builder $query): Builder
    {
        return $query->where('is_favorite', true);
    }

    /**
     * Filter by search term.
     */
    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        if (blank($term)) {
            return $query;
        }

        return $query->where(function (Builder $q) use ($term) {
            $q->where('name', 'like', "%{$term}%")
              ->orWhere('public_id', 'like', "%{$term}%")
              ->orWhere('destination_url', 'like', "%{$term}%")
              ->orWhere('content_payload', 'like', "%{$term}%");
        });
    }

    /*
    |--------------------------------------------------------------------------
    | Helper Methods & Accessors
    |--------------------------------------------------------------------------
    */

    public function isDynamic(): bool
    {
        return $this->mode === 'dynamic';
    }

    public function isStatic(): bool
    {
        return $this->mode === 'static';
    }

    public function isActive(): bool
    {
        if ($this->status !== 'active') {
            return false;
        }

        if ($this->isExpired()) {
            return false;
        }

        if ($this->isScanLimitReached()) {
            return false;
        }

        return true;
    }

    public function isExpired(): bool
    {
        return $this->expires_at !== null && $this->expires_at->isPast();
    }

    public function isScanLimitReached(): bool
    {
        return $this->scan_limit !== null && $this->scan_count >= $this->scan_limit;
    }

    public function hasPassword(): bool
    {
        return ! empty($this->password_hash);
    }

    public function verifyPassword(string $password): bool
    {
        return $this->hasPassword() && Hash::check($password, $this->password_hash);
    }

    public function setPassword(?string $password): self
    {
        $this->password_hash = (! empty($password)) ? Hash::make($password) : null;
        return $this;
    }

    /**
     * Get the public application redirect URL for dynamic QR codes.
     */
    public function getRedirectUrlAttribute(): string
    {
        $prefix = config('qrmaster.qr.redirect_prefix', 'r');

        // When handling a real web request, match the active host (supports both local 127.0.0.1 and live Render domain)
        if (! app()->runningInConsole() && request()->header('Host')) {
            $scheme = (request()->isSecure() || request()->header('X-Forwarded-Proto') === 'https') ? 'https' : request()->getScheme();
            return "{$scheme}://" . request()->getHttpHost() . "/{$prefix}/{$this->public_id}";
        }

        return url("/{$prefix}/{$this->public_id}");
    }

    public function getIsDynamicAttribute(): bool
    {
        return $this->isDynamic();
    }

    public function getShortUrlAttribute(): string
    {
        return $this->redirect_url;
    }

    public function getStaticPayloadAttribute(): string
    {
        return (string) ($this->content_payload ?? $this->destination_url ?? '');
    }

    /**
     * Determine the actual raw payload to be encoded into the QR matrix.
     */
    public function getTitleAttribute(): ?string
    {
        return $this->name;
    }

    public function getEffectivePayload(): string
    {
        if ($this->isDynamic()) {
            return $this->redirect_url;
        }

        return $this->content_payload ?? $this->destination_url ?? '';
    }
}
