<?php

namespace App\Http\Requests\Api;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'name' => 'sometimes|string|min:3|max:255',
            'email' => [
                'sometimes',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($this->user()->id),
            ],
            'password' => 'sometimes|string|min:8|max:255|confirmed',
            'user_image_url' => 'sometimes|nullable|image|max:2048',
        ];
    }

    public function messages(): array
    {
        return UserValidationMessages::all() + [
            'user_image_url.image' => 'El archivo debe ser una imagen.',
            'user_image_url.max' => 'La imagen no puede superar los 2 MB.',
        ];
    }
}
