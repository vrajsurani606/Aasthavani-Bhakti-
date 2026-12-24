<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RingtoneCategory extends Model
{
    protected $fillable = [
        'slug',
        'name_en',
        'name_hi',
        'name_gu',
        'thumbnail_url',
        'sort_order',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function ringtones(): HasMany
    {
        return $this->hasMany(Ringtone::class, 'category_id');
    }

    public function localizedName(string $lang = 'en'): string
    {
        return match ($lang) {
            'hi' => $this->name_hi ?: $this->name_en,
            'gu' => $this->name_gu ?: $this->name_en,
            default => $this->name_en,
        };
    }
}
