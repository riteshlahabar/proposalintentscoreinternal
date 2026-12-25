<?php

namespace App\Repositories\Api;

use App\Models\SmartLink\SmartBooking;
use App\Models\SmartLink\SmartEvent;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/** Page events and bookings of API proposals, in two tables, read forward with one cursor. */
class EventFeedRepository
{
    /** Per table, so a page holds at most twice as many rows. */
    private const PER_PAGE = 100;

    /** A row is given out only when no older row can still be on its way into the table. */
    private const SETTLE_SECONDS = 5;

    /** @return array{items: Collection<int, SmartEvent|SmartBooking>, next_after: string, has_more: bool} */
    public function after(int $eventId, int $bookingId): array
    {
        $events = $this->next(SmartEvent::query(), $eventId);
        $bookings = $this->next(SmartBooking::query(), $bookingId);
        $page = [$events->take(self::PER_PAGE), $bookings->take(self::PER_PAGE)];

        return [
            'items' => $page[0]->toBase()->concat($page[1])->sortBy(fn (SmartEvent|SmartBooking $row) => $row->occurred_at ?? $row->created_at)->values(),
            'next_after' => ($page[0]->last()?->id ?? $eventId).'-'.($page[1]->last()?->id ?? $bookingId),
            'has_more' => max($events->count(), $bookings->count()) > self::PER_PAGE,
        ];
    }

    private function next(Builder $query, int $after): Collection
    {
        $query->where('id', '>', $after)->whereHas('prospect', fn ($prospect) => $prospect->whereNotNull('external_id'));
        $unsettled = $query->clone()->where('created_at', '>', now()->subSeconds(self::SETTLE_SECONDS))->min('id');

        return $query->when($unsettled, fn ($rows) => $rows->where('id', '<', $unsettled))
            ->with('prospect:id,external_id')
            ->orderBy('id')
            ->limit(self::PER_PAGE + 1)
            ->get();
    }
}
