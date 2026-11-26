<?php

namespace App\Models;

use Database\Factories\QRCodeFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class QRCode extends Model
{
    /** @use HasFactory<QRCodeFactory> */
    use HasFactory;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'qr_codes';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'link_id',
        'file_path',
        'format',
    ];

    /**
     * Get the link that this QR code belongs to.
     */
    public function link(): BelongsTo
    {
        return $this->belongsTo(Link::class);
    }
}
