<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class QRCodeContent extends Model
{
    use HasFactory;

    protected $table = 'qr_code_contents';

    protected $fillable = [
        'qr_code_id',
        'type',
        'fields',
        'normalized_payload',
    ];

    protected function casts(): array
    {
        return [
            'fields' => 'array',
        ];
    }

    public function qrCode(): BelongsTo
    {
        return $this->belongsTo(QRCode::class, 'qr_code_id');
    }
}
