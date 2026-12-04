<?php

namespace App\Support;

use App\Models\Setting;
use Illuminate\Support\Facades\Cache;
use Throwable;

/**
 * Values the client edits in the admin panel (contact, announcement, home
 * hero), cached together so a page costs one cache read.
 */
class Settings
{
    private const CACHE_KEY = 'settings';

    /**
     * @return array<string, mixed>
     */
    public static function get(string $key): array
    {
        try {
            $all = Cache::rememberForever(self::CACHE_KEY, fn (): array => Setting::pluck('value', 'key')->all());
        } catch (Throwable) {
            return []; // Before the first migration.
        }

        return is_array($all[$key] ?? null) ? $all[$key] : [];
    }

    /**
     * @param  array<string, mixed>  $value
     */
    public static function put(string $key, array $value): void
    {
        Setting::updateOrCreate(['key' => $key], ['value' => $value]);
        Cache::forget(self::CACHE_KEY);
    }
}
