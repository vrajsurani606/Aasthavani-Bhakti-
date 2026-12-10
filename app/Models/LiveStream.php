<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LiveStream extends Model
{
    protected $fillable = [
        'temple_name',
        'slug',
        'title',
        'location',
        'deity_slug',
        'description',
        'thumbnail',
        'stream_url',
        'stream_type',
        'aarti_time',
        'schedule_label',
        'next_aarti_at',
        'is_live',
        'viewers_count',
        'display_order',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'next_aarti_at' => 'datetime',
            'is_live' => 'boolean',
            'is_active' => 'boolean',
            'viewers_count' => 'integer',
            'display_order' => 'integer',
        ];
    }

    /**
     * Live status must always reflect actual backend stream availability.
     */
    public function isCurrentlyLive(): bool
    {
        return $this->is_active && $this->is_live && filled($this->stream_url);
    }
}
