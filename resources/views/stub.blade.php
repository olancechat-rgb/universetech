@extends('layouts.public')
@section('title', $title.' — Universe Tech')
@section('content')
  <section class="container" style="padding:26px 0 40px;">
    <header class="sec-head">
      <h2 class="sec-title">{{ $title }}</h2>
      <a class="sec-link" href="{{ url('/') }}">← Back to Home</a>
    </header>

    <div style="background:#fff;border:1px solid #e4e7ec;border-radius:12px;padding:46px 32px;text-align:center;">
      <div style="font-size:38px;line-height:1;margin-bottom:12px;">🚧</div>
      <h3 style="margin:0 0 8px;font-size:20px;">{{ $title }} is on the roadmap</h3>
      <p style="margin:0 auto;max-width:560px;color:#69707c;font-size:14px;">
        This page exists in the Universe Tech HTML template and is reachable from the navigation —
        its live Laravel version arrives in the next development phases (catalog, cart, checkout,
        account, vendor and admin).
      </p>
      <div style="margin-top:18px;">
        <a href="{{ url('/') }}" style="display:inline-block;background:#1f5feb;color:#fff;text-decoration:none;font-weight:600;font-size:14px;padding:10px 22px;border-radius:8px;">Continue Shopping</a>
      </div>
    </div>
  </section>
@endsection
