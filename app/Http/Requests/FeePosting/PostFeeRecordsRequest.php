<?php

namespace App\Http\Requests\FeePosting;

use Illuminate\Foundation\Http\FormRequest;

class PostFeeRecordsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('frc_integration.post') === true && $this->user()->can('journals.post');
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'ids' => ['required', 'array', 'min:1', 'max:100'],
            'ids.*' => ['required', 'integer', 'distinct'],
            'repost_effective_date' => ['nullable', 'date_format:Y-m-d', 'before_or_equal:today'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'ids.required' => 'Select at least one eligible record to post.',
            'repost_effective_date.date_format' => 'The repost effective date must be a valid YYYY-MM-DD date.',
            'repost_effective_date.before_or_equal' => 'The repost effective date cannot be in the future.',
        ];
    }
}
