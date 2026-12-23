<?php

namespace App\Support;

use App\Models\Setting\Setting;
use App\Models\SmartLink\SmartBooking;

/** Texts of the WhatsApp messages for a new booking, for the admin form and for sending. */
class BookingMessages
{
    /** Our own numbers, separated by commas; empty means only the client gets a message. */
    public const ALERT_NUMBER = 'booking_alert_whatsapp';

    public const CLIENT = 'booking_message_client';

    public const ALERT = 'booking_message_alert';

    public const PLACEHOLDERS = ['{name}', '{business}', '{whatsapp}', '{date_time}', '{link}'];

    private const DEFAULTS = [
        self::CLIENT => "Hello {name},\n\nYour online meeting for {business} is booked for {date_time} IST.\n\nWe will share the meeting link before the meeting.",
        self::ALERT => "New meeting booked\n\nBusiness: {business}\nName: {name}\nWhatsApp: {whatsapp}\nDate and time: {date_time} IST\nLink: {link}",
    ];

    /** @return list<string> our own numbers, each once */
    public static function alertNumbers(): array
    {
        return array_values(array_unique(self::split((string) Setting::value(self::ALERT_NUMBER))));
    }

    /** @return list<string> */
    public static function split(string $numbers): array
    {
        return array_values(array_filter(array_map(trim(...), explode(',', $numbers)), filled(...)));
    }

    /** The saved text, or the default one when nothing is saved. */
    public static function text(string $key): string
    {
        $saved = Setting::value($key);

        return filled($saved) ? $saved : self::DEFAULTS[$key];
    }

    /** strtr replaces in one pass, so a client name with "{business}" in it stays as typed. */
    public static function render(string $key, SmartBooking $booking): string
    {
        return strtr(self::text($key), [
            '{name}' => $booking->name,
            '{business}' => (string) $booking->prospect?->business_name, // null when the client was just deleted
            '{whatsapp}' => $booking->whatsapp,
            '{date_time}' => $booking->starts_at->format('d/m/Y h:i A'),
            '{link}' => (string) $booking->prospect?->smartLink?->publicUrl(),
        ]);
    }

    /** The first {word} or stray bracket that would reach the client unreplaced, or null when the text is fine. */
    public static function unknownWord(string $text): ?string
    {
        $rest = str_replace(self::PLACEHOLDERS, ' ', $text);

        return preg_match('/\{[^{}\s]*\}|[{}]/', $rest, $match) ? $match[0] : null;
    }
}
