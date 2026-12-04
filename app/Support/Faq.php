<?php

namespace App\Support;

use App\Models\FaqItem;

/**
 * Frequently asked questions per page, edited by the client in the admin
 * panel ("Tanya jawab") and rendered on the page and as FAQPage JSON-LD
 * from the same text.
 */
class Faq
{
    /**
     * @return list<array{q: string, a: string, id?: string, open?: bool}>
     */
    public static function for(string $page): array
    {
        return FaqItem::published()
            ->where('page', $page)
            ->get()
            ->map(fn (FaqItem $item): array => array_filter([
                'q' => $item->question,
                'a' => $item->answer,
                'id' => $item->anchor,
                // Shown open: browsers do not reliably expand a <details> on #fragment navigation.
                'open' => $item->anchor !== null,
            ]))
            ->all();
    }

    public static function home(): array
    {
        return static::for('home');
    }

    public static function legal(): array
    {
        return static::for('legal');
    }

    public static function haji(): array
    {
        return static::for('haji');
    }
}
