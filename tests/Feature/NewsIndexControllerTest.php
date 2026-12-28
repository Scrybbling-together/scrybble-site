<?php

namespace Tests\Feature;

use App\Enums\BlogCategory;
use Database\Factories\CategoryFactory;
use Database\Factories\PostFactory;
use Illuminate\Database\Eloquent\Factories\Sequence;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NewsIndexControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_news_index_lists_only_published_posts_in_the_news_category()
    {
        [$news, $other] = CategoryFactory::new()
            ->sequence(['name' => BlogCategory::News->value], ['name' => 'Other'])
            ->createMany(2);

        PostFactory::new()
            ->sequence(
                ['slug' => 'published-news', 'blog_category_id' => $news],
                ['slug' => 'draft-news', 'blog_category_id' => $news, 'published_at' => null],
                ['slug' => 'published-other', 'blog_category_id' => $other],
            )
            ->createMany(3);

        $this->get('/news')
            ->assertOk()
            ->assertViewIs('pages.news.index')
            ->assertViewHas('posts', fn ($posts) => $posts->pluck('slug')->all() === ['published-news']);
    }

    public function test_news_index_shows_the_eight_newest_posts_newest_first()
    {
        $news = CategoryFactory::new()->create(['name' => BlogCategory::News->value]);

        PostFactory::new()
            ->for($news, 'category')
            ->count(9)
            ->sequence(fn (Sequence $sequence) => [
                'slug' => "post-{$sequence->index}",
                'published_at' => now()->subDays($sequence->index),
            ])
            ->create();

        $this->get('/news')
            ->assertOk()
            ->assertViewHas('posts', fn ($posts) => $posts->pluck('slug')->all() === [
                'post-0', 'post-1', 'post-2', 'post-3', 'post-4', 'post-5', 'post-6', 'post-7',
            ]);
    }
}
