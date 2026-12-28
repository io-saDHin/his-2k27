<?php

namespace App\Services;

use App\Models\PortalUser;
use App\Models\Setting;
use Illuminate\Support\Facades\Http;

/**
 * Push notification dispatcher for the patient portal.
 *
 * Provider via `push.provider` setting:
 *   log – write to laravel log only (default)
 *   fcm – Firebase Cloud Messaging HTTP v1. Requires a service-account
 *         JSON at the path in `push.fcm_credentials` (or base64 in
 *         `push.fcm_credentials_json`). Portal users register their device
 *         token via PUT /portal/device-token.
 */
class PushService
{
    public static function sendToUser(PortalUser $user, string $title, string $body, ?string $link = null): void
    {
        if (! $user->device_token) {
            return;
        }

        $provider = Setting::get('push.provider', 'log');
        if ($provider === 'log') {
            \Log::info("PUSH [{$user->device_token}] {$title}: {$body}");

            return;
        }

        if ($provider === 'fcm') {
            self::sendFcm($user->device_token, $title, $body, $link);
        }
    }

    private static function sendFcm(string $token, string $title, string $body, ?string $link): void
    {
        $creds = self::credentials();
        if (! $creds) {
            throw new \RuntimeException('FCM service account not configured');
        }

        $accessToken = self::fcmAccessToken($creds);

        $response = Http::withToken($accessToken)->post(
            'https://fcm.googleapis.com/v1/projects/'.$creds['project_id'].'/messages:send',
            ['message' => [
                'token' => $token,
                'notification' => ['title' => $title, 'body' => $body],
                'data' => ['link' => $link ?? ''],
            ]]
        );
        $response->throw();
    }

    /** OAuth2 JWT-bearer flow → FCM access token (no firebase-admin SDK needed). */
    private static function fcmAccessToken(array $creds): string
    {
        $now = time();
        $header = ['alg' => 'RS256', 'typ' => 'JWT'];
        $claims = [
            'iss' => $creds['client_email'],
            'scope' => 'https://www.googleapis.com/auth/firebase.messaging',
            'aud' => 'https://oauth2.googleapis.com/token',
            'iat' => $now,
            'exp' => $now + 3600,
        ];
        $b64 = fn ($a) => rtrim(strtr(base64_encode(json_encode($a)), '+/', '-_'), '=');
        $unsigned = $b64($header).'.'.$b64($claims);

        $key = openssl_pkey_get_private($creds['private_key']);
        if (! $key) {
            throw new \RuntimeException('Invalid FCM private key');
        }
        openssl_sign($unsigned, $sig, $key, OPENSSL_ALGO_SHA256);
        $jwt = $unsigned.'.'.rtrim(strtr(base64_encode($sig), '+/', '-_'), '=');

        $response = Http::asForm()->post('https://oauth2.googleapis.com/token', [
            'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
            'assertion' => $jwt,
        ]);
        $response->throw();

        return $response->json('access_token');
    }

    private static function credentials(): ?array
    {
        $path = Setting::get('push.fcm_credentials');
        $json = Setting::get('push.fcm_credentials_json');

        if ($path && is_file($path)) {
            $json = file_get_contents($path);
        }
        if (! $json) {
            return null;
        }

        $creds = json_decode($json, true);

        return ($creds['client_email'] ?? null) && ($creds['private_key'] ?? null)
            ? $creds : null;
    }
}
