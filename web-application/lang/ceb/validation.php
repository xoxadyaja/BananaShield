<?php

return [
    'required' => 'Kinahanglan ang :attribute.',
    'in' => 'Dili husto ang napiling :attribute.',
    'exists' => 'Wala na ang napiling :attribute.',
    'integer' => 'Kinahanglang tibuok numero ang :attribute.',
    'string' => 'Kinahanglang teksto ang :attribute.',
    'confirmed' => 'Dili magkatakdo ang :attribute ug ang kumpirmasyon.',
    'current_password' => 'Sayop ang kasamtangang password.',
    'min' => [
        'string' => 'Kinahanglang adunay labing menos :min ka karakter ang :attribute.',
    ],
    'max' => [
        'string' => 'Dili molapas og :max ka karakter ang :attribute.',
    ],
    'password' => [
        'mixed' => 'Kinahanglang adunay dagko ug gagmay nga letra ang :attribute.',
        'numbers' => 'Kinahanglang adunay numero ang :attribute.',
        'symbols' => 'Kinahanglang adunay simbolo ang :attribute.',
    ],
    'attributes' => [
        'name' => 'ngalan',
        'contact_no' => 'numero sa telepono',
        'preferred_language' => 'pinulongan',
        'text_size' => 'gidak-on sa teksto',
        'default_farm_profile_id' => 'default nga uma',
        'password' => 'password',
        'current_password' => 'kasamtangang password',
        'locale' => 'pinulongan',
    ],
];
