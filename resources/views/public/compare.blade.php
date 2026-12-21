@extends('layouts.public')

@section('title', 'Compare Products | Universe Tech')
@section('description', 'Compare up to 4 products side by side — price, specs, warranty and stock at Universe Tech.')

@push('styles')
<style>
    /* ---- compare page ---- */
    .cmp-head { display: flex; align-items: baseline; gap: 14px; flex-wrap: wrap; margin: 4px 0 6px; }
    .cmp-head h1 { margin: 0; font-size: 26px; font-weight: 800; }
    .cmp-head .count { color: var(--muted); font-size: 14px; }
    .cmp-tools { display: flex; align-items: center; gap: 18px; flex-wrap: wrap; margin: 0 0 14px; }
    .cmp-tools .checkline { font-size: 14px; }
    .cmp-tools .clear-all { font-size: 13.5px; font-weight: 600; color: var(--red); }

    .compare-wrap { max-height: 76vh; overflow: auto; border-radius: var(--radius-lg); }
    .compare-wrap table.table { min-width: 940px; }
    .compare-wrap td, .compare-wrap th { vertical-align: top; }

    /* sticky spec-label column + sticky header row */
    .compare-wrap thead th { position: sticky; top: 0; z-index: 3; background: var(--bg); }
    .compare-wrap td.spec-label {
      position: sticky; left: 0; z-index: 2; background: #fff;
      font-weight: 700; white-space: nowrap; box-shadow: 2px 0 0 var(--line);
    }
    .compare-wrap thead th.spec-h {
      position: sticky; left: 0; top: 0; z-index: 5;
      background: var(--bg); box-shadow: 2px 0 0 var(--line);
    }

    /* product header cells */
    .cmp-card { display: grid; gap: 8px; justify-items: center; text-align: center; padding: 8px 4px; min-width: 200px; }
    .cmp-card img { width: 170px; border-radius: var(--radius); }
    .cmp-card .cmp-brand { font-size: 11.5px; color: var(--faint); text-transform: uppercase; letter-spacing: .6px; }
    .cmp-card .cmp-name { font-size: 14.5px; font-weight: 700; line-height: 1.3; }
    .cmp-card .cmp-name a { color: var(--text); }
    .cmp-card .cmp-name a:hover { color: var(--orange-600); }
    .cmp-card .stars { display: inline-flex; gap: 2px; color: var(--yellow); }
    .cmp-card .cmp-rate { font-size: 12.5px; color: var(--muted); }
    .cmp-card .btn { width: 100%; }
    .cmp-remove {
      background: none; border: 0; color: var(--red); font-size: 12.5px; font-weight: 600; padding: 0;
    }
    .cmp-remove:hover { text-decoration: underline; }

    /* add-more slot */
    .add-col { vertical-align: middle; }
    .add-slot {
      display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 8px;
      min-height: 260px; margin: 12px; border: 2px dashed var(--line-strong); border-radius: var(--radius-lg);
      color: var(--muted); text-align: center; padding: 18px; font-size: 13.5px; text-decoration: none;
    }
    .add-slot:hover { border-color: var(--orange); color: var(--orange-600); text-decoration: none; }
    .add-slot .plus {
      width: 46px; height: 46px; border-radius: 50%; background: var(--bg); color: var(--muted);
      display: flex; align-items: center; justify-content: center;
    }
    .add-slot:hover .plus { background: var(--orange-soft); color: var(--orange-600); }
    .add-slot b { color: var(--text); font-size: 14.5px; }
    .add-slot:hover b { color: var(--orange-600); }

    /* difference highlighting */
    .compare-wrap td.diff { background: var(--yellow-soft); }
    .compare-wrap td.diff::after {
      content: " ◂ differs"; font-size: 10.5px; color: #a1801e; font-weight: 700;
      text-transform: uppercase; letter-spacing: .4px; white-space: nowrap;
    }
    .compare-wrap.only-diff tbody tr.same-row { display: none; }

    .cmp-note { font-size: 13px; color: var(--muted); margin-top: 12px; }

    @media (max-width: 576px) {
      .cmp-head h1 { font-size: 21px; }
      .compare-wrap { max-height: none; overflow-x: auto; }
      .cmp-card img { width: 130px; }
      .compare-wrap thead th { position: static; }
      .compare-wrap td.spec-label { position: static; box-shadow: none; }
      .compare-wrap thead th.spec-h { position: static; box-shadow: none; }
    }
</style>
@endpush

@section('content')
  <!-- ============ BREADCRUMB ============ -->
  <div class="container">
    <ol class="crumbs">
      <li><a href="{{ url('/') }}">Home</a></li>
      <li class="current">Compare</li>
    </ol>
  </div>

  <!-- ============ COMPARE ============ -->
  <main class="container">
    <div class="cmp-head">
      <h1>Compare Products</h1>
      <span class="count" id="cmpCount">{{ $products->count() }} {{ \Illuminate\Support\Str::plural('product', $products->count()) }} on the table</span>
    </div>

    @if ($products->isEmpty())
      <div class="empty">
        <p style="font-size:16px; font-weight:700; color:var(--text);">Nothing to compare yet</p>
        <p>Open any product page and click <b>⇄ Add to Compare</b> to put it on this table (up to 4 products).</p>
        <p><a class="btn" href="{{ route('public.category.show', 'laptop') }}">Browse Laptops</a></p>
      </div>
    @else
      <div class="cmp-tools">
        <label class="checkline">
          <input type="checkbox" id="onlyDiff">
          <span>Show only rows where the products differ</span>
        </label>
        <a class="clear-all" href="{{ route('public.compare.clear') }}">Remove all products</a>
      </div>

      @include('partials.public.alerts')

      <div class="table-wrap compare-wrap" id="cmpWrap">
        <table class="table">
          <thead>
            <tr>
              <th class="spec-h">Specification</th>
              @foreach ($products as $product)
                <th data-col="{{ $loop->index + 1 }}">
                  <div class="cmp-card">
    @if ($product->imageUrl('thumb'))
      <img src="{{ $product->imageUrl('thumb') }}" alt="{{ $product->coverImage?->alt ?: $product->name }}" loading="lazy">
    @else
    <img data-ph="{{ $product->name }}" data-tone="{{ \App\Support\ProductCard::tone($product) }}" data-mode="{{ \App\Support\ProductCard::mode($product) }}" data-w="340" data-h="240" alt="{{ $product->name }}">
    @endif
                    <span class="cmp-brand">{{ $product->brand?->name ?? 'Universe Tech' }}</span>
                    <span class="cmp-name"><a href="{{ route('public.product.show', $product->slug) }}">{{ $product->name }}</a></span>
                    @include('partials.public.stars', ['rating' => (float) ($product->rating_avg ?? 0), 'size' => 13])
                    <span class="cmp-rate">{{ $product->reviews_count > 0 ? round((float) $product->rating_avg, 1).' · '.$product->reviews_count.' reviews' : 'No reviews yet' }}</span>
                    <button class="btn btn-sm js-add-cart" data-name="{{ $product->name }}" data-slug="{{ $product->slug }}" type="button">Add to Cart</button>
                    <a class="cmp-remove" href="{{ route('public.compare.remove', $product->id) }}">✕ Remove this product</a>
                  </div>
                </th>
              @endforeach
              @if ($products->count() < 4)
                <th class="add-col">
                  <a class="add-slot" href="{{ route('public.category.show', $products->first()->category->slug) }}">
                    <span class="plus">
                      <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round"><path d="M12 5v14M5 12h14"/></svg>
                    </span>
                    <b>Add another product</b>
                    <span>Pick one more from the<br>{{ $products->first()->category->name }} category to compare</span>
                  </a>
                </th>
              @endif
            </tr>
          </thead>
          <tbody>
            @php
                // Price / Brand / Model / Warranty, then every spec label in first-seen order
                $leadRows = [
                    'Price' => $products->map(fn ($p) => \App\Support\ProductCard::money($p->price)),
                    'Brand' => $products->map(fn ($p) => $p->brand?->name ?? '—'),
                    'Model' => $products->map(fn ($p) => $p->model_number ?? '—'),
                    'Warranty' => $products->map(fn ($p) => $p->warranty_months.' months'),
                ];
            @endphp

            @foreach (['Price', 'Brand', 'Model', 'Warranty'] as $label)
              @php
                  $values = $leadRows[$label];
                  $same = $values->unique()->count() === 1;
              @endphp
              <tr class="{{ $same ? 'same-row' : '' }}">
                <td class="spec-label">{{ $label }}</td>
                @foreach ($values as $value)
                  <td class="{{ $same ? '' : 'diff' }}">{{ $value }}</td>
                @endforeach
                @if ($products->count() < 4)<td></td>@endif
              </tr>
            @endforeach

            @foreach ($rows as $row)
              @php
                  $values = $products->map(fn ($p) => $specsByProduct[$p->id][$row['group']][$row['label']]['value'] ?? '—');
                  $same = $values->unique()->count() === 1;
              @endphp
              <tr class="{{ $same ? 'same-row' : '' }}">
                <td class="spec-label">{{ $row['label'] }}</td>
                @foreach ($values as $value)
                  <td class="{{ $same ? '' : 'diff' }}">{{ $value }}</td>
                @endforeach
                @if ($products->count() < 4)<td></td>@endif
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>

      <p class="cmp-note">Rows highlighted in yellow are where the products differ. Add products from any category — the table lines up matching spec labels automatically.</p>
    @endif
  </main>
@endsection

@push('scripts')
<script>
  window.addEventListener('DOMContentLoaded', function () {
    var onlyDiff = document.getElementById('onlyDiff');
    var wrap = document.getElementById('cmpWrap');
    if (onlyDiff && wrap) {
      onlyDiff.addEventListener('change', function () {
        wrap.classList.toggle('only-diff', onlyDiff.checked);
      });
    }
  });
</script>
@endpush
