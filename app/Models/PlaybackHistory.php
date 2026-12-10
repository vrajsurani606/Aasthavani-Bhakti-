<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PlaybackHistory extends Model
{
    protected $table = 'playback_history';

    protected $fillable = [
        'user_id',
        'media_type',
        'media_id',
        'device_info',
        'ip_address',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
