<?php

$sitekey = env('CLOUDFLARE_TURNSTILE');
$secret = env('CLOUDFLARE_TURNSTILE_SECRET');

// Comma-separated list of frontend hostnames for which siteverify tokens
// are accepted, e.g. "login.example.fr,localhost".
// Production values must not include localhost / 127.0.0.1.
$hostnames = array_values(array_filter(array_map('trim',
    explode(',', (string) env('CLOUDFLARE_TURNSTILE_HOSTNAMES', ''))
)));

return [

    // Public sitekey, embedded in the registration / password reset forms.
    'sitekey' => $sitekey,

    // Secret key, used only server-side for the siteverify call.
    // Never expose it.
    'secret' => $secret,

    // Hostname allowlist validated against the siteverify response.
    'hostnames' => $hostnames,

    // The widget and the siteverify gate are active only when all three
    // variables above are set in the .env file. While disabled, the forms
    // render and submit without CAPTCHA (intended for development only).
    'enabled' => (bool) $sitekey && (bool) $secret && count($hostnames) > 0,

    // Canonical siteverify endpoint.
    'verify_url' => 'https://challenges.cloudflare.com/turnstile/v0/siteverify',

];
