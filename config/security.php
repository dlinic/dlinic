<?php

return [
    // Content-Security-Policy: true blocks what the policy does not allow; false only reports it
    // (to /csp-report, logged as "[csp] blocked"). Flip with CSP_ENFORCE in .env + config:cache.
    'csp_enforce' => filter_var(env('CSP_ENFORCE', true), FILTER_VALIDATE_BOOL),
];
