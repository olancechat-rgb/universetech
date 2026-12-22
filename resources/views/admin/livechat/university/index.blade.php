@extends('layouts.admin')
@section('title', 'Live Chat University — Universe Tech Admin')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/livechat-admin.css') }}">
<style>
    .lcu-stats { display: grid; grid-template-columns: repeat(5, minmax(0, 1fr)); gap: 12px; margin-bottom: 14px; }
    .lcu-stat { background: #fff; border: 1px solid #d9dde2; border-radius: 10px; padding: 12px 15px; box-shadow: 0 1px 2px rgba(15, 25, 40, .06); }
    .lcu-stat .k { display: block; font-size: 11px; font-weight: 800; letter-spacing: .4px; text-transform: uppercase; color: #7b8490; }
    .lcu-stat .v { display: block; font-size: 22px; font-weight: 800; color: #16202e; line-height: 1.25; margin-top: 2px; }
    .lcu-stat .v.green { color: #1e8e3e; }
    .lcu-stat .s { display: block; font-size: 11px; color: #8a919d; margin-top: 1px; }
    @media (max-width: 900px) { .lcu-stats { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
</style>
@endpush

@section('content')
  <div class="db-page-head">
    <div>
      <h1>Live Chat University</h1>
      <p>The Q&amp;A knowledge base that teaches the AI everything about Universe Tech — delivery charges, bKash/Nagad payments, returns, warranty, products, account and vendor rules. Every matching article is injected into the AI prompt with strong instructions so the AI can answer accurately and even <b>create orders</b> by itself.</p>
    </div>
    <div style="display:flex;gap:8px;flex-wrap:wrap;">
      <a class="btn btn-ghost btn-sm" href="{{ route('admin.livechat.index') }}">Live Chat Dashboard</a>
      <a class="btn btn-ghost btn-sm" href="{{ route('admin.livechat.settings') }}">Live Chat Settings</a>
      <a class="btn btn-orange btn-sm" href="{{ route('admin.livechat.university.create') }}">+ Add Q&amp;A</a>
    </div>
  </div>

  <div class="lcu-stats">
    <div class="lcu-stat"><span class="k">Total Q&amp;A</span><span class="v">{{ number_format($stats['total']) }}</span><span class="s">Taught to the AI</span></div>
    <div class="lcu-stat"><span class="k">Active</span><span class="v green">{{ number_format($stats['active']) }}</span><span class="s">Used for matching</span></div>
    <div class="lcu-stat"><span class="k">Inactive</span><span class="v">{{ number_format($stats['inactive']) }}</span><span class="s">Excluded from prompts</span></div>
    <div class="lcu-stat"><span class="k">Categories</span><span class="v">{{ number_format($stats['categories']) }}</span><span class="s">Topic groups</span></div>
    <div class="lcu-stat"><span class="k">Matches served</span><span class="v">{{ number_format($stats['used']) }}</span><span class="s">Times injected into a prompt</span></div>
  </div>

  <section class="db-panel">
    <form class="filter-row" method="get" action="{{ route('admin.livechat.university.index') }}" style="flex-wrap:wrap;">
      <input class="input" type="search" name="q" value="{{ $q }}" placeholder="Search question, answer or keyword…" style="max-width:280px;">
      <select class="select" name="department" style="max-width:200px;">
        <option value="">Any department</option>
        @foreach ($departments as $dept)
          <option value="{{ $dept->id }}" @selected($departmentId === (int) $dept->id)>{{ $dept->name }}</option>
        @endforeach
      </select>
      <select class="select" name="category" style="max-width:180px;">
        <option value="">Any category</option>
        @foreach ($categories as $cat)
          <option value="{{ $cat }}" @selected($category === $cat)>{{ $cat }}</option>
        @endforeach
      </select>
      <select class="select" name="status" style="max-width:150px;">
        <option value="">Any status</option>
        <option value="1" @selected($status === '1')>Active</option>
        <option value="0" @selected($status === '0')>Inactive</option>
      </select>
      <button class="btn btn-sm" type="submit">Apply</button>
      @if ($q !== '' || $departmentId > 0 || $category !== '' || $status !== '')
        <a class="btn btn-ghost btn-sm" href="{{ route('admin.livechat.university.index') }}">Reset</a>
      @endif
    </form>

    <div class="db-table-wrap">
      <table class="db-table" id="university-table">
        <thead>
          <tr>
            <th style="width:52px;">#</th>
            <th>Question &amp; answer</th>
            <th>Department</th>
            <th>Keywords</th>
            <th style="width:64px;text-align:center;">Priority</th>
            <th style="width:74px;text-align:center;">Matched</th>
            <th style="width:86px;">Status</th>
            <th style="text-align:right;width:210px;">Actions</th>
          </tr>
        </thead>
        <tbody>
          @forelse ($items as $item)
            <tr>
              <td style="color:#8a919d;font-weight:700;">{{ $item->id }}</td>
              <td>
                @if ($item->category)<span class="lcu-cat">{{ $item->category }}</span>@endif
                <div class="lcu-q">{{ $item->question }}</div>
                <div class="lcu-a">{{ $item->answer }}</div>
              </td>
              <td>
                @if ($item->department)
                  <span class="pill info">{{ $item->department->name }}</span>
                @else
                  <span class="pill muted">All departments</span>
                @endif
              </td>
              <td><div class="lcu-kw">{{ $item->keywords ?: '—' }}</div></td>
              <td style="text-align:center;"><b>{{ $item->priority }}</b></td>
              <td style="text-align:center;"><span class="lcu-used">{{ number_format($item->usage_count) }}<small>times</small></span></td>
              <td><span class="pill {{ $item->is_active ? 'success' : 'muted' }}">{{ $item->is_active ? 'Active' : 'Inactive' }}</span></td>
              <td>
                <div class="lcu-actions">
                  <a class="btn btn-ghost btn-sm" href="{{ route('admin.livechat.university.edit', $item) }}">Edit</a>
                  <form method="post" action="{{ route('admin.livechat.university.toggle', $item) }}">
                    @csrf
                    <button class="btn btn-ghost btn-sm" type="submit">{{ $item->is_active ? 'Disable' : 'Enable' }}</button>
                  </form>
                  <form method="post" action="{{ route('admin.livechat.university.destroy', $item) }}"
                        onsubmit="return confirm('Delete this Q&amp;A from Live Chat University? The AI will no longer be taught this answer.');">
                    @csrf
                    @method('DELETE')
                    <button class="btn btn-ghost btn-sm" type="submit" style="color:#a12530;">Delete</button>
                  </form>
                </div>
              </td>
            </tr>
          @empty
            <tr>
              <td colspan="8">
                <div style="text-align:center;padding:30px 12px;color:#8a919d;">
                  No Q&amp;A articles match these filters.
                  @if ($q !== '' || $departmentId > 0 || $category !== '' || $status !== '')
                    <a href="{{ route('admin.livechat.university.index') }}">Clear filters</a>
                  @else
                    <a href="{{ route('admin.livechat.university.create') }}">Add the first Q&amp;A</a>
                  @endif
                </div>
              </td>
            </tr>
          @endforelse
        </tbody>
      </table>
    </div>

    @include('partials.pagination', ['paginator' => $items, 'noun' => 'Q&A'])
  </section>

  <p style="font-size:12px;color:#8a919d;margin-top:12px;line-height:1.6;">
    How the AI learns: for every visitor message the matcher scores active Q&amp;A by keyword hits (+3) and shared question words (+2) and injects the top articles (Live Chat Settings → “Knowledge articles injected per message”) into the system prompt with the instruction to quote those facts exactly. Raise an article's <b>priority</b> to win ties.
  </p>
@endsection
