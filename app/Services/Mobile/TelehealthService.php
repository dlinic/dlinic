<?php

namespace App\Services\Mobile;

use App\Models\Clinic;
use Modules\VideoCall\Models\VideoCall;
use Modules\VideoCall\Services\VideoCallAuthorizationService;

class TelehealthService
{
    /**
     * Resolve active clinic context for telehealth operations.
     */
    public function resolveClinic(): ?Clinic
    {
        $explicitClinicId = request()->header('X-Clinic-ID')
            ?? request()->input('clinic_id')
            ?? request()->query('clinic_id')
            ?? session('active_clinic_id')
            ?? request()->cookie('active_clinic_id');

        if ($explicitClinicId && is_numeric($explicitClinicId)) {
            $clinic = Clinic::where('id', (int) $explicitClinicId)->where('status', 'active')->first();
            if ($clinic) {
                return $clinic;
            }
        }

        $user = auth('patient')->user() ?? auth('staff')->user() ?? auth()->user();
        if (! $user) {
            $user = app(\App\Services\Mobile\MobileBrowserSession::class)->resolvePatient(request());
        }
        if ($user instanceof \App\Models\Patient && ! empty($user->clinic_id)) {
            $clinic = Clinic::whereKey((int) $user->clinic_id)->where('status', 'active')->first();
            if ($clinic) {
                return $clinic;
            }
        }

        if ($user instanceof \Modules\Clinic\Models\ClinicStaff && ! empty($user->clinic_id)) {
            $clinic = Clinic::whereKey((int) $user->clinic_id)->where('status', 'active')->first();
            if ($clinic) {
                return $clinic;
            }
        }

        if ($user && ! empty($user->clinic_id)) {
            $clinic = Clinic::where('id', (int) $user->clinic_id)->where('status', 'active')->first();
            if ($clinic) {
                return $clinic;
            }
        }

        if (! app()->environment('production')) {
            return Clinic::where('status', 'active')->first() ?? Clinic::first();
        }

        return null;
    }

    /**
     * The video consultation length the clinic set ("30 دقيقة"), or null when it has none.
     */
    /**
     * When the online consultation's booked time ends (its day and end time).
     */
    private function videoCallScheduledEnd(VideoCall $videoCall): ?\Carbon\Carbon
    {
        if (! $videoCall->call_date || ! $videoCall->end_time) {
            return null;
        }
        try {
            return \Carbon\Carbon::parse($videoCall->call_date->format('Y-m-d').' '.substr((string) $videoCall->end_time, 0, 8));
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * What happens when the consultation's time is up (the clinic's online setting):
     * 'end' closes the call; 'continue' gives it the set extra minutes, unless the doctor
     * has a booking right after, in which case it closes on time too.
     *
     * @return array{on_time_up: string, extension_minutes: int, next_booking_follows: bool}
     */
    private function videoCallOvertime(VideoCall $videoCall): array
    {
        $setting = \Modules\VideoCall\Models\ClinicVideoSetting::where('clinic_id', $videoCall->clinic_id)->first();
        $mode = ($setting?->on_time_up ?? 'continue') === 'end' ? 'end' : 'continue';
        $extension = $mode === 'continue' ? max(1, min(30, (int) ($setting?->extension_minutes ?? 10))) : 0;

        $nextFollows = false;
        $end = $this->videoCallScheduledEnd($videoCall);
        if ($extension > 0 && $end) {
            $windowEnd = $end->copy()->addMinutes($extension);
            $nextFollows = \Modules\Appointment\Models\Appointment::withoutGlobalScopes()
                ->where('clinic_id', $videoCall->clinic_id)
                ->where('clinic_staff_id', $videoCall->clinic_staff_id)
                ->where('appointment_date', \App\Support\DayValue::of($end->toDateString()))
                ->when($videoCall->appointment_id, fn ($q) => $q->where('id', '!=', $videoCall->appointment_id))
                ->whereIn('status', ['confirmed', 'pending', 'rescheduled', 'checked_in'])
                ->where('start_time', '<', $windowEnd->format('H:i:s'))
                ->where('end_time', '>', $end->format('H:i:s'))
                ->exists();
        }

        return [
            'on_time_up' => $nextFollows ? 'end' : $mode,
            'extension_minutes' => $nextFollows ? 0 : $extension,
            'next_booking_follows' => $nextFollows,
        ];
    }

    private function videoDurationLabel(int $clinicId): ?string
    {
        if ($clinicId <= 0) {
            return null;
        }

        try {
            $minutes = (int) \App\Models\ClinicVideoSetting::query()
                ->where('clinic_id', $clinicId)
                ->value('duration_minutes');
        } catch (\Throwable) {
            return null;
        }

        return $minutes > 0 ? __(':duration_minutes دقيقة', ['duration_minutes' => $minutes]) : null;
    }

    /**
     * Resolve doctor name for the clinic.
     */
    public function resolveDoctorName(?Clinic $clinic): string
    {
        return $clinic?->localized('doctor_name')
            ?? $clinic?->doctorOwner()?->user?->name
            ?? $clinic?->user?->name
            ?? __('mobile.backend.common.clinic_doctor_fallback');
    }

    /**
     * Get Live Chat Data
     */
    public function getChatData(): array
    {
        $clinic = $this->resolveClinic();
        $doctorName = $this->resolveDoctorName($clinic);

        if (! $clinic) {
            return [
                'doctor_name' => $doctorName,
                'clinic_name' => __('mobile.backend.common.clinic_fallback'),
                'avatar' => asset('images/default-doctor.svg'),
                'status_text' => __('mobile.backend.telehealth.no_clinic_selected'),
                'context_notice' => __('mobile.backend.telehealth.select_workspace_chat'),
                'messages' => [],
            ];
        }

        $messages = [];
        $user = auth('patient')->user() ?? auth('staff')->user() ?? auth()->user();
        if (! $user) {
            $user = app(\App\Services\Mobile\MobileBrowserSession::class)->resolvePatient(request());
        }
        if (! $user) {
            $user = app(\App\Services\Mobile\MobileBrowserSession::class)->resolvePatient(request());
        }
        $patientId = ($user instanceof \App\Models\Patient || $user instanceof \Modules\Patient\Models\Patient) ? $user->id : null;

        $conversationId = null;
        if ($patientId && \App\Support\TableCheck::exists('chat_conversations') && \App\Support\TableCheck::exists('chat_messages')) {
            if (class_exists(\Modules\Chat\Services\ChatService::class)) {
                $chatService = app(\Modules\Chat\Services\ChatService::class);
                $conversation = $chatService->getOrCreateConversation($patientId, $clinic->id);
                $conversationId = $conversation->id;
            } else {
                $conversation = \App\Models\ChatConversation::where('clinic_id', $clinic->id)
                    ->where('patient_id', $patientId)
                    ->first();
                $conversationId = $conversation?->id;
            }

            if ($conversation) {
                // The patient has the chat open: the clinic's messages are now read (two ticks for the clinic).
                if (isset($chatService)) {
                    try {
                        $chatService->markAsRead($conversation, $user);
                    } catch (\Throwable $e) {
                        report($e);
                    }
                }
                $dbMessages = \App\Models\ChatMessage::where('chat_conversation_id', $conversation->id)
                    ->when($conversation->patient_cleared_message_id, fn ($q, $clearedId) => $q->where('id', '>', $clearedId))
                    ->orderBy('created_at', 'asc')
                    ->get();

                if ($dbMessages->isNotEmpty()) {
                    foreach ($dbMessages as $msg) {
                        $attachmentUrl = null;
                        if (! empty($msg->attachment_path)) {
                            $attachmentUrl = route('mobile.telehealth.chat.attachment', ['messageId' => $msg->id, 'inline' => 1]);
                        }

                        $isVideo = ! empty($msg->file_name) && preg_match('/\.(mp4|webm|mov|3gp|mkv)$/i', $msg->file_name);
                        $msgType = $msg->type ?? ($isVideo ? 'video' : 'text');
                        if ($isVideo && $msgType === 'attachment') {
                            $msgType = 'video';
                        }

                        $messages[] = [
                            'id' => $msg->id,
                            'sender' => $msg->sender_type === 'patient' ? 'patient' : 'clinic',
                            'text' => $msg->message,
                            'type' => $msgType,
                            'filename' => $msg->file_name,
                            'filesize' => $msg->file_size,
                            'duration' => $msg->duration,
                            'attachment_url' => $attachmentUrl,
                            'attachment_available' => (bool) $msg->attachment_available,
                            'attachment_purged' => (bool) $msg->attachment_purged,
                            'is_read' => (bool) $msg->is_read,
                            'time' => $msg->created_at ? $msg->created_at->translatedFormat('h:i A') : now()->translatedFormat('h:i A'),
                        ];
                    }
                }
            }
        }

        $upcomingAppointment = null;
        if ($patientId && \App\Support\TableCheck::exists('appointments')) {
            try {
                $upcomingAppointment = \App\Models\Appointment::query()
                    ->where('clinic_id', $clinic->id)
                    ->where('patient_id', $patientId)
                    // Same rule as the home screen: a booking earlier today is no longer "next".
                    ->where(function ($query) {
                        $query->where('appointment_date', '>', now()->toDateString())
                            ->orWhere(function ($today) {
                                $today->where('appointment_date', now()->toDateString())
                                    ->where('start_time', '>=', now()->format('H:i:s'));
                            });
                    })
                    ->whereIn('status', ['confirmed', 'scheduled', 'pending'])
                    ->orderBy('appointment_date')
                    ->orderBy('start_time')
                    ->first();
            } catch (\Throwable $e) {
            }
        }

        $contextNotice = $upcomingAppointment
            ? __('mobile.backend.telehealth.upcoming_appt_notice', [
                'date' => \Illuminate\Support\Carbon::parse($upcomingAppointment->appointment_date)->translatedFormat('l d F'),
                'doctor' => $doctorName,
            ])
            : __('mobile.backend.telehealth.clinic_chat_prefix', ['clinic' => $clinic->localized('name')]);

        $detailsUrl = $upcomingAppointment
            ? route('mobile.booking.appointment-details', ['appointment_id' => $upcomingAppointment->id, 'return_url' => '/mobile/telehealth/chat'])
            : '#';

        $specialty = is_object($clinic->specialty)
            ? ($clinic->specialty->localized('name') ?? __('mobile.backend.telehealth.general_medicine'))
            : ($clinic->specialty ?: __('mobile.backend.telehealth.general_medicine'));

        return [
            'clinic_id' => $clinic->id,
            'conversation_id' => $conversationId,
            'doctor_name' => $doctorName,
            'clinic_name' => __('mobile.backend.telehealth.clinic_team_prefix', ['clinic' => $clinic->localized('name')]),
            'avatar' => asset('images/default-doctor.svg'),
            'status_text' => __('mobile.backend.telehealth.clinic_chat_status'),
            'context_notice' => $contextNotice,
            'details_url' => $detailsUrl,
            'has_upcoming' => $upcomingAppointment !== null,
            'clinic_info' => (function () use ($clinic, $specialty, $doctorName) {
                // The clinic's first active branch supplies the address, phone and hours it lacks.
                $mainBranch = [];
                try {
                    $mainBranch = app(\App\Services\Mobile\BookingService::class)->getAvailableBranches((int) $clinic->id)[0] ?? [];
                } catch (\Throwable) {
                }
                $mainBranchHours = ($mainBranch['schedule_text'] ?? null) ?: (trim(implode(' • ', array_filter([
                    $mainBranch['working_days'] ?? null,
                    $mainBranch['working_hours'] ?? null,
                ]))) ?: null);

                return [
                    'id' => $clinic->id,
                    'name' => $clinic->localized('name'),
                    'doctor_name' => $doctorName,
                    'phone' => ($mainBranch['phone'] ?? null) ?: ($clinic->doctor_phone ?: null),
                    'address' => $mainBranch['address'] ?? null,
                    'specialty' => $specialty,
                    'working_hours' => $mainBranchHours,
                ];
            })(),
            'messages' => $messages,
        ];
    }

    /**
     * Get Video Consultation Data
     */
    public function getVideoConsultationData(?string $roomId = null, ?string $token = null): array
    {
        $clinic = $this->resolveClinic();
        $user = auth('patient')->user() ?? auth('staff')->user() ?? auth()->user();
        if (! $user) {
            $user = app(\App\Services\Mobile\MobileBrowserSession::class)->resolvePatient(request());
        }
        $videoFeatureEnabled = (bool) $clinic?->hasVideoConsultationsEnabled();

        $videoCall = $roomId
            ? VideoCall::where('room_id', $roomId)->first()
            : null;

        if (! $videoCall && $user instanceof \App\Models\Patient) {
            $videoCall = VideoCall::where('clinic_id', $clinic?->id)
                ->where('patient_id', $user->id)
                ->where('call_status', 'confirmed')
                ->where('call_date', \App\Support\DayValue::of(now()->toDateString()))
                ->latest()
                ->first();
        } elseif (! $videoCall && $user instanceof \Modules\Clinic\Models\ClinicStaff) {
            $videoCall = VideoCall::where('clinic_id', $user->clinic_id)
                ->where('clinic_staff_id', $user->id)
                ->where('call_status', 'confirmed')
                ->where('call_date', \App\Support\DayValue::of(now()->toDateString()))
                ->latest()
                ->first();
        }

        // البحث عن أي موعد استشارة فيديو قادم للمريض في حال عدم وجود مكالمة نشطة الآن
        $upcomingApt = null;
        if (! $videoCall && $user instanceof \App\Models\Patient && $clinic) {
            $upcomingApt = \Modules\Appointment\Models\Appointment::with(['doctor', 'branch', 'service', 'videoCall'])
                ->where('clinic_id', $clinic->id)
                ->where('patient_id', $user->id)
                ->where('consultation_type', 'video_call')
                ->whereIn('status', ['confirmed', 'pending', 'rescheduled'])
                ->where('appointment_date', '>=', \App\Support\DayValue::of(now()->toDateString()))
                ->orderBy('appointment_date', 'asc')
                ->orderBy('start_time', 'asc')
                ->first();
        }

        $upcomingData = null;
        if ($upcomingApt) {
            $aptDate = \Carbon\Carbon::parse($upcomingApt->appointment_date);
            $dayName = $aptDate->locale(app()->getLocale())->translatedFormat('l d F Y');
            $rawTime = $upcomingApt->start_time;
            $timeDisplay = $rawTime
                ? str_replace(['AM', 'PM'], [__('mobile.backend.common.am'), __('mobile.backend.common.pm')], date('h:i A', strtotime($rawTime)))
                : __('mobile.backend.telehealth.scheduled_time_fallback');
            $isToday = $aptDate->isToday();

            $upcomingVideo = $upcomingApt->videoCall;
            if ($upcomingApt->status === 'confirmed' && ! $upcomingVideo) {
                try {
                    $upcomingVideo = app(\Modules\VideoCall\Services\VideoCallBookingService::class)->createForAppointment($upcomingApt);
                } catch (\Throwable) {
                }
            }

            $isReady = $upcomingApt->status === 'confirmed' && $isToday && (bool) $upcomingVideo
                // The room opens an hour before the consultation.
                && now()->gte(app(\Modules\Appointment\Services\AppointmentService::class)->videoRoomOpensAt($upcomingApt) ?? now());

            // If appointment is today and confirmed/ready, enter video room lobby directly
            if ($isReady && $upcomingVideo) {
                $videoCall = $upcomingVideo;
            }

            $upcomingData = [
                'id' => $upcomingApt->id,
                'booking_code' => $upcomingApt->booking_code,
                'doctor_name' => $upcomingApt->doctor?->localized('name') ?? $this->resolveDoctorName($clinic),
                'doctor_avatar' => $upcomingApt->doctor?->avatar_url ?? asset('images/default-doctor.svg'),
                'specialty' => $upcomingApt->doctor?->localized('title') ?: ($clinic?->specialty?->localized('name') ?? __('mobile.backend.common.specialized_consultations_fallback')),
                'date' => $dayName,
                'time' => $timeDisplay,
                'status' => $upcomingApt->status,
                'is_ready' => $isReady,
                'room_id' => $upcomingVideo?->room_id,
            ];
        }

        $access = $videoCall && $user
            ? app(VideoCallAuthorizationService::class)->resolve(
                $videoCall,
                $user,
                (int) ($user->clinic_id ?? $videoCall->clinic_id)
            )
            : null;

        $doctorName = $this->resolveDoctorName($clinic);
        $specialty = $clinic?->specialty?->localized('name') ?? __('mobile.backend.common.specialized_consultations_fallback');
        $patientName = $user?->name ?? __('mobile.backend.common.patient');

        // A neutral room with no confirmed call must not present a clinic's
        // owner as if a consultation had been established. Use the generic
        // label until an authorized appointment supplies the real doctor.
        if (! $videoCall && ! $upcomingData && (! $clinic || ! $videoFeatureEnabled)) {
            $doctorName = __('mobile.backend.common.clinic_doctor_fallback');
            $specialty = __('mobile.backend.common.specialized_consultations_fallback');
        }

        if ($videoCall && $access) {
            $doctorName = $videoCall->doctor?->localized('name')
                ?? $videoCall->clinicStaff?->localized('name')
                ?? $videoCall->clinicStaff?->user?->name
                ?? $doctorName;
            $patientName = $videoCall->patient_name
                ?? $videoCall->patient?->name
                ?? $patientName;
            $specialty = $videoCall->doctor?->localized('title')
                ?? $videoCall->clinicStaff?->localized('title')
                ?? $videoCall->clinicStaff?->job_title
                ?? $specialty;

            return [
                'authorized' => true,
                'access_denied' => false,
                'call_id' => $videoCall->id,
                'room_id' => $videoCall->room_id,
                'doctor_name' => $doctorName,
                'patient_name' => $patientName,
                'session_id' => 'VCON-'.$videoCall->id,
                'specialty' => $specialty,
                'duration' => $this->videoDurationLabel((int) ($videoCall->clinic_id ?? $clinic?->id ?? 0)),
                'status' => __('mobile.backend.telehealth.video_room_ready'),
                'doctor_avatar' => $videoCall->doctor?->avatar_url ?? asset('images/default-doctor.svg'),
                'patient_avatar' => asset('images/default-avatar.svg'),
                'user_role' => $access['role'] ?? 'patient',
                'offer_creator' => $access['offer_creator'] ?? false,
                'call_status' => $videoCall->call_status,
                // When the consultation time is up, and what then (the clinic's online setting).
                'scheduled_end_at' => $this->videoCallScheduledEnd($videoCall)?->toIso8601String(),
                ...$this->videoCallOvertime($videoCall),
                'bootstrap_url' => url('/api/v1/video-calls/bootstrap?room_id='.rawurlencode((string) $videoCall->room_id)),
                'video_feature_enabled' => $videoFeatureEnabled,
            ];
        }

        return [
            'authorized' => false,
            'access_denied' => true,
            'call_id' => null,
            'room_id' => null,
            'doctor_name' => $doctorName,
            'patient_name' => null,
            'session_id' => null,
            'specialty' => $specialty,
            'duration' => null,
            'status' => __('mobile.backend.telehealth.no_linked_video_call'),
            'doctor_avatar' => asset('images/default-doctor.svg'),
            'patient_avatar' => asset('images/default-avatar.svg'),
            'user_role' => null,
            'offer_creator' => false,
            'call_status' => null,
            'bootstrap_url' => null,
            'has_upcoming' => (bool) $upcomingData,
            'upcoming_data' => $upcomingData,
            'video_feature_enabled' => $videoFeatureEnabled,
        ];
    }

    /**
     * Get Audio Consultation Data
     */
    public function getAudioConsultationData(): array
    {
        $data = $this->getVideoConsultationData(request()->query('room_id'));
        $data['audio_only'] = true;
        $data['status'] = ($data['authorized'] ?? false)
            ? __('mobile.backend.telehealth.audio_call_ready')
            : __('mobile.backend.telehealth.no_confirmed_audio_call');

        return $data;
    }

    /**
     * Get Doctor Q&A and FAQ Data
     */
    public function getDoctorQAData(): array
    {
        //        return [
        //            'doctor_name' => 'د. أحمد خليل',
        //            'specialty' => 'استشاري أمراض القلب والقسطرة التداخلية',
        //            'avatar' => 'https://images.unsplash.com/photo-1622253692010-333f2da6031d?w=400&auto=format&fit=crop&q=80',
        //            'badge' => 'موثق ومعتمد طبياً',
        //            'stats' => [
        //                'total_answers' => '1,420+',
        //                'patients_helped' => '18.5K',
        //                'avg_response' => 'أقل من ساعتين',
        //            ],
        //            'categories' => [
        //                ['id' => 'all', 'name' => 'الكل', 'icon' => 'apps', 'count' => 6],
        //                ['id' => 'bp', 'name' => 'ضغط الدم', 'icon' => 'vital_signs', 'count' => 2],
        //                ['id' => 'meds', 'name' => 'أدوية القلب', 'icon' => 'medication', 'count' => 2],
        //                ['id' => 'cath', 'name' => 'القسطرة والشرايين', 'icon' => 'cardiology', 'count' => 1],
        //                ['id' => 'diet', 'name' => 'التغذية والرياضة', 'icon' => 'nutrition', 'count' => 1],
        //            ],
        //            'faqs' => [
        //                [
        //                    'id' => 1,
        //                    'category_id' => 'bp',
        //                    'q' => 'هل نغزات الصدر تعني بالضرورة وجود مشكلة خطيرة في الشرايين التاجية؟',
        //                    'preview' => 'ليست كل نغزة تعني مشكلة بالشرايين التاجية...',
        //                    'a' => 'ليست كل نغزة بالصدر تعني مشكلة بالشرايين. أغلب النغزات العابرة والسطحية سببها تقلصات عضلية بجدار الصدر أو ارتداد حمضي مريئي أو توتر نفسي وعصبي. لكن يجب التوجه للطوارئ فوراً إذا كان الألم ضاغطاً كحجر على منتصف الصدر وممتداً للكتف الأيسر أو الفك ومصحوباً بتعرق بارد.',
        //                    'doctor_note' => 'أنصح بإجراء رسم قلب إلكتروني واختبار جهد إذا كان الألم يتكرر أثناء المشي أو صعود الدرج.',
        //                    'views' => '4.8K',
        //                    'likes' => 342,
        //                    'date' => 'منذ 3 أيام',
        //                    'tags' => ['آلام الصدر', 'الشرايين', 'رسم قلب'],
        //                ],
        //                [
        //                    'id' => 2,
        //                    'category_id' => 'bp',
        //                    'q' => 'ما هو الوقت الأنسب لتناول أدوية علاج ضغط الدم في اليوم؟',
        //                    'preview' => 'يُفضل عادة تناول أدوية الضغط في الصباح الباكر مع وجبة الإفطار...',
        //                    'a' => 'القاعدة العامة تفضل تناول أدوية الضغط صباحاً، لكن الدراسات الحديثة أثبتت أن المرضى الذين يعانون من ارتفاع الضغط الليلي (Nocturnal Hypertension) يستفيدون أكثر من تناول جرعة المساء قبل النوم لتقليل مخاطر الجلطات الصباحية.',
        //                    'doctor_note' => 'يجب الرجوع لجرعتك المحددة ومراقبة قياسات جهاز الضغط المنزلي أسبوعياً وتسجيلها بملفك.',
        //                    'views' => '3.6K',
        //                    'likes' => 289,
        //                    'date' => 'منذ أسبوع',
        //                    'tags' => ['أدوية الضغط', 'الجرعات', 'متابعة منزلية'],
        //                ],
        //                [
        //                    'id' => 3,
        //                    'category_id' => 'cath',
        //                    'q' => 'كم المدة اللازمة للراحة والتعافي بعد إجراء القسطرة التشخيصية؟',
        //                    'preview' => 'القسطرة من شريان اليد (الرسغ) تسمح بالعودة للمنزل في نفس اليوم...',
        //                    'a' => 'إذا كانت القسطرة عبر الشريان الكعبري بالرسغ (Radial)، فيمكن للمريض المشي مباشرة والخروج من المستشفى بعد 4-6 ساعات، والعودة للعمل المكتبي بعد 48 ساعة مع تجنب رفع أوزان ثقيلة باليد المعالجة لمدة 5 أيام.',
        //                    'doctor_note' => 'في حال حدوث أي تورم أو نزيف موضعي بمكان الشك يجب الضغط عليه والتواصل المباشر مع طوارئ العيادة.',
        //                    'views' => '6.2K',
        //                    'likes' => 512,
        //                    'date' => 'منذ أسبوعين',
        //                    'tags' => ['قسطرة قلبية', 'التعافي', 'تعليمات الخروج'],
        //                ],
        //                [
        //                    'id' => 4,
        //                    'category_id' => 'meds',
        //                    'q' => 'هل يمكن التوقف عن أدوية الكوليسترول (الستاتينات) عند انتظام التحليل؟',
        //                    'preview' => 'الجواب القاطع هو: لا يجب إيقافها دون مراجعة الطبيب المعالج...',
        //                    'a' => 'انتظام نسبة الكوليسترول بالدم هو نتيجة مباشرة لتناول الدواء وليس شفاءً نهائياً من القابلية لترسب الدهون. أدوية الستاتين تحمي بطانة الشرايين وتثبت اللويحات الدهنية لمنع حدوث الجلطات حتى مع ثبات الأرقام الطبيعية.',
        //                    'doctor_note' => 'إيقاف الدواء المفاجئ يسبب قفزة عكسية في مستويات الدهون الضارة (LDL).',
        //                    'views' => '5.1K',
        //                    'likes' => 420,
        //                    'date' => 'منذ شهر',
        //                    'tags' => ['كوليسترول', 'ستاتين', 'شرايين القلب'],
        //                ],
        //                [
        //                    'id' => 5,
        //                    'category_id' => 'meds',
        //                    'q' => 'ماذا أفعل إذا نسيت تناول جرعة مسيل الدم (مثل الأسبرين أو البلافيكس)؟',
        //                    'preview' => 'تناول الجرعة فور تذكرها، إلا إذا اقترب موعد الجرعة التالية...',
        //                    'a' => 'إذا تذكرت الجرعة في نفس اليوم فتناولها مباشرة. وإذا تذكرت في اليوم التالي أو قرب موعد الجرعة التالية، خذ جرعتك العادية فقط ولا تضاعف الجرعة مطلقاً لتجنب مخاطر النزيف الحاد.',
        //                    'doctor_note' => 'استخدم منبه الأدوية المدمج في تطبيق العيادة لجدولة التنبيهات الدقيقة.',
        //                    'views' => '2.9K',
        //                    'likes' => 198,
        //                    'date' => 'منذ شهر',
        //                    'tags' => ['مسيلات الدم', 'الجرعات المنسية', 'إرشادات دوائية'],
        //                ],
        //                [
        //                    'id' => 6,
        //                    'category_id' => 'diet',
        //                    'q' => 'ما هي كمية الملح المسموح بها يومياً لمريض قصور عضلة القلب وضغط الدم؟',
        //                    'preview' => 'الحد الأقصى الموصى به عالمياً هو أقل من ملعقة شاي صغيرة يومياً...',
        //                    'a' => 'الكمية المثالية هي أقل من 1500 إلى 2000 ملغ من الصوديوم (حوالي نصف إلى ثلثي ملعقة صغيرة من ملح الطعام موزعة على وجبات اليوم بالكامل). انتبه للأملاح الخفية في الصلصات والأجبان والمأكولات المصنعة.',
        //                    'doctor_note' => 'استبدل الملح بالليمون والبهارات والأعشاب الطبيعية مثل الزعتر والريحان لتعزيز النكهة دون ضرر.',
        //                    'views' => '4.1K',
        //                    'likes' => 376,
        //                    'date' => 'منذ شهرين',
        //                    'tags' => ['تغذية صحية', 'أملاح الطعام', 'قصور القلب'],
        //                ],
        //            ],
        //        ];

        $user = auth('patient')->user() ?? auth()->user();
        if (! $user) {
            $user = app(\App\Services\Mobile\MobileBrowserSession::class)->resolvePatient(request());
        }
        $patientId = ($user instanceof \App\Models\Patient || $user instanceof \Modules\Patient\Models\Patient) ? (int) $user->id : null;
        $clinic = $this->resolveClinic();

        return app(\Modules\Patient\Services\PatientQaService::class)->getOverview($patientId, null, $clinic?->id);

    }

    /**
     * Get Telehealth Pre-Call Check Data
     */
    public function getPreCallCheckData(?string $roomId = null, string $callType = 'video'): array
    {
        $clinic = $this->resolveClinic();
        $doctorName = $this->resolveDoctorName($clinic);
        $appointmentTime = null;

        $videoConsultData = $this->getVideoConsultationData($roomId);
        if (! empty($videoConsultData['doctor_name']) && $videoConsultData['doctor_name'] !== __('mobile.backend.common.clinic_doctor_fallback')) {
            $doctorName = $videoConsultData['doctor_name'];
        }

        $resolvedRoomId = $videoConsultData['room_id'] ?? $roomId;
        if (! empty($videoConsultData['upcoming_appointment']['date']) && ! empty($videoConsultData['upcoming_appointment']['time'])) {
            $appointmentTime = $videoConsultData['upcoming_appointment']['date'] . ' ' . $videoConsultData['upcoming_appointment']['time'];
        }

        $isDoctor = auth('staff')->check();

        if ($resolvedRoomId) {
            $videoCallUrl = route('mobile.telehealth.video-call', ['roomId' => $resolvedRoomId]);
            $audioCallUrl = $isDoctor
                ? route('mobile.doctor-admin.telehealth.audio-call', ['room_id' => $resolvedRoomId])
                : route('mobile.telehealth.audio-call', ['room_id' => $resolvedRoomId]);
        } else {
            $videoCallUrl = $isDoctor
                ? route('mobile.doctor-admin.video-calls')
                : route('mobile.telehealth.video-call');
            $audioCallUrl = $isDoctor
                ? route('mobile.doctor-admin.telehealth.audio-call')
                : route('mobile.telehealth.audio-call');
        }

        return [
            'doctor_name' => $doctorName,
            'appointment_time' => $appointmentTime,
            'room_id' => $resolvedRoomId,
            'video_call_url' => $videoCallUrl,
            'audio_call_url' => $audioCallUrl,
            'call_type' => $callType,
            'checklist' => [
                ['name' => __('mobile.backend.telehealth.check_camera'), 'status' => __('mobile.backend.telehealth.status_unchecked'), 'icon' => 'videocam', 'ok' => false],
                ['name' => __('mobile.backend.telehealth.check_mic'), 'status' => __('mobile.backend.telehealth.status_unchecked'), 'icon' => 'mic', 'ok' => false],
                ['name' => __('mobile.backend.telehealth.check_internet'), 'status' => __('mobile.backend.telehealth.status_unchecked'), 'icon' => 'wifi', 'ok' => false],
                ['name' => __('mobile.backend.telehealth.check_lighting'), 'status' => __('mobile.backend.telehealth.status_guideline'), 'icon' => 'wb_sunny', 'ok' => false],
            ],
        ];
    }
}
