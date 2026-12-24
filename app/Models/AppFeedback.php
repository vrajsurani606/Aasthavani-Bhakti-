<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AppFeedback extends Model
{
    protected $table = 'app_feedbacks';

    protected $fillable = [
        'user_id',
        'rating',
        'category',
        'message',
        'app_version',
        'platform',
        'ip_address',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
