<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Neurophic API Key
    |--------------------------------------------------------------------------
    |
    | A project key (nph_), created on the project's API Keys page in the
    | console. Keep it server-side.
    |
    */

    'api_key' => env('NEUROPHIC_API_KEY'),

    /*
    |--------------------------------------------------------------------------
    | Base URL
    |--------------------------------------------------------------------------
    |
    | Leave null to use the default Neurophic API endpoint.
    |
    */

    'base_url' => env('NEUROPHIC_BASE_URL'),

    /*
    |--------------------------------------------------------------------------
    | Request Timeout
    |--------------------------------------------------------------------------
    |
    | The maximum number of seconds to wait for a Neurophic API response.
    |
    */

    'timeout' => (int) env('NEUROPHIC_TIMEOUT', 30),

];
