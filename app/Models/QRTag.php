<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Str;

class QRTag extends Model
{
    use HasFactory;

    protected $table = 'qr_tags';

    protected $fillable = [
        'name',
        'slug',
        'color',
    ];

    protected static function booted(): void
    {
        static::creating(function (QRTag $tag) {
            if (empty($tag->slug)) {
                $tag->slug = Str::slug($tag->name);
            }
        });
    }

    public function qrCodes(): BelongsToMany
    {
        return $this->belongsToMany(QRCode::class, 'qr_code_tag', 'tag_id', 'qr_code_id');
    }
}
