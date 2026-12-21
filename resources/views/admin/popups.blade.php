@extends('layouts.admin')
@section('title', 'Popups — Universe Tech Admin')

@push('styles')
<style>
    .pop-thumb { width: 68px; height: 48px; border-radius: 7px; object-fit: cover; flex: 0 0 auto; background: #eef1f5; }
    .pop-thumb-empty { width: 68px; height: 48px; border-radius: 7px; flex: 0 0 auto; background: #eef1f5; color: #9aa4b1; font-size: 10.5px; display: inline-flex; align-items: center; justify-content: center; text-align: center; line-height: 1.15; }
    .pop-stat { display: grid; grid-template-columns: repeat(4, 1fr); gap: 12px; margin-bottom: 16px; }
    .pop-stat .stat-card { margin: 0; }
</style>
@endpush

@section('content')
  @php
    $totalPopups = $popups->total();
    $livePopups = $popups->getCollection()->filter(fn ($p) => $p->isLive())->count();
    $totalViews = $popups->getCollection()->sum('impressions');
    $totalClicks = $popups->getCollection()->sum('clicks');
    $ctr = $totalViews > 0 ? round($totalClicks / $totalViews * 100, 1) : 0;
  @endphp

  <div class="db-page-head">
    <div>
      <h1>Popups</h1>
      <p>Marketing popups &amp; announcements — offers, exit-intent deals, new-arrival alerts</p>
    </div>
    <a class="btn btn-orange" href="{{ route('admin.popups.create') }}">+ New Popup</a>
  </div>

  <div class="pop-stat">
    <div class="stat-card"><span class="stat-ico blue">🗂</span><span><span class="stat-value">{{ $totalPopups }}</span><br><span class="stat-label">Popups (this page {{ $livePopups }} live)</span></span></div>
    <div class="stat-card"><span class="stat-ico green">👁</span><span><span class="stat-value">{{ number_format($totalViews) }}</span><br><span class="stat-label">Impressions</span></span></div>
    <div class="stat-card"><span class="stat-ico orange">🖱</span><span><span class="stat-value">{{ number_format($totalClicks) }}</span><br><span class="stat-label">Button clicks</span></span></div>
    <div class="stat-card"><span class="stat-ico red">📈</span><span><span class="stat-value">{{ $ctr }}%</span><br><span class="stat-label">Click-through rate</span></span></div>
  </div>

  <section class="db-panel">
    <div class="db-table-wrap">
      <table class="db-table">
        <thead>
          <tr>
            <th>Popup</th>
            <th>Trigger</th>
            <th>Frequency</th>
            <th>Pages</th>
            <th>Schedule ({{ \App\Support\Clock::tz() }})</th>
            <th class="num">Views</th>
            <th class="num">Clicks</th>
            <th>Status</th>
            <th></th>
          </tr>
        </thead>
        <tbody>
          @forelse ($popups as $popup)
            @php
              $status = ! $popup->is_active ? ['danger', 'Paused'] : ($popup->isLive() ? ['success', 'Live'] : ($popup->start_at && $popup->start_at->isFuture() ? ['pending', 'Scheduled'] : ['muted', 'Expired']));
            @endphp
            <tr>
              <td>
                <div style="display:flex;gap:11px;align-items:center;">
                  @if ($popup->imageUrl())
                    <img class="pop-thumb" src="{{ $popup->imageUrl() }}" alt="">
                  @else
                    <span class="pop-thumb-empty">No image</span>
                  @endif
                  <div style="min-width:0;">
                    <a href="{{ route('admin.popups.edit', $popup) }}" style="font-weight:700;color:#1558b8;">{{ $popup->title }}</a>
                    <div style="font-size:12px;color:#69707c;">
                      Sort {{ $popup->sort_order }}@if ($popup->button_text) · “{{ \Illuminate\Support\Str::limit($popup->button_text, 30) }}”@endif
                    </div>
                  </div>
                </div>
              </td>
              <td><span class="pill muted">{{ $popup->triggerSummary() }}</span></td>
              <td style="font-size:12.5px;">{{ \App\Models\Popup::FREQUENCIES[$popup->frequency] ?? $popup->frequency }}</td>
              <td style="font-size:12.5px;">
                {{ \App\Models\Popup::SCOPES[$popup->page_scope] ?? $popup->page_scope }}
                @if ($popup->page_scope === 'custom' && $popup->page_paths)
                  <div style="color:#69707c;font-size:11.5px;white-space:pre-line;">{{ \Illuminate\Support\Str::limit($popup->page_paths, 60) }}</div>
                @endif
              </td>
              <td style="font-size:12.5px;white-space:nowrap;">
                {{ $popup->start_at ? \App\Support\Clock::display($popup->start_at, 'd M y, H:i') : '∞' }}
                →
                {{ $popup->end_at ? \App\Support\Clock::display($popup->end_at, 'd M y, H:i') : '∞' }}
              </td>
              <td class="num">{{ number_format($popup->impressions) }}</td>
              <td class="num">{{ number_format($popup->clicks) }}</td>
              <td><span class="pill {{ $status[0] }}">{{ $status[1] }}</span></td>
              <td style="white-space:nowrap;">
                <a class="btn btn-ghost btn-sm" href="{{ route('admin.popups.edit', $popup) }}">Edit</a>
                <form method="post" action="{{ route('admin.popups.toggle', $popup) }}" style="display:inline;">
                  @csrf
                  <button class="btn btn-ghost btn-sm" type="submit">{{ $popup->is_active ? 'Pause' : 'Activate' }}</button>
                </form>
                <form method="post" action="{{ route('admin.popups.destroy', $popup) }}" style="display:inline;" onsubmit="return confirm('Delete this popup?');">
                  @csrf
                  @method('DELETE')
                  <button class="btn btn-ghost btn-sm" type="submit" style="color:var(--red);">Del</button>
                </form>
              </td>
            </tr>
          @empty
            <tr><td colspan="9" style="text-align:center;padding:34px;color:#69707c;">No popups yet — create one to greet visitors with an offer.</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
    @include('partials.pagination', ['paginator' => $popups])
  </section>
@endsection
