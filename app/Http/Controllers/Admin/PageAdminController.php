<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Page;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class PageAdminController extends Controller
{
    public function index(): View
    {
        return view('admin.pages', [
            'pages' => Page::query()->with('updatedBy')->orderBy('slug')->paginate(20),
        ]);
    }

    public function edit(Request $request, ?Page $page = null): View
    {
        $page ??= new Page(['is_published' => true]);

        return view('admin.page-form', ['page' => $page]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validated($request);
        $validated['slug'] = $this->slug($validated['title'], $validated['slug'] ?? null);
        $validated['updated_by'] = auth('admin')->id();

        $page = Page::query()->create($validated);

        return redirect()->route('admin.pages.edit', $page)->with('success', $page->title.' page created.');
    }

    public function update(Request $request, Page $page): RedirectResponse
    {
        $validated = $this->validated($request);
        $validated['updated_by'] = auth('admin')->id();

        $page->update($validated);

        return back()->with('success', $page->title.' saved — live on the storefront.');
    }

    public function toggle(Page $page): RedirectResponse
    {
        $page->update(['is_published' => ! $page->is_published]);

        return back()->with('success', $page->title.' is now '.($page->is_published ? 'published' : 'hidden').'.');
    }

    public function destroy(Page $page): RedirectResponse
    {
        $title = $page->title;
        $page->delete();

        return redirect()->route('admin.pages')->with('success', $title.' deleted.');
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:255', 'alpha_dash'],
            'body' => ['required', 'string', 'max:60000'],
            'is_published' => ['nullable', 'boolean'],
        ]);
    }

    private function slug(string $title, ?string $given): string
    {
        $base = Str::slug($given ?: $title) ?: 'page';
        $slug = $base;
        $i = 2;
        while (Page::query()->where('slug', $slug)->exists()) {
            $slug = $base.'-'.$i++;
        }

        return $slug;
    }
}
