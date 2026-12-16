<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Mensajes de validación
    |--------------------------------------------------------------------------
    |
    | Solo se traducen las reglas que utiliza la aplicación. Las reglas no
    | listadas recurren a los mensajes del framework.
    |
    */

    'boolean' => 'El campo :attribute debe ser verdadero o falso.',
    'confirmed' => 'La confirmación de :attribute no coincide.',
    'email' => 'El campo :attribute debe ser una dirección de correo válida.',
    'max' => [
        'string' => 'El campo :attribute no debe superar :max caracteres.',
    ],
    'min' => [
        'string' => 'El campo :attribute debe tener al menos :min caracteres.',
    ],
    'password' => [
        'letters' => 'El campo :attribute debe contener al menos una letra.',
        'mixed' => 'El campo :attribute debe contener al menos una mayúscula y una minúscula.',
        'numbers' => 'El campo :attribute debe contener al menos un número.',
        'symbols' => 'El campo :attribute debe contener al menos un símbolo.',
        'uncompromised' => 'La :attribute aparece en una filtración de datos. Elige una diferente.',
    ],
    'password_bytes' => 'El campo :attribute es demasiado largo: admite hasta :max bytes (las letras acentuadas y los emojis ocupan más de uno).',
    'required' => 'El campo :attribute es obligatorio.',
    'string' => 'El campo :attribute debe ser texto.',

    'attributes' => [
        'email' => 'correo electrónico',
        'name' => 'nombre',
        'password' => 'contraseña',
        'password_confirmation' => 'confirmación de contraseña',
        'remember' => 'recordar sesión',
        'token' => 'token',
    ],

];
