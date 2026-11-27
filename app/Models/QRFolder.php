<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class QRFolder extends Model
{
    use HasFactory;

    protected $table = 'qr_folders';

    protected $fillable = [
        'parent_id',
        'name',
        'slug',
        'icon',
        'color',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (QRFolder $folder) {
            if (empty($folder->slug)) {
                $folder->slug = Str::slug($folder->name);
            }
        });
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(QRFolder::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(QRFolder::class, 'parent_id');
    }

    public function qrCodes(): HasMany
    {
        return $this->hasMany(QRCode::class, 'folder_id');
    }
}
