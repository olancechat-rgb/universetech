@extends('layouts.admin')
@section('title', ($item ? 'Edit Q&A' : 'Add Q&A') . ' — Live Chat University — Universe Tech Admin')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/livechat-admin.css') }}">
@endpush

@section('content')
  @php $isEdit = (bool) $item; @endphp

  <a class="back-link" href="{{ route('admin.livechat.university.index') }}">
    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M15 5l-7 7 7 7"/></svg>
    Back to Live Chat University
  </a>

  <div class="db-page-head">
    <div>
      <h1>{{ $isEdit ? 'Edit Q&amp;A #'.$item->id : 'Add Q&amp;A' }}</h1>
      <p>Write the question the way a customer might ask it and a clear, factual answer — the AI quotes these facts. Add Bangla + English keywords so both languages match.</p>
    </div>
  </div>

  <form method="post" action="{{ $isEdit ? route('admin.livechat.university.update', $item) : route('admin.livechat.university.store') }}">
    @csrf
    <section class="db-panel">
      <div class="db-panel-head"><h2>Question &amp; answer</h2></div>
      <div class="db-panel-body">
        <div class="lcs-grid">
          <label class="lcs-field full">
            <span class="lbl">Question</span>
            <input class="input" type="text" name="question" value="{{ old('question', $item->question ?? '') }}" maxlength="500" required placeholder="e.g. What is the delivery charge?">
          </label>
          <label class="lcs-field full">
            <span class="lbl">Answer (taught to the AI)</span>
            <textarea class="textarea" name="answer" rows="6" maxlength="5000" required placeholder="Inside Dhaka ৳70, outside Dhaka ৳130. Orders of ৳5,000 or more get FREE delivery.">{{ old('answer', $item->answer ?? '') }}</textarea>
            <span class="hint">Give exact numbers, names and steps. Short paragraphs or bullet lines (one per line) work best.</span>
          </label>
          <div class="lcs-sec-title">Matching &amp; routing</div>
          <label class="lcs-field">
            <span class="lbl">Department</span>
            <select class="select" name="department_id">
              <option value="">All departments (always considered)</option>
              @foreach ($departments as $dept)
                <option value="{{ $dept->id }}" @selected((int) old('department_id', $item->department_id ?? $presetDepartment) === (int) $dept->id)>{{ $dept->name }}</option>
              @endforeach
            </select>
            <span class="hint">Department articles get a small boost when the chat belongs to that department.</span>
          </label>
          <label class="lcs-field">
            <span class="lbl">Category</span>
            <input class="input" type="text" name="category" list="lcu-categories" value="{{ old('category', $item->category ?? '') }}" maxlength="80" placeholder="e.g. Delivery">
            <datalist id="lcu-categories">
              @foreach ($categories as $cat)
                <option value="{{ $cat }}"></option>
              @endforeach
            </datalist>
          </label>
          <label class="lcs-field full">
            <span class="lbl">Keywords (comma separated)</span>
            <textarea class="textarea" name="keywords" rows="2" maxlength="1000" placeholder="delivery charge, delivery fee, ডেলিভারি চার্জ, shipping cost, free delivery">{{ old('keywords', $item->keywords ?? '') }}</textarea>
            <span class="hint">Any keyword found inside the visitor's message adds +3 points (multi-word keywords +4). Use the words customers actually type — including Bangla and misspellings.</span>
          </label>
          <label class="lcs-field">
            <span class="lbl">Priority</span>
            <input class="input" type="number" name="priority" value="{{ old('priority', $item->priority ?? 0) }}" min="0" max="10" step="1">
            <span class="hint">0–10. Higher priority wins when two articles score the same (5 = very common question).</span>
          </label>
          <div class="lcs-field">
            <span class="lbl">Status</span>
            <label style="display:inline-flex;align-items:center;gap:7px;font-size:13px;font-weight:700;cursor:pointer;padding-top:6px;">
              <input type="checkbox" name="is_active" value="1" @checked($item ? $item->is_active : true) style="width:17px;height:17px;accent-color:#1e8e3e;"> Active — include in AI prompts
            </label>
          </div>
        </div>

        @if ($isEdit)
          <p style="margin:14px 0 0;font-size:12px;color:#8a919d;">Matched {{ number_format($item->usage_count) }} times since it was added · last updated {{ \App\Support\Clock::display($item->updated_at, 'd M Y, h:i A') }}</p>
        @endif

        <div class="lcs-actions">
          <button class="btn btn-orange" type="submit">{{ $isEdit ? 'Save Q&A' : 'Add to Live Chat University' }}</button>
          <a class="btn btn-ghost" href="{{ route('admin.livechat.university.index') }}">Cancel</a>
        </div>
      </div>
    </section>
  </form>
@endsection
