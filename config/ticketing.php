<?php

return [
    'hmac_key' => env('TICKET_HMAC_KEY'),
    'demo_password' => env('DEMO_PASSWORD'),
    'qr_ttl_seconds' => 30,
    'transfer_ttl_minutes' => 5,
    'transfer_max_attempts' => 3,
    'max_tickets_per_event' => 5,
];
