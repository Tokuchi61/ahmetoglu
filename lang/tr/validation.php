<?php

return [
    'required' => ':attribute alanı zorunludur.',
    'email' => ':attribute geçerli bir e-posta adresi olmalıdır.',
    'unique' => 'Bu :attribute zaten kullanılıyor.',
    'integer' => ':attribute tam sayı olmalıdır.',
    'distinct' => ':attribute benzersiz olmalıdır.',
    'max' => ['numeric' => ':attribute en fazla :max olabilir.', 'array' => ':attribute en fazla :max öğe içerebilir.', 'string' => ':attribute en fazla :max karakter olmalıdır.'],
    'min' => ['array' => ':attribute en az :min öğe içermelidir.', 'numeric' => ':attribute en az :min olmalıdır.', 'string' => ':attribute en az :min karakter olmalıdır.'],
    'regex' => ':attribute biçimi geçersizdir.',
    'not_in' => 'Seçilen :attribute geçersizdir.',
    'in' => 'Seçilen :attribute geçersizdir.',
    'exists' => 'Seçilen :attribute geçersizdir.',
    'array' => ':attribute bir liste olmalıdır.',
    'string' => ':attribute metin olmalıdır.',
    'confirmed' => ':attribute tekrarı eşleşmiyor.',
    'attributes' => ['name' => 'Ad', 'email' => 'E-posta', 'password' => 'Şifre', 'roles' => 'Roller', 'permissions' => 'İzinler'],
];
