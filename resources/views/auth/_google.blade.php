@if (config('services.google.client_id') && config('services.google.client_secret'))
    <a href="{{ route('auth.google.redirect') }}" class="google-button">{{ $label }}</a>
@else
    <p class="muted">Google 登入尚未設定。</p>
@endif
