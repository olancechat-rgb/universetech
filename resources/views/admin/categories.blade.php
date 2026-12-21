@extends('layouts.dashboard', ['dashSection' => 'admin'])
@section('title', 'Categories — Universe Tech Admin')

@section('content')
  <div class="db-page-head">
    <div>
      <h1>Categories</h1>
      <p>Central catalog navigation — {{ $parents->count() }} top-level groups</p>
    </div>
  </div>

  <div style="display:grid;grid-template-columns:340px 1fr;gap:16px;align-items:start;">
    <section class="db-panel">
      <div class="db-panel-head"><h2>New Category</h2></div>
      <form class="db-panel-body" style="display:grid;gap:10px;" method="post" action="{{ route('admin.categories.store') }}">
        @csrf
        <label>Name *<input class="input" type="text" name="name" required maxlength="80" placeholder="e.g. Graphics Card" style="margin-top:4px;"></label>
        <label>Slug (blank = auto)<input class="input" type="text" name="slug" maxlength="80" placeholder="graphics-card" style="margin-top:4px;"></label>
        <label>Parent
          <select class="select" name="parent_id" style="margin-top:4px;">
            <option value="">— top level —</option>
            @foreach ($parents as $parent)
              <option value="{{ $parent->id }}">{{ $parent->name }}</option>
            @endforeach
          </select>
        </label>
        <label>Position<input class="input" type="number" name="position" value="0" style="margin-top:4px;"></label>
        <button class="btn btn-orange" type="submit">Create Category</button>
      </form>
    </section>

    <section class="db-panel">
      @foreach ($parents as $parent)
        <div class="db-panel-head" style="border-bottom:1px solid #eef0f3;">
          <h2>{{ $parent->name }}</h2>
          <div style="display:flex;gap:8px;align-items:center;">
            <form method="post" action="{{ route('admin.categories.update', $parent) }}" style="display:flex;gap:6px;">
              @csrf
              <input class="input" type="text" name="name" value="{{ $parent->name }}" maxlength="80" style="width:150px;">
              <button class="btn btn-ghost btn-sm" type="submit">Save</button>
            </form>
            <form method="post" action="{{ route('admin.categories.toggle', $parent) }}">
              @csrf
              <button class="btn btn-ghost btn-sm" type="submit">{{ $parent->is_active ? 'Disable' : 'Enable' }}</button>
            </form>
            <span class="pill {{ $parent->is_active ? 'success' : 'danger' }}">{{ $parent->is_active ? 'Active' : 'Off' }}</span>
          </div>
        </div>
        @if (($children[$parent->id] ?? collect())->isNotEmpty())
          @php $rows = $children[$parent->id]->sortBy('position'); @endphp
          <div class="db-table-wrap">
            <table class="db-table">
              <thead><tr><th>Subcategory</th><th class="num">Products</th><th>Position</th><th>Status</th><th></th></tr></thead>
              <tbody>
                @foreach ($rows as $child)
                  <tr>
                    <td>
                      <form method="post" action="{{ route('admin.categories.update', $child) }}" style="display:flex;gap:6px;align-items:center;">
                        @csrf
                        <input class="input" type="text" name="name" value="{{ $child->name }}" maxlength="80" style="width:170px;">
                        <button class="btn btn-ghost btn-sm" type="submit">Save</button>
                      </form>
                    </td>
                    <td class="num">{{ $child->products->count() }}</td>
                    <td>{{ $child->position }}</td>
                    <td><span class="pill {{ $child->is_active ? 'success' : 'danger' }}">{{ $child->is_active ? 'Active' : 'Off' }}</span></td>
                    <td>
                      <form method="post" action="{{ route('admin.categories.toggle', $child) }}">
                        @csrf
                        <button class="btn btn-ghost btn-sm" type="submit">{{ $child->is_active ? 'Disable' : 'Enable' }}</button>
                      </form>
                    </td>
                  </tr>
                @endforeach
              </tbody>
            </table>
          </div>
        @endif
      @endforeach
    </section>
  </div>
@endsection
