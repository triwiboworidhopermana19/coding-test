<?php

namespace App\Http\Requests\Couriers;

use App\CourierLevel;
use App\Http\Requests\Couriers\Concerns\NormalizeInput;
use App\Rules\PhoneRule;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateCourierRequest extends FormRequest
{
    use NormalizeInput;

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
            'name' => [
                'sometimes',
                'required',
                'string',
                'max:255',
            ],
            'email' => [
                'sometimes',
                'nullable',
                'email',
                'max:255',
                Rule::unique('couriers', 'email')
                    ->ignore($this->route('courier')),
            ],
            'phone' => [
                'sometimes',
                'required',
                new PhoneRule,
            ],
            'address' => [
                'sometimes',
                'nullable',
                'string',
                'max:1000',
            ],
            'level' => [
                'sometimes',
                'required',
                'integer',
                Rule::enum(CourierLevel::class),
            ],
        ];
    }
}
