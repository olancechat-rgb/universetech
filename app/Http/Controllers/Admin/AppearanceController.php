<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Setting;
use App\Services\Media\BrandingAssetService;
use App\Support\SiteAppearance;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Throwable;

/**
 * Header & Footer Management (Phase 23) — header logo/branding, top bar, announcement
 * strip, footer columns/branches/copyright, social links, payment logos, favicon and SEO.
 * Every section is its own page under /admin/appearance/* and saves to the settings table.
 */
class AppearanceController extends Controller
{
    public function __construct(private readonly BrandingAssetService $assets) {}

    // ------------------------------------------------------------------ Header & logo

    public function header(): View
    {
        return view('admin.appearance.header', [
            'values' => SiteAppearance::all(),
            'logoUrl' => $this->assets->exists(SiteAppearance::get('header_logo')) ? SiteAppearance::logoUrl() : null,
        ]);
    }

    public function updateHeader(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'header_brand_prefix' => ['nullable', 'string', 'max:30'],
            'header_brand_suffix' => ['nullable', 'string', 'max:30'],
            'header_tagline' => ['nullable', 'string', 'max:120'],
            'header_search_placeholder' => ['nullable', 'string', 'max:80'],
            'header_pc_label' => ['nullable', 'string', 'max:30'],
            'logo' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,gif,svg', 'max:2048'],
        ], [
            'logo.mimes' => 'The logo must be a PNG, JPG, WebP or SVG file.',
            'logo.max' => 'The logo may not be larger than 2 MB.',
        ]);

        $old = SiteAppearance::get('header_logo');
        $logoPath = $old;

        if ($request->hasFile('logo')) {
            try {
                $logoPath = $this->assets->store($request->file('logo'), 'logo', ['jpg', 'jpeg', 'png', 'webp', 'gif', 'svg']);
            } catch (Throwable $e) {
                return back()->withInput()->with('error', $e->getMessage());
            }
            if ($old !== '' && $old !== $logoPath) {
                $this->assets->delete($old);
            }
        } elseif ($request->boolean('remove_logo')) {
            $this->assets->delete($old);
            $logoPath = '';
        }

        $this->save('appearance', [
            'header_logo' => $logoPath,
            'header_brand_prefix' => trim((string) ($validated['header_brand_prefix'] ?? '')),
            'header_brand_suffix' => trim((string) ($validated['header_brand_suffix'] ?? '')),
            'header_tagline' => trim((string) ($validated['header_tagline'] ?? '')),
            'header_search_placeholder' => trim((string) ($validated['header_search_placeholder'] ?? '')),
            'header_pc_label' => trim((string) ($validated['header_pc_label'] ?? '')),
        ]);

        $this->log($request, 'header', ['logo_uploaded' => $request->hasFile('logo')]);

        return back()->with('success', 'Header saved — logo, brand name and search bar are live on the storefront.');
    }

    // ------------------------------------------------------------------ Top bar & announcement strip

    public function topbar(): View
    {
        return view('admin.appearance.topbar', [
            'values' => SiteAppearance::all(),
            'links' => old('topbar_links', SiteAppearance::topbarLinks()),
            'hotline' => (string) (Setting::get('hotline', '') ?? ''),
        ]);
    }

    public function updateTopbar(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'topbar_text' => ['nullable', 'string', 'max:200'],
            'hotline' => ['nullable', 'string', 'max:30'],
            'topbar_hotline_label' => ['nullable', 'string', 'max:30'],
            'hotline_hours' => ['nullable', 'string', 'max:60'],
            'topbar_links' => ['nullable', 'array', 'max:10'],
            'topbar_links.*.label' => ['nullable', 'string', 'max:40'],
            'topbar_links.*.url' => ['nullable', 'string', 'max:255'],
            'notice_enabled' => ['nullable', 'boolean'],
            'notice_show_date' => ['nullable', 'boolean'],
            'notice_text' => ['nullable', 'string', 'max:500'],
            'notice_link' => ['nullable', 'string', 'max:255'],
        ]);

        $links = [];
        foreach ((array) ($validated['topbar_links'] ?? []) as $row) {
            $label = trim((string) ($row['label'] ?? ''));
            $url = trim((string) ($row['url'] ?? ''));
            if ($label !== '') {
                $links[] = ['label' => mb_substr($label, 0, 40), 'url' => mb_substr($url, 0, 255)];
            }
        }

        $this->save('appearance', [
            'topbar_text' => trim((string) ($validated['topbar_text'] ?? '')),
            'topbar_links' => json_encode($links, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'topbar_hotline_label' => trim((string) ($validated['topbar_hotline_label'] ?? '')),
            'hotline_hours' => trim((string) ($validated['hotline_hours'] ?? '')),
            'notice_enabled' => $request->boolean('notice_enabled') ? '1' : '0',
            'notice_show_date' => $request->boolean('notice_show_date') ? '1' : '0',
            'notice_text' => trim((string) ($validated['notice_text'] ?? '')),
            'notice_link' => trim((string) ($validated['notice_link'] ?? '')),
        ]);

        // The hotline number lives in the general group (also used by Settings → General, contact page, footer).
        Setting::set('hotline', trim((string) ($validated['hotline'] ?? '')), 'general');

        $this->log($request, 'topbar', ['links' => count($links)]);

        return back()->with('success', 'Top bar & announcement strip saved — changes are live on the storefront.');
    }

    // ------------------------------------------------------------------ Footer & links

    public function footer(): View
    {
        return view('admin.appearance.footer', [
            'values' => SiteAppearance::all(),
            'columns' => old('footer_columns', SiteAppearance::footerColumns()),
            'branches' => old('footer_branches', SiteAppearance::branches()),
        ]);
    }

    public function updateFooter(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'footer_about' => ['nullable', 'string', 'max:500'],
            'footer_branches_title' => ['nullable', 'string', 'max:40'],
            'footer_copyright' => ['nullable', 'string', 'max:200'],
            'footer_branches' => ['nullable', 'array', 'max:12'],
            'footer_branches.*.name' => ['nullable', 'string', 'max:60'],
            'footer_branches.*.address' => ['nullable', 'string', 'max:160'],
            'footer_branches.*.phone' => ['nullable', 'string', 'max:40'],
            'footer_columns' => ['nullable', 'array', 'max:6'],
            'footer_columns.*.title' => ['nullable', 'string', 'max:40'],
            'footer_columns.*.links' => ['nullable', 'array', 'max:12'],
            'footer_columns.*.links.*.label' => ['nullable', 'string', 'max:60'],
            'footer_columns.*.links.*.url' => ['nullable', 'string', 'max:255'],
        ], [
            'footer_columns.max' => 'A footer fits up to 6 link columns (3 recommended next to the branches column).',
            'footer_columns.*.links.max' => 'Each footer column fits up to 12 links.',
            'footer_branches.max' => 'The footer fits up to 12 branch cards.',
        ]);

        $branches = [];
        foreach ((array) ($validated['footer_branches'] ?? []) as $row) {
            $name = trim((string) ($row['name'] ?? ''));
            $address = trim((string) ($row['address'] ?? ''));
            $phone = trim((string) ($row['phone'] ?? ''));
            if ($name !== '' || $address !== '' || $phone !== '') {
                $branches[] = ['name' => $name, 'address' => $address, 'phone' => $phone];
            }
        }

        $columns = [];
        foreach ((array) ($validated['footer_columns'] ?? []) as $col) {
            $title = trim((string) ($col['title'] ?? ''));
            $links = [];
            foreach ((array) ($col['links'] ?? []) as $link) {
                $label = trim((string) ($link['label'] ?? ''));
                if ($label !== '') {
                    $links[] = ['label' => $label, 'url' => trim((string) ($link['url'] ?? ''))];
                }
            }
            if ($title !== '' || $links) {
                $columns[] = ['title' => $title, 'links' => $links];
            }
        }

        $this->save('appearance', [
            'footer_about' => trim((string) ($validated['footer_about'] ?? '')),
            'footer_branches_title' => trim((string) ($validated['footer_branches_title'] ?? '')),
            'footer_copyright' => trim((string) ($validated['footer_copyright'] ?? '')),
            'footer_branches' => json_encode($branches, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'footer_columns' => json_encode($columns, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
        ]);

        $this->log($request, 'footer', ['columns' => count($columns), 'branches' => count($branches)]);

        return back()->with('success', 'Footer saved — about text, link columns, branches and copyright are live.');
    }

    // ------------------------------------------------------------------ Social links & payment badges

    public function social(): View
    {
        $badges = SiteAppearance::decoded('payment_badges');

        return view('admin.appearance.social', [
            'values' => SiteAppearance::all(),
            'socialLinks' => old('social_links', SiteAppearance::decoded('social_links')),
            'badges' => old('payment_badges', $badges),
            'savedBadges' => $badges,
            'networks' => SiteAppearance::NETWORKS,
            'tones' => SiteAppearance::BADGE_TONES,
        ]);
    }

    public function updateSocial(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'social_links' => ['nullable', 'array', 'max:12'],
            'social_links.*.network' => ['nullable', Rule::in(array_keys(SiteAppearance::NETWORKS))],
            'social_links.*.url' => ['nullable', 'string', 'max:255'],
            'payment_badges' => ['nullable', 'array', 'max:12'],
            'payment_badges.*.label' => ['nullable', 'string', 'max:30'],
            'payment_badges.*.tone' => ['nullable', Rule::in(array_keys(SiteAppearance::BADGE_TONES))],
            'payment_badges.*.image' => ['nullable', 'string', 'max:255'],
            'badge_images' => ['nullable', 'array'],
            'badge_images.*' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,svg', 'max:2048'],
        ], [
            'social_links.max' => 'Up to 12 social links fit in the footer.',
            'payment_badges.max' => 'Up to 12 payment badges fit in the footer.',
            'badge_images.*.mimes' => 'Payment logos must be PNG, JPG, WebP or SVG files.',
            'badge_images.*.max' => 'Each payment logo may not be larger than 2 MB.',
            'social_links.*.network.in' => 'Pick a supported social network.',
            'payment_badges.*.tone.in' => 'Pick a valid badge colour.',
        ]);

        // ---- social links
        $social = [];
        foreach ((array) ($validated['social_links'] ?? []) as $row) {
            $network = (string) ($row['network'] ?? '');
            $url = trim((string) ($row['url'] ?? ''));
            if (isset(SiteAppearance::NETWORKS[$network]) && $url !== '') {
                $social[] = ['network' => $network, 'url' => $url];
            }
        }

        // ---- payment badges (text badge or uploaded logo)
        $uploads = $request->file('badge_images', []) ?? [];
        $removes = $request->input('remove_badge_image', []) ?? [];

        $badges = [];
        $storedPaths = [];
        $oldPaths = [];
        foreach ((array) ($validated['payment_badges'] ?? []) as $idx => $row) {
            $label = trim((string) ($row['label'] ?? ''));
            $tone = (string) ($row['tone'] ?? 'plain');
            $tone = isset(SiteAppearance::BADGE_TONES[$tone]) ? $tone : 'plain';
            $current = trim((string) ($row['image'] ?? ''));
            $image = $current !== '' ? $current : null;
            $hadOld = $image;

            if (! empty($removes[$idx]) && empty($uploads[$idx])) {
                $image = null;
            }

            if (! empty($uploads[$idx]) && $uploads[$idx] instanceof \Illuminate\Http\UploadedFile) {
                try {
                    $image = $this->assets->store($uploads[$idx], 'pay', ['jpg', 'jpeg', 'png', 'webp', 'svg']);
                } catch (Throwable $e) {
                    foreach ($storedPaths as $p) {
                        $this->assets->delete($p);
                    }

                    return back()->withInput()->with('error', $e->getMessage());
                }
                $storedPaths[] = $image;
            }

            if ($hadOld && $hadOld !== $image) {
                $oldPaths[] = $hadOld;
            }

            if ($label !== '' || $image !== null) {
                $badges[] = ['label' => $label, 'tone' => $tone, 'image' => $image];
            }
        }

        foreach ($oldPaths as $p) {
            $this->assets->delete($p);
        }

        $this->save('appearance', [
            'social_links' => json_encode($social, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'payment_badges' => json_encode($badges, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
        ]);

        $this->log($request, 'social', ['social' => count($social), 'badges' => count($badges)]);

        return back()->with('success', 'Social links & payment logos saved — the footer is updated.');
    }

    // ------------------------------------------------------------------ SEO & favicon

    public function seo(): View
    {
        $values = SiteAppearance::all();

        return view('admin.appearance.seo', [
            'values' => $values,
            'faviconUrl' => $values['favicon_path'] !== '' && $this->assets->exists($values['favicon_path']) ? asset('storage/'.$values['favicon_path']) : null,
            'ogImageUrl' => SiteAppearance::ogImageUrl(),
            'robotsOptions' => SiteAppearance::ROBOTS_OPTIONS,
            'twitterCards' => SiteAppearance::TWITTER_CARDS,
            'logoUrl' => SiteAppearance::logoUrl(),
            'socialCount' => count(SiteAppearance::social()),
            'homeUrl' => url('/'),
        ]);
    }

    public function updateSeo(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'seo_meta_title' => ['nullable', 'string', 'max:100'],
            'seo_meta_description' => ['nullable', 'string', 'max:320'],
            'seo_meta_keywords' => ['nullable', 'string', 'max:500'],
            'seo_meta_author' => ['nullable', 'string', 'max:80'],
            'seo_robots' => ['nullable', Rule::in(array_keys(SiteAppearance::ROBOTS_OPTIONS))],
            'seo_og_locale' => ['nullable', 'string', 'max:20', 'regex:/^[A-Za-z_]+$/'],
            'seo_twitter_card' => ['nullable', Rule::in(array_keys(SiteAppearance::TWITTER_CARDS))],
            'seo_twitter_site' => ['nullable', 'string', 'max:50'],
            'seo_google_verification' => ['nullable', 'string', 'max:200'],
            'seo_bing_verification' => ['nullable', 'string', 'max:200'],
            'seo_yandex_verification' => ['nullable', 'string', 'max:200'],
            'seo_facebook_verification' => ['nullable', 'string', 'max:200'],
            'seo_ga4_id' => ['nullable', 'string', 'max:40', 'regex:/^[A-Za-z0-9\-_]*$/'],
            'seo_gtm_id' => ['nullable', 'string', 'max:40', 'regex:/^[A-Za-z0-9\-_]*$/'],
            'seo_fb_pixel' => ['nullable', 'string', 'max:40', 'regex:/^[0-9]*$/'],
            'seo_custom_head' => ['nullable', 'string', 'max:5000'],
            'favicon' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,svg,ico', 'max:1024'],
            'og_image' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:3072'],
        ], [
            'seo_robots.in' => 'Pick a valid robots directive.',
            'seo_twitter_card.in' => 'Pick a valid Twitter card type.',
            'seo_og_locale.regex' => 'OG locale looks like en_US (letters and underscore only).',
            'seo_ga4_id.regex' => 'The GA4 measurement ID looks like G-XXXXXXXXXX (letters, digits, dashes).',
            'seo_gtm_id.regex' => 'The GTM container ID looks like GTM-XXXXXXX (letters, digits, dashes).',
            'seo_fb_pixel.regex' => 'The Meta Pixel ID is numeric.',
            'favicon.mimes' => 'The favicon must be an ICO, PNG, JPG, WebP or SVG file.',
            'favicon.max' => 'The favicon may not be larger than 1 MB.',
            'og_image.mimes' => 'The social share image must be a JPG, PNG or WebP file.',
            'og_image.max' => 'The social share image may not be larger than 3 MB.',
        ]);

        // ---- favicon
        $favicon = SiteAppearance::get('favicon_path');
        if ($request->hasFile('favicon')) {
            try {
                $new = $this->assets->store($request->file('favicon'), 'favicon', ['jpg', 'jpeg', 'png', 'webp', 'svg', 'ico']);
            } catch (Throwable $e) {
                return back()->withInput()->with('error', $e->getMessage());
            }
            $this->assets->delete($favicon);
            $favicon = $new;
        } elseif ($request->boolean('remove_favicon')) {
            $this->assets->delete($favicon);
            $favicon = '';
        }

        // ---- Open Graph image
        $ogImage = SiteAppearance::get('seo_og_image');
        if ($request->hasFile('og_image')) {
            try {
                $new = $this->assets->store($request->file('og_image'), 'og', ['jpg', 'jpeg', 'png', 'webp']);
            } catch (Throwable $e) {
                return back()->withInput()->with('error', $e->getMessage());
            }
            $this->assets->delete($ogImage);
            $ogImage = $new;
        } elseif ($request->boolean('remove_og_image')) {
            $this->assets->delete($ogImage);
            $ogImage = '';
        }

        $this->save('seo', [
            'favicon_path' => $favicon,
            'seo_og_image' => $ogImage,
            'seo_meta_title' => trim((string) ($validated['seo_meta_title'] ?? '')),
            'seo_meta_description' => trim((string) ($validated['seo_meta_description'] ?? '')),
            'seo_meta_keywords' => trim((string) ($validated['seo_meta_keywords'] ?? '')),
            'seo_meta_author' => trim((string) ($validated['seo_meta_author'] ?? '')),
            'seo_robots' => (string) ($validated['seo_robots'] ?? 'index,follow'),
            'seo_og_locale' => trim((string) ($validated['seo_og_locale'] ?? '')),
            'seo_twitter_card' => (string) ($validated['seo_twitter_card'] ?? 'summary_large_image'),
            'seo_twitter_site' => trim((string) ($validated['seo_twitter_site'] ?? '')),
            'seo_google_verification' => trim((string) ($validated['seo_google_verification'] ?? '')),
            'seo_bing_verification' => trim((string) ($validated['seo_bing_verification'] ?? '')),
            'seo_yandex_verification' => trim((string) ($validated['seo_yandex_verification'] ?? '')),
            'seo_facebook_verification' => trim((string) ($validated['seo_facebook_verification'] ?? '')),
            'seo_ga4_id' => trim((string) ($validated['seo_ga4_id'] ?? '')),
            'seo_gtm_id' => trim((string) ($validated['seo_gtm_id'] ?? '')),
            'seo_fb_pixel' => trim((string) ($validated['seo_fb_pixel'] ?? '')),
            'seo_custom_head' => (string) ($validated['seo_custom_head'] ?? ''),
        ]);

        $this->log($request, 'seo', ['favicon_uploaded' => $request->hasFile('favicon'), 'og_uploaded' => $request->hasFile('og_image')]);

        return back()->with('success', 'SEO & favicon saved — meta tags are live on every storefront page.');
    }

    // ------------------------------------------------------------------ helpers

    /** @param array<string, string> $values */
    private function save(string $group, array $values): void
    {
        foreach ($values as $key => $value) {
            Setting::set($key, $value, $group);
        }
        SiteAppearance::flush();
    }

    private function log(Request $request, string $section, array $extra = []): void
    {
        ActivityLog::log('appearance.updated', auth('admin')->id(), ['section' => $section] + $extra, $request->ip());
    }
}
