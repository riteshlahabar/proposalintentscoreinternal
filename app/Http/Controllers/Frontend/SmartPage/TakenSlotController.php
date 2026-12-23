<?php

namespace App\Http\Controllers\Frontend\SmartPage;

use App\Http\Controllers\Controller;
use App\Models\SmartLink\SmartLinkModel;
use App\Repositories\SmartLink\BookingRepository;
use App\Support\BookingSlots;
use Illuminate\Http\JsonResponse;

/** Slots the popup must not offer, booked or already passed today: dates and times only, never who booked them. */
class TakenSlotController extends Controller
{
    public function __invoke(SmartLinkModel $link, BookingRepository $bookings): JsonResponse
    {
        $link->livePageOrFail();

        $settings = BookingSlots::current();

        return response()->json([
            'taken' => (object) array_merge_recursive(BookingSlots::passed($settings), BookingSlots::taken($settings, $bookings->upcomingStarts())),
        ]);
    }
}
