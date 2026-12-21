<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Post;
use App\Models\PostCategory;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BlogController extends Controller
{
    public function index(Request $request): View
    {
        $category = $request->query('category');
        $query = Post::query()->live()->with(['category', 'author'])->latest('published_at');
        if ($category) {
            $query->whereHas('category', fn ($q) => $q->where('slug', $category));
        }

        return view('public.blog', [
            'posts' => $query->paginate(9)->withQueryString(),
            'categories' => PostCategory::query()->withCount('posts')->orderBy('name')->get(),
            'activeCategory' => $category,
        ]);
    }

    public function show(string $slug): View
    {
        $post = Post::query()->live()->with(['category', 'author'])->where('slug', $slug)->firstOrFail();
        $related = Post::query()->live()->where('id', '!=', $post->id)
            ->when($post->post_category_id, fn ($q) => $q->where('post_category_id', $post->post_category_id))
            ->latest('published_at')->limit(3)->get();

        return view('public.blog-post', [
            'post' => $post,
            'related' => $related,
            'title' => $post->title.' — Blog',
            'description' => $post->excerpt,
        ]);
    }
}
