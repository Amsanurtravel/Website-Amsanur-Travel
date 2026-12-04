<?php

namespace App\Support;

use App\Models\Setting;
use Illuminate\Support\Facades\Cache;
use Throwable;

/**
 * Contact details the client edits in the admin panel ("Pengaturan kontak").
 *
 * config/site.php keeps the defaults. Saved values replace them at boot, so
 * every page, the /wa link and the structured data use the same numbers.
 * Bank accounts and licence numbers stay in config/site.php on purpose: a
 * stolen admin login must not be able to change where pilgrims pay.
 */
class ContactSettings
{
    private const KEY = 'contact';

    private const CACHE_KEY = 'settings.contact';

    /**
     * Form field => config path.
     */
    public const FIELDS = [
        'whatsapp' => 'site.whatsapp',
        'whatsapp_message' => 'site.whatsapp_message',
        'phone' => 'site.phone',
        'email' => 'site.email',
        'office_phone' => 'site.office.phone',
        'street' => 'site.office.street',
        'locality' => 'site.office.locality',
        'region' => 'site.office.region',
        'postal_code' => 'site.office.postal_code',
        'reviews_url' => 'site.reviews_url',
    ];

    public const SOCIALS = ['Instagram', 'TikTok', 'Facebook', 'YouTube'];

    /**
     * Rows of config('site.office.hours'), by position.
     */
    public const HOURS = ['weekdays', 'saturday', 'sunday'];

    public static function apply(): void
    {
        try {
            $saved = Cache::rememberForever(self::CACHE_KEY, fn () => Setting::find(self::KEY)?->value ?? []);
        } catch (Throwable) {
            return; // Before the first migration.
        }

        if (! $saved) {
            return;
        }

        foreach (self::FIELDS as $field => $path) {
            if (array_key_exists($field, $saved)) {
                config([$path => $saved[$field]]);
            }
        }

        $office = config('site.office');
        $office['address'] = $office['street']
            ? implode(', ', array_filter([$office['street'], $office['locality'], trim($office['region'].' '.$office['postal_code'])]))
            : null;

        foreach (self::HOURS as $i => $row) {
            if (isset($office['hours'][$i]) && array_key_exists("{$row}_opens", $saved)) {
                $opens = $saved["{$row}_opens"] ?: null;
                $closes = $saved["{$row}_closes"] ?? null;
                $office['hours'][$i]['opens'] = $opens && $closes ? $opens : null;
                $office['hours'][$i]['closes'] = $opens && $closes ? $closes : null;
            }
        }

        config(['site.office' => $office]);

        if (array_key_exists('socials', $saved)) {
            config(['site.socials' => array_filter($saved['socials'])]);
        }
    }

    /**
     * Current values, for filling the form.
     */
    public static function current(): array
    {
        $state = [];

        foreach (self::FIELDS as $field => $path) {
            $state[$field] = config($path);
        }

        foreach (self::HOURS as $i => $row) {
            $state["{$row}_opens"] = config("site.office.hours.{$i}.opens");
            $state["{$row}_closes"] = config("site.office.hours.{$i}.closes");
        }

        $socials = config('site.socials');
        $state['socials'] = array_combine(self::SOCIALS, array_map(fn ($name) => $socials[$name] ?? null, self::SOCIALS));

        return $state;
    }

    public static function save(array $state): void
    {
        Setting::updateOrCreate(['key' => self::KEY], ['value' => $state]);
        Cache::forget(self::CACHE_KEY);
        self::apply();
    }

    public static function dayLabel(int $row): string
    {
        return config("site.office.hours.{$row}.days", '');
    }
}
