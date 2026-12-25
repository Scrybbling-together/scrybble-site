<?php

namespace App\Http\Controllers\News;

use App\Enums\BlogCategory;
use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Stephenjude\FilamentBlog\Models\Post;

class NewsShowController extends Controller
{
    public function __invoke(string $slug): View
    {
        $post = Post::with(['author', 'category'])
            ->where('slug', $slug)
            ->published()
            ->whereHas('category', fn ($q) => $q->where('name', BlogCategory::News->value))
            ->firstOrFail();

        // Get related posts (same category, excluding current post)
        $relatedPosts = Post::with(['author', 'category'])
            ->where('blog_category_id', $post->blog_category_id)
            ->where('id', '!=', $post->id)
            ->published()
            ->orderBy('published_at', 'desc')
            ->limit(3)
            ->get();

        return view('pages.news.show', [
            'post' => $post,
            'relatedPosts' => $relatedPosts,
        ]);
    }
}
