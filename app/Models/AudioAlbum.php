<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AudioAlbum extends Model
{
    protected $fillable = [
        'title',
        'slug',
        'description',
        'thumbnail',
        'banner',
        'artist_narrator',
        'artist_id',
        'category_id',
        'deity_slug',
        'language',
        'release_year',
        'is_premium',
        'is_featured',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'is_premium' => 'boolean',
            'is_featured' => 'boolean',
            'release_year' => 'integer',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function artist(): BelongsTo
    {
        return $this->belongsTo(Artist::class);
    }

    public function tracks(): HasMany
    {
        return $this->hasMany(AudioTrack::class, 'album_id')->orderBy('display_order');
    }
}
