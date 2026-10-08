@props([
    'showVersion' => true,
    'version' => config('app.version', '1.0.0'),
    'class' => 'text-[10px] text-clinic-muted text-center font-medium',
])

<p {{ $attributes->merge(['class' => $class]) }} id="pref-app-version">
    @if(app()->getLocale() === 'en')
        <span>Dlinic</span>
        @if($showVersion)
            <span>• Version {{ $version }}</span>
        @endif
    @else
        <span>العيادة الرقمية</span>
        @if($showVersion)
            <span>• الإصدار {{ $version }}</span>
        @endif
    @endif
</p>
