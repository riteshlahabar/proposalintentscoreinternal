<?php

namespace App\Http\Requests\Frontend;

use App\Support\BookingSlots;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class BookingRequest extends FormRequest
{
    private ?array $slots = null;

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['whatsapp' => preg_replace('/\D+/', '', (string) $this->input('whatsapp'))]);
    }

    public function rules(): array
    {
        return [
            // Letters only: the name goes into a WhatsApp message, so no links or line breaks.
            'name' => ['required', 'string', 'max:80', 'regex:/^[\pL\pM .\'-]+$/u'],
            'whatsapp' => ['required', 'digits_between:10,15'],
            'date' => ['required', 'date_format:Y-m-d'],
            'time' => ['required', Rule::in(BookingSlots::slots($this->slotSettings()))],
        ];
    }

    public function after(): array
    {
        return [function (Validator $validator) {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $startsAt = $this->startsAt();
            $error = match (true) {
                $startsAt->isPast() => 'This time has passed. Please choose a later time.',
                $startsAt->gt(now()->addYear()) => 'Please choose a date within one year.',
                ! BookingSlots::isOpenOn($this->slotSettings(), $startsAt->copy()->setTimezone(BookingSlots::TIMEZONE)) => 'We have no meetings on this date. Please choose another date.',
                default => null,
            };

            if ($error) {
                $validator->errors()->add('time', $error);
            }
        }];
    }

    public function messages(): array
    {
        return [
            'name.regex' => 'Please enter your name using letters only.',
            'whatsapp.digits_between' => 'Please enter a valid WhatsApp number.',
            'time.in' => 'This time is not available. Please choose another time.',
        ];
    }

    public function startsAt(): Carbon
    {
        return Carbon::createFromFormat('Y-m-d g:i A', $this->input('date').' '.$this->input('time'), BookingSlots::TIMEZONE)
            ->setTimezone(config('app.timezone'));
    }

    private function slotSettings(): array
    {
        return $this->slots ??= BookingSlots::current();
    }
}
