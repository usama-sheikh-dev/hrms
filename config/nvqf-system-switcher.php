<?php

return [

    'use_sso' => env('NVQF_SWITCHER_USE_SSO') !== null
        ? filter_var(env('NVQF_SWITCHER_USE_SSO'), FILTER_VALIDATE_BOOLEAN)
        : true,

    'sso_intent' => env('NVQF_SWITCHER_SSO_INTENT', 'role_based'),

];
