@extends('layouts.public')

@section('title', 'Service Center | Universe Tech')
@section('description', 'Universe Tech Service Center — ওয়ারেন্টি, মেরামত আর পিকআপ সার্ভিস। টিকিট খুলুন, টেকনিশিয়ান কল করবেন।')

@push('styles')
<style>
    .svc-grid { display: grid; grid-template-columns: 1.5fr 1fr; gap: 16px; align-items: start; }
    .svc-form { background: #fff; border: 1px solid var(--line); border-radius: var(--radius-lg); padding: 24px; box-shadow: var(--shadow-sm); }
    .svc-form h2 { margin: 0 0 6px; font-size: 20px; font-weight: 800; }
    .svc-form .sub { font-size: 13.5px; color: var(--muted); margin: 0 0 18px; }
    .svc-form label { display: block; font-size: 13px; font-weight: 600; margin-bottom: 10px; }
    .svc-form .two { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; }
    .svc-check { display: flex; gap: 10px; align-items: center; font-size: 14px; margin: 4px 0 14px; }
    .svc-check input { width: 17px; height: 17px; }
    .svc-side { display: grid; gap: 12px; }
    .svc-card { background: #fff; border: 1px solid var(--line); border-radius: var(--radius-lg); padding: 18px 20px; }
    .svc-card h3 { margin: 0 0 10px; font-size: 15px; font-weight: 800; }
    .svc-card .hub { font-size: 13.5px; line-height: 1.7; padding: 8px 0; border-bottom: 1px dashed var(--line); }
    .svc-card .hub:last-child { border-bottom: 0; }
    .svc-steps { counter-reset: step; }
    .svc-steps .st { position: relative; padding: 0 0 12px 34px; font-size: 13.5px; line-height: 1.6; }
    .svc-steps .st::before { counter-increment: step; content: counter(step); position: absolute; left: 0; top: 0; width: 24px; height: 24px; border-radius: 999px; background: var(--primary); color: #fff; font-size: 12px; font-weight: 700; display: flex; align-items: center; justify-content: center; }
    @media (max-width: 860px) { .svc-grid { grid-template-columns: 1fr; } }
</style>
@endpush

@section('content')
  <div class="container">
    <ol class="crumbs">
      <li><a href="{{ url('/') }}">Home</a></li>
      <li class="current">Service Center</li>
    </ol>
  </div>

  <main class="container">
    <div class="page-head" style="margin:4px 0 16px;">
      <h1 style="margin:0;font-size:26px;font-weight:800;">Service Center</h1>
    </div>

    <div class="svc-grid">
      <section class="svc-form">
        <h2>সার্ভিস টিকিট খুলুন</h2>
        <p class="sub">ওয়ারেন্টি ক্লেইম, মেরামত বা চেকআপ — ফর্ম পাঠালেই টিকিট তৈরি হবে।</p>

        @if ($errors->any())
          <div style="background:#fdeeee;border:1px solid #f2b8b5;border-radius:var(--radius);padding:12px 14px;margin-bottom:14px;">
            <ul style="margin:0;padding-left:18px;font-size:13px;color:#a94442;">
              @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
              @endforeach
            </ul>
          </div>
        @endif

        <form method="post" action="{{ route('public.servicing.store') }}">
          @csrf
          <div class="two">
            <label>আপনার নাম *
              <input class="input" type="text" name="name" value="{{ old('name', auth('web')->user()?->name) }}" required maxlength="120" style="margin-top:5px;">
            </label>
            <label>মোবাইল *
              <input class="input" type="text" name="phone" value="{{ old('phone', auth('web')->user()?->phone) }}" required maxlength="30" placeholder="01XXXXXXXXX" style="margin-top:5px;">
            </label>
          </div>
          <label>ডিভাইসের ধরন *
            <select class="select" name="device_type" required style="margin-top:5px;">
              <option value="">— বাছুন —</option>
              @foreach (['Laptop', 'Desktop PC', 'Monitor', 'Component', 'Phone / Tablet', 'Printer', 'Other'] as $type)
                <option value="{{ $type }}" {{ old('device_type') === $type ? 'selected' : '' }}>{{ $type }}</option>
              @endforeach
            </select>
          </label>
          <label>সমস্যা / লক্ষণ *
            <textarea class="textarea" name="issue" rows="4" required maxlength="300" style="margin-top:5px;">{{ old('issue') }}</textarea>
          </label>
          <label>কোন হাবে দেখাতে চান?
            <select class="select" name="vendor_id" style="margin-top:5px;">
              <option value="">— যেকোনো / নিকটতম —</option>
              @foreach ($hubs as $hub)
                <option value="{{ $hub->id }}" {{ old('vendor_id') == $hub->id ? 'selected' : '' }}>{{ $hub->shop_name }} ({{ $hub->city }})</option>
              @endforeach
            </select>
          </label>
          <label class="svc-check">
            <input type="checkbox" name="needs_pickup" value="1" {{ old('needs_pickup') ? 'checked' : '' }}>
            হোম পিকআপ চাই (ঢাকার ভিতরে ফ্রি, বাইরে {{ \App\Support\Money::symbol() }}১০০)
          </label>
          <button class="btn btn-orange" type="submit">Create Service Ticket</button>
        </form>
      </section>

      <aside class="svc-side">
        <div class="svc-card">
          <h3>কীভাবে কাজ করে</h3>
          <div class="svc-steps">
            <div class="st">ফর্ম পাঠান — টিকিট নম্বর (SR-YYYY-XXXXX) সাথে সাথে পাবেন।</div>
            <div class="st">টেকনিশিয়ান ২ কর্মদিবসের মধ্যে কল করে সমস্যা যাচাই করবেন।</div>
            <div class="st">ডিভাইস হাবে গেলে ফ্রি ডায়াগনস্টিক; পিকআপ হলে কুরিয়ার আসবে।</div>
            <div class="st">ওয়ারেন্টিতে পড়লে ফ্রি রিপ্লেসমেন্ট/মেরামত, না পড়লে আগে কোটেশন।</div>
          </div>
        </div>
        <div class="svc-card">
          <h3>সার্ভিস হাব</h3>
          @foreach ($hubs as $hub)
            <div class="hub">
              <b>{{ $hub->shop_name }}</b><br>
              <span style="color:var(--muted);">{{ $hub->area ? $hub->area.', ' : '' }}{{ $hub->city }} · {{ $hub->phone }}</span>
            </div>
          @endforeach
        </div>
      </aside>
    </div>
  </main>
@endsection
