<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Series extends Model
{
    protected $fillable = [
        'title',
        'slug',
        'description',
        'thumbnail',
        'banner',
        'category_id',
        'deity_slug',
        'available_languages',
        'artist_narrator',
        'artist_id',
        'total_episodes',
        'content_type',
        'sub_type',
        'is_premium',
        'status',
        'is_featured',
        'is_trending',
        'published_at',
    ];

    protected function casts(): array
    {
        return [
            'available_languages' => 'array',
            'is_premium' => 'boolean',
            'is_featured' => 'boolean',
            'is_trending' => 'boolean',
            'total_episodes' => 'integer',
            'published_at' => 'datetime',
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

    public function seasons(): HasMany
    {
        return $this->hasMany(Season::class)->orderBy('season_number');
    }

    public function episodes(): HasMany
    {
        return $this->hasMany(Episode::class)->orderBy('episode_number');
    }

    public function translations(): HasMany
    {
        return $this->hasMany(SeriesTranslation::class);
    }

    public function getLocalizedTitle(string $lang = 'hi'): string
    {
        $translation = $this->translations->firstWhere('language_code', $lang);
        return $translation ? $translation->title : $this->title;
    }
}
