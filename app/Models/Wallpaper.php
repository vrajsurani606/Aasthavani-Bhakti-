<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Wallpaper extends Model
{
    protected $fillable = [
        'category_id',
        'title_en',
        'title_hi',
        'title_gu',
        'media_type',
        'thumbnail_url',
        'full_image_url',
        'video_url',
        'duration_seconds',
        'is_todays_special',
        'is_premium',
        'downloads_count',
        'sort_order',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'duration_seconds' => 'integer',
            'is_todays_special' => 'boolean',
            'is_premium' => 'boolean',
            'downloads_count' => 'integer',
            'sort_order' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(WallpaperCategory::class, 'category_id');
    }

    public function localizedTitle(string $lang = 'en'): string
    {
        return match ($lang) {
            'hi' => $this->title_hi ?: $this->title_en,
            'gu' => $this->title_gu ?: $this->title_en,
            default => $this->title_en,
        };
    }
}
