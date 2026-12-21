@extends('layouts.admin')
@section('title', 'Vendor Payouts — Universe Tech Admin')

@section('content')
  <div class="db-page-head">
    <div>
      <h1>Vendor Payouts</h1>
      <p>Hub withdrawal requests — {{ $payouts->where('status', 'requested')->count() }} on this page awaiting action</p>
    </div>
  </div>

  <section class="db-panel">
    <div class="db-table-wrap">
      <table class="db-table">
        <thead><tr><th>Request</th><th>Vendor</th><th>Method</th><th>Amount</th><th>Requested</th><th>Status</th><th></th></tr></thead>
        <tbody>
          @forelse ($payouts as $payout)
            <tr>
              <td><b>{{ $payout->payout_no ?? ('PO-'.$payout->id) }}</b></td>
              <td><a href="{{ route('admin.merchants.show', $payout->vendor) }}">{{ \Illuminate\Support\Str::limit($payout->vendor->shop_name, 24) }}</a></td>
              <td>
                @if ($payout->method === 'bank')
                  {{ $payout->vendor->bank_name }} •••• {{ substr((string) $payout->vendor->bank_account_number, -4) }}
                @else
                  {{ ucfirst($payout->method) }} {{ $payout->vendor->mobile_wallet_number }}
                @endif
              </td>
              <td class="num"><b>{{ \App\Support\ProductCard::money($payout->amount) }}</b></td>
              <td>{{ $payout->requested_at ? \App\Support\Clock::display($payout->requested_at, 'd M Y') : \App\Support\Clock::display($payout->created_at, 'd M Y') }}</td>
              <td>
                @if ($payout->status === 'requested')<span class="pill pending">Requested</span>
                @elseif ($payout->status === 'paid')<span class="pill success">Paid</span>
                @else<span class="pill danger">Rejected</span>@endif
              </td>
              <td>
                @if ($payout->status === 'requested')
                  <details style="position:relative;display:inline-block;">
                    <summary class="btn btn-orange btn-sm" style="cursor:pointer;list-style:none;display:inline-flex;">Mark Paid</summary>
                    <form method="post" action="{{ route('admin.payouts.pay', $payout) }}" style="position:absolute;right:0;top:38px;z-index:5;background:#fff;border:1px solid #e4e7ec;border-radius:10px;padding:12px;box-shadow:0 8px 24px rgba(15,21,29,.12);width:260px;">
                      @csrf
                      <label style="font-size:12.5px;font-weight:600;">Bank transaction reference</label>
                      <input class="input" type="text" name="reference" required maxlength="100" placeholder="e.g. DBBL-884320" style="width:100%;margin:6px 0 10px;">
                      <button class="btn btn-sm btn-orange" type="submit">Confirm Payment</button>
                    </form>
                  </details>
                  <details style="position:relative;display:inline-block;">
                    <summary class="btn btn-ghost btn-sm" style="cursor:pointer;list-style:none;display:inline-flex;color:var(--red);">Reject</summary>
                    <form method="post" action="{{ route('admin.payouts.reject', $payout) }}" style="position:absolute;right:0;top:38px;z-index:5;background:#fff;border:1px solid #e4e7ec;border-radius:10px;padding:12px;box-shadow:0 8px 24px rgba(15,21,29,.12);width:260px;">
                      @csrf
                      <label style="font-size:12.5px;font-weight:600;">Rejection note (vendor sees this)</label>
                      <textarea class="textarea" name="note" required maxlength="300" rows="2" style="width:100%;margin:6px 0 10px;" placeholder="e.g. bank account mismatch"></textarea>
                      <button class="btn btn-sm" type="submit" style="color:var(--red);">Reject Request</button>
                    </form>
                  </details>
                @else
                  @if ($payout->reference)<span style="font-size:12px;color:#69707c;">ref {{ $payout->reference }}</span>@endif
                  @if ($payout->processed_at)<span style="font-size:12px;color:#69707c;"> · {{ \App\Support\Clock::display($payout->processed_at, 'd M Y') }}</span>@endif
                @endif
              </td>
            </tr>
          @empty
            <tr><td colspan="7" style="text-align:center;padding:34px;color:#69707c;">No payout requests.</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
    @include('partials.pagination', ['paginator' => $payouts])
  </section>
@endsection
