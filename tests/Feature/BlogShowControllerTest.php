<?php

namespace Tests\Feature;

use App\DataClasses\BlogPostDTO;
use App\Services\BlogPosts;
use Illuminate\Support\Carbon;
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

    public function test_blog_show_renders_the_view_of_the_post_it_is_given()
    {
        $this->mock(BlogPosts::class)->shouldReceive('all')->once()->andReturn(collect([
            new BlogPostDTO(
                slug: 'test-post',
                view: 'welcome',
                label: 'Label',
                title: 'Test post',
                excerpt: 'Excerpt',
                author: 'Author',
                date: Carbon::create(2000, 1, 1),
            ),
        ]));

        $this->get('/blog/test-post')->assertOk()->assertViewIs('welcome');
    }
}
