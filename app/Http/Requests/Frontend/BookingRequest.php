<?php

namespace App\Http\Requests\Frontend;

use App\Models\SmartLink\SmartBooking;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class BookingRequest extends FormRequest
{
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
            'time' => ['required', Rule::in(SmartBooking::SLOTS)],
        ];
    }

    public function after(): array
    {
        return [function (Validator $validator) {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $startsAt = $this->startsAt();

            if ($startsAt->isWeekend() || $startsAt->isPast() || $startsAt->gt(now()->addYear())) {
                $validator->errors()->add('time', 'Please choose a later weekday time.');
            }
        }];
    }

    public function messages(): array
    {
        return [
            'name.regex' => 'Please enter your name using letters only.',
            'whatsapp.digits_between' => 'Please enter a valid WhatsApp number.',
        ];
    }

    public function startsAt(): Carbon
    {
        return Carbon::createFromFormat('Y-m-d g:i A', $this->input('date').' '.$this->input('time'), 'Asia/Kolkata')
            ->setTimezone(config('app.timezone'));
    }
}
