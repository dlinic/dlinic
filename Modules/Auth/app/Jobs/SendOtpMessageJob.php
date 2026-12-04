<?php

declare(strict_types=1);

namespace Modules\Auth\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Modules\Auth\Services\OtpSenderService;

/**
 * Deliver an OTP message asynchronously.
 *
 * Password-reset responses must not vary with external SMS/WhatsApp provider
 * latency: a registered phone would otherwise take hundreds of milliseconds
 * longer than an unknown phone, leaking account existence by timing.
 */
class SendOtpMessageJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    /** @var list<int> */
    public array $backoff = [10, 60];

    public function __construct(
        public string $phone,
        public string $otpCode,
        public string $channel = 'sms'
    ) {}

    public function handle(OtpSenderService $sender): void
    {
        $sender->send($this->phone, $this->otpCode, $this->channel);
    }
}
