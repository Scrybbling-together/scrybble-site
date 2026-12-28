<?php

namespace Tests\Feature;

use App\Enums\BlogCategory;
use Database\Factories\CategoryFactory;
use Database\Factories\PostFactory;
use Illuminate\Database\Eloquent\Factories\Sequence;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NewsShowControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_unknown_news_post_returns_404()
    {
        $this->get('/news/does-not-exist')->assertNotFound();
    }

    public function test_draft_news_post_returns_404()
    {
        $news = CategoryFactory::new()->create(['name' => BlogCategory::News->value]);
        PostFactory::new()->draft()->for($news)->create(['slug' => 'draft-news']);

        $this->get('/news/draft-news')->assertNotFound();
    }

    public function test_post_in_another_category_returns_404()
    {
        $category = CategoryFactory::new()->create(['name' => 'Other']);
        PostFactory::new()->for($category)->create(['slug' => 'other-post']);

        $this->get('/news/other-post')->assertNotFound();
    }

    public function test_published_news_post_renders()
    {
        $news = CategoryFactory::new()->create(['name' => BlogCategory::News->value]);
        $post = PostFactory::new()->for($news)->create([
            'title' => 'Release notes',
            'slug' => 'release-notes',
        ]);

        $this->get('/news/release-notes')
            ->assertOk()
            ->assertViewIs('pages.news.show')
            ->assertViewHas('post', fn ($viewPost) => $viewPost->is($post))
            ->assertSee('Release notes');
    }

    public function test_related_posts_are_the_three_newest_other_posts_in_the_same_category()
    {
        $category = CategoryFactory::new()->create(['name' => BlogCategory::News->value]);

        PostFactory::new()->for($category)->create(['slug' => 'current']);

        PostFactory::new()
            ->for($category)
            ->count(4)
            ->sequence(fn (Sequence $sequence) => [
                'slug' => "related-{$sequence->index}",
                'published_at' => now()->subDays($sequence->index + 1),
            ])
            ->create();

        $this->get('/news/current')
            ->assertOk()
            ->assertViewHas('relatedPosts', fn ($related) => $related->pluck('slug')->all() === [
                'related-0', 'related-1', 'related-2',
            ]);
    }

    public function test_related_posts_exclude_drafts_and_other_categories()
    {
        [$category, $otherCategory] = CategoryFactory::new()
            ->sequence(['name' => BlogCategory::News->value], ['name' => 'Other'])
            ->createMany(2);

        PostFactory::new()
            ->sequence(
                ['slug' => 'current', 'blog_category_id' => $category],
                ['slug' => 'related', 'blog_category_id' => $category],
                ['slug' => 'draft', 'blog_category_id' => $category, 'published_at' => null],
                ['slug' => 'other-category', 'blog_category_id' => $otherCategory],
            )
            ->createMany(4);

        $this->get('/news/current')
            ->assertOk()
            ->assertViewHas('relatedPosts', fn ($related) => $related->pluck('slug')->all() === ['related']);
    }
}
