<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Phase 23 — Banner Management 2.0 + Header & Footer Management + SEO.
 *
 *   banners        += badge, cta_label, mode (text|image), art (mega|laptop|gamepad), image_alt
 *                    + the current hard-coded home slider (3 slides) and side cards (2 cards)
 *                    are seeded as editable rows so the storefront looks identical by default
 *   settings       + group `appearance`: header branding / top bar / announcement strip /
 *                    footer columns, branches, social links, payment badges, favicon
 *                  + group `seo`: default meta title, description, keywords, robots, OG/Twitter,
 *                    verification codes, GA4 / GTM / Pixel ids, custom head
 *   permissions    appearance.view, appearance.manage → Super Admin role
 */
return new class extends Migration
{
    public function up(): void
    {
        $now = now();

        Schema::table('banners', function (Blueprint $table) {
            $table->string('badge', 80)->nullable()->after('subtitle');       // .hero-tag / .hc-kicker
            $table->string('cta_label', 80)->nullable()->after('link');       // .hero-cta / .hc-link
            $table->string('mode', 20)->default('text')->after('position');   // text | image
            $table->string('image_alt', 160)->nullable()->after('image_path');
            $table->string('art', 20)->nullable()->after('tone');             // mega | laptop | gamepad | null
        });

        // ---- seed the current hard-coded storefront banners as editable rows ----
        if (DB::table('banners')->count() === 0) {
            $rows = [
                // Home hero slider (text-generated slides with gradient tone + SVG art)
                [
                    'title' => "শীতের এই উৎসবে\nমেগা ছাড় শুরু!",
                    'subtitle' => 'সর্বোচ্চ ৳২৫,০০০ মূল্যছাড় · ৬৪ জেলায় ফ্রি ডেলিভারি · লাকি কুপনে ১২টি মেগা পুরস্কার',
                    'badge' => 'শীত উৎসব ২০২৬',
                    'cta_label' => 'অফার দেখুন',
                    'link' => 'offers',
                    'position' => 'hero_main',
                    'mode' => 'text',
                    'tone' => 'winter',
                    'art' => 'mega',
                    'sort_order' => 0,
                ],
                [
                    'title' => "নতুন বছরে\nনতুন গ্যাজেট",
                    'subtitle' => '০% সুদে ১২ মাসের EMI · পুরনো ডিভাইস এক্সচেঞ্জে বোনাস · ৬৪ জেলায় ফ্রি ডেলিভারি',
                    'badge' => 'টেক উইক',
                    'cta_label' => 'এখনই কিনুন',
                    'link' => 'category/laptop',
                    'position' => 'hero_main',
                    'mode' => 'text',
                    'tone' => 'tech',
                    'art' => 'laptop',
                    'sort_order' => 1,
                ],
                [
                    'title' => "গেমিং গিয়ারে\n২০% পর্যন্ত ছাড়",
                    'subtitle' => 'গেমিং ল্যাপটপ, কিবোর্ড, মাউস ও হেডসেটে চলছে বিশেষ দাম',
                    'badge' => 'গেমিং ফেস্ট',
                    'cta_label' => 'গেমিং কালেকশন',
                    'link' => 'category/gaming',
                    'position' => 'hero_main',
                    'mode' => 'text',
                    'tone' => 'gaming',
                    'art' => 'gamepad',
                    'sort_order' => 2,
                ],
                // Two stacked side cards (right of the slider)
                [
                    'title' => '০% সুদে ১২ মাস',
                    'subtitle' => 'নির্বাচিত ল্যাপটপ ও ডেস্কটপে সহজ কিস্তিতে',
                    'badge' => 'EMI Offer',
                    'cta_label' => 'বিস্তারিত দেখুন →',
                    'link' => 'offers',
                    'position' => 'hero_side',
                    'mode' => 'text',
                    'tone' => 'royal',
                    'sort_order' => 0,
                ],
                [
                    'title' => 'রিপেয়ারে ১৫% ছাড়',
                    'subtitle' => 'অনলাইনে বুকিং করুন, দ্রুত ডেলিভারি পান',
                    'badge' => 'সার্ভিস সেন্টার',
                    'cta_label' => 'বুকিং করুন →',
                    'link' => 'servicing',
                    'position' => 'hero_side',
                    'mode' => 'text',
                    'tone' => 'sunset',
                    'sort_order' => 1,
                ],
            ];

            foreach ($rows as $row) {
                DB::table('banners')->insert($row + [
                    'is_active' => 1,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }

        // ---- appearance + SEO settings (defaults mirror the old hard-coded storefront) ----
        $json = fn (array $value) => json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        $topbarLinks = [
            ['label' => 'About', 'url' => 'about'],
            ['label' => 'Contact', 'url' => 'contact'],
            ['label' => 'Help', 'url' => 'faq'],
        ];
        $footerColumns = [
            ['title' => 'Information', 'links' => [
                ['label' => 'About Us', 'url' => 'about'],
                ['label' => 'Contact Us', 'url' => 'contact'],
                ['label' => 'Latest Offers', 'url' => 'offers'],
                ['label' => 'Blog', 'url' => 'blog'],
                ['label' => 'PC Builder', 'url' => 'pc-builder'],
                ['label' => 'Compare Products', 'url' => 'compare'],
                ['label' => 'Service Center', 'url' => 'servicing'],
            ]],
            ['title' => 'Customer Service', 'links' => [
                ['label' => 'FAQ', 'url' => 'faq'],
                ['label' => 'Terms & Conditions', 'url' => 'terms'],
                ['label' => 'Privacy Policy', 'url' => 'privacy'],
                ['label' => 'Return Policy', 'url' => 'return-policy'],
                ['label' => 'Raise a Complaint', 'url' => 'contact'],
            ]],
            ['title' => 'My Account', 'links' => [
                ['label' => 'Login', 'url' => 'login'],
                ['label' => 'Register', 'url' => 'register'],
                ['label' => 'Forgot Password', 'url' => 'forgot-password'],
                ['label' => 'Account Dashboard', 'url' => 'account'],
                ['label' => 'My Orders', 'url' => 'account/orders'],
                ['label' => 'Wishlist', 'url' => 'account/wishlist'],
                ['label' => 'Sell on Universe Tech', 'url' => 'vendor/register'],
            ]],
        ];
        $branches = [
            ['name' => 'Dhaka (Head Office)', 'address' => '124/1 Block-D, Level 7, Bijoy Sarani, Dhaka 1215', 'phone' => '01711-000111'],
            ['name' => 'Chattogram', 'address' => 'House 42, GEC Circle, Chattogram 4000', 'phone' => '01711-000222'],
            ['name' => 'Sylhet', 'address' => 'Shop 15, Zindabazar Point, Sylhet 3100', 'phone' => '01711-000333'],
        ];
        $socialLinks = [
            ['network' => 'facebook', 'url' => '#'],
            ['network' => 'x', 'url' => '#'],
            ['network' => 'youtube', 'url' => '#'],
            ['network' => 'linkedin', 'url' => '#'],
        ];
        $paymentBadges = [
            ['label' => 'bKash', 'tone' => 'bkash', 'image' => null],
            ['label' => 'Nagad', 'tone' => 'nagad', 'image' => null],
            ['label' => 'Rocket', 'tone' => 'rocket', 'image' => null],
            ['label' => 'VISA', 'tone' => 'visa', 'image' => null],
            ['label' => 'Mastercard', 'tone' => 'mc', 'image' => null],
            ['label' => 'AMEX', 'tone' => 'amex', 'image' => null],
        ];

        $appearance = [
            // Header & logo
            'header_logo' => '',
            'header_brand_prefix' => 'Universe',
            'header_brand_suffix' => 'TECH',
            'header_tagline' => '',
            'header_search_placeholder' => 'Search entire store...',
            'header_pc_label' => 'PC Builder',
            // Top bar
            'topbar_text' => 'Welcome to Universe Tech — your universe of technology, since 2010',
            'topbar_links' => $json($topbarLinks),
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
            'footer_branches' => $json($branches),
            'footer_columns' => $json($footerColumns),
            'footer_copyright' => '© {year} {site}. Original demo template — all content and artwork are placeholders.',
            'social_links' => $json($socialLinks),
            'payment_badges' => $json($paymentBadges),
            // Favicon
            'favicon_path' => '',
        ];

        $seo = [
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

        foreach (['appearance' => $appearance, 'seo' => $seo] as $group => $values) {
            foreach ($values as $key => $value) {
                if (! DB::table('settings')->where('key', $key)->exists()) {
                    DB::table('settings')->insert([
                        'key' => $key,
                        'value' => $value,
                        'group' => $group,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
                }
            }
        }

        // ---- permissions → Super Admin role ----
        $adminRoleId = DB::table('roles')->where('key', 'admin')->value('id');
        $defs = [
            'appearance.view' => 'View header, footer, branding & SEO settings',
            'appearance.manage' => 'Manage header, footer, branding, SEO settings and uploads',
        ];
        foreach ($defs as $key => $name) {
            $permissionId = DB::table('permissions')->where('key', $key)->value('id');
            if (! $permissionId) {
                $permissionId = DB::table('permissions')->insertGetId([
                    'key' => $key,
                    'name' => $name,
                    'group' => 'marketing',
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
            if ($adminRoleId && ! DB::table('role_permission')->where('role_id', $adminRoleId)->where('permission_id', $permissionId)->exists()) {
                DB::table('role_permission')->insert(['role_id' => $adminRoleId, 'permission_id' => $permissionId]);
            }
        }
    }

    public function down(): void
    {
        DB::table('settings')->whereIn('group', ['appearance', 'seo'])->delete();

        $seededTitles = [
            "শীতের এই উৎসবে\nমেগা ছাড় শুরু!",
            "নতুন বছরে\nনতুন গ্যাজেট",
            "গেমিং গিয়ারে\n২০% পর্যন্ত ছাড়",
            '০% সুদে ১২ মাস',
            'রিপেয়ারে ১৫% ছাড়',
        ];
        DB::table('banners')->whereIn('title', $seededTitles)->where('mode', 'text')->delete();

        foreach (['appearance.view', 'appearance.manage'] as $key) {
            $permissionId = DB::table('permissions')->where('key', $key)->value('id');
            if ($permissionId) {
                DB::table('role_permission')->where('permission_id', $permissionId)->delete();
                DB::table('permissions')->where('id', $permissionId)->delete();
            }
        }

        Schema::table('banners', function (Blueprint $table) {
            $table->dropColumn(['badge', 'cta_label', 'mode', 'image_alt', 'art']);
        });
    }
};
