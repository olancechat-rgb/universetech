<?php

namespace App\Support;

use App\Models\Setting;
use Illuminate\Support\Facades\Storage;

/**
 * Phase 23 — storefront appearance settings (header, top bar, announcement strip, footer,
 * social links, payment badges, favicon and SEO defaults).
 *
 * Every value lives in the `settings` table (groups `appearance` + `seo`) and falls back to
 * DEFAULTS — which mirror the old hard-coded storefront — when a key is missing.
 * Dotted keys are not used anywhere (Setting::get splits on dots).
 */
class SiteAppearance
{
    /** Social networks the footer knows how to draw (key => label). */
    public const NETWORKS = [
        'facebook' => 'Facebook',
        'x' => 'X (Twitter)',
        'youtube' => 'YouTube',
        'linkedin' => 'LinkedIn',
        'instagram' => 'Instagram',
        'tiktok' => 'TikTok',
        'whatsapp' => 'WhatsApp',
        'telegram' => 'Telegram',
        'pinterest' => 'Pinterest',
    ];

    /** Text-badge colour presets for payment methods without an uploaded logo. */
    public const BADGE_TONES = [
        'bkash' => 'bKash pink',
        'nagad' => 'Nagad orange',
        'rocket' => 'Rocket purple',
        'visa' => 'VISA navy',
        'mc' => 'Mastercard blue',
        'amex' => 'AMEX blue',
        'plain' => 'Neutral (light)',
    ];

    public const ROBOTS_OPTIONS = [
        'index,follow' => 'index, follow — show in search results (recommended)',
        'noindex,follow' => 'noindex, follow — hide from search, keep links crawlable',
        'index,nofollow' => 'index, nofollow — show the page, do not follow its links',
        'noindex,nofollow' => 'noindex, nofollow — hide completely',
    ];

    public const TWITTER_CARDS = [
        'summary_large_image' => 'summary_large_image — big picture card (recommended)',
        'summary' => 'summary — small square thumbnail card',
    ];

    /** Defaults — keep in sync with the Phase 23 migration seed. */
    public const DEFAULTS = [
        // Header & logo
        'header_logo' => '',
        'header_brand_prefix' => 'Universe',
        'header_brand_suffix' => 'TECH',
        'header_tagline' => '',
        'header_search_placeholder' => 'Search entire store...',
        'header_pc_label' => 'PC Builder',
        // Top bar
        'topbar_text' => 'Welcome to Universe Tech — your universe of technology, since 2010',
        'topbar_links' => '[{"label":"About","url":"about"},{"label":"Contact","url":"contact"},{"label":"Help","url":"faq"}]',
        'topbar_hotline_label' => 'Hotline',
        'hotline_hours' => '9:00 AM – 9:00 PM',
        // Announcement strip (below the slider)
        'notice_enabled' => '1',
        'notice_show_date' => '1',
        'notice_text' => 'All Universe Tech hubs are open today — Dhanmondi, Agrabad and Zindabazar. Hotline {hotline} — 9:00 AM to 9:00 PM.',
        'notice_link' => '',
        // Footer
        'footer_about' => 'Universe Tech is an original demo e-commerce template — your universe of computers, laptops, components and gadgets, with branches in Dhaka, Chattogram and Sylhet.',
        'footer_branches_title' => 'Our Branches',
        'footer_branches' => '[{"name":"Dhaka (Head Office)","address":"124/1 Block-D, Level 7, Bijoy Sarani, Dhaka 1215","phone":"01711-000111"},{"name":"Chattogram","address":"House 42, GEC Circle, Chattogram 4000","phone":"01711-000222"},{"name":"Sylhet","address":"Shop 15, Zindabazar Point, Sylhet 3100","phone":"01711-000333"}]',
        'footer_columns' => '[{"title":"Information","links":[{"label":"About Us","url":"about"},{"label":"Contact Us","url":"contact"},{"label":"Latest Offers","url":"offers"},{"label":"Blog","url":"blog"},{"label":"PC Builder","url":"pc-builder"},{"label":"Compare Products","url":"compare"},{"label":"Service Center","url":"servicing"}]},{"title":"Customer Service","links":[{"label":"FAQ","url":"faq"},{"label":"Terms & Conditions","url":"terms"},{"label":"Privacy Policy","url":"privacy"},{"label":"Return Policy","url":"return-policy"},{"label":"Raise a Complaint","url":"contact"}]},{"title":"My Account","links":[{"label":"Login","url":"login"},{"label":"Register","url":"register"},{"label":"Forgot Password","url":"forgot-password"},{"label":"Account Dashboard","url":"account"},{"label":"My Orders","url":"account/orders"},{"label":"Wishlist","url":"account/wishlist"},{"label":"Sell on Universe Tech","url":"vendor/register"}]}]',
        'footer_copyright' => '© {year} {site}. Original demo template — all content and artwork are placeholders.',
        'social_links' => '[{"network":"facebook","url":"#"},{"network":"x","url":"#"},{"network":"youtube","url":"#"},{"network":"linkedin","url":"#"}]',
        'payment_badges' => '[{"label":"bKash","tone":"bkash","image":null},{"label":"Nagad","tone":"nagad","image":null},{"label":"Rocket","tone":"rocket","image":null},{"label":"VISA","tone":"visa","image":null},{"label":"Mastercard","tone":"mc","image":null},{"label":"AMEX","tone":"amex","image":null}]',
        // Favicon
        'favicon_path' => '',
        // SEO
        'seo_meta_title' => 'Universe Tech — Computers, Laptops & Gadgets in Bangladesh',
        'seo_meta_description' => 'Universe Tech — computers, laptops, components, phones and gadgets with branches across Bangladesh.',
        'seo_meta_keywords' => 'Universe Tech, computers Bangladesh, laptops Dhaka, gaming PC, PC components, gadgets, EMI laptop, PC builder',
        'seo_meta_author' => 'Universe Tech',
        'seo_robots' => 'index,follow',
        'seo_og_image' => '',
        'seo_og_locale' => 'en_US',
        'seo_twitter_card' => 'summary_large_image',
        'seo_twitter_site' => '',
        'seo_google_verification' => '',
        'seo_bing_verification' => '',
        'seo_yandex_verification' => '',
        'seo_facebook_verification' => '',
        'seo_ga4_id' => '',
        'seo_gtm_id' => '',
        'seo_fb_pixel' => '',
        'seo_custom_head' => '',
    ];

    /** Keys grouped so controllers can save a section without touching the others. */
    public const GROUPS = [
        'header' => ['header_logo', 'header_brand_prefix', 'header_brand_suffix', 'header_tagline', 'header_search_placeholder', 'header_pc_label'],
        'topbar' => ['topbar_text', 'topbar_links', 'topbar_hotline_label', 'hotline_hours', 'notice_enabled', 'notice_show_date', 'notice_text', 'notice_link'],
        'footer' => ['footer_about', 'footer_branches_title', 'footer_branches', 'footer_columns', 'footer_copyright'],
        'social' => ['social_links', 'payment_badges'],
        'seo' => ['favicon_path', 'seo_meta_title', 'seo_meta_description', 'seo_meta_keywords', 'seo_meta_author', 'seo_robots', 'seo_og_image', 'seo_og_locale', 'seo_twitter_card', 'seo_twitter_site', 'seo_google_verification', 'seo_bing_verification', 'seo_yandex_verification', 'seo_facebook_verification', 'seo_ga4_id', 'seo_gtm_id', 'seo_fb_pixel', 'seo_custom_head'],
    ];

    private static ?array $memo = null;

    public static function flush(): void
    {
        self::$memo = null;
    }

    /** @return array<string, string> every appearance + SEO setting with defaults applied */
    public static function all(): array
    {
        if (self::$memo === null) {
            $stored = Setting::allCached();
            $out = [];
            foreach (self::DEFAULTS as $key => $default) {
                $out[$key] = array_key_exists($key, $stored) && $stored[$key] !== null ? (string) $stored[$key] : $default;
            }
            self::$memo = $out;
        }

        return self::$memo;
    }

    public static function get(string $key, ?string $default = null): string
    {
        $value = self::all()[$key] ?? null;

        return $value !== null ? $value : (string) ($default ?? '');
    }

    public static function bool(string $key): bool
    {
        return self::get($key) === '1';
    }

    /** Replace {hotline}, {site}, {email}, {year} tokens in an editable text. */
    public static function text(string $key, array $extra = []): string
    {
        return self::replaceTokens(self::get($key), $extra);
    }

    public static function replaceTokens(string $text, array $extra = []): string
    {
        $map = $extra + [
            '{hotline}' => Setting::get('hotline', '') ?? '',
            '{site}' => Setting::get('site_name', 'Universe Tech') ?? 'Universe Tech',
            '{email}' => Setting::get('support_email', '') ?? '',
            '{year}' => Clock::now()->format('Y'),
        ];

        return strtr($text, array_filter($map, fn ($v) => $v !== null));
    }

    /** Turn an admin-entered URL into a safe href: external/mailto/tel kept, paths become full URLs. */
    public static function href(?string $url): string
    {
        $url = trim((string) $url);
        if ($url === '' || $url === '#') {
            return '#';
        }
        if (preg_match('~^\s*javascript:~i', $url)) {
            return '#';
        }
        if (preg_match('~^(https?:)?//~i', $url) || preg_match('~^(mailto|tel|sms):~i', $url)) {
            return $url;
        }
        if (str_starts_with($url, '/')) {
            return url(ltrim($url, '/'));
        }

        return url($url);
    }

    /** @return array<int, array<string, mixed>> */
    public static function decoded(string $key): array
    {
        $raw = self::get($key);
        $data = json_decode($raw, true);

        return is_array($data) ? $data : [];
    }

    /** @return array<int, array{label: string, url: string}> */
    public static function topbarLinks(): array
    {
        $out = [];
        foreach (self::decoded('topbar_links') as $row) {
            $label = trim((string) ($row['label'] ?? ''));
            if ($label !== '') {
                $out[] = ['label' => $label, 'url' => (string) ($row['url'] ?? '')];
            }
        }

        return $out;
    }

    /** @return array<int, array{title: string, links: array<int, array{label: string, url: string}>}> */
    public static function footerColumns(): array
    {
        $out = [];
        foreach (self::decoded('footer_columns') as $col) {
            $title = trim((string) ($col['title'] ?? ''));
            $links = [];
            foreach ((array) ($col['links'] ?? []) as $link) {
                $label = trim((string) ($link['label'] ?? ''));
                if ($label !== '') {
                    $links[] = ['label' => $label, 'url' => (string) ($link['url'] ?? '')];
                }
            }
            if ($title !== '' || $links) {
                $out[] = ['title' => $title, 'links' => $links];
            }
        }

        return $out;
    }

    /** @return array<int, array{name: string, address: string, phone: string}> */
    public static function branches(): array
    {
        $out = [];
        foreach (self::decoded('footer_branches') as $row) {
            $name = trim((string) ($row['name'] ?? ''));
            $address = trim((string) ($row['address'] ?? ''));
            $phone = trim((string) ($row['phone'] ?? ''));
            if ($name !== '' || $address !== '' || $phone !== '') {
                $out[] = ['name' => $name, 'address' => $address, 'phone' => $phone];
            }
        }

        return $out;
    }

    /** @return array<int, array{network: string, label: string, url: string}> */
    public static function social(): array
    {
        $out = [];
        foreach (self::decoded('social_links') as $row) {
            $network = (string) ($row['network'] ?? '');
            $url = trim((string) ($row['url'] ?? ''));
            if (isset(self::NETWORKS[$network]) && $url !== '') {
                $out[] = ['network' => $network, 'label' => self::NETWORKS[$network], 'url' => self::href($url)];
            }
        }

        return $out;
    }

    /** @return array<int, array{label: string, tone: string, image: ?string}> */
    public static function badges(): array
    {
        $out = [];
        foreach (self::decoded('payment_badges') as $row) {
            $label = trim((string) ($row['label'] ?? ''));
            $tone = (string) ($row['tone'] ?? 'plain');
            $image = trim((string) ($row['image'] ?? ''));
            $imageUrl = null;
            if ($image !== '' && Storage::disk('public')->exists($image)) {
                $imageUrl = asset('storage/'.$image);
            }
            if ($label !== '' || $imageUrl !== null) {
                $out[] = [
                    'label' => $label,
                    'tone' => isset(self::BADGE_TONES[$tone]) ? $tone : 'plain',
                    'image' => $imageUrl,
                ];
            }
        }

        return $out;
    }

    public static function logoUrl(): string
    {
        $path = trim(self::get('header_logo'));

        return $path !== '' && Storage::disk('public')->exists($path)
            ? asset('storage/'.$path)
            : asset('assets/logo.svg');
    }

    public static function faviconUrl(): string
    {
        $path = trim(self::get('favicon_path'));

        return $path !== '' && Storage::disk('public')->exists($path)
            ? asset('storage/'.$path)
            : asset('assets/favicon.svg');
    }

    public static function faviconType(): string
    {
        $path = trim(self::get('favicon_path'));
        $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));

        return match ($ext) {
            'png' => 'image/png',
            'ico' => 'image/x-icon',
            'svg' => 'image/svg+xml',
            'webp' => 'image/webp',
            'jpg', 'jpeg' => 'image/jpeg',
            default => 'image/svg+xml',
        };
    }

    public static function ogImageUrl(): ?string
    {
        $path = trim(self::get('seo_og_image'));

        return $path !== '' && Storage::disk('public')->exists($path) ? asset('storage/'.$path) : null;
    }

    public static function brandHtml(): string
    {
        $prefix = trim(self::get('header_brand_prefix'));
        $suffix = trim(self::get('header_brand_suffix'));
        $html = e($prefix);
        if ($suffix !== '') {
            $html .= '<b>'.e($suffix).'</b>';
        }

        return $html;
    }
}
