<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/page_context.php';
require_owner();

$allowedReturns = [
    'index.php',
    'performance.php',
    'projects.php',
    'assign.php',
    'tasks.php',
    'notifications.php',
    'users.php',
    'audit.php',
];

function redirect_with(string $message, string $type = 'success', ?string $target = null, array $allowedReturns = []): void
{
    $destination = $target && in_array($target, $allowedReturns, true) ? $target : 'notifications.php';
    header('Location: ' . $destination . '?msg=' . urlencode($message) . '&type=' . urlencode($type));
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = (string)($_POST['csrf'] ?? '');
    if (!verify_csrf($token)) {
        redirect_with('Invalid request.', 'error', (string)($_POST['return_to'] ?? ''), $allowedReturns);
    }

    $enabled = isset($_POST['enabled']) && $_POST['enabled'] === '1';
    $remindBefore = (int)($_POST['remind_before_days'] ?? 1);
    $remindBefore = max(0, min(10, $remindBefore));
    $sendOverdueDaily = ($_POST['send_overdue_daily'] ?? '1') === '1';
    $emailFrom = trim((string)($_POST['email_from'] ?? ''));
    $existing = load_notifications();
    $settings = [
        'enabled' => $enabled,
        'remind_before_days' => $remindBefore,
        'send_overdue_daily' => $sendOverdueDaily,
        'email_from' => $emailFrom,
        'cron_token' => $existing['cron_token'] ?? bin2hex(random_bytes(12)),
    ];

    if (!save_notifications($settings)) {
        redirect_with('Unable to save notification settings.', 'error', (string)($_POST['return_to'] ?? ''), $allowedReturns);
    }

    redirect_with('Notification settings saved.', 'success', (string)($_POST['return_to'] ?? ''), $allowedReturns);
}

$notifications = load_notifications();
$pageTitle = 'Notifications';
$pageSubtitle = 'Configure email reminders for upcoming and overdue tasks.';
$activeNav = 'notifications';
$autoTasks = '0';
$brandName = 'Performance Calculator';

require __DIR__ . '/partials/layout_start.php';
?>

<?php if ($message !== ''): ?>
  <div class="card notice-card">
    <p class="status <?php echo $messageType === 'error' ? 'error' : 'success'; ?>"><?php echo h($message); ?></p>
  </div>
<?php endif; ?>

<section class="card manage-card">
  <div class="table-header">
    <div>
      <h2>Notification Settings</h2>
      <p class="helper">Configure email reminders for upcoming and overdue tasks.</p>
    </div>
  </div>
  <form class="manage-form" method="post" action="notifications.php">
    <input type="hidden" name="csrf" value="<?php echo h(csrf_token()); ?>">
    <input type="hidden" name="return_to" value="notifications.php">
    <label class="toggle">
      <input type="checkbox" name="enabled" value="1" <?php echo !empty($notifications['enabled']) ? 'checked' : ''; ?>>
      <span>Enable reminders</span>
    </label>
    <div class="field-grid">
      <label>
        <span>Days before due date to remind</span>
        <input type="number" min="0" max="10" name="remind_before_days" value="<?php echo h((string)($notifications['remind_before_days'] ?? 1)); ?>">
      </label>
      <label>
        <span>Send overdue reminders daily</span>
        <select name="send_overdue_daily">
          <option value="1" <?php echo !empty($notifications['send_overdue_daily']) ? 'selected' : ''; ?>>Yes</option>
          <option value="0" <?php echo empty($notifications['send_overdue_daily']) ? 'selected' : ''; ?>>No</option>
        </select>
      </label>
    </div>
    <label>
      <span>Email from address</span>
      <input type="email" name="email_from" value="<?php echo h((string)($notifications['email_from'] ?? '')); ?>" placeholder="no-reply@yourdomain.com">
    </label>
    <p class="helper">Run <code>php reminders.php</code> via cron or call <code>reminders.php?token=<?php echo h((string)($notifications['cron_token'] ?? '')); ?></code>.</p>
    <button class="btn primary" type="submit">Save Settings</button>
  </form>
</section>

<?php
require __DIR__ . '/partials/layout_end.php';
