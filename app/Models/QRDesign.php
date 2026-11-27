<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class QRDesign extends Model
{
    use HasFactory;

    protected $table = 'qr_designs';

    protected $fillable = [
        'qr_code_id',
        'foreground_color',
        'background_color',
        'transparent_bg',
        'gradient_type',
        'gradient_start',
        'gradient_end',
        'module_shape',
        'eye_shape',
        'eye_color',
        'logo_path',
        'logo_size_percent',
        'frame_type',
        'frame_text',
        'frame_color',
        'frame_bg_color',
        'frame_font',
        'error_correction',
        'margin',
    ];

    protected function casts(): array
    {
        return [
            'transparent_bg' => 'boolean',
            'logo_size_percent' => 'integer',
            'margin' => 'integer',
        ];
    }

    public function qrCode(): BelongsTo
    {
        return $this->belongsTo(QRCode::class, 'qr_code_id');
    }

    public function toDesignArray(): array
    {
        return [
            'foreground_color' => $this->foreground_color,
            'background_color' => $this->transparent_bg ? 'transparent' : $this->background_color,
            'transparent_bg' => $this->transparent_bg,
            'module_shape' => $this->module_shape,
            'eye_shape' => $this->eye_shape,
            'eye_color' => $this->eye_color ?? $this->foreground_color,
            'logo_path' => $this->logo_path,
            'logo_size_percent' => $this->logo_size_percent,
            'frame_type' => $this->frame_type,
            'frame_text' => $this->frame_text,
            'frame_color' => $this->frame_color,
            'frame_bg_color' => $this->frame_bg_color,
            'error_correction' => $this->error_correction,
            'margin' => $this->margin,
        ];
    }
}
