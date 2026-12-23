<?php

namespace App\Services\SmartLink;

use App\Models\Setting\Setting;
use App\Models\SmartLink\SmartBooking;
use App\Services\Common\WhatsAppService;
use App\Support\BookingMessages;
use Throwable;

/** WhatsApp messages for a new booking: one to the client, one to our own number. */
class BookingNotifier
{
    public function __construct(private WhatsAppService $whatsApp)
    {
    }

    public function notify(SmartBooking $booking): void
    {
        $this->send($booking->whatsapp, BookingMessages::render(BookingMessages::CLIENT, $booking));

        if ($alertNumber = Setting::value(BookingMessages::ALERT_NUMBER)) {
            $this->send($alertNumber, BookingMessages::render(BookingMessages::ALERT, $booking));
        }
    }

    /** One failed message must not stop the other; the booking itself is already saved. */
    private function send(string $phone, string $message): void
    {
        try {
            $this->whatsApp->send($phone, $message);
        } catch (Throwable $e) {
            report($e);
        }
    }
}
