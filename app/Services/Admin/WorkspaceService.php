<?php

namespace App\Services\Admin;

use App\Models\Clinic;
use App\Models\ClinicStaff;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * WorkspaceService
 * -----------------
 * مسؤولة عن كل منطق تطبيق "My Clinic" المشتركة (Workspace):
 * - توليد/إعادة توليد QR Code الخاص بعيادة من نوع Workspace.
 * - فكّ توكن الـ QR وإرجاع بيانات العيادة العامة (لشاشة "تأكيد الإضافة" في تطبيق المريض).
 * - البحث عن رقم جوال الطاقم عبر كل عيادات الـ Workspace فقط (وليس White-label،
 *   لأن تلك لها تطبيقها المستقل وGuard منفصل بالفعل - راجع 2.0).
 *
 * ملحوظة معمارية: لا يوجد أي تغيير في جدولي patients أو clinic_staff. العزل بين
 * العيادات لا يزال قائمًا بالكامل عبر عمود clinic_id في كل الجداول، تمامًا كما هو
 * الحال في نموذج White-label. الفرق الوحيد هنا هو طبقة التطبيق (كام Build) فقط.
 */
class WorkspaceService
{
    /**
     * توليد توكن QR جديد لعيادة (يُستخدم عند تحويل عيادة لنوع Workspace لأول مرة،
     * أو عند إعادة التوليد يدويًا من الأدمن لإبطال أي QR قديم مسرّب).
     */
    public function generateQrToken(Clinic $clinic): string
    {
        if ($clinic->app_type !== 'workspace') {
            throw ValidationException::withMessages([
                'app_type' => 'لا يمكن توليد QR إلا لعيادة من نوع Workspace.',
            ]);
        }

        if ($clinic->status !== 'active') {
            throw ValidationException::withMessages([
                'status' => 'لا يمكن توليد أو إعادة توليد QR/الكود القصير لعيادة غير نشطة.',
            ]);
        }

        do {
            $token = Str::random(48);
        } while (Clinic::where('workspace_qr_token', $token)->exists());

        do {
            $shortCode = strtoupper(Str::random(6));
        } while (Clinic::where('workspace_short_code', $shortCode)->exists());

        $clinic->update([
            'workspace_qr_token' => $token,
            'workspace_short_code' => $shortCode,
        ]);

        return $token;
    }

    /**
     * إعادة توليد التوكن (Revoke) — أي QR مطبوع قديم يبقى غير صالح فورًا.
     */
    public function regenerateQrToken(Clinic $clinic): string
    {
        return $this->generateQrToken($clinic);
    }

    /**
     * بناء الرابط الكامل المشفّر داخل صورة الـ QR (Deep Link لتطبيق My Clinic).
     * يتطلب: composer require simplesoftwareio/simple-qrcode
     */
    public function buildQrImageSvg(Clinic $clinic): string
    {
        if (!$clinic->workspace_qr_token || !$clinic->workspace_short_code) {
            $this->generateQrToken($clinic);
            $clinic->refresh();
        }

        $deepLink = "myclinicapp://join-workspace?token={$clinic->workspace_qr_token}";

        return \SimpleSoftwareIO\QrCode\Facades\QrCode::size(300)->generate($deepLink);
    }

    /**
     * فكّ توكن QR ممسوح أو الكود القصير المُدخل يدوياً من تطبيق المريض، وإرجاع بيانات العيادة العامة فقط.
     *
     * @throws ValidationException لو التوكن/الكود غير صحيح أو العيادة موقوفة
     */
    public function resolveQrToken(string $tokenOrCode): Clinic
    {
        $clinic = Clinic::where(function ($q) use ($tokenOrCode) {
                $q->where('workspace_qr_token', $tokenOrCode)
                  ->orWhere('workspace_short_code', strtoupper($tokenOrCode));
            })
            ->where('app_type', 'workspace')
            ->first();

        if (!$clinic) {
            throw ValidationException::withMessages([
                'token' => 'رمز QR أو الكود القصير غير صالح أو منتهي. تأكد من إدخال الكود الصحيح.',
            ]);
        }

        if ($clinic->status !== 'active') {
            throw ValidationException::withMessages([
                'token' => 'هذه العيادة متوقفة حاليًا ولا يمكن إضافتها كـ Workspace.',
            ]);
        }

        return $clinic;
    }

    /**
     * البحث عن رقم جوال موظف (دكتور/سكرتيرة/تمريض) عبر كل عيادات نوع Workspace فقط.
     * تُستخدم في شاشة دخول الطاقم من تطبيق "My Clinic" المشتركة (بديل الاعتماد على
     * App Config ثابت لعيادة واحدة كما في نموذج White-label).
     *
     * الحسابات الموقوفة (is_active = false) مستبعدة تمامًا من النتائج، حتى لا
     * يظهر للمستخدم حساب لن يقدر يسجّل دخول به أصلاً.
     *
     * @return \Illuminate\Support\Collection<int, ClinicStaff> قائمة الحسابات المطابقة
     *         (غالبًا حساب واحد، ونادرًا أكثر من عيادة بنفس الرقم).
     */
    public function findStaffAcrossWorkspaces(string $phone): \Illuminate\Support\Collection
    {
        return ClinicStaff::where('phone', $phone)
            ->where('is_active', true)
            ->whereHas('clinic', function ($q) {
                $q->where('app_type', 'workspace')
                  ->where('status', 'active');
            })
            ->with('clinic:id,name,logo,primary_color')
            ->get();
    }
}
