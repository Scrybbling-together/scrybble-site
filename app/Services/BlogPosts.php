<?php

namespace App\Services;

use App\DataClasses\BlogPostDTO;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class BlogPosts
{
    /**
     * @return Collection<int, BlogPostDTO>
     */
    public function all(): Collection
    {
        return collect([
            new BlogPostDTO(
                slug: 'understanding-remarkable-coordinate-system',
                view: 'pages.blog.understanding-remarkable-coordinate-system',
                label: 'Explorable Explanation',
                title: 'Understanding the reMarkable coordinate system',
                excerpt: "reMarkable's coordinate system is a little different from what you're used to. In this interactive explorable explanation, we look at how the reMarkable coordinate system works, why the origin is in the horizontal center, and how it powers zooming, panning, and cross-device notebook scaling.",
                author: 'Laura Brekelmans',
                date: Carbon::create(2026, 8, 2),
            ),
        ]);
    }
}
