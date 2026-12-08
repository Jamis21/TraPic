<?php
/**
 * TraPic Stage 2: small server-side Supabase REST client.
 * Uses the project's publishable key and, when supplied, the signed-in user's
 * access token. Never put a secret/service_role key in a browser or repository.
 */
function trapic_sb_config(): array {
    $url = rtrim((string) getenv('SUPABASE_URL'), '/');
    $key = (string) getenv('SUPABASE_PUBLISHABLE_KEY');
    if ($url === '' || $key === '') {
        throw new RuntimeException('Missing SUPABASE_URL or SUPABASE_PUBLISHABLE_KEY environment variable.');
    }
    if (!filter_var($url, FILTER_VALIDATE_URL) || !str_starts_with($url, 'https://')) {
        throw new RuntimeException('SUPABASE_URL must be a valid HTTPS project URL.');
    }
    return ['url' => $url, 'key' => $key];
}

function trapic_sb_request(string $path, string $method = 'GET', ?array $body = null, ?string $accessToken = null, array $extraHeaders = []): array {
    $cfg = trapic_sb_config();
    if ($path === '' || $path[0] !== '/') {
        throw new InvalidArgumentException('Supabase API path must begin with /.');
    }
    $headers = [
    'apikey: ' . $cfg['key'],
    'Accept: application/json',
    ];

    if ($accessToken !== null && $accessToken !== '') {
        $headers[] = 'Authorization: Bearer ' . $accessToken;
    }

    if ($body !== null) {
        $headers[] = 'Content-Type: application/json';
    }
    $ch = curl_init($cfg['url'] . $path);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CUSTOMREQUEST => strtoupper($method),
        CURLOPT_HTTPHEADER => array_merge($headers, $extraHeaders),
        CURLOPT_CONNECTTIMEOUT => 10,
        CURLOPT_TIMEOUT => 25,
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_SSL_VERIFYHOST => 2,
    ]);
    if ($body !== null) {
        $json = json_encode($body, JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $json);
    }
    $raw = curl_exec($ch);
    $curlError = curl_error($ch);
    $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    if ($raw === false) throw new RuntimeException('Could not connect to Supabase: ' . $curlError);
    $decoded = json_decode($raw, true);
    if ($status < 200 || $status >= 300) {
        $message = is_array($decoded)
            ? ($decoded['message'] ?? $decoded['msg'] ?? $decoded['error_description'] ?? $decoded['error'] ?? 'Supabase request failed')
            : 'Supabase request failed';
        throw new RuntimeException($message . ' (HTTP ' . $status . ')');
    }
    if ($raw === '' || $status === 204) return [];
    if (json_last_error() !== JSON_ERROR_NONE) throw new RuntimeException('Supabase returned an unreadable response.');
    return is_array($decoded) ? $decoded : [];
}

/** Public catalog read: public.signs has an anon/authenticated SELECT policy. */
function trapic_sb_get_signs(): array {
    return trapic_sb_request('/rest/v1/signs?select=id,slug,name,category,image&order=id.asc');
}
