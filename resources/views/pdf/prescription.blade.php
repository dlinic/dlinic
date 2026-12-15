@php
    $data = json_decode((string) $rx->notes, true);
    $generalNotes = is_array($data) ? trim((string) ($data['general_notes'] ?? '')) : '';
    $meds = $rx->medicationsList();
    $doctorName = (string) ($rx->doctor?->name ?? '');
    $doctorTitle = $doctorName === '' ? '' : (preg_match('/^\s*(د\.|دكتور|Dr\.?\s)/iu', $doctorName) ? $doctorName : __('د.').' '.$doctorName);
    $align = $rtl ? 'right' : 'left';
@endphp
<html dir="{{ $rtl ? 'rtl' : 'ltr' }}">
<head>
<style>
    body { font-family: dejavusans; font-size: 11pt; color: #0f172a; }
    .head { border-bottom: 2px solid #0e7490; padding-bottom: 8px; margin-bottom: 12px; }
    .clinic { font-size: 16pt; font-weight: bold; color: #0e7490; }
    .muted { color: #64748b; font-size: 9pt; }
    table { width: 100%; border-collapse: collapse; }
    .info td { padding: 3px 0; text-align: {{ $align }}; }
    .meds th { background: #e0f2fe; color: #0c4a6e; font-size: 9.5pt; padding: 6px; border: 1px solid #bae6fd; text-align: {{ $align }}; }
    .meds td { padding: 6px; border: 1px solid #e2e8f0; font-size: 10pt; text-align: {{ $align }}; vertical-align: top; }
    .rx { font-size: 22pt; font-weight: bold; color: #0e7490; }
    .notes { margin-top: 12px; padding: 8px; border: 1px solid #e2e8f0; background: #f8fafc; }
    .foot { margin-top: 24px; border-top: 1px solid #e2e8f0; padding-top: 6px; }
</style>
</head>
<body>
    <div class="head">
        <div class="clinic">{{ $rx->clinic?->name }}</div>
        @if ($doctorTitle !== '')
            <div>{{ $doctorTitle }}</div>
        @endif
    </div>

    <table class="info">
        <tr>
            <td><b>{{ __('المريض') }}:</b> {{ $rx->patient?->name ?? '-' }}</td>
            <td><b>{{ __('التاريخ') }}:</b> {{ $rx->prescription_date?->format('Y-m-d') ?? $rx->created_at?->format('Y-m-d') }}</td>
        </tr>
        <tr>
            <td><b>{{ __('رقم الروشتة') }}:</b> RX-{{ $rx->id }}</td>
            <td>@if ($rx->title)<b>{{ __('العنوان') }}:</b> {{ $rx->title }}@endif</td>
        </tr>
    </table>

    <div class="rx">Rx</div>

    @if (count($meds) > 0)
        <table class="meds">
            <tr>
                <th>#</th>
                <th>{{ __('الدواء') }}</th>
                <th>{{ __('الجرعة') }}</th>
                <th>{{ __('عدد المرات') }}</th>
                <th>{{ __('المدة') }}</th>
                <th>{{ __('تعليمات') }}</th>
            </tr>
            @foreach ($meds as $i => $med)
                <tr>
                    <td>{{ $i + 1 }}</td>
                    <td><b>{{ $med['name'] }}</b></td>
                    <td>{{ $med['dose'] ?: '-' }}</td>
                    <td>{{ $med['frequency'] ?: '-' }}</td>
                    <td>{{ $med['duration'] ?: '-' }}</td>
                    <td>{{ $med['instructions'] ?: '-' }}</td>
                </tr>
            @endforeach
        </table>
    @else
        <div class="notes">{!! nl2br(e($rx->readableNotes())) !!}</div>
    @endif

    @if ($generalNotes !== '')
        <div class="notes"><b>{{ __('ملاحظات الطبيب') }}:</b><br>{!! nl2br(e($generalNotes)) !!}</div>
    @endif

    <div class="foot muted">{{ __('روشتة إلكترونية صادرة من :app', ['app' => config('app.name', 'Dlinic')]) }}</div>
</body>
</html>
