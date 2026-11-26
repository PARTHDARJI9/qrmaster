<?php

namespace Database\Factories;

use App\Models\Link;
use App\Models\QRCode;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<QRCode>
 */
class QRCodeFactory extends Factory
{
    protected $model = QRCode::class;

    public function definition(): array
    {
        return [
            'link_id' => Link::factory(),
            'file_path' => 'qr_codes/' . fake()->uuid() . '.svg',
            'format' => 'svg',
        ];
    }
}
