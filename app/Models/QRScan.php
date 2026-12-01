<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class QRScan extends Model
{
    use HasFactory;

    protected $table = 'qr_scans';

    protected $fillable = [
        'qr_code_id',
        'scanned_at',
        'visitor_hash',
        'ip_hash',
        'device_category',
        'device_family',
        'browser',
        'os',
        'country_code',
        'region',
        'city',
        'referrer_domain',
        'is_unique',
    ];

    protected function casts(): array
    {
        return [
            'scanned_at' => 'datetime',
            'is_unique' => 'boolean',
        ];
    }

    public function qrCode(): BelongsTo
    {
        return $this->belongsTo(QRCode::class, 'qr_code_id');
    }
}
