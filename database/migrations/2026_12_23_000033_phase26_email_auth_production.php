<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Phase 26 — production e-mail & auth polish (data only, idempotent).
 *
 *  - new editable mail templates: password_changed, vendor_welcome, vendor_approved, vendor_rejected
 *  - removes the "demo template / placeholders" wording from the live footer
 *  - switches the public support e-mail to support@universetech.com.bd
 */
return new class extends Migration
{
    private const NEW_TEMPLATES = [
        [
            'password_changed', 'Password changed',
            'Sent after a customer, vendor or admin chooses a new password.',
            'Your {brand} password was changed',
            "Hi {name},\n\nThis is a confirmation that the password for your {brand} account ({email}) has just been changed.\n\nIf you made this change, no action is needed. If you did not, reset your password right away and call our hotline {hotline}.\n\n— {brand} · Hotline {hotline}",
        ],
        [
            'vendor_welcome', 'Vendor application received',
            'Sent right after a new vendor (hub) applies.',
            'We received your vendor application — {brand}',
            "Hi {name},\n\nThanks for applying to sell on {brand}! We have received the vendor application for {shop_name}.\n\nOur team reviews new hubs within 2 working days. We will email you as soon as your account is approved.\n\n— {brand} · Hotline {hotline}",
        ],
        [
            'vendor_approved', 'Vendor approved',
            'Sent when an admin approves a vendor application.',
            '{shop_name} is approved — {brand}',
            "Hi {name},\n\nGreat news — {shop_name} has been approved as a {brand} hub.\n\nYou can now sign in to your vendor console to stock products and start receiving orders.\n\n— {brand} · Hotline {hotline}",
        ],
        [
            'vendor_rejected', 'Vendor application rejected',
            'Sent when an admin rejects a vendor application (includes the reason).',
            'Update on your {brand} vendor application',
            "Hi {name},\n\nThank you for applying to sell on {brand} with {shop_name}.\n\nAfter reviewing the application we could not approve it this time.\n\nReason: {note}\n\nYou can update your documents and submit the application again.\n\n— {brand} · Hotline {hotline}",
        ],
    ];

    public function up(): void
    {
        $now = now();

        foreach (self::NEW_TEMPLATES as [$key, $name, $desc, $subject, $body]) {
            if (! DB::table('mail_templates')->where('key', $key)->exists()) {
                DB::table('mail_templates')->insert([
                    'key' => $key, 'name' => $name, 'description' => $desc, 'subject' => $subject, 'body' => $body, 'is_active' => true,
                    'created_at' => $now, 'updated_at' => $now,
                ]);
            }
        }

        // Production copy — the live storefront footer must not call itself a demo template.
        DB::table('settings')->where('key', 'footer_about')->where('value', 'like', '%original demo e-commerce template%')->update([
            'value' => 'Universe Tech — your universe of computers, laptops, components and gadgets, with branches in Dhaka, Chattogram and Sylhet.',
            'updated_at' => $now,
        ]);
        DB::table('settings')->where('key', 'footer_copyright')->where('value', 'like', '%Original demo template%')->update([
            'value' => '© {year} {site}. All rights reserved.',
            'updated_at' => $now,
        ]);
        DB::table('settings')->where('key', 'support_email')->where('value', 'support@universetech.com')->update([
            'value' => 'support@universetech.com.bd',
            'updated_at' => $now,
        ]);
    }

    public function down(): void
    {
        DB::table('mail_templates')->whereIn('key', array_column(self::NEW_TEMPLATES, 0))->delete();
    }
};
