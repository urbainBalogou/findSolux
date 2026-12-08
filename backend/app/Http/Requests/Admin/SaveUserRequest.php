<?php

namespace App\Http\Requests\Admin;

use App\Rules\ValidPhoneNumber;
use App\Support\PhoneNumber;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class SaveUserRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        if ($this->isMethod('POST') && is_string($this->input('email'))) {
            $this->merge(['email' => Str::lower($this->input('email'))]);
        }
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'phone' => ['nullable', 'string', 'max:30', new ValidPhoneNumber(config('findsolux.phone_region'))],
            'email' => $this->isMethod('POST')
                ? ['required', 'email', 'max:255', Rule::unique('users', 'email'), Rule::unique('users', 'invited_google_email')]
                : ['prohibited'],
        ];
    }

    /** @return array{name: string, phone: ?string} */
    public function profile(): array
    {
        $phone = $this->validated('phone');

        return [
            'name' => $this->validated('name'),
            'phone' => $phone === null ? null : PhoneNumber::normalize($phone, config('findsolux.phone_region')),
        ];
    }
}
