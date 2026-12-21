@extends('layouts.admin')
@section('title', 'Attributes — Universe Tech Admin')

@push('styles')
<style>
    .attr-layout { display: grid; grid-template-columns: 340px 1fr; gap: 14px; align-items: start; }
    .attr-new { display: grid; gap: 10px; }
    .attr-new label { font-size: 12.5px; font-weight: 700; color: #3d4650; }
    .attr-card { padding: 14px 17px; border-bottom: 1px solid #eef0f3; }
    .attr-card:last-child { border-bottom: 0; }
    .attr-head { display: flex; align-items: center; gap: 8px; flex-wrap: wrap; margin-bottom: 8px; }
    .attr-main { display: flex; align-items: center; gap: 6px; flex: 1 1 420px; min-width: 0; flex-wrap: wrap; }
    .attr-main .attr-name { flex: 1 1 140px; min-width: 120px; font-weight: 700; }
    .attr-main .attr-type { flex: none; width: 106px; }
    .attr-main .attr-pos { flex: none; width: 62px; }
    .attr-actions { display: flex; align-items: center; gap: 6px; flex: none; margin-left: auto; }
    .attr-actions form { display: inline-flex; }
    .attr-actions .pill { white-space: nowrap; }
    .attr-del { color: var(--red); }
    .av-row { display: flex; gap: 8px; align-items: center; padding: 6px 0; border-bottom: 1px dashed #eef0f3; font-size: 13px; }
    .av-row:last-of-type { border-bottom: 0; }
    .av-dot { width: 22px; height: 22px; border-radius: 50%; border: 1px solid #d5d9df; flex: none; box-shadow: inset 0 0 0 2px #fff; }
    .av-used { font-size: 11.5px; color: #7b8490; }
    .av-hex { font-size: 11.5px; color: #7b8490; }
    .av-row form { margin-left: auto; display: inline-flex; }
    .attr-x { padding: 2px 9px; line-height: 1.2; }
    .new-form { display: flex; gap: 8px; align-items: center; flex-wrap: wrap; padding-top: 10px; border-top: 1px dashed #e6e9ed; margin-top: 6px; }
    @media (max-width: 1100px) { .attr-layout { grid-template-columns: 1fr; } }
</style>
@endpush

@section('content')
  <div class="db-page-head">
    <div>
      <h1>Attributes</h1>
      <p>Global options (color, size, RAM…) — assign values to products from the product form; unassigned never shows on the storefront</p>
    </div>
  </div>

  <div class="attr-layout">
    <section class="db-panel">
      <div class="db-panel-head"><h2>New Attribute</h2></div>
      <form class="db-panel-body attr-new" method="post" action="{{ route('admin.attributes.store') }}">
        @csrf
        <label>Name *<input class="input" type="text" name="name" required maxlength="60" placeholder="e.g. Color / Size / RAM" style="margin-top:4px;"></label>
        <label>Storefront control
          <select class="select" name="input_type" style="margin-top:4px;">
            <option value="pill">Pill buttons (Size, RAM, Storage…)</option>
            <option value="color">Color swatches (needs hex per value)</option>
          </select>
        </label>
        <button class="btn btn-orange" type="submit">Create Attribute</button>
      </form>
    </section>

    <section class="db-panel">
      <div class="db-panel-head">
        <h2>Existing Attributes</h2>
        <span class="pill muted">{{ $attributes->count() }} total</span>
      </div>
      @forelse ($attributes as $attribute)
        <div class="attr-card">
          <div class="attr-head">
            <form class="attr-main" method="post" action="{{ route('admin.attributes.update', $attribute) }}">
              @csrf
              <input class="input attr-name" type="text" name="name" value="{{ $attribute->name }}" maxlength="60" aria-label="Attribute name">
              <select class="select attr-type" name="input_type" aria-label="Storefront control">
                <option value="pill" {{ $attribute->input_type === 'pill' ? 'selected' : '' }}>Pills</option>
                <option value="color" {{ $attribute->input_type === 'color' ? 'selected' : '' }}>Swatches</option>
              </select>
              <input class="input attr-pos" type="number" name="position" value="{{ $attribute->position }}" min="0" title="Position" aria-label="Position">
              <button class="btn btn-ghost btn-sm" type="submit">Save</button>
            </form>
            <div class="attr-actions">
              <span class="pill {{ $attribute->is_active ? 'success' : 'danger' }}">{{ $attribute->is_active ? 'Active' : 'Off' }}</span>
              <form method="post" action="{{ route('admin.attributes.toggle', $attribute) }}">
                @csrf
                <button class="btn btn-ghost btn-sm" type="submit">{{ $attribute->is_active ? 'Disable' : 'Enable' }}</button>
              </form>
              <form method="post" action="{{ route('admin.attributes.destroy', $attribute) }}" onsubmit="return confirm('Delete {{ $attribute->name }} and remove it from every product?');">
                @csrf
                @method('DELETE')
                <button class="btn btn-ghost btn-sm attr-del" type="submit">Delete</button>
              </form>
            </div>
          </div>

          <div>
            @forelse ($attribute->values as $value)
              <div class="av-row">
                @if ($attribute->input_type === 'color')<span class="av-dot" style="background: {{ $value->swatch ?: '#e4e7ec' }};"></span>@endif
                <b>{{ $value->label }}</b>
                <span class="av-used">{{ $used[$value->id] ?? 0 }} products</span>
                @if ($attribute->input_type === 'color' && $value->swatch)<code class="av-hex">{{ $value->swatch }}</code>@endif
                <form method="post" action="{{ route('admin.attributes.values.destroy', $value) }}" onsubmit="return confirm('Remove {{ $value->label }}?');">
                  @csrf
                  @method('DELETE')
                  <button class="btn btn-ghost btn-sm attr-x" type="submit" aria-label="Remove {{ $value->label }}">×</button>
                </form>
              </div>
            @empty
              <p style="margin:0 0 4px;font-size:13px;color:#7b8490;">No values yet — add the first one below.</p>
            @endforelse
            <form class="new-form" method="post" action="{{ route('admin.attributes.values.store', $attribute) }}">
              @csrf
              <input class="input" type="text" name="label" required maxlength="80" placeholder="Value label (e.g. White / 16GB)" style="width:190px;">
              @if ($attribute->input_type === 'color')
                <input class="input" type="text" name="swatch" maxlength="12" placeholder="#1a6ee0" style="width:100px;" title="Hex color">
              @endif
              <button class="btn btn-sm" type="submit">+ Add Value</button>
            </form>
          </div>
        </div>
      @empty
        <div class="db-panel-body" style="text-align:center;padding:42px 20px;color:#69707c;">
          <p style="margin:0;font-weight:700;color:#454c56;">No attributes yet</p>
          <p style="font-size:13.5px;margin:4px 0 0;">Create Color, Size, RAM… on the left, then assign them per product.</p>
        </div>
      @endforelse
    </section>
  </div>
@endsection
