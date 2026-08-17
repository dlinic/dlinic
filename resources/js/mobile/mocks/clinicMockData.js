/**
 * ==============================================================================
 * 📦 clinicMockData.js — بيانات تجريبية تحاكي استجابة الـ API الحقيقي 100%
 * ==============================================================================
 * 
 * 💡 شرح تعليمي:
 * هذه البيانات مبنية على معايير عقد الـ REST API v1 الموثق في:
 * ARCHITECTURE_AND_API_CONTRACT.md
 * تتيح لنا تجربة كافة الشاشات والـ State Transitions بدون الحاجة لانتظار الـ Backend.
 */

export const mockClinicConfig = {
    data: {
        clinic: {
            id: 1,
            name: "عيادة د. أحمد",
            doctor_name: "د. أحمد خليل",
            title: "استشاري أمراض القلب والأوعية الدموية - القصر العيني",
            avatar_url: "/images/doctor_avatar.png",
            rating: 4.9,
            reviews_count: 142,
            experience_years: 15
        },
        branding: {
            primary_color: "#0050CB",
            secondary_color: "#D9E3F3",
            accent_color: "#1A8A3B"
        },
        features: {
            booking: true,
            chat: true,
            video_calls: true,
            online_payments: true,
            waitlist: true,
            clinic_videos: true
        }
    }
};

export const mockPatientHomeData = {
    data: {
        patient: {
            id: 8472,
            name: "محمد عبد الله",
            health_status_summary: "حالتك الصحية مستقرة. موعدك القادم بعد 3 أيام."
        },
        upcoming_appointment: {
            id: "BK-9482",
            type: "استشارة طب عام ومتابعة",
            doctor: "د. أحمد خليل",
            status: "confirmed", // confirmed, pending, completed
            status_text: "مؤكد",
            date: "2026-10-19",
            date_formatted: "الخميس 19 أكتوبر",
            time: "10:30 صباحاً",
            branch: "الفرع الرئيسي - المعادي",
            location_type: "كشف حضوري بالعيادة"
        },
        quick_stats: {
            previous_visits_count: 4,
            active_prescriptions_count: 2
        }
    }
};

export const mockBranches = {
    data: [
        {
            id: 1,
            name: "الفرع الرئيسي - المعادي",
            address: "24 شارع النصر، أمام جراند مول، المعادي، القاهرة",
            phone: "01012345678",
            is_active: true,
            working_days_text: "السبت إلى الخميس: 4م - 9م",
            map_url: "https://maps.google.com"
        },
        {
            id: 2,
            name: "فرع التجمع الخامس",
            address: "ميديكال بارك بريمير، عيادة 204، التجمع الخامس",
            phone: "01098765432",
            is_active: true,
            working_days_text: "الأحد والثلاثاء: 10ص - 2ظ",
            map_url: "https://maps.google.com"
        }
    ]
};

export const mockAvailableSlots = {
    data: {
        date: "2026-10-19",
        branch_id: 1,
        slots: [
            { id: "slot_1", time: "09:00 ص", is_available: true },
            { id: "slot_2", time: "09:30 ص", is_available: true },
            { id: "slot_3", time: "10:00 ص", is_available: false },
            { id: "slot_4", time: "10:30 ص", is_available: true },
            { id: "slot_5", time: "11:00 ص", is_available: true },
            { id: "slot_6", time: "04:00 م", is_available: true },
            { id: "slot_7", time: "04:30 م", is_available: true },
            { id: "slot_8", time: "05:00 م", is_available: false },
            { id: "slot_9", time: "05:30 م", is_available: true },
            { id: "slot_10", time: "06:00 م", is_available: true },
        ]
    }
};
