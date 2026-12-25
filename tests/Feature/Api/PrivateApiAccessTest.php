<?php

namespace Tests\Feature\Api;

use App\Models\SmartLink\Prospect;
use App\Models\User;
use PHPUnit\Framework\Attributes\DataProvider;

class PrivateApiAccessTest extends PrivateApiTestCase
{
    public static function closedHashes(): array
    {
        return ['not set' => [null], 'empty' => [''], 'the token itself' => [self::TOKEN], 'hash of an empty token' => [hash('sha256', '')]];
    }

    #[DataProvider('closedHashes')]
    public function test_nothing_opens_until_a_hash_is_set(?string $hash): void
    {
        config(['services.private_api.token_hash' => $hash]);

        $this->publish()->assertUnauthorized();
        $this->withToken('')->getJson('/api/v1/events')->assertUnauthorized();
    }

    public function test_a_missing_or_wrong_token_is_refused_everywhere_even_when_signed_in(): void
    {
        $this->publish()->assertCreated();
        $this->flushHeaders();
        $this->actingAs(User::firstOrFail());

        foreach ([[], ['Authorization' => 'Bearer wrong'], ['Authorization' => 'Bearer '.hash('sha256', self::TOKEN)]] as $headers) {
            // No Accept header: the answer is JSON all the same.
            $this->post('/api/v1/proposals', $this->payload(), $headers)->assertUnauthorized()->assertJson(['message' => 'Invalid API token.']);
            $this->get('/api/v1/proposals/lead-1', $headers)->assertUnauthorized();
            $this->get('/api/v1/events', $headers)->assertUnauthorized();
        }

        $this->get('/api/v1/events?token='.self::TOKEN)->assertUnauthorized();
    }

    public function test_no_cookie_is_sent(): void
    {
        $this->assertSame([], $this->api('events')->assertOk()->headers->getCookies());
    }

    public function test_requests_are_limited_also_with_a_wrong_token(): void
    {
        for ($i = 0; $i < 120; $i++) {
            $this->withToken('wrong')->getJson('/api/v1/events')->assertUnauthorized();
        }

        $this->withToken('wrong')->getJson('/api/v1/events')->assertTooManyRequests()->assertJsonStructure(['message']);
    }

    public function test_portal_prospects_cannot_be_reached(): void
    {
        $portal = Prospect::whereNull('external_id')->firstOrFail();
        $this->track($portal, 'page_opened');
        $this->book($portal);
        $this->travel(1)->minutes();

        foreach ([$portal->id, $portal->smartLink->slug, 'null', '0', '%20', 'nothing'] as $id) {
            $this->api('proposals/'.$id)->assertNotFound()->assertJsonStructure(['message']);
        }

        $this->api('events')->assertOk()->assertExactJson(['data' => [], 'next_after' => '0-0', 'has_more' => false]);
    }
}
