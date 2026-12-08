<?php
/**
 * Server-side Supabase Auth client for TraPic.
 * Only the publishable key is used here; never place a service-role key in the app.
 */
function sb_config(): array {
    $url = rtrim((string) getenv('SUPABASE_URL'), '/');
    $key = (string) getenv('SUPABASE_PUBLISHABLE_KEY');
    if ($url === '' || $key === '') {
        throw new RuntimeException('Supabase is not configured. Add SUPABASE_URL and SUPABASE_PUBLISHABLE_KEY to your .env file, then restart Docker.');
    }
    if (!filter_var($url, FILTER_VALIDATE_URL) || !str_starts_with($url, 'https://')) {
        throw new RuntimeException('SUPABASE_URL must be a valid HTTPS project URL.');
    }
    return ['url' => $url, 'key' => $key];
}

function sb_request(string $path, string $method = 'GET', ?array $body = null, ?string $accessToken = null, array $headers = []): array {
    $cfg = sb_config();
    if ($path === '' || $path[0] !== '/') {
        throw new InvalidArgumentException('Supabase API path must begin with /.');
    }
    $requestHeaders = [
        'apikey: ' . $cfg['key'],
        'Authorization: Bearer ' . (($accessToken !== null && $accessToken !== '') ? $accessToken : $cfg['key']),
        'Accept: application/json',
    ];
    if ($body !== null) $requestHeaders[] = 'Content-Type: application/json';

    $ch = curl_init($cfg['url'] . $path);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CUSTOMREQUEST => strtoupper($method),
        CURLOPT_HTTPHEADER => array_merge($requestHeaders, $headers),
        CURLOPT_CONNECTTIMEOUT => 10,
        CURLOPT_TIMEOUT => 30,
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
            ? ($decoded['msg'] ?? $decoded['message'] ?? $decoded['error_description'] ?? $decoded['error'] ?? 'Supabase request failed')
            : 'Supabase request failed';
        if ($status === 400 && stripos((string)$message, 'email not confirmed') !== false) {
            $message = 'Please confirm your email using the link we sent before signing in.';
        }
        throw new RuntimeException($message . ' (HTTP ' . $status . ')');
    }
    if ($status === 204 || $raw === '') return [];
    if (json_last_error() !== JSON_ERROR_NONE) {
        throw new RuntimeException('Supabase returned an unreadable response.');
    }
    return is_array($decoded) ? $decoded : [];
}

function sb_auth_signup(string $email, string $password, string $name): array {
    $appUrl = rtrim((string)(getenv('APP_URL') ?: 'http://localhost:8082'), '/');
    $redirect = rawurlencode($appUrl . '/login.php');
    return sb_request('/auth/v1/signup?redirect_to=' . $redirect, 'POST', [
        'email' => strtolower(trim($email)),
        'password' => $password,
        'data' => ['name' => trim($name)],
    ]);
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

/**
 * Keep the existing MySQL feature tables working while Supabase owns passwords
 * and authentication. The local integer user ID is a private app-data mapping.
 */
function sb_sync_legacy_user(array $profile, PDO $pdo): array {
    $email = strtolower(trim((string)($profile['email'] ?? '')));
    $name = trim((string)($profile['name'] ?? ''));
    $role = (string)($profile['role'] ?? 'user');
    $location = trim((string)($profile['location'] ?? 'Cebu City'));
    if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        throw new RuntimeException('Your Supabase profile is missing a valid email address.');
    }
    if ($name === '') $name = strstr($email, '@', true) ?: 'TraPic User';
    if (!in_array($role, ['user', 'admin'], true)) $role = 'user';
    if ($location === '') $location = 'Cebu City';

    $find = $pdo->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
    $find->execute([$email]);
    $localId = $find->fetchColumn();

    if ($localId) {
        $update = $pdo->prepare('UPDATE users SET name = ?, role = ?, location = ? WHERE id = ?');
        $update->execute([$name, $role, $location, $localId]);
    } else {
        $insert = $pdo->prepare("INSERT INTO users (name,email,password,role,location) VALUES (?,?, '', ?, ?)");
        $insert->execute([$name, $email, $role, $location]);
        $localId = $pdo->lastInsertId();
    }

    $stmt = $pdo->prepare('SELECT id,name,email,role,location,created_at FROM users WHERE id = ?');
    $stmt->execute([$localId]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$user) throw new RuntimeException('Could not initialize your TraPic account. Please try signing in again.');
    return $user;
}

function sb_set_session(array $auth, PDO $pdo): array {
    if (empty($auth['access_token']) || empty($auth['user']['id'])) {
        throw new RuntimeException('Your email may still need confirmation. Check your inbox, then sign in.');
    }
    $profile = sb_get_profile((string)$auth['user']['id'], (string)$auth['access_token']);
    if (!$profile) {
        throw new RuntimeException('Your Supabase account exists, but its TraPic profile was not found. Check that the profile-creation SQL trigger is installed.');
    }
    $legacyUser = sb_sync_legacy_user($profile, $pdo);
    session_regenerate_id(true);
    $_SESSION['sb_user_id'] = (string)$auth['user']['id'];
    $_SESSION['sb_access_token'] = (string)$auth['access_token'];
    $_SESSION['sb_refresh_token'] = $auth['refresh_token'] ?? null;
    $_SESSION['sb_expires_at'] = time() + (int)($auth['expires_in'] ?? 3600);
    $_SESSION['user'] = $legacyUser;
    return $legacyUser;
}

function sb_update_profile(string $name, string $location, PDO $pdo): array {
    $userId = (string)($_SESSION['sb_user_id'] ?? '');
    $token = (string)($_SESSION['sb_access_token'] ?? '');
    if ($userId === '' || $token === '') throw new RuntimeException('Your session expired. Please sign in again.');

    $rows = sb_request(
        '/rest/v1/profiles?id=eq.' . rawurlencode($userId),
        'PATCH',
        ['name' => trim($name), 'location' => trim($location)],
        $token,
        ['Prefer: return=representation']
    );
    if (empty($rows[0])) {
        throw new RuntimeException('Profile was not updated. Check the profiles table update policy in Supabase.');
    }
    $profile = $rows[0];
    $legacyUser = sb_sync_legacy_user($profile, $pdo);
    $_SESSION['user'] = $legacyUser;
    return $legacyUser;
}

function sb_update_password(string $password): void {
    $token = (string)($_SESSION['sb_access_token'] ?? '');
    if ($token === '') throw new RuntimeException('Your session expired. Please sign in again.');
    sb_request('/auth/v1/user', 'PUT', ['password' => $password], $token);
}

function sb_logout(): void {
    $token = $_SESSION['sb_access_token'] ?? null;
    if ($token) {
        try { sb_request('/auth/v1/logout', 'POST', [], $token); } catch (Throwable $ignored) {}
    }
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
    }
    if (session_status() === PHP_SESSION_ACTIVE) session_destroy();
}
