<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Phase 22C â€” SMS & Mail Centre.
 *
 *   sms_gateways    Bangladesh SMS providers (MiM SMS, Bulk SMS BD 24, BulkSMSBD, Alpha SMS,
 *                   Elitbuzz, GreenWeb) with encrypted credentials + default/active flags
 *   sms_logs        every outgoing SMS: recipient, rendered body, provider response, status
 *   sms_templates   editable message bodies with {placeholders} for OTP, welcome, password
 *                   reset and the order lifecycle
 *   mail_templates  editable subject + body for the same events
 *   mail_logs       every outgoing email (SMTP or log mailer) with status + error
 *   settings (group mail): mail_enabled, mail_host, mail_port, mail_encryption, mail_username,
 *                   mail_password (stored encrypted by the app), mail_from_address, mail_from_name
 *   permissions     messaging.view, messaging.manage â†’ Super Admin role
 */
return new class extends Migration
{
    public function up(): void
    {
        $now = now();

        Schema::create('sms_gateways', function (Blueprint $table) {
            $table->id();
            $table->string('code', 40)->unique();
            $table->string('name', 100);
            $table->string('driver', 30);
            $table->string('description', 255)->nullable();
            $table->text('credentials')->nullable();       // encrypted:array cast on the model (ciphertext, not JSON)
            $table->boolean('is_active')->default(false);
            $table->boolean('is_default')->default(false);
            $table->integer('sort_order')->default(0);
            $table->timestamp('last_tested_at')->nullable();
            $table->boolean('last_test_ok')->nullable();
            $table->string('last_test_message', 500)->nullable();
            $table->timestamps();
        });

        Schema::create('sms_logs', function (Blueprint $table) {
            $table->id();
            $table->string('gateway_code', 40)->nullable();
            $table->string('gateway_name', 100)->nullable();
            $table->string('to_phone', 30);
            $table->text('message');
            $table->string('template_key', 60)->nullable();
            $table->string('status', 12)->default('sent'); // sent | failed
            $table->integer('http_status')->nullable();
            $table->text('provider_response')->nullable();
            $table->string('error', 500)->nullable();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->timestamps();

            $table->index(['status', 'created_at']);
            $table->index('template_key');
        });

        Schema::create('sms_templates', function (Blueprint $table) {
            $table->id();
            $table->string('key', 60)->unique();
            $table->string('name', 120);
            $table->string('description', 255)->nullable();
            $table->text('body');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('mail_templates', function (Blueprint $table) {
            $table->id();
            $table->string('key', 60)->unique();
            $table->string('name', 120);
            $table->string('description', 255)->nullable();
            $table->string('subject', 200);
            $table->text('body');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('mail_logs', function (Blueprint $table) {
            $table->id();
            $table->string('to_email', 190);
            $table->string('to_name', 120)->nullable();
            $table->string('subject', 255);
            $table->text('body')->nullable();
            $table->string('template_key', 60)->nullable();
            $table->string('status', 12)->default('sent'); // sent | failed
            $table->string('mailer', 30)->nullable();      // smtp | log | ...
            $table->string('error', 1000)->nullable();
            $table->timestamps();

            $table->index(['status', 'created_at']);
            $table->index('template_key');
        });

        // ---- seed SMS gateways ----
        $gateways = [
            ['mimsms', 'MiM SMS', 'mimsms', 'MiMSMS API v2 â€” POST api.mimsms.com/api/V2/SMS. userName = your panel email, apiKey â†’ Utility â†’ Developer, senderName = approved Sender ID.', 1],
            ['bulksmsbd24', 'Bulk SMS BD 24', 'bulksmsbd24', '24BulkSMSBD (24bulksmsbd.com) â€” paste the API URL + API key from your panel â†’ API section, plus your approved Sender ID.', 2],
            ['bulksmsbd', 'BulkSMSBD', 'bulksmsbd', 'BulkSMSBD.net â€” GET bulksmsbd.net/api/smsapi with api_key + senderid (approved Sender ID).', 3],
            ['alphasms', 'Alpha SMS', 'alphasms', 'Alpha Net / sms.net.bd â€” POST api.sms.net.bd/sendsms with api_key (+ optional sender_id).', 4],
            ['elitbuzz', 'Elitbuzz', 'elitbuzz', 'Elitbuzz Technologies â€” GET cp.elitbuzz-bd.com/smsapi with api_key, senderid and contacts.', 5],
            ['greenweb', 'GreenWeb', 'greenweb', 'GreenWeb â€” GET api.greenweb.com.bd/api.php with token, to and message.', 6],
        ];
        foreach ($gateways as [$code, $name, $driver, $desc, $sort]) {
            DB::table('sms_gateways')->insert([
                'code' => $code,
                'name' => $name,
                'driver' => $driver,
                'description' => $desc,
                'is_active' => false,
                'is_default' => false,
                'sort_order' => $sort,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        // ---- seed SMS templates ----
        $smsTemplates = [
            ['otp_code', 'Login / verification code (OTP)', 'Sent when a one-time passcode is requested for login or verification.', '{brand}: Your verification code is {code}. It expires in {minutes} minutes. Do not share this code with anyone.'],
            ['welcome', 'Welcome â€” new customer', 'Sent right after a customer registers (or an admin adds them).', 'Welcome to {brand}, {name}! Your account is ready. Shop anytime at {url} â€” Hotline {hotline}.'],
            ['password_reset', 'Password reset link', 'Sent when the customer asks for a password reset link.', '{brand}: Password reset requested. Open this link to choose a new password: {reset_link} (valid for {minutes} minutes).'],
            ['order_placed', 'Order placed', 'Sent when an order is placed from the checkout.', 'Hi {name}, thanks for your order {order_no} at {brand}. Total {total}. We will message you as soon as it ships.'],
            ['order_confirmed', 'Order confirmed', 'Sent when the order moves to Confirmed.', 'Hi {name}, your order {order_no} is confirmed. Total {total}. Thank you for shopping with {brand}.'],
            ['order_shipped', 'Order shipped', 'Sent when the order moves to Shipped.', 'Hi {name}, your {brand} order {order_no} has been shipped via {courier}. Tracking: {tracking}.'],
            ['order_delivered', 'Order delivered', 'Sent when the order is delivered â€” the delivery confirmation message.', 'Hi {name}, your order {order_no} has been delivered. Thanks for shopping with {brand}!'],
            ['order_cancelled', 'Order cancelled', 'Sent when an order is cancelled.', 'Hi {name}, your order {order_no} has been cancelled. {note}'],
            ['order_returned', 'Order returned', 'Sent when an order is marked as returned.', 'Hi {name}, your order {order_no} has been marked as returned. {note}'],
            ['payment_received', 'Payment received', 'Sent when a payment for an order is confirmed.', 'Hi {name}, we received your payment of {amount} for order {order_no}. Thank you!'],
        ];
        foreach ($smsTemplates as [$key, $name, $desc, $body]) {
            DB::table('sms_templates')->insert([
                'key' => $key, 'name' => $name, 'description' => $desc, 'body' => $body, 'is_active' => true,
                'created_at' => $now, 'updated_at' => $now,
            ]);
        }

        // ---- seed mail templates ----
        $mailTemplates = [
            ['otp_code', 'Login / verification code (OTP)', 'Sent when a one-time passcode is requested for login or verification.',
                '{brand} â€” Your verification code',
                "Hi {name},\n\nYour {brand} verification code is {code}. It expires in {minutes} minutes.\n\nIf you did not request this code you can safely ignore this email.\n\nâ€” {brand} Â· Hotline {hotline}"],
            ['welcome', 'Welcome â€” new customer', 'Sent right after a customer registers (or an admin adds them).',
                'Welcome to {brand}, {name}!',
                "Hi {name},\n\nWelcome to {brand} â€” your account is ready.\n\nYou can now shop computers, laptops, components and gadgets, track your orders and earn reward points on every purchase.\n\nStart shopping: {url}\n\nâ€” {brand} Â· Hotline {hotline}"],
            ['password_reset', 'Password reset link', 'Sent when the customer asks for a password reset link.',
                'Reset your {brand} password',
                "Hi {name},\n\nWe received a request to reset the password for {email}.\n\nOpen this link to choose a new password:\n{reset_link}\n\nThis link is valid for {minutes} minutes. If you did not ask for a reset, no action is needed.\n\nâ€” {brand}"],
            ['order_placed', 'Order placed', 'Sent when an order is placed from the checkout.',
                'Order {order_no} placed â€” {brand}',
                "Hi {name},\n\nThank you for your order {order_no}.\n\nTotal: {total}\nPayment method: {payment_method}\n\nWe will let you know as soon as it ships.\n\nâ€” {brand}"],
            ['order_confirmed', 'Order confirmed', 'Sent when the order moves to Confirmed.',
                'Order {order_no} confirmed â€” {brand}',
                "Hi {name},\n\nYour order {order_no} is confirmed.\n\nTotal: {total}\n\nâ€” {brand}"],
            ['order_shipped', 'Order shipped', 'Sent when the order moves to Shipped.',
                'Order {order_no} has shipped â€” {brand}',
                "Hi {name},\n\nYour order {order_no} is on the way via {courier}.\nTracking: {tracking}\n\nâ€” {brand}"],
            ['order_delivered', 'Order delivered', 'Sent when the order is delivered â€” the delivery confirmation message.',
                'Order {order_no} delivered â€” {brand}',
                "Hi {name},\n\nYour order {order_no} has been delivered. We hope you love it!\n\nâ€” {brand}"],
            ['order_cancelled', 'Order cancelled', 'Sent when an order is cancelled.',
                'Order {order_no} cancelled â€” {brand}',
                "Hi {name},\n\nYour order {order_no} has been cancelled.\n{note}\n\nâ€” {brand}"],
            ['order_returned', 'Order returned', 'Sent when an order is marked as returned.',
                'Order {order_no} returned â€” {brand}',
                "Hi {name},\n\nYour order {order_no} has been marked as returned.\n{note}\n\nâ€” {brand}"],
            ['payment_received', 'Payment received', 'Sent when a payment for an order is confirmed.',
                'Payment received for order {order_no} â€” {brand}',
                "Hi {name},\n\nWe have received your payment of {amount} for order {order_no}. Thank you!\n\nâ€” {brand}"],
        ];
        foreach ($mailTemplates as [$key, $name, $desc, $subject, $body]) {
            DB::table('mail_templates')->insert([
                'key' => $key, 'name' => $name, 'description' => $desc, 'subject' => $subject, 'body' => $body, 'is_active' => true,
                'created_at' => $now, 'updated_at' => $now,
            ]);
        }

        // ---- settings (group mail) ----
        $settings = [
            'mail_enabled' => '0',
            'mail_host' => '',
            'mail_port' => '587',
            'mail_encryption' => 'tls',
            'mail_username' => '',
            'mail_password' => '',
            'mail_from_address' => 'support@universetech.com',
            'mail_from_name' => 'Universe Tech',
        ];
        foreach ($settings as $key => $value) {
            if (! DB::table('settings')->where('key', $key)->exists()) {
                DB::table('settings')->insert(['key' => $key, 'value' => $value, 'group' => 'mail', 'created_at' => $now, 'updated_at' => $now]);
            }
        }

        // ---- permissions: messaging.view + messaging.manage â†’ super admin ----
        $adminRoleId = DB::table('roles')->where('key', 'admin')->value('id');
        $defs = [
            'messaging.view' => 'View SMS & mail gateways, templates and logs',
            'messaging.manage' => 'Configure SMS & mail gateways, templates and send test messages',
        ];
        foreach ($defs as $key => $name) {
            $permissionId = DB::table('permissions')->where('key', $key)->value('id');
            if (! $permissionId) {
                $permissionId = DB::table('permissions')->insertGetId([
                    'key' => $key,
                    'name' => $name,
                    'group' => 'messaging',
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
        Schema::dropIfExists('mail_logs');
        Schema::dropIfExists('mail_templates');
        Schema::dropIfExists('sms_templates');
        Schema::dropIfExists('sms_logs');
        Schema::dropIfExists('sms_gateways');

        DB::table('settings')->where('group', 'mail')->delete();

        foreach (['messaging.view', 'messaging.manage'] as $key) {
            $permissionId = DB::table('permissions')->where('key', $key)->value('id');
            if ($permissionId) {
                DB::table('role_permission')->where('permission_id', $permissionId)->delete();
                DB::table('permissions')->where('id', $permissionId)->delete();
            }
        }
    }
};
