<?php

return [
    'required' => 'Kailangan ang :attribute.',
    'in' => 'Hindi wasto ang napiling :attribute.',
    'exists' => 'Hindi na umiiral ang napiling :attribute.',
    'integer' => 'Dapat buong numero ang :attribute.',
    'string' => 'Dapat teksto ang :attribute.',
    'confirmed' => 'Hindi magkatugma ang :attribute at ang kumpirmasyon.',
    'current_password' => 'Mali ang kasalukuyang password.',
    'min' => [
        'string' => 'Dapat may hindi bababa sa :min character ang :attribute.',
    ],
    'max' => [
        'string' => 'Hindi dapat lumampas sa :max character ang :attribute.',
    ],
    'password' => [
        'mixed' => 'Dapat may malaki at maliit na titik ang :attribute.',
        'numbers' => 'Dapat may numero ang :attribute.',
        'symbols' => 'Dapat may simbolo ang :attribute.',
    ],
    'attributes' => [
        'name' => 'pangalan',
        'contact_no' => 'numero ng telepono',
        'preferred_language' => 'wika',
        'text_size' => 'laki ng teksto',
        'default_farm_profile_id' => 'default na bukid',
        'password' => 'password',
        'current_password' => 'kasalukuyang password',
        'locale' => 'wika',
    ],
];
