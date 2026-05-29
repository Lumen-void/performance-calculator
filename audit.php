<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/page_context.php';
require_owner();

$auditEntries = array_reverse(load_audit());
$auditEntries = array_slice($auditEntries, 0, 80);

$pageTitle = 'Audit Log';
$pageSubtitle = 'Track changes across tasks, reviews, and reminders.';
$activeNav = 'audit';
$autoTasks = '0';
$brandName = 'Performance Calculator';

require __DIR__ . '/partials/layout_start.php';
?>

<?php if ($message !== ''): ?>
  <div class="card notice-card">
    <p class="status <?php echo $messageType === 'error' ? 'error' : 'success'; ?>"><?php echo h($message); ?></p>
  </div>
<?php endif; ?>

<section class="card table-card">
  <div class="table-header">
    <div>
      <h2>Audit Log</h2>
      <p class="helper">Latest actions across tasks, submissions, and reminders.</p>
    </div>
  </div>
  <div class="table-wrap">
    <table class="audit-table">
      <thead>
        <tr>
          <th>Date</th>
          <th>Actor</th>
          <th>Action</th>
          <th>Task ID</th>
          <th>Details</th>
        </tr>
      </thead>
      <tbody>
        <?php if (count($auditEntries) === 0): ?>
          <tr>
            <td colspan="5" class="empty">No audit entries yet.</td>
          </tr>
        <?php else: ?>
          <?php foreach ($auditEntries as $entry): ?>
            <tr>
              <td><?php echo h(fmt_datetime((string)($entry['timestamp'] ?? ''))); ?></td>
              <td><?php echo h((string)($entry['actor']['display_name'] ?? $entry['actor']['username'] ?? 'system')); ?></td>
              <td><?php echo h((string)($entry['action'] ?? '')); ?></td>
              <td><?php echo h((string)($entry['task_id'] ?? '')); ?></td>
              <td><?php echo h(json_encode($entry['meta'] ?? new stdClass())); ?></td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</section>

<?php
require __DIR__ . '/partials/layout_end.php';
