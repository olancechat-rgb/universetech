@extends('layouts.dashboard', ['dashSection' => 'account'])
@section('title', 'My Profile — Universe Tech')

@push('styles')
<style>
    /* ---- page-specific: profile ---- */
    .profile-grid { display: grid; grid-template-columns: 300px 1fr; gap: 16px; align-items: start; }
    .avatar-photo { width: 132px; height: 132px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 44px; font-weight: 800; color: #fff; background: linear-gradient(135deg, #1f4468, #173753); margin: 6px auto 12px; border: 3px solid #dbe6f0; }
    .two-panel { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; }
    @media (max-width: 992px) { .profile-grid { grid-template-columns: 1fr; } .two-panel { grid-template-columns: 1fr; } }
</style>
@endpush

@section('content')
  <div class="db-page-head">
    <div>
      <h1>My Profile</h1>
      <p>Contact details, password and account security</p>
    </div>
  </div>

  <div class="stat-grid">
    <div class="stat-card"><span class="stat-ico blue">📅</span><span><span class="stat-value">{{ \App\Support\Clock::display($user->created_at, 'M Y') }}</span><br><span class="stat-label">Member since</span></span></div>
    <div class="stat-card"><span class="stat-ico orange">📦</span><span><span class="stat-value">{{ $orderCount }}</span><br><span class="stat-label">Orders placed</span></span></div>
    <div class="stat-card"><span class="stat-ico green">★</span><span><span class="stat-value">{{ $reviewCount }}</span><br><span class="stat-label">Reviews written</span></span></div>
    <div class="stat-card"><span class="stat-ico red">🎁</span><span><span class="stat-value">{{ number_format($points) }}</span><br><span class="stat-label">Reward points</span></span></div>
  </div>

  <div class="profile-grid">
    <!-- ==== identity card ==== -->
    <section class="db-panel avatar-card" style="text-align:center;">
      <div class="db-panel-body">
        <div class="avatar-photo">{{ $user->initials() }}</div>
        <h2 style="margin:0 0 2px;font-size:17px;">{{ $user->name }}</h2>
        <p style="margin:0 0 4px;font-size:13px;color:#69707c;">Customer · since {{ \App\Support\Clock::display($user->created_at, 'F Y') }}</p>
        <p style="margin:0;font-size:13px;color:#69707c;">{{ $user->email }}</p>
        @if ($user->email_verified_at)
          <span class="pill success" style="margin-top:10px;">Email verified</span>
        @else
          <span class="pill pending" style="margin-top:10px;">Email not verified</span>
        @endif
      </div>
    </section>

    <div class="side-stack">
      <!-- ==== contact details ==== -->
      <section class="db-panel">
        <div class="db-panel-head">
          <h2>Contact Details</h2>
        </div>
        <div class="db-panel-body">
          @if ($errors->any() && $errors->has('name') || $errors->has('phone') || $errors->has('email'))
            <div class="alert alert-error" style="margin-bottom:12px;">@foreach ($errors->only(['name', 'phone', 'email']) as $err)<div>{{ $err }}</div>@endforeach</div>
          @endif
          <form action="{{ route('account.profile.update') }}" method="post">
            @csrf
            <div class="two-panel">
              <div class="fg">
                <label for="pfName">Full Name <span class="req">*</span></label>
                <input class="input" id="pfName" type="text" name="name" value="{{ old('name', $user->name) }}" required>
                @error('name')<p class="form-note" style="color:var(--red);">{{ $message }}</p>@enderror
              </div>
              <div class="fg">
                <label for="pfPhone">Mobile Number <span class="req">*</span></label>
                <input class="input" id="pfPhone" type="tel" name="phone" value="{{ old('phone', $user->phone) }}" inputmode="tel" required>
                @error('phone')<p class="form-note" style="color:var(--red);">{{ $message }}</p>@enderror
              </div>
            </div>
            <div class="fg">
              <label for="pfEmail">Email Address <span class="req">*</span></label>
              <input class="input" id="pfEmail" type="email" name="email" value="{{ old('email', $user->email) }}" required>
              @error('email')<p class="form-note" style="color:var(--red);">{{ $message }}</p>@enderror
            </div>
            <button class="btn btn-orange" type="submit">Save Changes</button>
          </form>
        </div>
      </section>

      <!-- ==== password ==== -->
      <section class="db-panel">
        <div class="db-panel-head">
          <h2>Change Password</h2>
        </div>
        <div class="db-panel-body">
          @if ($errors->has('current_password') || $errors->has('password'))
            <div class="alert alert-error" style="margin-bottom:12px;">@foreach ($errors->only(['current_password', 'password']) as $err)<div>{{ $err }}</div>@endforeach</div>
          @endif
          <form action="{{ route('account.profile.password') }}" method="post">
            @csrf
            <div class="fg">
              <label for="pfCurrent">Current Password <span class="req">*</span></label>
              <input class="input" id="pfCurrent" type="password" name="current_password" required autocomplete="current-password">
              @error('current_password')<p class="form-note" style="color:var(--red);">{{ $message }}</p>@enderror
            </div>
            <div class="two-panel">
              <div class="fg">
                <label for="pfNew">New Password <span class="req">*</span></label>
                <input class="input" id="pfNew" type="password" name="password" required minlength="8" autocomplete="new-password">
                @error('password')<p class="form-note" style="color:var(--red);">{{ $message }}</p>@enderror
              </div>
              <div class="fg">
                <label for="pfConfirm">Confirm New Password <span class="req">*</span></label>
                <input class="input" id="pfConfirm" type="password" name="password_confirmation" required minlength="8" autocomplete="new-password">
              </div>
            </div>
            <button class="btn" type="submit">Update Password</button>
            <p class="form-note">Minimum 8 characters. After changing, other devices stay signed in until their session expires.</p>
          </form>
        </div>
      </section>
    </div>
  </div>
@endsection
