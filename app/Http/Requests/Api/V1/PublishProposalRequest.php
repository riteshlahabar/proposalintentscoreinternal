<?php

namespace App\Http\Requests\Api\V1;

use App\Http\Requests\Admin\Prospect\ProspectRequest;
use App\Http\Requests\Admin\Prospect\SmartPageContentRequest;
use App\Models\SmartLink\Prospect;
use App\Rules\HtmlPage;
use Illuminate\Foundation\Http\FormRequest;

/** The rules of the Create Smart Link form, plus external_id and the page as text. */
class PublishProposalRequest extends FormRequest
{
    /** The token was checked by EnsureApiToken. */
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return SmartPageContentRequest::contentRules() + ProspectRequest::detailRules() + [
            'external_id' => ['required', 'string', 'max:100', 'regex:/\A[A-Za-z0-9][A-Za-z0-9._-]*\z/'],
            'html_page' => ['required', new HtmlPage],
        ];
    }

    public function attributes(): array
    {
        return SmartPageContentRequest::contentLabels() + Prospect::ADDRESS_FIELDS;
    }

    public function messages(): array
    {
        return [
            'external_id.regex' => 'The external id may use only letters, numbers, dots, dashes and underscores.',
            'pincode.digits' => 'Pincode must be 6 digits.',
            'html_page.required' => 'Send the HTML page.',
        ];
    }
}
