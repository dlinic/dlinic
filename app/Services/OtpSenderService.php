<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class OtpSenderService
{
    /**
     * Send OTP code via WhatsApp or SMS based on configuration.
     *
     * @param string $phone
     * @param string $code
     * @param string $channel
     * @return bool
     */
    public function send(string $phone, string $code, string $channel = 'whatsapp'): bool
    {
        $message = "رمز التحقق الخاص بك لتسجيل الدخول إلى تطبيق العيادة هو: {$code}. الرمز صالح لمدة 10 دقائق.";

        // Local development/testing fallback
        if (config('app.env') === 'local' && !env('ULTRAMSG_TOKEN') && !env('TWILIO_AUTH_TOKEN')) {
            Log::info("=== [OTP SIMULATION LOG] ===");
            Log::info("To: {$phone} via {$channel}");
            Log::info("Code: {$code}");
            Log::info("Message: {$message}");
            Log::info("============================");
            return true;
        }

        try {
            if ($channel === 'whatsapp') {
                return $this->sendViaWhatsApp($phone, $message);
            } else {
                return $this->sendViaSMS($phone, $message);
            }
        } catch (\Exception $e) {
            Log::error("Failed to send OTP via {$channel} to {$phone}: " . $e->getMessage());
            // Fallback to log in case of API failure
            Log::info("[OTP FALLBACK LOG due to error] Phone: {$phone}, Code: {$code}");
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

        if (!$instanceId || !$token) {
            Log::warning("Ultramsg credentials missing. Logged OTP: {$message}");
            return true;
        }

        $response = Http::post("https://api.ultramsg.com/{$instanceId}/messages/chat", [
            'token' => $token,
            'to' => $phone,
            'body' => $message,
            'priority' => 10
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

        if (!$sid || !$authToken || !$from) {
            Log::warning("Twilio credentials missing. Logged OTP: {$message}");
            return true;
        }

        $response = Http::withBasicAuth($sid, $authToken)
            ->post("https://api.twilio.com/2010-04-01/Accounts/{$sid}/Messages.json", [
                'To' => $phone,
                'From' => $from,
                'Body' => $message,
            ]);

        return $response->successful();
    }
}
