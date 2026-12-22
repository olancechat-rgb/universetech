@extends('layouts.admin')
@section('title', ($department ? 'Edit Department' : 'Add Department') . ' — Live Chat — Universe Tech Admin')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/livechat-admin.css') }}">
@endpush

@section('content')
  @php $isEdit = (bool) $department; @endphp

  <a class="back-link" href="{{ route('admin.livechat.departments.index') }}">
    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M15 5l-7 7 7 7"/></svg>
    Back to Departments
  </a>

  <div class="db-page-head">
    <div>
      <h1>{{ $isEdit ? 'Edit Department — '.$department->name : 'Add Department' }}</h1>
      <p>Set the department's AI persona (system prompt), the AI provider that answers for it and the keywords that route a visitor message to this department.</p>
    </div>
  </div>

  <form method="post" action="{{ $isEdit ? route('admin.livechat.departments.update', $department) : route('admin.livechat.departments.store') }}" id="d-form">
    @csrf
    <section class="db-panel">
      <div class="db-panel-head"><h2>Department details</h2></div>
      <div class="db-panel-body">
        <div class="lcs-grid">
          <label class="lcs-field">
            <span class="lbl">Name</span>
            <input class="input" type="text" name="name" value="{{ old('name', $department->name ?? '') }}" maxlength="100" required placeholder="e.g. Sales &amp; Product Advice">
          </label>
          <label class="lcs-field">
            <span class="lbl">Slug (optional)</span>
            <input class="input" type="text" name="slug" value="{{ old('slug', $department->slug ?? '') }}" maxlength="50" pattern="[a-z0-9\-]*" placeholder="auto from name">
            <span class="hint">Lowercase letters, numbers and dashes. Leave blank to generate from the name.</span>
          </label>
          <label class="lcs-field full">
            <span class="lbl">Short description</span>
            <input class="input" type="text" name="description" value="{{ old('description', $department->description ?? '') }}" maxlength="255" placeholder="What this department handles — shown in the admin list">
          </label>
          <label class="lcs-field">
            <span class="lbl">AI provider for this department</span>
            <select class="select" name="ai_provider_id">
              <option value="">Use the default provider</option>
              @foreach ($providers as $provider)
                <option value="{{ $provider->id }}" @selected((int) old('ai_provider_id', $department->ai_provider_id ?? 0) === (int) $provider->id)>{{ $provider->name }} ({{ $provider->code }}){{ $provider->is_enabled ? '' : ' — disabled' }}</option>
              @endforeach
            </select>
            <span class="hint">If the chosen provider is disabled, the default provider answers instead.</span>
          </label>
          <label class="lcs-field">
            <span class="lbl">Sort order</span>
            <input class="input" type="number" name="sort_order" value="{{ old('sort_order', $department->sort_order ?? 0) }}" min="0" max="999" step="1">
          </label>
          <label class="lcs-field full">
            <span class="lbl">Routing keywords</span>
            <textarea class="textarea" name="keywords" rows="3" maxlength="1000" placeholder="price, price koto, দাম, stock, buy, laptop, অর্ডার, delivery...">{{ old('keywords', $department->keywords ?? '') }}</textarea>
            <span class="hint">Comma separated. When a visitor message contains a keyword (Bangla or English), the chat is routed to this department and the AI switches to its prompt. Longer keywords score higher.</span>
          </label>
          <label class="lcs-field full">
            <span class="lbl">AI system prompt (what this department's AI does)</span>
            <textarea class="textarea" name="system_prompt" rows="10" maxlength="8000" placeholder="You are the ... specialist for Universe Tech. Always ... Before quoting a price, call search_products ...">{{ old('system_prompt', $department->system_prompt ?? '') }}</textarea>
            <span class="hint">Keep it specific: the department's role, what tools it must call, the policies it must respect and when to hand over to a human. The global rules + tool protocol + matched University Q&amp;A are added automatically.</span>
          </label>
          <div class="lcs-field">
            <span class="lbl">Options</span>
            <div style="display:flex;gap:20px;flex-wrap:wrap;padding-top:6px;">
              <label style="display:inline-flex;align-items:center;gap:7px;font-size:13px;font-weight:700;cursor:pointer;">
                <input type="checkbox" name="is_active" value="1" @checked($department ? $department->is_active : true) style="width:17px;height:17px;accent-color:#1e8e3e;"> Active
              </label>
              <label style="display:inline-flex;align-items:center;gap:7px;font-size:13px;font-weight:700;cursor:pointer;">
                <input type="checkbox" name="is_default" value="1" @checked($department ? $department->is_default : false) style="width:17px;height:17px;accent-color:#1e8e3e;"> Default department
              </label>
            </div>
            <span class="hint">New chats start in the default department until a keyword routes them elsewhere. Setting a new default replaces the old one.</span>
          </div>
        </div>

        <div class="lcs-actions">
          <button class="btn btn-orange" type="submit">{{ $isEdit ? 'Save Department' : 'Create Department' }}</button>
          <a class="btn btn-ghost" href="{{ route('admin.livechat.departments.index') }}">Cancel</a>
        </div>
      </div>
    </section>
  </form>
@endsection
