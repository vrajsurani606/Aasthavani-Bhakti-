<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LiveAartiSchedule extends Model
{
    protected $fillable = [
        'live_stream_id',
        'title',
        'stream_url',
        'thumbnail',
        'schedule_mode',
        'scheduled_date',
        'start_time',
        'end_time',
        'is_live_override',
        'is_active',
        'display_order',
    ];

    protected function casts(): array
    {
        return [
            'scheduled_date' => 'date',
            'is_live_override' => 'boolean',
            'is_active' => 'boolean',
            'display_order' => 'integer',
        ];
    }

    public function liveStream(): BelongsTo
    {
        return $this->belongsTo(LiveStream::class);
    }

    public function effectiveStreamUrl(): ?string
    {
        if (filled($this->stream_url)) {
            return $this->stream_url;
        }
        return $this->relationLoaded('liveStream')
            ? $this->liveStream?->stream_url
            : $this->liveStream()->value('stream_url');
    }

    public function isCurrentlyLive(?Carbon $now = null): bool
    {
        if (!$this->is_active) {
            return false;
        }

        if (!filled($this->effectiveStreamUrl())) {
            return false;
        }

        if ($this->is_live_override) {
            return true;
        }

        $nowIst = ($now ? $now->copy() : now())->timezone('Asia/Kolkata');

        if ($this->schedule_mode === 'one_time') {
            if (!$this->scheduled_date || $nowIst->toDateString() !== $this->scheduled_date->toDateString()) {
                return false;
            }
        }

        $start = $this->normalizeTime($this->start_time);
        $end = $this->normalizeTime($this->end_time);
        $current = $nowIst->format('H:i:s');

        if ($start <= $end) {
            return $current >= $start && $current <= $end;
        }

        // Overnight window (e.g. 23:30 to 00:30)
        return $current >= $start || $current <= $end;
    }

    public function isPast(?Carbon $now = null): bool
    {
        if ($this->isCurrentlyLive($now)) {
            return false;
        }

        $nowIst = ($now ? $now->copy() : now())->timezone('Asia/Kolkata');
        $start = $this->normalizeTime($this->start_time);
        $end = $this->normalizeTime($this->end_time);
        $current = $nowIst->format('H:i:s');

        if ($this->schedule_mode === 'one_time' && $this->scheduled_date) {
            if ($nowIst->toDateString() > $this->scheduled_date->toDateString()) {
                return true;
            }
            if ($nowIst->toDateString() === $this->scheduled_date->toDateString() && $start <= $end && $current > $end) {
                return true;
            }
            return false;
        }

        // Daily schedule: if today's time window has already ended, treat as Past for today
        return $start <= $end && $current > $end;
    }

    public function statusLabel(?Carbon $now = null): string
    {
        if ($this->isCurrentlyLive($now)) {
            return 'LIVE NOW';
        }

        if ($this->isPast($now)) {
            return 'Past';
        }

        return 'Upcoming';
    }

    public function timeLabel(): string
    {
        $startFmt = Carbon::createFromFormat('H:i:s', $this->normalizeTime($this->start_time))->format('h:i A');
        $endFmt = Carbon::createFromFormat('H:i:s', $this->normalizeTime($this->end_time))->format('h:i A');
        return $startFmt . ' – ' . $endFmt;
    }

    private function normalizeTime(string $time): string
    {
        $time = trim($time);
        if (strlen($time) === 5) {
            return $time . ':00';
        }
        return substr($time, 0, 8);
    }
}
