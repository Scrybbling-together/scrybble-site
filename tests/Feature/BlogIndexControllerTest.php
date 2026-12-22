<?php

namespace Tests\Feature;

use App\Services\BlogPosts;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class BlogIndexControllerTest extends TestCase
{
    public function test_blog_index_loads()
    {
        $this->get('/blog')->assertOk()->assertViewIs('pages.blog.index');
    }

    public function test_blog_index_renders_the_posts_it_is_given()
    {
        $posts = collect([
            [
                'slug' => 'first-test-post',
                'label' => 'Test Label',
                'title' => 'First test post',
                'excerpt' => 'First test excerpt',
                'author' => 'Test Author',
                'date' => Carbon::create(2000, 1, 1),
            ],
            [
                'slug' => 'second-test-post',
                'label' => 'Other Label',
                'title' => 'Second test post',
                'excerpt' => 'Second test excerpt',
                'author' => 'Other Author',
                'date' => Carbon::create(2001, 2, 2),
            ],
        ]);

        $this->mock(BlogPosts::class)->shouldReceive('all')->once()->andReturn($posts);

        $this->get('/blog')
            ->assertOk()
            ->assertViewHas('posts', $posts)
            ->assertSeeInOrder(['First test post', 'Second test post'])
            ->assertSee(route('blog.show', 'first-test-post'))
            ->assertSee(route('blog.show', 'second-test-post'))
            ->assertSee('Test Author')
            ->assertSee('February 2, 2001');
    }
}
