<?php

namespace App\Http\Controllers;

use App\Services\BlogPosts;
use Illuminate\Contracts\View\View;

class BlogController extends Controller
{
    public function show(string $slug, BlogPosts $blogPosts): View
    {
        $post = $blogPosts->all()->firstWhere('slug', $slug);

        abort_if($post === null, 404);

        return view($post->view);
    }
}
