@extends('layouts.public')

@section('title', 'Contact Us | Universe Tech')
@section('description', 'Universe Tech-তে যোগাযোগ করুন — হটলাইন 16793, সাপোর্ট ইমেইল, ব্রাঞ্চ ঠিকানা আর অনলাইন মেসেজ ফর্ম।')

@push('styles')
<style>
    .contact-grid { display: grid; grid-template-columns: 1.5fr 1fr; gap: 16px; align-items: start; }
    .contact-form { background: #fff; border: 1px solid var(--line); border-radius: var(--radius-lg); padding: 24px; box-shadow: var(--shadow-sm); }
    .contact-form h2 { margin: 0 0 6px; font-size: 20px; font-weight: 800; }
    .contact-form .sub { font-size: 13.5px; color: var(--muted); margin: 0 0 18px; }
    .contact-form label { display: block; font-size: 13px; font-weight: 600; margin-bottom: 10px; }
    .contact-form .two { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; }
    .contact-side { display: grid; gap: 12px; }
    .contact-card { background: #fff; border: 1px solid var(--line); border-radius: var(--radius-lg); padding: 18px 20px; }
    .contact-card h3 { margin: 0 0 8px; font-size: 15px; font-weight: 800; }
    .contact-card .line { display: flex; gap: 10px; align-items: baseline; font-size: 13.5px; line-height: 1.7; }
    .contact-card .line .k { color: var(--muted); flex: none; width: 74px; }
    @media (max-width: 860px) { .contact-grid { grid-template-columns: 1fr; } }
</style>
@endpush

@section('content')
  <div class="container">
    <ol class="crumbs">
      <li><a href="{{ url('/') }}">Home</a></li>
      <li class="current">Contact Us</li>
    </ol>
  </div>

  <main class="container">
    <div class="page-head" style="margin:4px 0 16px;">
      <h1 style="margin:0;font-size:26px;font-weight:800;">Contact Us</h1>
    </div>

    <div class="contact-grid">
      <section class="contact-form">
        <h2>মেসেজ পাঠান</h2>
        <p class="sub">অর্ডার, ওয়ারেন্টি বা সাধারণ প্রশ্ন — ২৪ ঘণ্টার মধ্যে উত্তর দিই।</p>

        @if ($errors->any())
          <div style="background:#fdeeee;border:1px solid #f2b8b5;border-radius:var(--radius);padding:12px 14px;margin-bottom:14px;">
            <ul style="margin:0;padding-left:18px;font-size:13px;color:#a94442;">
              @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
              @endforeach
            </ul>
          </div>
        @endif

        <form method="post" action="{{ route('public.contact.store') }}">
          @csrf
          <div class="two">
            <label>আপনার নাম *
              <input class="input" type="text" name="name" value="{{ old('name') }}" required maxlength="120" style="margin-top:5px;">
            </label>
            <label>ইমেইল *
              <input class="input" type="email" name="email" value="{{ old('email') }}" required maxlength="160" style="margin-top:5px;">
            </label>
          </div>
          <label>মোবাইল (অপশনাল)
            <input class="input" type="text" name="phone" value="{{ old('phone') }}" maxlength="30" placeholder="01XXXXXXXXX" style="margin-top:5px;">
          </label>
          <label>বিষয় *
            <input class="input" type="text" name="subject" value="{{ old('subject') }}" required maxlength="150" placeholder="e.g. Order UT-2026-00004 delivery question" style="margin-top:5px;">
          </label>
          <label>বিস্তারিত *
            <textarea class="textarea" name="message" rows="6" required maxlength="3000" style="margin-top:5px;">{{ old('message') }}</textarea>
          </label>
          <button class="btn btn-orange" type="submit">Send Message</button>
        </form>
      </section>

      <aside class="contact-side">
        <div class="contact-card">
          <h3>হটলাইন</h3>
          <div class="line"><span class="k">Phone</span><b>16793</b></div>
          <div class="line"><span class="k">সময়</span>শনি–বৃহঃ, ৯:০০ AM – ৯:০০ PM</div>
          <div class="line"><span class="k">Email</span>support@universetech.com.bd</div>
        </div>
        <div class="contact-card">
          <h3>Our Branches</h3>
          <div class="line"><span class="k">Dhaka</span>124/1 Block-D, Level 7, Bijoy Sarani, Dhaka 1215 · 01711-000111</div>
          <div class="line"><span class="k">Ctg</span>House 42, GEC Circle, Chattogram 4000 · 01711-000222</div>
          <div class="line"><span class="k">Sylhet</span>Shop 15, Zindabazar Point, Sylhet 3100 · 01711-000333</div>
        </div>
        <div class="contact-card">
          <h3>Service Center</h3>
          <p style="margin:0;font-size:13px;color:var(--muted);line-height:1.7;">ওয়ারেন্টি বা মেরামতের জন্য <a href="{{ route('public.servicing') }}" style="color:var(--primary);font-weight:600;">Service Center</a> পেজে টিকিট খুলুন — পিকআপ সুবিধাও আছে।</p>
        </div>
      </aside>
    </div>
  </main>
@endsection
