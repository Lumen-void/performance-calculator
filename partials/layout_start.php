<?php
$autoTasks = $autoTasks ?? '0';
$pageTitle = $pageTitle ?? 'Dashboard';
$pageSubtitle = $pageSubtitle ?? '';
$activeNav = $activeNav ?? '';
$brandName = $brandName ?? ((($user['role'] ?? '') === 'owner') ? 'Performance Calculator' : 'Task Portal');
$roleLabel = (string)($user['role'] ?? 'employee');
$displayName = (string)($user['display_name'] ?? 'User');

$navItems = [];
if (!empty($isOwner)) {
    $navItems = [
        ['key' => 'dashboard', 'label' => 'Dashboard', 'href' => 'index.php'],
        ['key' => 'performance', 'label' => 'Performance', 'href' => 'performance.php'],
        ['key' => 'projects', 'label' => 'Client Projects', 'href' => 'projects.php'],
        ['key' => 'assign', 'label' => 'Assign Task', 'href' => 'assign.php'],
        ['key' => 'tasks', 'label' => 'Tasks', 'href' => 'tasks.php'],
        ['key' => 'notifications', 'label' => 'Notifications', 'href' => 'notifications.php'],
        ['key' => 'users', 'label' => 'Users', 'href' => 'users.php'],
        ['key' => 'audit', 'label' => 'Audit Log', 'href' => 'audit.php'],
    ];
} else {
    $navItems = [
        ['key' => 'dashboard', 'label' => 'Dashboard', 'href' => 'index.php'],
        ['key' => 'tasks', 'label' => 'Tasks', 'href' => 'tasks.php'],
    ];
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?php echo h($pageTitle); ?> · <?php echo h($brandName); ?></title>
  <meta name="robots" content="noindex,nofollow">
  <link rel="stylesheet" href="assets/style.css">
</head>
<body data-role="<?php echo h($roleLabel); ?>" data-auto-tasks="<?php echo h((string)$autoTasks); ?>">
  <div class="ambient-layer"></div>
  <div class="layout">
    <aside class="sidebar">
      <div class="sidebar-brand">
        <img class="brand-logo" src="../imagesandlogo/jsalogo.png" alt="JSA India">
      </div>
      <nav class="sidebar-nav">
        <?php foreach ($navItems as $item): ?>
          <a class="nav-link <?php echo $activeNav === $item['key'] ? 'active' : ''; ?>" href="<?php echo h($item['href']); ?>">
            <?php echo h($item['label']); ?>
          </a>
        <?php endforeach; ?>
      </nav>
    </aside>

    <main class="page">
      <header class="hero">
        <div>
          <div class="brand"><?php echo h($pageTitle); ?></div>
          <?php if ($pageSubtitle !== ''): ?>
            <p class="subtitle"><?php echo h($pageSubtitle); ?></p>
          <?php endif; ?>
        </div>
        <div class="user-pill">
          <div>
            <strong><?php echo h($displayName); ?></strong>
            <span><?php echo h($roleLabel); ?></span>
          </div>
          <a class="btn ghost" href="logout.php">Logout</a>
        </div>
      </header>
