<?php

namespace App\Models;

use Database\Factories\LinkTagFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class LinkTag extends Model
{
    /** @use HasFactory<LinkTagFactory> */
    use HasFactory;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'link_tags';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'color',
    ];

    /**
     * Get the links associated with this tag.
     */
    public function links(): BelongsToMany
    {
        return $this->belongsToMany(Link::class, 'link_tag_pivot', 'tag_id', 'link_id')
            ->withTimestamps();
    }
}
