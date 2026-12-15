<?php

namespace Tests\Feature;

use App\Support\RangedFileResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class RangedFileResponseTest extends TestCase
{
    public function test_a_range_request_gets_only_those_bytes(): void
    {
        Storage::fake('chat_test');
        Storage::disk('chat_test')->put('voice.ogg', '0123456789');
        config(['filesystems.disks.chat_test.driver' => 'local']);

        $request = Request::create('/x', 'GET', server: ['HTTP_RANGE' => 'bytes=2-5']);
        $response = RangedFileResponse::make($request, 'chat_test', 'voice.ogg', 'voice.ogg', ['Content-Type' => 'audio/ogg'], 'inline');

        $this->assertSame(206, $response->getStatusCode());
        $this->assertSame('bytes 2-5/10', $response->headers->get('Content-Range'));
        ob_start();
        $response->sendContent();
        $this->assertSame('2345', ob_get_clean());
    }

    public function test_without_a_range_the_whole_file_is_sent_and_ranges_are_advertised(): void
    {
        Storage::fake('chat_test');
        Storage::disk('chat_test')->put('voice.ogg', '0123456789');

        $response = RangedFileResponse::make(Request::create('/x'), 'chat_test', 'voice.ogg', 'voice.ogg', ['Content-Type' => 'audio/ogg'], 'inline');

        $this->assertSame(200, $response->getStatusCode());
        $this->assertSame('bytes', $response->headers->get('Accept-Ranges'));
    }

    public function test_a_range_past_the_end_is_refused(): void
    {
        Storage::fake('chat_test');
        Storage::disk('chat_test')->put('voice.ogg', '0123456789');
        config(['filesystems.disks.chat_test.driver' => 'local']);

        $request = Request::create('/x', 'GET', server: ['HTTP_RANGE' => 'bytes=50-60']);
        $this->assertSame(416, RangedFileResponse::make($request, 'chat_test', 'voice.ogg', 'v.ogg', [], 'inline')->getStatusCode());
    }
}
