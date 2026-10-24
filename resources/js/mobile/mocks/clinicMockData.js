/**
 * ==============================================================================
 * 📦 clinicMockData.js — Offline Fixtures & API Fallback Data
 * ==============================================================================
 *
 * This file contains offline mock datasets strictly conforming to the RESTful API
 * contract v1. They are used by `apiService.js` as fallback data whenever a live
 * backend endpoint is not yet deployed or is temporarily unreachable.
 */

/**
 * Mock Clinic Configuration & Feature Flags
 * Simulates response from `GET /api/v1/clinic-app/config`
 */
export const mockClinicConfig = {
    data: {
        // Clinic branding & identity metadata
        clinic: {
            id: 1,
            name: "مجمع الأمل الطبي للأطفال",
            doctor_name: "د. سارة أحمد حسن",
            title: "استشاري أول طب الأطفال وحديثي الولادة",
            avatar_url: "/images/doctors/dr_sara_portrait.png",
            rating: 4.9,
            reviews_count: 142,
            experience_years: 15
        },
        // White-label dynamic theme colors (Dlinic Official System)
        branding: {
            primary_color: "#0875D1",   // Official Dlinic Brand Blue
            secondary_color: "#E2E8F0", // Standard Neutral Gray Border
            accent_color: "#00A6B5"     // Official Dlinic Teal Accent
        },
        // Active feature flags for the client application
        features: {
            booking: true,              // Enable appointment booking module
            chat: true,                 // Enable direct doctor chat
            video_calls: true,          // Enable telehealth video consultation
            online_payments: true,      // Enable online payments gateway
            waitlist: true,             // Enable smart waitlist notifications
            clinic_videos: true         // Enable video reels section
        }
    }
};

/**
 * Mock Patient Home Dashboard Feed
 * Simulates response from `GET /api/v1/patient/home`
 */
export const mockPatientHomeData = {
    data: {
        // Authenticated patient summary
        patient: {
            id: 8472,
            name: "محمد عبد الله",
            health_status_summary: "حالتك الصحية مستقرة. موعدك القادم بعد 3 أيام."
        },
        // Next upcoming appointment spotlight
        upcoming_appointment: {
            id: "BK-9482",
            type: "استشارة طب عام ومتابعة",
            doctor: "د. سارة أحمد حسن",
            status: "confirmed", // Allowed values: 'confirmed', 'pending', 'completed'
            status_text: "مؤكد",
            date: "2026-10-19",
            date_formatted: "الخميس 19 أكتوبر",
            time: "10:30 صباحاً",
            branch: "الفرع الرئيسي - المعادي",
            location_type: "كشف حضوري بالعيادة"
        },
        // Quick summary stats
        quick_stats: {
            previous_visits_count: 4,     // Total prior consultations
            active_prescriptions_count: 2 // Currently active medical prescriptions
        }
    }
};

/**
 * Mock Clinic Branches List
 * Simulates response from `GET /api/v1/branches`
 */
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

/**
 * Mock Available Booking Slots for Calendar
 * Simulates response from `GET /api/v1/appointments/slots`
 */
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
