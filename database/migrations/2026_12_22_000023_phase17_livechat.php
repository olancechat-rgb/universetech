<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Phase 17 — Live Chat (manual staff inbox + AI auto-answering + Live Chat University).
 *
 * Tables: ai_providers, chat_departments, chat_knowledge, chat_conversations, chat_messages.
 * Seeds:
 *   - permissions livechat.view / livechat.manage (group "support") → Super Admin role
 *   - livechat_* settings (group "livechat")
 *   - 5 departments with their own AI prompts + keyword routing
 *   - AI providers: OpenAI, Google Gemini, xAI Grok, Mistral, DeepSeek, Anthropic Claude, OpenRouter, Custom
 *   - Live Chat University knowledge base (Q&A the AI is taught from)
 */
return new class extends Migration
{
    public function up(): void
    {
        $now = now();

        /* ------------------------------------------------------------ tables */

        if (! Schema::hasTable('ai_providers')) {
            Schema::create('ai_providers', function (Blueprint $table) {
                $table->id();
                $table->string('name', 80);
                $table->string('code', 40)->unique();
                $table->string('driver', 30)->default('openai');
                $table->string('base_url', 255)->nullable();
                $table->text('api_key')->nullable();
                $table->string('model', 120)->nullable();
                $table->decimal('temperature', 4, 2)->nullable()->default(0.40);
                $table->unsignedInteger('max_tokens')->nullable()->default(900);
                $table->boolean('is_enabled')->default(false);
                $table->boolean('is_default')->default(false);
                $table->unsignedSmallInteger('sort_order')->default(0);
                $table->timestamp('last_tested_at')->nullable();
                $table->boolean('last_test_ok')->nullable();
                $table->string('last_test_message', 500)->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('chat_departments')) {
            Schema::create('chat_departments', function (Blueprint $table) {
                $table->id();
                $table->string('name', 100);
                $table->string('slug', 50)->unique();
                $table->string('description', 255)->nullable();
                $table->text('system_prompt')->nullable();
                $table->string('keywords', 1000)->nullable();
                $table->unsignedBigInteger('ai_provider_id')->nullable()->index();
                $table->boolean('is_default')->default(false);
                $table->boolean('is_active')->default(true);
                $table->unsignedSmallInteger('sort_order')->default(0);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('chat_knowledge')) {
            Schema::create('chat_knowledge', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('department_id')->nullable()->index();
                $table->string('category', 80)->nullable();
                $table->string('question', 500);
                $table->text('answer');
                $table->string('keywords', 1000)->nullable();
                $table->unsignedTinyInteger('priority')->default(0);
                $table->boolean('is_active')->default(true);
                $table->unsignedInteger('usage_count')->default(0);
                $table->timestamps();
                $table->index(['is_active', 'department_id']);
            });
        }

        if (! Schema::hasTable('chat_conversations')) {
            Schema::create('chat_conversations', function (Blueprint $table) {
                $table->id();
                $table->string('token', 64)->unique();
                $table->string('visitor_name', 100)->nullable();
                $table->string('visitor_email', 150)->nullable();
                $table->string('visitor_phone', 30)->nullable();
                $table->unsignedBigInteger('user_id')->nullable()->index();
                $table->unsignedBigInteger('department_id')->nullable()->index();
                $table->unsignedBigInteger('assigned_to')->nullable()->index();
                $table->unsignedBigInteger('order_id')->nullable();
                $table->string('mode', 10)->default('manual');       // auto | manual
                $table->string('status', 12)->default('open');       // open | closed
                $table->boolean('ai_active')->default(false);
                $table->boolean('needs_human')->default(false);
                $table->unsignedInteger('unread_for_admin')->default(0);
                $table->unsignedInteger('unread_for_visitor')->default(0);
                $table->timestamp('last_message_at')->nullable()->index();
                $table->string('last_message_preview', 255)->nullable();
                $table->string('visitor_ip', 45)->nullable();
                $table->string('visitor_agent', 255)->nullable();
                $table->string('page_url', 255)->nullable();
                $table->timestamp('closed_at')->nullable();
                $table->timestamps();
                $table->index(['status', 'needs_human']);
            });
        }

        if (! Schema::hasTable('chat_messages')) {
            Schema::create('chat_messages', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('conversation_id');
                $table->string('sender', 10);                        // visitor | staff | ai | system
                $table->text('body');
                $table->json('meta')->nullable();
                $table->unsignedBigInteger('admin_id')->nullable();
                $table->boolean('is_read')->default(false);
                $table->timestamps();
                $table->index(['conversation_id', 'id']);
            });
        }

        /* --------------------------------------------------------- permissions */

        $superAdminRoleId = DB::table('roles')->where('key', 'admin')->value('id');
        if (! $superAdminRoleId) {
            $superAdminRoleId = DB::table('roles')->where('is_admin_role', true)->orderBy('id')->value('id');
        }

        $permissions = [
            'livechat.view' => ['View live chat inbox and conversations', 'support'],
            'livechat.manage' => ['Manage live chat settings, departments, AI providers and university', 'support'],
        ];

        foreach ($permissions as $key => [$name, $group]) {
            $id = DB::table('permissions')->where('key', $key)->value('id');
            if ($id) {
                DB::table('permissions')->where('id', $id)->update(['name' => $name, 'group' => $group, 'updated_at' => $now]);
            } else {
                $id = DB::table('permissions')->insertGetId([
                    'key' => $key, 'name' => $name, 'group' => $group, 'created_at' => $now, 'updated_at' => $now,
                ]);
            }
            if ($superAdminRoleId && ! DB::table('role_permission')->where('role_id', $superAdminRoleId)->where('permission_id', $id)->exists()) {
                DB::table('role_permission')->insert(['role_id' => $superAdminRoleId, 'permission_id' => $id]);
            }
        }

        /* ------------------------------------------------------------ settings */

        $settings = [
            'livechat_enabled' => '0',
            'livechat_auto' => '0',
            'livechat_ai_name' => 'UniBot',
            'livechat_widget_title' => 'Universe Tech Support',
            'livechat_widget_subtitle' => 'AI assistant - replies instantly',
            'livechat_welcome' => 'Hi! Welcome to Universe Tech. I am UniBot - ask me about products, prices, delivery, orders or payments. আমি বাংলা ও English দুভাবেই সাহায্য করতে পারি।',
            'livechat_handover_message' => 'Connecting you with a human support agent - please hold on a moment.',
            'livechat_fallback_message' => 'I am having trouble reaching the AI service right now. A support agent will reply here shortly.',
            'livechat_panel_side' => 'left',
            'livechat_launcher_side' => 'right',
            'livechat_panel_width' => '440',
            'livechat_panel_height' => '100',
            'livechat_theme_primary' => '#f26522',
            'livechat_theme_header_text' => '#ffffff',
            'livechat_theme_bg' => '#ffffff',
            'livechat_theme_text' => '#232a33',
            'livechat_theme_bot_bubble' => '#f1f3f6',
            'livechat_theme_user_bubble' => '#f26522',
            'livechat_theme_user_text' => '#ffffff',
            'livechat_knowledge_top_k' => '4',
            'livechat_tool_rounds' => '2',
            'livechat_allow_order_create' => '1',
        ];

        foreach ($settings as $key => $value) {
            if (! DB::table('settings')->where('key', $key)->exists()) {
                DB::table('settings')->insert(['key' => $key, 'value' => $value, 'group' => 'livechat', 'created_at' => $now, 'updated_at' => $now]);
            }
        }

        /* --------------------------------------------------------- AI providers */

        $providers = [
            ['OpenAI', 'openai', 'openai', 'https://api.openai.com/v1', 'gpt-4o-mini', 1, 1],
            ['Google Gemini', 'gemini', 'gemini', 'https://generativelanguage.googleapis.com/v1beta', 'gemini-2.0-flash', 2, 0],
            ['xAI Grok', 'grok', 'openai', 'https://api.x.ai/v1', 'grok-2-latest', 3, 0],
            ['Mistral AI', 'mistral', 'openai', 'https://api.mistral.ai/v1', 'mistral-small-latest', 4, 0],
            ['DeepSeek', 'deepseek', 'openai', 'https://api.deepseek.com/v1', 'deepseek-chat', 5, 0],
            ['Anthropic Claude', 'anthropic', 'anthropic', 'https://api.anthropic.com/v1', 'claude-sonnet-4-5', 6, 0],
            ['OpenRouter', 'openrouter', 'openai', 'https://openrouter.ai/api/v1', 'openai/gpt-4o-mini', 7, 0],
            ['Custom (OpenAI-compatible)', 'custom', 'openai', '', '', 8, 0],
        ];

        foreach ($providers as [$name, $code, $driver, $baseUrl, $model, $sort, $default]) {
            if (! DB::table('ai_providers')->where('code', $code)->exists()) {
                DB::table('ai_providers')->insert([
                    'name' => $name,
                    'code' => $code,
                    'driver' => $driver,
                    'base_url' => $baseUrl !== '' ? $baseUrl : null,
                    'model' => $model !== '' ? $model : null,
                    'temperature' => 0.40,
                    'max_tokens' => 900,
                    'is_enabled' => 0,
                    'is_default' => $default,
                    'sort_order' => $sort,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }

        /* ---------------------------------------------------------- departments */

        $departments = [
            [
                'Sales & Product Advice', 'sales',
                'Product recommendations, prices, live stock and buying help',
                'You are the Sales & Product Advice specialist for Universe Tech (Bangladesh tech mega-store). Help customers choose the right product for their budget and needs - laptops, desktops, components, monitors, phones, accessories, gaming gear, office equipment, appliances. Always call search_products to check live prices and stock before quoting a price or recommending a product; never invent prices or stock. Compare options, mention warranty months, suggest alternatives within budget, and when the customer is ready to buy, guide them to place the order (confirm all details, then use create_order if order creation is enabled).',
                'price,price koto,dam,দাম,দাম কত,stock,available,ache,buy,buy korbo,purchase,laptop,ল্যাপটপ,desktop,monitor,মনিটর,phone,মোবাইল,product,recommend,which,compare,difference,offer,discount,কিনব,search,খুঁজছি,looking for,pc,গেমিং,gaming,accessories,printer,camera,router',
                1, 1,
            ],
            [
                'Orders & Delivery', 'orders',
                'Order status, delivery time, shipping charges, cancellations, returns and refunds',
                'You are the Orders & Delivery specialist for Universe Tech. Use lookup_order to check the real order status before answering any question about a specific order. Know the policies: delivery inside Dhaka 1-2 working days, outside Dhaka 2-4 working days; delivery charge ৳70 inside Dhaka and ৳130 outside, FREE delivery on orders of ৳5,000 or more; Cash on Delivery (COD) nationwide; returns within 7 days for wrong/damaged items (unused, original box); warranty-period defects go through the service centre; refunds take 3 working days after the item reaches the hub for COD orders. You can create a new order with create_order when the customer confirms all details (if enabled). For cancellations after shipping, RMA escalations or anything you cannot do yourself, explain the self-service steps or call handover.',
                'order,orders,order no,order number,track,tracking,kobe,কবে,ship,shipping,courier,delivery,ডেলিভারি,return,refund,exchange,cancel,batal,বাতিল,damaged,wrong,missing,rma,replacement,invoice,রিটার্ন,অর্ডার,address,ঠিকানা',
                2, 0,
            ],
            [
                'Payments & Billing', 'payments',
                'bKash, Nagad, bank transfer, cards, COD and payment verification',
                'You are the Payments & Billing specialist for Universe Tech. Live methods: Cash on Delivery (COD), bKash Manual, Nagad Manual and Bank Transfer (customer sends money first, then submits sender number + TrxID + screenshot on the payment page; the accounts team verifies it, usually within a few working hours and max 24 hours). Card and online gateways (SSLCommerz, bKash PGW, Nagad PGW, Stripe, PayPal) appear at checkout only when enabled for the store. Help with payment verification status, failed payments, refunds, double charges and transaction issues. Use lookup_order to check an order payment status when the customer gives an order number. NEVER ask for PIN, OTP, password or full card numbers. If a payment needs manual review, a refund is stuck or money was deducted without an order, call handover.',
                'payment,pay,paid,bkash,bikash,বিকাশ,nagad,নগদ,rocket,bank,ব্যাংক,card,visa,mastercard,sslcommerz,stripe,paypal,cod,cash on delivery,transaction,trxid,trx id,screenshot,verify,verification,refund,পেমেন্ট,charge,charged,coupon,কুপন,reward,points,পয়েন্ট',
                3, 0,
            ],
            [
                'Technical Support & Warranty', 'support',
                'Warranty claims, servicing, repairs, troubleshooting, installation and drivers',
                'You are the Technical Support & Warranty specialist for Universe Tech. Help customers troubleshoot devices step by step (power, display, cables, RAM, drivers, OS setup, BIOS, reset, overheating, battery). Explain warranty: warranty months are shown on each product page (typically 12 months); warranty is jointly provided by the fulfilling hub and Universe Tech; manufacturing defects are repaired or replaced through the service centre in 7-14 working days; diagnosis is free within warranty; physical/liquid damage and broken seals are not covered. Service is booked via the Service Center page or hotline 16793. Use lookup_order when you need the order details. For repairs, RMA or replacement decisions, collect the order number and hand over to a human agent when a technician must act.',
                'warranty,ওয়ারেন্টি,service,servicing,repair,broken,not working,problem,issue,error,fix,troubleshoot,driver,install,installation,setup,claim,technician,replace,dead,display,no power,overheat,সার্ভিস,মেরামত,format,battery,চার্জ,slow,reset',
                4, 0,
            ],
            [
                'Account & Vendor Help', 'account',
                'Login, registration, passwords, rewards, wishlist and selling on Universe Tech',
                'You are the Account & Vendor Help specialist for Universe Tech. Help with login/registration issues, password reset (Forgot Password link on the login page; single-use reset email from support@universetech.com), profile and address management, wishlist, reward points (1 point per ৳100 ordered; 10 points for each approved review), and vendor onboarding (Sell on Universe Tech at /vendor/register; verified hubs need trade licence and NID; platform commission 7.5%; payouts after approval). NEVER ask for passwords or OTPs. Escalate account access problems, locked accounts, vendor verification decisions and payout problems to a human agent with handover.',
                'account,একাউন্ট,login,log in,sign in,password,পাসওয়ার্ড,forgot,reset,register,রেজিস্টার,sign up,otp,profile,address,wishlist,reward,points,review,রিভিউ,vendor,ভেন্ডর,seller,sell,shop,hub,commission,কমিশন,payout,merchant,locked',
                5, 0,
            ],
        ];

        foreach ($departments as [$name, $slug, $description, $prompt, $keywords, $sort, $isDefault]) {
            if (! DB::table('chat_departments')->where('slug', $slug)->exists()) {
                DB::table('chat_departments')->insert([
                    'name' => $name,
                    'slug' => $slug,
                    'description' => $description,
                    'system_prompt' => $prompt,
                    'keywords' => $keywords,
                    'ai_provider_id' => null,
                    'is_default' => $isDefault,
                    'is_active' => 1,
                    'sort_order' => $sort,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }

        /* ------------------------------------------- Live Chat University seeds */

        if (DB::table('chat_knowledge')->count() > 0) {
            return; // never duplicate an existing knowledge base
        }

        $deptIds = DB::table('chat_departments')->pluck('id', 'slug')->all();

        // [dept, category, question, answer, keywords, priority]
        $knowledge = [
            /* ---- Orders & Delivery ---- */
            ['orders', 'Delivery', 'How long does delivery take?', 'Inside Dhaka: 1-2 working days. Outside Dhaka: 2-4 working days. Orders confirmed before 4 PM usually ship the same or the next working day.', 'delivery time,how long,koto din,কত দিন,how many days,delivery,deliver,kobe,কবে', 5],
            ['orders', 'Delivery', 'What is the delivery charge?', 'Inside Dhaka ৳70, outside Dhaka ৳130. Orders of ৳5,000 or more get FREE delivery.', 'delivery charge,delivery fee,shipping cost,ডেলিভারি চার্জ,ডেলিভারি খরচ,delivery koto,কত টাকা ডেলিভারি,free delivery,ফ্রি ডেলিভারি', 5],
            ['orders', 'Payment', 'Is cash on delivery available?', 'Yes, Cash on Delivery (COD) is available all over Bangladesh. Pay the rider in cash when the parcel arrives; you can also hand over bKash/Nagad cash-out on delivery where supported.', 'cod,cash on delivery,ক্যাশ অন ডেলিভারি,pay on delivery,cash,ক্যাশ', 5],
            ['orders', 'Tracking', 'How can I track my order?', 'Sign in and open My Account → Orders, or give me your order number (UT-YYYY-NNNNN) or the phone number used for the order and I will check the latest status for you.', 'track,tracking,order status,track order,অর্ডার ট্র্যাক,where is my order,কোথায় আমার অর্ডার,order kothay,order number', 5],
            ['orders', 'Cancel', 'Can I cancel my order?', 'You can cancel free of charge while the order is still pending or confirmed - call 16793 or ask me here before it ships. Once shipped or out for delivery it cannot be cancelled; you can refuse delivery or use the return process.', 'cancel,cancellation,cancel order,অর্ডার বাতিল,batal,বাতিল', 4],
            ['orders', 'Address', 'Can I change the delivery address after ordering?', 'Yes, if the order has not shipped yet - call 16793 immediately with your order number. After the courier picks it up, only a re-delivery is possible.', 'change address,wrong address,delivery address,edit address,ঠিকানা,ঠিকানা পরিবর্তন', 3],
            ['orders', 'Returns', 'What if I receive a damaged or wrong product?', 'Report it within 7 days and keep the item unused with the original box and accessories. Open My Account → Order → Request Return/Replacement with a photo; a hub agent calls to schedule pickup. Every accepted request gets an RMA number (RA-YYYY-NNNNN).', 'damaged,wrong product,wrong item,broken box,ভুল পণ্য,ক্ষতিগ্রস্ত,replace,replacement,damaged product', 5],
            ['orders', 'Returns', 'What is your return policy?', 'Within 7 days: return an unused item in its original box for a wrong model, wrong item, or damage seen at delivery. Within the warranty period: manufacturing defects are repaired or replaced via the service centre. Software licence keys, opened seals (SSD, RAM, software) and physical damage are not returnable.', 'return policy,return,রিটার্ন,ফেরত,refund policy,exchange,policy', 4],
            ['orders', 'Returns', 'How do I request a return or replacement?', 'Go to My Account → Order → Request Return/Replacement, pick the item and reason, and submit. A hub agent calls you to schedule pickup. You can also ask me and I will connect you with a human agent.', 'request return,return request,replacement request,ফেরত দিব,রিটার্ন করব', 3],
            ['orders', 'Returns', 'When will I get my refund?', 'Refunds go back through the original payment method. For COD orders we send a bank or bKash transfer within 3 working days after the item reaches the hub.', 'refund,refund time,টাকা ফেরত,money back,when refund,কবে টাকা ফেরত', 4],
            ['orders', 'Returns', 'What is an RMA number?', 'Every accepted return or replacement request gets an RMA number (RA-YYYY-NNNNN). Always quote it in calls, chat or email so the team can find your case quickly.', 'rma,rma number,ra-,rma ki', 2],
            ['orders', 'Delivery', 'Can I order from Chattogram or Sylhet?', 'Yes - we deliver across all 64 districts from our hubs in Dhaka, Chattogram and Sylhet. Your order is fulfilled by the nearest hub that has the item in stock.', 'chattogram,ctg,sylhet,outside dhaka,ঢাকার বাইরে,district,জেলা,all bangladesh', 3],
            ['orders', 'Delivery', 'Can I pick up my order from a branch?', 'You can ask for showroom pickup at our Dhaka (Bijoy Sarani), Chattogram (GEC Circle) or Sylhet (Zindabazar) hub - call 16793 after ordering and the hub team will arrange it.', 'pickup,pick up,showroom,branch,দোকান থেকে,নিজে নিব', 2],
            ['orders', 'Delivery', 'Do you deliver to my area?', 'We deliver nationwide - all 64 districts of Bangladesh, including villages and remote areas, through our courier partners.', 'deliver to my area,nationwide,anywhere,সারা দেশে,delivery area,গ্রামে', 3],
            ['orders', 'Delivery', 'What time does the courier deliver?', 'Couriers usually deliver between 10 AM and 8 PM. The delivery person will call the phone number on the order before arriving - keep it switched on.', 'what time delivery,delivery man,courier call,কখন ডেলিভারি,dilevery time', 2],
            ['orders', 'Ordering', 'Can I order by phone?', 'Yes - call the hotline 16793 (9 AM to 9 PM) and the team will place the order for you. You can also simply continue here in chat and I can create the order for you once you confirm the details.', 'order by phone,phone order,hotline,16793,ফোনে অর্ডার', 2],
            ['orders', 'Delivery', 'Is there a minimum order amount?', 'There is no minimum order value. Delivery is FREE on orders of ৳5,000 or more.', 'minimum order,min order,minimum,taka koto lagbe,free delivery,ফ্রি ডেলিভারি', 2],
            ['orders', 'Orders', 'How do I see my order history?', 'Sign in and open My Account → Orders - it lists every order with status, items, invoice and the Return/Replacement request button.', 'order history,my orders,amar order,invoice,আমার অর্ডার', 2],
            ['orders', 'Tracking', 'What do the order statuses mean?', 'Pending = placed, waiting for confirmation. Confirmed = accepted by the hub. Processing = being packed. Shipped = with the courier. Delivered = handed over. Cancelled = cancelled before delivery. Returned = sent back to the hub.', 'order status,pending,confirmed,processing,shipped,delivered,status mane', 2],

            /* ---- Payments & Billing ---- */
            ['payments', 'Methods', 'What payment methods do you accept?', 'Cash on Delivery (COD), bKash Manual, Nagad Manual and Bank Transfer are live. Card and online payment methods (SSLCommerz, Stripe, PayPal) appear at checkout when the store enables them.', 'payment method,payment methods,how to pay,payment,pay,পেমেন্ট,কিভাবে পেমেন্ট,bikash,bkash,বিকাশ,nagad,নগদ,card,cod', 5],
            ['payments', 'bKash', 'How does bKash manual payment work?', 'Choose bKash — Manual at checkout. On the payment page send the total to the bKash number shown using Send Money, then submit the sender number, TrxID and a screenshot. Our accounts team verifies it and your order moves to processing.', 'bkash,bikash,বিকাশ,bkash manual,send money,bkash payment,bikash e pay', 4],
            ['payments', 'Nagad', 'How does Nagad manual payment work?', 'Choose Nagad — Manual at checkout. Send the total to the Nagad number shown on the payment page, then submit your sender number, TrxID and screenshot. Our team checks it and confirms the order.', 'nagad,nagad manual,নগদ,nagad payment', 4],
            ['payments', 'Bank', 'How do I pay by bank transfer?', 'Choose Bank Transfer at checkout. On the payment page you will see our bank name, account name and account number - transfer the total, then submit the account number you sent from, the transaction reference and a screenshot.', 'bank transfer,bank,ব্যাংক,account number,transfer,bank payment', 3],
            ['payments', 'Verification', 'My payment is awaiting verification - what now?', 'That is normal for bKash, Nagad and Bank manual payments. Our accounts team checks the TrxID and screenshot, usually within a few working hours (maximum 24 hours on holidays). You will see a payment confirmation once approved.', 'awaiting verification,payment pending,verify payment,পেমেন্ট ভেরিফাই,not verified,payment approve', 4],
            ['payments', 'Verification', 'I sent the money but my order still shows unpaid', 'Please check that you submitted the TrxID and screenshot on the order payment page. If you already did and it has been more than 24 hours, ask me to connect you to a payments agent with your order number.', 'paid but unpaid,payment not showing,money sent,taka dicchi,payment hoy nai', 4],
            ['payments', 'COD', 'Can I pay with bKash or Nagad on delivery?', 'Yes - many customers pay the rider through bKash or Nagad cash-out on delivery where supported. For COD the default is cash on delivery.', 'pay on delivery,bkash delivery,rider,bkash cash out,delivery te bkash', 2],
            ['payments', 'Cards', 'Do you accept cards or online payment?', 'Card and online gateways (SSLCommerz cards and MFS, bKash PGW, Nagad PGW, Stripe, PayPal) appear at checkout only when enabled for the store. If you do not see them, use Cash on Delivery or a manual mobile banking payment.', 'card,visa,mastercard,online payment,sslcommerz,stripe,paypal,credit card,debit card', 3],
            ['payments', 'Security', 'Is it safe to pay online?', 'Yes. Manual payments are verified by our accounts team, and hosted gateways use the provider secure page. We never ask for your PIN, OTP or full card number - not in chat and not by phone.', 'safe,secure,scam,fraud,otp,pin,card number', 3],
            ['payments', 'Refunds', 'I was charged twice or the amount is wrong', 'Sorry about that. Keep the transaction IDs and ask me to connect you to a payments agent - after verification the extra amount is refunded to the source within 3-5 working days.', 'charged twice,double payment,wrong amount,duibar,twice,ভুল টাকা', 2],
            ['payments', 'Refunds', 'How do refunds work for COD orders?', 'For COD orders, refunds are sent by bank or bKash transfer within 3 working days after the returned item reaches the hub.', 'cod refund,cash refund,refund cod,ক্যাশ ফেরত', 2],
            ['payments', 'Invoice', 'Do I get a receipt or invoice?', 'Yes - every confirmed order has an invoice in My Account → Orders → Order details, and the POS counter gives a printed receipt for showroom purchases.', 'invoice,receipt,voucher,রশিদ,bill', 2],
            ['payments', 'bKash', 'What is a TrxID and where do I find it?', 'The TrxID is the transaction ID shown in your bKash, Nagad or bank confirmation SMS. Paste it exactly on the payment page so our team can match your payment.', 'trxid,trx id,transaction id,transaction', 3],
            ['payments', 'Coupons', 'Can I use a coupon code?', 'Yes - enter a valid coupon code in the cart or tell me your code. A coupon gives a discount or free delivery depending on the campaign. Only one coupon can be applied per order.', 'coupon,promo,voucher code,discount code,কুপন,কুপন কোড', 3],
            ['payments', 'Rewards', 'How do reward points work?', 'You earn 1 reward point for every ৳100 ordered and 10 points for each approved product review. Points are shown in My Account and can be used for discounts and coupons later.', 'reward,points,reward points,পয়েন্ট,রিওয়ার্ড,reward ki', 2],

            /* ---- Sales & Product Advice ---- */
            ['sales', 'Search', 'How do I find a product?', 'Tell me what you need - category, budget and use - or type a product name (for example laptop, monitor, RTX). You can also use the search bar at the top of the site.', 'find product,search,খুঁজছি,looking for,product khujchi,chai,dorkar,দরকার', 3],
            ['sales', 'Laptops', 'Do you have laptops in stock?', 'Yes, laptop stock changes daily across our hubs. Tell me your budget and use (office, student, gaming, creator) and I will search live stock and prices for you.', 'laptop,ল্যাপটপ,notebook,laptop stock,laptop ache,laptop price', 5],
            ['sales', 'Desktop', 'Do you sell desktops and custom PCs?', 'Yes - branded desktops and all components for a custom build. For a custom PC tell me your budget and purpose, or use the PC Builder page to pick compatible parts.', 'desktop,pc,custom pc,build pc,কম্পিউটার,পিসি,pc builder', 4],
            ['sales', 'Gaming', 'Do you have gaming PCs and accessories?', 'Yes - gaming laptops, desktops, graphics cards, monitors, keyboards, mice and headsets. Tell me your budget and the games you play and I will recommend in-stock options.', 'gaming,gamer,গেমিং,rtx,graphics card,gpu,gaming laptop', 3],
            ['sales', 'Monitors', 'Do you have monitors?', 'Yes - office, gaming and 4K monitors. Tell me the size and budget (for example 24-inch under ৳20,000) and I will check current stock and prices.', 'monitor,মনিটর,display,screen,24 inch,27 inch', 3],
            ['sales', 'Phones', 'Do you sell phones and tablets?', 'Yes - smartphones, tablets and accessories from popular brands. Tell me your budget or the model name and I will search live stock.', 'phone,mobile,tablet,ফোন,মোবাইল,ট্যাব,smartphone', 3],
            ['sales', 'Office', 'Do you have printers and office equipment?', 'Yes - printers, scanners, projectors, shredders and office supplies. Ask me for the type and budget and I will check the hubs.', 'printer,projector,scanner,office equipment,প্রিন্টার,photocopier', 2],
            ['sales', 'Networking', 'Do you have networking products?', 'Yes - routers, switches, access points, network cables and security cameras. Tell me the coverage or port count you need.', 'router,switch,networking,wifi,camera,cctv,নেটওয়ার্কিং,access point', 2],
            ['sales', 'Software', 'Do you sell software?', 'Yes - Windows, Office, antivirus and other licensed software. Note that licence keys are non-returnable once delivered or opened.', 'software,windows,office,antivirus,license,লাইসেন্স', 2],
            ['sales', 'Originality', 'Are the products original?', 'Yes - every product comes from verified hubs and is brand-new and original with official warranty. Any open-box or refurbished item is clearly labelled on the product page.', 'original,genuine,authentic,অরিজিনাল,নকল,real product', 3],
            ['sales', 'Price', 'What is the price of a product?', 'Tell me the product name or model and I will fetch today live price and stock from our hubs. Prices are in BDT (৳) and include the product only - delivery is ৳70 inside Dhaka / ৳130 outside (free over ৳5,000).', 'price,price koto,দাম,দাম কত,koto,koto taka,cost,how much', 5],
            ['sales', 'Offers', 'Do you offer discounts or offers?', 'Yes - check the Offers page for current deals, and coupon codes give extra discounts. Tell me what you are buying and I will mention the best available option.', 'discount,offer,offers,ছাড়,sale,promotion,deal,কম দামে', 3],
            ['sales', 'Compare', 'Can I compare two products?', 'Yes - add products to Compare (the button on each product card) or tell me the two models and I will compare specs, price and warranty from the catalog.', 'compare,comparison,vs,difference,পার্থক্য,konta bhalo,which is better', 3],
            ['sales', 'Advice', 'Can you help me choose a laptop within my budget?', 'Absolutely - share your budget, main use (office, student, programming, gaming, design), preferred screen size and brand if any. I will search stock and suggest the best 2-3 options.', 'suggest,recommend,which laptop,budget,কোন ল্যাপটপ,পরামর্শ,bujhe dao,kon ta', 4],
            ['sales', 'Originality', 'Do you sell used or refurbished products?', 'Universe Tech focuses on new, genuine products from verified hubs. Any open-box or refurbished item is marked clearly on the product page.', 'used,second hand,refurbished,পুরাতন,old', 2],
            ['sales', 'Warranty', 'What warranty do products come with?', 'Each product page shows its warranty months (typically 12 months; varies by brand and category). Warranty is jointly provided by the fulfilling hub and Universe Tech.', 'warranty,ওয়ারেন্টি,guarantee,warranty koto', 3],
            ['sales', 'EMI', 'Can I buy in installments or EMI?', 'EMI depends on your card bank and is not always available. For bank EMI offers call the hotline 16793 or ask for a human agent to check with the sales team.', 'emi,installment,কিস্তি,installment,kisti', 2],
            ['sales', 'Showroom', 'Where are your showrooms?', 'Head office: 124/1 Block-D, Level 7, Bijoy Sarani, Dhaka 1215 (01711-000111). Chattogram: House 42, GEC Circle, Chattogram 4000 (01711-000222). Sylhet: Shop 15, Zindabazar Point, Sylhet 3100 (01711-000333).', 'showroom,branch,address,location,অফিস,ঠিকানা,shop,dokan,কোথায় দোকান', 3],
            ['sales', 'Contact', 'What is the hotline and support email?', 'Hotline: 16793 (9 AM to 9 PM, every day). Email: support@universetech.com.', 'hotline,contact,phone number,email,হটলাইন,যোগাযোগ,number', 3],
            ['sales', 'Laptops', 'Do you have laptops for students?', 'Yes - student laptops start from budget-friendly models that are good for browsing, Office and online classes. Share your budget and I will list in-stock options.', 'student,study,college,university,পড়াশোনা,student laptop', 3],
            ['sales', 'Components', 'Do you sell components like RAM, SSD or graphics cards?', 'Yes - processors, motherboards, RAM, SSDs, graphics cards, power supplies, casings and coolers. Tell me the model or specs and I will check live stock.', 'ram,ssd,gpu,processor,cpu,motherboard,psu,casing,component,কম্পোনেন্ট,grafics card', 3],
            ['sales', 'Accessories', 'Do you have accessories?', 'Yes - keyboards, mice, headsets, webcams, USB hubs, cables, laptop bags and more. Tell me what you need and I will search.', 'keyboard,mouse,headset,accessories,এক্সেসরিজ,bag,webcam', 2],
            ['sales', 'Power', 'Do you have UPS or power backup products?', 'Yes - UPS, IPS, generators and power supplies. Tell me what you want to run and for how long, and I will suggest the right capacity.', 'ups,ips,power,backup,জেনারেটর,generator', 2],
            ['sales', 'Appliances', 'Do you sell TVs and home appliances?', 'Yes - LED TVs and home appliances are in the Appliance and Lifestyle categories. Ask me for brand, size and budget.', 'tv,television,appliance,fridge,ac,টিভি,ফ্রিজ', 2],

            /* ---- Technical Support & Warranty ---- */
            ['support', 'Troubleshooting', 'My product is not working - what should I do?', 'Sorry to hear that. Please do the basic checks first (power cable, switch, battery, display cable) and tell me the product and exactly what happens. If it arrived dead on arrival, report it within 7 days for a replacement.', 'not working,dead,no power,কাজ করছে না,চালু হচ্ছে না,broken,problem,issue,problem hocche', 5],
            ['support', 'Warranty', 'How do I claim warranty?', 'Warranty covers manufacturing defects during the warranty period shown on the product page. Open the Service Center page or call 16793 with your order number (and RMA if issued); faults are repaired or replaced in 7-14 working days.', 'warranty claim,claim,warranty,ওয়ারেন্টি ক্লেইম,service center,সার্ভিস সেন্টার,claim korbo', 4],
            ['support', 'Repair', 'How long does a repair take?', 'Service centre processing is usually 7-14 working days after the product reaches the hub, depending on parts availability from the brand.', 'repair time,how long repair,মেরামত,repair koto din,service time', 3],
            ['support', 'Service', 'How do I book a service request?', 'Call the hotline 16793 or open the Service Center page and submit a service request with your order number and the problem. A technician will call you back.', 'service request,book service,servicing,সার্ভিস,technician,service book', 3],
            ['support', 'Troubleshooting', 'My laptop is overheating - what can I do?', 'Clean the vents and fan, keep the laptop on a hard flat surface, and check for dust build-up. If it shuts down or gets very hot during normal use, it may need thermal servicing - book a service request or ask for a human agent.', 'overheat,overheating,hot,heating,গরম,heat,too hot', 3],
            ['support', 'Troubleshooting', 'My laptop battery does not charge', 'Check the charger and cable, try another socket, and do an EC/battery reset if your model has one (usually a pinhole button). If the battery is swollen or physically damaged, stop using it and contact service immediately.', 'battery,charge,charging,চার্জ,ব্যাটারি,charge hocche na', 3],
            ['support', 'Troubleshooting', 'My desktop has no display or does not power on', 'Check the switch at the back of the power supply, the wall socket, and make sure the monitor cable is plugged into the graphics card (not the motherboard). If the fans spin but there is no display, reseat the RAM. Still stuck - book a service request.', 'no display,no power,desktop not start,does not turn on,boot,ডিসপ্লে,on hocche na', 3],
            ['support', 'Software', 'How do I install Windows and drivers?', 'Install Windows from a USB made with the official Media Creation Tool, then install drivers from the brand support site or Windows Update. Our hub can also do it for you - ask for a service request.', 'install windows,drivers,format,operating system,windows install,driver boshabo', 2],
            ['support', 'Monitor', 'My monitor has dead pixels or lines on the screen', 'Report it within 7 days of delivery with photos for a replacement review. Within warranty, dead pixels and lines are handled by the brand warranty policy - book a service request.', 'dead pixel,line on screen,monitor problem,স্ক্রিনে দাগ,display problem', 2],
            ['support', 'Warranty', 'Does warranty cover physical damage?', 'No - accidental or physical damage, liquid damage, burnt boards from voltage fluctuations and broken seals are not covered by standard warranty. You can still get a paid repair at our service centre.', 'physical damage,liquid damage,ভাঙা,water damage,damage warranty,porse', 3],
            ['support', 'Warranty', 'Is the warranty void if I open the product?', 'Do not break the manufacturer seal. Products with broken seals (SSD, RAM, software and sealed devices) are not accepted for return, and unauthorised opening may void the warranty.', 'seal,void,warranty void,open,seal broken,সিল', 2],
            ['support', 'Service', 'Where is the service center?', 'Our service centre runs from the Dhaka head office at Bijoy Sarani, with drop-off points at our Chattogram and Sylhet hubs. Call 16793 to book a drop-off.', 'service center,service centre,সার্ভিস সেন্টার,repair center,service point', 3],
            ['support', 'Service', 'Can I get remote help for software problems?', 'Yes - for software, setup or driver issues a technician can guide you over the phone or a remote session. Ask me for a human agent to arrange it.', 'remote,anydesk,teamviewer,phone help,remote support,online help', 2],
            ['support', 'Warranty', 'Is diagnosis free under warranty?', 'Yes - diagnosis is free for devices within warranty. Only non-warranty parts (or physical and liquid damage) cost extra, and the service centre quotes you before doing any work.', 'diagnosis,free check,checking charge,diagnosis free', 2],
            ['support', 'Software', 'How can I reset my Windows laptop?', 'Open Settings → System → Recovery → Reset this PC, choose Keep my files, and sign in again after the reset. Back up important data first. If the reset fails, book a service request.', 'reset,reset windows,windows reset,format,reinstall', 2],
            ['support', 'Software', 'Why is my new PC slow?', 'Check that the monitor cable is in the graphics card port, set the Windows power plan to High Performance, install the latest drivers and keep some free disk space. Tell me the specs and I will advise.', 'slow,lag,performance,স্লো,slow pc,performance problem', 2],

            /* ---- Account & Vendor Help ---- */
            ['account', 'Registration', 'How do I create an account?', 'Click Register at the top - name, mobile number, email and a password (minimum 8 characters). An account lets you track orders, manage wishlist, write reviews and collect reward points.', 'register,sign up,create account,রেজিস্টার,একাউন্ট খুলব,new account,account create', 4],
            ['account', 'Login', 'I forgot my password', 'On the login page click Forgot Password, enter your email, and open the reset link sent from support@universetech.com (check Spam too). The link is single-use. Still stuck - call 16793.', 'forgot password,reset password,পাসওয়ার্ড ভুলে,password bhule,can not login,password reset', 5],
            ['account', 'Profile', 'How do I update my address?', 'Sign in and open My Account → Addresses. You can add several addresses and set a default one so checkout is prefilled.', 'update address,addresses,ঠিকানা পরিবর্তন,profile,address change,my address', 2],
            ['account', 'Reviews', 'How do I write a review?', 'Open the product page → Reviews → write your rating and review. Reviews appear after moderation, and each approved review earns 10 reward points.', 'review,rating,রিভিউ,comment,review lekha,feedback', 3],
            ['account', 'Wishlist', 'How do I use my wishlist?', 'Tap the heart on any product to add it to your Wishlist (My Account → Wishlist) and come back to it later.', 'wishlist,favourite,favorite,save product,উইশলিস্ট,pore kinbo', 2],
            ['account', 'Login', 'I cannot log in to my account', 'Check the mobile/email and password (is Caps Lock on?) or use Forgot Password. If your account is locked or disabled, call 16793 or ask me to connect you with an agent.', 'can not login,login problem,লগইন হচ্ছে না,login hoy na,account locked', 4],
            ['account', 'Vendor', 'How do I sell on Universe Tech?', 'Apply as a vendor from Sell on Universe Tech (/vendor/register) with your shop name, trade licence and NID. Our team verifies your documents; approved hubs get stock, orders, payouts and their own dashboard.', 'sell,sell on universe,vendor,seller,merchant,ভেন্ডর,বিক্রি,shop open,dokan khulbo,partner', 4],
            ['account', 'Vendor', 'How much commission does the platform take?', 'The platform commission is 7.5% on each sale of an approved hub. Details are shown in the vendor dashboard, and payouts are settled after the payout request is approved.', 'commission,vendor fee,কমিশন,platform charge,commission koto', 3],
            ['account', 'Vendor', 'How do vendor payouts work?', 'Approved hubs request a payout from the vendor dashboard; the accounts team verifies it and sends the money to your bKash, Nagad or bank details.', 'payout,vendor payment,পেআউট,taka tulbo,payout kobe', 3],
            ['account', 'Vendor', 'I applied as a vendor - what happens next?', 'Our team checks your trade licence and NID documents and verifies the shop. You will be notified once approved, or if the documents need resubmission.', 'vendor application,vendor verification,vendor pending,vendor approve', 2],
            ['account', 'Account', 'How do I delete or deactivate my account?', 'Contact us at support@universetech.com or hotline 16793 and the team will guide you. Active orders cannot be deleted, but your account can be deactivated.', 'delete account,deactivate,একাউন্ট মুছে,account delete,close account', 2],
            ['account', 'Privacy', 'Is my personal data safe?', 'Yes - we use your information only to process orders and support requests (see the Privacy Policy page). We never ask for your password, OTP or PIN.', 'privacy,data,safety,তথ্য,data safe,personal information', 2],
            ['account', 'Account', 'What are the benefits of having an account?', 'Order tracking, faster checkout with saved addresses, wishlist, reviews with reward points, and first notice on offers and coupons.', 'benefits,account features,member,account er subidha', 2],
            ['account', 'Offers', 'How can I get offers and deal notifications?', 'Check the Offers page regularly and subscribe to the newsletter in the footer to receive deals by email.', 'newsletter,subscribe,notification,deals,offer notification', 1],
        ];

        $rows = [];
        foreach ($knowledge as [$deptSlug, $category, $question, $answer, $keywords, $priority]) {
            $rows[] = [
                'department_id' => $deptIds[$deptSlug] ?? null,
                'category' => $category,
                'question' => $question,
                'answer' => $answer,
                'keywords' => $keywords,
                'priority' => $priority,
                'is_active' => 1,
                'usage_count' => 0,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        foreach (array_chunk($rows, 40) as $chunk) {
            DB::table('chat_knowledge')->insert($chunk);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('chat_messages');
        Schema::dropIfExists('chat_conversations');
        Schema::dropIfExists('chat_knowledge');
        Schema::dropIfExists('chat_departments');
        Schema::dropIfExists('ai_providers');

        $ids = DB::table('permissions')->whereIn('key', ['livechat.view', 'livechat.manage'])->pluck('id');
        if ($ids->isNotEmpty()) {
            DB::table('role_permission')->whereIn('permission_id', $ids)->delete();
            DB::table('permissions')->whereIn('id', $ids)->delete();
        }
        DB::table('settings')->where('group', 'livechat')->delete();
    }
};
