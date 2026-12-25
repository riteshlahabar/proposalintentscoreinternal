<?php

namespace App\Repositories\Api;

use App\Models\Role;
use App\Models\SmartLink\Prospect;
use App\Models\SmartLink\SmartBooking;
use App\Models\SmartLink\SmartPageTemplate;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

/** Proposals created through the private API. No other prospect can be reached from here. */
class ApiProposalRepository
{
    /** Includes a proposal deleted in the portal, so its external_id is never used twice. */
    public function find(string $externalId): ?Prospect
    {
        return $this->query($externalId)->first();
    }

    /** Holds the row until the transaction ends, so two updates cannot mix. */
    public function findForUpdate(string $externalId): Prospect
    {
        return $this->query($externalId)->lockForUpdate()->firstOrFail();
    }

    /** Nobody is signed in, so the first active admin owns the proposal; it can be reassigned in the portal. */
    public function ownerId(): ?int
    {
        return User::where('role', Role::ADMIN)->where('status', 'active')->orderBy('id')->value('id');
    }

    public function template(): SmartPageTemplate
    {
        return SmartPageTemplate::where('is_active', true)->orderBy('id')->firstOrFail();
    }

    /** @return array<string, mixed> */
    public function engagement(Prospect $prospect): array
    {
        $bookings = SmartBooking::where('prospect_id', $prospect->id)->orderBy('id')->get();
        $lastActivity = collect([$prospect->events()->latest('occurred_at')->first()?->occurred_at, $bookings->last()?->created_at])->filter()->max();

        return [
            'intent_score' => (int) $prospect->intentScore?->score,
            'intent_level' => $prospect->intentScore?->intent_level ?? 'LOW',
            'visits' => $prospect->visits()->count(),
            'repeat_visits' => $prospect->visits()->where('is_return_visit', true)->count(),
            'active_seconds' => (int) $prospect->visits()->sum('active_seconds'),
            'section_seconds' => (object) $this->sectionSeconds($prospect),
            'cta_clicks' => $prospect->events()->where('event_type', 'cta_clicked')->count(),
            'bookings' => $bookings,
            'last_activity_at' => $lastActivity?->toIso8601String(),
        ];
    }

    /** The section name comes from the visitor's browser, so only names this app knows are counted. */
    private function sectionSeconds(Prospect $prospect): array
    {
        $timed = fn () => $prospect->events()->where('event_type', 'time_spent');
        $sections = $timed()->whereIn('section_type', array_keys(SmartPageTemplate::SECTION_LABELS))->distinct()->pluck('section_type');

        return $sections->mapWithKeys(fn (string $section) => [
            $section => intdiv((int) $timed()->where('section_type', $section)->sum('duration_ms'), 1000),
        ])->all();
    }

    private function query(string $externalId): Builder
    {
        return Prospect::withTrashed()->where('external_id', $externalId);
    }
}
