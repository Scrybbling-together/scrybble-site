<?php

namespace App\DataClasses;

use Illuminate\Support\Carbon;

final readonly class BlogPostDTO
{
    public function __construct(
        public string $slug,
        public string $view,
        public string $label,
        public string $title,
        public string $excerpt,
        public string $author,
        public Carbon $date,
    ) {}
}
