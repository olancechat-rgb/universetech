<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Post;
use App\Models\PostCategory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class PostAdminController extends Controller
{
    public function index(Request $request): View
    {
        $query = Post::query()->with(['category', 'author'])->latest('published_at');
        if ($request->query('category')) {
            $query->whereHas('category', fn ($q) => $q->where('slug', $request->query('category')));
        }

        return view('admin.posts', [
            'posts' => $query->paginate(15)->withQueryString(),
            'categories' => PostCategory::query()->orderBy('name')->get(),
        ]);
    }

    public function edit(Request $request, ?Post $post = null): View
    {
        $post ??= new Post(['is_published' => false]);

        return view('admin.post-form', [
            'post' => $post,
            'categories' => PostCategory::query()->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validated($request);
        $validated['slug'] = $this->slug($validated['title'], $validated['slug'] ?? null);
        $validated['user_id'] = auth('admin')->id();
        $validated['published_at'] = $validated['is_published'] ? ($validated['published_at'] ?? now()) : $validated['published_at'];

        $post = Post::query()->create($validated);

        return redirect()->route('admin.posts.edit', $post)->with('success', $post->title.' created.');
    }

    public function update(Request $request, Post $post): RedirectResponse
    {
        $validated = $this->validated($request);
        if ($validated['is_published'] && $post->published_at === null && ($validated['published_at'] ?? null) === null) {
            $validated['published_at'] = now();
        }

        $post->update($validated);

        return back()->with('success', $post->title.' saved.');
    }

    public function toggle(Post $post): RedirectResponse
    {
        $post->update([
            'is_published' => ! $post->is_published,
            'published_at' => $post->is_published ? $post->published_at : ($post->published_at ?? now()),
        ]);

        return back()->with('success', $post->title.' is now '.($post->is_published ? 'live' : 'draft').'.');
    }

    public function destroy(Post $post): RedirectResponse
    {
        $title = $post->title;
        $post->delete();

        return redirect()->route('admin.posts')->with('success', $title.' deleted.');
    }

    private function validated(Request $request): array
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:255', 'alpha_dash'],
            'post_category_id' => ['required', 'integer', 'exists:post_categories,id'],
            'excerpt' => ['nullable', 'string', 'max:500'],
            'body' => ['required', 'string', 'max:60000'],
            'is_published' => ['nullable', 'boolean'],
            'published_at' => ['nullable', 'date'],
        ]);
        $validated['is_published'] = $request->boolean('is_published');

        // The datetime-local field shows wall-clock time in the store timezone (Settings → Timezone).
        if (! empty($validated['published_at'])) {
            $validated['published_at'] = \App\Support\Clock::fromLocal($validated['published_at']);
        }

        return $validated;
    }

    private function slug(string $title, ?string $given): string
    {
        $base = Str::slug($given ?: $title) ?: 'post';
        $slug = $base;
        $i = 2;
        while (Post::query()->where('slug', $slug)->exists()) {
            $slug = $base.'-'.$i++;
        }

        return $slug;
    }
}
