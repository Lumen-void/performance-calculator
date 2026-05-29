<?php
declare(strict_types=1);
require_once __DIR__ . '/../auth.php';
require_once __DIR__ . '/../tasks_lib.php';
require_once __DIR__ . '/../projects_lib.php';
require_once __DIR__ . '/page_helpers.php';

require_login();

$user = current_user();
$isOwner = ($user['role'] ?? '') === 'owner';

[$message, $messageType] = read_flash();

$users = load_users();
$employees = [];
$userMap = [];
foreach ($users as $entry) {
    $username = (string)($entry['username'] ?? '');
    if ($username !== '') {
        $userMap[$username] = $entry;
    }
    if (($entry['role'] ?? '') !== 'owner') {
        $employees[] = $entry;
    }
}
$hasEmployees = count($employees) > 0;

$projects = load_projects();
usort($projects, static function (array $a, array $b): int {
    return strcmp((string)($b['created_at'] ?? ''), (string)($a['created_at'] ?? ''));
});
$projectMap = [];
foreach ($projects as $project) {
    $projectId = (string)($project['id'] ?? '');
    if ($projectId !== '') {
        $projectMap[$projectId] = $project;
    }
}
$canAssignProjects = count($projects) > 0;
$canAssign = $isOwner ? $hasEmployees : false;
