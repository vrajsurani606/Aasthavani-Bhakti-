<?php

namespace App\Support;

use Illuminate\Support\Str;

class MediaUrl
{
    public static function resolve(?string $path, string $fallback = 'images/art/aarti-thali.jpg'): string
    {
        $brokenFragments = [
            'photo-1600100397608',
            'photo-1545063914',
            'photo-1561361066',
            'photo-1544717305',
            'photo-1573496359142',
            'photo-1507003211169',
            'photo-1500648767791',
            'photo-1534528741775',
            'photo-1472099645785',
            'photo-1506794778202',
            'photo-1519085360753',
            'photo-1522075469751',
        ];

        $raw = trim((string) $path);
        if ($raw === '' || Str::contains($raw, $brokenFragments)) {
            $raw = $fallback;
        }

        if (preg_match('#^https?://#i', $raw)) {
            return $raw;
        }

        return asset(ltrim($raw, '/'));
    }
}
