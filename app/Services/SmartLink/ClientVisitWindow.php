<?php

namespace App\Services\SmartLink;

use App\Models\SmartLink\SmartLinkModel;
use App\Models\SmartLink\SmartPageVisit;
use Illuminate\Support\Facades\DB;

/**
 * Decides when a client "comes back". Every page event keeps smart_links.client_active_at
 * fresh; a page opened after 30 quiet minutes is a new visit. Refreshing or reading on
 * never is, however long it lasts.
 */
class ClientVisitWindow
{
    private const QUIET_MINUTES = 30;

    public function isNewVisit(SmartLinkModel $link, string $sessionId): bool
    {
        $now = now();
        $quietSince = $now->copy()->subMinutes(self::QUIET_MINUTES);
        $row = fn () => DB::table('smart_links')->where('id', $link->id);

        // One conditional UPDATE, so of two events arriving together only one can win.
        $won = $row()
            ->where(fn ($query) => $query->whereNull('client_active_at')->orWhere('client_active_at', '<=', $quietSince))
            ->update(['client_active_at' => $now]) === 1;

        if (! $won) {
            $row()->update(['client_active_at' => $now]);

            return false;
        }

        // An old tab left open can also send an event (such as being closed). Only a page
        // opened inside the window counts as opening the proposal.
        return SmartPageVisit::where('session_id', $sessionId)
            ->where('prospect_id', $link->prospect_id)
            ->where('started_at', '>', $quietSince)
            ->exists();
    }
}
