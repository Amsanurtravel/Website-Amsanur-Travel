<?php

namespace Database\Factories;

use App\Models\GalleryPhoto;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<GalleryPhoto>
 */
class GalleryPhotoFactory extends Factory
{
    public function definition(): array
    {
        return [
            'image_path' => 'gallery/'.fake()->unique()->slug(2).'.jpg',
            'caption' => fake()->sentence(4),
            'is_published' => true,
        ];
    }
}
