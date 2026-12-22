@extends('layouts.admin')
@section('title', 'Live Chat Departments — Universe Tech Admin')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/livechat-admin.css') }}">
@endpush

@section('content')
  <a class="back-link" href="{{ route('admin.livechat.settings') }}">
    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M15 5l-7 7 7 7"/></svg>
    Back to Live Chat Settings
  </a>

  <div class="db-page-head">
    <div>
      <h1>Departments &amp; AI Prompts</h1>
      <p>Each department has its own AI persona / system prompt, an optional AI provider override and routing keywords. When a visitor message contains a department keyword the chat is routed there automatically — and the AI answers with that department's instructions plus its University knowledge.</p>
    </div>
    <div style="display:flex;gap:8px;flex-wrap:wrap;">
      <a class="btn btn-ghost btn-sm" href="{{ route('admin.livechat.university.index') }}">Live Chat University</a>
      <a class="btn btn-orange btn-sm" href="{{ route('admin.livechat.departments.create') }}">+ Add Department</a>
    </div>
  </div>

  @forelse ($departments as $dept)
    <section class="db-panel lcd-card">
      <div class="db-panel-head">
        <div class="lcd-head">
          <h2>{{ $dept->name }}</h2>
          <span class="lcd-key">{{ $dept->slug }}</span>
          @if ($dept->is_default)<span class="pill info">Default</span>@endif
          <span class="pill {{ $dept->is_active ? 'success' : 'muted' }}">{{ $dept->is_active ? 'Active' : 'Inactive' }}</span>
          <span class="pill pending">AI: {{ $dept->provider?->name ?? 'Default provider' }}</span>
          <span class="pill muted">{{ $dept->active_knowledge_count }} active Q&amp;A / {{ $dept->knowledge_count }} total</span>
          <span class="pill muted">{{ $openByDept[$dept->id] ?? 0 }} open chats</span>
        </div>
        <div class="lcu-actions">
          <a class="btn btn-ghost btn-sm" href="{{ route('admin.livechat.university.index', ['department' => $dept->id]) }}">Knowledge</a>
          <a class="btn btn-ghost btn-sm" href="{{ route('admin.livechat.departments.edit', $dept) }}">Edit</a>
          <form method="post" action="{{ route('admin.livechat.departments.toggle', $dept) }}">
            @csrf
            <button class="btn btn-ghost btn-sm" type="submit">{{ $dept->is_active ? 'Deactivate' : 'Activate' }}</button>
          </form>
          @if (! $dept->is_default)
            <form method="post" action="{{ route('admin.livechat.departments.destroy', $dept) }}"
                  onsubmit="return confirm('Delete this department? Its Q&amp;A and open chats move to the default department.');">
              @csrf
              @method('DELETE')
              <button class="btn btn-ghost btn-sm" type="submit" style="color:#a12530;">Delete</button>
            </form>
          @endif
        </div>
      </div>
      <div class="db-panel-body">
        <p class="lcd-provider" style="margin-top:0;"><b>Description:</b> {{ $dept->description ?: '—' }}</p>
        <p class="lcd-provider"><b>Routing keywords:</b>
          @forelse ($dept->keywordList() as $kw)
            <span class="lcu-cat" style="margin:0 3px 3px 0;">{{ $kw }}</span>
          @empty
            <span style="color:#8a919d;">none — only the default fallback routes here</span>
          @endforelse
        </p>
        <p class="lcd-provider"><b>AI prompt:</b>
          <span style="color:#4b5563;">{{ \Illuminate\Support\Str::limit($dept->system_prompt ?: 'No department prompt — the global support rules apply only.', 300) }}</span>
        </p>
      </div>
    </section>
  @empty
    <section class="db-panel">
      <div class="db-panel-body" style="text-align:center;color:#8a919d;padding:28px;">
        No departments yet. <a href="{{ route('admin.livechat.departments.create') }}">Add the first department</a>.
      </div>
    </section>
  @endforelse
@endsection
