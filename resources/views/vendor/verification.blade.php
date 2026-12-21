@extends('layouts.dashboard', ['dashSection' => 'vendor'])
@section('title', 'Vendor Verification — Universe Tech')

@section('content')
  <div class="db-page-head">
    <div>
      <h1>Vendor Verification</h1>
      <p>{{ $vendor->shop_name }} — application status and documents</p>
    </div>
  </div>

  @if ($vendor->status === \App\Models\Vendor::STATUS_REJECTED)
    <div class="alert alert-error">
      <b>Application rejected.</b>
      @if ($vendor->rejection_reason)<br>{{ $vendor->rejection_reason }}@endif
      <br>You can fix the issues and resubmit below.
    </div>
  @elseif ($vendor->status === \App\Models\Vendor::STATUS_PENDING || $vendor->status === \App\Models\Vendor::STATUS_UNDER_REVIEW)
    <div class="alert alert-info">
      <b>@if ($vendor->status === \App\Models\Vendor::STATUS_UNDER_REVIEW)Under review.@elseif ($documents->isNotEmpty())Pending review.@else Awaiting submission.@endif</b>
      @if ($documents->isNotEmpty())
        <br>Your documents are in — our team reviews vendor applications within 2 working days.
      @else
        <br>Upload your trade license and NID below to submit your application.
      @endif
    </div>
  @endif

  <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;align-items:start;">
    <section class="db-panel">
      <div class="db-panel-head"><h2>Application Status</h2></div>
      <div class="db-panel-body">
        <ul class="info-list">
          <li><span class="k">Shop name</span><span class="v">{{ $vendor->shop_name }}</span></li>
          <li><span class="k">Status</span><span class="v">
            @if ($vendor->status === 'approved')<span class="pill success">Approved</span>
            @elseif ($vendor->status === 'under_review')<span class="pill info">Under review</span>
            @elseif ($vendor->status === 'rejected')<span class="pill danger">Rejected</span>
            @else<span class="pill pending">Pending</span>@endif
          </span></li>
          <li><span class="k">Contact</span><span class="v">{{ $vendor->phone }} · {{ $vendor->email ?? '—' }}</span></li>
          <li><span class="k">Address</span><span class="v">{{ $vendor->address }}, {{ $vendor->city }}</span></li>
          <li><span class="k">Trade license</span><span class="v">{{ $vendor->trade_license_no ?? 'not provided' }}</span></li>
        </ul>

        <ol class="tl" style="margin-top:14px;">
          <li class="tl-step {{ $documents->isNotEmpty() ? 'done' : '' }}">
            <span class="tl-dot"></span>
            <span class="tl-text"><span class="tl-title">Documents submitted</span><span class="tl-date">{{ $documents->isNotEmpty() ? \App\Support\Clock::display($documents->first()->created_at, 'd M Y') : 'pending' }}</span></span>
          </li>
          <li class="tl-step {{ in_array($vendor->status, ['approved']) ? 'done' : '' }}">
            <span class="tl-dot"></span>
            <span class="tl-text"><span class="tl-title">Universe Tech review</span><span class="tl-date">within 2 working days</span></span>
          </li>
          <li class="tl-step {{ $vendor->status === 'approved' ? 'done' : '' }}">
            <span class="tl-dot"></span>
            <span class="tl-text"><span class="tl-title">Hub activated — stock, sell, earn</span></span>
          </li>
        </ol>
      </div>
    </section>

    <section class="db-panel">
      <div class="db-panel-head"><h2>Documents</h2></div>
      <div class="db-panel-body">
        @if ($documents->isNotEmpty())
          <ul class="info-list" style="margin-bottom:14px;">
            @foreach ($documents as $doc)
              <li>
                <span class="k">{{ $doc->type === 'trade_license' ? 'Trade license' : 'NID copy' }}</span>
                <span class="v">{{ $doc->original_name }} · <span class="pill {{ $doc->status === 'verified' ? 'success' : 'pending' }}">{{ ucfirst($doc->status) }}</span></span>
              </li>
            @endforeach
          </ul>
        @endif

        <form action="{{ route('vendor.verification.submit') }}" method="post" enctype="multipart/form-data">
          @csrf
          @if ($errors->any())
            <div class="alert alert-error" style="margin-bottom:12px;">@foreach ($errors->all() as $err)<div>{{ $err }}</div>@endforeach</div>
          @endif
          <div class="fg">
            <label for="vfLicenseNo">Trade License Number <span class="req">*</span></label>
            <input class="input" id="vfLicenseNo" type="text" name="trade_license_no" value="{{ old('trade_license_no', $vendor->trade_license_no) }}" required maxlength="60">
          </div>
          <div class="fg">
            <label for="vfLicense">Trade License Copy (PDF or image) <span class="req">*</span></label>
            <input class="input" id="vfLicense" type="file" name="trade_license" accept=".pdf,.jpg,.jpeg,.png,.webp" required>
          </div>
          <div class="fg">
            <label for="vfNid">NID Copy (PDF or image) <span class="req">*</span></label>
            <input class="input" id="vfNid" type="file" name="nid" accept=".pdf,.jpg,.jpeg,.png,.webp" required>
          </div>
          <button class="btn btn-orange" type="submit">{{ $documents->isNotEmpty() ? 'Resubmit Documents' : 'Submit Application' }}</button>
          <p class="form-note">Files are stored privately and visible only to the Universe Tech verification team.</p>
        </form>
      </div>
    </section>
  </div>
@endsection
