<?php

return [
    'array' => 'El campo :attribute no es válido.',
    'between' => ['numeric' => 'El campo :attribute debe estar entre :min y :max.', 'string' => 'El campo :attribute debe tener entre :min y :max caracteres.'],
    'boolean' => 'El campo :attribute debe ser sí o no.',
    'confirmed' => 'La confirmación de :attribute no coincide.',
    'current_password' => 'La contraseña actual no es correcta.',
    'email' => 'El campo :attribute debe ser un correo válido.',
    'gt' => ['numeric' => 'El campo :attribute debe ser mayor que :value.'],
    'in' => 'El valor elegido en :attribute no es válido.',
    'integer' => 'El campo :attribute debe ser un número entero.',
    'max' => ['numeric' => 'El campo :attribute no puede ser mayor que :max.', 'string' => 'El campo :attribute no puede superar los :max caracteres.'],
    'min' => ['numeric' => 'El campo :attribute debe ser al menos :min.', 'string' => 'El campo :attribute debe tener al menos :min caracteres.'],
    'numeric' => 'El campo :attribute debe ser un número.',
    'regex' => 'El formato de :attribute no es válido.',
    'required' => 'El campo :attribute es obligatorio.',
    'string' => 'El campo :attribute debe ser texto.',
    'unique' => 'Ya existe un registro con ese :attribute.',
    'url' => 'El campo :attribute debe ser un enlace válido (https://...).',

    'attributes' => [
        'email' => 'correo',
        'password' => 'contraseña',
        'password_actual' => 'contraseña actual',
        'nombre' => 'nombre',
        'anio' => 'año',
        'descripcion' => 'descripción',
        'responsable' => 'responsable',
        'categoria' => 'categoría',
        'modalidad' => 'modalidad',
    ],
];
