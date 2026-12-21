<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Popup;
use App\Support\Clock;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

/**
 * Phase 10 — marketing popups (Content Management → Popups).
 */
class PopupController extends Controller
{
    public function index(): View
    {
        return view('admin.popups', [
            'popups' => Popup::query()->orderBy('sort_order')->orderByDesc('id')->paginate(15),
        ]);
    }

    public function create(): View
    {
        return view('admin.popup-form', [
            'popup' => new Popup([
                'trigger_type' => 'delay',
                'trigger_value' => 3,
                'frequency' => 'once_session',
                'page_scope' => 'all',
                'sort_order' => 0,
                'is_active' => true,
            ]),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validated($request);
        $popup = Popup::query()->create($this->payload($request, $validated));

        return redirect()->route('admin.popups')->with('success', 'Popup "'.$popup->title.'" created.');
    }

    public function edit(Popup $popup): View
    {
        return view('admin.popup-form', ['popup' => $popup]);
    }

    public function update(Request $request, Popup $popup): RedirectResponse
    {
        $validated = $this->validated($request);
        $popup->update($this->payload($request, $validated, $popup));

        return redirect()->route('admin.popups')->with('success', 'Popup "'.$popup->title.'" saved.');
    }

    public function toggle(Popup $popup): RedirectResponse
    {
        $popup->update(['is_active' => ! $popup->is_active]);

        return back()->with('success', 'Popup "'.$popup->title.'" is now '.($popup->is_active ? 'active' : 'paused').'.');
    }

    public function destroy(Popup $popup): RedirectResponse
    {
        $title = $popup->title;
        if ($popup->image_path) {
            Storage::disk('public')->delete($popup->image_path);
        }
        $popup->delete();

        return back()->with('success', 'Popup "'.$title.'" deleted.');
    }

    private function validated(Request $request): array
    {
        $rules = [
            'title' => ['required', 'string', 'max:150'],
            'body' => ['nullable', 'string', 'max:5000'],
            'image' => ['nullable', 'file', 'image', 'mimes:jpg,jpeg,png,webp,gif', 'max:4096'],
            'button_text' => ['nullable', 'string', 'max:60'],
            'button_url' => ['nullable', 'string', 'max:500'],
            'trigger_type' => ['required', 'in:'.implode(',', array_keys(Popup::TRIGGERS))],
            'trigger_value' => ['nullable', 'integer', 'min:0', 'max:86400'],
            'frequency' => ['required', 'in:'.implode(',', array_keys(Popup::FREQUENCIES))],
            'page_scope' => ['required', 'in:'.implode(',', array_keys(Popup::SCOPES))],
            'page_paths' => ['nullable', 'string', 'max:2000'],
            'start_at' => ['nullable', 'date'],
            'end_at' => ['nullable', 'date'],
            'new_tab' => ['nullable', 'boolean'],
            'is_active' => ['nullable', 'boolean'],
            'remove_image' => ['nullable', 'boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
        ];
        if ($request->filled('start_at')) {
            $rules['end_at'][] = 'after_or_equal:start_at';
        }

        return $request->validate($rules, [
            'end_at.after_or_equal' => 'End date must be on or after the start date.',
            'image.max' => 'The popup image must be 4 MB or smaller.',
            'image.mimes' => 'The popup image must be a JPG, PNG, WebP or GIF file.',
            'image.image' => 'The uploaded file must be an image.',
        ]);
    }

    /** Normalise validated input into the column payload (timezone conversion + image handling). */
    private function payload(Request $request, array $validated, ?Popup $popup = null): array
    {
        $data = [
            'title' => $validated['title'],
            'body' => $validated['body'] ?? null,
            'button_text' => $validated['button_text'] ?? null,
            'button_url' => $validated['button_url'] ?? null,
            'new_tab' => $request->boolean('new_tab'),
            'trigger_type' => $validated['trigger_type'],
            'trigger_value' => (int) ($validated['trigger_value'] ?? 0),
            'frequency' => $validated['frequency'],
            'page_scope' => $validated['page_scope'],
            'page_paths' => $validated['page_scope'] === 'custom' ? ($validated['page_paths'] ?? null) : null,
            // datetime-local fields are wall-clock times in the store timezone → store UTC
            'start_at' => Clock::fromLocal($validated['start_at'] ?? null),
            'end_at' => Clock::fromLocal($validated['end_at'] ?? null),
            'sort_order' => (int) ($validated['sort_order'] ?? 0),
            'is_active' => $request->boolean('is_active'),
        ];

        if ($popup && $popup->image_path && ($request->boolean('remove_image') || $request->hasFile('image'))) {
            Storage::disk('public')->delete($popup->image_path);
            $data['image_path'] = null;
        }
        if ($request->hasFile('image')) {
            $data['image_path'] = $request->file('image')->store('popups', 'public');
        }

        return $data;
    }
}
