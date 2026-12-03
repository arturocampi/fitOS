<?php

return [
 'required' => 'El campo :attribute es obligatorio.', 'numeric' => 'El campo :attribute debe ser numérico.',
 'integer' => 'El campo :attribute debe ser un entero.', 'string' => 'El campo :attribute debe ser texto.',
 'date' => 'Introduce una fecha válida para :attribute.', 'date_format' => 'El formato de :attribute debe ser :format.',
 'before_or_equal' => ':attribute debe ser anterior o igual a :date.', 'after_or_equal' => ':attribute debe ser posterior o igual a :date.',
 'confirmed' => 'La confirmación de :attribute no coincide.', 'email' => 'Introduce un correo electrónico válido.',
 'unique' => 'Este :attribute ya está registrado.', 'in' => 'El valor de :attribute no está permitido.',
 'exists' => 'El recurso seleccionado en :attribute no está disponible.', 'timezone' => 'Selecciona una zona horaria válida.',
 'file' => ':attribute debe ser un archivo.', 'mimes' => 'El archivo debe ser PDF, JPG o PNG.', 'mimetypes' => 'El contenido del archivo debe ser PDF, JPG o PNG.',
 'extensions' => 'La extensión debe ser PDF, JPG o PNG.', 'regex' => 'El formato de :attribute no es válido; incluye fecha, hora y zona horaria.',
 'prohibited' => 'No se permite enviar :attribute.', 'accepted' => 'Debes confirmar :attribute.', 'different' => ':attribute debe ser distinto de :other.',
 'max' => ['numeric' => ':attribute no puede ser mayor que :max.', 'string' => ':attribute no puede superar :max caracteres.', 'file' => 'El archivo no puede superar :max KB.'],
 'min' => ['numeric' => ':attribute debe ser al menos :min.', 'string' => ':attribute debe tener al menos :min caracteres.'],
 'gt' => ['numeric' => ':attribute debe ser mayor que :value.'],
 'password' => ['letters' => 'La contraseña debe contener letras.', 'numbers' => 'La contraseña debe contener números.'],
 'attributes' => ['email' => 'correo electrónico','password' => 'contraseña','name' => 'nombre','weight_kg' => 'peso','body_fat_percent' => 'grasa corporal','measured_at' => 'fecha de medición','height_cm' => 'altura','body_measurement_id' => 'medición vinculada','file' => 'archivo','title' => 'título','start_value' => 'valor inicial','target_value' => 'valor objetivo','review_confirmed' => 'la revisión manual'],
];
