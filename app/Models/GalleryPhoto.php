<?php

namespace App\Models;

use App\Support\ResponsiveImage;
use Database\Factories\GalleryPhotoFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * A photo from a past trip, uploaded by the client. The home page shows the
 * first four, "Galeri" all of them.
 */
#[Fillable([
    'image_path',
    'caption',
    'alt',
    'sort',
    'is_published',
])]
class GalleryPhoto extends Model
{
    /** @use HasFactory<GalleryPhotoFactory> */
    use HasFactory;

    /**
     * WebP widths made from every upload: grid thumbnails, larger grid, full view.
     */
    public const WIDTHS = [480, 960, 1600];

    protected function casts(): array
    {
        return [
            'is_published' => 'boolean',
            'sort' => 'integer',
            'width' => 'integer',
            'height' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        // New uploads go to the top of the gallery.
        static::creating(function (GalleryPhoto $photo) {
            if (! $photo->isDirty('sort')) {
                $photo->sort = (int) static::min('sort') - 1;
            }
        });

        static::saving(function (GalleryPhoto $photo) {
            if ($photo->isDirty('image_path') && $photo->image_path) {
                [$photo->width, $photo->height] = ResponsiveImage::generate($photo->image_path, self::WIDTHS) ?? [null, null];
            }
        });

        static::updated(function (GalleryPhoto $photo) {
            if ($photo->wasChanged('image_path')) {
                ResponsiveImage::delete($photo->getOriginal('image_path'), self::WIDTHS);
            }
        });

        static::deleted(fn (GalleryPhoto $photo) => ResponsiveImage::delete($photo->image_path, self::WIDTHS));
    }

    public function scopePublished(Builder $query): void
    {
        $query->where('is_published', true)->orderBy('sort')->orderByDesc('id');
    }

    public function url(int $width = 960): string
    {
        return ResponsiveImage::url($this->image_path, $width);
    }

    public function srcset(): string
    {
        return ResponsiveImage::srcset($this->image_path, self::WIDTHS, $this->width);
    }

    public function altText(): string
    {
        return $this->alt ?: ($this->caption ?: 'Dokumentasi jemaah '.config('site.brand'));
    }
}
