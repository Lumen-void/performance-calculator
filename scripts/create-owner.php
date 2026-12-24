<?php
declare(strict_types=1);

// This entry point is deliberately unavailable over HTTP.
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require_once __DIR__ . '/../auth.php';

$username = strtolower(trim($argv[1] ?? ''));
if (count($argv) !== 2 || !preg_match('/^[a-z0-9._-]{3,20}$/', $username)) {
    fwrite(STDERR, "Usage: php scripts/create-owner.php <username (3–20 letters, digits, dots, underscores or dashes)>\n");
    exit(1);
}

umask(0077);
ensure_data_dir();
$accountPath = users_file();
// Check for existing data (including invalid JSON or a symlink), then use
// exclusive creation to prevent concurrent provisioning from overwriting it.
if (file_exists($accountPath) || is_link($accountPath)) {
    fwrite(STDERR, "Account storage already exists. Existing accounts were not changed.\n");
    exit(1);
}

// Generate a unique password locally; no password travels in CLI arguments.
$password = bin2hex(random_bytes(16));
$users = [[
    'username' => $username,
    'display_name' => 'Owner',
    'role' => 'owner',
    'email' => '',
    'password_hash' => password_hash($password, PASSWORD_DEFAULT),
    'created_at' => date('c'),
]];
$payload = json_encode($users, JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT) . "\n";
$handle = @fopen($accountPath, 'x');
if ($handle === false) {
    fwrite(STDERR, "Could not create account storage exclusively. No account was overwritten.\n");
    exit(1);
}
$written = fwrite($handle, $payload);
$flushed = fflush($handle);
fclose($handle);
if ($written !== strlen($payload) || !$flushed) {
    // Fail closed: keep the incomplete store for inspection rather than
    // silently deleting or replacing evidence of a storage failure.
    fwrite(STDERR, "Account storage write failed. Inspect it before retrying setup.\n");
    exit(1);
}

echo "Owner account created. Save this generated password in your password manager; it will not be shown again.\n";
echo "Username: {$username}\nPassword: {$password}\n";
