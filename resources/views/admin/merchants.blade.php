@extends('layouts.dashboard', ['dashSection' => 'admin'])
@section('title', 'Vendors — Universe Tech Admin')

@section('content')
  <div class="db-page-head">
    <div>
      <h1>Vendors</h1>
      <p>Hubs, shops and their verification status — {{ $vendors->total() }} total</p>
    </div>
    <a class="btn btn-ghost btn-sm" href="{{ url('vendor/register') }}">Public registration →</a>
  </div>

  <section class="db-panel">
    <div class="db-tabs" style="display:flex;gap:2px;padding:0 12px;border-bottom:1px solid #e4e7ec;overflow-x:auto;">
      <a style="padding:12px 16px;font-size:13.5px;font-weight:600;text-decoration:none;border-bottom:2px solid {{ $status === null ? '#d5541a' : 'transparent' }};color:{{ $status === null ? '#d5541a' : '#69707c' }};" href="{{ route('admin.merchants') }}">All</a>
      @foreach (['pending' => 'Pending', 'under_review' => 'Under review', 'approved' => 'Approved', 'rejected' => 'Rejected', 'suspended' => 'Suspended'] as $key => $label)
        <a style="padding:12px 16px;font-size:13.5px;font-weight:600;text-decoration:none;border-bottom:2px solid {{ $status === $key ? '#d5541a' : 'transparent' }};color:{{ $status === $key ? '#d5541a' : '#69707c' }};" href="{{ route('admin.merchants', ['status' => $key]) }}">{{ $label }}</a>
      @endforeach
    </div>

    <div class="db-table-wrap">
      <table class="db-table">
        <thead><tr><th>Shop</th><th>Owner</th><th>Location</th><th>Orders</th><th>Trade license</th><th>Status</th><th></th></tr></thead>
        <tbody>
          @forelse ($vendors as $vendor)
            <tr>
              <td><a href="{{ route('admin.merchants.show', $vendor) }}"><b>{{ $vendor->shop_name }}</b></a></td>
              <td>{{ $vendor->user?->name }}<br><span style="font-size:12px;color:#69707c;">{{ $vendor->email ?? $vendor->user?->email }}</span></td>
              <td>{{ $vendor->area ? $vendor->area.', ' : '' }}{{ $vendor->city }}</td>
              <td>{{ $vendor->orders_count }}</td>
              <td>{{ $vendor->trade_license_no ?? '—' }}</td>
              <td>
                @if ($vendor->status === 'approved')<span class="pill success">Approved</span>
                @elseif ($vendor->status === 'pending')<span class="pill pending">Pending</span>
                @elseif ($vendor->status === 'under_review')<span class="pill info">Under review</span>
                @elseif ($vendor->status === 'rejected')<span class="pill danger">Rejected</span>
                @else<span class="pill danger">Suspended</span>@endif
              </td>
              <td><a class="btn btn-ghost btn-sm" href="{{ route('admin.merchants.show', $vendor) }}">Manage</a></td>
            </tr>
          @empty
            <tr><td colspan="7" style="text-align:center;padding:30px;color:#69707c;">No vendors in this state.</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
    @include('partials.pagination', ['paginator' => $vendors])
  </section>
@endsection
