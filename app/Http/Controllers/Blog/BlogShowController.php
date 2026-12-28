<?php

namespace App\Http\Controllers\Blog;

use App\Http\Controllers\Controller;
use App\Services\BlogPosts;
use Illuminate\Contracts\View\View;

class BlogShowController extends Controller
{
    public function __invoke(string $slug, BlogPosts $blogPosts): View
    {
        $post = $blogPosts->all()->firstWhere('slug', $slug);

        abort_if($post === null, 404);

        return view($post->view);
    }
}
