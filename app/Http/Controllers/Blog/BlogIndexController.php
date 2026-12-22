<?php

namespace App\Http\Controllers\Blog;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;

class BlogIndexController extends Controller
{
    public function __invoke(): View
    {
        $posts = [
            [
                'slug' => 'understanding-remarkable-coordinate-system',
                'label' => 'Explorable Explanation',
                'title' => 'Understanding the reMarkable coordinate system',
                'excerpt' => "reMarkable's coordinate system is a little different from what you're used to. In this interactive explorable explanation, we look at how the reMarkable coordinate system works, why the origin is in the horizontal center, and how it powers zooming, panning, and cross-device notebook scaling.",
                'author' => 'Laura Brekelmans',
                'date' => '2nd of August, 2026',
            ],
        ];

        return view('pages.blog.index', ['posts' => $posts]);
    }
}
