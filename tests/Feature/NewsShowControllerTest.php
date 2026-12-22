<?php

namespace Tests\Feature;

use Database\Factories\PostFactory;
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
        PostFactory::new()->draft()->create(['slug' => 'draft-news']);

        $this->get('/news/draft-news')->assertNotFound();
    }

    public function test_published_news_post_renders()
    {
        $post = PostFactory::new()->create([
            'title' => 'Release notes',
            'slug' => 'release-notes',
        ]);

        $this->get('/news/release-notes')
            ->assertOk()
            ->assertViewIs('pages.news.show')
            ->assertViewHas('post', fn ($viewPost) => $viewPost->is($post))
            ->assertSee('Release notes');
    }
}
