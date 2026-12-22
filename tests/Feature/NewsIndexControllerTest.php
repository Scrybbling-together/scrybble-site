<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Stephenjude\FilamentBlog\Models\Author;
use Stephenjude\FilamentBlog\Models\Category;
use Stephenjude\FilamentBlog\Models\Post;
use Tests\TestCase;

class NewsIndexControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_news_index_lists_only_published_posts_in_the_news_category()
    {
        $author = Author::create(['name' => 'Author', 'email' => 'author@example.com']);
        $news = Category::create(['name' => 'News', 'slug' => 'news']);
        $other = Category::create(['name' => 'Other', 'slug' => 'other']);

        $this->makePost($author, $news, 'published-news', published: true);
        $this->makePost($author, $news, 'draft-news', published: false);
        $this->makePost($author, $other, 'published-other', published: true);

        $this->get('/news')
            ->assertOk()
            ->assertViewIs('pages.news.index')
            ->assertViewHas('posts', fn ($posts) => $posts->pluck('slug')->all() === ['published-news']);
    }

    public function test_news_index_shows_the_eight_newest_posts_newest_first()
    {
        $author = Author::create(['name' => 'Author', 'email' => 'author@example.com']);
        $news = Category::create(['name' => 'News', 'slug' => 'news']);

        foreach (range(1, 9) as $daysAgo) {
            $this->makePost($author, $news, "post-{$daysAgo}", published: true, daysAgo: $daysAgo);
        }

        $this->get('/news')
            ->assertOk()
            ->assertViewHas('posts', fn ($posts) => $posts->pluck('slug')->all() === [
                'post-1', 'post-2', 'post-3', 'post-4', 'post-5', 'post-6', 'post-7', 'post-8',
            ]);
    }

    private function makePost(Author $author, Category $category, string $slug, bool $published, int $daysAgo = 0): Post
    {
        return Post::create([
            'title' => $slug,
            'slug' => $slug,
            'content' => 'Content',
            'published_at' => $published ? now()->subDays($daysAgo) : null,
            'blog_author_id' => $author->id,
            'blog_category_id' => $category->id,
        ]);
    }
}
