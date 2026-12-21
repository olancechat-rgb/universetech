@extends('layouts.dashboard', ['dashSection' => 'admin'])
@section('title', 'CMS Pages — Universe Tech Admin')

@section('content')
  <div class="db-page-head">
    <div>
      <h1>Pages</h1>
      <p>About, terms, privacy, FAQ — static pages on the storefront</p>
    </div>
    <a class="btn btn-orange btn-sm" href="{{ route('admin.pages.edit') }}">+ New Page</a>
  </div>

  <section class="db-panel">
    <div class="db-table-wrap">
      <table class="db-table">
        <thead><tr><th>Title</th><th>URL</th><th>Last updated</th><th>By</th><th>Status</th><th></th></tr></thead>
        <tbody>
          @forelse ($pages as $page)
            <tr>
              <td><b>{{ $page->title }}</b></td>
              <td><a href="{{ url($page->slug) }}" target="_blank" style="color:#1558b8;">/{{ $page->slug }} ↗</a></td>
              <td>{{ $page->updated_at->format('d M Y, h:i A') }}</td>
              <td>{{ $page->updatedBy?->name ?? '—' }}</td>
              <td><span class="pill {{ $page->is_published ? 'success' : 'danger' }}">{{ $page->is_published ? 'Published' : 'Hidden' }}</span></td>
              <td style="white-space:nowrap;">
                <a class="btn btn-ghost btn-sm" href="{{ route('admin.pages.edit', $page) }}">Edit</a>
                <form method="post" action="{{ route('admin.pages.toggle', $page) }}" style="display:inline;">
                  @csrf
                  <button class="btn btn-ghost btn-sm" type="submit">{{ $page->is_published ? 'Hide' : 'Publish' }}</button>
                </form>
                <form method="post" action="{{ route('admin.pages.destroy', $page) }}" style="display:inline;" onsubmit="return confirm('Delete page {{ $page->title }}? The URL will 404.');">
                  @csrf
                  @method('DELETE')
                  <button class="btn btn-ghost btn-sm" type="submit" style="color:var(--red);">Del</button>
                </form>
              </td>
            </tr>
          @empty
            <tr><td colspan="6" style="text-align:center;padding:30px;color:#69707c;">No pages yet.</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
    @include('partials.pagination', ['paginator' => $pages])
  </section>
@endsection
