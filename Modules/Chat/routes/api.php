<?php

use Illuminate\Support\Facades\Route;
use Modules\Chat\Http\Controllers\ChatController;

Route::middleware(['auth:sanctum', 'ensure.clinic.token', 'clinic.feature:medical-chat'])->group(function () {
    // Both patients and staff: start or retrieve a conversation.
    // Staff must provide patient_id; controller enforces manage_chat for ClinicStaff.
    Route::post('/v1/chat/conversations', [ChatController::class, 'start']);

    // Both: list conversations (patients see their own, staff with manage_chat see all).
    // Controller enforces manage_chat permission for ClinicStaff internally.
    Route::get('/v1/chat/conversations',                                                 [ChatController::class, 'conversations']);
    Route::get('/v1/chat/conversations/{id}/messages',                                   [ChatController::class, 'messages']);
    Route::get('/v1/chat/conversations/{id}/messages/{messageId}/attachment',            [ChatController::class, 'downloadAttachment'])->middleware('medical.access:download,chat_attachment');
    Route::post('/v1/chat/conversations/{id}/messages/{messageId}/confirm-download',     [ChatController::class, 'confirmAttachmentDownload']);
    Route::post('/v1/chat/conversations/{id}/messages/{messageId}/save-medical',         [ChatController::class, 'saveAttachmentToMedicalRecord']);
    Route::post('/v1/chat/conversations/{id}/messages',                                  [ChatController::class, 'send']);
    Route::post('/v1/chat/conversations/{id}/read',                                      [ChatController::class, 'markRead']);
});
