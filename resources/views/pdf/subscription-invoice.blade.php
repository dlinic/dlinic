@php
    $invNumber = '#INV-'.str_pad((string) $subscription->id, 5, '0', STR_PAD_LEFT);
    $grossAmount = (float) ($subscription->gross_amount > 0
        ? $subscription->gross_amount
        : ($subscription->isAddon() ? $subscription->amount : $subscription->amount * $subscription->months_count));
    $netAmount = (float) (($subscription->net_amount > 0 || $subscription->discount_amount > 0 || $subscription->discount_percent > 0)
        ? $subscription->net_amount
        : $subscription->amount);
    $discountValue = max(0, round($grossAmount - $netAmount, 2));
    $statusLabel = match ($subscription->payment_status) {
        'paid' => __('مدفوعة (Paid)'),
        'pending' => __('معلقة (Pending)'),
        'refunded', 'partially_refunded' => __('مسترجعة (Refunded)'),
        default => __('فشلت (Failed)'),
    };
    $landing = app(\App\Services\LandingPageService::class)->getSettings();
    $platformName = ($rtl ? $landing['landing_brand_name_ar'] : $landing['landing_brand_name_en']) ?: config('app.name', 'Dlinic');
    $platformAddress = $rtl ? $landing['landing_contact_address_ar'] : $landing['landing_contact_address_en'];
    $platformEmail = $landing['landing_contact_email'] ?? null;
    $platformPhone = \App\Models\PlatformSetting::get('landing_contact_phone');
    $align = $rtl ? 'right' : 'left';
    $other = $rtl ? 'left' : 'right';
@endphp
<html dir="{{ $rtl ? 'rtl' : 'ltr' }}">
<head>
<style>
    body { font-family: dejavusans; font-size: 10.5pt; color: #0f172a; }
    .muted { color: #64748b; font-size: 9pt; }
    h1 { font-size: 18pt; color: #0e7490; margin: 0; }
    table { width: 100%; border-collapse: collapse; }
    .parties td { width: 50%; vertical-align: top; padding: 6px; border: 1px solid #e2e8f0; text-align: {{ $align }}; }
    .lines td { padding: 6px; border-bottom: 1px solid #e2e8f0; text-align: {{ $align }}; }
    .lines td.amount { text-align: {{ $other }}; }
    .total td { font-weight: bold; font-size: 12pt; color: #0e7490; }
</style>
</head>
<body>
    <table>
        <tr>
            <td style="text-align: {{ $align }};">
                <h1>{{ __('فاتورة') }} {{ $invNumber }}</h1>
                <div class="muted">{{ __('تاريخ الإصدار:') }} {{ $subscription->created_at?->format('Y-m-d') ?? date('Y-m-d') }}</div>
            </td>
            <td style="text-align: {{ $other }};"><b>{{ $statusLabel }}</b></td>
        </tr>
    </table>
    <br>
    <table class="parties">
        <tr>
            <td>
                <div class="muted">{{ __('المنصة الموردة') }}</div>
                <b>{{ $platformName }}</b><br>
                @if ($platformAddress){{ $platformAddress }}<br>@endif
                @if ($platformEmail){{ $platformEmail }}<br>@endif
                @if ($platformPhone){{ $platformPhone }}@endif
            </td>
            <td>
                <div class="muted">{{ __('إلى العيادة العميل') }}</div>
                <b>{{ $clinic->name }}</b><br>
                {{ __('الطبيب:') }} {{ $clinic->doctor_name ?? '-' }}<br>
                {{ __('التخصص:') }} {{ $clinic->specialty?->name ?? '-' }}
            </td>
        </tr>
    </table>
    <br>
    <table class="lines">
        <tr>
            <td>{{ __('البيان / الخدمة') }}</td>
            <td class="amount">
                @if ($subscription->isAddon() || $subscription->feature_id)
                    {{ __('ميزة إضافية:') }} {{ $subscription->feature?->name ?? '-' }}
                @else
                    {{ __('اشتراك باقة:') }} {{ $subscription->package?->name ?? '-' }}
                @endif
            </td>
        </tr>
        <tr>
            <td>{{ __('فترة الفاتورة') }}</td>
            <td class="amount">
                @if ($subscription->isAddon() && ! $subscription->ends_at)
                    {{ $subscription->starts_at?->format('Y-m-d') ?? '-' }} {{ __('(دائمة)') }}
                @else
                    {{ $subscription->starts_at?->format('Y-m-d') ?? '-' }} {{ __('إلى') }} {{ $subscription->ends_at?->format('Y-m-d') ?? '-' }}
                @endif
            </td>
        </tr>
        <tr>
            <td>{{ __('المدة / الدورية') }}</td>
            <td class="amount">
                @if ($subscription->isAddon() && $subscription->billing_cycle === 'one_time')
                    {{ __('دفعة واحدة') }}
                @else
                    {{ $subscription->months_count }} {{ __('شهر (') }}{{ number_format((float) $subscription->amount, 2) }} {{ __('ج.م/شهر)') }}
                @endif
            </td>
        </tr>
        <tr><td>{{ __('المبلغ الإجمالي') }}</td><td class="amount">{{ number_format($grossAmount, 2) }} {{ __('ج.م') }}</td></tr>
        <tr><td>{{ __('الخصم المطبق') }}</td><td class="amount">{{ number_format($discountValue, 2) }} {{ __('ج.م') }}</td></tr>
        <tr class="total"><td>{{ __('الصافي المستحق') }}</td><td class="amount">{{ number_format($netAmount, 2) }} {{ __('ج.م') }}</td></tr>
    </table>
    <br>
    <div class="muted">
        {{ __('هذه الفاتورة صادرة إلكترونياً وتعتبر إشعاراً رسمياً بالاشتراك في منصة Dlinic.') }}
        @if (! empty($subscription->paymob_transaction_id))
            <br>{{ __('رقم معاملة Paymob:') }} {{ $subscription->paymob_transaction_id }}
        @endif
    </div>
</body>
</html>
