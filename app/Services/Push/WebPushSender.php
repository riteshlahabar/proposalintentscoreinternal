<?php

namespace App\Services\Push;

use App\Models\Push\PushSubscription;
use App\Support\PushConfig;
use GuzzleHttp\Client;
use Minishlink\WebPush\Subscription;
use Minishlink\WebPush\WebPush;
use Psr\Http\Client\ClientInterface;
use RuntimeException;

/** Sends straight to the browser's own push service (standard Web Push, signed with our VAPID keys). */
class WebPushSender implements PushSender
{
    /** "Is viewing" is old news after ten minutes, so an offline browser is not told later. */
    private const TTL_SECONDS = 600;

    private ?WebPush $webPush = null;

    public function __construct(private readonly ?ClientInterface $http = null)
    {
    }

    public function send(PushSubscription $subscription, array $message): bool
    {
        $report = $this->webPush()->sendOneNotification(
            new Subscription($subscription->endpoint, $subscription->p256dh, $subscription->auth, $subscription->content_encoding),
            json_encode($message, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
        );

        if ($report->isSubscriptionExpired()) {
            return false;
        }

        if (! $report->isSuccess()) {
            // The endpoint is a secret address, so only its host is logged.
            throw new RuntimeException('Browser notification failed at '.parse_url($subscription->endpoint, PHP_URL_HOST).': '
                .($report->getResponse()?->getStatusCode() ?? 'no answer'));
        }

        return true;
    }

    private function webPush(): WebPush
    {
        return $this->webPush ??= new WebPush(
            ['VAPID' => PushConfig::vapid()],
            ['TTL' => self::TTL_SECONDS, 'urgency' => 'high'],
            $this->http ?? new Client(['connect_timeout' => 3, 'timeout' => 5, 'allow_redirects' => false]),
            logger: logger(),
        );
    }
}
