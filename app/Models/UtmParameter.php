<?php

namespace App\Models;

use Database\Factories\UtmParameterFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UtmParameter extends Model
{
    /** @use HasFactory<UtmParameterFactory> */
    use HasFactory;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'utm_parameters';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'click_id',
        'utm_source',
        'utm_medium',
        'utm_campaign',
        'utm_term',
        'utm_content',
    ];

    /**
     * Get the click that these UTM parameters belong to.
     */
    public function click(): BelongsTo
    {
        return $this->belongsTo(Click::class);
    }
}
