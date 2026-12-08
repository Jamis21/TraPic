<?php
/**
 * Minimal server-side Supabase Auth + PostgREST client for TraPic.
 * Requires PHP cURL and an environment-provided project URL/publishable key.
 * Never put a secret/service_role key in browser code.
 */

function sb_config(): array {
    $url = rtrim((string)getenv('SUPABASE_URL'), '/');
    $key = (string)getenv('SUPABASE_PUBLISHABLE_KEY');
    if ($url === '' || $key === '') {
        throw new RuntimeException('Supabase configuration is missing. Set SUPABASE_URL and SUPABASE_PUBLISHABLE_KEY.');
    }
    return ['url' => $url, 'key' => $key];
}

function sb_request(string $path, string $method = 'GET', ?array $body = null, ?string $accessToken = null, array $headers = []): array {
    $cfg = sb_config();
    $url = $cfg['url'] . $path;
    $ch = curl_init($url);
    $baseHeaders = [
        'apikey: ' . $cfg['key'],
        'Authorization: Bearer ' . ($accessToken ?: $cfg['key']),
        'Accept: application/json',
    ];
    if ($body !== null) $baseHeaders[] = 'Content-Type: application/json';
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CUSTOMREQUEST => strtoupper($method),
        CURLOPT_HTTPHEADER => array_merge($baseHeaders, $headers),
        CURLOPT_CONNECTTIMEOUT => 10,
        CURLOPT_TIMEOUT => 30,
    ]);
    if ($body !== null) curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($body, JSON_UNESCAPED_SLASHES));
    $raw = curl_exec($ch);
    $curlError = curl_error($ch);
    $status = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    if ($raw === false) throw new RuntimeException('Supabase connection failed: ' . $curlError);
    $decoded = json_decode($raw, true);
    if ($status < 200 || $status >= 300) {
        $message = is_array($decoded) ? ($decoded['msg'] ?? $decoded['message'] ?? $decoded['error_description'] ?? $decoded['error'] ?? 'Supabase request failed') : 'Supabase request failed';
        throw new RuntimeException($message . ' (HTTP ' . $status . ')');
    }
    return is_array($decoded) ? $decoded : ['raw' => $raw];
}

function sb_auth_signup(string $email, string $password, string $name): array {
    $cfg = sb_config();
    return sb_request('/auth/v1/signup', 'POST', [
        'email' => strtolower(trim($email)),
        'password' => $password,
        'data' => ['name' => trim($name)],
    ], null, ['X-Client-Info: trapic-php']);
}

function sb_auth_login(string $email, string $password): array {
    return sb_request('/auth/v1/token?grant_type=password', 'POST', [
        'email' => strtolower(trim($email)),
        'password' => $password,
    ]);
}

function sb_get_profile(string $userId, string $accessToken): ?array {
    $id = rawurlencode($userId);
    $rows = sb_request('/rest/v1/profiles?id=eq.' . $id . '&select=id,name,email,role,location,created_at', 'GET', null, $accessToken);
    return $rows[0] ?? null;
}

function sb_set_session(array $auth): array {
    if (empty($auth['access_token']) || empty($auth['user']['id'])) {
        throw new RuntimeException('Email confirmation may be required before you can sign in. Check your inbox.');
    }
    $profile = sb_get_profile((string)$auth['user']['id'], (string)$auth['access_token']);
    if (!$profile) {
        throw new RuntimeException('Your account exists, but its profile was not created. Check that the profile-creation SQL migration has been applied.');
    }
    session_regenerate_id(true);
    $_SESSION['sb_access_token'] = $auth['access_token'];
    $_SESSION['sb_refresh_token'] = $auth['refresh_token'] ?? null;
    $_SESSION['sb_expires_at'] = time() + (int)($auth['expires_in'] ?? 3600);
    $_SESSION['user'] = $profile;
    return $profile;
}

function sb_access_token(): ?string {
    return $_SESSION['sb_access_token'] ?? null;
}

function sb_logout(): void {
    $token = sb_access_token();
    if ($token) {
        try { sb_request('/auth/v1/logout', 'POST', [], $token); } catch (Throwable $ignored) {}
    }
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();
}
