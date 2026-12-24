<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Ringtone extends Model
{
    protected $fillable = [
        'category_id',
        'tone_type',
        'title_en',
        'title_hi',
        'title_gu',
        'thumbnail_url',
        'audio_url',
        'duration_seconds',
        'is_popular',
        'is_premium',
        'plays_count',
        'sort_order',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'duration_seconds' => 'integer',
            'is_popular' => 'boolean',
            'is_premium' => 'boolean',
            'plays_count' => 'integer',
            'sort_order' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(RingtoneCategory::class, 'category_id');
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
