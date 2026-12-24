<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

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

    public function schedules(): HasMany
    {
        return $this->hasMany(LiveAartiSchedule::class)
            ->orderBy('display_order')
            ->orderBy('start_time')
            ->orderBy('id');
    }

    public function activeSubAarti(?Carbon $now = null): ?LiveAartiSchedule
    {
        $items = $this->relationLoaded('schedules')
            ? $this->schedules
            : $this->schedules()->get();

        foreach ($items as $item) {
            $item->setRelation('liveStream', $this);
            if ($item->isCurrentlyLive($now)) {
                return $item;
            }
        }

        return null;
    }

    /**
     * Live status reflects manual live flag (with stream URL) OR any active sub-aarti in its date/time window.
     */
    public function isCurrentlyLive(?Carbon $now = null): bool
    {
        if (!$this->is_active) {
            return false;
        }

        if ($this->is_live && filled($this->stream_url)) {
            return true;
        }

        return $this->activeSubAarti($now) !== null;
    }
}
