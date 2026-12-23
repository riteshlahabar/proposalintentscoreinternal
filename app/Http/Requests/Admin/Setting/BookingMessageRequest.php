<?php

namespace App\Http\Requests\Admin\Setting;

use App\Rules\WhatsAppNumbers;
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
            BookingMessages::ALERT_NUMBER => ['nullable', 'array', 'max:10'],
            BookingMessages::ALERT_NUMBER.'.*' => ['nullable', 'string', 'max:100', new WhatsAppNumbers],
            BookingMessages::CLIENT => $text,
            BookingMessages::ALERT => $text,
        ];
    }

    public function messages(): array
    {
        return [
            BookingMessages::CLIENT.'.required' => 'Enter the message to the client.',
            BookingMessages::ALERT.'.required' => 'Enter the message to our number.',
            BookingMessages::ALERT_NUMBER.'.max' => 'Add up to :max numbers.',
            '*.max' => 'Use :max characters or less.',
        ];
    }

    /** @return array<string, ?string> setting key => value; the numbers become one comma list, empty boxes are dropped */
    public function settings(): array
    {
        $numbers = implode(', ', array_filter($this->validated(BookingMessages::ALERT_NUMBER) ?? [], filled(...)));

        return [BookingMessages::ALERT_NUMBER => $numbers ?: null] + $this->validated();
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
