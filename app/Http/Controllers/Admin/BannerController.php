<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Banner;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BannerController extends Controller
{
    public function index(): View
    {
        return view('admin.banners', [
            'banners' => Banner::query()->orderBy('position')->orderBy('sort_order')->paginate(15),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validated($request);
        unset($validated['is_active']);

        Banner::query()->create($validated + ['is_active' => true]);

        return back()->with('success', 'Banner "'.$validated['title'].'" created.');
    }

    public function update(Request $request, Banner $banner): RedirectResponse
    {
        $banner->update($this->validated($request));

        return back()->with('success', 'Banner "'.$banner->title.'" saved.');
    }

    public function toggle(Banner $banner): RedirectResponse
    {
        $banner->update(['is_active' => ! $banner->is_active]);

        return back()->with('success', 'Banner "'.$banner->title.'" is now '.($banner->is_active ? 'live' : 'paused').'.');
    }

    public function destroy(Banner $banner): RedirectResponse
    {
        $title = $banner->title;
        $banner->delete();

        return back()->with('success', 'Banner "'.$title.'" deleted.');
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'title' => ['required', 'string', 'max:100'],
            'subtitle' => ['nullable', 'string', 'max:160'],
            'link' => ['nullable', 'string', 'max:200'],
            'position' => ['required', 'in:hero,strip,sidebar'],
            'image_path' => ['nullable', 'string', 'max:200'],
            'tone' => ['nullable', 'string', 'max:30'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:999'],
            'is_active' => ['nullable', 'boolean'],
        ]);
    }
}
