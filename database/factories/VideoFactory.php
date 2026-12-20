<?php

namespace Database\Factories;

use App\Models\Video;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Video>
 */
class VideoFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $title = fake()->sentence(4);

        return [
            'title' => $title,
            'slug' => Video::generateUniqueSlug($title),
            'description' => fake()->paragraph(),
            'video_path' => 'videos/'.Str::lower(Str::random(24)).'.mp4',
            'thumbnail_path' => null,
            'file_size' => fake()->numberBetween(1_048_576, 157_286_400),
            'views_count' => fake()->numberBetween(0, 5000),
        ];
    }
}
