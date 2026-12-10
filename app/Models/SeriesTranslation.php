<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SeriesTranslation extends Model
{
    protected $fillable = [
        'series_id',
        'language_code',
        'title',
        'description',
    ];

    public function series(): BelongsTo
    {
        return $this->belongsTo(Series::class);
    }
}
