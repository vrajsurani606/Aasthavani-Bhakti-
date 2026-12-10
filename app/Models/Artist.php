<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Artist extends Model
{
    protected $fillable = [
        'name',
        'slug',
        'title',
        'bio',
        'avatar',
        'cover_image',
        'primary_deity',
        'language',
        'followers_count',
        'is_featured',
        'is_active',
        'display_order',
    ];

    protected function casts(): array
    {
        return [
            'followers_count' => 'integer',
            'is_featured' => 'boolean',
            'is_active' => 'boolean',
            'display_order' => 'integer',
        ];
    }

    public function audioTracks(): HasMany
    {
        return $this->hasMany(AudioTrack::class)->where('status', 'published')->orderByDesc('plays_count');
    }

    public function audioAlbums(): HasMany
    {
        return $this->hasMany(AudioAlbum::class)->where('status', 'published')->latest();
    }

    public function series(): HasMany
    {
        return $this->hasMany(Series::class)->where('status', 'published')->latest();
    }

    public function followers(): HasMany
    {
        return $this->hasMany(ArtistFollow::class);
    }
}
