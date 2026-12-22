@extends('layouts.admin')
@section('title', 'Chart of Accounts — Universe Tech Admin')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/accounts.css') }}">
@endpush

@section('content')
  <div class="db-page-head">
    <div>
      <h1>Chart of Accounts</h1>
      <p>Ledger accounts grouped by type — {{ $totalAccounts }} accounts. Cash &amp; Bank flags drive the books; system accounts keep their code &amp; type locked.</p>
    </div>
    <div class="acc-head-actions">
      <a class="btn btn-ghost btn-sm" href="{{ route('admin.accounts.reports.trial') }}">Trial Balance</a>
      <a class="btn btn-ghost btn-sm" href="{{ route('admin.accounts.vouchers.create') }}">+ New Voucher</a>
      <a class="btn btn-orange btn-sm" href="{{ route('admin.accounts.accounts.create') }}">+ Add Account</a>
    </div>
  </div>

  @foreach ($types as $typeKey => $meta)
    @php $list = $grouped->get($typeKey, collect()); @endphp
    <section class="db-panel acc-type-block">
      <div class="db-panel-head">
        <h2>{{ $meta['label'] }}</h2>
        <span class="pill {{ $meta['class'] }}">{{ $list->count() }} {{ \Illuminate\Support\Str::plural('account', $list->count()) }}</span>
      </div>
      <div class="db-table-wrap">
        <table class="db-table">
          <thead>
            <tr>
              <th>Code</th>
              <th>Account</th>
              <th>Flags</th>
              <th class="acc-num">Opening</th>
              <th class="acc-num">Balance</th>
              <th>Status</th>
              <th></th>
            </tr>
          </thead>
          <tbody>
            @forelse ($list as $account)
              @php $bal = round((float) ($balances[$account->id] ?? 0), 2); @endphp
              <tr class="{{ $account->is_active ? '' : 'acc-dim' }}">
                <td><span class="acc-code">{{ $account->code }}</span></td>
                <td>
                  <a href="{{ route('admin.accounts.reports.ledger', ['account' => $account->id]) }}"><b>{{ $account->name }}</b></a>
                  @if ($account->is_system)<span class="pill muted" style="margin-left:4px;">System</span>@endif
                  @if ($account->note)<span class="acc-sub">{{ $account->note }}</span>@endif
                </td>
                <td>
                  @if ($account->is_cash)<span class="pill success">Cash</span>@endif
                  @if ($account->is_bank)<span class="pill info">Bank</span>@endif
                  @if (! $account->is_cash && ! $account->is_bank)<span class="acc-muted">—</span>@endif
                </td>
                <td class="acc-num">
                  @if ((float) $account->opening_balance > 0)
                    {{ \App\Support\Money::format((float) $account->opening_balance) }} <span class="acc-muted">{{ strtoupper($account->opening_type ?? 'debit') }}</span>
                  @else
                    <span class="acc-muted">—</span>
                  @endif
                </td>
                <td class="acc-num {{ $bal < 0 ? 'acc-neg' : '' }}">
                  @if (abs($bal) < 0.005)
                    <span class="acc-muted">{{ \App\Support\Money::format(0) }}</span>
                  @else
                    {{ \App\Support\Money::format(abs($bal)) }} {{ $bal < 0 ? 'Cr' : 'Dr' }}
                  @endif
                </td>
                <td><span class="pill {{ $account->is_active ? 'success' : 'muted' }}">{{ $account->is_active ? 'Active' : 'Inactive' }}</span></td>
                <td>
                  <div class="acc-actions">
                    <a class="btn btn-ghost btn-sm" href="{{ route('admin.accounts.reports.ledger', ['account' => $account->id]) }}">Ledger</a>
                    <a class="btn btn-ghost btn-sm" href="{{ route('admin.accounts.accounts.edit', $account) }}">Edit</a>
                  </div>
                </td>
              </tr>
            @empty
              <tr><td colspan="7" class="acc-empty">No {{ strtolower($meta['label']) }} accounts yet.</td></tr>
            @endforelse
          </tbody>
        </table>
      </div>
    </section>
  @endforeach
@endsection
