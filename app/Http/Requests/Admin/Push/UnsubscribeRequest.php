<?php

namespace App\Http\Requests\Admin\Push;

use Illuminate\Foundation\Http\FormRequest;

class UnsubscribeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return ['endpoint' => ['required', 'string', 'max:2000']];
    }
}
