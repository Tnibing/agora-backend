<?php

namespace App\Http\Requests\Api;

/**
 * Spanish messages shared by the registration and profile requests,
 * so the public site never shows Laravel's default English messages.
 */
class UserValidationMessages
{
    public static function all(): array
    {
        return [
            'name.required' => 'El nombre es obligatorio.',
            'name.min' => 'El nombre debe tener al menos 3 caracteres.',
            'name.max' => 'El nombre no puede superar los 255 caracteres.',
            'email.required' => 'El correo electrónico es obligatorio.',
            'email.email' => 'El correo electrónico no es válido.',
            'email.max' => 'El correo electrónico no puede superar los 255 caracteres.',
            'email.unique' => 'Ya existe una cuenta con ese correo electrónico.',
            'password.required' => 'La contraseña es obligatoria.',
            'password.min' => 'La contraseña debe tener al menos 8 caracteres.',
            'password.confirmed' => 'Las contraseñas no coinciden.',
            'user_image.image' => 'El archivo debe ser una imagen.',
            'user_image.max' => 'La imagen no puede superar los 2 MB.',
        ];
    }
}
