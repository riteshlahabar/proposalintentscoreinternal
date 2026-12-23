<?php

namespace App\Http\Requests\Admin\Setting;

use App\Support\BookingSlots;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class BookingSlotsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->canOpen($this->route()?->getName());
    }

    public function rules(): array
    {
        $time = ['string', Rule::in(array_keys(BookingSlots::timeOptions()))];

        return [
            'days' => ['required', 'array'],
            'days.*' => ['integer', Rule::in(array_keys(BookingSlots::DAYS))],
            'start' => ['required', ...$time],
            'end' => ['required', ...$time],
            'length' => ['required', 'integer', Rule::in(BookingSlots::LENGTHS)],
            'break_start' => ['nullable', 'required_with:break_end', ...$time],
            'break_end' => ['nullable', 'required_with:break_start', ...$time],
            'closed_dates' => ['nullable', 'array', 'max:400'],
            'closed_dates.*' => ['date_format:Y-m-d'],
        ];
    }

    public function messages(): array
    {
        return [
            'days.required' => 'Choose at least one working day.',
            'days.*' => 'Choose the working days from the list.',
            'start.required' => 'Choose the start time.',
            'end.required' => 'Choose the end time.',
            'length.required' => 'Choose the slot length.',
            'break_start.required_with' => 'Choose the break start, or clear the break end.',
            'break_end.required_with' => 'Choose the break end, or clear the break start.',
            'start.in' => 'Choose the start time from the clock.',
            'end.in' => 'Choose the end time from the clock.',
            'length.in' => 'Choose the slot length from the list.',
            'break_start.in' => 'Choose the break start from the clock.',
            'break_end.in' => 'Choose the break end from the clock.',
            'closed_dates.max' => 'Close 400 dates or fewer.',
            'closed_dates.*.date_format' => 'Choose the closed dates from the calendar.',
        ];
    }

    public function after(): array
    {
        return [function (Validator $validator) {
            if ($validator->errors()->isEmpty() && $error = $this->timeError()) {
                $validator->errors()->add(...$error);
            }
        }];
    }

    /** The checked values as they are saved. Closed dates that have passed are dropped. */
    public function slots(): array
    {
        $days = array_unique(array_map(intval(...), $this->input('days')));
        sort($days);

        $today = now(BookingSlots::TIMEZONE)->format('Y-m-d');
        $closed = array_unique(array_filter($this->input('closed_dates') ?? [], fn (string $date) => $date >= $today));
        sort($closed);

        return [
            'days' => $days,
            'start' => $this->input('start'),
            'end' => $this->input('end'),
            'length' => (int) $this->input('length'),
            'break_start' => $this->input('break_start'),
            'break_end' => $this->input('break_end'),
            'closed_dates' => $closed,
        ];
    }

    /** @return array{string, string}|null field and message; "HH:MM" texts compare in time order */
    private function timeError(): ?array
    {
        $slots = $this->slots();

        return match (true) {
            $slots['end'] <= $slots['start'] => ['end', 'End time must be after the start time.'],
            $slots['break_start'] && $slots['break_start'] < $slots['start'] => ['break_start', 'The break must be inside the working hours.'],
            $slots['break_start'] && $slots['break_end'] <= $slots['break_start'] => ['break_end', 'Break end must be after the break start.'],
            $slots['break_start'] && $slots['break_end'] > $slots['end'] => ['break_end', 'The break must be inside the working hours.'],
            BookingSlots::slots($slots) === [] => ['length', 'No slot fits in these hours. Change the times, the break or the slot length.'],
            default => null,
        };
    }
}
