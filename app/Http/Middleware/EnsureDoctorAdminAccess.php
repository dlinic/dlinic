<?php

namespace App\Http\Middleware;

use App\Models\Clinic;
use App\Models\ClinicStaff;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureDoctorAdminAccess
{
    /**
     * Handle an incoming request for Doctor Admin Hub.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $isCouponRoute = $request->routeIs('mobile.doctor-admin.coupons*', 'api.v1.doctor-admin.coupons.*')
            || $request->is('mobile/doctor-admin/coupons*')
            || $request->is('api/v1/doctor-admin/coupons*');

        $isFinanceRoute = $request->routeIs('mobile.doctor-admin.revenue-report*', 'mobile.doctor-admin.finance*', 'mobile.doctor-admin.payments*')
            || $request->is('mobile/doctor-admin/revenue-report*', 'mobile/doctor-admin/finance*', 'mobile/doctor-admin/payments*');

        $isQaRoute = $request->routeIs('mobile.doctor-admin.qa*')
            || $request->is('mobile/doctor-admin/qa*');

        $isAnalyticsRoute = $request->routeIs('mobile.doctor-admin.analytics*')
            || $request->is('mobile/doctor-admin/analytics*');

        $isSubscriptionRoute = $request->routeIs('mobile.doctor-admin.subscription*')
            || $request->is('mobile/doctor-admin/subscription*');

        $isPolicyInfoRoute = $request->routeIs(
            'mobile.doctor-admin.terms*',
            'mobile.doctor-admin.refund-policy*',
            'mobile.doctor-admin.privacy-policy*',
            'mobile.doctor-admin.contact-us*',
            'mobile.doctor-admin.about-us*'
        ) || $request->is(
            'mobile/doctor-admin/terms*',
            'mobile/doctor-admin/refund-policy*',
            'mobile/doctor-admin/privacy-policy*',
            'mobile/doctor-admin/contact-us*',
            'mobile/doctor-admin/about-us*'
        );

        $staff = app(\App\Services\Mobile\MobileBrowserSession::class)->resolveStaff($request)
            ?? auth()->guard('staff')->user();

        if ($staff) {
            auth()->guard('staff')->setUser($staff);
        }

        // 1. Check if authenticated as staff
        if ($staff) {
            $requestedClinicId = $request->input('clinic_id')
                ?? $request->query('clinic_id')
                ?? $request->header('X-Clinic-ID')
                ?? $request->header('X-Clinic-Id');

            if ($requestedClinicId && (int) $requestedClinicId !== (int) $staff->clinic_id) {
                abort(403, __('لا يمكن الوصول إلى بيانات أو موارد عيادة أخرى.'));
            }

            $targetClinicId = (int) $staff->clinic_id;

            // Scope the rest of this request (role/permission checks included) to the
            // staff member's own clinic. Without it TenantScope fails closed and the
            // role lookup below would find nothing.
            app(\App\Services\Tenancy\TenantManager::class)->setTenantById($targetClinicId);

            if (! $staff->is_active) {
                abort(403, __('حساب الموظف غير نشط.'));
            }

            if (\App\Models\BlockedPhone::isBlocked((string) $staff->phone)) {
                $staff->currentAccessToken()?->delete();
                abort(403, __('تعذر استخدام التطبيق بهذا الرقم. يرجى التواصل مع الدعم.'));
            }

            if ($staff->staff_type === 'doctor' && $staff->kyc_status !== 'approved') {
                $staffClinic = Clinic::find($targetClinicId);
                $allowTrialOrPendingKycAccess = $staffClinic && (
                    ($staffClinic->isTrial() && ! $staffClinic->isAwaitingKycActivation())
                    || ($isSubscriptionRoute && ($staffClinic->isTrial() || $staffClinic->isAwaitingKycActivation()))
                );

                if (! $allowTrialOrPendingKycAccess) {
                    abort(403, __('لا يمكن للطبيب استخدام التطبيق قبل اعتماد ترخيص مزاولة المهنة.'));
                }
            }

            $tokenAbilities = is_array($staff->currentAccessToken()?->abilities ?? null)
                ? $staff->currentAccessToken()->abilities
                : [];
            if ((bool) $staff->must_change_password || in_array('auth:force-password-change', $tokenAbilities, true)) {
                if ($request->expectsJson() || $request->ajax()) {
                    return response()->json([
                        'success' => false,
                        'error_code' => 'PASSWORD_CHANGE_REQUIRED',
                        'message' => __('يجب تغيير كلمة المرور المؤقتة قبل متابعة استخدام التطبيق.'),
                    ], 403);
                }

                return redirect()->route('mobile.force-change-password', ['clinic_id' => $staff->clinic_id]);
            }

            if ($staff->staff_type !== 'doctor') {
                $isStaffManagementRoute = $request->routeIs('mobile.doctor-admin.staff*')
                    || $request->is('mobile/doctor-admin/staff*')
                    || $request->routeIs('mobile.doctor-admin.roles*')
                    || $request->is('mobile/doctor-admin/roles*');

                $isBroadcastRoute = $request->routeIs('mobile.doctor-admin.broadcast*')
                    || $request->is('mobile/doctor-admin/broadcast*');

                $isChatRoute = $request->routeIs('mobile.doctor-admin.chat*')
                    || $request->is('mobile/doctor-admin/chat*');

                $isServicesRoute = $request->routeIs('mobile.doctor-admin.service-categories*')
                    || $request->is('mobile/doctor-admin/service-categories*')
                    || $request->routeIs('mobile.doctor-admin.services-pricing*')
                    || $request->is('mobile/doctor-admin/services-pricing*');

                $isAppointmentsRoute = $request->routeIs('mobile.doctor-admin.pending-approvals*', 'mobile.doctor-admin.calendar*', 'mobile.doctor-admin.appointments.*', 'mobile.doctor-admin.queue*')
                    || $request->is('mobile/doctor-admin/pending-approvals*', 'mobile/doctor-admin/calendar*', 'mobile/doctor-admin/appointments/*', 'mobile/doctor-admin/queue*');

                $isPatientsRoute = $request->routeIs('mobile.doctor-admin.patients*')
                    || $request->is('mobile/doctor-admin/patients*');

                $isMedicalRecordRoute = $request->routeIs('mobile.doctor-admin.patients.emr*', 'mobile.doctor-admin.patients.diet-instructions*');

                $isVideoCallsRoute = $request->routeIs('mobile.doctor-admin.video-calls*', 'mobile.doctor-admin.telehealth.audio-call*')
                    || $request->is('mobile/doctor-admin/video-calls*', 'mobile/doctor-admin/telehealth/audio-call*');

                $isPrescriptionsRoute = $request->routeIs('mobile.doctor-admin.prescriptions*')
                    || $request->is('mobile/doctor-admin/prescriptions*');

                $isPaymentMethodsRoute = $request->routeIs('mobile.doctor-admin.payment-methods*')
                    || $request->is('mobile/doctor-admin/payment-methods*');

                $isNotificationsRoute = $request->routeIs('mobile.doctor-admin.notifications*')
                    || $request->is('mobile/doctor-admin/notifications*');

                $hasPermission = false;
                if ($staff->role) {
                    if ($isStaffManagementRoute) {
                        $hasPermission = $staff->role->permissions()
                            ->whereIn('key', ['manage_staff', 'manage_clinic_settings'])
                            ->where('is_active', true)
                            ->exists();
                    } elseif ($isBroadcastRoute) {
                        $hasPermission = $staff->role->permissions()
                            ->where('key', 'manage_notifications')
                            ->where('is_active', true)
                            ->exists();
                    } elseif ($isChatRoute) {
                        $hasPermission = $staff->role->permissions()
                            ->where('key', 'manage_chat')
                            ->where('is_active', true)
                            ->exists();
                    } elseif ($isServicesRoute) {
                        $hasPermission = $staff->role->permissions()
                            ->whereIn('key', ['manage_services', 'manage_clinic_settings'])
                            ->where('is_active', true)
                            ->exists();
                    } elseif ($isCouponRoute) {
                        $hasPermission = $staff->role->permissions()
                            ->where('key', 'manage_coupons')
                            ->where('is_active', true)
                            ->exists();
                    } elseif ($isAppointmentsRoute) {
                        $hasPermission = $staff->role->permissions()
                            ->whereIn('key', ['manage_appointments', 'confirm_appointments', 'check_in_patient', 'manage_clinic_settings'])
                            ->where('is_active', true)
                            ->exists();
                    } elseif ($isPrescriptionsRoute) {
                        $isDoctor = ($staff->staff_type === 'doctor');
                        $hasClinicalPermission = $staff->role->permissions()
                            ->whereIn('key', ['manage_prescriptions', 'prescribe_medications'])
                            ->where('is_active', true)
                            ->exists();
                        $hasPermission = $isDoctor || $hasClinicalPermission;
                    } elseif ($isPatientsRoute && $isMedicalRecordRoute) {
                        // The medical record is not part of the patient directory.
                        $hasPermission = $staff->hasPermission(\App\Support\MedicalRecordsPermission::KEY);
                    } elseif ($isPatientsRoute || $isVideoCallsRoute) {
                        $hasPermission = $staff->role->permissions()
                            ->whereIn('key', ['view_patients', 'manage_patients', 'join_video_calls', 'manage_appointments', 'manage_clinic_settings'])
                            ->where('is_active', true)
                            ->exists();
                    } elseif ($isPaymentMethodsRoute || $isFinanceRoute) {
                        $hasPermission = $staff->role->permissions()
                            ->whereIn('key', ['view_payments', 'manage_billing', 'manage_clinic_settings'])
                            ->where('is_active', true)
                            ->exists();
                    } elseif ($isQaRoute) {
                        $hasPermission = $staff->role->permissions()
                            ->whereIn('key', ['manage_chat', 'manage_clinic_settings'])
                            ->where('is_active', true)
                            ->exists();
                    } elseif ($isAnalyticsRoute) {
                        $hasPermission = $staff->role->permissions()
                            ->whereIn('key', ['view_analytics', 'manage_reports', 'manage_clinic_settings'])
                            ->where('is_active', true)
                            ->exists();
                    } elseif ($isSubscriptionRoute) {
                        $hasPermission = $staff->role->permissions()
                            ->where('key', 'manage_subscriptions')
                            ->where('is_active', true)
                            ->exists();
                    } elseif ($isPolicyInfoRoute) {
                        $hasPermission = $staff->role->permissions()
                            ->whereIn('key', ['manage_terms_and_policies', 'manage_clinic_settings'])
                            ->where('is_active', true)
                            ->exists();
                    } elseif ($isNotificationsRoute) {
                        $hasPermission = true;
                    }
                }

                if (($isStaffManagementRoute || $isBroadcastRoute || $isChatRoute || $isServicesRoute || $isCouponRoute || $isAppointmentsRoute || $isPatientsRoute || $isVideoCallsRoute || $isPrescriptionsRoute || $isPaymentMethodsRoute || $isFinanceRoute || $isAnalyticsRoute || $isSubscriptionRoute || $isPolicyInfoRoute || $isNotificationsRoute || $isQaRoute) && $hasPermission) {
                    session([
                        'active_clinic_id' => $targetClinicId,
                        'active_staff_id' => $staff->id,
                    ]);
                    if ($targetClinicId) {
                        try {
                            app(\App\Services\Tenancy\TenantManager::class)->setTenantById($targetClinicId);
                        } catch (\Throwable $e) {
                        }
                    }

                    return $next($request);
                }

                if ($isAnalyticsRoute) {
                    if ($request->expectsJson()) {
                        return response()->json([
                            'success' => false,
                            'message' => __('غير مصرح: ليس لديك الصلاحية الكافية لعرض تقارير وتحليلات العيادة.'),
                        ], 403);
                    }
                    abort(403, __('غير مصرح: ليس لديك الصلاحية الكافية لعرض تقارير وتحليلات العيادة.'));
                }

                if ($isCouponRoute) {
                    abort(403, __('لا تملك صلاحية إدارة كوبونات العيادة.'));
                }

                if ($isStaffManagementRoute) {
                    if ($request->expectsJson()) {
                        return response()->json([
                            'success' => false,
                            'message' => __('غير مصرح: ليس لديك الصلاحية الكافية لإدارة طاقم العيادة والأدوار.'),
                        ], 403);
                    }
                    abort(403, __('غير مصرح: ليس لديك الصلاحية الكافية لإدارة طاقم العيادة والأدوار.'));
                }

                if ($isFinanceRoute) {
                    if ($request->expectsJson()) {
                        return response()->json([
                            'success' => false,
                            'message' => __('غير مصرح: ليس لديك صلاحية الاطلاع على التقارير المالية والإيرادات.'),
                        ], 403);
                    }
                    abort(403, __('غير مصرح: ليس لديك صلاحية الاطلاع على التقارير المالية والإيرادات.'));
                }

                if ($isSubscriptionRoute) {
                    if ($request->expectsJson()) {
                        return response()->json([
                            'success' => false,
                            'message' => __('غير مصرح: ليس لديك صلاحية إدارة باقة العيادة والاشتراكات.'),
                        ], 403);
                    }
                    abort(403, __('غير مصرح: ليس لديك صلاحية إدارة باقة العيادة والاشتراكات.'));
                }

                if ($isPolicyInfoRoute) {
                    if ($request->expectsJson()) {
                        return response()->json([
                            'success' => false,
                            'message' => __('غير مصرح: ليس لديك صلاحية إدارة السياسات والمعلومات القانونية والتواصل للعيادة.'),
                        ], 403);
                    }
                    abort(403, __('غير مصرح: ليس لديك صلاحية إدارة السياسات والمعلومات القانونية والتواصل للعيادة.'));
                }

                if ($isPrescriptionsRoute || $isVideoCallsRoute) {
                    if ($request->expectsJson()) {
                        return response()->json([
                            'success' => false,
                            'message' => __('غير مصرح: ليس لديك الصلاحية الكافية لإصدار الروشتات الطبية أو إدارة طلبات إعادة الصرف أو مكالمات الفيديو والاستشارات الصوتية.'),
                        ], 403);
                    }
                    abort(403, __('غير مصرح: ليس لديك الصلاحية الكافية لإصدار الروشتات الطبية أو إدارة طلبات إعادة الصرف أو مكالمات الفيديو والاستشارات الصوتية.'));
                }

                if ($isQaRoute) {
                    if ($request->expectsJson()) {
                        return response()->json([
                            'success' => false,
                            'message' => __('غير مصرح: ليس لديك الصلاحية الكافية للوصول إلى استشارات وبنك أسئلة العيادة.'),
                        ], 403);
                    }
                    abort(403, __('غير مصرح: ليس لديك الصلاحية الكافية للوصول إلى استشارات وبنك أسئلة العيادة.'));
                }

                if ($isPatientsRoute) {
                    if ($request->expectsJson()) {
                        return response()->json([
                            'success' => false,
                            'message' => __('غير مصرح: ليس لديك الصلاحية الكافية للوصول إلى سجلات المرضى والملف الطبي.'),
                        ], 403);
                    }
                    abort(403, __('غير مصرح: ليس لديك الصلاحية الكافية للوصول إلى سجلات المرضى والملف الطبي.'));
                }

                if ($isChatRoute) {
                    if ($request->expectsJson()) {
                        return response()->json([
                            'success' => false,
                            'message' => __('غير مصرح: ليس لديك الصلاحية الكافية للوصول إلى محادثات العيادة.'),
                        ], 403);
                    }
                    abort(403, __('غير مصرح: ليس لديك الصلاحية الكافية للوصول إلى محادثات العيادة.'));
                }

                if ($isBroadcastRoute) {
                    if ($request->expectsJson()) {
                        return response()->json([
                            'success' => false,
                            'message' => __('غير مصرح: ليس لديك الصلاحية الكافية لإرسال إشعارات البث العام للعيادة.'),
                        ], 403);
                    }
                    abort(403, __('غير مصرح: ليس لديك الصلاحية الكافية لإرسال إشعارات البث العام للعيادة.'));
                }

                // Screens the groups above do not cover (panel home, settings, schedules,
                // media...): open them by the role's permissions instead of refusing all staff.
                if (\App\Support\DoctorAdminAccess::permissionsFor($request->route()?->getName()) !== null) {
                    if (\App\Support\DoctorAdminAccess::allows($staff, $request->route()?->getName())) {
                        session([
                            'active_clinic_id' => $targetClinicId,
                            'active_staff_id' => $staff->id,
                        ]);
                        if ($targetClinicId) {
                            try {
                                app(\App\Services\Tenancy\TenantManager::class)->setTenantById($targetClinicId);
                            } catch (\Throwable $e) {
                            }
                        }

                        return $next($request);
                    }

                    if ($request->expectsJson()) {
                        return response()->json([
                            'success' => false,
                            'message' => __('غير مصرح: ليس لديك الصلاحية الكافية للوصول إلى هذا القسم.'),
                        ], 403);
                    }
                    abort(403, __('غير مصرح: ليس لديك الصلاحية الكافية للوصول إلى هذا القسم.'));
                }

                if (! app()->environment('production')) {
                    $staff->staff_type = 'doctor';
                    session([
                        'active_clinic_id' => $targetClinicId,
                        'active_doctor_id' => $staff->id,
                    ]);
                    if ($targetClinicId) {
                        try {
                            app(\App\Services\Tenancy\TenantManager::class)->setTenantById($targetClinicId);
                        } catch (\Throwable $e) {
                        }
                    }

                    return $next($request);
                }

                if ($request->expectsJson()) {
                    return response()->json([
                        'success' => false,
                        'message' => __('غير مصرح: ليس لديك الصلاحية الكافية للوصول إلى هذا القسم.'),
                    ], 403);
                }
                abort(403, __('غير مصرح: ليس لديك الصلاحية الكافية للوصول إلى هذا القسم.'));
            }

            // Bind session to authenticated staff's clinic and doctor ID
            session([
                'active_clinic_id' => $targetClinicId,
                'active_doctor_id' => $staff->id,
            ]);
            if ($targetClinicId) {
                try {
                    app(\App\Services\Tenancy\TenantManager::class)->setTenantById($targetClinicId);
                } catch (\Throwable $e) {
                }
            }

            return $next($request);
        }

        // 2. Check if authenticated as patient (Patients MUST NOT access doctor admin under any circumstance)
        $isPatient = auth()->guard('patient')->check()
            || ($request->user() instanceof \Modules\Patient\Models\Patient)
            || ($request->user() instanceof \App\Models\Patient)
            || ($request->user('sanctum') instanceof \Modules\Patient\Models\Patient)
            || ($request->user('sanctum') instanceof \App\Models\Patient)
            || ($request->user('patient') instanceof \Modules\Patient\Models\Patient)
            || ($request->user('patient') instanceof \App\Models\Patient);

        if ($isPatient) {
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => __('غير مصرح للمرضى بالدخول إلى لوحة إدارة الطبيب.'),
                ], 403);
            }

            return redirect()->route('mobile.home')->with('error', __('غير مصرح بالدخول إلى لوحة إدارة الطبيب من حساب المريض.'));
        }

        // 3. Check if authenticated as web user
        if (auth()->guard('web')->check()) {
            $user = auth()->guard('web')->user();
            try {
                if (\App\Support\TableCheck::exists('clinic_staff')) {
                    // No clinic is resolved yet; the web account's email/phone
                    // identifies its staff record (and so its clinic).
                    // An empty email or phone must not match staff whose own field is empty too.
                    $email = trim((string) ($user->email ?? ''));
                    $phone = trim((string) ($user->phone ?? ''));
                    $staff = ($email === '' && $phone === '') ? null : ClinicStaff::withoutGlobalScope(\App\Scopes\TenantScope::class)
                        ->where(fn ($query) => $query
                            ->when($email !== '', fn ($q) => $q->orWhere('email', $email))
                            ->when($phone !== '', fn ($q) => $q->orWhere('phone', $phone)))
                        ->first();

                    if ($staff) {
                        // Same account checks as the app's sign-in path above, on every route.
                        if (! $staff->is_active) {
                            abort(403, __('حساب الموظف غير نشط.'));
                        }
                        if (\App\Models\BlockedPhone::isBlocked((string) $staff->phone)) {
                            abort(403, __('تعذر استخدام التطبيق بهذا الرقم. يرجى التواصل مع الدعم.'));
                        }
                        if ($staff->staff_type === 'doctor' && $staff->kyc_status !== 'approved') {
                            $staffClinic = Clinic::find((int) $staff->clinic_id);
                            $allowTrialOrPendingKycAccess = $staffClinic && (
                                ($staffClinic->isTrial() && ! $staffClinic->isAwaitingKycActivation())
                                || ($isSubscriptionRoute && ($staffClinic->isTrial() || $staffClinic->isAwaitingKycActivation()))
                            );

                            if (! $allowTrialOrPendingKycAccess) {
                                abort(403, __('لا يمكن للطبيب استخدام التطبيق قبل اعتماد ترخيص مزاولة المهنة.'));
                            }
                        }
                        if ((bool) $staff->must_change_password) {
                            return redirect()->route('mobile.force-change-password', ['clinic_id' => $staff->clinic_id]);
                        }
                        app(\App\Services\Tenancy\TenantManager::class)->setTenantById((int) $staff->clinic_id);
                        // A web-authenticated owner/admin must not steer the hub
                        // to another clinic through X-Clinic-ID or clinic_id:
                        // the bearer of this session belongs to $staff->clinic_id.
                        $requestedClinicId = $request->header('X-Clinic-ID')
                            ?? $request->input('clinic_id')
                            ?? $request->query('clinic_id');

                        if ($requestedClinicId !== null && is_scalar($requestedClinicId)
                            && (int) $requestedClinicId !== (int) $staff->clinic_id) {
                            abort(403, __('لا يمكن الوصول إلى بيانات أو موارد عيادة أخرى.'));
                        }

                        if ($isCouponRoute && ! $staff->is_active) {
                            abort(403, __('حساب الموظف غير نشط.'));
                        }

                        if ($isCouponRoute && (int) $request->header('X-Clinic-ID', $staff->clinic_id) !== (int) $staff->clinic_id) {
                            abort(403, __('لا يمكن الوصول إلى كوبونات عيادة أخرى.'));
                        }

                        if (($isFinanceRoute || $isSubscriptionRoute) && ! $staff->is_active) {
                            abort(403, __('حساب الموظف غير نشط.'));
                        }

                        if (($isFinanceRoute || $isSubscriptionRoute) && (int) $request->header('X-Clinic-ID', $staff->clinic_id) !== (int) $staff->clinic_id) {
                            abort(403, $isSubscriptionRoute ? __('لا يمكن الوصول إلى اشتراكات عيادة أخرى.') : __('لا يمكن الوصول إلى تقارير مالية لعيادة أخرى.'));
                        }

                        if ($staff->staff_type === 'doctor') {
                            session([
                                'active_clinic_id' => $staff->clinic_id,
                                'active_doctor_id' => $staff->id,
                            ]);

                            return $next($request);
                        }

                        $isStaffManagementRoute = $request->routeIs('mobile.doctor-admin.staff*')
                            || $request->is('mobile/doctor-admin/staff*')
                            || $request->routeIs('mobile.doctor-admin.roles*')
                            || $request->is('mobile/doctor-admin/roles*');

                        $isServicesRoute = $request->routeIs('mobile.doctor-admin.service-categories*')
                            || $request->is('mobile/doctor-admin/service-categories*')
                            || $request->routeIs('mobile.doctor-admin.services-pricing*')
                            || $request->is('mobile/doctor-admin/services-pricing*');

                        $isAppointmentsRoute = $request->routeIs('mobile.doctor-admin.pending-approvals*', 'mobile.doctor-admin.calendar*', 'mobile.doctor-admin.appointments.*', 'mobile.doctor-admin.queue*')
                            || $request->is('mobile/doctor-admin/pending-approvals*', 'mobile/doctor-admin/calendar*', 'mobile/doctor-admin/appointments/*', 'mobile/doctor-admin/queue*');

                        $isPatientsRoute = $request->routeIs('mobile.doctor-admin.patients*')
                            || $request->is('mobile/doctor-admin/patients*');

                        $isMedicalRecordRoute = $request->routeIs('mobile.doctor-admin.patients.emr*', 'mobile.doctor-admin.patients.diet-instructions*');

                        $isVideoCallsRoute = $request->routeIs('mobile.doctor-admin.video-calls*', 'mobile.doctor-admin.telehealth.audio-call*')
                            || $request->is('mobile/doctor-admin/video-calls*', 'mobile/doctor-admin/telehealth/audio-call*');

                        $isPrescriptionsRoute = $request->routeIs('mobile.doctor-admin.prescriptions*')
                            || $request->is('mobile/doctor-admin/prescriptions*');

                        $isQaRoute = $request->routeIs('mobile.doctor-admin.qa*')
                            || $request->is('mobile/doctor-admin/qa*');

                        $isNotificationsRoute = $request->routeIs('mobile.doctor-admin.notifications*')
                            || $request->is('mobile/doctor-admin/notifications*');

                        $hasPermission = false;
                        if ($staff->role) {
                            if ($isStaffManagementRoute) {
                                $hasPermission = $staff->role->permissions()
                                    ->whereIn('key', ['manage_staff', 'manage_clinic_settings'])
                                    ->where('is_active', true)
                                    ->exists();
                            } elseif ($isServicesRoute) {
                                $hasPermission = $staff->role->permissions()
                                    ->whereIn('key', ['manage_services', 'manage_clinic_settings'])
                                    ->where('is_active', true)
                                    ->exists();
                            } elseif ($isCouponRoute) {
                                $hasPermission = $staff->role->permissions()
                                    ->where('key', 'manage_coupons')
                                    ->where('is_active', true)
                                    ->exists();
                            } elseif ($isAppointmentsRoute) {
                                $hasPermission = $staff->role->permissions()
                                    ->whereIn('key', ['manage_appointments', 'confirm_appointments', 'check_in_patient', 'manage_clinic_settings'])
                                    ->where('is_active', true)
                                    ->exists();
                            } elseif ($isPatientsRoute && $isMedicalRecordRoute) {
                                $hasPermission = $staff->hasPermission(\App\Support\MedicalRecordsPermission::KEY);
                            } elseif ($isPrescriptionsRoute) {
                                // Same rule as the staff sign-in: prescriptions are clinical work.
                                $hasPermission = $staff->staff_type === 'doctor' || $staff->role->permissions()
                                    ->whereIn('key', ['manage_prescriptions', 'prescribe_medications'])
                                    ->where('is_active', true)
                                    ->exists();
                            } elseif ($isPatientsRoute || $isVideoCallsRoute) {
                                $hasPermission = $staff->role->permissions()
                                    ->whereIn('key', ['view_patients', 'manage_patients', 'join_video_calls', 'manage_appointments', 'manage_clinic_settings'])
                                    ->where('is_active', true)
                                    ->exists();
                            } elseif ($isQaRoute) {
                                $hasPermission = $staff->role->permissions()
                                    ->whereIn('key', ['manage_chat', 'manage_clinic_settings'])
                                    ->where('is_active', true)
                                    ->exists();
                            } elseif ($isFinanceRoute) {
                                $hasPermission = $staff->role->permissions()
                                    ->whereIn('key', ['view_payments', 'manage_billing', 'manage_clinic_settings'])
                                    ->where('is_active', true)
                                    ->exists();
                            } elseif ($isSubscriptionRoute) {
                                $hasPermission = $staff->role->permissions()
                                    ->where('key', 'manage_subscriptions')
                                    ->where('is_active', true)
                                    ->exists();
                            } elseif ($isPolicyInfoRoute) {
                                $hasPermission = $staff->role->permissions()
                                    ->whereIn('key', ['manage_terms_and_policies', 'manage_clinic_settings'])
                                    ->where('is_active', true)
                                    ->exists();
                            } elseif ($isNotificationsRoute) {
                                $hasPermission = true;
                            }
                        }

                        if (($isStaffManagementRoute || $isServicesRoute || $isCouponRoute || $isAppointmentsRoute || $isPatientsRoute || $isVideoCallsRoute || $isPrescriptionsRoute || $isFinanceRoute || $isSubscriptionRoute || $isPolicyInfoRoute || $isNotificationsRoute || $isQaRoute) && $hasPermission) {
                            session([
                                'active_clinic_id' => $staff->clinic_id,
                                'active_staff_id' => $staff->id,
                            ]);

                            return $next($request);
                        }
                    }
                }
            } catch (\Throwable $e) {
            }
        }

        if ($isCouponRoute) {
            if ($request->expectsJson()) {
                return response()->json(['success' => false, 'message' => __('يجب تسجيل الدخول كطبيب أو موظف مخول لإدارة كوبونات العيادة.')], 401);
            }

            return redirect()->route('mobile.login', [
                'role' => 'doctor',
                'return_to' => $request->fullUrl(),
            ]);
        }

        if ($isFinanceRoute || $isSubscriptionRoute) {
            if ($request->expectsJson()) {
                return response()->json(['success' => false, 'message' => $isSubscriptionRoute ? __('يجب تسجيل الدخول كطبيب أو موظف مخول لإدارة اشتراكات العيادة.') : __('يجب تسجيل الدخول كطبيب أو موظف مخول للاطلاع على التقارير المالية.')], 401);
            }

            return redirect()->route('mobile.login', [
                'role' => 'doctor',
                'return_to' => $request->fullUrl(),
            ]);
        }

        // 4. Strictly block unauthenticated access unless the simulator preview
        //    is explicitly enabled, and only ever in local/testing environments.
        //    Never authenticate a guest as a real doctor in production.
        $isSimulator = $this->isSimulatorRequest($request);
        if (! $isSimulator) {
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => __('يجب تسجيل الدخول كطبيب مرخص للوصول إلى لوحة التحكم.'),
                ], 401);
            }

            return redirect()->route('mobile.login', [
                'role' => 'doctor',
                'return_to' => $request->fullUrl(),
            ])->with('error', __('يجب تسجيل الدخول أولاً للوصول إلى لوحة تحكم الطبيب.'));
        }

        // 5. In Simulator / Test Environment: Allow preview but enforce strict clinic scoping
        if (! auth()->guard('staff')->check() && in_array($request->method(), ['POST', 'PUT', 'PATCH', 'DELETE'], true)) {
            abort(403, __('المعاينة تتيح التصفح فقط. سجّل الدخول بحساب طبيب لتنفيذ التعديلات.'));
        }

        try {
            if (! \App\Support\TableCheck::exists('clinics')) {
                return $next($request);
            }

            $clinic = null;

            // 1. Check if specialty parameter is explicitly requested (?specialty=general, ?specialty=dentistry, etc.)
            $specialtyParam = $request->query('specialty');
            if ($specialtyParam) {
                $clinic = Clinic::whereHas('specialty', function ($q) use ($specialtyParam) {
                    $q->where('slug', 'LIKE', "%{$specialtyParam}%")
                        ->orWhere('name', 'LIKE', "%{$specialtyParam}%");
                })->first();

                if (! $clinic && $specialtyParam === 'general') {
                    $clinic = Clinic::whereNull('specialty_id')->first();
                }

                if ($clinic) {
                    session(['active_clinic_id' => $clinic->id]);
                    session()->forget('active_doctor_id');
                }
            }

            // 2. Check if clinic_id is provided in query, header, session, or cookie
            if (! $clinic) {
                $clinicId = $request->query('clinic_id')
                    ?? $request->header('X-Clinic-ID')
                    ?? session('active_clinic_id')
                    ?? $request->cookie('active_clinic_id');

                if ($clinicId) {
                    $clinic = Clinic::where('id', $clinicId)->first();
                }
            }

            // 3. Neutral Universal Default:
            // When no clinic is active, default to General Medicine / Multi-Specialty Clinic
            // so the platform presents a 100% generic, multi-doctor foundation
            if (! $clinic) {
                $clinic = Clinic::whereHas('specialty', function ($q) {
                    $q->where('slug', 'general')
                        ->orWhere('slug', 'internal')
                        ->orWhere('name', 'LIKE', '%عام%');
                })->first() ?? Clinic::whereNull('specialty_id')->first();

                if (! $clinic && \App\Support\TableCheck::exists('clinic_staff')) {
                    $clinic = Clinic::whereHas('staff', function ($q) {
                        $q->where('staff_type', 'doctor');
                    })->first();
                }
                if (! $clinic) {
                    $clinic = Clinic::first();
                }
            }

            if ($clinic) {
                session(['active_clinic_id' => $clinic->id]);
                try {
                    app(\App\Services\Tenancy\TenantManager::class)->setTenant($clinic);
                } catch (\Throwable $e) {
                }

                // Resolve doctor for this specific clinic
                $doctorId = $request->query('doctor_id') ?? session('active_doctor_id');
                $doctor = null;
                if ($doctorId && \App\Support\TableCheck::exists('clinic_staff')) {
                    $doctor = $clinic->staff()->where('id', $doctorId)->where('staff_type', 'doctor')->first();
                }
                if (! $doctor && \App\Support\TableCheck::exists('clinic_staff')) {
                    $doctor = $clinic->staff()->where('staff_type', 'doctor')->first()
                        ?? ClinicStaff::where('staff_type', 'doctor')->first();
                }

                if (! $doctor) {
                    $doctor = new ClinicStaff([
                        'id' => 1,
                        'clinic_id' => $clinic->id,
                        'name' => 'د. طبيب المعاينة',
                        'staff_type' => 'doctor',
                        'is_active' => true,
                    ]);
                    $doctor->exists = true;
                }

                if ($doctor) {
                    session(['active_doctor_id' => $doctor->id]);
                    auth()->guard('staff')->setUser($doctor);
                    $request->setUserResolver(fn ($guard = null) => $doctor);
                }
            }
        } catch (\Throwable $e) {
            // Handle schema / DB errors during tests or bootstrapping gracefully
        }

        return $next($request);
    }

    /**
     * The unauthenticated simulator preview may only run in local/testing
     * environments. Production must always require a real doctor session.
     */
    private function isSimulatorRequest(Request $request): bool
    {
        if (app()->runningUnitTests()) {
            return true;
        }

        if (! app()->environment(['local', 'testing'])) {
            return false;
        }

        return $request->has('simulator') || $request->header('X-Simulator') === 'true';
    }
}
