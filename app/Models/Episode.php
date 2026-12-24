<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Episode extends Model
{
    protected $fillable = [
        'series_id',
        'media_type',
        'season_id',
        'episode_number',
        'title',
        'slug',
        'description',
        'thumbnail',
        'video_url',
        'video_source_type',
        'media_asset_id',
        'duration_seconds',
        'language',
        'deity_slug',
        'sub_type',
        'subtitle_tracks',
        'is_premium',
        'scheduled_at',
        'status',
        'display_order',
        'views_count',
    ];

    protected function casts(): array
    {
        return [
            'episode_number' => 'integer',
            'duration_seconds' => 'integer',
            'is_premium' => 'boolean',
            'display_order' => 'integer',
            'views_count' => 'integer',
            'subtitle_tracks' => 'array',
            'scheduled_at' => 'datetime',
        ];
    }

    public function series(): BelongsTo
    {
        return $this->belongsTo(Series::class);
    }

    public function season(): BelongsTo
    {
        return $this->belongsTo(Season::class);
    }

    public function mediaAsset(): BelongsTo
    {
        return $this->belongsTo(MediaAsset::class);
    }

    public function translations(): HasMany
    {
        return $this->hasMany(EpisodeTranslation::class);
    }

    public function getLocalizedTitle(string $lang = 'hi'): string
    {
        $translation = $this->translations->firstWhere('language_code', $lang);
        return $translation ? $translation->title : $this->title;
    }
}
