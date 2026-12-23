<?php

namespace App\Http\Requests\Admin\Setting;

use Illuminate\Foundation\Http\FormRequest;

class ClientReviewRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->canOpen($this->route()?->getName());
    }

    public function rules(): array
    {
        return [
            'review' => ['nullable', 'required_with:client_name,designation,company_name', 'string', 'max:1000'],
            'client_name' => ['nullable', 'required_with:review,designation,company_name', 'string', 'max:100'],
            'designation' => ['nullable', 'string', 'max:100'],
            'company_name' => ['nullable', 'string', 'max:150'],
        ];
    }

    public function messages(): array
    {
        return [
            'review.required_with' => 'Enter the review.',
            'client_name.required_with' => 'Enter the client name.',
        ];
    }

    /** Null when nothing is written, which hides the section on client pages. */
    public function review(): ?array
    {
        $data = $this->validated();

        if (blank($data['review'] ?? null)) {
            return null;
        }

        return [
            'review' => $data['review'],
            'client_name' => $data['client_name'],
            'designation' => $data['designation'] ?? null,
            'company_name' => $data['company_name'] ?? null,
        ];
    }
}
