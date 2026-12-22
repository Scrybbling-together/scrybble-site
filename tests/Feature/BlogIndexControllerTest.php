<?php

namespace Tests\Feature;

use App\Services\BlogPosts;
use Tests\TestCase;

class BlogIndexControllerTest extends TestCase
{
    public function test_blog_index_loads()
    {
        $this->get('/blog')->assertOk()->assertViewIs('pages.blog.index');
    }

    public function test_blog_index_renders_the_posts_it_is_given()
    {
        $posts = [
            [
                'slug' => 'first-test-post',
                'label' => 'Test Label',
                'title' => 'First test post',
                'excerpt' => 'First test excerpt',
                'author' => 'Test Author',
                'date' => '1st of January, 2000',
            ],
            [
                'slug' => 'second-test-post',
                'label' => 'Other Label',
                'title' => 'Second test post',
                'excerpt' => 'Second test excerpt',
                'author' => 'Other Author',
                'date' => '2nd of February, 2001',
            ],
        ];

        $this->mock(BlogPosts::class)->shouldReceive('all')->once()->andReturn($posts);

        $this->get('/blog')
            ->assertOk()
            ->assertViewHas('posts', $posts)
            ->assertSeeInOrder(['First test post', 'Second test post'])
            ->assertSee(route('blog.show', 'first-test-post'))
            ->assertSee(route('blog.show', 'second-test-post'))
            ->assertSee('Test Author')
            ->assertSee('2nd of February, 2001');
    }
}
