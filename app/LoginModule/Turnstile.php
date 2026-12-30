<?php

namespace App\LoginModule;

use Illuminate\Http\Request;

/**
 * Cloudflare Turnstile verification.
 *
 * Validates the cf-turnstile-response token of an incoming request through
 * the canonical siteverify endpoint: browser -> this backend -> Cloudflare.
 * Fails closed (HTTP 403) on missing/invalid tokens, network errors,
 * unexpected actions or hostnames outside the configured allowlist.
 */
class Turnstile {

    const TOKEN_MAX_LENGTH = 2048;
    const TIMEOUT = 10; // seconds

    /**
     * Gate an incoming request on a successful siteverify result for the
     * expected action. Aborts with 403 unless everything checks out.
     *
     * @param Request $request
     * @param string $expected_action stable action of the protected surface
     * @return void
     */
    public function verify(Request $request, $expected_action) {
        // Inactive until sitekey, secret and hostname allowlist are all
        // configured: no widget is rendered, so nothing to verify.
        if(!config('turnstile.enabled')) {
            return;
        }

        $token = $request->input('cf-turnstile-response');
        $secret = config('turnstile.secret');
        $hostnames = config('turnstile.hostnames', []);

        if(!is_string($token) || !strlen($token) || strlen($token) > self::TOKEN_MAX_LENGTH
            || !is_string($secret) || !strlen($secret)
            || !is_array($hostnames) || !count($hostnames)) {
            abort(403, 'forbidden');
        }

        $result = null;
        try {
            $client = new \GuzzleHttp\Client();
            $response = $client->post(config('turnstile.verify_url'), [
                'form_params' => [
                    'secret' => $secret,
                    'response' => $token,
                    'remoteip' => $request->ip(),
                ],
                'timeout' => self::TIMEOUT,
                'connect_timeout' => self::TIMEOUT,
                'http_errors' => false,
            ]);
            if($response->getStatusCode() == 200) {
                $result = json_decode($response->getBody(), true);
            }
        } catch(\Exception $e) {
            abort(403, 'forbidden');
        }

        if(!is_array($result)
            || empty($result['success'])
            || (($result['action'] ?? null) !== $expected_action)
            || !in_array(($result['hostname'] ?? ''), $hostnames, true)) {
            abort(403, 'forbidden');
        }
    }

}
