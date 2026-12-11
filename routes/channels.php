<?php

use App\Models\ChatConversation;
use App\Models\ClinicStaff;
use App\Models\Patient;
use App\Models\User;
use Illuminate\Support\Facades\Broadcast;
use Modules\VideoCall\Services\VideoCallAuthorizationService;

/*
|--------------------------------------------------------------------------
| Broadcast Channels
|--------------------------------------------------------------------------
*/

// Super Admin notification channel: restricted to active platform Super Admins only.
Broadcast::channel('App.Models.User.{id}', function ($user, $id) {
    return $user instanceof User
        && $user->isSuperAdmin()
        && ! $user->is_suspended
        && (int) $user->id === (int) $id;
});

// -------------------------------------------------------------------------
// Chat: Per-Conversation Channel
// -------------------------------------------------------------------------
// Channel: private-chat.{conversationId}
//
// Authorized if:
//   - Patient: owns this conversation (patient_id matches)
//   - ClinicStaff: belongs to the clinic that owns this conversation
//                  AND has the manage_chat permission
//
Broadcast::channel('chat.{conversationId}', function ($user, int $conversationId) {
    // This request carries no clinic context, so the clinic filter would hide every
    // conversation and refuse everyone. The checks below tie the user to it explicitly.
    $conversation = ChatConversation::withoutGlobalScope(\App\Scopes\TenantScope::class)->find($conversationId);

    if (! $conversation) {
        return false;
    }

    if ($user instanceof \Modules\Patient\Models\Patient) {
        if ((int) $conversation->patient_id === (int) $user->id) {
            return true;
        }

        // The same person signed in through another clinic's file (one account, many clinics).
        $owner = \Modules\Patient\Models\Patient::withoutGlobalScope(\App\Scopes\TenantScope::class)
            ->find($conversation->patient_id);

        return $owner && $user->global_profile_id
            && (int) $owner->global_profile_id === (int) $user->global_profile_id;
    }

    if ($user instanceof \Modules\Clinic\Models\ClinicStaff) {
        return (int) $conversation->clinic_id === (int) $user->clinic_id
            && $user->hasPermission('manage_chat');
    }

    return false;
});

// -------------------------------------------------------------------------
// Chat: Clinic-Wide Inbox Channel
// -------------------------------------------------------------------------
// Channel: private-clinic.{clinicId}.inbox
//
// Used to push real-time inbox updates (new conversations, unread badge)
// to all staff currently viewing the inbox screen.
//
// Only ClinicStaff belonging to that clinic with manage_chat can subscribe.
//
Broadcast::channel('clinic.{clinicId}.inbox', function ($user, int $clinicId) {
    if (! $user instanceof \Modules\Clinic\Models\ClinicStaff) {
        return false;
    }

    return (int) $user->clinic_id === $clinicId
        && $user->hasPermission('manage_chat');
});

// -------------------------------------------------------------------------
// Telehealth WebRTC: In-App Video Call Signaling Channel
// -------------------------------------------------------------------------
// Channel: presence-video-call.{roomId}
//
// Authorized if:
//   - Patient: belongs to this video call
//   - Doctor / ClinicStaff: belongs to the clinic and has join_video_calls permission
//
Broadcast::channel('video-call.{roomId}', function ($user, string $roomId) {
    $videoCall = \Modules\VideoCall\Models\VideoCall::where('room_id', $roomId)->first();
    if (! $videoCall) {
        return false;
    }

    $actingUser = $user;
    if ($user instanceof Patient && request()->header('X-Clinic-ID') && $user->global_profile_id) {
        $actingUser = Patient::withoutGlobalScope(\App\Scopes\TenantScope::class)
            ->where('global_profile_id', $user->global_profile_id)
            ->where('clinic_id', (int) request()->header('X-Clinic-ID'))
            ->first() ?: $user;
    }

    $clinicId = (int) (request()->header('X-Clinic-ID') ?: ($actingUser->clinic_id ?? 0));
    $access = app(VideoCallAuthorizationService::class)
        ->resolve($videoCall, $actingUser, $clinicId);

    if (! $access) {
        return false;
    }

    return [
        'id' => $actingUser->id,
        'name' => $actingUser->name,
        'role' => $access['role'],
    ];
});
