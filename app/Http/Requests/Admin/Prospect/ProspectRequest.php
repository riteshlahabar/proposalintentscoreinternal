<?php

namespace App\Http\Requests\Admin\Prospect;

use App\Models\SmartLink\Prospect;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProspectRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth()->check();
    }

    public function rules(): array
    {
        // Edit Details leaves the page content to Edit Page Content.
        $content = $this->route('prospect') ? [] : SmartPageContentRequest::contentRules();

        return $content + self::detailRules() + [
            'salesperson_id' => ['nullable', 'exists:users,id'],
            'status' => ['nullable', Rule::in(Prospect::STATUSES)],
            'template_id' => ['required', 'exists:smart_page_templates,id'],
            'html_page' => [Rule::requiredIf(fn () => blank($this->input('link_url')) && ! $this->hasUploadedPage()), 'nullable', 'file', 'extensions:html,htm', 'mimetypes:text/*,application/xhtml+xml', 'max:5120'],
            'link_url' => ['nullable', 'url:https', 'max:500'],
        ];
    }

    /** Shared with the private API. */
    public static function detailRules(): array
    {
        return [
            'business_name' => ['required', 'string', 'max:180'],
            'contact_name' => ['nullable', 'string', 'max:120'],
            'website' => ['nullable', 'string', 'max:200'],
            'email' => ['nullable', 'email', 'max:180'],
            'phone' => ['nullable', 'string', 'max:30'],
            'industry' => ['nullable', 'string', 'max:120'],
            'address' => ['nullable', 'string', 'max:255'],
            'area' => ['nullable', 'string', 'max:150'],
            'city' => ['nullable', 'string', 'max:100'],
            'landmark' => ['nullable', 'string', 'max:150'],
            'district' => ['nullable', 'string', 'max:100'],
            'state' => ['nullable', 'string', 'max:100'],
            'pincode' => ['nullable', 'digits:6'],
            'personalized_message' => ['nullable', 'string', 'max:5000'],
        ];
    }

    private function hasUploadedPage(): bool
    {
        return filled($this->route('prospect')?->smartPage?->html_path);
    }

    public function attributes(): array
    {
        return SmartPageContentRequest::contentLabels() + Prospect::ADDRESS_FIELDS;
    }

    public function messages(): array
    {
        return [
            'pincode.digits' => 'Pincode must be 6 digits.',
            'html_page.required' => 'Upload an HTML page or enter a link.',
            'html_page.uploaded' => 'The HTML page could not be uploaded. It may be larger than the server allows.',
            'html_page.extensions' => 'Upload an .html or .htm file.',
            'html_page.mimetypes' => 'This file does not look like an HTML page.',
            'html_page.max' => 'The HTML page must be 5 MB or smaller.',
            'link_url.url' => 'Enter a full link starting with https://',
            'link_url.max' => 'The link must be 500 characters or shorter.',
        ];
    }
}
