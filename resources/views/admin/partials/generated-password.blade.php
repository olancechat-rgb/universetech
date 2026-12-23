@if (session('generated_password'))
  @php $gp = session('generated_password'); @endphp
  <div class="crm-pwd" id="generated-password">
    <b>{{ $gp['title'] ?? 'Customer account created — generated password' }}</b>
    <p>Share this with <b>{{ $gp['name'] }}</b> ({{ $gp['email'] }}) through a secure channel. It is shown only once and cannot be recovered — if it is lost, set a new password from the {{ $gp['noun'] ?? 'customer' }}'s <b>Edit</b> page.</p>
    <div class="crm-pwd-row">
      <span>Email</span>
      <code>{{ $gp['email'] }}</code>
      <span>Password</span>
      <code id="gp-password">{{ $gp['password'] }}</code>
      <button class="btn btn-ghost btn-sm" type="button" id="gp-copy"
        onclick="navigator.clipboard && navigator.clipboard.writeText('{{ $gp['password'] }}'); this.textContent='Copied ✓';">Copy password</button>
    </div>
  </div>
@endif
