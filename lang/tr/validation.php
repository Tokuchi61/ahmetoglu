<?php

return [
    'required' => ':attribute alanı zorunludur.',
    'email' => ':attribute geçerli bir e-posta adresi olmalıdır.',
    'unique' => 'Bu :attribute zaten kullanılıyor.',
    'max' => ['string' => ':attribute en fazla :max karakter olmalıdır.'],
    'min' => ['string' => ':attribute en az :min karakter olmalıdır.'],
    'regex' => ':attribute biçimi geçersizdir.',
    'not_in' => 'Seçilen :attribute geçersizdir.',
    'in' => 'Seçilen :attribute geçersizdir.',
    'exists' => 'Seçilen :attribute geçersizdir.',
    'array' => ':attribute bir liste olmalıdır.',
    'string' => ':attribute metin olmalıdır.',
    'confirmed' => ':attribute tekrarı eşleşmiyor.',
    'attributes' => ['name' => 'Ad', 'email' => 'E-posta', 'password' => 'Şifre', 'roles' => 'Roller', 'permissions' => 'İzinler'],
];
