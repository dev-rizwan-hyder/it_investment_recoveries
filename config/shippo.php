<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Shippo API Key
    |--------------------------------------------------------------------------
    |
    | Obtain your Shippo API key from the Shippo dashboard.
    | Set SHIPPO_API_KEY in your .env file.
    |
    */

    'api_key' => env('SHIPPO_API_KEY'),

    /*
    |--------------------------------------------------------------------------
    | Shippo API Base URL
    |--------------------------------------------------------------------------
    */

    'base_url' => env('SHIPPO_BASE_URL', 'https://api.goshippo.com'),

    /*
    |--------------------------------------------------------------------------
    | Shippo From Address (default shipper)
    |--------------------------------------------------------------------------
    */

    'from_name' => env('SHIPPO_FROM_NAME'),
    'from_street1' => env('SHIPPO_FROM_STREET1'),
    'from_city' => env('SHIPPO_FROM_CITY'),
    'from_state' => env('SHIPPO_FROM_STATE'),
    'from_zip' => env('SHIPPO_FROM_ZIP'),
    'from_country' => env('SHIPPO_FROM_COUNTRY', 'US'),

];
