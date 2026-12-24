<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AudioTrack extends Model
{
    protected $fillable = [
        'album_id',
        'category_id',
        'deity_slug',
        'sub_type',
        'title',
        'slug',
        'description',
        'audio_url',
        'media_asset_id',
        'thumbnail',
        'duration_seconds',
        'artist_narrator',
        'artist_id',
        'lyrics',
        'language',
        'is_premium',
        'is_trending',
        'display_order',
        'plays_count',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'duration_seconds' => 'integer',
            'is_premium' => 'boolean',
            'is_trending' => 'boolean',
            'display_order' => 'integer',
            'plays_count' => 'integer',
        ];
    }

    public function album(): BelongsTo
    {
        return $this->belongsTo(AudioAlbum::class, 'album_id');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function mediaAsset(): BelongsTo
    {
        return $this->belongsTo(MediaAsset::class);
    }

    public function artist(): BelongsTo
    {
        return $this->belongsTo(Artist::class);
    }
}
