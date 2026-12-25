<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CmsPage extends Model
{
    public const REQUIRED_SYSTEM_SLUGS = [
        'about-us',
        'privacy-policy',
        'terms-conditions',
        'refund-policy',
        'cancellation-policy',
        'delivery-policy',
        'subscription-terms',
        'grievance-redressal',
        'contact-us',
        'cookie-policy',
    ];

    protected $fillable = [
        'slug',
        'title',
        'content',
        'seo_title',
        'seo_description',
        'seo_meta',
        'is_published',
        'effective_at',
        'published_at',
        'is_system_page',
        'updated_by',
        'archived_at',
    ];

    protected function casts(): array
    {
        return [
            'is_published' => 'boolean',
            'is_system_page' => 'boolean',
            'seo_meta' => 'array',
            'effective_at' => 'date',
            'published_at' => 'datetime',
            'archived_at' => 'datetime',
        ];
    }

    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function scopePublished($query)
    {
        return $query->where('is_published', true)->whereNull('archived_at');
    }

    /**
     * Format lean API response payload for legal CMS pages.
     */
    public function toApiArray(bool $withContent = false): array
    {
        $payload = [
            'slug' => $this->slug,
            'title' => $this->title,
        ];

        if ($withContent) {
            $payload['content'] = $this->content;
            $payload['seo_title'] = $this->seo_title;
            $payload['seo_description'] = $this->seo_description;
        }

        $payload['effective_at'] = $this->effective_at?->toDateString();
        $payload['updated_at'] = $this->updated_at?->toIso8601String();

        return $payload;
    }
}
