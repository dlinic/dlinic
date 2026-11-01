<?php

use Illuminate\Support\Facades\Route;
use Modules\Chat\Http\Controllers\ChatController;

Route::middleware(['auth:sanctum', 'ensure.clinic.token'])->group(function () {
    // Patient: start or retrieve their conversation with the clinic
    // Staff: start or retrieve a conversation with a specific patient (requires patient_id)
    Route::post('/v1/chat/conversations', [ChatController::class, 'start']);

    // Patient: see their own conversations
    // Staff (manage_chat): see all clinic conversations
    Route::get('/v1/chat/conversations', [ChatController::class, 'conversations']);

    // Both: open a conversation and read its messages (also marks incoming as read)
    Route::get('/v1/chat/conversations/{id}/messages', [ChatController::class, 'messages']);
    Route::get('/v1/chat/conversations/{id}/messages/{messageId}/attachment', [ChatController::class, 'downloadAttachment']);

    // Both: send a message in a conversation
    Route::post('/v1/chat/conversations/{id}/messages', [ChatController::class, 'send']);

    // Both: explicitly mark all messages as read (e.g. when app comes to foreground)
    Route::post('/v1/chat/conversations/{id}/read', [ChatController::class, 'markRead']);
});
