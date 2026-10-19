<?php

use App\Models\ChatConversation;
use App\Models\ClinicStaff;
use App\Models\Patient;
use Illuminate\Support\Facades\Broadcast;
use Modules\VideoCall\Services\VideoCallAuthorizationService;

/*
|--------------------------------------------------------------------------
| Broadcast Channels
|--------------------------------------------------------------------------
*/

// Default Laravel user channel
Broadcast::channel('App.Models.User.{id}', function ($user, $id) {
    return (int) $user->id === (int) $id;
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
    $conversation = ChatConversation::find($conversationId);

    if (! $conversation) {
        return false;
    }

    if ($user instanceof Patient) {
        return (int) $conversation->patient_id === (int) $user->id;
    }

    if ($user instanceof ClinicStaff) {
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
    if (! $user instanceof ClinicStaff) {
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
