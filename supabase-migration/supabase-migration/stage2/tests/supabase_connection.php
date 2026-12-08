<?php
// Temporary smoke test. Delete this file or protect it before public deployment.
require_once __DIR__ . '/../includes/supabase_client.php';
header('Content-Type: text/html; charset=utf-8');
function h($v): string { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
try {
    $signs = trapic_sb_get_signs();
    echo '<!doctype html><html lang="en"><meta charset="utf-8"><title>TraPic Supabase test</title>';
    echo '<body style="font:16px Arial,sans-serif;max-width:900px;margin:40px auto;padding:0 16px">';
    echo '<h1>TraPic – Supabase connection test</h1>';
    echo '<p style="color:green"><strong>Connected successfully.</strong> The public signs table returned ' . count($signs) . ' records.</p>';
    echo '<table border="1" cellpadding="8" cellspacing="0"><thead><tr><th>ID</th><th>Slug</th><th>Name</th><th>Category</th><th>Image path</th></tr></thead><tbody>';
    foreach ($signs as $sign) {
        echo '<tr><td>' . h($sign['id'] ?? '') . '</td><td>' . h($sign['slug'] ?? '') . '</td><td>' . h($sign['name'] ?? '') . '</td><td>' . h($sign['category'] ?? '') . '</td><td>' . h($sign['image'] ?? 'NULL') . '</td></tr>';
    }
    echo '</tbody></table><p>After confirming the connection, remove this temporary test file.</p></body></html>';
} catch (Throwable $e) {
    http_response_code(500);
    echo '<!doctype html><html lang="en"><meta charset="utf-8"><title>TraPic Supabase test</title><body style="font:16px Arial,sans-serif;max-width:900px;margin:40px auto;padding:0 16px">';
    echo '<h1>Supabase connection test failed</h1><p style="color:#b00">' . h($e->getMessage()) . '</p>';
    echo '<p>Check the environment variables and confirm that the Data API is enabled.</p></body></html>';
}
