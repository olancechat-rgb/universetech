@extends('layouts.dashboard', ['dashSection' => 'admin'])
@section('title', 'Customers — Universe Tech Admin')

@section('content')
  <div class="db-page-head">
    <div>
      <h1>Customers</h1>
      <p>{{ $customers->total() }} registered customers</p>
    </div>
  </div>

  <section class="db-panel">
    <form class="filter-row" method="get" action="{{ route('admin.customers') }}" style="display:flex;gap:10px;padding:14px 18px;border-bottom:1px solid #eef0f3;flex-wrap:wrap;">
      <input class="input" style="flex:1;min-width:220px;max-width:340px;" type="search" name="q" value="{{ $search }}" placeholder="Search name, email or phone…">
      <button class="btn btn-sm" type="submit">Search</button>
    </form>

    <div class="db-table-wrap">
      <table class="db-table">
        <thead><tr><th>Customer</th><th>Contact</th><th>Joined</th><th>Orders</th><th>Lifetime spend</th><th>Reviews</th><th>Points</th><th>Status</th><th></th></tr></thead>
        <tbody>
          @forelse ($customers as $customer)
            <tr>
              <td><a href="{{ route('admin.customers.show', $customer) }}"><b>{{ $customer->name }}</b></a></td>
              <td>{{ $customer->email }}<br><span style="font-size:12px;color:#69707c;">{{ $customer->phone ?? '—' }}</span></td>
              <td>{{ $customer->created_at->format('M Y') }}</td>
              <td>{{ $customer->orders_count }}</td>
              <td class="num">{{ \App\Support\ProductCard::money((float) $customer->lifetime) }}</td>
              <td>{{ $customer->reviews_count }}</td>
              <td>{{ number_format($customer->reward_points) }}</td>
              <td><span class="pill {{ $customer->is_active ? 'success' : 'danger' }}">{{ $customer->is_active ? 'Active' : 'Suspended' }}</span></td>
              <td>
                <form method="post" action="{{ route('admin.customers.toggle', $customer) }}" style="display:inline;">
                  @csrf
                  <button class="btn btn-ghost btn-sm" type="submit" style="{{ $customer->is_active ? 'color:var(--red);' : 'color:var(--green);' }}">{{ $customer->is_active ? 'Suspend' : 'Activate' }}</button>
                </form>
              </td>
            </tr>
          @empty
            <tr><td colspan="9" style="text-align:center;padding:30px;color:#69707c;">No customers match.</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
    @include('partials.pagination', ['paginator' => $customers])
  </section>
@endsection
