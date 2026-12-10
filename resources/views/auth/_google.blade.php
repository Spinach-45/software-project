{{-- 有設定 Google 金鑰時才顯示 --}}
@if (config('services.google.client_id') && config('services.google.client_secret'))
    <a href="{{ route('auth.google.redirect') }}" class="google-button">{{ $label }}</a>
@endif
