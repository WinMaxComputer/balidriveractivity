<?php

$phone = '+62 853-5305-9998';

return [
    'phone' => $phone,
    'whatsapp' => preg_replace('/\D/', '', $phone),
];
