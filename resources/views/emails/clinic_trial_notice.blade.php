<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $subjectLine }}</title>
</head>
<body style="margin:0;padding:24px;background:#f4f7fb;font-family:Tahoma,Arial,sans-serif;color:#0f172a;direction:rtl;text-align:right;">
    <div style="max-width:560px;margin:0 auto;background:#ffffff;border-radius:16px;border:1px solid #e2e8f0;overflow:hidden;">
        <div style="background:linear-gradient(135deg,#0875d1,#00a6b5);padding:20px 24px;color:#ffffff;">
            <div style="font-size:12px;opacity:.9;margin-bottom:4px;">منصة Dlinic</div>
            <h1 style="margin:0;font-size:18px;line-height:1.4;">{{ $heading }}</h1>
        </div>
        <div style="padding:24px;">
            @if ($doctorName !== '')
                <p style="margin:0 0 12px;font-size:14px;">أهلاً د. <strong>{{ $doctorName }}</strong>،</p>
            @endif
            @if ($clinicName !== '')
                <p style="margin:0 0 12px;font-size:13px;color:#475569;">العيادة: <strong>{{ $clinicName }}</strong></p>
            @endif
            <p style="margin:0 0 16px;font-size:14px;line-height:1.8;color:#1e293b;">{{ $bodyText }}</p>

            @if (! empty($extraNote))
                <div style="background:#f8fafc;border:1px solid #e2e8f0;border-radius:12px;padding:12px 14px;margin-bottom:18px;font-size:12.5px;color:#334155;line-height:1.7;">
                    {{ $extraNote }}
                </div>
            @endif

            @if ($ctaUrl !== '' && $ctaLabel !== '')
                <div style="text-align:center;margin:22px 0 8px;">
                    <a href="{{ $ctaUrl }}" style="display:inline-block;background:#0875d1;color:#ffffff;text-decoration:none;font-weight:bold;font-size:14px;padding:12px 24px;border-radius:10px;">
                        {{ $ctaLabel }}
                    </a>
                </div>
            @endif
        </div>
        <div style="padding:14px 24px;background:#f8fafc;border-top:1px solid #e2e8f0;font-size:11px;color:#64748b;text-align:center;">
            هذه رسالة آلية من منصة Dlinic الطبية.
        </div>
    </div>
</body>
</html>
