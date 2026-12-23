<?php

namespace App\Http\Controllers\Frontend\SmartPage;

use App\Http\Controllers\Controller;
use App\Models\SmartLink\SmartLinkModel;
use App\Repositories\SmartLink\BookingRepository;
use App\Support\BookingSlots;
use Illuminate\Http\JsonResponse;

/** Booked slots for the popup calendar: dates and times only, never who booked them. */
class TakenSlotController extends Controller
{
    public function __invoke(SmartLinkModel $link, BookingRepository $bookings): JsonResponse
    {
        $link->livePageOrFail();

        return response()->json([
            'taken' => (object) BookingSlots::taken(BookingSlots::current(), $bookings->upcomingStarts()),
        ]);
    }
}
