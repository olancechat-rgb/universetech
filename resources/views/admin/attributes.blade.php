@extends('layouts.dashboard', ['dashSection' => 'admin'])
@section('title', 'Attributes — Universe Tech Admin')

@push('styles')
<style>
    .attr-grid { display: grid; grid-template-columns: repeat(2, 1fr); gap: 16px; align-items: start; }
    .attr-card { border: 1px solid #e4e7ec; border-radius: 10px; padding: 14px 16px; }
    .attr-card .ac-head { display: flex; gap: 10px; align-items: center; flex-wrap: wrap; margin-bottom: 10px; }
    .av-row { display: flex; gap: 8px; align-items: center; padding: 6px 0; border-bottom: 1px dashed #eef0f3; font-size: 13.5px; }
    .av-row:last-of-type { border-bottom: 0; }
    .av-dot { width: 22px; height: 22px; border-radius: 50%; border: 1px solid #d5d9df; flex: none; box-shadow: inset 0 0 0 2px #fff; }
    .av-used { font-size: 11.5px; color: #69707c; }
    .new-form { display: flex; gap: 8px; align-items: center; flex-wrap: wrap; padding-top: 10px; border-top: 1px solid #eef0f3; margin-top: 8px; }
    @media (max-width: 1100px) { .attr-grid { grid-template-columns: 1fr; } }
</style>
@endpush

@section('content')
  <div class="db-page-head">
    <div>
      <h1>Attributes</h1>
      <p>Global options (color, size, RAM…) — assign values to products from the product form; unassigned never shows on the storefront</p>
    </div>
  </div>

  <div style="display:grid;grid-template-columns:340px 1fr;gap:16px;align-items:start;">
    <section class="db-panel">
      <div class="db-panel-head"><h2>New Attribute</h2></div>
      <form class="db-panel-body" style="display:grid;gap:10px;" method="post" action="{{ route('admin.attributes.store') }}">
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
      <div class="db-tabs" style="display:flex;gap:2px;padding:0 12px;border-bottom:1px solid #e4e7ec;">
        <a style="padding:12px 16px;font-size:13.5px;font-weight:700;color:#454c56;border-bottom:2px solid #d5541a;">{{ $attributes->count() }} attributes</a>
      </div>
      @forelse ($attributes as $attribute)
        <div style="padding:16px 18px;border-bottom:1px solid #eef0f3;">
          <div class="ac-head">
            <form method="post" action="{{ route('admin.attributes.update', $attribute) }}" style="display:flex;gap:6px;align-items:center;">
              @csrf
              <input class="input" type="text" name="name" value="{{ $attribute->name }}" maxlength="60" style="width:150px;font-weight:700;">
              <select class="select" name="input_type" style="width:110px;">
                <option value="pill" {{ $attribute->input_type === 'pill' ? 'selected' : '' }}>Pills</option>
                <option value="color" {{ $attribute->input_type === 'color' ? 'selected' : '' }}>Swatches</option>
              </select>
              <input class="input" type="number" name="position" value="{{ $attribute->position }}" min="0" style="width:64px;" title="Position">
              <button class="btn btn-ghost btn-sm" type="submit">Save</button>
            </form>
            <form method="post" action="{{ route('admin.attributes.toggle', $attribute) }}">
              @csrf
              <button class="btn btn-ghost btn-sm" type="submit">{{ $attribute->is_active ? 'Disable' : 'Enable' }}</button>
            </form>
            <span class="pill {{ $attribute->is_active ? 'success' : 'danger' }}">{{ $attribute->is_active ? 'Active' : 'Off' }}</span>
            <form method="post" action="{{ route('admin.attributes.destroy', $attribute) }}" style="margin-left:auto;" onsubmit="return confirm('Delete {{ $attribute->name }} and remove it from every product?');">
              @csrf
              @method('DELETE')
              <button class="btn btn-ghost btn-sm" type="submit" style="color:var(--red);">Delete</button>
            </form>
          </div>

          <div>
            @forelse ($attribute->values as $value)
              <div class="av-row">
                @if ($attribute->input_type === 'color')<span class="av-dot" style="background: {{ $value->swatch ?: '#e4e7ec' }};"></span>@endif
                <b>{{ $value->label }}</b>
                <span class="av-used">{{ $used[$value->id] ?? 0 }} products</span>
                @if ($attribute->input_type === 'color' && $value->swatch)<code style="font-size:11.5px;color:#69707c;">{{ $value->swatch }}</code>@endif
                <form method="post" action="{{ route('admin.attributes.values.destroy', $value) }}" style="margin-left:auto;" onsubmit="return confirm('Remove {{ $value->label }}?');">
                  @csrf
                  @method('DELETE')
                  <button class="btn btn-ghost btn-sm" type="submit" style="color:var(--red);padding:2px 8px;">×</button>
                </form>
              </div>
            @empty
              <p style="margin:0 0 4px;font-size:13px;color:#69707c;">No values yet — add the first one below.</p>
            @endforelse
            <form class="new-form" method="post" action="{{ route('admin.attributes.values.store', $attribute) }}">
              @csrf
              <input class="input" type="text" name="label" required maxlength="80" placeholder="Value label (e.g. White / 16GB)" style="width:180px;">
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
