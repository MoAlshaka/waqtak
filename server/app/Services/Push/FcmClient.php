<?php

namespace App\Services\Push;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

/**
 * Firebase Cloud Messaging HTTP v1, signed with a service account JSON.
 * No extra package: the OAuth2 assertion is a plain RS256 JWT.
 */
class FcmClient
{
    public function __construct(
        private ?string $credentialsPath = null,
        private ?string $projectId = null,
    ) {}

    public function isConfigured(): bool
    {
        return $this->serviceAccount() !== null;
    }

    /** @return array{ok:bool,error:?string,unregistered:bool} */
    public function send(string $token, array $message): array
    {
        $account = $this->serviceAccount();

        if ($account === null) {
            return ['ok' => false, 'error' => 'fcm_not_configured', 'unregistered' => false];
        }

        $accessToken = $this->accessToken($account);

        if ($accessToken === null) {
            return ['ok' => false, 'error' => 'fcm_auth_failed', 'unregistered' => false];
        }

        $project = $this->projectId ?: ($account['project_id'] ?? '');

        $response = Http::withToken($accessToken)
            ->acceptJson()
            ->timeout(15)
            ->post("https://fcm.googleapis.com/v1/projects/{$project}/messages:send", [
                'message' => array_merge($message, ['token' => $token]),
            ]);

        if ($response->successful()) {
            return ['ok' => true, 'error' => null, 'unregistered' => false];
        }

        $error = $response->json('error.details.0.errorCode')
            ?? $response->json('error.status')
            ?? ('http_'.$response->status());

        return [
            'ok' => false,
            'error' => $error,
            'unregistered' => in_array($error, ['UNREGISTERED', 'INVALID_ARGUMENT', 'NOT_FOUND', 'SENDER_ID_MISMATCH'], true),
        ];
    }

    /** @return array<string, mixed>|null */
    private function serviceAccount(): ?array
    {
        $path = $this->credentialsPath;

        if (! $path || ! is_readable($path)) {
            return null;
        }

        $json = json_decode((string) file_get_contents($path), true);

        if (! is_array($json) || empty($json['client_email']) || empty($json['private_key'])) {
            return null;
        }

        return $json;
    }

    /** @param  array<string, mixed>  $account */
    private function accessToken(array $account): ?string
    {
        $cacheKey = 'fcm:access_token:'.md5((string) $account['client_email']);

        $cached = Cache::get($cacheKey);

        if (is_string($cached) && $cached !== '') {
            return $cached;
        }

        $now = time();
        $header = ['alg' => 'RS256', 'typ' => 'JWT'];
        $claims = [
            'iss' => $account['client_email'],
            'scope' => 'https://www.googleapis.com/auth/firebase.messaging',
            'aud' => $account['token_uri'] ?? 'https://oauth2.googleapis.com/token',
            'iat' => $now,
            'exp' => $now + 3600,
        ];

        $payload = $this->base64Url((string) json_encode($header, JSON_UNESCAPED_SLASHES))
            .'.'.$this->base64Url((string) json_encode($claims, JSON_UNESCAPED_SLASHES));

        $signature = '';
        $signed = openssl_sign($payload, $signature, (string) $account['private_key'], OPENSSL_ALGO_SHA256);

        if (! $signed) {
            return null;
        }

        $assertion = $payload.'.'.$this->base64Url($signature);

        $response = Http::asForm()->timeout(15)->post($claims['aud'], [
            'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
            'assertion' => $assertion,
        ]);

        if (! $response->successful()) {
            return null;
        }

        $token = $response->json('access_token');

        if (! is_string($token) || $token === '') {
            return null;
        }

        Cache::put($cacheKey, $token, 3000);

        return $token;
    }

    private function base64Url(string $value): string
    {
        return rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
    }
}
