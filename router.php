<?php
declare(strict_types=1);

// PHP's local server does not honor Apache .htaccess. Serve only explicitly
// public endpoints/assets; authenticated downloads go through download.php.
if (PHP_SAPI !== 'cli-server') {
    http_response_code(404);
    exit;
}

$uri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
$path = is_string($uri) ? rawurldecode($uri) : '';
$publicEndpoints = [
    '/', '/index.php', '/login.php', '/logout.php', '/assign.php',
    '/audit.php', '/download.php', '/export.php', '/notifications.php',
    '/performance.php', '/performance_data.php', '/process.php', '/projects.php', '/tasks.php',
    '/upload.php', '/users.php',
];
if (in_array($path, $publicEndpoints, true) ||
    in_array($path, ['/assets/app.js', '/assets/style.css'], true)) {
    return false;
}
http_response_code(404);
echo 'Not found.';
