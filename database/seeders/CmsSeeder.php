<?php

namespace Database\Seeders;

use App\Models\Page;
use App\Models\Post;
use App\Models\PostCategory;
use App\Models\User;
use Illuminate\Database\Seeder;

class CmsSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::query()->where('email', 'admin@universetech.com')->first();

        foreach (self::pages() as $slug => $page) {
            Page::query()->updateOrCreate(
                ['slug' => $slug],
                ['title' => $page['title'], 'body' => $page['body'], 'is_published' => true, 'updated_by' => $admin?->id],
            );
        }

        $catIds = [];
        foreach ([['news', 'News'], ['guides', 'Guides'], ['deals', 'Deals']] as [$slug, $name]) {
            $catIds[$slug] = PostCategory::query()->updateOrCreate(['slug' => $slug], ['name' => $name])->id;
        }

        foreach (self::posts() as $slug => $post) {
            $categorySlug = $post['cat'];
            $age = $post['age'] ?? 0;
            unset($post['cat'], $post['age']);
            Post::query()->updateOrCreate(
                ['slug' => $slug],
                $post + ['post_category_id' => $catIds[$categorySlug], 'user_id' => $admin?->id, 'is_published' => true, 'published_at' => now()->subDays($age)],
            );
        }
    }

    private static function pages(): array
    {
        return [
            'about' => [
                'title' => 'About Universe Tech',
                'body' => '<h2>প্রযুক্তির মহাবিশ্ব, সারা বাংলাদেশে</h2><p>Universe Tech বাংলাদেশের একটি সম্মিলিত টেক মার্কেটপ্লেস — এক কেন্দ্রীয় ক্যাটালগ, যাচাইকৃত হাব শপ আর সারাদেশে ডেলিভারি। ২০১০ সাল থেকে আমরা বিজয় সরণি, ঢাকায় হেড অফিস থেকে কাজ করছি; এখন চট্টগ্রাম ও সিলেটেও আমাদের হাব রয়েছে।</p><h2>How the hub model works</h2><p>Every product you see is stocked by one of our verified partner hubs. You order centrally on this website; the nearest hub that has the item packs and ships it. That means honest local stock counts, real warranty service at a physical counter, and delivery times you can trust.</p><ul><li><b>Central catalog</b> — one price, one spec sheet, no duplicate listings to compare against.</li><li><b>Verified hubs</b> — trade license and NID checked before a shop can sell with us.</li><li><b>Nationwide delivery</b> — 64 districts, COD first, online payment coming soon.</li></ul><h2>Our promise</h2><p>Original products only, invoice-backed warranty, and a human support line (16793) that actually picks up. If a delivery is late or a box arrives damaged, we make it right — replacement or refund, your call.</p>',
            ],
            'terms' => [
                'title' => 'Terms & Conditions',
                'body' => '<h2>1. Using this site</h2><p>By placing an order on Universe Tech you confirm that the contact details you give are yours and that you are at least 18 years old, or shopping with a guardian\'s consent.</p><h2>2. Orders and acceptance</h2><p>An order becomes binding when a hub confirms it. Stock shown on the site is live per-hub inventory; if the last unit sells before confirmation, we will call you to cancel or substitute — your choice, at no extra cost.</p><h2>3. Pricing</h2><p>All prices are in Bangladeshi Taka and include VAT where applicable. Delivery charges are shown at checkout and depend on your district. Coupon discounts apply before delivery.</p><h2>4. Payment</h2><p>Cash on delivery is available nationwide. bKash and Nagad online payment are being wired up and will appear at checkout once enabled.</p><h2>5. Hub sellers</h2><p>Products are sold through verified partner hubs. Warranty claims are honoured jointly by the hub and Universe Tech under the policy on the warranty card shipped with your product.</p><h2>6. Account suspension</h2><p>Accounts used for fraud, repeated fake reviews or abuse of return policy may be suspended without refund of reward points.</p>',
            ],
            'privacy' => [
                'title' => 'Privacy Policy',
                'body' => '<h2>What we collect</h2><p>Your name, phone number, email, delivery address and order history — only what is needed to deliver your order and honour warranty claims. Payment card data never touches our servers.</p><h2>How we use it</h2><ul><li>To pack, ship and track your orders.</li><li>To send order-status SMS/email updates.</li><li>To show your own dashboard: orders, wishlist, reviews and reward points.</li></ul><p>We do not sell your data. Marketing messages are opt-out from your account settings at any time.</p><h2>Who sees it</h2><p>The hub that fulfils your order sees the shipping label. Admin staff can view order records for support. Nobody else.</p><h2>Security</h2><p>Passwords are hashed, admin accounts require two-factor authentication, and all staff access is written to an activity log.</p><h2>Your rights</h2><p>Ask for a copy of your data or request deletion of your account by writing to support@universetech.com. Order records required for tax and warranty purposes are kept for five years as the law requires.</p>',
            ],
            'return-policy' => [
                'title' => 'Return & Refund Policy',
                'body' => '<h2>কোন কারণে ফেরত দিতে পারবেন</h2><ul><li><b>7 দিনের মধ্যে</b> — পণ্য বাক্সসহ, আনব্যবহৃত অবস্থায়: ভুল মডেল অর্ডার, বক্সে অন্য পণ্য এসেছে, বা ডেলিভারির সময় ক্ষতি চোখে পড়েছে।</li><li><b>ওয়ারেন্টি পিরিয়ডে</b> — ম্যানুফ্যাকচারিং ত্রুটি: সার্ভিস সেন্টারে রিপ্লেসমেন্ট বা মেরামত, প্রসেসিং সময় ৭–১৪ কর্মদিবস।</li></ul><h2>How to start a return</h2><p>Open <b>My Account → Order → Request Return/Replacement</b>. A hub agent calls to schedule pickup. Refunds go back through the original payment method; for COD orders we send a bank/bKash transfer within 3 working days of the item reaching the hub.</p><h2>Not returnable</h2><p>Software license keys, items with broken manufacturer seals (SSDs, RAM, software), and physical damage not covered by warranty.</p><h2>RMA numbers</h2><p>Every accepted request gets an RMA number (RA-YYYY-NNNNN). Quote it in every call or email.</p>',
            ],
            'faq' => [
                'title' => 'Frequently Asked Questions',
                'body' => '<h2>অর্ডার ও ডেলিভারি</h2><p><b>কত দিনে পাব?</b><br>ঢাকার ভিতরে ১–২ দিন, ঢাকার বাইরে ২–৪ দিন। ক্যাশ অন ডেলিভারি সারাদেশে।</p><p><b>ডেলিভারি চার্জ কত?</b><br>ঢাকার ভিতরে ৳৭০, বাইরে ৳১৩০ — ৳৫,০০০+ অর্ডারে ফ্রি ডেলিভারি।</p><h2>Payment</h2><p><b>Do you take bKash online?</b><br>COD is live now; bKash and Nagad online payment are coming. You can of course pay the courier via bKash cash-out on delivery where supported.</p><h2>Warranty & returns</h2><p><b>ওয়ারেন্টি কার দেবে?</b><br>যে হাব থেকে পণ্যটি গেছে সেই হাব ও Universe Tech যৌথভাবে। প্রতিটি পণ্যের পেজে ওয়ারেন্টি মাস লেখা আছে, রিটার্ন পলিসি দেখুন।</p><p><b>Can I change the delivery address after ordering?</b><br>Call 16793 before the order ships — after the courier picks it up, only a re-delivery is possible.</p><h2>Reviews & rewards</h2><p><b>রিভিউ লিখলে কী মিলে?</b><br>অ্যাপ্রুভড রিভিউ প্রতিটিতে ১০ রিওয়ার্ড পয়েন্ট — পয়েন্ট দিয়ে ভবিষ্যতে ডিসকাউন্ট কুপন নেওয়া যাবে।</p>',
            ],
        ];
    }

    private static function posts(): array
    {
        return [
            'ryzen-9800x3d-stock-update' => [
                'cat' => 'news',
                'title' => 'Ryzen 7 9800X3D restock lands at Dhanmondi hub',
                'excerpt' => 'The gaming CPU everyone asked about is back — 12 units at Dhanmondi, prices unchanged.',
                'body' => '<p>The most-requested restock of the season is here: Ryzen 7 9800X3D is back on the shelf at our Dhanmondi hub. Twelve units as of this morning, each with the full 3-year manufacturer warranty.</p><h2>Why the fuss</h2><p>The 3D V-Cache stack makes this the fastest gaming chip you can buy for high-refresh 1080p and 1440p. Pair it with a B650 board and 6000 MHz CL30 memory and you are set for years.</p><h2>Bundle idea</h2><p>Add any 850W Gold PSU and we will throw in free cable combs and thermal paste at the counter. Ask the hub agent when they call to confirm your order.</p><p>স্টক শেষ হওয়ার আগেই অর্ডার করুন — আগের দুইবার ৪ দিনেই সব ইউনিট শেষ হয়ে গিয়েছিল।</p>',
                'age' => 0,
            ],
            'how-to-pick-first-gaming-pc' => [
                'cat' => 'guides',
                'title' => 'How to pick your first gaming PC (2026 edition)',
                'excerpt' => 'Budget tiers, the GPU-first rule, and why 16GB RAM is the new floor — a plain-Bangla guide.',
                'body' => '<p>প্রথম গেমিং পিসি কেনা বিভ্রান্তিকর লাগতে পারে। এই গাইডে বাজেট ধরে ধরে কী নেবেন, সেটাই সাজিয়ে দিলাম।</p><h2>Rule 1: GPU first</h2><p>গেমিং পারফরম্যান্সের ৬০–৭০% নির্ভর করে গ্রাফিক্স কার্ডে। বাজেটের সিংহভাগ সেখানেই রাখুন — বাকি সব পরে আপগ্রেড করা যায়।</p><h2>Rule 2: 16GB RAM is the floor</h2><p>8GB এখন আর গেমিং-গ্রেড নয়। 16GB DDR5 5600/6000 নিন, দুই স্টিকে (dual channel)।</p><h2>Rule 3: PSU is not where you save</h2><p>একটা খারাপ পাওয়ার সাপ্লাই পুরো বিল্ড নষ্ট করে দিতে পারে। 80+ Bronze/Gold, ব্র্যান্ডেড, 5 বছরের ওয়ারেন্টি — আমাদের সাজেশন তাই।</p><h2>Tiers that work in 2026</h2><ul><li>৳৬০–৭০ হাজার: 1080p high refresh — RX 7600 / RTX 4060 ক্লাস</li><li>৳১–১.২ লাখ: 1440p — RTX 4070 ক্লাস</li><li>৳১.৫ লাখ+: 1440p ultra / 4K — RTX 4080 ক্লাস ও ঊর্ধ্বে</li></ul><p>PC Builder পেজে গিয়ে নিজের কম্বিনেশন বানাতে পারবেন — সাথে সাথে স্টক আর দাম দেখাবে।</p>',
                'age' => 3,
            ],
            'student-laptop-deals-this-week' => [
                'cat' => 'deals',
                'title' => 'Student laptop deals: 5 machines under ৳60,000',
                'excerpt' => 'Class, YouTube, and a bit of Valorant — these five laptops do it all without breaking your semester budget.',
                'body' => '<p>সেমিস্টার শুরুর আগে যারা ল্যাপটপ খুঁজছেন, তাদের জন্য এই সপ্তাহের পাঁচটি বেস্ট ভ্যালু — সবগুলোই ৳৬০,০০০-এর নিচে, সবগুলোতেই অন্তত ২ বছরের ওয়ারেন্টি।</p><h2>The list</h2><ul><li><b>Asus VivoBook 15 (Ryzen 5, 16GB)</b> — the all-rounder; backlit keyboard, 1.6kg.</li><li><b>Lenovo IdeaPad Slim 3 (i5-13th, 16GB)</b> — the battery champion, 8+ hours in class notes.</li><li><b>HP Victus 15 (Ryzen 5, RTX 2050)</b> — for the occasional Valorant session after labs.</li><li><b>Dell Inspiron 15 3000 (i3-13th, 8GB)</b> — the budget note-taker, upgrade RAM later.</li><li><b>Acer Aspire 5 (Ryzen 5, 16GB)</b> — best screen in this bracket, 100% sRGB.</li></ul><h2>ছাত্রছাত্রীদের জন্য একটাই টিপস</h2><p>16GB RAM-এর প্রয়োজন আজই, কাল নয় — 8GB কিনে পরে আপগ্রেডের খরচ বেশি পড়ে। তাই VivoBook বা Aspire-এর মতো মডেলই নিন।</p><p>Offers পেজে গেলে এই সপ্তাহের সব ডিসকাউন্ট এক জায়গায় পাবেন।</p>',
                'age' => 6,
            ],
        ];
    }
}
