<?php

namespace App\Actions\SmartLink;

use App\Models\SmartLink\SmartBooking;
use App\Models\SmartLink\SmartPage;
use App\Repositories\SmartLink\BookingRepository;
use App\Services\SmartLink\BookingNotifier;
use App\Support\BookingSlots;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class BookMeeting
{
    public function __construct(private BookingRepository $bookings)
    {
    }

    public function handle(SmartPage $page, string $name, string $whatsapp, Carbon $startsAt): SmartBooking
    {
        // The row that oneAtATime() locks must exist; an empty value means the default slots.
        DB::table('settings')->insertOrIgnore(['key' => BookingSlots::KEY, 'group' => 'company', 'created_at' => now(), 'updated_at' => now()]);

        $booking = DB::transaction(function () use ($page, $name, $whatsapp, $startsAt) {
            $this->oneAtATime();

            if ($this->bookings->isTaken($startsAt, BookingSlots::current()['length'])) {
                throw ValidationException::withMessages(['time' => 'This time was just booked. Please choose another time.']);
            }

            return SmartBooking::create([
                'prospect_id' => $page->prospect_id,
                'smart_page_id' => $page->id,
                'name' => $name,
                'whatsapp' => $whatsapp,
                'starts_at' => $startsAt,
            ]);
        });

        // Sent after the reply so the client never waits for WhatsApp.
        dispatch(fn () => app(BookingNotifier::class)->notify($booking))->afterResponse();

        return $booking;
    }

    /**
     * Two clients can press Confirm at the same moment. Writing this row holds it until the
     * transaction ends, so the second one waits here and then sees the first booking.
     * It must be the first query of the transaction, on MySQL and on SQLite.
     */
    private function oneAtATime(): void
    {
        DB::table('settings')->where('key', BookingSlots::KEY)->update(['key' => BookingSlots::KEY]);
    }
}
