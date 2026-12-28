<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;
use Stephenjude\FilamentBlog\Models\Post;

/**
 * @extends Factory<Post>
 */
class PostFactory extends Factory
{
    protected $model = Post::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'title' => fake()->unique()->sentence(),
            'slug' => fn (array $attributes) => Str::slug($attributes['title']),
            'content' => fake()->paragraph(),
            'published_at' => now(),
            'blog_author_id' => AuthorFactory::new(),
            'blog_category_id' => CategoryFactory::new(),
        ];
    }

    public function draft(): static
    {
        return $this->state(['published_at' => null]);
    }
}
