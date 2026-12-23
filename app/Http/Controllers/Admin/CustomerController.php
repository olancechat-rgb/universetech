<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Address;
use App\Models\RewardEvent;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * Customers (Phase 22A — Customer 360): list + instant quick search, add / edit with full
 * profile, wallet management (credit / debit the reward wallet), "Login as customer"
 * impersonation and the full customer profile (orders, reviews, addresses, wallet ledger).
 */
class CustomerController extends Controller
{
    private const CUSTOMER_ROLE = 'customer';

    private function ensureCustomer(User $customer): void
    {
        abort_unless($customer->role?->key === self::CUSTOMER_ROLE, 404);
    }

    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q'));
        $status = (string) $request->query('status');
        $status = in_array($status, ['active', 'suspended'], true) ? $status : '';

        $base = fn () => User::query()->whereHas('role', fn ($q) => $q->where('key', self::CUSTOMER_ROLE));

        $query = $base()
            ->withCount(['orders', 'reviews'])
            ->withSum('orders as lifetime', 'total')
            ->latest('id');

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', '%'.$search.'%')
                    ->orWhere('email', 'like', '%'.$search.'%')
                    ->orWhere('phone', 'like', '%'.$search.'%')
                    ->orWhere('alt_phone', 'like', '%'.$search.'%');
            });
        }
        if ($status === 'active') {
            $query->where('is_active', true);
        } elseif ($status === 'suspended') {
            $query->where('is_active', false);
        }

        $stats = [
            'total' => $base()->count(),
            'active' => $base()->where('is_active', true)->count(),
            'suspended' => $base()->where('is_active', false)->count(),
            'wallet' => (int) $base()->sum('reward_points'),
            'lifetime' => (float) $base()->join('orders', 'orders.user_id', '=', 'users.id')->where('orders.status', '!=', 'cancelled')->sum('orders.total'),
        ];

        return view('admin.customers', [
            'customers' => $query->paginate(15)->withQueryString(),
            'search' => $search,
            'status' => $status,
            'stats' => $stats,
        ]);
    }

    /** Instant quick search (name / email / phone) → JSON rows for the header search dropdown. */
    public function search(Request $request): JsonResponse
    {
        $q = trim((string) $request->query('q'));
        if ($q === '') {
            return response()->json(['rows' => []]);
        }

        $rows = User::query()
            ->whereHas('role', fn ($r) => $r->where('key', self::CUSTOMER_ROLE))
            ->where(function ($w) use ($q) {
                $w->where('name', 'like', '%'.$q.'%')
                    ->orWhere('email', 'like', '%'.$q.'%')
                    ->orWhere('phone', 'like', '%'.$q.'%')
                    ->orWhere('alt_phone', 'like', '%'.$q.'%');
            })
            ->withCount('orders')
            ->orderBy('name')
            ->limit(8)
            ->get()
            ->map(fn (User $u): array => [
                'id' => $u->id,
                'name' => $u->name,
                'email' => $u->email,
                'phone' => $u->phone,
                'initials' => $u->initials(),
                'orders' => $u->orders_count,
                'active' => (bool) $u->is_active,
                'wallet' => (int) $u->reward_points,
                'url' => route('admin.customers.show', $u),
            ])
            ->values();

        return response()->json(['rows' => $rows]);
    }

    public function create(): View
    {
        return view('admin.customer-form', [
            'customer' => new User(['is_active' => true, 'reward_points' => 0]),
            'mode' => 'create',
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

        $opening = max(0, (int) ($data['reward_points'] ?? 0));

        $customer = DB::transaction(function () use ($data, $opening, $request) {
            $roleId = \App\Models\Role::query()->where('key', self::CUSTOMER_ROLE)->value('id');

            $customer = User::query()->create([
                'name' => $data['name'],
                'email' => $data['email'],
                'phone' => $data['phone'],
                'alt_phone' => $data['alt_phone'] ?? null,
                'gender' => $data['gender'] ?? null,
                'date_of_birth' => $data['date_of_birth'] ?? null,
                'admin_note' => $data['admin_note'] ?? null,
                'password' => $data['password'],
                'role_id' => $roleId,
                'is_active' => $request->boolean('is_active', true),
                'reward_points' => $opening,
                'email_verified_at' => now(),
            ]);

            if ($opening > 0) {
                RewardEvent::query()->create([
                    'user_id' => $customer->id,
                    'type' => 'admin_credit',
                    'points' => $opening,
                    'description' => 'Opening wallet balance — added by admin',
                ]);
            }

            if (($data['address_street'] ?? '') !== '' && ($data['address_city'] ?? '') !== '') {
                Address::query()->create([
                    'user_id' => $customer->id,
                    'label' => $data['address_label'] ?? 'Address',
                    'receiver_name' => $customer->name,
                    'phone' => $customer->phone,
                    'division' => $data['address_division'] ?? 'Dhaka',
                    'city' => $data['address_city'],
                    'area' => $data['address_area'] ?? null,
                    'street' => $data['address_street'],
                    'postcode' => $data['address_postcode'] ?? null,
                    'is_default' => true,
                ]);
            }

            return $customer;
        });

        ActivityLog::log('customers.created', auth('admin')->id(), [
            'customer_id' => $customer->id,
            'email' => $customer->email,
            'opening_points' => $opening,
        ], $request->ip());

        // Welcome SMS + email through the Mail & SMS centre (templates: welcome).
        try {
            app(\App\Services\Messaging\NotificationService::class)->welcome($customer);
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('Welcome notification failed: '.$e->getMessage());
        }

        $redirect = redirect()->route('admin.customers.show', $customer)
            ->with('success', $customer->name.' added — the customer can sign in with '.$customer->email.'.');

        if ($generated !== null) {
            $redirect->with('generated_password', [
                'name' => $customer->name,
                'email' => $customer->email,
                'password' => $generated,
            ]);
        }

        return $redirect;
    }

    public function show(User $customer): View
    {
        $this->ensureCustomer($customer);

        $orders = $customer->orders()->latest('placed_at')->with('vendor')->limit(20)->get();
        $reviews = $customer->reviews()->with('product')->latest()->limit(10)->get();
        $walletEvents = $customer->rewardEvents()->latest()->limit(30)->get();
        $addresses = $customer->addresses()->get();

        $orderCounts = [
            'all' => $customer->orders()->count(),
            'pending' => $customer->orders()->where('status', 'pending')->count(),
            'delivered' => $customer->orders()->where('status', 'delivered')->count(),
            'cancelled' => $customer->orders()->where('status', 'cancelled')->count(),
        ];

        return view('admin.customer-details', [
            'customer' => $customer->load('role'),
            'orders' => $orders,
            'reviews' => $reviews,
            'walletEvents' => $walletEvents,
            'addresses' => $addresses,
            'orderCounts' => $orderCounts,
            'lifetime' => (float) $customer->orders()->where('status', '!=', 'cancelled')->sum('total'),
            'walletLifetime' => (int) $customer->rewardEvents()->where('points', '>', 0)->sum('points'),
            'walletUsed' => abs((int) $customer->rewardEvents()->where('points', '<', 0)->sum('points')),
            'isImpersonating' => (int) session('impersonator_customer_id') === (int) $customer->id && session('impersonator_admin_id'),
        ]);
    }

    public function edit(User $customer): View
    {
        $this->ensureCustomer($customer);

        return view('admin.customer-form', [
            'customer' => $customer,
            'mode' => 'edit',
        ]);
    }

    public function update(Request $request, User $customer): RedirectResponse
    {
        $this->ensureCustomer($customer);

        $data = $this->validated($request, $customer);

        $customer->fill([
            'name' => $data['name'],
            'email' => $data['email'],
            'phone' => $data['phone'],
            'alt_phone' => $data['alt_phone'] ?? null,
            'gender' => $data['gender'] ?? null,
            'date_of_birth' => $data['date_of_birth'] ?? null,
            'admin_note' => $data['admin_note'] ?? null,
        ]);

        if (! empty($data['password'])) {
            $customer->password = $data['password'];
        }
        if ($request->has('is_active')) {
            $customer->is_active = $request->boolean('is_active');
        }
        $customer->save();

        ActivityLog::log('customers.updated', auth('admin')->id(), [
            'customer_id' => $customer->id,
            'email' => $customer->email,
            'password_changed' => ! empty($data['password']),
        ], $request->ip());

        return redirect()->route('admin.customers.show', $customer)
            ->with('success', $customer->name.' updated.');
    }

    public function toggle(User $customer): RedirectResponse
    {
        $this->ensureCustomer($customer);

        $customer->update(['is_active' => ! $customer->is_active]);

        ActivityLog::log('customers.toggled', auth('admin')->id(), [
            'customer_id' => $customer->id,
            'is_active' => (bool) $customer->is_active,
        ], request()->ip());

        return back()->with('success', $customer->name.' is now '.($customer->is_active ? 'active' : 'suspended').'.');
    }

    /** Credit or debit the customer's wallet (reward wallet: users.reward_points + reward_events ledger). */
    public function wallet(Request $request, User $customer): RedirectResponse
    {
        $this->ensureCustomer($customer);

        $data = $request->validate([
            'direction' => ['required', 'in:credit,debit'],
            'amount' => ['required', 'integer', 'min:1', 'max:1000000'],
            'reason' => ['required', 'string', 'max:200'],
        ], [
            'amount.min' => 'Enter at least 1 point.',
            'reason.required' => 'Add a short reason so the wallet history explains this adjustment.',
        ]);

        $amount = (int) $data['amount'];
        $balance = (int) $customer->reward_points;
        $isCredit = $data['direction'] === 'credit';

        if (! $isCredit && $amount > $balance) {
            return back()->withInput()->with('error', 'Cannot deduct '.number_format($amount).' pts — '.$customer->name.' only has '.number_format($balance).' pts in the wallet.');
        }

        $signed = $isCredit ? $amount : -$amount;

        DB::transaction(function () use ($customer, $signed, $isCredit, $data) {
            $customer->forceFill(['reward_points' => max(0, (int) $customer->reward_points + $signed)])->save();
            RewardEvent::query()->create([
                'user_id' => $customer->id,
                'type' => $isCredit ? 'admin_credit' : 'admin_debit',
                'points' => $signed,
                'description' => Str::limit('Wallet '.($isCredit ? 'credited' : 'debited').' by admin — '.$data['reason'], 197, '…'),
            ]);
        });

        ActivityLog::log('customers.wallet.'.($isCredit ? 'credited' : 'debited'), auth('admin')->id(), [
            'customer_id' => $customer->id,
            'points' => $signed,
            'reason' => $data['reason'],
            'balance' => (int) $customer->fresh()->reward_points,
        ], $request->ip());

        $newBalance = (int) $customer->fresh()->reward_points;

        return redirect()->to(route('admin.customers.show', $customer).'#wallet')
            ->with('success', $isCredit
                ? 'Wallet credited +'.number_format($amount).' pts — new balance '.number_format($newBalance).' pts.'
                : 'Wallet debited -'.number_format($amount).' pts — new balance '.number_format($newBalance).' pts.');
    }

    /** Login as this customer (admin impersonation). The admin session stays intact. */
    public function loginAs(Request $request, User $customer): RedirectResponse
    {
        $this->ensureCustomer($customer);

        if (! $customer->is_active) {
            return back()->with('error', $customer->name.' is suspended — activate the account before signing in as them.');
        }

        $admin = auth('admin')->user();
        if (! $admin) {
            return redirect()->route('admin.login');
        }

        // remember who is impersonating so the storefront can show the "Return to Admin" bar
        $request->session()->put('impersonator_admin_id', $admin->id);
        $request->session()->put('impersonator_customer_id', $customer->id);

        $customer->forceFill(['last_login_at' => now()])->save();
        auth('web')->login($customer);

        ActivityLog::log('customers.login_as', $admin->id, [
            'customer_id' => $customer->id,
            'email' => $customer->email,
        ], $request->ip());

        return redirect()->route('account.dashboard')
            ->with('success', 'You are signed in as '.$customer->name.'. Use the "Return to Admin" bar at the top to switch back.');
    }

    /** @return array<string, mixed> */
    private function validated(Request $request, ?User $customer): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:150', 'unique:users,email'.($customer ? ','.$customer->id : '')],
            'phone' => ['required', 'string', 'max:30'],
            'alt_phone' => ['nullable', 'string', 'max:30'],
            'gender' => ['nullable', 'in:male,female,other'],
            'date_of_birth' => ['nullable', 'date', 'before:today'],
            'password' => ['nullable', 'string', 'min:8', 'max:60'],
            'is_active' => ['nullable', 'boolean'],
            'reward_points' => ['nullable', 'integer', 'min:0', 'max:1000000'],
            'admin_note' => ['nullable', 'string', 'max:1000'],
            'address_label' => ['nullable', 'string', 'max:60'],
            'address_division' => ['nullable', 'string', 'max:60'],
            'address_city' => ['nullable', 'string', 'max:80'],
            'address_area' => ['nullable', 'string', 'max:100'],
            'address_street' => ['nullable', 'string', 'max:200'],
            'address_postcode' => ['nullable', 'string', 'max:12'],
        ], [
            'email.unique' => 'Another account already uses this email address.',
            'phone.required' => 'A mobile number is required — customers sign in and get order SMS on it.',
            'date_of_birth.before' => 'Date of birth must be in the past.',
            'password.min' => 'The password must be at least 8 characters (leave blank to generate one).',
        ]);

        return $data;
    }
}
