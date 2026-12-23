<?php

namespace Tests\Feature;

use App\Models\Push\PushSubscription;
use App\Services\Push\WebPushSender;
use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Response;
use Minishlink\WebPush\VAPID;
use RuntimeException;
use Tests\TestCase;

/** Real encryption and signing with throwaway keys; the HTTP answer is mocked. */
class WebPushSenderTest extends TestCase
{
    private array $requests = [];

    private PushSubscription $subscription;

    protected function setUp(): void
    {
        parent::setUp();

        try {
            $server = VAPID::createVapidKeys();
            $browser = VAPID::createVapidKeys();
        } catch (\Throwable) {
            $this->markTestSkipped('OpenSSL cannot make EC keys here; on Windows set OPENSSL_CONF.');
        }

        config(['services.web_push' => ['public_key' => $server['publicKey'], 'private_key' => $server['privateKey'], 'subject' => 'https://example.com']]);
        $this->subscription = new PushSubscription([
            'endpoint' => 'https://fcm.googleapis.com/fcm/send/secret-id', 'p256dh' => $browser['publicKey'],
            'auth' => 'aaaaaaaaaaaaaaaaaaaaaA', 'content_encoding' => 'aes128gcm',
        ]);
    }

    private function send(Response $answer): bool
    {
        $stack = HandlerStack::create(new MockHandler([$answer]));
        $stack->push(Middleware::history($this->requests));

        return (new WebPushSender(new Client(['handler' => $stack])))
            ->send($this->subscription, ['title' => 'Proposal opened', 'body' => 'Asha is viewing', 'url' => '/admin', 'tag' => 'prospect-1']);
    }

    public function test_message_is_encrypted_and_signed(): void
    {
        $this->assertTrue($this->send(new Response(201)));

        $request = $this->requests[0]['request'];
        $this->assertSame('aes128gcm', $request->getHeaderLine('Content-Encoding'));
        $this->assertSame('600', $request->getHeaderLine('TTL'));
        $this->assertStringNotContainsString('Asha', (string) $request->getBody());

        $this->assertSame(1, preg_match('~^vapid t=([^.]+)\.([^.]+)\.([^,]+), k=(\S+)$~', $request->getHeaderLine('Authorization'), $jwt));
        $claims = json_decode(base64_decode(strtr($jwt[2], '-_', '+/')), true);
        $this->assertSame(['https://fcm.googleapis.com', 'https://example.com'], [$claims['aud'], $claims['sub']]);
        $this->assertSame(config('services.web_push.public_key'), $jwt[4]);
    }

    public function test_gone_means_expired_and_other_errors_are_reported_without_the_address(): void
    {
        $this->assertFalse($this->send(new Response(410)));
        $this->assertFalse($this->send(new Response(404)));

        try {
            $this->send(new Response(500));
            $this->fail('A server error must throw.');
        } catch (RuntimeException $e) {
            $this->assertSame('Browser notification failed at fcm.googleapis.com: 500', $e->getMessage());
        }
    }
}
