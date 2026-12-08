<?php
require_once __DIR__ . '/../includes/bootstrap.php';
header('Content-Type: application/json; charset=utf-8');
require_login();

function scan_json_error(string $message, int $status = 400): void {
    http_response_code($status);
    echo json_encode(['error' => $message], JSON_UNESCAPED_SLASHES);
    exit;
}

function scan_reverse_geocode(float $latitude, float $longitude): string {
    if (!function_exists('curl_init')) {
        throw new RuntimeException('Location lookup is unavailable on this server.');
    }

    $url = 'https://nominatim.openstreetmap.org/reverse?format=jsonv2&zoom=18&addressdetails=1&lat='
        . rawurlencode((string)$latitude) . '&lon=' . rawurlencode((string)$longitude);
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 8,
        CURLOPT_TIMEOUT => 15,
        CURLOPT_HTTPHEADER => ['Accept: application/json'],
        CURLOPT_USERAGENT => 'TraPic/1.0 (traffic sign reporting application)',
    ]);
    $response = curl_exec($ch);
    $status = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $error = curl_error($ch);
    curl_close($ch);

    if (!is_string($response) || $status !== 200) {
        throw new RuntimeException($error ?: 'Could not identify the upload location. Please try again.');
    }
    $data = json_decode($response, true);
    $address = is_array($data) ? ($data['address'] ?? []) : [];
    if (!is_array($address) || !$address) {
        throw new RuntimeException('No readable address was found for your current location.');
    }

    $parts = [];
    foreach (['road', 'neighbourhood', 'suburb', 'village', 'town', 'city', 'municipality', 'county', 'state'] as $key) {
        $value = trim((string)($address[$key] ?? ''));
        if ($value !== '' && !in_array($value, $parts, true)) $parts[] = $value;
    }
    $country = trim((string)($address['country'] ?? ''));
    if ($country !== '' && !in_array($country, $parts, true)) $parts[] = $country;

    $location = implode(', ', $parts);
    if ($location === '') {
        $location = trim((string)($data['display_name'] ?? ''));
    }
    if ($location === '') {
        throw new RuntimeException('No readable address was found for your current location.');
    }
    return substr($location, 0, 120);
}

$latitude = filter_var($_POST['latitude'] ?? null, FILTER_VALIDATE_FLOAT);
$longitude = filter_var($_POST['longitude'] ?? null, FILTER_VALIDATE_FLOAT);
if ($latitude === false || $longitude === false || $latitude === null || $longitude === null
    || $latitude < -90 || $latitude > 90 || $longitude < -180 || $longitude > 180) {
    scan_json_error('Your current upload location is required. Please allow location access and try again.');
}

try {
    $uploadLocation = scan_reverse_geocode((float)$latitude, (float)$longitude);
} catch (Throwable $e) {
    error_log('TraPic location lookup failed: ' . $e->getMessage());
    scan_json_error('We could not identify your upload location. Check your internet connection and try again.', 503);
}

$f = $_FILES['image'] ?? null;
if (!$f || !isset($f['error']) || $f['error'] !== UPLOAD_ERR_OK) {
    scan_json_error('Choose an image to scan.');
}
if ((int)$f['size'] <= 0 || (int)$f['size'] > 5 * 1024 * 1024) {
    scan_json_error('Image must be smaller than 5MB.');
}
$mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
$extensions = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
$ext = $extensions[$mime] ?? null;
if (!$ext || @getimagesize($f['tmp_name']) === false) {
    scan_json_error('Only valid JPG, PNG or WEBP images are allowed.');
}

$dir = __DIR__ . '/../uploads/';
if (!is_dir($dir) && !mkdir($dir, 0755, true) && !is_dir($dir)) {
    scan_json_error('Upload folder is not available. Please contact the administrator.', 500);
}
$name = 'scan_' . (int)user()['id'] . '_' . bin2hex(random_bytes(6)) . '.' . $ext;
$fullPath = $dir . $name;
if (!move_uploaded_file($f['tmp_name'], $fullPath)) {
    scan_json_error('The image could not be saved. Please try again.', 500);
}

try {
    $url = rtrim((string)(getenv('RECOGNIZER_URL') ?: 'http://python:5000'), '/') . '/predict';
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 8,
        CURLOPT_TIMEOUT => 90,
        CURLOPT_POSTFIELDS => ['image' => new CURLFile($fullPath, $mime, $name)],
    ]);
    $response = curl_exec($ch);
    $curlError = curl_error($ch);
    $status = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    $result = is_string($response) ? json_decode($response, true) : null;
    if (!is_array($result) || $status !== 200) {
        throw new RuntimeException($curlError ?: 'Recognition service returned an invalid response.');
    }

    $label = trim((string)($result['label'] ?? ''));
    $confidence = max(0, min(100, (float)($result['confidence'] ?? 0)));
    $signId = null;
    if ($label !== '') {
        $normalized = strtolower(trim($label));
        $normalized = preg_replace('/[\s_]+/', '-', $normalized);
        $lookup = $pdo->prepare('SELECT id FROM signs WHERE LOWER(slug)=? OR LOWER(name)=? LIMIT 1');
        $lookup->execute([$normalized, strtolower($label)]);
        $signId = $lookup->fetchColumn() ?: null;
        if (!$signId) $label = '';
    }

    $insert = $pdo->prepare('INSERT INTO scans (user_id,sign_id,label,confidence,image_path,location) VALUES (?,?,?,?,?,?)');
    $insert->execute([
        (int)user()['id'],
        $signId,
        $label,
        $confidence,
        'uploads/' . $name,
        $uploadLocation,
    ]);
    echo json_encode(['id' => (int)$pdo->lastInsertId()], JSON_UNESCAPED_SLASHES);
} catch (Throwable $e) {
    @unlink($fullPath);
    error_log('TraPic scan failed: ' . $e->getMessage());
    scan_json_error('Recognition is temporarily unavailable. Please check that the Python service is running, then try again.', 503);
}
