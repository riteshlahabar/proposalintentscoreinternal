<?php

namespace Tests\Feature\Api;

use App\Models\SmartLink\Prospect;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

abstract class PrivateApiTestCase extends TestCase
{
    use RefreshDatabase;

    protected const TOKEN = 'test-token';

    protected const SESSION_A = '3f0c9a52-7b1e-4c55-9a35-0d8f1f6f2b11';

    protected const SESSION_B = '3f0c9a52-7b1e-4c55-9a35-0d8f1f6f2b12';

    protected const VISITOR = '3f0c9a52-7b1e-4c55-9a35-0d8f1f6f2b99';

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        Storage::fake('local');
        Http::preventStrayRequests();
        config(['services.private_api.token_hash' => hash('sha256', self::TOKEN)]);
        // A Wednesday morning, before the first booking slot.
        Carbon::setTestNow(Carbon::parse('2026-12-23 09:00', 'Asia/Kolkata'));
    }

    protected function payload(array $extra = []): array
    {
        return $extra + [
            'external_id' => 'lead-1', 'business_name' => 'Bark & Bath', 'contact_name' => 'Asha', 'email' => 'asha@example.com',
            'phone' => '919876543210', 'city' => 'Pune', 'state' => 'Maharashtra', 'pincode' => '411001',
            'opportunity' => 'Rank higher', 'answers' => ['offer' => 'Dog grooming', 'goal' => 'More calls'],
            'essentials_price' => 15500, 'plus_price' => 125000,
            'html_page' => '<!DOCTYPE html><html><body><h1>Demo one</h1></body></html>',
        ];
    }

    protected function publish(array $extra = []): TestResponse
    {
        return $this->withToken(self::TOKEN)->postJson('/api/v1/proposals', $this->payload($extra));
    }

    protected function api(string $path): TestResponse
    {
        return $this->withToken(self::TOKEN)->getJson('/api/v1/'.$path);
    }

    /** One event sent by the client's browser. */
    protected function track(Prospect $prospect, string $type, array $extra = []): void
    {
        $this->postJson('/'.$prospect->smartLink->id.'/track', $extra + [
            'session_id' => self::SESSION_A, 'visitor_id' => self::VISITOR, 'event_type' => $type,
        ])->assertOk();
    }

    protected function book(Prospect $prospect, string $time = '2:30 PM'): void
    {
        $this->postJson('/'.$prospect->smartLink->id.'/book', [
            'name' => 'Asha Patil', 'whatsapp' => '919876543210', 'date' => '2026-12-24', 'time' => $time,
        ])->assertCreated();
    }

    protected function proposal(string $externalId = 'lead-1'): Prospect
    {
        return Prospect::where('external_id', $externalId)->firstOrFail();
    }
}
