<?php

namespace App\Http\Requests\Admin\Prospect;

use App\Models\SmartLink\SmartPage;
use Illuminate\Foundation\Http\FormRequest;

class SmartPageContentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('prospect'));
    }

    public function rules(): array
    {
        return self::contentRules() + [
            'personalized_message' => ['nullable', 'string', 'max:5000'],
            'status' => ['required', 'in:draft,published'],
        ];
    }

    public function attributes(): array
    {
        return self::contentLabels();
    }

    /** Shared with the Create Smart Link form. Prices are typed in whole rupees. */
    public static function contentRules(): array
    {
        $rules = [
            'answers' => ['nullable', 'array'],
            'opportunity' => ['nullable', 'string', 'max:1000'],
            'essentials_price' => ['required', 'integer', 'min:1', 'max:99999999'],
            'plus_price' => ['required', 'integer', 'min:1', 'max:99999999'],
        ];

        foreach (array_keys(SmartPage::QUESTIONS) as $key) {
            $rules["answers.{$key}"] = ['nullable', 'string', 'max:1000'];
        }

        return $rules;
    }

    public static function contentLabels(): array
    {
        $labels = ['opportunity' => 'Where a stronger online presence can help', 'essentials_price' => 'Website Essentials price', 'plus_price' => 'Website Plus price'];

        foreach (SmartPage::QUESTIONS as $key => $question) {
            $labels["answers.{$key}"] = $question;
        }

        return $labels;
    }

    /** Validated form values as SmartPage attributes. */
    public static function pageAttributes(array $data): array
    {
        return [
            'proposal_answers' => array_intersect_key($data['answers'] ?? [], SmartPage::QUESTIONS),
            'opportunity' => $data['opportunity'] ?? null,
            'essentials_price' => (int) $data['essentials_price'] * 100,
            'plus_price' => (int) $data['plus_price'] * 100,
        ];
    }
}
