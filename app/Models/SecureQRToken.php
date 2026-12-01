<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SecureQRToken extends Model
{
    public $timestamps = false;

    protected $table = 'secure_qr_tokens';

    protected $fillable = [
        'sharing_session_id',
        'token_hash',
        'token_identifier',
        'scans_count',
        'issued_at',
        'expires_at',
        'revoked_at',
        'created_at',
    ];

    protected $hidden = [
        'token_hash',
    ];

    protected function casts(): array
    {
        return [
            'scans_count' => 'integer',
            'issued_at' => 'datetime',
            'expires_at' => 'datetime',
            'revoked_at' => 'datetime',
            'created_at' => 'datetime',
        ];
    }

    public function session(): BelongsTo
    {
        return $this->belongsTo(SecureSharingSession::class, 'sharing_session_id');
    }

    public function accesses(): HasMany
    {
        return $this->hasMany(SecureDocumentAccess::class, 'qr_token_id');
    }

    public function isValid(): bool
    {
        if ($this->revoked_at !== null) {
            return false;
        }

        return $this->expires_at !== null && $this->expires_at->isFuture();
    }

    public function isExpired(): bool
    {
        return $this->expires_at === null || $this->expires_at->isPast();
    }
}
