<?php

namespace App\Http\Controllers;

use App\Models\Category;

class HomeCategoryController extends Controller
{
    public static function all(): array
    {
        return Category::query()
            ->active()
            ->featured()
            ->ordered()
            ->get()
            ->map(fn (Category $cat) => [
                'id' => $cat->id,
                'name' => $cat->name,
                'image' => $cat->image_url ?: '/assets/cat-1.webp',
                'href' => '/products?category='.rawurlencode($cat->name),
            ])
            ->values()
            ->all();
    }
}
