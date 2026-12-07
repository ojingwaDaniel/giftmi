<?php

return [
    'enabled' => (bool) env('LOGISTICS_ENABLED', false),
    'provider' => env('LOGISTICS_PROVIDER', 'shipbubble'),
    'default_delivery_method' => env('LOGISTICS_DEFAULT_DELIVERY_METHOD', 'seller'),
    'enabled_methods' => array_values(array_intersect(
        ['seller', 'shipbubble'],
        array_filter(array_map('trim', explode(',', (string) env('LOGISTICS_ENABLED_METHODS', 'seller,shipbubble')))),
    )),
    'markup_percent' => (float) env('LOGISTICS_MARKUP_PERCENT', 0),
    'handling_fee' => (float) env('LOGISTICS_HANDLING_FEE', 0),
    'quote_lifetime_minutes' => (int) env('LOGISTICS_QUOTE_LIFETIME_MINUTES', 30),
    'scheduling_days' => 7,
    'shipbubble' => [
        'api_key' => env('SHIPBUBBLE_API_KEY'),
        'environment' => env('SHIPBUBBLE_ENV', 'sandbox'),
        'base_url' => env('SHIPBUBBLE_BASE_URL', 'https://api.shipbubble.com/v1'),
        'timeout' => (int) env('SHIPBUBBLE_TIMEOUT', 15),
        'connect_timeout' => (int) env('SHIPBUBBLE_CONNECT_TIMEOUT', 5),
    ],
];
