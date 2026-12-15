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
// Channel: private-clinic.{clinicId}.chat.{conversationId}
//
// Authorized if:
//   - Patient: owns this conversation (patient_id matches)
//   - ClinicStaff: belongs to the clinic that owns this conversation
//                  AND has the manage_chat permission
//
Broadcast::channel('clinic.{clinicId}.chat.{conversationId}', function ($user, int $clinicId, int $conversationId) {
    // The clinic is part of the channel name: with a database per clinic, conversation #5 of two
    // clinics are different chats. The user must belong to that clinic, and the conversation is
    // looked up in that clinic's own data.
    $isPatient = $user instanceof \Modules\Patient\Models\Patient;
    if (! $isPatient && (int) ($user->clinic_id ?? 0) !== $clinicId) {
        return false;
    }

    $find = fn (int $id) => ChatConversation::withoutGlobalScope(\App\Scopes\TenantScope::class)
        ->where('clinic_id', $clinicId)->find($id);
    try {
        $conversation = app(\App\Services\Tenancy\TenantManager::class)
            ->runForRequiredClinicReadOnly($clinicId, fn () => $find($conversationId));
    } catch (\Illuminate\Database\Eloquent\ModelNotFoundException) {
        return false; // no such clinic
    }

    if (! $conversation) {
        return false;
    }

    if ($isPatient) {
        if ((int) $user->clinic_id === $clinicId && (int) $conversation->patient_id === (int) $user->id) {
            return true;
        }

        // The same person signed in through another clinic's file (one account, many clinics).
        if (! $user->global_profile_id) {
            return false;
        }
        $owner = app(\App\Services\Tenancy\TenantManager::class)->runForRequiredClinicReadOnly($clinicId,
            fn () => \Modules\Patient\Models\Patient::withoutGlobalScope(\App\Scopes\TenantScope::class)
                ->where('clinic_id', $clinicId)->find($conversation->patient_id));

        return $owner && (int) $owner->global_profile_id === (int) $user->global_profile_id;
    }

    if ($user instanceof \Modules\Clinic\Models\ClinicStaff) {
        return $user->hasPermission('manage_chat');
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
    if ($user instanceof \Modules\Patient\Models\Patient && request()->header('X-Clinic-ID') && $user->global_profile_id) {
        $actingUser = \Modules\Patient\Models\Patient::withoutGlobalScope(\App\Scopes\TenantScope::class)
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
