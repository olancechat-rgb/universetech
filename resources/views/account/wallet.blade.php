@extends('layouts.dashboard', ['dashSection' => 'account'])
@section('title', 'Reward Wallet — Universe Tech')

@push('styles')
<style>
    /* ---- page-specific: reward wallet ---- */
    .wallet-grid { display: grid; grid-template-columns: 340px 1fr; gap: 16px; align-items: start; }
    .balance-card { background: linear-gradient(135deg, #16202e 0%, #23324a 60%, #2c405e 100%); border-radius: 12px; color: #fff; padding: 22px; position: relative; overflow: hidden; }
    .balance-card::after { content: ""; position: absolute; right: -40px; top: -40px; width: 150px; height: 150px; border-radius: 50%; background: rgba(242,101,34,.18); }
    .balance-label { font-size: 12px; letter-spacing: 1.4px; text-transform: uppercase; color: #9fb2c8; }
    .balance-value { font-size: 34px; font-weight: 800; line-height: 1.15; margin: 4px 0 2px; }
    .balance-value small { font-size: 15px; font-weight: 600; color: #9fb2c8; }
    .balance-sub { font-size: 12.5px; color: #c0cbd9; }
    .balance-equal { margin-top: 12px; font-size: 13px; color: #f9ab00; font-weight: 700; }
    .ref-code-box { display: flex; align-items: center; gap: 10px; flex-wrap: wrap; background: #f7f9fb; border: 1px dashed #d2d7de; border-radius: 10px; padding: 12px 14px; }
    .ref-code { font-size: 18px; font-weight: 800; letter-spacing: 1.5px; color: #1b3a57; }
    .rules-list { list-style: none; margin: 0; padding: 0; display: flex; flex-direction: column; gap: 10px; }
    .rules-list li { display: flex; gap: 10px; align-items: flex-start; font-size: 13.5px; color: #454c56; }
    .rules-list svg { flex: none; color: #1e8e3e; margin-top: 1px; }
    .earn { color: #1e8e3e; font-weight: 700; }
    .spend { color: #d93025; font-weight: 700; }
    @media (max-width: 992px) { .wallet-grid { grid-template-columns: 1fr; } }
</style>
@endpush

@section('content')
  <div class="db-page-head">
    <div>
      <h1>Reward Wallet</h1>
      <p>Points from every order and review — every point is worth {{ \App\Support\Money::format(1) }} towards delivery vouchers</p>
    </div>
  </div>

  <div class="wallet-grid">
    <div class="side-stack">
      <div class="balance-card">
        <div class="balance-label">Current Balance</div>
        <div class="balance-value">{{ number_format($balance) }} <small>pts</small></div>
        <div class="balance-sub">Lifetime earned: <b>{{ number_format($lifetime) }}</b> pts · redeemed so far: <b>{{ number_format($redeemed) }}</b> pts</div>
        <div class="balance-equal">≈ {{ \App\Support\ProductCard::money($balance) }} in delivery voucher value (1 pt = {{ \App\Support\Money::format(1) }})</div>
      </div>

      <section class="db-panel">
        <div class="db-panel-head"><h2>How Points Work</h2></div>
        <div class="db-panel-body">
          <ul class="rules-list">
            <li><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round"><path d="M20 6 9 17l-5-5"/></svg><span><b>{{ \App\Support\Money::format(100) }} spent = 1 point</b> — credited automatically the moment an order is placed.</span></li>
            <li><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round"><path d="M20 6 9 17l-5-5"/></svg><span><b>Approved review = 10 points</b> — awarded after our team publishes it.</span></li>
            <li><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round"><path d="M20 6 9 17l-5-5"/></svg><span><b>Referral = 50 points</b> — when a friend joins through your link.</span></li>
            <li><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round"><path d="M20 6 9 17l-5-5"/></svg><span>1 point = {{ \App\Support\Money::format(1) }} towards delivery or service-center vouchers.</span></li>
          </ul>
        </div>
      </section>
    </div>

    <section class="db-panel">
      <div class="db-panel-head">
        <h2>Points History</h2>
        <span class="pill muted">{{ $events->total() }} events</span>
      </div>
      @if ($events->isEmpty())
        <div class="db-panel-body" style="text-align:center;padding:36px 20px;">
          <div style="font-size:32px;margin-bottom:8px;">🎁</div>
          <p style="margin:0;font-weight:700;">No points yet</p>
          <p style="color:#69707c;font-size:13px;margin:4px 0 12px;">Place an order or write a review — points land here instantly.</p>
        </div>
      @else
        <div class="db-table-wrap">
          <table class="db-table" id="walletTable">
            <thead><tr><th>Date</th><th>Activity</th><th>Type</th><th class="num">Points</th></tr></thead>
            <tbody>
              @foreach ($events as $event)
                <tr>
                  <td>{{ \App\Support\Clock::display($event->created_at, 'd M Y') }}</td>
                  <td>{{ $event->description ?? 'Reward' }}</td>
                  <td><span class="pill muted">{{ $event->type }}</span></td>
                  <td class="num {{ $event->points >= 0 ? 'earn' : 'spend' }}">{{ $event->points >= 0 ? '+' : '' }}{{ number_format($event->points) }}</td>
                </tr>
              @endforeach
            </tbody>
          </table>
        </div>
      @endif
    </section>
  </div>
@endsection
