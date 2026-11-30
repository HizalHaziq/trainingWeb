<?php

namespace App\Models;

class SiteSetting extends DomainModel
{
    protected $fillable = ['key', 'value', 'group'];

    protected function casts(): array
    {
        return [
            'value' => 'array',
        ];
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        $setting = static::where('key', $key)->first();

        return $setting ? $setting->value : $default;
    }

    public static function set(string $key, mixed $value, string $group = 'company'): self
    {
        return static::updateOrCreate(
            ['key' => $key],
            ['value' => $value, 'group' => $group]
        );
    }

    /**
     * @return array<string, mixed>
     */
    public static function getCompanySettings(): array
    {
        $defaults = [
            'company.name' => 'MIROS Training Portal',
            'company.about' => 'MIROS Training Portal provides structured professional learning programmes, transparent schedules and participant registration services.',
            'company.email' => '',
            'company.phone' => '',
            'company.location' => '',
            'company.footer' => 'Practical learning. Clear choices. Explore workplace training designed around the skills that help teams move forward.',
            'company.logo' => null,
            'company.social_links' => [],
            'company.registration_instructions' => 'Complete the registration form, review participant details, and submit. For company-sponsored training, administrative verification will be performed prior to invoice issuance.',
            'company.contact_info' => '',
        ];

        $stored = static::where('group', 'company')->pluck('value', 'key')->all();

        return array_merge($defaults, $stored);
    }
}
