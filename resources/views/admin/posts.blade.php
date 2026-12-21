@extends('layouts.dashboard', ['dashSection' => 'admin'])
@section('title', 'Blog Posts — Universe Tech Admin')

@section('content')
  <div class="db-page-head">
    <div>
      <h1>Blog Posts</h1>
      <p>News, guides and deals — live posts appear at /blog</p>
    </div>
    <a class="btn btn-orange btn-sm" href="{{ route('admin.posts.edit') }}">+ New Post</a>
  </div>

  <section class="db-panel">
    <div class="db-tabs" style="display:flex;gap:2px;padding:0 12px;border-bottom:1px solid #e4e7ec;overflow-x:auto;">
      <a style="padding:12px 16px;font-size:13.5px;font-weight:600;text-decoration:none;border-bottom:2px solid {{ !request('category') ? '#d5541a' : 'transparent' }};color:{{ !request('category') ? '#d5541a' : '#69707c' }};" href="{{ route('admin.posts') }}">All</a>
      @foreach ($categories as $category)
        <a style="padding:12px 16px;font-size:13.5px;font-weight:600;text-decoration:none;border-bottom:2px solid {{ request('category') === $category->slug ? '#d5541a' : 'transparent' }};color:{{ request('category') === $category->slug ? '#d5541a' : '#69707c' }};" href="{{ route('admin.posts', ['category' => $category->slug]) }}">{{ $category->name }}</a>
      @endforeach
    </div>

    <div class="db-table-wrap">
      <table class="db-table">
        <thead><tr><th>Title</th><th>Category</th><th>Author</th><th>Published</th><th>Status</th><th></th></tr></thead>
        <tbody>
          @forelse ($posts as $post)
            <tr>
              <td><b>{{ \Illuminate\Support\Str::limit($post->title, 48) }}</b></td>
              <td>{{ $post->category?->name ?? '—' }}</td>
              <td>{{ $post->author?->name ?? '—' }}</td>
              <td>{{ $post->published_at?->format('d M Y') ?? '—' }}</td>
              <td><span class="pill {{ $post->is_published ? 'success' : 'pending' }}">{{ $post->is_published ? 'Live' : 'Draft' }}</span></td>
              <td style="white-space:nowrap;">
                <a class="btn btn-ghost btn-sm" href="{{ route('admin.posts.edit', $post) }}">Edit</a>
                <form method="post" action="{{ route('admin.posts.toggle', $post) }}" style="display:inline;">
                  @csrf
                  <button class="btn btn-ghost btn-sm" type="submit">{{ $post->is_published ? 'Unpublish' : 'Publish' }}</button>
                </form>
                <form method="post" action="{{ route('admin.posts.destroy', $post) }}" style="display:inline;" onsubmit="return confirm('Delete post {{ $post->title }}?');">
                  @csrf
                  @method('DELETE')
                  <button class="btn btn-ghost btn-sm" type="submit" style="color:var(--red);">Del</button>
                </form>
              </td>
            </tr>
          @empty
            <tr><td colspan="6" style="text-align:center;padding:30px;color:#69707c;">No posts yet.</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
    @include('partials.pagination', ['paginator' => $posts])
  </section>
@endsection
