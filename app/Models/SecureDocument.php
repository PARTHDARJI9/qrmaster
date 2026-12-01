<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class SecureDocument extends Model
{
    use SoftDeletes;

    protected $table = 'secure_documents';

    protected $fillable = [
        'user_id',
        'public_uuid',
        'title',
        'original_filename',
        'storage_identifier',
        'storage_disk',
        'storage_path',
        'mime_type',
        'extension',
        'file_size_bytes',
        'sha256_checksum',
        'source_type',
        'source_url_hash',
        'status',
        'uploaded_at',
    ];

    protected function casts(): array
    {
        return [
            'file_size_bytes' => 'integer',
            'uploaded_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (SecureDocument $doc) {
            if (empty($doc->public_uuid)) {
                $doc->public_uuid = (string) Str::uuid();
            }
            if (empty($doc->storage_identifier)) {
                $doc->storage_identifier = (string) Str::uuid();
            }
            if (empty($doc->uploaded_at)) {
                $doc->uploaded_at = now();
            }
        });
    }

    public function getRouteKeyName(): string
    {
        return 'public_uuid';
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function sessions(): HasMany
    {
        return $this->hasMany(SecureSharingSession::class, 'secure_document_id');
    }

    public function activeSession(): HasOne
    {
        return $this->hasOne(SecureSharingSession::class, 'secure_document_id')->latestOfMany('id');
    }

    public function accesses(): HasMany
    {
        return $this->hasMany(SecureDocumentAccess::class, 'secure_document_id');
    }

    public function viewerSessions(): HasMany
    {
        return $this->hasMany(SecureViewerSession::class, 'secure_document_id');
    }

    public function isImage(): bool
    {
        return str_starts_with(strtolower($this->mime_type), 'image/');
    }

    public function isPdf(): bool
    {
        return strtolower($this->mime_type) === 'application/pdf';
    }

    public function isInlinePreviewSupported(): bool
    {
        return in_array(strtolower($this->mime_type), [
            'image/jpeg',
            'image/png',
            'image/webp',
            'application/pdf',
            'text/plain',
            'text/csv',
        ], true);
    }

    public function humanFileSize(): string
    {
        $bytes = max(0, (int) $this->file_size_bytes);
        if ($bytes < 1024) {
            return $bytes . ' B';
        }
        if ($bytes < 1048576) {
            return round($bytes / 1024, 1) . ' KB';
        }

        return round($bytes / 1048576, 2) . ' MB';
    }
}
