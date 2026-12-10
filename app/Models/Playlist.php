<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Playlist extends Model
{
    protected $fillable = [
        'user_id',
        'title',
        'slug',
        'description',
        'cover_image',
        'deity_slug',
        'mood_tag',
        'is_public',
        'is_editorial',
        'is_featured',
        'display_order',
    ];

    protected function casts(): array
    {
        return [
            'is_public' => 'boolean',
            'is_editorial' => 'boolean',
            'is_featured' => 'boolean',
            'display_order' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function tracks(): BelongsToMany
    {
        return $this->belongsToMany(AudioTrack::class, 'playlist_items')
            ->withPivot('position')
            ->withTimestamps()
            ->orderBy('playlist_items.position');
    }
}
