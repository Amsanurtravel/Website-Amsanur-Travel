<?php

namespace App\Support;

use Illuminate\Support\Carbon;

/**
 * The short notice above the header on every page (Pengaturan > Pengumuman),
 * e.g. a promotion or "Kantor tutup 25 Desember". Optional start and end
 * times switch it on and off by themselves.
 */
class Announcement
{
    public const KEY = 'announcement';

    /**
     * @return array{text: string, link_url: ?string, link_label: ?string}|null
     */
    public static function current(): ?array
    {
        $saved = Settings::get(self::KEY);

        if (! ($saved['enabled'] ?? false) || blank($saved['text'] ?? null)) {
            return null;
        }

        $now = now();

        if (filled($saved['starts_at'] ?? null) && $now->lt(Carbon::parse($saved['starts_at'], config('app.timezone')))) {
            return null;
        }

        if (filled($saved['ends_at'] ?? null) && $now->gte(Carbon::parse($saved['ends_at'], config('app.timezone')))) {
            return null;
        }

        return [
            'text' => $saved['text'],
            'link_url' => $saved['link_url'] ?? null,
            'link_label' => filled($saved['link_url'] ?? null) ? (($saved['link_label'] ?? null) ?: 'Selengkapnya') : null,
        ];
    }
}
