<?php

namespace App\Actions\SmartLink;

use App\Models\SmartLink\SmartBooking;
use App\Models\SmartLink\SmartPage;
use App\Services\SmartLink\BookingNotifier;
use Illuminate\Support\Carbon;

class BookMeeting
{
    public function handle(SmartPage $page, string $name, string $whatsapp, Carbon $startsAt): SmartBooking
    {
        $booking = SmartBooking::create([
            'prospect_id' => $page->prospect_id,
            'smart_page_id' => $page->id,
            'name' => $name,
            'whatsapp' => $whatsapp,
            'starts_at' => $startsAt,
        ]);

        // Sent after the reply so the client never waits for WhatsApp.
        dispatch(fn () => app(BookingNotifier::class)->notify($booking))->afterResponse();

        return $booking;
    }
}
