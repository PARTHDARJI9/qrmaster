<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SecureDocumentAccess extends Model
{
    public $timestamps = false;

    protected $table = 'secure_document_accesses';

    protected $fillable = [
        'secure_document_id',
        'sharing_session_id',
        'qr_token_id',
        'token_identifier',
        'accessed_at',
        'ip_hash',
        'country_code',
        'region',
        'city',
        'device_category',
        'os',
        'browser',
        'access_result',
        'details',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'accessed_at' => 'datetime',
            'created_at' => 'datetime',
        ];
    }

    public function document(): BelongsTo
    {
        return $this->belongsTo(SecureDocument::class, 'secure_document_id');
    }

    public function session(): BelongsTo
    {
        return $this->belongsTo(SecureSharingSession::class, 'sharing_session_id');
    }

    public function qrToken(): BelongsTo
    {
        return $this->belongsTo(SecureQRToken::class, 'qr_token_id');
    }
}
