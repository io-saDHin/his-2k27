<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StatusSearchRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'identifier' => ['required', 'string', 'min:3', 'max:60', 'regex:/^[A-Za-z0-9\-]+$/'],
        ];
    }

    public function messages(): array
    {
        return [
            'identifier.regex' => 'Identifier may only contain letters, numbers and dashes.',
            'identifier.min' => 'Please enter a complete MR No, Sample ID or Receipt No.',
        ];
    }
}
