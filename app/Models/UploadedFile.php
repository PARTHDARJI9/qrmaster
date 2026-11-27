<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class UploadedFile extends Model
{
    use HasFactory;

    protected $table = 'uploaded_files';

    protected $fillable = [
        'qr_code_id',
        'original_name',
        'storage_path',
        'disk',
        'mime_type',
        'file_size_bytes',
        'sha256_hash',
        'download_count',
    ];

    protected function casts(): array
    {
        return [
            'file_size_bytes' => 'integer',
            'download_count' => 'integer',
        ];
    }

    public function qrCode(): BelongsTo
    {
        return $this->belongsTo(QRCode::class, 'qr_code_id');
    }

    public function getUrlAttribute(): string
    {
        return Storage::disk($this->disk)->url($this->storage_path);
    }
}
