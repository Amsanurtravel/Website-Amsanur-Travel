<?php

namespace App\Support;

/**
 * The text and background photos at the top of the home page (Pengaturan >
 * Beranda). Without photos the hero keeps its navy pattern.
 */
class HomeHero
{
    public const KEY = 'hero';

    /**
     * WebP widths made from every photo: phones, large phones and tablets, laptops and up.
     */
    public const WIDTHS = [800, 1280, 1920];

    public const MAX_SLIDES = 6;

    public const DEFAULT_EYEBROW = 'Umroh & Haji Khusus';

    public const DEFAULT_HEADING = 'Beribadah ke Tanah Suci dengan tenang bersama Amsa Nur';

    /**
     * What the home page shows. An emptied eyebrow stays empty; the heading
     * and the text below it fall back to the defaults.
     *
     * @return array{eyebrow: ?string, heading: string, subheading: string, slides: list<array{src: string, srcset: string}>}
     */
    public static function current(): array
    {
        $state = static::formState();

        return [
            'eyebrow' => $state['eyebrow'] ?: null,
            'heading' => $state['heading'] ?: self::DEFAULT_HEADING,
            'subheading' => $state['subheading'] ?: config('site.tagline'),
            'slides' => collect($state['slides'])
                ->map(fn (string $path): array => [
                    'src' => ResponsiveImage::url($path, 1280),
                    'srcset' => ResponsiveImage::srcset($path, self::WIDTHS),
                ])
                ->values()
                ->all(),
        ];
    }

    /**
     * The saved values, or the defaults, for the admin form.
     *
     * @return array{eyebrow: ?string, heading: ?string, subheading: ?string, slides: list<string>}
     */
    public static function formState(): array
    {
        $saved = Settings::get(self::KEY);

        return [
            'eyebrow' => array_key_exists('eyebrow', $saved) ? $saved['eyebrow'] : self::DEFAULT_EYEBROW,
            'heading' => $saved['heading'] ?? self::DEFAULT_HEADING,
            'subheading' => $saved['subheading'] ?? config('site.tagline'),
            'slides' => array_values(array_filter($saved['slides'] ?? [], 'is_string')),
        ];
    }

    /**
     * @param  array<string, mixed>  $state
     */
    public static function save(array $state): void
    {
        $before = static::formState()['slides'];
        $slides = array_values(array_filter((array) ($state['slides'] ?? []), 'filled'));

        foreach ($slides as $path) {
            ResponsiveImage::generate($path, self::WIDTHS);
        }

        // Photos taken out of the slideshow are deleted with their copies.
        foreach (array_diff($before, $slides) as $path) {
            ResponsiveImage::delete($path, self::WIDTHS);
        }

        Settings::put(self::KEY, [
            'eyebrow' => $state['eyebrow'] ?? null,
            'heading' => $state['heading'] ?? null,
            'subheading' => $state['subheading'] ?? null,
            'slides' => $slides,
        ]);
    }
}
