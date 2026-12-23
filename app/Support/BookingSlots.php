<?php

namespace App\Support;

use App\Models\Setting\Setting;
use Carbon\CarbonInterface;

/**
 * Meeting days, hours, break and closed dates from Settings, and the slots they make.
 * Read by the admin form, the client page and the booking check, so all three agree.
 */
class BookingSlots
{
    public const KEY = 'booking_slots';

    public const TIMEZONE = 'Asia/Kolkata';

    /** ISO day number => name. */
    public const DAYS = [1 => 'Monday', 2 => 'Tuesday', 3 => 'Wednesday', 4 => 'Thursday', 5 => 'Friday', 6 => 'Saturday', 7 => 'Sunday'];

    public const LENGTHS = [15, 30, 45, 60];

    /** Times are "HH:MM" (24 hour) and closed dates "YYYY-MM-DD", both in India time. */
    private const DEFAULTS = [
        'days' => [1, 2, 3, 4, 5],
        'start' => '11:00',
        'end' => '18:00',
        'length' => 30,
        'break_start' => null,
        'break_end' => null,
        'closed_dates' => [],
    ];

    public static function current(): array
    {
        return self::decode(Setting::value(self::KEY));
    }

    public static function decode(?string $value): array
    {
        $saved = json_decode((string) $value, true);

        return array_replace(self::DEFAULTS, array_intersect_key(is_array($saved) ? $saved : [], self::DEFAULTS));
    }

    /** Choices for the time fields: "HH:MM" => "h:MM AM/PM", every 5 minutes as on the clock. */
    public static function timeOptions(): array
    {
        $options = [];

        for ($minute = 0; $minute < 1440; $minute += 5) {
            $options[sprintf('%02d:%02d', intdiv($minute, 60), $minute % 60)] = self::label($minute);
        }

        return $options;
    }

    /** @return list<string> slot start times, such as "2:30 PM" */
    public static function slots(array $settings): array
    {
        return array_map(self::label(...), self::startMinutes($settings));
    }

    public static function isOpenOn(array $settings, CarbonInterface $date): bool
    {
        return in_array($date->dayOfWeekIso, $settings['days'], true)
            && ! in_array($date->format('Y-m-d'), $settings['closed_dates'], true);
    }

    /**
     * Slots that overlap a booked meeting, by date.
     *
     * @param  iterable<CarbonInterface>  $bookings  start times
     * @return array<string, list<string>>
     */
    public static function taken(array $settings, iterable $bookings): array
    {
        $taken = [];

        foreach ($bookings as $booking) {
            $booking = $booking->copy()->setTimezone(self::TIMEZONE);
            $bookedAt = $booking->hour * 60 + $booking->minute;

            foreach (self::startMinutes($settings) as $minute) {
                if (abs($minute - $bookedAt) < $settings['length']) {
                    $taken[$booking->format('Y-m-d')][$minute] = self::label($minute);
                }
            }
        }

        return array_map(array_values(...), $taken);
    }

    /**
     * Today's slots that have already started, by date, in the same form as taken().
     *
     * @return array<string, list<string>>
     */
    public static function passed(array $settings): array
    {
        $now = now(self::TIMEZONE);
        $passed = array_filter(self::startMinutes($settings), fn (int $minute) => $minute <= $now->hour * 60 + $now->minute);

        return $passed ? [$now->format('Y-m-d') => array_map(self::label(...), array_values($passed))] : [];
    }

    /** What the booking popup script needs. */
    public static function forPopup(array $settings): array
    {
        return [
            'days' => $settings['days'],
            'closed_dates' => $settings['closed_dates'],
            'length' => $settings['length'],
            'slots' => self::slots($settings),
            'day_word' => self::dayWord($settings),
        ];
    }

    public static function dayWord(array $settings): string
    {
        return max($settings['days']) <= 5 ? 'weekday' : 'date';
    }

    /** "Monday to Friday, 11:00 AM–6:00 PM", with the break when there is one. */
    public static function hoursText(array $settings): string
    {
        $text = self::daysText($settings['days']).', '.self::range($settings['start'], $settings['end']);

        return $settings['break_start'] ? $text.' (break '.self::range($settings['break_start'], $settings['break_end']).')' : $text;
    }

    /** @param  list<int>  $days  in order */
    private static function daysText(array $days): string
    {
        $names = array_map(fn (int $day) => self::DAYS[$day], $days);

        if (count($days) > 2 && end($days) - $days[0] === count($days) - 1) {
            return $names[0].' to '.end($names);
        }

        $last = array_pop($names);

        return $names ? implode(', ', $names).' and '.$last : $last;
    }

    /**
     * Slots run from the start time, and again from the end of the break.
     *
     * @return list<int> minutes after midnight
     */
    private static function startMinutes(array $settings): array
    {
        $start = self::minutes($settings['start']);
        $end = self::minutes($settings['end']);
        $periods = $settings['break_start']
            ? [[$start, self::minutes($settings['break_start'])], [self::minutes($settings['break_end']), $end]]
            : [[$start, $end]];
        $slots = [];

        foreach ($periods as [$from, $to]) {
            for ($minute = $from; $minute + $settings['length'] <= $to; $minute += $settings['length']) {
                $slots[] = $minute;
            }
        }

        return $slots;
    }

    private static function range(string $from, string $to): string
    {
        return self::label(self::minutes($from)).'–'.self::label(self::minutes($to));
    }

    private static function minutes(string $time): int
    {
        [$hour, $minute] = explode(':', $time);

        return (int) $hour * 60 + (int) $minute;
    }

    private static function label(int $minutes): string
    {
        $hour = intdiv($minutes, 60);

        return sprintf('%d:%02d %s', $hour % 12 ?: 12, $minutes % 60, $hour < 12 ? 'AM' : 'PM');
    }
}
