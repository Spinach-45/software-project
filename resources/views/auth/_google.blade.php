@if (config('services.google.client_id') && config('services.google.client_secret'))
    <a href="{{ route('auth.google.redirect') }}" class="google-button"><img src="{{ asset('images/google-g-logo.png') }}" alt="" width="18" height="18">{{ $label }}</a>
@else
    <p class="muted">Google 登入尚未設定。</p>
@endif
