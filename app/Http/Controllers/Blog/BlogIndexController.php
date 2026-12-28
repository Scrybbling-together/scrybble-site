<?php

namespace App\Http\Controllers\Blog;

use App\Http\Controllers\Controller;
use App\Services\BlogPosts;
use Illuminate\Contracts\View\View;

class BlogIndexController extends Controller
{
    public function __invoke(BlogPosts $blogPosts): View
    {
        return view('pages.blog.index', ['posts' => $blogPosts->all()->sortByDesc('date')->values()]);
    }
}
