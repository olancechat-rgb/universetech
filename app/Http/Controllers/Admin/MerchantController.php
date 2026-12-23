<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Order;
use App\Models\Role;
use App\Models\Setting;
use App\Models\User;
use App\Models\Vendor;
use App\Models\VendorDocument;
use App\Models\VendorWalletTransaction;
use App\Services\OrderStatusService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Merchant 360 (Phase 24) — vendor/merchant management in the admin console.
 *
 *   list + search + status tabs + stats      add a merchant manually (login ready)
 *   full 360° profile                        edit profile / reset password
 *   approve / reject / suspend / re-activate block / unblock the account (login refused)
 *   login as merchant (impersonation)        wallet adjustments (credit / debit)
 */
class MerchantController extends Controller
{
    private const STATUS_FILTERS = ['pending', 'under_review', 'approved', 'rejected', 'suspended', 'blocked'];

    // ------------------------------------------------------------------ list

    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q'));
        $status = (string) $request->query('status');
        $status = in_array($status, self::STATUS_FILTERS, true) ? $status : '';

        $saleKeys = app(OrderStatusService::class)->saleKeys();

        $query = Vendor::query()
            ->with('user')
            ->withCount('orders')
            ->withSum(['orders as sales_total' => fn ($q) => $q->whereIn('status', $saleKeys)], 'total')
            ->withSum(['orders as commission_total' => fn ($q) => $q->whereIn('status', $saleKeys)], 'commission_amount')
            ->addSelect(['wallet_balance' => VendorWalletTransaction::query()
                ->selectRaw('COALESCE(SUM(amount), 0)')
                ->whereColumn('vendor_id', 'vendors.id')])
            ->latest('id');

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('shop_name', 'like', '%'.$search.'%')
                    ->orWhere('email', 'like', '%'.$search.'%')
                    ->orWhere('phone', 'like', '%'.$search.'%')
                    ->orWhere('trade_license_no', 'like', '%'.$search.'%')
                    ->orWhere('city', 'like', '%'.$search.'%')
                    ->orWhereHas('user', fn ($u) => $u->where('name', 'like', '%'.$search.'%')
                        ->orWhere('email', 'like', '%'.$search.'%')
                        ->orWhere('phone', 'like', '%'.$search.'%'));
            });
        }
        if ($status === 'blocked') {
            $query->whereNotNull('blocked_at');
        } elseif ($status !== '') {
            $query->where('status', $status)->whereNull('blocked_at');
        }

        $counts = Vendor::query()
            ->selectRaw("CASE WHEN blocked_at IS NOT NULL THEN 'blocked' ELSE status END as k, COUNT(*) as c")
            ->groupBy('k')
            ->pluck('c', 'k');

        $stats = [
            'total' => Vendor::query()->count(),
            'approved' => Vendor::query()->where('status', Vendor::STATUS_APPROVED)->whereNull('blocked_at')->count(),
            'pending' => Vendor::query()->whereIn('status', [Vendor::STATUS_PENDING, Vendor::STATUS_UNDER_REVIEW])->whereNull('blocked_at')->count(),
            'suspended' => Vendor::query()->where('status', Vendor::STATUS_SUSPENDED)->whereNull('blocked_at')->count(),
            'blocked' => Vendor::query()->whereNotNull('blocked_at')->count(),
            'sales' => (float) Order::query()->whereNotNull('vendor_id')->whereIn('status', $saleKeys)->sum('total'),
            'commission' => (float) Order::query()->whereNotNull('vendor_id')->whereIn('status', $saleKeys)->sum('commission_amount'),
        ];

        return view('admin.merchants', [
            'vendors' => $query->paginate(15)->withQueryString(),
            'search' => $search,
            'status' => $status,
            'stats' => $stats,
            'counts' => $counts,
        ]);
    }

    // ------------------------------------------------------------------ create / store

    public function create(): View
    {
        return view('admin.merchant-form', [
            'vendor' => new Vendor(['status' => Vendor::STATUS_APPROVED, 'division' => 'Dhaka']),
            'owner' => new User(['is_active' => true]),
            'mode' => 'create',
            'defaultCommission' => (float) (Setting::get('vendor_commission_percent', '7.5') ?? 7.5),
            'statuses' => Vendor::STATUSES,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request, null);

        $generated = null;
        if (empty($data['password'])) {
            $generated = Str::password(12, symbols: false, spaces: false);
            $data['password'] = $generated;
        }

        $adminId = auth('admin')->id();

        $vendor = DB::transaction(function () use ($data, $request, $adminId) {
            $vendorRoleId = Role::query()->where('key', 'vendor')->value('id');

            $owner = User::query()->create([
                'name' => $data['owner_name'],
                'email' => $data['email'],
                'phone' => $data['phone'] ?? null,
                'password' => $data['password'],
                'role_id' => $vendorRoleId,
                'is_active' => $request->boolean('is_active', true),
                'email_verified_at' => now(),
            ]);

            $status = $data['status'];

            $vendor = Vendor::query()->create([
                'user_id' => $owner->id,
                'shop_name' => $data['shop_name'],
                'slug' => $this->uniqueSlug($data['shop_name']),
                'trade_license_no' => $data['trade_license_no'] ?? null,
                'phone' => $data['phone'] ?? null,
                'email' => $data['email'],
                'division' => $data['division'],
                'city' => $data['city'],
                'area' => $data['area'] ?? null,
                'address' => $data['address'] ?? null,
                'bank_account_name' => $data['bank_account_name'] ?? null,
                'bank_account_number' => $data['bank_account_number'] ?? null,
                'bank_name' => $data['bank_name'] ?? null,
                'bank_branch' => $data['bank_branch'] ?? null,
                'bank_routing_no' => $data['bank_routing_no'] ?? null,
                'mobile_wallet_number' => $data['mobile_wallet_number'] ?? null,
                'commission_percent' => $data['commission_percent'] ?? null,
                'status' => $status,
                'admin_note' => $data['admin_note'] ?? null,
                'created_by' => $adminId,
            ]);

            // approved_at is not mass-assignable (fillable is limited to editable fields)
            if ($status === Vendor::STATUS_APPROVED) {
                $vendor->forceFill(['approved_at' => now()])->save();
            }

            return $vendor;
        });

        ActivityLog::log('merchants.created', $adminId, [
            'vendor_id' => $vendor->id,
            'shop_name' => $vendor->shop_name,
            'status' => $vendor->status,
            'manual' => true,
        ], $request->ip());

        $redirect = redirect()->route('admin.merchants.show', $vendor)
            ->with('success', $vendor->shop_name.' added — the merchant can sign in at '.url('vendor/login').' with '.$vendor->email.'.');

        if ($generated !== null) {
            $redirect->with('generated_password', [
                'title' => 'Merchant account created — generated password',
                'noun' => 'merchant',
                'name' => $vendor->user->name,
                'email' => $vendor->email,
                'password' => $generated,
            ]);
        }

        return $redirect;
    }

    // ------------------------------------------------------------------ 360° profile

    public function show(Request $request, Vendor $merchant, OrderStatusService $statuses): View
    {
        $merchant->load(['user', 'warehouse']);

        $saleKeys = $statuses->saleKeys();
        $pendingKeys = $statuses->keysInGroup('pending');
        $progressKeys = $statuses->keysInGroup('in_progress');
        $cancelledKeys = $statuses->keysInGroup('cancelled');

        $orderStats = [
            'all' => $merchant->orders()->count(),
            'pending' => $merchant->orders()->whereIn('status', $pendingKeys)->count(),
            'progress' => $merchant->orders()->whereIn('status', $progressKeys)->count(),
            'sales' => $merchant->orders()->whereIn('status', $saleKeys)->count(),
            'cancelled' => $merchant->orders()->whereIn('status', $cancelledKeys)->count(),
        ];

        $salesTotal = (float) $merchant->orders()->whereIn('status', $saleKeys)->sum('total');
        $commissionTotal = (float) $merchant->orders()->whereIn('status', $saleKeys)->sum('commission_amount');

        $walletCredited = (float) VendorWalletTransaction::query()->where('vendor_id', $merchant->id)->sum('amount');
        $payoutPending = (float) $merchant->payouts()->where('status', \App\Models\VendorPayout::STATUS_REQUESTED)->sum('amount');
        $payoutPaid = (float) $merchant->payouts()->whereIn('status', [\App\Models\VendorPayout::STATUS_APPROVED, \App\Models\VendorPayout::STATUS_PAID])->sum('amount');
        $walletAvailable = $walletCredited - $payoutPending - $payoutPaid;

        // stock (active hub rows only)
        $stockQuery = $merchant->stocks()->where('is_active', true)->with('product')->get();
        $stock = ['skus' => $stockQuery->count(), 'units' => 0, 'value' => 0.0, 'low' => 0, 'out' => 0];
        foreach ($stockQuery as $row) {
            $stock['units'] += (int) $row->quantity;
            $price = $row->price_override ?? $row->product?->price ?? 0;
            $stock['value'] += (float) $price * (int) $row->quantity;
            if ((int) $row->quantity <= 0) {
                $stock['out']++;
            } elseif ((int) $row->quantity <= max(1, (int) $row->low_stock_threshold)) {
                $stock['low']++;
            }
        }

        $orders = $merchant->orders()->with('user')->latest('placed_at')->paginate(10, ['*'], 'orders_page');
        $walletTxns = VendorWalletTransaction::query()->where('vendor_id', $merchant->id)->with('order')->latest('id')->paginate(15, ['*'], 'wallet_page');
        $stockRows = $merchant->stocks()->with('product.brand')->orderByDesc('quantity')->paginate(10, ['*'], 'stock_page');
        $payouts = $merchant->payouts()->latest('id')->limit(20)->get();
        $documents = $merchant->documents()->latest()->get();
        $areas = $merchant->deliveryAreas()->orderBy('city')->orderBy('area')->get();

        $activity = ActivityLog::query()
            ->where('action', 'like', 'merchants.%')
            ->where('properties->vendor_id', $merchant->id)
            ->latest('id')
            ->limit(10)
            ->get();

        return view('admin.merchant-details', [
            'vendor' => $merchant,
            'owner' => $merchant->user,
            'documents' => $documents,
            'areas' => $areas,
            'orders' => $orders,
            'walletTxns' => $walletTxns,
            'payouts' => $payouts,
            'stockRows' => $stockRows,
            'activity' => $activity,
            'orderStats' => $orderStats,
            'salesTotal' => $salesTotal,
            'commissionTotal' => $commissionTotal,
            'netTotal' => $salesTotal - $commissionTotal,
            'walletCredited' => $walletCredited,
            'walletAvailable' => $walletAvailable,
            'payoutPending' => $payoutPending,
            'payoutPaid' => $payoutPaid,
            'stock' => $stock,
            'effectiveCommission' => (float) ($merchant->commission_percent ?: Setting::get('vendor_commission_percent', '7.5')),
            'pendingDocs' => $documents->where('status', 'pending')->count(),
            'isImpersonating' => (int) session('impersonator_vendor_id') === (int) $merchant->id && session('impersonator_admin_id'),
        ]);
    }

    /** Stream a verification document from the private disk. */
    public function document(Vendor $merchant, VendorDocument $document): StreamedResponse
    {
        abort_unless((int) $document->vendor_id === (int) $merchant->id, 404);

        return Storage::disk('local')->download($document->path, $document->original_name);
    }

    // ------------------------------------------------------------------ edit / update

    public function edit(Vendor $merchant): View
    {
        return view('admin.merchant-form', [
            'vendor' => $merchant->load('user'),
            'owner' => $merchant->user ?? new User(['is_active' => true]),
            'mode' => 'edit',
            'defaultCommission' => (float) (Setting::get('vendor_commission_percent', '7.5') ?? 7.5),
            'statuses' => Vendor::STATUSES,
        ]);
    }

    public function update(Request $request, Vendor $merchant): RedirectResponse
    {
        $merchant->load('user');
        $owner = $merchant->user;
        abort_unless($owner !== null, 404);

        $data = $this->validated($request, $merchant);

        $previousStatus = $merchant->status;

        DB::transaction(function () use ($merchant, $owner, $data, $request) {
            $owner->fill([
                'name' => $data['owner_name'],
                'email' => $data['email'],
                'phone' => $data['phone'] ?? null,
            ]);
            if (! empty($data['password'])) {
                $owner->password = $data['password'];
            }
            if ($request->has('is_active')) {
                $owner->is_active = $request->boolean('is_active');
            }
            $owner->save();

            $status = $data['status'];
            $previousStatus = $merchant->status;
            $merchant->fill([
                'shop_name' => $data['shop_name'],
                'trade_license_no' => $data['trade_license_no'] ?? null,
                'phone' => $data['phone'] ?? null,
                'email' => $data['email'],
                'division' => $data['division'],
                'city' => $data['city'],
                'area' => $data['area'] ?? null,
                'address' => $data['address'] ?? null,
                'bank_account_name' => $data['bank_account_name'] ?? null,
                'bank_account_number' => $data['bank_account_number'] ?? null,
                'bank_name' => $data['bank_name'] ?? null,
                'bank_branch' => $data['bank_branch'] ?? null,
                'bank_routing_no' => $data['bank_routing_no'] ?? null,
                'mobile_wallet_number' => $data['mobile_wallet_number'] ?? null,
                'commission_percent' => $data['commission_percent'] ?? null,
                'admin_note' => $data['admin_note'] ?? null,
                'status' => $status,
            ]);

            if ($status === Vendor::STATUS_APPROVED) {
                $merchant->approved_at = $merchant->approved_at ?? now();
                $merchant->rejection_reason = null;
            } elseif ($status === Vendor::STATUS_REJECTED && $previousStatus !== Vendor::STATUS_REJECTED) {
                $merchant->rejected_at = now();
                $merchant->rejection_reason = $data['rejection_reason'] ?? $merchant->rejection_reason;
            }
            $merchant->save();

            if ($status === Vendor::STATUS_APPROVED) {
                $merchant->documents()->update(['status' => 'verified']);
            }
        });

        ActivityLog::log('merchants.updated', auth('admin')->id(), [
            'vendor_id' => $merchant->id,
            'shop_name' => $merchant->shop_name,
            'password_changed' => ! empty($data['password']),
            'status' => $merchant->status,
        ], $request->ip());

        // Phase 26 — lifecycle email when the verification status changed in the form.
        if ($merchant->status === Vendor::STATUS_APPROVED && $previousStatus !== Vendor::STATUS_APPROVED) {
            $this->notifyVendor($merchant, 'vendor_approved');
        } elseif ($merchant->status === Vendor::STATUS_REJECTED && $previousStatus !== Vendor::STATUS_REJECTED) {
            $this->notifyVendor($merchant, 'vendor_rejected', ['note' => (string) ($merchant->rejection_reason ?? '')]);
        }

        return redirect()->route('admin.merchants.show', $merchant)
            ->with('success', $merchant->shop_name.' updated.');
    }

    // ------------------------------------------------------------------ verification actions

    public function approve(Request $request, Vendor $merchant): RedirectResponse
    {
        if ($merchant->status === Vendor::STATUS_APPROVED) {
            return back()->with('error', 'Merchant is already approved.');
        }

        $merchant->forceFill([
            'status' => Vendor::STATUS_APPROVED,
            'approved_at' => now(),
            'rejection_reason' => null,
        ])->save();
        $merchant->documents()->update(['status' => 'verified']);

        ActivityLog::log('merchants.approved', auth('admin')->id(), [
            'vendor_id' => $merchant->id, 'shop_name' => $merchant->shop_name,
        ], $request->ip());

        $this->notifyVendor($merchant, 'vendor_approved');

        return back()->with('success', $merchant->shop_name.' approved — the hub can now stock products and fulfill orders.');
    }

    public function reject(Request $request, Vendor $merchant): RedirectResponse
    {
        $validated = $request->validate([
            'reason' => ['required', 'string', 'max:500'],
        ]);

        if ($merchant->status === Vendor::STATUS_APPROVED) {
            return back()->with('error', 'Suspend an approved merchant instead of rejecting.');
        }

        $merchant->forceFill([
            'status' => Vendor::STATUS_REJECTED,
            'rejection_reason' => $validated['reason'],
            'rejected_at' => now(),
        ])->save();
        $merchant->documents()->update(['status' => 'rejected']);

        ActivityLog::log('merchants.rejected', auth('admin')->id(), [
            'vendor_id' => $merchant->id, 'reason' => $validated['reason'],
        ], $request->ip());

        $this->notifyVendor($merchant, 'vendor_rejected', ['note' => $validated['reason']]);

        return back()->with('success', $merchant->shop_name.' rejected — the owner sees your reason and can resubmit.');
    }

    /** Phase 26 — vendor lifecycle email (approved / rejected) through the Mail Centre. */
    private function notifyVendor(Vendor $merchant, string $templateKey, array $extra = []): void
    {
        try {
            app(\App\Services\Messaging\NotificationService::class)->vendorEvent($merchant, $templateKey, $extra);
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('Vendor notification failed: '.$e->getMessage());
        }
    }

    public function toggleSuspend(Request $request, Vendor $merchant): RedirectResponse
    {
        if ($merchant->isBlocked()) {
            return back()->with('error', 'Unblock the merchant before changing the verification status.');
        }

        if ($merchant->status === Vendor::STATUS_SUSPENDED) {
            $merchant->update(['status' => Vendor::STATUS_APPROVED]);
            $msg = $merchant->shop_name.' re-activated.';
            $action = 'merchants.reactivated';
        } elseif ($merchant->status === Vendor::STATUS_APPROVED) {
            $merchant->update(['status' => Vendor::STATUS_SUSPENDED]);
            $msg = $merchant->shop_name.' suspended — orders stop flowing to this hub.';
            $action = 'merchants.suspended';
        } else {
            return back()->with('error', 'Only approved or suspended merchants can be toggled.');
        }

        ActivityLog::log($action, auth('admin')->id(), [
            'vendor_id' => $merchant->id, 'shop_name' => $merchant->shop_name,
        ], $request->ip());

        return back()->with('success', $msg);
    }

    // ------------------------------------------------------------------ block / unblock

    /** Block the merchant account — the owner can no longer sign in. */
    public function block(Request $request, Vendor $merchant): RedirectResponse
    {
        $validated = $request->validate([
            'reason' => ['required', 'string', 'max:300'],
        ], [
            'reason.required' => 'Tell the merchant why the account is blocked — they see this when they try to sign in.',
        ]);

        if ($merchant->isBlocked()) {
            return back()->with('error', $merchant->shop_name.' is already blocked.');
        }

        DB::transaction(function () use ($merchant, $validated) {
            $merchant->forceFill([
                'blocked_at' => now(),
                'blocked_reason' => $validated['reason'],
            ])->save();

            if ($merchant->user) {
                $merchant->user->forceFill(['is_active' => false, 'remember_token' => null])->save();
            }
        });

        ActivityLog::log('merchants.blocked', auth('admin')->id(), [
            'vendor_id' => $merchant->id, 'shop_name' => $merchant->shop_name, 'reason' => $validated['reason'],
        ], $request->ip());

        return back()->with('success', $merchant->shop_name.' blocked — the account can no longer sign in or receive orders.');
    }

    /** Lift a block — the owner can sign in again. */
    public function unblock(Request $request, Vendor $merchant): RedirectResponse
    {
        if (! $merchant->isBlocked()) {
            return back()->with('error', $merchant->shop_name.' is not blocked.');
        }

        DB::transaction(function () use ($merchant) {
            $merchant->forceFill([
                'blocked_at' => null,
                'blocked_reason' => null,
            ])->save();

            if ($merchant->user) {
                $merchant->user->forceFill(['is_active' => true])->save();
            }
        });

        ActivityLog::log('merchants.unblocked', auth('admin')->id(), [
            'vendor_id' => $merchant->id, 'shop_name' => $merchant->shop_name,
        ], $request->ip());

        return back()->with('success', $merchant->shop_name.' unblocked — the owner can sign in again.');
    }

    // ------------------------------------------------------------------ login as merchant / password / wallet

    /** Login as this merchant (admin impersonation into the vendor console). */
    public function loginAs(Request $request, Vendor $merchant): RedirectResponse
    {
        $owner = $merchant->user;
        if (! $owner) {
            return back()->with('error', 'This merchant has no owner account to sign in with.');
        }
        if ($merchant->isBlocked() || ! $owner->is_active) {
            return back()->with('error', $merchant->shop_name.' is blocked — unblock the merchant before signing in as them.');
        }
        if ($owner->role?->key !== 'vendor') {
            return back()->with('error', 'The linked account is not a vendor account.');
        }

        $admin = auth('admin')->user();
        if (! $admin) {
            return redirect()->route('admin.login');
        }

        $request->session()->put('impersonator_admin_id', $admin->id);
        $request->session()->put('impersonator_vendor_id', $merchant->id);

        $owner->forceFill(['last_login_at' => now()])->save();
        auth('vendor')->login($owner);

        ActivityLog::log('merchants.login_as', $admin->id, [
            'vendor_id' => $merchant->id, 'user_id' => $owner->id, 'shop_name' => $merchant->shop_name,
        ], $request->ip());

        $target = $merchant->status === Vendor::STATUS_APPROVED ? route('vendor.dashboard') : route('vendor.verification');

        return redirect()->to($target)
            ->with('success', 'You are signed in as '.$merchant->shop_name.' in the vendor console. Use the “Return to Admin” bar at the top to switch back.');
    }

    /** Reset the owner's password to a fresh generated one (shown once). */
    public function resetPassword(Request $request, Vendor $merchant): RedirectResponse
    {
        $owner = $merchant->user;
        if (! $owner) {
            return back()->with('error', 'This merchant has no owner account.');
        }

        $password = Str::password(12, symbols: false, spaces: false);
        $owner->forceFill(['password' => $password, 'remember_token' => null])->save();

        ActivityLog::log('merchants.password_reset', auth('admin')->id(), [
            'vendor_id' => $merchant->id, 'user_id' => $owner->id,
        ], $request->ip());

        return redirect()->route('admin.merchants.show', $merchant)
            ->with('success', 'Password reset for '.$owner->email.' — share the new password with the merchant securely.')
            ->with('generated_password', [
                'title' => 'Merchant password reset — new password',
                'noun' => 'merchant',
                'name' => $owner->name,
                'email' => $owner->email,
                'password' => $password,
            ]);
    }

    /** Credit or debit the merchant wallet (vendor_wallet_transactions ledger). */
    public function wallet(Request $request, Vendor $merchant): RedirectResponse
    {
        $data = $request->validate([
            'direction' => ['required', Rule::in(['credit', 'debit'])],
            'amount' => ['required', 'numeric', 'min:1', 'max:1000000'],
            'reason' => ['required', 'string', 'max:200'],
        ], [
            'amount.min' => 'Enter at least 1.',
            'reason.required' => 'Add a short reason so the wallet history explains this adjustment.',
        ]);

        $amount = round((float) $data['amount'], 2);
        $balance = (float) VendorWalletTransaction::query()->where('vendor_id', $merchant->id)->sum('amount');
        $isCredit = $data['direction'] === 'credit';

        if (! $isCredit && $amount > $balance) {
            return back()->withInput()->with('error', 'Cannot deduct '.\App\Support\Money::format($amount).' — '.$merchant->shop_name.' only has '.\App\Support\Money::format($balance).' in the wallet.');
        }

        $signed = $isCredit ? $amount : -$amount;

        DB::transaction(function () use ($merchant, $signed, $balance, $isCredit, $data) {
            VendorWalletTransaction::query()->create([
                'vendor_id' => $merchant->id,
                'type' => $isCredit ? 'admin_credit' : 'admin_debit',
                'amount' => $signed,
                'balance_after' => round($balance + $signed, 2),
                'description' => Str::limit('Admin '.($isCredit ? 'credit' : 'debit').' — '.$data['reason'], 250, '…'),
            ]);
        });

        ActivityLog::log('merchants.wallet.'.($isCredit ? 'credited' : 'debited'), auth('admin')->id(), [
            'vendor_id' => $merchant->id,
            'amount' => $signed,
            'reason' => $data['reason'],
            'balance' => round($balance + $signed, 2),
        ], $request->ip());

        $newBalance = round($balance + $signed, 2);

        return redirect()->to(route('admin.merchants.show', $merchant).'#wallet')
            ->with('success', $isCredit
                ? 'Wallet credited +'.\App\Support\Money::format($amount).' — new balance '.\App\Support\Money::format($newBalance).'.'
                : 'Wallet debited −'.\App\Support\Money::format($amount).' — new balance '.\App\Support\Money::format($newBalance).'.');
    }

    // ------------------------------------------------------------------ helpers

    /** @return array<string, mixed> */
    private function validated(Request $request, ?Vendor $vendor): array
    {
        $ownerId = $vendor?->user_id;

        $data = $request->validate([
            'owner_name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:150', Rule::unique('users', 'email')->ignore($ownerId)],
            'phone' => ['required', 'string', 'max:30'],
            'password' => ['nullable', 'string', 'min:8', 'max:60'],
            'is_active' => ['nullable', 'boolean'],

            'shop_name' => ['required', 'string', 'max:150'],
            'trade_license_no' => ['nullable', 'string', 'max:80'],
            'division' => ['required', 'string', 'max:60'],
            'city' => ['required', 'string', 'max:80'],
            'area' => ['nullable', 'string', 'max:100'],
            'address' => ['nullable', 'string', 'max:250'],
            'commission_percent' => ['nullable', 'numeric', 'min:0', 'max:60'],
            'status' => ['required', Rule::in(array_keys(Vendor::STATUSES))],
            'rejection_reason' => ['nullable', 'string', 'max:500'],
            'admin_note' => ['nullable', 'string', 'max:1000'],

            'bank_account_name' => ['nullable', 'string', 'max:120'],
            'bank_account_number' => ['nullable', 'string', 'max:60'],
            'bank_name' => ['nullable', 'string', 'max:120'],
            'bank_branch' => ['nullable', 'string', 'max:120'],
            'bank_routing_no' => ['nullable', 'string', 'max:30'],
            'mobile_wallet_number' => ['nullable', 'string', 'max:30'],
        ], [
            'email.unique' => 'Another account already uses this email address.',
            'phone.required' => 'A mobile number is required — the merchant signs in and receives order calls on it.',
            'password.min' => 'The password must be at least 8 characters (leave blank to generate one).',
            'commission_percent.max' => 'Commission percent cannot be more than 60%.',
            'shop_name.required' => 'Give the shop / hub a name.',
        ]);

        return $data;
    }

    private function uniqueSlug(string $shopName): string
    {
        $base = Str::slug($shopName) ?: 'merchant';
        $slug = $base.'-'.Str::lower(Str::random(4));
        while (Vendor::query()->where('slug', $slug)->exists()) {
            $slug = $base.'-'.Str::lower(Str::random(4));
        }

        return $slug;
    }
}
