<?php

namespace Database\Factories;

use App\Enums\Blog\BlogPostType;
use App\Models\BlogPost;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<BlogPost>
 */
class BlogPostFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $title = fake()->unique()->sentence(4);

        return [
            'user_id' => User::factory(),
            'type' => BlogPostType::ARTICLE,
            'title' => $title,
            'slug' => Str::slug($title),
            'excerpt' => fake()->sentence(),
            'body' => "## First\n\n".fake()->paragraph()."\n\n## Second\n\n".fake()->paragraph(),
            'published_at' => null,
        ];
    }

    public function live(): static
    {
        return $this->state(fn (array $attributes): array => [
            'published_at' => now()->subDay(),
        ]);
    }

    public function scheduled(): static
    {
        return $this->state(fn (array $attributes): array => [
            'published_at' => now()->addWeek(),
        ]);
    }

    public function release(string $version = '2026.12'): static
    {
        return $this->state(fn (array $attributes): array => [
            'type' => BlogPostType::RELEASE,
            'version' => $version,
        ]);
    }
}
