<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Banner;
use App\Services\Media\BannerImageService;
use App\Support\Clock;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Throwable;

/**
 * Banner manager (Phase 23) — home hero slider slides, the two stacked side cards next to
 * the slider, and the offers-page strip. Every banner is either:
 *   text — badge + headline + subtitle + CTA rendered over a gradient tone (+ optional SVG art)
 *   image — a full uploaded picture (JPG/PNG/WebP, re-encoded by BannerImageService)
 */
class BannerController extends Controller
{
    public function __construct(private readonly BannerImageService $images) {}

    public function index(Request $request): View
    {
        $all = Banner::query()->orderBy('sort_order')->orderBy('id')->get();
        $byPosition = $all->groupBy('position');

        $editing = $request->filled('edit') ? $all->firstWhere('id', (int) $request->input('edit')) : null;

        $defaultPosition = $request->query('new');
        if (! is_string($defaultPosition) || ! isset(Banner::POSITIONS[$defaultPosition])) {
            $defaultPosition = Banner::POSITION_HERO_MAIN;
        }
        $formPosition = (string) old('position', $editing?->position ?? $defaultPosition);
        if (! isset(Banner::POSITIONS[$formPosition])) {
            $formPosition = Banner::POSITION_HERO_MAIN;
        }

        $slides = ($byPosition[Banner::POSITION_HERO_MAIN] ?? collect())->values();

        return view('admin.banners', [
            'heroSlides' => $slides,
            'sideCards' => ($byPosition[Banner::POSITION_HERO_SIDE] ?? collect())->values(),
            'stripBanners' => ($byPosition[Banner::POSITION_STRIP] ?? collect())->values(),
            'editing' => $editing,
            'formPosition' => $formPosition,
            'stats' => [
                'slides' => $slides->count(),
                'slides_live' => $slides->filter(fn (Banner $b) => $b->statusKey() === 'live')->count(),
                'side' => ($byPosition[Banner::POSITION_HERO_SIDE] ?? collect())->count(),
                'not_live' => $all->filter(fn (Banner $b) => $b->statusKey() !== 'live')->count(),
            ],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->payload($request);

        if ($data['mode'] === Banner::MODE_IMAGE) {
            if (! $request->hasFile('image')) {
                return back()->withInput()->with('error', 'Upload a banner image — or switch the banner type to “Text-generated banner”.');
            }
            try {
                $data['image_path'] = $this->images->store($request->file('image'));
            } catch (Throwable $e) {
                return back()->withInput()->with('error', $e->getMessage());
            }
        }

        $data['sort_order'] = $this->nextSort($data['position']);

        $banner = Banner::query()->create($data);

        ActivityLog::log('banners.created', auth('admin')->id(), [
            'banner_id' => $banner->id, 'position' => $banner->position, 'mode' => $banner->mode,
        ], $request->ip());

        return redirect()->to(route('admin.banners').'#'.$banner->position)
            ->with('success', 'Banner “'.$banner->title.'” added to '.Banner::POSITIONS[$banner->position]['label'].'.');
    }

    public function update(Request $request, Banner $banner): RedirectResponse
    {
        $data = $this->payload($request);
        $oldImage = $banner->image_path;
        $newImage = null;
        $deleteOld = false;

        if ($data['mode'] === Banner::MODE_IMAGE) {
            if ($request->hasFile('image')) {
                try {
                    $newImage = $this->images->store($request->file('image'));
                } catch (Throwable $e) {
                    return back()->withInput()->with('error', $e->getMessage());
                }
                $data['image_path'] = $newImage;
                $data['image_alt'] = $data['image_alt'] ?? $banner->image_alt;
            } elseif ($request->boolean('remove_image')) {
                return back()->withInput()->with('error', 'An image banner needs a picture — upload a new image or switch the banner type to “Text-generated banner”.');
            } elseif (! $oldImage || BannerImageService::url($oldImage) === null) {
                return back()->withInput()->with('error', 'Upload a banner image — or switch the banner type to “Text-generated banner”.');
            }
        } elseif ($request->boolean('remove_image')) {
            // Text banner: the previously uploaded file is kept on disk (so switching back is easy)
            // unless the admin explicitly ticked “remove image”.
            $data['image_path'] = null;
            $data['image_alt'] = null;
            $deleteOld = true;
        }

        $banner->update($data);

        if ($deleteOld) {
            $this->images->delete($oldImage);
        } elseif ($newImage !== null && $oldImage && $oldImage !== $newImage) {
            $this->images->delete($oldImage);
        }

        ActivityLog::log('banners.updated', auth('admin')->id(), [
            'banner_id' => $banner->id, 'position' => $banner->position, 'mode' => $banner->mode,
        ], $request->ip());

        return redirect()->to(route('admin.banners').'#'.$banner->position)
            ->with('success', 'Banner “'.$banner->title.'” saved.');
    }

    public function toggle(Banner $banner): RedirectResponse
    {
        $banner->update(['is_active' => ! $banner->is_active]);

        return back()->with('success', 'Banner “'.$banner->title.'” is now '.($banner->is_active ? 'live' : 'hidden').'.');
    }

    /** Move a banner one step up/down inside its own position (sort_order is normalised 0..n). */
    public function move(Request $request, Banner $banner, string $direction): RedirectResponse
    {
        if (! in_array($direction, ['up', 'down'], true)) {
            return back()->with('error', 'Unknown reorder direction.');
        }

        DB::transaction(function () use ($banner, $direction) {
            $siblings = Banner::query()
                ->where('position', $banner->position)
                ->orderBy('sort_order')->orderBy('id')
                ->lockForUpdate()->get()->values();

            $index = $siblings->search(fn (Banner $b) => $b->id === $banner->id);
            if ($index === false) {
                return;
            }
            $swap = $direction === 'up' ? $index - 1 : $index + 1;
            if ($swap < 0 || $swap >= $siblings->count()) {
                return;
            }

            $list = $siblings->all();
            [$list[$index], $list[$swap]] = [$list[$swap], $list[$index]];

            foreach ($list as $i => $row) {
                if ((int) $row->sort_order !== $i) {
                    $row->forceFill(['sort_order' => $i])->save();
                }
            }
        });

        ActivityLog::log('banners.reordered', auth('admin')->id(), [
            'banner_id' => $banner->id, 'position' => $banner->position, 'direction' => $direction,
        ], $request->ip());

        return redirect()->to(route('admin.banners').'#'.$banner->position)
            ->with('success', 'Order updated — the storefront follows this order.');
    }

    public function destroy(Request $request, Banner $banner): RedirectResponse
    {
        $title = $banner->title;
        $image = $banner->image_path;
        $position = $banner->position;

        $banner->delete();
        $this->images->delete($image);
        $this->normaliseSort($position);

        ActivityLog::log('banners.deleted', auth('admin')->id(), [
            'banner_id' => $banner->id, 'position' => $position, 'title' => $title,
        ], $request->ip());

        return back()->with('success', 'Banner “'.$title.'” deleted.');
    }

    // ------------------------------------------------------------------ helpers

    /**
     * Validate the request and return a clean attributes array for Banner.
     *
     * @return array<string, mixed>
     */
    private function payload(Request $request): array
    {
        $validated = $request->validate([
            'position' => ['required', Rule::in(array_keys(Banner::POSITIONS))],
            'mode' => ['required', Rule::in(array_keys(Banner::MODES))],
            'title' => ['nullable', 'string', 'max:100', 'required_if:mode,'.Banner::MODE_TEXT],
            'subtitle' => ['nullable', 'string', 'max:160'],
            'badge' => ['nullable', 'string', 'max:60'],
            'cta_label' => ['nullable', 'string', 'max:60'],
            'link' => ['nullable', 'string', 'max:200'],
            'tone' => ['nullable', Rule::in(array_keys(Banner::TONES))],
            'art' => ['nullable', Rule::in(array_keys(Banner::ARTS))],
            'image' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'image_alt' => ['nullable', 'string', 'max:150'],
            'starts_at' => ['nullable', 'date'],
            'expires_at' => ['nullable', 'date'],
            'is_active' => ['nullable', 'boolean'],
            'remove_image' => ['nullable', 'boolean'],
        ], [
            'title.required_if' => 'Give the banner a headline — or switch the banner type to “Uploaded image banner”.',
            'image.mimes' => 'The banner image must be a JPG, PNG or WebP file.',
            'image.max' => 'The banner image may not be larger than 4 MB.',
            'position.in' => 'Pick a valid banner position.',
            'mode.in' => 'Pick a valid banner type.',
        ]);

        $startsAt = $request->filled('starts_at') ? Clock::startOfLocalDay((string) $request->input('starts_at')) : null;
        $expiresAt = $request->filled('expires_at') ? Clock::endOfLocalDay((string) $request->input('expires_at')) : null;
        if ($startsAt && $expiresAt && $expiresAt->lt($startsAt)) {
            throw ValidationException::withMessages(['expires_at' => 'The end date must be the same day or after the start date.']);
        }

        $mode = $validated['mode'];
        $title = trim((string) ($validated['title'] ?? ''));
        $tone = $validated['tone'] ?? null;
        $art = $validated['art'] ?? null;

        if ($mode === Banner::MODE_IMAGE) {
            if ($title === '') {
                $title = trim((string) ($validated['image_alt'] ?? '')) ?: 'Banner slide';
            }
            // Art / CTA / badge are text-banner only.
            $validated['tone'] = null;
            $validated['art'] = null;
            $validated['badge'] = null;
            $validated['cta_label'] = null;
            $validated['subtitle'] = null;
        } else {
            $validated['tone'] = $tone && isset(Banner::TONES[$tone]) ? $tone : Banner::DEFAULT_TONE;
            $validated['art'] = $art && isset(Banner::ARTS[$art]) ? $art : null;
            $validated['image_alt'] = null;
        }

        return [
            'position' => $validated['position'],
            'mode' => $mode,
            'title' => $title,
            'subtitle' => $mode === Banner::MODE_TEXT ? ($validated['subtitle'] ?? null) : null,
            'badge' => $mode === Banner::MODE_TEXT ? ($validated['badge'] ?? null) : null,
            'cta_label' => $mode === Banner::MODE_TEXT ? ($validated['cta_label'] ?? null) : null,
            'link' => $validated['link'] ?? null,
            'tone' => $mode === Banner::MODE_TEXT ? $validated['tone'] : null,
            'art' => $mode === Banner::MODE_TEXT ? $validated['art'] : null,
            'image_alt' => $mode === Banner::MODE_IMAGE ? ($validated['image_alt'] ?? null) : null,
            'starts_at' => $startsAt,
            'expires_at' => $expiresAt,
            'is_active' => $request->boolean('is_active'),
        ];
    }

    private function nextSort(string $position): int
    {
        $max = Banner::query()->where('position', $position)->max('sort_order');

        return $max === null ? 0 : ((int) $max + 1);
    }

    private function normaliseSort(string $position): void
    {
        $rows = Banner::query()->where('position', $position)->orderBy('sort_order')->orderBy('id')->get();
        foreach ($rows as $i => $row) {
            if ((int) $row->sort_order !== $i) {
                $row->forceFill(['sort_order' => $i])->save();
            }
        }
    }
}
