<?php

namespace App\Repositories\SmartLink;

use App\Models\SmartLink\Prospect;
use App\Models\SmartLink\SmartBooking;
use App\Services\Common\AccessService;
use App\Support\BookingSlots;
use Carbon\CarbonInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class BookingRepository
{
    private const SORTABLE = ['name', 'whatsapp', 'starts_at', 'created_at'];

    public function __construct(private AccessService $access)
    {
    }

    public function paginate(?string $search, string $sort, string $direction): LengthAwarePaginator
    {
        $query = SmartBooking::with('prospect')
            ->whereHas('prospect', fn ($q) => $this->access->scopeOwned($q, 'salesperson_id'));

        if ($search = trim((string) $search)) {
            $query->where(fn ($q) => $q->where('name', 'like', "%{$search}%")
                ->orWhere('whatsapp', 'like', "%{$search}%")
                ->orWhereHas('prospect', fn ($p) => $p->where('business_name', 'like', "%{$search}%")));
        }

        $orderBy = match (true) {
            $sort === 'business_name' => Prospect::select('business_name')->whereColumn('prospects.id', 'smart_bookings.prospect_id'),
            in_array($sort, self::SORTABLE, true) => $sort,
            default => 'created_at',
        };

        return $query->orderBy($orderBy, $direction === 'asc' ? 'asc' : 'desc')
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();
    }

    /** Start times of every booked meeting from today on, for all clients. */
    public function upcomingStarts(): Collection
    {
        $today = now(BookingSlots::TIMEZONE)->startOfDay()->setTimezone(config('app.timezone'));

        return $this->booked()->where('starts_at', '>=', $today)->pluck('starts_at');
    }

    /** Whether a meeting of this length would overlap a booked one. */
    public function isTaken(CarbonInterface $startsAt, int $minutes): bool
    {
        return $this->booked()
            ->where('starts_at', '>', $startsAt->copy()->subMinutes($minutes))
            ->where('starts_at', '<', $startsAt->copy()->addMinutes($minutes))
            ->exists();
    }

    /** The meetings listed in Client Meetings. Deleting a prospect takes its meetings off, which frees their slots. */
    private function booked(): Builder
    {
        return SmartBooking::whereHas('prospect');
    }
}
