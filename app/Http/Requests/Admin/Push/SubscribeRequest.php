<?php

namespace App\Http\Requests\Admin\Push;

use App\Rules\PushEndpoint;
use Illuminate\Foundation\Http\FormRequest;

class SubscribeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'endpoint' => ['bail', 'required', 'string', 'max:2000', new PushEndpoint],
            // A 65-byte uncompressed P-256 point and a 16-byte secret, both base64url.
            'p256dh' => ['required', 'string', 'regex:/^B[A-P][A-Za-z0-9_-]{85}$/D'],
            'auth' => ['required', 'string', 'regex:/^[A-Za-z0-9_-]{22}$/D'],
            'content_encoding' => ['required', 'in:aes128gcm,aesgcm'],
        ];
    }
}
