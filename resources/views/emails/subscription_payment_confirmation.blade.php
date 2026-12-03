<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <title>تأكيد الدفع وفاتورة الاشتراك {{ $invoiceNumber }}</title>
</head>
<body style="margin:0;padding:0;background-color:#f4f7fb;font-family:'Cairo',Arial,sans-serif;color:#1e293b;direction:rtl;">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background-color:#f4f7fb;padding:24px 12px;">
        <tr>
            <td align="center">
                <table role="presentation" width="600" cellspacing="0" cellpadding="0" style="max-width:600px;width:100%;background-color:#ffffff;border-radius:16px;overflow:hidden;border:1px solid #e2e8f0;">
                    <tr>
                        <td style="background:linear-gradient(135deg,#0284c7,#0f766e);padding:24px;text-align:right;color:#ffffff;">
                            <h1 style="margin:0;font-size:20px;font-weight:800;">منصة Dlinic الطبية</h1>
                            <p style="margin:6px 0 0;font-size:13px;opacity:0.9;">{{ $operationTitle }}</p>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:24px;text-align:right;">
                            <p style="margin:0 0 12px;font-size:15px;font-weight:700;">
                                أهلاً {{ $doctorName !== '' ? 'د. '.$doctorName : 'بك' }}،
                            </p>
                            <p style="margin:0 0 18px;font-size:14px;line-height:1.8;color:#475569;">
                                تم استلام دفعتك بنجاح عبر بوابة الدفع الإلكتروني <strong>Paymob</strong> وتفعيل الخدمة الخاصة بعيادة
                                <strong>{{ $clinic->name }}</strong>.
                            </p>

                            <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background-color:#f8fafc;border:1px solid #e2e8f0;border-radius:12px;margin-bottom:20px;">
                                <tr>
                                    <td style="padding:12px 16px;font-size:13px;color:#64748b;border-bottom:1px solid #e2e8f0;">رقم الفاتورة</td>
                                    <td style="padding:12px 16px;font-size:13px;font-weight:700;color:#0f172a;border-bottom:1px solid #e2e8f0;text-align:left;">{{ $invoiceNumber }}</td>
                                </tr>
                                <tr>
                                    <td style="padding:12px 16px;font-size:13px;color:#64748b;border-bottom:1px solid #e2e8f0;">الخدمة / الباقة</td>
                                    <td style="padding:12px 16px;font-size:13px;font-weight:700;color:#0f172a;border-bottom:1px solid #e2e8f0;text-align:left;">{{ $itemLabel }}</td>
                                </tr>
                                <tr>
                                    <td style="padding:12px 16px;font-size:13px;color:#64748b;border-bottom:1px solid #e2e8f0;">الفترة</td>
                                    <td style="padding:12px 16px;font-size:13px;font-weight:700;color:#0f172a;border-bottom:1px solid #e2e8f0;text-align:left;">{{ $periodLabel }}</td>
                                </tr>
                                <tr>
                                    <td style="padding:12px 16px;font-size:13px;color:#64748b;">المبلغ الصافي المدفوع</td>
                                    <td style="padding:12px 16px;font-size:15px;font-weight:800;color:#059669;text-align:left;">{{ $amountFormatted }}</td>
                                </tr>
                            </table>

                            <div style="text-align:center;margin:24px 0 8px;">
                                <a href="{{ $invoiceUrl }}" style="display:inline-block;background-color:#0284c7;color:#ffffff;text-decoration:none;font-size:14px;font-weight:700;padding:12px 24px;border-radius:10px;">
                                    عرض وطباعة الفاتورة الرسمية
                                </a>
                            </div>
                        </td>
                    </tr>
                    <tr>
                        <td style="background-color:#f8fafc;padding:14px 24px;text-align:center;font-size:12px;color:#94a3b8;border-top:1px solid #e2e8f0;">
                            هذه رسالة آلية من منصة Dlinic — في حال وجود أي استفسار يرجى التواصل مع الدعم الفني.
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
