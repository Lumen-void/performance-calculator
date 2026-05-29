<?php
declare(strict_types=1);

function auth_start(): void
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }
}

function users_file(): string
{
    return __DIR__ . '/data/users.json';
}

function ensure_data_dir(): void
{
    $dir = __DIR__ . '/data';
    if (!is_dir($dir)) {
        mkdir($dir, 0775, true);
    }
}

function default_owner(): array
{
    return [
        'username' => 'owner',
        'display_name' => 'Owner',
        'role' => 'owner',
        'email' => '',
        'password_hash' => password_hash('owner123', PASSWORD_DEFAULT),
        'created_at' => date('c'),
    ];
}

function load_users(): array
{
    ensure_data_dir();
    $path = users_file();

    if (!is_file($path)) {
        $users = [default_owner()];
        file_put_contents($path, json_encode($users, JSON_UNESCAPED_SLASHES));
        return $users;
    }

    $data = json_decode((string)file_get_contents($path), true);
    if (!is_array($data)) {
        $users = [default_owner()];
        file_put_contents($path, json_encode($users, JSON_UNESCAPED_SLASHES));
        return $users;
    }

    return $data;
}

function save_users(array $users): bool
{
    ensure_data_dir();
    $path = users_file();
    return file_put_contents($path, json_encode($users, JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT)) !== false;
}

function find_user(array $users, string $username): ?array
{
    foreach ($users as $user) {
        if (isset($user['username']) && $user['username'] === $username) {
            return $user;
        }
    }
    return null;
}

function current_user(): ?array
{
    auth_start();
    return $_SESSION['user'] ?? null;
}

function set_session_user(array $user): void
{
    auth_start();
    $_SESSION['user'] = [
        'username' => $user['username'],
        'display_name' => $user['display_name'] ?? $user['username'],
        'role' => $user['role'] ?? 'employee',
    ];
}

function require_login(): void
{
    auth_start();
    if (empty($_SESSION['user'])) {
        header('Location: login.php');
        exit;
    }
}

function require_owner(): void
{
    require_login();
    $user = $_SESSION['user'] ?? [];
    if (($user['role'] ?? '') !== 'owner') {
        http_response_code(403);
        echo 'Access denied.';
        exit;
    }
}

function csrf_token(): string
{
    auth_start();
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(16));
    }
    return $_SESSION['csrf'];
}

function verify_csrf(string $token): bool
{
    auth_start();
    return hash_equals($_SESSION['csrf'] ?? '', $token);
}
