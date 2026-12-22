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
}
