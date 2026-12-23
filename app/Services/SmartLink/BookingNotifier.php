<?php

namespace App\Services\SmartLink;

use App\Models\Setting\Setting;
use App\Models\SmartLink\SmartBooking;
use App\Services\Common\WhatsAppService;
use Throwable;

/** WhatsApp messages for a new booking: one to the client, one to our own number. */
class BookingNotifier
{
    public function __construct(private WhatsAppService $whatsApp)
    {
    }

    public function notify(SmartBooking $booking): void
    {
        $company = Setting::where('key', 'company_name')->value('value') ?: 'Turnkey Infotech';
        $when = $booking->starts_at->format('d/m/Y h:i A');

        $this->send($booking->whatsapp, "Hello {$booking->name},\n\nYour online meeting with {$company} is booked for {$when} IST.\n\nWe will share the meeting link before the meeting.");

        if ($alertNumber = Setting::where('key', 'booking_alert_whatsapp')->value('value')) {
            $this->send($alertNumber, "New meeting booked\n\nBusiness: {$booking->prospect->business_name}\nName: {$booking->name}\nWhatsApp: {$booking->whatsapp}\nDate and time: {$when} IST");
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
