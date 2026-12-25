<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AppSetting extends Model
{
    protected $fillable = [
        'key',
        'value',
        'group',
    ];

    public static function get(string $key, mixed $default = null): mixed
    {
        $setting = static::where('key', $key)->first();

        return $setting ? $setting->value : $default;
    }

    public static function set(string $key, mixed $value, string $group = 'general'): void
    {
        static::updateOrCreate(
            ['key' => $key],
            ['value' => is_array($value) ? json_encode($value) : $value, 'group' => $group]
        );
    }

    /**
     * Return dynamic company & Grievance Officer identity settings in a single query.
     */
    public static function legalIdentity(): array
    {
        $keys = [
            'platform_name',
            'company_legal_name',
            'registered_office_address',
            'support_email',
            'contact_email',
            'support_phone',
            'grievance_officer_name',
            'grievance_officer_designation',
            'grievance_review_officer',
            'grievance_email',
            'grievance_phone',
            'grievance_working_days',
            'grievance_working_hours',
            'business_timezone',
        ];

        $stored = static::whereIn('key', $keys)->pluck('value', 'key');

        return [
            'platform_name' => $stored['platform_name'] ?? 'Aasthavani',
            'company_legal_name' => $stored['company_legal_name'] ?? 'PARTH INFOTECH',
            'registered_office_address' => $stored['registered_office_address'] ?? null,
            'support_email' => ($stored['support_email'] ?? null) ?: ($stored['contact_email'] ?? null),
            'support_phone' => $stored['support_phone'] ?? null,
            'grievance_officer_name' => $stored['grievance_officer_name'] ?? 'Parthkumar Joshi',
            'grievance_officer_designation' => $stored['grievance_officer_designation'] ?? 'Grievance Officer',
            'grievance_review_officer' => $stored['grievance_review_officer'] ?? 'Parthkumar Joshi',
            'grievance_email' => $stored['grievance_email'] ?? 'grievance@aasthavani.com',
            'grievance_phone' => $stored['grievance_phone'] ?? '9909828644',
            'grievance_working_days' => $stored['grievance_working_days'] ?? 'Monday – Saturday',
            'grievance_working_hours' => $stored['grievance_working_hours'] ?? '9:00 AM to 6:00 PM',
            'business_timezone' => $stored['business_timezone'] ?? 'Asia/Kolkata',
        ];
    }
}
