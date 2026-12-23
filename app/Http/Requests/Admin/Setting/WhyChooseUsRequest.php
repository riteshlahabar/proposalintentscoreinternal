<?php

namespace App\Http\Requests\Admin\Setting;

use App\Support\WhyChooseUs;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class WhyChooseUsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->canOpen($this->route()?->getName());
    }

    public function rules(): array
    {
        // required_with cannot look inside the points, so check them here.
        $hasContent = filled($this->input('intro'))
            || collect($this->input('points'))->flatten()->contains(fn ($value) => filled($value));

        return [
            'heading' => ['nullable', Rule::requiredIf($hasContent), 'string', 'max:150'],
            'intro' => ['nullable', 'required_with:heading', 'string', 'max:1000'],
            'points' => ['nullable', 'array', 'max:'.WhyChooseUs::POINTS],
            'points.*.title' => ['nullable', 'required_with:points.*.text', 'string', 'max:100'],
            'points.*.text' => ['nullable', 'required_with:points.*.title', 'string', 'max:500'],
            'why_choose_us_url' => ['nullable', 'url:http,https', 'max:500'],
        ];
    }

    public function messages(): array
    {
        return [
            'heading.required' => 'Enter the page heading.',
            'intro.required_with' => 'Enter the introduction.',
            'points.*.title.required_with' => 'Enter a title for this point.',
            'points.*.text.required_with' => 'Enter the details for this point.',
            'why_choose_us_url.url' => 'Enter a full link starting with https://',
        ];
    }

    public function attributes(): array
    {
        return [
            'intro' => 'introduction',
            'points.*.title' => 'title',
            'points.*.text' => 'details',
            'why_choose_us_url' => 'link',
        ];
    }

    /** Null when nothing is written, which takes the page down. */
    public function page(): ?array
    {
        $data = $this->validated();

        if (blank($data['heading'] ?? null)) {
            return null;
        }

        return [
            'heading' => $data['heading'],
            'intro' => $data['intro'],
            'points' => array_values(array_filter($data['points'] ?? [], fn (array $point) => filled($point['title'] ?? null))),
        ];
    }
}
