<?php

return [
    'required' => 'Completa el campo :attribute.', 'required_if' => 'Completa el campo :attribute.', 'required_with' => 'Completa el campo :attribute.',
    'email' => 'Escribe un correo válido.', 'unique' => 'Ya existe un registro con ese valor en :attribute.', 'exists' => 'La opción elegida en :attribute no es válida.', 'in' => 'La opción elegida en :attribute no es válida.',
    'integer' => 'Escribe un número entero en :attribute.', 'numeric' => 'Escribe un número en :attribute.', 'string' => ':attribute debe ser texto.', 'array' => ':attribute debe ser una lista.', 'boolean' => ':attribute debe ser sí o no.',
    'date' => 'Escribe una fecha válida en :attribute.', 'after_or_equal' => ':attribute debe ser igual o posterior a :date.', 'before_or_equal' => ':attribute debe ser igual o anterior a :date.',
    'regex' => 'El formato de :attribute no es correcto.', 'url' => 'Escribe una dirección web completa, con https://.', 'confirmed' => 'La confirmación no coincide.', 'same' => ':attribute y :other deben coincidir.', 'current_password' => 'La contraseña actual no es correcta.',
    'max' => ['numeric' => ':attribute no puede ser mayor que :max.', 'file' => ':attribute no puede pesar más de :max KB.', 'string' => ':attribute no puede tener más de :max caracteres.', 'array' => ':attribute no puede tener más de :max elementos.'],
    'min' => ['numeric' => ':attribute no puede ser menor que :min.', 'file' => ':attribute debe pesar al menos :min KB.', 'string' => ':attribute debe tener al menos :min caracteres.', 'array' => ':attribute debe tener al menos :min elementos.'],
    'size' => ['numeric' => ':attribute debe ser :size.', 'file' => ':attribute debe pesar :size KB.', 'string' => ':attribute debe tener :size caracteres.', 'array' => ':attribute debe tener :size elementos.'],
    'password' => ['letters' => 'Incluye al menos una letra.', 'mixed' => 'Incluye mayúsculas y minúsculas.', 'numbers' => 'Incluye al menos un número.', 'symbols' => 'Incluye al menos un símbolo.', 'uncompromised' => 'Esa contraseña apareció en una filtración; elige otra.'],
    'file' => ':attribute debe ser un archivo.', 'image' => ':attribute debe ser una imagen.', 'mimes' => ':attribute debe ser de tipo: :values.', 'mimetypes' => 'El tipo de archivo de :attribute no se acepta.', 'uploaded' => 'No se pudo subir :attribute.',
    'attributes' => [],
];
