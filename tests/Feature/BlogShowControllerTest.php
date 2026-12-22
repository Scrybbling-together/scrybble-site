<?php

namespace Tests\Feature;

use Tests\TestCase;

class BlogShowControllerTest extends TestCase
{
    public function test_unknown_blog_post_returns_404()
    {
        $this->get('/blog/does-not-exist')->assertNotFound();
    }

    public function test_known_blog_post_renders()
    {
        $this->get('/blog/understanding-remarkable-coordinate-system')
            ->assertOk()
            ->assertViewIs('pages.blog.understanding-remarkable-coordinate-system');
    }
}
