<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Validator;

class StoreEventRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:150'],
            'description' => ['required', 'string'],
            'venue' => ['required', 'string', 'max:150'],
            'starts_date' => ['required', 'date_format:Y-m-d'],
            'starts_time' => ['required', 'date_format:H:i'],
            'capacity' => ['required', 'integer', 'between:1,500'],
            'banner' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if ($validator->errors()->isNotEmpty()
                || ! is_string($this->input('starts_date'))
                || ! is_string($this->input('starts_time'))) {
                return;
            }

            $startsAt = Carbon::createFromFormat(
                '!Y-m-d H:i',
                $this->input('starts_date').' '.$this->input('starts_time'),
                'Asia/Jakarta'
            );

            if ($startsAt === false || $startsAt->lessThanOrEqualTo(now('Asia/Jakarta'))) {
                $validator->errors()->add('starts_date', 'The event must start in the future.');
            }
        });
    }
}
