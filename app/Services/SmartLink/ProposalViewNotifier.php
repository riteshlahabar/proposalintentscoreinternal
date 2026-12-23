<?php

namespace App\Services\SmartLink;

use App\Models\SmartLink\Prospect;
use App\Models\SmartLink\SmartLinkModel;
use App\Models\User;
use App\Repositories\Push\PushRecipientRepository;
use App\Services\Push\PushSender;
use App\Support\PushConfig;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Throwable;

/** Browser notification to the salesperson and admins when a client opens the proposal. */
class ProposalViewNotifier
{
    /** Programs that open links by themselves. "Cubot" is a phone brand, not a bot. */
    private const BOTS = '~(?<!cu)bot|crawl|spider|slurp|^whatsapp/|facebookexternalhit|preview|headless|lighthouse|inspectiontool|curl|wget|python|phantomjs~i';

    /** Stop after this long, so a slow push service cannot hold a PHP process on shared hosting. */
    private const MAX_SECONDS = 15;

    public function __construct(
        private readonly ClientVisitWindow $window,
        private readonly PushRecipientRepository $recipients,
        private readonly PushSender $sender,
    ) {
    }

    /** Called for every page event. The work runs after the response has been sent to the client. */
    public function pageEvent(SmartLinkModel $link, Request $request, string $sessionId): void
    {
        if (! PushConfig::ready() || $request->user() || $this->isBot($request->userAgent())) {
            return;
        }

        defer(function () use ($link, $sessionId) {
            try {
                if ($this->window->isNewVisit($link, $sessionId)) {
                    $this->notify($link->prospect);
                }
            } catch (Throwable $e) {
                report($e);
            }
        });
    }

    private function isBot(?string $userAgent): bool
    {
        return blank($userAgent) || preg_match(self::BOTS, $userAgent) === 1;
    }

    private function notify(Prospect $prospect): void
    {
        $stopAt = microtime(true) + self::MAX_SECONDS;

        foreach ($this->recipients->forProspect($prospect) as $user) {
            $message = $this->message($prospect, $user);

            foreach ($user->pushSubscriptions as $subscription) {
                if (microtime(true) > $stopAt) {
                    return;
                }

                // One device that fails must not stop the others.
                try {
                    if (! $this->sender->send($subscription, $message)) {
                        $subscription->delete();
                    }
                } catch (Throwable $e) {
                    report($e);
                }
            }
        }
    }

    /** @return array{title: string, body: string, url: string, tag: string} */
    private function message(Prospect $prospect, User $user): array
    {
        $business = Str::limit($prospect->business_name, 80);
        $who = filled($prospect->contact_name) ? Str::limit($prospect->contact_name, 80)." ({$business})" : $business;

        return [
            'title' => 'Proposal opened',
            'body' => "{$who} is viewing your proposal",
            'url' => $user->canOpen('admin.prospects.show')
                ? route('admin.prospects.show', $prospect, false)
                : route('admin.dashboard', [], false),
            'tag' => 'prospect-'.$prospect->id,
        ];
    }
}
