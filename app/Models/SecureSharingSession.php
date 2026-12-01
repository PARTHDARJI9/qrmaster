<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class SecureSharingSession extends Model
{
    protected $table = 'secure_sharing_sessions';

    protected $fillable = [
        'secure_document_id',
        'session_uuid',
        'status',
        'token_lifetime_seconds',
        'max_scans',
        'scans_used',
        'access_mode',
        'password_hash',
        'viewer_session_lifetime_seconds',
        'expires_at',
        'revoked_at',
        'last_rotated_at',
    ];

    protected $hidden = [
        'password_hash',
    ];

    protected function casts(): array
    {
        return [
            'token_lifetime_seconds' => 'integer',
            'max_scans' => 'integer',
            'scans_used' => 'integer',
            'viewer_session_lifetime_seconds' => 'integer',
            'expires_at' => 'datetime',
            'revoked_at' => 'datetime',
            'last_rotated_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (SecureSharingSession $session) {
            if (empty($session->session_uuid)) {
                $session->session_uuid = (string) Str::uuid();
            }
        });
    }

    public function document(): BelongsTo
    {
        return $this->belongsTo(SecureDocument::class, 'secure_document_id');
    }

    public function tokens(): HasMany
    {
        return $this->hasMany(SecureQRToken::class, 'sharing_session_id');
    }

    public function activeToken(): HasOne
    {
        return $this->hasOne(SecureQRToken::class, 'sharing_session_id')
            ->whereNull('revoked_at')
            ->where('expires_at', '>', now())
            ->latestOfMany('id');
    }

    public function viewerSessions(): HasMany
    {
        return $this->hasMany(SecureViewerSession::class, 'sharing_session_id');
    }

    public function accesses(): HasMany
    {
        return $this->hasMany(SecureDocumentAccess::class, 'sharing_session_id');
    }

    public function hasPassword(): bool
    {
        return ! empty($this->password_hash);
    }

    public function verifyPassword(string $plain): bool
    {
        return $this->hasPassword() && Hash::check($plain, (string) $this->password_hash);
    }

    public function isAccessible(): bool
    {
        if ($this->status !== 'active' || $this->revoked_at !== null) {
            return false;
        }
        if ($this->expires_at !== null && $this->expires_at->isPast()) {
            return false;
        }
        if ($this->max_scans !== null && $this->scans_used >= $this->max_scans) {
            return false;
        }

        return true;
    }
}
