<?php

namespace Modules\Auth\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class OtpSenderService
{
    /**
     * Send OTP code via WhatsApp or SMS based on configuration.
     */
    public function send(string $phone, string $code, string $channel = 'whatsapp'): bool
    {
        // 1. Anti-Spam Gate: Check if the phone is blacklisted
        if (\Illuminate\Support\Facades\Schema::hasTable('blocked_phones') && \Modules\Auth\Models\BlockedPhone::isBlocked($phone)) {
            Log::warning('OTP dispatch blocked due to spam/blacklist policy.', ['phone' => $phone]);

            return false;
        }

        $ttlMinutes = max(1, (int) config('auth.otp_ttl_minutes', 5));
        $message = "رمز التحقق الخاص بك لتسجيل الدخول إلى تطبيق العيادة هو: {$code}. الرمز صالح لمدة {$ttlMinutes} دقائق.";

        if (app()->environment('testing') && ! env('ULTRAMSG_TOKEN') && ! env('TWILIO_AUTH_TOKEN')) {
            return true;
        }

        try {
            if ($channel === 'whatsapp') {
                return $this->sendViaWhatsApp($phone, $message);
            } else {
                return $this->sendViaSMS($phone, $message);
            }
        } catch (\Throwable $e) {
            Log::error('OTP provider request failed.', ['channel' => $channel]);

            return false;
        }
    }

    /**
     * Dispatch WhatsApp message using Ultramsg API.
     */
    protected function sendViaWhatsApp(string $phone, string $message): bool
    {
        $instanceId = env('ULTRAMSG_INSTANCE_ID');
        $token = env('ULTRAMSG_TOKEN');

        if (! $instanceId || ! $token) {
            Log::error('OTP provider credentials are missing.', ['channel' => 'whatsapp']);

            return false;
        }

        $response = Http::timeout(10)->connectTimeout(3)->post("https://api.ultramsg.com/{$instanceId}/messages/chat", [
            'token' => $token,
            'to' => $phone,
            'body' => $message,
            'priority' => 10,
        ]);

        return $response->successful();
    }

    /**
     * Dispatch SMS message using Twilio SMS API.
     */
    protected function sendViaSMS(string $phone, string $message): bool
    {
        $sid = env('TWILIO_SID');
        $authToken = env('TWILIO_AUTH_TOKEN');
        $from = env('TWILIO_FROM_NUMBER');

        if (! $sid || ! $authToken || ! $from) {
            Log::error('OTP provider credentials are missing.', ['channel' => 'sms']);

            return false;
        }

        $response = Http::withBasicAuth($sid, $authToken)
            ->timeout(10)
            ->connectTimeout(3)
            ->post("https://api.twilio.com/2010-04-01/Accounts/{$sid}/Messages.json", [
                'To' => $phone,
                'From' => $from,
                'Body' => $message,
            ]);

        return $response->successful();
    }
}
