@extends('layouts.admin')
@section('title', 'New Voucher — Accounts — Universe Tech Admin')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/accounts.css') }}">
@endpush

@php
    $oldLines = old('lines');
    if (! is_array($oldLines) || $oldLines === []) {
        $oldLines = [
            ['account_id' => $presetAccount ?: '', 'debit' => '', 'credit' => '', 'memo' => ''],
            ['account_id' => '', 'debit' => '', 'credit' => '', 'memo' => ''],
        ];
    }
@endphp

@section('content')
  <a class="back-link" href="{{ route('admin.accounts.vouchers') }}">
    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M15 5l-7 7 7 7"/></svg>
    Back to Vouchers
  </a>

  <div class="db-page-head">
    <div>
      <h1>New Voucher</h1>
      <p>Double-entry: total debit must equal total credit. The voucher is posted immediately and cannot be edited — only voided (reversal).</p>
    </div>
  </div>

  @if ($errors->any())
    <div class="acc-warn-box">
      @foreach ($errors->all() as $err)
        <div>{{ $err }}</div>
      @endforeach
    </div>
  @endif

  <form method="post" action="{{ route('admin.accounts.vouchers.store') }}" id="accVoucherForm">
    @csrf
    <section class="db-panel">
      <div class="db-panel-head"><h2>Voucher Header</h2></div>
      <div class="db-panel-body">
        <div class="acc-voucher-head">
          <label>Voucher type *
            <select class="select" name="type" required style="margin-top:4px;">
              @foreach ($types as $key => $meta)
                <option value="{{ $key }}" @selected(old('type', $type) === $key)>{{ $meta['label'] }} ({{ $meta['prefix'] }})</option>
              @endforeach
            </select>
          </label>
          <label>Date *
            <input class="input" type="date" name="date" required value="{{ old('date', $today) }}" style="margin-top:4px;">
          </label>
          <label>Reference
            <input class="input" type="text" name="reference" maxlength="80" value="{{ old('reference') }}" placeholder="e.g. INV-2045, cheque no, order no" style="margin-top:4px;">
          </label>
          <label>Narration *
            <input class="input" type="text" name="narration" required maxlength="300" value="{{ old('narration') }}" placeholder="What is this voucher for?" style="margin-top:4px;">
          </label>
          <label>Branch / Hub
            <select class="select" name="branch_id" style="margin-top:4px;">
              <option value="">— Company-wide (no branch) —</option>
              @foreach ($branches as $br)
                <option value="{{ $br->id }}" @selected((int) old('branch_id', (int) request()->query('branch', 0)) === $br->id)>{{ $br->name }} ({{ $br->code }})</option>
              @endforeach
            </select>
          </label>
        </div>
      </div>
    </section>

    <section class="db-panel" style="margin-top:16px;">
      <div class="db-panel-head">
        <h2>Voucher Lines</h2>
        <button class="btn btn-ghost btn-sm" type="button" id="accAddLine">+ Add Line</button>
      </div>
      <div class="db-panel-body">
        <div class="acc-lines-wrap">
          <table class="acc-lines-table">
            <thead>
              <tr>
                <th>Account</th>
                <th class="acc-line-amt">Debit</th>
                <th class="acc-line-amt">Credit</th>
                <th>Memo (optional)</th>
                <th></th>
              </tr>
            </thead>
            <tbody id="accLines">
              @foreach ($oldLines as $i => $row)
                <tr class="acc-line">
                  <td>
                    <select class="select" name="lines[{{ $i }}][account_id]">
                      <option value="">— Select account —</option>
                      @include('admin.accounts.partials.account-options', ['accounts' => $accounts, 'selected' => (int) ($row['account_id'] ?? 0)])
                    </select>
                  </td>
                  <td><input class="input acc-dr-input acc-num" type="number" step="0.01" min="0" name="lines[{{ $i }}][debit]" value="{{ $row['debit'] ?? '' }}" placeholder="0.00"></td>
                  <td><input class="input acc-cr-input acc-num" type="number" step="0.01" min="0" name="lines[{{ $i }}][credit]" value="{{ $row['credit'] ?? '' }}" placeholder="0.00"></td>
                  <td><input class="input" type="text" maxlength="200" name="lines[{{ $i }}][memo]" value="{{ $row['memo'] ?? '' }}" placeholder="Line memo"></td>
                  <td class="acc-line-x"><button type="button" class="acc-remove-line" title="Remove line">×</button></td>
                </tr>
              @endforeach
            </tbody>
          </table>
        </div>

        <div class="acc-totals-bar">
          <span class="item">Total Debit <b id="accTotalDr">{{ \App\Support\Money::format(0) }}</b></span>
          <span class="item">Total Credit <b id="accTotalCr">{{ \App\Support\Money::format(0) }}</b></span>
          <span class="acc-balance-pill empty" id="accBalance">Enter debit and credit amounts</span>
        </div>
      </div>
    </section>

    <div class="acc-actions" style="margin-top:16px;">
      <button class="btn btn-orange" type="submit" id="accPostBtn">Save &amp; Post Voucher</button>
      <a class="btn btn-ghost" href="{{ route('admin.accounts.vouchers') }}">Cancel</a>
      <span class="acc-sub" style="display:inline;">A posted voucher can only be corrected by voiding it.</span>
    </div>
  </form>

  <template id="accLineTpl">
    <tr class="acc-line">
      <td>
        <select class="select" name="lines[__I__][account_id]">
          <option value="">— Select account —</option>
          @include('admin.accounts.partials.account-options', ['accounts' => $accounts, 'selected' => 0])
        </select>
      </td>
      <td><input class="input acc-dr-input acc-num" type="number" step="0.01" min="0" name="lines[__I__][debit]" placeholder="0.00"></td>
      <td><input class="input acc-cr-input acc-num" type="number" step="0.01" min="0" name="lines[__I__][credit]" placeholder="0.00"></td>
      <td><input class="input" type="text" maxlength="200" name="lines[__I__][memo]" placeholder="Line memo"></td>
      <td class="acc-line-x"><button type="button" class="acc-remove-line" title="Remove line">×</button></td>
    </tr>
  </template>
@endsection

@push('scripts')
<script>
  (function () {
    var tbody = document.getElementById('accLines');
    var tpl = document.getElementById('accLineTpl');
    var addBtn = document.getElementById('accAddLine');
    var symbol = @json(\App\Support\Money::symbol());
    var nextIndex = tbody ? tbody.querySelectorAll('tr.acc-line').length : 0;

    function money(n) {
      var neg = n < 0;
      var num = Math.abs(n).toFixed(2).replace(/\B(?=(\d{3})+(?!\d))/g, ',');
      return (neg ? '−' : '') + symbol + num;
    }

    function recalc() {
      var dr = 0, cr = 0;
      tbody.querySelectorAll('.acc-dr-input').forEach(function (i) { dr += parseFloat(i.value) || 0; });
      tbody.querySelectorAll('.acc-cr-input').forEach(function (i) { cr += parseFloat(i.value) || 0; });
      document.getElementById('accTotalDr').textContent = money(dr);
      document.getElementById('accTotalCr').textContent = money(cr);

      var pill = document.getElementById('accBalance');
      var diff = Math.round((dr - cr) * 100) / 100;
      if (dr === 0 && cr === 0) {
        pill.className = 'acc-balance-pill empty';
        pill.textContent = 'Enter debit and credit amounts';
      } else if (Math.abs(diff) < 0.005 && dr > 0) {
        pill.className = 'acc-balance-pill ok';
        pill.textContent = '✓ Balanced — debit = credit';
      } else {
        pill.className = 'acc-balance-pill bad';
        pill.textContent = (diff > 0 ? 'Debit exceeds credit by ' : 'Credit exceeds debit by ') + money(Math.abs(diff));
      }
    }

    function addRow() {
      var html = tpl.innerHTML.replace(/__I__/g, String(nextIndex++));
      var wrap = document.createElement('tbody');
      wrap.innerHTML = html.trim();
      var row = wrap.querySelector('tr');
      tbody.appendChild(row);
      recalc();
    }

    if (addBtn) addBtn.addEventListener('click', addRow);

    tbody.addEventListener('input', function (e) {
      if (e.target.classList.contains('acc-dr-input') && parseFloat(e.target.value) > 0) {
        var row = e.target.closest('tr');
        var cr = row.querySelector('.acc-cr-input');
        if (cr) cr.value = '';
      }
      if (e.target.classList.contains('acc-cr-input') && parseFloat(e.target.value) > 0) {
        var row2 = e.target.closest('tr');
        var drIn = row2.querySelector('.acc-dr-input');
        if (drIn) drIn.value = '';
      }
      recalc();
    });

    tbody.addEventListener('click', function (e) {
      var btn = e.target.closest('.acc-remove-line');
      if (!btn) return;
      var rows = tbody.querySelectorAll('tr.acc-line');
      if (rows.length <= 2) {
        alert('A voucher needs at least two lines — clear the amounts instead of removing the row.');
        return;
      }
      btn.closest('tr').remove();
      recalc();
    });

    recalc();
  })();
</script>
@endpush
