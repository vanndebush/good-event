<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class StartTicketTransferRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'recipient_email' => is_string($this->input('recipient_email'))
                ? Str::lower(trim($this->input('recipient_email')))
                : $this->input('recipient_email'),
        ]);
    }

    public function rules(): array
    {
        return [
            'recipient_email' => [
                'required',
                'email',
                Rule::exists('users', 'email')->where('role', 'holder'),
            ],
        ];
    }
}
