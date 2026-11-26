<?php

namespace App\Models;

use Database\Factories\ClickFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Click extends Model
{
    /** @use HasFactory<ClickFactory> */
    use HasFactory;

    /**
     * Indicates if the model should be timestamped.
     * Click events record clicked_at instead of updated_at.
     *
     * @var bool
     */
    public $timestamps = false;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'link_id',
        'visitor_hash',
        'ip_hash',
        'country_code',
        'country_name',
        'region',
        'city',
        'device_type',
        'browser',
        'browser_version',
        'operating_system',
        'referrer_url',
        'referrer_domain',
        'is_bot',
        'clicked_at',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_bot' => 'boolean',
            'clicked_at' => 'datetime',
        ];
    }

    /**
     * Get the link that this click belongs to.
     */
    public function link(): BelongsTo
    {
        return $this->belongsTo(Link::class);
    }

    /**
     * Get the UTM parameters associated with this click.
     */
    public function utmParameter(): HasOne
    {
        return $this->hasOne(UtmParameter::class);
    }

    /**
     * Scope a query to only include human clicks.
     */
    public function scopeHuman(Builder $query): Builder
    {
        return $query->where('is_bot', false);
    }

    /**
     * Scope a query to only include bot clicks.
     */
    public function scopeBot(Builder $query): Builder
    {
        return $query->where('is_bot', true);
    }
}
