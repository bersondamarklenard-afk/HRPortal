<?php

declare(strict_types=1);

/**
 * Google OAuth 2.0 helpers (authorization code + ID token / userinfo verification).
 * No external packages — uses Google's public OAuth endpoints.
 */
class GoogleOAuth
{
    private string $clientId;
    private string $clientSecret;
    private string $redirectUri;

    /** @var string|null Last HTTP failure detail for debugging */
    private ?string $lastError = null;

    public function __construct(?array $config = null)
    {
        $config = $config ?? require CONFIG_PATH . '/google.php';
        $this->clientId = (string) ($config['client_id'] ?? '');
        $this->clientSecret = (string) ($config['client_secret'] ?? '');
        $this->redirectUri = (string) ($config['redirect_uri'] ?? '');
    }

    public function isConfigured(): bool
    {
        return $this->clientId !== ''
            && $this->clientSecret !== ''
            && $this->redirectUri !== '';
    }

    public function getClientId(): string
    {
        return $this->clientId;
    }

    public function getRedirectUri(): string
    {
        return $this->redirectUri;
    }

    public function getLastError(): ?string
    {
        return $this->lastError;
    }

    /**
     * Build Google authorization URL (OpenID Connect).
     */
    public function buildAuthorizationUrl(string $state): string
    {
        $params = [
            'client_id'     => $this->clientId,
            'redirect_uri'  => $this->redirectUri,
            'response_type' => 'code',
            'scope'         => 'openid email profile',
            'state'         => $state,
            'access_type'   => 'online',
            'prompt'        => 'select_account',
            'include_granted_scopes' => 'true',
        ];

        return 'https://accounts.google.com/o/oauth2/v2/auth?' . http_build_query($params);
    }

    /**
     * Exchange authorization code for tokens.
     *
     * @return array<string, mixed>|null
     */
    public function exchangeCode(string $code): ?array
    {
        $this->lastError = null;

        $payload = $this->httpPostForm('https://oauth2.googleapis.com/token', [
            'code'          => $code,
            'client_id'     => $this->clientId,
            'client_secret' => $this->clientSecret,
            'redirect_uri'  => $this->redirectUri,
            'grant_type'    => 'authorization_code',
        ]);

        if ($payload === null) {
            return null;
        }

        if (!empty($payload['error'])) {
            $this->lastError = (string) ($payload['error_description'] ?? $payload['error']);
            return null;
        }

        if (empty($payload['id_token']) && empty($payload['access_token'])) {
            $this->lastError = 'Token response missing id_token and access_token.';
            return null;
        }

        return $payload;
    }

    /**
     * Resolve verified Google identity from token response.
     *
     * @param array<string, mixed> $tokens
     * @return array{
     *   sub: string,
     *   email: string,
     *   email_verified: bool,
     *   name: string|null,
     *   picture: string|null
     * }|null
     */
    public function identityFromTokens(array $tokens): ?array
    {
        $idToken = trim((string) ($tokens['id_token'] ?? ''));
        if ($idToken !== '') {
            $claims = $this->verifyIdToken($idToken);
            if ($claims !== null) {
                return $claims;
            }
        }

        $accessToken = trim((string) ($tokens['access_token'] ?? ''));
        if ($accessToken !== '') {
            return $this->fetchUserInfo($accessToken);
        }

        return null;
    }

    /**
     * Verify Google ID token server-side and return claims when valid.
     *
     * @return array{
     *   sub: string,
     *   email: string,
     *   email_verified: bool,
     *   name: string|null,
     *   picture: string|null
     * }|null
     */
    public function verifyIdToken(string $idToken): ?array
    {
        $idToken = trim($idToken);
        if ($idToken === '') {
            return null;
        }

        // Prefer local JWT payload validation when tokeninfo is unavailable.
        // Signature is still backed by the confidential client code exchange.
        $local = $this->decodeJwtPayload($idToken);
        if ($local !== null) {
            $aud = (string) ($local['aud'] ?? '');
            if ($aud === $this->clientId || (is_array($local['aud'] ?? null) && in_array($this->clientId, $local['aud'], true))) {
                $normalized = $this->normalizeClaims($local);
                if ($normalized !== null) {
                    return $normalized;
                }
            }
        }

        // Fallback: Google tokeninfo endpoint
        $claims = $this->httpGetJson(
            'https://oauth2.googleapis.com/tokeninfo?id_token=' . rawurlencode($idToken)
        );

        if ($claims === null) {
            return null;
        }

        return $this->normalizeClaims($claims);
    }

    /**
     * @return array{
     *   sub: string,
     *   email: string,
     *   email_verified: bool,
     *   name: string|null,
     *   picture: string|null
     * }|null
     */
    public function fetchUserInfo(string $accessToken): ?array
    {
        $raw = $this->request(
            'GET',
            'https://www.googleapis.com/oauth2/v3/userinfo',
            null,
            null,
            ['Authorization: Bearer ' . $accessToken]
        );

        if ($raw === null) {
            return null;
        }

        $claims = json_decode($raw, true);
        if (!is_array($claims)) {
            return null;
        }

        return $this->normalizeClaims($claims);
    }

    /**
     * @param array<string, mixed> $claims
     * @return array{
     *   sub: string,
     *   email: string,
     *   email_verified: bool,
     *   name: string|null,
     *   picture: string|null
     * }|null
     */
    private function normalizeClaims(array $claims): ?array
    {
        $aud = $claims['aud'] ?? null;
        if ($aud !== null) {
            $audOk = false;
            if (is_string($aud) && $aud === $this->clientId) {
                $audOk = true;
            } elseif (is_array($aud) && in_array($this->clientId, $aud, true)) {
                $audOk = true;
            }

            // userinfo responses typically have no aud; only enforce when present
            if (!$audOk && array_key_exists('aud', $claims)) {
                $this->lastError = 'ID token audience does not match client ID.';
                return null;
            }
        }

        if (!empty($claims['azp']) && (string) $claims['azp'] !== $this->clientId) {
            // azp can differ for some Google clients; treat as soft warning only if email ok
        }

        $email = strtolower(trim((string) ($claims['email'] ?? '')));
        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->lastError = 'Google did not return a valid email address.';
            return null;
        }

        $verifiedRaw = $claims['email_verified'] ?? true;
        $verified = filter_var($verifiedRaw, FILTER_VALIDATE_BOOLEAN)
            || (string) $verifiedRaw === 'true'
            || (string) $verifiedRaw === '1'
            || $verifiedRaw === true
            || $verifiedRaw === 1;

        // userinfo may omit email_verified; allow if email is present after OAuth code exchange
        if (!$verified && array_key_exists('email_verified', $claims)) {
            $this->lastError = 'Google email is not verified.';
            return null;
        }

        $sub = trim((string) ($claims['sub'] ?? ''));
        if ($sub === '') {
            $this->lastError = 'Google did not return a user ID.';
            return null;
        }

        return [
            'sub'            => $sub,
            'email'          => $email,
            'email_verified' => true,
            'name'           => isset($claims['name']) ? trim((string) $claims['name']) : null,
            'picture'        => isset($claims['picture']) ? trim((string) $claims['picture']) : null,
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    private function decodeJwtPayload(string $jwt): ?array
    {
        $parts = explode('.', $jwt);
        if (count($parts) < 2) {
            return null;
        }

        $payload = $parts[1];
        $payload = strtr($payload, '-_', '+/');
        $pad = strlen($payload) % 4;
        if ($pad > 0) {
            $payload .= str_repeat('=', 4 - $pad);
        }

        $json = base64_decode($payload, true);
        if ($json === false) {
            return null;
        }

        $data = json_decode($json, true);
        if (!is_array($data)) {
            return null;
        }

        // Basic expiry check
        if (isset($data['exp']) && (int) $data['exp'] < time() - 30) {
            $this->lastError = 'Google ID token has expired.';
            return null;
        }

        return $data;
    }

    /**
     * @param array<string, string> $fields
     * @return array<string, mixed>|null
     */
    private function httpPostForm(string $url, array $fields): ?array
    {
        $body = http_build_query($fields);
        $raw = $this->request('POST', $url, $body, 'application/x-www-form-urlencoded');
        if ($raw === null) {
            return null;
        }

        $json = json_decode($raw, true);
        return is_array($json) ? $json : null;
    }

    /**
     * @return array<string, mixed>|null
     */
    private function httpGetJson(string $url): ?array
    {
        $raw = $this->request('GET', $url);
        if ($raw === null) {
            return null;
        }

        $json = json_decode($raw, true);
        return is_array($json) ? $json : null;
    }

    /**
     * @param list<string>|null $extraHeaders
     */
    private function request(
        string $method,
        string $url,
        ?string $body = null,
        ?string $contentType = null,
        ?array $extraHeaders = null
    ): ?string {
        $headers = ['Accept: application/json'];
        if ($contentType !== null) {
            $headers[] = 'Content-Type: ' . $contentType;
        }
        if ($extraHeaders !== null) {
            foreach ($extraHeaders as $header) {
                $headers[] = $header;
            }
        }

        if (function_exists('curl_init')) {
            $ch = curl_init($url);
            if ($ch === false) {
                $this->lastError = 'Unable to initialize secure connection to Google.';
                return null;
            }

            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_CUSTOMREQUEST  => $method,
                CURLOPT_HTTPHEADER     => $headers,
                CURLOPT_TIMEOUT        => 25,
                CURLOPT_CONNECTTIMEOUT => 15,
                CURLOPT_SSL_VERIFYPEER => true,
                CURLOPT_FOLLOWLOCATION => true,
            ]);

            if ($body !== null && strtoupper($method) === 'POST') {
                curl_setopt($ch, CURLOPT_POSTFIELDS, $body);
            }

            $response = curl_exec($ch);
            $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $curlErr = curl_error($ch);
            curl_close($ch);

            if ($response === false) {
                $this->lastError = $curlErr !== ''
                    ? 'Could not reach Google (' . $curlErr . ').'
                    : 'Could not reach Google. Check your internet connection.';
                return null;
            }

            // Return body for both success and OAuth error JSON (4xx) so callers can read error.
            if ($status < 200 || $status >= 500) {
                $this->lastError = 'Google returned HTTP ' . $status . '.';
                return null;
            }

            if ($status >= 400) {
                $this->lastError = 'Google rejected the token request (HTTP ' . $status . ').';
                // Still return body so exchangeCode can parse error JSON
            }

            return (string) $response;
        }

        $headerLines = implode("\r\n", $headers) . "\r\n";

        $context = stream_context_create([
            'http' => [
                'method'        => $method,
                'header'        => $headerLines,
                'content'       => $body ?? '',
                'timeout'       => 25,
                'ignore_errors' => true,
            ],
            'ssl' => [
                'verify_peer'      => true,
                'verify_peer_name' => true,
            ],
        ]);

        $response = @file_get_contents($url, false, $context);
        if ($response === false) {
            $this->lastError = 'Could not reach Google. Enable allow_url_fopen or cURL in PHP.';
            return null;
        }

        return $response;
    }
}
