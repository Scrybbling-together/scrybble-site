<?php

namespace App\Http\Controllers\News;

use App\Enums\BlogCategory;
use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Stephenjude\FilamentBlog\Models\Post;

class NewsIndexController extends Controller
{
    public function __invoke(): View
    {
        $query = Post::with(['author', 'category'])
            ->published()
            ->whereHas('category', fn ($q) => $q->where('name', BlogCategory::News->value))
            ->orderBy('published_at', 'desc');

        $posts = $query->paginate(8);

        return view('pages.news.index', [
            'posts' => $posts,
        ]);
    }
}
