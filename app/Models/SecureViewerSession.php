<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class SecureViewerSession extends Model
{
    public $timestamps = false;

    protected $table = 'secure_viewer_sessions';

    protected $fillable = [
        'viewer_uuid',
        'secure_document_id',
        'sharing_session_id',
        'qr_token_id',
        'session_token_hash',
        'visitor_ip_hash',
        'password_verified',
        'authorized_at',
        'expires_at',
        'revoked_at',
        'last_accessed_at',
        'created_at',
    ];

    protected $hidden = [
        'session_token_hash',
    ];

    protected function casts(): array
    {
        return [
            'password_verified' => 'boolean',
            'authorized_at' => 'datetime',
            'expires_at' => 'datetime',
            'revoked_at' => 'datetime',
            'last_accessed_at' => 'datetime',
            'created_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (SecureViewerSession $session) {
            if (empty($session->viewer_uuid)) {
                $session->viewer_uuid = (string) Str::uuid();
            }
            if (empty($session->authorized_at)) {
                $session->authorized_at = now();
            }
            if (empty($session->created_at)) {
                $session->created_at = now();
            }
        });
    }

    public function document(): BelongsTo
    {
        return $this->belongsTo(SecureDocument::class, 'secure_document_id');
    }

    public function sharingSession(): BelongsTo
    {
        return $this->belongsTo(SecureSharingSession::class, 'sharing_session_id');
    }

    public function qrToken(): BelongsTo
    {
        return $this->belongsTo(SecureQRToken::class, 'qr_token_id');
    }

    public function isValid(): bool
    {
        if ($this->revoked_at !== null) {
            return false;
        }
        if ($this->expires_at === null || $this->expires_at->isPast()) {
            return false;
        }
        $sharing = $this->sharingSession;
        $doc = $this->document;
        if (! $sharing || ! $doc || $sharing->status === 'revoked' || $sharing->revoked_at !== null || $doc->status === 'revoked') {
            return false;
        }
        if ($sharing->status !== 'active' || $doc->status !== 'active') {
            return false;
        }
        if ($sharing->expires_at !== null && $sharing->expires_at->isPast()) {
            return false;
        }

        return true;
    }
}
