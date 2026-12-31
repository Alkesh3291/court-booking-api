<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class ListSlotsRequest extends FormRequest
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
            'courtId' => [
                'bail',
                'sometimes',
                'integer',
                'min:1',
                'exists:courts,id',
            ],

            'date' => [
                'sometimes',
                'date_format:Y-m-d',
            ],

            'page' => [
                'sometimes',
                'integer',
                'min:1',
            ],

            'perPage' => [
                'sometimes',
                'integer',
                'min:1',
                'max:100',
            ],
        ];
    }
}
