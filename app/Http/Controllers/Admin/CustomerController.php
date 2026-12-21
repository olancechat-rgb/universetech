<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Review;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CustomerController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q'));
        $query = User::query()
            ->whereHas('role', fn ($q) => $q->where('key', 'customer'))
            ->withCount(['orders', 'reviews'])
            ->withSum('orders as lifetime', 'total')
            ->latest();

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', '%'.$search.'%')
                    ->orWhere('email', 'like', '%'.$search.'%')
                    ->orWhere('phone', 'like', '%'.$search.'%');
            });
        }

        return view('admin.customers', [
            'customers' => $query->paginate(15)->withQueryString(),
            'search' => $search,
        ]);
    }

    public function show(User $customer): View
    {
        abort_unless($customer->role?->key === 'customer', 404);

        $orders = $customer->orders()->latest('placed_at')->with('vendor')->limit(20)->get();
        $reviews = $customer->reviews()->with('product')->latest()->limit(10)->get();
        $rewardEvents = $customer->rewardEvents()->latest()->limit(10)->get();
        $addresses = $customer->addresses()->get();

        return view('admin.customer-details', [
            'customer' => $customer,
            'orders' => $orders,
            'reviews' => $reviews,
            'rewardEvents' => $rewardEvents,
            'addresses' => $addresses,
            'lifetime' => (float) $customer->orders()->sum('total'),
        ]);
    }

    public function toggle(User $customer): RedirectResponse
    {
        abort_unless($customer->role?->key === 'customer', 404);

        $customer->update(['is_active' => ! $customer->is_active]);

        return back()->with('success', $customer->name.' is now '.($customer->is_active ? 'active' : 'suspended').'.');
    }
}
