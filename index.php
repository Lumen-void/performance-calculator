<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/page_context.php';

$username = (string)($user['username'] ?? '');
$tasks = load_tasks();
$visibleTasks = [];
foreach ($tasks as $task) {
    if ($isOwner) {
        $visibleTasks[] = $task;
        continue;
    }
    $assignees = task_assignees($task);
    if (in_array($username, $assignees, true)) {
        $visibleTasks[] = $task;
    }
}

$sortedTasks = $visibleTasks;
usort($sortedTasks, static function (array $a, array $b): int {
    return strcmp((string)($b['created_at'] ?? ''), (string)($a['created_at'] ?? ''));
});
$recentTasks = array_slice($sortedTasks, 0, 5);

$taskStats = [
    'total' => count($visibleTasks),
    'assigned' => 0,
    'submitted' => 0,
    'completed' => 0,
    'overdue' => 0,
];
foreach ($visibleTasks as $task) {
    $status = $isOwner ? overall_status($task) : task_status_for($task, $username);
    $statusLower = strtolower($status);
    if ($statusLower === 'completed') {
        $taskStats['completed']++;
    } elseif ($statusLower === 'submitted') {
        $taskStats['submitted']++;
    } else {
        $taskStats['assigned']++;
    }
    if (task_is_overdue($task, $isOwner ? null : $username)) {
        $taskStats['overdue']++;
    }
}

$pageTitle = 'Dashboard';
$pageSubtitle = $isOwner
    ? 'Monitor activity across tasks, performance, and operations.'
    : 'Track your tasks and stay on top of deadlines.';
$activeNav = 'dashboard';
$autoTasks = '0';
$brandName = $isOwner ? 'Performance Calculator' : 'Task Portal';

require __DIR__ . '/partials/layout_start.php';
?>

<?php if ($message !== ''): ?>
  <div class="card notice-card">
    <p class="status <?php echo $messageType === 'error' ? 'error' : 'success'; ?>"><?php echo h($message); ?></p>
  </div>
<?php endif; ?>

<section class="dashboard-grid">
  <div class="card table-card">
    <div class="table-header">
      <div>
        <h2>Task Overview</h2>
        <p class="helper"><?php echo $isOwner ? 'Summary of all task activity.' : 'Summary of your assigned tasks.'; ?></p>
      </div>
    </div>
    <div class="task-summary">
      <div class="stat-pill">
        <span>Total tasks</span>
        <strong><?php echo h((string)$taskStats['total']); ?></strong>
      </div>
      <div class="stat-pill">
        <span>Assigned</span>
        <strong><?php echo h((string)$taskStats['assigned']); ?></strong>
      </div>
      <div class="stat-pill">
        <span>Submitted</span>
        <strong><?php echo h((string)$taskStats['submitted']); ?></strong>
      </div>
      <div class="stat-pill">
        <span>Completed</span>
        <strong><?php echo h((string)$taskStats['completed']); ?></strong>
      </div>
      <div class="stat-pill">
        <span>Overdue</span>
        <strong><?php echo h((string)$taskStats['overdue']); ?></strong>
      </div>
    </div>
    <?php if ($taskStats['total'] === 0): ?>
      <p class="helper">No tasks yet. Create a client project and assign your first task.</p>
    <?php endif; ?>
  </div>

  <div class="card table-card">
    <div class="table-header">
      <div>
        <h2>Quick Actions</h2>
        <p class="helper">Jump straight to the tools you use most.</p>
      </div>
    </div>
    <div class="action-grid">
      <?php if ($isOwner): ?>
        <a class="btn primary" href="assign.php">Assign Task</a>
        <a class="btn ghost" href="projects.php">Client Projects</a>
        <a class="btn ghost" href="performance.php">Performance</a>
        <a class="btn ghost" href="tasks.php">All Tasks</a>
        <a class="btn ghost" href="users.php">Users</a>
      <?php else: ?>
        <a class="btn primary" href="tasks.php">My Tasks</a>
        <a class="btn ghost" href="tasks.php#filters">Filter Tasks</a>
      <?php endif; ?>
    </div>
  </div>
</section>

<section class="card table-card">
  <div class="table-header">
    <div>
      <h2>Recent Tasks</h2>
      <p class="helper"><?php echo $isOwner ? 'Latest tasks across the team.' : 'Your most recent assignments.'; ?></p>
    </div>
  </div>
  <div class="table-wrap">
    <table class="recent-table">
      <thead>
        <tr>
          <th>Task</th>
          <th>Project</th>
          <?php if ($isOwner): ?>
            <th>Assignees</th>
          <?php endif; ?>
          <th>Due</th>
          <th>Status</th>
        </tr>
      </thead>
      <tbody>
        <?php if (count($recentTasks) === 0): ?>
          <tr>
            <td colspan="<?php echo $isOwner ? '5' : '4'; ?>" class="empty">No recent tasks yet.</td>
          </tr>
        <?php else: ?>
          <?php foreach ($recentTasks as $task): ?>
            <?php
              $taskId = (string)($task['id'] ?? '');
              $title = (string)($task['title'] ?? '');
              $dueDate = task_due_date($task);
              $assignees = task_assignees($task);
              $status = $isOwner ? overall_status($task) : task_status_for($task, $username);
              $projectId = (string)($task['project_id'] ?? '');
              $project = $projectId !== '' && isset($projectMap[$projectId]) ? $projectMap[$projectId] : null;
              $projectLabel = project_label($project, $task);
            ?>
            <tr>
              <td><?php echo h($title); ?></td>
              <td><?php echo h($projectLabel); ?></td>
              <?php if ($isOwner): ?>
                <td><?php echo h(implode(', ', array_map(static function ($name) use ($userMap) {
                    return display_name_with_position((string)$name, $userMap);
                }, $assignees))); ?></td>
              <?php endif; ?>
              <td><?php echo h($dueDate ? fmt_date($dueDate) : 'No due date'); ?></td>
              <td><span class="badge badge-<?php echo h(strtolower($status)); ?>"><?php echo h($status); ?></span></td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</section>

<?php
require __DIR__ . '/partials/layout_end.php';
