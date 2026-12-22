<?php

namespace Tests\Feature;

use Tests\TestCase;

class BlogIndexControllerTest extends TestCase
{
    public function test_blog_index_loads()
    {
        $this->get('/blog')->assertOk()->assertViewIs('pages.blog.index');
    }
}
