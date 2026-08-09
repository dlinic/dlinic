<?php

namespace App\Services;

use Illuminate\Support\Facades\Log;

class OtpSenderService
{
    /**
     * Send OTP message to a phone number.
     *
     * @param string $phone
     * @param string $code
     * @param string $channel
     * @return bool
     */
    public function send(string $phone, string $code, string $channel = 'whatsapp'): bool
    {
        $message = "رمز التحقق الخاص بك لعيادتنا هو: {$code}. صالح لمدة 10 دقائق.";
        
        // Log the message to Laravel log for local testing
        Log::info("OTP Sent to {$phone} via {$channel}: {$message}");

        // In a real environment, you would integrate WhatsApp API (e.g., Twilio, UltraMsg) or SMS API here.
        return true;
    }
}
