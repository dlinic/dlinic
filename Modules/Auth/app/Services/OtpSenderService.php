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
        $ttlMinutes = max(1, (int) config('auth.otp_ttl_minutes', 5));
        $message = "رمز التحقق الخاص بك لتسجيل الدخول إلى تطبيق العيادة هو: {$code}. الرمز صالح لمدة {$ttlMinutes} دقائق.";

        return $this->sendMessage($phone, $message, $channel);
    }

    /**
     * Send a one-time temporary password to a newly provisioned or reset doctor account.
     */
    public function sendTemporaryPassword(
        string $phone,
        string $clinicName,
        string $doctorName,
        string $temporaryPassword,
        string $channel = 'sms'
    ): bool {
        $message = "مرحباً د. {$doctorName}، تم إنشاء/تحديث حسابك لإدارة عيادة ({$clinicName}). "
            . "كلمة المرور المؤقتة للدخول الأول هي: {$temporaryPassword} — "
            . "يرجى تغييرها فوراً عند أول تسجيل دخول.";

        return $this->sendMessage($phone, $message, $channel);
    }

    /**
     * Send a plain text notification message via WhatsApp or SMS.
     */
    public function sendMessage(string $phone, string $message, string $channel = 'whatsapp'): bool
    {
        // 1. Anti-Spam Gate: Check if the phone is blacklisted
        if (\Illuminate\Support\Facades\Schema::hasTable('blocked_phones') && \Modules\Auth\Models\BlockedPhone::isBlocked($phone)) {
            Log::warning('Message dispatch blocked due to spam/blacklist policy.', ['phone' => $phone]);

            return false;
        }

        if (app()->environment('testing')
            && ! config('services.ultramsg.token')
            && ! config('services.twilio.auth_token')) {
            return true;
        }

        // Local/testing may use a fixed OTP code; never call a real provider in that case.
        if (in_array(app()->environment(), ['local', 'testing'], true)
            && trim((string) config('auth.otp_test_code', '')) !== '') {
            return true;
        }

        try {
            if ($channel === 'whatsapp') {
                return $this->sendViaWhatsApp($phone, $message);
            }

            return $this->sendViaSMS($phone, $message);
        } catch (\Throwable $e) {
            Log::error('Messaging provider request failed.', ['channel' => $channel]);

            return false;
        }
    }

    /**
     * Dispatch WhatsApp message using Ultramsg API.
     */
    protected function sendViaWhatsApp(string $phone, string $message): bool
    {
        $instanceId = config('services.ultramsg.instance_id');
        $token = config('services.ultramsg.token');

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
        $sid = config('services.twilio.sid');
        $authToken = config('services.twilio.auth_token');
        $from = config('services.twilio.from_number');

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
