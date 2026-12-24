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

    protected $appends = [
        'public_url',
        'media_kind',
        'formatted_size',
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

    public function getPublicUrlAttribute(): string
    {
        $path = (string) $this->file_path;
        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
            return $path;
        }
        if ($this->storage_disk === 'local_public') {
            return asset(ltrim($path, '/'));
        }
        if (str_starts_with($path, 'storage/') || str_starts_with($path, '/storage/')) {
            return asset(ltrim($path, '/'));
        }

        return asset('storage/' . ltrim($path, '/'));
    }

    public function getMediaKindAttribute(): string
    {
        $metaKind = $this->metadata['media_kind'] ?? null;
        if (in_array($metaKind, ['image', 'video', 'audio'], true)) {
            return $metaKind;
        }

        $mime = strtolower((string) $this->mime_type);
        if (str_starts_with($mime, 'video/')) {
            return 'video';
        }
        if (str_starts_with($mime, 'audio/')) {
            return 'audio';
        }

        return 'image';
    }

    public function getFormattedSizeAttribute(): string
    {
        $bytes = (int) $this->file_size;
        if ($bytes <= 0) {
            return 'External';
        }
        if ($bytes >= 1048576) {
            return round($bytes / 1048576, 2) . ' MB';
        }
        if ($bytes >= 1024) {
            return round($bytes / 1024, 1) . ' KB';
        }

        return $bytes . ' B';
    }
}
