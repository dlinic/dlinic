@props([
    'termsUrl' => '#',
    'privacyUrl' => '#',
])

{{--
    ==============================================================================
    🌟 Auth Compliance Footer Component
    Displays terms of service and medical privacy policy links.
    ==============================================================================
--}}
<footer class="pt-3 pb-1 text-[10px] text-clinic-muted font-bold text-center select-none">
    بمتابعتك فإنك توافق على
    <a href="{{ $termsUrl }}" class="text-clinic-primary font-black hover:underline">شروط الاستخدام</a> و
    <a href="{{ $privacyUrl }}" class="text-clinic-primary font-black hover:underline">سياسة الخصوصية الطبية</a>
</footer>
