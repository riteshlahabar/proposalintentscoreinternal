<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;

class ListEventsRequest extends FormRequest
{
    /** The token was checked by EnsureApiToken. */
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return ['after' => ['nullable', 'string', 'regex:/\A\d{1,18}-\d{1,18}\z/']];
    }

    public function messages(): array
    {
        return ['after.regex' => 'Send the next_after value from the last answer, unchanged.'];
    }

    /** @return array{0: int, 1: int} The last page event and the last booking already read. */
    public function cursor(): array
    {
        return array_map('intval', explode('-', $this->validated('after') ?? '0-0'));
    }
}
