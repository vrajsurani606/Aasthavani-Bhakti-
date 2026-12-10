<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MediaAsset extends Model
{
    protected $fillable = [
        'file_name',
        'storage_disk',
        'file_path',
        'mime_type',
        'file_size',
        'duration_seconds',
        'resolution',
        'is_encrypted',
        'access_type',
        'metadata',
    ];

    protected function casts(): array
    {
        return [
            'file_size' => 'integer',
            'duration_seconds' => 'integer',
            'is_encrypted' => 'boolean',
            'metadata' => 'array',
        ];
    }
}
