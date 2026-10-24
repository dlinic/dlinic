<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Services\Payment\PaymobService;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class PaymobServiceSafetyTest extends TestCase
{
    public function test_missing_credentials_fail_closed_without_network_requests(): void
    {
        Http::preventStrayRequests();
        config([
            'services.paymob.api_key' => '',
            'services.paymob.integration_id' => '',
            'services.paymob.iframe_id' => '',
            'services.paymob.hmac_secret' => '',
        ]);

        $service = new PaymobService;

        $this->assertNull($service->authenticate());
        $this->assertNull($service->createOrder('', 100.0, 'order-1'));
        $this->assertSame('', $service->getPaymentKey('', 0, 100.0, []));
        $this->assertFalse($service->verifyHmac([], ''));
    }
}
