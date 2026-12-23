<?php

namespace App\Http\Requests\Admin\Setting;

use App\Support\BookingMessages;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;

class BookingMessageRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->canOpen($this->route()?->getName());
    }

    /** Browsers send textarea line breaks as CRLF. */
    protected function prepareForValidation(): void
    {
        foreach ([BookingMessages::CLIENT, BookingMessages::ALERT] as $key) {
            if (is_string($this->input($key))) {
                $this->merge([$key => str_replace(["\r\n", "\r"], "\n", $this->input($key))]);
            }
        }
    }

    public function rules(): array
    {
        $text = ['bail', 'required', 'string', 'max:1000', $this->knownWordsOnly(...)];

        return [
            BookingMessages::ALERT_NUMBER => ['nullable', 'regex:/^\+?[0-9 -]{10,20}$/'],
            BookingMessages::CLIENT => $text,
            BookingMessages::ALERT => $text,
        ];
    }

    public function messages(): array
    {
        return [
            BookingMessages::ALERT_NUMBER.'.regex' => 'Enter a valid WhatsApp number with country code.',
            BookingMessages::CLIENT.'.required' => 'Enter the message to the client.',
            BookingMessages::ALERT.'.required' => 'Enter the message to our number.',
            '*.max' => 'Use :max characters or less.',
        ];
    }

    /** A typing mistake such as {nmae} must never reach a client. */
    private function knownWordsOnly(string $attribute, string $value, Closure $fail): void
    {
        $unknown = BookingMessages::unknownWord($value);

        if ($unknown !== null) {
            $fail(Str::limit($unknown, 40).' is not a word we can replace. Use only '.implode(', ', BookingMessages::PLACEHOLDERS).'.');
        }
    }
}
