<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/** For creating and for updating. An update may leave out fields, but not empty them. */
class UserRequest extends FormRequest
{
    public function rules(): array
    {
        $user = $this->route('user');
        $presence = $user ? ['sometimes', 'required'] : ['required'];

        return [
            'name' => [...$presence, 'string', 'max:100'],
            'email' => [...$presence, 'string', 'max:255', 'email', Rule::unique('users')->ignore($user)],
            'password' => [...$presence, 'string', 'min:8'],
            'timezone' => ['sometimes', 'required', 'string', 'timezone'],
            'locale' => ['sometimes', 'required', 'string', Rule::in(config('api.locales'))],
            'is_active' => ['sometimes', 'required', 'boolean'],
            'is_admin' => ['sometimes', 'required', 'boolean'],
        ];
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->email)) {
            $this->merge(['email' => Str::lower($this->email)]);
        }
    }
}
