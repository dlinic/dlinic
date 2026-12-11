@props([
    'showVersion' => true,
    // The installed build reports its version in the user agent; fall back to the server's config.
    'version' => \App\Support\NativeShellIdentity::fromRequest(request())?->version ?? config('app.version', '1.0.0'),
    'class' => 'text-[10px] text-clinic-muted text-center font-medium',
])

<p {{ $attributes->merge(['class' => $class]) }} id="pref-app-version">
    @if(app()->getLocale() === 'en')
        <span>Dlinic</span>
        @if($showVersion)
            <span>• Version {{ $version }}</span>
        @endif
    @else
        <span>{{ __('العيادة الرقمية') }}</span>
        @if($showVersion)
            <span>• {{ __('الإصدار') }} {{ $version }}</span>
        @endif
    @endif
</p>
