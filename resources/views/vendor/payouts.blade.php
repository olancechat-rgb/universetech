@extends('layouts.dashboard', ['dashSection' => 'vendor'])
@section('title', 'Payouts & Wallet — Universe Tech Vendor')

@push('styles')
<style>
    /* ---- merchant/payouts page-specific ---- */
    .pay-grid { display: grid; grid-template-columns: 7fr 5fr; gap: 16px; align-items: start; }
    .pay-col { display: grid; gap: 16px; }
    .balance-block { border-radius: 12px; padding: 20px 22px; background: linear-gradient(120deg, #16202e, #22374f); color: #fff; }
    .balance-kicker { font-size: 12px; letter-spacing: 1.4px; text-transform: uppercase; color: #9fb0c3; }
    .balance-big { font-size: 34px; font-weight: 800; line-height: 1.15; margin: 4px 0 2px; }
    .balance-sub { font-size: 13px; color: #b7c6d6; }
    .balance-split { display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 10px; margin-top: 16px; }
    .balance-split div { background: rgba(255,255,255,.08); border-radius: 10px; padding: 10px 12px; }
    .balance-split b { display: block; font-size: 15px; }
    .balance-split span { font-size: 11.5px; color: #b7c6d6; }
    .amt-wrap { position: relative; }
    .amt-wrap .taka { position: absolute; left: 12px; top: 50%; transform: translateY(-50%); color: #69707c; font-weight: 700; }
    .amt-wrap .input { padding-left: 30px; font-size: 16px; font-weight: 700; }
    .quick-amts { display: flex; gap: 8px; flex-wrap: wrap; margin-top: 10px; }
    .quick-amts button { font-size: 12.5px; font-weight: 600; padding: 5px 13px; border-radius: 999px; border: 1px solid #d2d7de; background: #fff; cursor: pointer; }
    .quick-amts button:hover { border-color: #1b3a57; color: #1b3a57; }
    @media (max-width: 992px) { .pay-grid { grid-template-columns: 1fr; } }
</style>
@endpush

@section('content')
  @php $vendor = auth('vendor')->user()->vendor; @endphp
  <div class="db-page-head">
    <div>
      <h1>Payouts &amp; Wallet</h1>
      <p>Your earnings from delivered orders — request a payout any time from your available balance</p>
    </div>
  </div>

  <div class="pay-grid">
    <div class="pay-col">
      <section class="db-panel">
        <div class="db-panel-head">
          <h2>Wallet Transactions</h2>
          <span class="pill muted">{{ $transactions->total() }} entries</span>
        </div>
        @if ($transactions->isEmpty())
          <div class="db-panel-body" style="text-align:center;padding:36px 20px;">
            <div style="font-size:32px;margin-bottom:8px;">💰</div>
            <p style="margin:0;font-weight:700;">No wallet activity yet</p>
            <p style="color:#69707c;font-size:13px;margin:4px 0 0;">Deliver an order — your share (minus commission) is credited automatically.</p>
          </div>
        @else
          <div class="db-table-wrap">
            <table class="db-table">
              <thead><tr><th>Date</th><th>Order</th><th>Description</th><th class="num">Amount</th><th class="num">Balance</th></tr></thead>
              <tbody>
                @foreach ($transactions as $t)
                  <tr>
                    <td>{{ \App\Support\Clock::display($t->created_at, 'd M Y') }}</td>
                    <td>@if ($t->order)<a href="{{ route('vendor.orders.show', $t->order) }}">{{ $t->order->order_no }}</a>@else—@endif</td>
                    <td title="{{ $t->description }}">{{ \Illuminate\Support\Str::limit($t->description, 26) }}</td>
                    <td class="num" style="color:var(--green);font-weight:700;">+{{ \App\Support\ProductCard::money($t->amount) }}</td>
                    <td class="num">{{ \App\Support\ProductCard::money($t->balance_after) }}</td>
                  </tr>
                @endforeach
              </tbody>
            </table>
          </div>
          @include('partials.pagination', ['paginator' => $transactions])
        @endif
      </section>

      <section class="db-panel">
        <div class="db-panel-head">
          <h2>Payout History</h2>
        </div>
        @if ($payouts->isEmpty())
          <div class="db-panel-body" style="padding:20px;color:#69707c;font-size:13.5px;">No payout requests yet.</div>
        @else
          <div class="db-table-wrap">
            <table class="db-table">
              <thead><tr><th>Requested</th><th class="num">Amount</th><th>Method</th><th>Status</th><th>Processed</th></tr></thead>
              <tbody>
                @foreach ($payouts as $p)
                  <tr>
                    <td>{{ \App\Support\Clock::display($p->created_at, 'd M Y') }}</td>
                    <td class="num"><b>{{ \App\Support\ProductCard::money($p->amount) }}</b></td>
                    <td>{{ $p->method === 'bank' ? 'Bank — '.\Illuminate\Support\Str::limit($vendor->bank_name ?? 'account', 14) : 'Mobile — '.\Illuminate\Support\Str::limit($vendor->mobile_wallet_number ?? 'wallet', 14) }}</td>
                    <td>
                      @if ($p->status === 'requested')<span class="pill pending">Requested</span>
                      @elseif ($p->status === 'approved')<span class="pill info">Approved</span>
                      @elseif ($p->status === 'paid')<span class="pill success">Paid</span>
                      @else<span class="pill danger">Rejected</span>@endif
                    </td>
                    <td>{{ ($p->processed_at ? \App\Support\Clock::display($p->processed_at, 'd M Y') : '—') }}</td>
                  </tr>
                @endforeach
              </tbody>
            </table>
          </div>
        @endif
      </section>
    </div>

    <div class="pay-col">
      <div class="balance-block">
        <div class="balance-kicker">Available balance</div>
        <div class="balance-big">{{ \App\Support\ProductCard::money($balance) }}</div>
        <div class="balance-sub">Net of platform commission · payout requests processed within 2 working days</div>
        <div class="balance-split">
          <div><b>{{ \App\Support\ProductCard::money($gross) }}</b><span>Lifetime earned</span></div>
          <div><b>{{ \App\Support\ProductCard::money($paidOut) }}</b><span>Paid out</span></div>
          <div><b>{{ \App\Support\ProductCard::money($pendingPayout) }}</b><span>Pending requests</span></div>
        </div>
      </div>

      <section class="db-panel">
        <div class="db-panel-head"><h2>Request a Payout</h2></div>
        <div class="db-panel-body">
          @if ($errors->any())
            <div class="alert alert-error" style="margin-bottom:12px;">@foreach ($errors->all() as $err)<div>{{ $err }}</div>@endforeach</div>
          @endif
          <form action="{{ route('vendor.payouts.request') }}" method="post">
            @csrf
            <div class="fg">
              <label for="poAmount">Amount <span class="req">*</span></label>
              <div class="amt-wrap">
                <span class="taka">{{ \App\Support\Money::symbol() }}</span>
                <input class="input" id="poAmount" type="number" name="amount" min="{{ $minPayout }}" step="0.01" value="{{ old('amount') ?: max($minPayout, floor($balance)) }}" required>
              </div>
              <div class="quick-amts">
                <button type="button" onclick="document.getElementById('poAmount').value={{ max($minPayout, floor($balance * 0.25)) }}">25%</button>
                <button type="button" onclick="document.getElementById('poAmount').value={{ max($minPayout, floor($balance * 0.5)) }}">50%</button>
                <button type="button" onclick="document.getElementById('poAmount').value={{ max($minPayout, floor($balance)) }}">All</button>
              </div>
              <p class="form-note">Minimum {{ \App\Support\Money::format($minPayout) }}. Available: <b>{{ \App\Support\ProductCard::money($balance) }}</b></p>
            </div>
            <div class="fg">
              <label for="poMethod">Payout Method <span class="req">*</span></label>
              <select class="select" id="poMethod" name="method" required>
                <option value="bank" {{ old('method') === 'bank' ? 'selected' : '' }} {{ $vendor->bank_account_number ? '' : 'disabled' }}>Bank transfer — {{ $vendor->bank_account_number ? '•••• '.substr($vendor->bank_account_number, -4) : 'add account in Settings' }}</option>
                <option value="mobile" {{ old('method') === 'mobile' ? 'selected' : '' }} {{ $vendor->mobile_wallet_number ? '' : 'disabled' }}>Mobile wallet — {{ $vendor->mobile_wallet_number ?: 'add number in Settings' }}</option>
              </select>
            </div>
            <div class="fg">
              <label for="poNote">Note (optional)</label>
              <input class="input" id="poNote" type="text" name="note" value="{{ old('note') }}" maxlength="300" placeholder="e.g. urgent — shop restock">
            </div>
            <button class="btn btn-orange" type="submit" {{ $balance < $minPayout ? 'disabled' : '' }}>Request Payout</button>
          </form>
        </div>
      </section>
    </div>
  </div>
@endsection
