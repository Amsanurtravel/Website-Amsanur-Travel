<?php

namespace App\Models;

use Database\Factories\FaqItemFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * A question and answer on one page, shown in the FAQ list and as FAQPage
 * structured data for Google.
 */
#[Fillable([
    'page',
    'question',
    'answer',
    'sort',
    'is_published',
])]
class FaqItem extends Model
{
    /** @use HasFactory<FaqItemFactory> */
    use HasFactory;

    public const PAGES = [
        'home' => 'Beranda',
        'haji' => 'Haji Khusus',
        'legal' => 'Legalitas',
    ];

    protected function casts(): array
    {
        return [
            'is_published' => 'boolean',
            'sort' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        // New questions go to the end of their page.
        static::creating(function (FaqItem $item) {
            if (! $item->isDirty('sort')) {
                $item->sort = (int) static::where('page', $item->page)->max('sort') + 1;
            }
        });

        // A question with an anchor is the target of links elsewhere ("Cek keaslian izin"):
        // it stays on its page and published, and cannot be deleted.
        static::saving(function (FaqItem $item) {
            if ($item->anchor && $item->exists) {
                $item->page = $item->getOriginal('page');
                $item->is_published = true;
            }
        });

        static::deleting(fn (FaqItem $item): bool => ! $item->anchor);
    }

    public function scopePublished(Builder $query): void
    {
        $query->where('is_published', true)->orderBy('sort')->orderBy('id');
    }

    public function pageLabel(): string
    {
        return self::PAGES[$this->page] ?? $this->page;
    }
}
