<?php

namespace App\Models;

use Database\Factories\TestimonialFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

#[Fillable(['name', 'city', 'trip', 'quote', 'photo_path', 'rating', 'sort', 'is_published'])]
class Testimonial extends Model
{
    /** @use HasFactory<TestimonialFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_published' => 'boolean',
            'rating' => 'integer',
            'sort' => 'integer',
        ];
    }

    public function scopePublished(Builder $query): void
    {
        $query->where('is_published', true)->orderBy('sort')->latest('id');
    }

    /**
     * A replaced or removed photo is deleted from the public disk, so it is no
     * longer reachable by its old URL (for example after consent is withdrawn).
     */
    protected static function booted(): void
    {
        // Sample entries ("[Contoh] ...") only show the client what a testimonial looks like; they never go on the site.
        static::saving(function (Testimonial $testimonial) {
            if (Str::startsWith($testimonial->name, '[Contoh]')) {
                $testimonial->is_published = false;
            }
        });

        static::updated(function (Testimonial $testimonial) {
            $old = $testimonial->getOriginal('photo_path');

            if ($testimonial->wasChanged('photo_path') && filled($old)) {
                Storage::disk('public')->delete($old);
            }
        });

        static::deleted(function (Testimonial $testimonial) {
            if (filled($testimonial->photo_path)) {
                Storage::disk('public')->delete($testimonial->photo_path);
            }
        });
    }

    public function photoUrl(): ?string
    {
        return $this->photo_path ? Storage::disk('public')->url($this->photo_path) : null;
    }

    /**
     * Initials for the placeholder when there is no photo, skipping titles
     * such as "Hj." and "Bapak": "Hj. Siti Aminah" becomes "SA".
     */
    public function initials(): string
    {
        $titles = ['h', 'hj', 'dr', 'drs', 'ir', 'bapak', 'pak', 'ibu', 'bu'];

        return collect(preg_split('/\s+/', trim($this->name)))
            ->reject(fn (string $word) => in_array(Str::lower(rtrim($word, '.,')), $titles, true))
            ->take(2)
            ->map(fn (string $word) => Str::upper(Str::substr($word, 0, 1)))
            ->implode('');
    }
}
