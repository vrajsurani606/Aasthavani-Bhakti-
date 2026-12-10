<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PlaybackProgress extends Model
{
    protected $table = 'playback_progress';

    protected $fillable = [
        'user_id',
        'media_type',
        'media_id',
        'position_seconds',
        'total_seconds',
        'is_completed',
    ];

    protected function casts(): array
    {
        return [
            'position_seconds' => 'integer',
            'total_seconds' => 'integer',
            'is_completed' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function episode(): BelongsTo
    {
        return $this->belongsTo(Episode::class, 'media_id');
    }

    public function audioTrack(): BelongsTo
    {
        return $this->belongsTo(AudioTrack::class, 'media_id');
    }
}
