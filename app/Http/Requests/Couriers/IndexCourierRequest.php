<?php

namespace App\Http\Requests\Couriers;

use App\CourierLevel;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;

class IndexCourierRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'search' => ['sometimes', 'nullable', 'string', 'max:255'],
            'sort' => ['sometimes', Rule::in(['name', 'created_at'])],
            'direction' => ['sometimes', Rule::in(['asc', 'desc'])],
            'level' => ['sometimes', 'required', 'array'],
            'level.*' => [
                'bail',
                'required',
                'integer',
                Rule::enum(CourierLevel::class),
            ],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
            'page' => ['sometimes', 'integer', 'min:1'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $level = $this->input('level');

        if (is_string($level)) {
            $this->merge([
                'level' => array_map('trim', explode(',', $level)),
            ]);
        }
    }
}
