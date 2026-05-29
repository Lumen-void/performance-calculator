<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/page_context.php';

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
    $destination = $target && in_array($target, $allowedReturns, true) ? $target : 'tasks.php';
    header('Location: ' . $destination . '?msg=' . urlencode($message) . '&type=' . urlencode($type));
    exit;
}

function normalize_assignees($input): array
{
    if (!is_array($input)) {
        return [];
    }
    $assignees = [];
    foreach ($input as $value) {
        $name = strtolower(trim((string)$value));
        if ($name !== '') {
            $assignees[$name] = true;
        }
    }
    return array_keys($assignees);
}

function update_subtasks(array $subtasks, array $doneIds, string $username): array
{
    $lookup = array_fill_keys($doneIds, true);
    foreach ($subtasks as &$subtask) {
        if (!isset($subtask['id'])) {
            continue;
        }
        $id = (string)$subtask['id'];
        $completed = $subtask['completed_by'] ?? [];
        if (!is_array($completed)) {
            $completed = [];
        }
        $completed = array_values(array_unique(array_filter($completed, static function ($entry) {
            return $entry !== null && $entry !== '';
        })));
        $hasUser = in_array($username, $completed, true);

        if (isset($lookup[$id]) && !$hasUser) {
            $completed[] = $username;
        }
        if (!isset($lookup[$id]) && $hasUser) {
            $completed = array_values(array_filter($completed, static function ($entry) use ($username) {
                return $entry !== $username;
            }));
        }

        $subtask['completed_by'] = $completed;
    }
    unset($subtask);

    return $subtasks;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = (string)($_POST['csrf'] ?? '');
    $returnTo = (string)($_POST['return_to'] ?? '');
    if (!verify_csrf($token)) {
        redirect_with('Invalid request.', 'error', $returnTo, $allowedReturns);
    }

    $action = (string)($_POST['action'] ?? '');
    $tasks = load_tasks();
    $user = current_user();

    $dataDir = __DIR__ . '/data';
    if (!is_dir($dataDir) || !is_writable($dataDir)) {
        redirect_with('Data directory is not writable. Please fix permissions on /data.', 'error', $returnTo, $allowedReturns);
    }

    if ($action === 'create') {
        require_owner();

        $title = trim((string)($_POST['title'] ?? ''));
        $description = trim((string)($_POST['description'] ?? ''));
        $projectId = trim((string)($_POST['project_id'] ?? ''));
        $assignees = normalize_assignees($_POST['assignees'] ?? []);
        $positionRequired = trim((string)($_POST['position_required'] ?? ''));
        $allocated = (float)($_POST['allocated_time'] ?? 0);
        $weightage = (float)($_POST['performance_weightage'] ?? 0);
        $dueDate = trim((string)($_POST['due_date'] ?? ''));
        $priority = trim((string)($_POST['priority'] ?? 'Medium'));
        $tags = normalize_tags((string)($_POST['tags'] ?? ''));
        $subtasks = normalize_subtasks((string)($_POST['subtasks'] ?? ''));

        if ($title === '' || count($assignees) === 0) {
            redirect_with('Title and at least one assignee are required.', 'error', $returnTo, $allowedReturns);
        }

        $project = null;
        if ($projectId !== '') {
            $project = find_project($projects, $projectId);
            if (!$project) {
                redirect_with('Select a valid client project or leave it blank for internal work.', 'error', $returnTo, $allowedReturns);
            }
        }

        $users = load_users();
        foreach ($assignees as $assignee) {
            if (!find_user($users, $assignee)) {
                redirect_with('Selected assignee does not exist.', 'error', $returnTo, $allowedReturns);
            }
        }

        if ($positionRequired !== '') {
            foreach ($assignees as $assignee) {
                $assigneeUser = find_user($users, $assignee);
                $assigneePosition = strtolower(trim((string)($assigneeUser['position'] ?? '')));
                if ($assigneePosition !== strtolower($positionRequired)) {
                    redirect_with('All assignees must match the required position.', 'error', $returnTo, $allowedReturns);
                }
            }
        }

        $weightage = max(0.0, min(100.0, $weightage));
        if ($allocated < 0) {
            $allocated = 0.0;
        }

        if ($dueDate === '' || strtotime($dueDate) === false) {
            $dueDate = null;
        }

        $allowedPriorities = ['Low', 'Medium', 'High'];
        if (!in_array($priority, $allowedPriorities, true)) {
            $priority = 'Medium';
        }

        $fileResult = store_uploads($_FILES['task_files'] ?? null, 'tasks', 10);
        if (isset($fileResult['error'])) {
            redirect_with($fileResult['error'], 'error', $returnTo, $allowedReturns);
        }

        $taskId = generate_task_id();
        $tasks[] = [
            'id' => $taskId,
            'title' => $title,
            'description' => $description,
            'project_id' => $projectId,
            'position_required' => $positionRequired,
            'assignees' => $assignees,
            'allocated_time' => $allocated,
            'performance_weightage' => $weightage,
            'due_date' => $dueDate,
            'priority' => $priority,
            'tags' => $tags,
            'created_by' => $user['username'] ?? 'owner',
            'created_at' => date('c'),
            'task_files' => $fileResult['files'] ?? [],
            'subtasks' => $subtasks,
            'submissions' => [],
            'comments' => [],
        ];

        if (!save_tasks($tasks)) {
            redirect_with('Unable to save task. Check permissions.', 'error', $returnTo, $allowedReturns);
        }

        log_audit('task_created', $taskId, $user, [
            'assignees' => $assignees,
            'due_date' => $dueDate,
            'project_id' => $projectId,
            'position_required' => $positionRequired,
        ]);

        redirect_with('Task assigned successfully.', 'success', $returnTo, $allowedReturns);
    }

    if ($action === 'submit') {
        $taskId = (string)($_POST['task_id'] ?? '');
        $actual = (float)($_POST['actual_time'] ?? 0);

        if ($taskId === '') {
            redirect_with('Task not found.', 'error', $returnTo, $allowedReturns);
        }

        $index = find_task_index($tasks, $taskId);
        if ($index === null) {
            redirect_with('Task not found.', 'error', $returnTo, $allowedReturns);
        }

        $task = $tasks[$index];
        $username = (string)($user['username'] ?? '');
        $assignees = task_assignees($task);
        $isOwner = ($user['role'] ?? '') === 'owner';

        if (!$isOwner && !in_array($username, $assignees, true)) {
            redirect_with('You do not have access to this task.', 'error', $returnTo, $allowedReturns);
        }

        $existing = task_submission($task, $username);
        if ($existing && !empty($existing['review_date'])) {
            redirect_with('Task is already completed.', 'error', $returnTo, $allowedReturns);
        }

        if ($actual < 0) {
            $actual = 0.0;
        }

        $details = trim((string)($_POST['submission_details'] ?? ''));
        if ($details === '') {
            redirect_with('Please provide submission details.', 'error', $returnTo, $allowedReturns);
        }

        $fileResult = store_uploads($_FILES['submission_files'] ?? null, 'submissions', 10);
        if (isset($fileResult['error'])) {
            redirect_with($fileResult['error'], 'error', $returnTo, $allowedReturns);
        }

        $history = [];
        if ($existing) {
            $history = $existing['history'] ?? [];
            $history[] = [
                'actual_time' => $existing['actual_time'] ?? 0,
                'submitted_at' => $existing['submitted_at'] ?? null,
                'details' => $existing['details'] ?? '',
                'files' => $existing['files'] ?? [],
                'archived_at' => date('c'),
            ];
        }

        $submission = [
            'actual_time' => $actual,
            'submitted_at' => date('c'),
            'details' => $details,
            'files' => $fileResult['files'] ?? [],
            'history' => $history,
            'quality_score' => null,
            'reviewer' => null,
            'review_date' => null,
        ];

        $task['submissions'][$username] = $submission;

        $doneIds = $_POST['subtasks_done'] ?? [];
        if (is_array($doneIds)) {
            $task['subtasks'] = update_subtasks($task['subtasks'] ?? [], $doneIds, $username);
        }

        $tasks[$index] = $task;

        if (!save_tasks($tasks)) {
            redirect_with('Unable to save submission. Check permissions.', 'error', $returnTo, $allowedReturns);
        }

        log_audit('task_submitted', $taskId, $user, ['assignee' => $username]);

        redirect_with('Task submitted successfully.', 'success', $returnTo, $allowedReturns);
    }

    if ($action === 'checklist') {
        $taskId = (string)($_POST['task_id'] ?? '');
        if ($taskId === '') {
            redirect_with('Task not found.', 'error', $returnTo, $allowedReturns);
        }

        $index = find_task_index($tasks, $taskId);
        if ($index === null) {
            redirect_with('Task not found.', 'error', $returnTo, $allowedReturns);
        }

        $task = $tasks[$index];
        $username = (string)($user['username'] ?? '');
        $assignees = task_assignees($task);
        $isOwner = ($user['role'] ?? '') === 'owner';

        if (!$isOwner && !in_array($username, $assignees, true)) {
            redirect_with('You do not have access to this task.', 'error', $returnTo, $allowedReturns);
        }

        $doneIds = $_POST['subtasks_done'] ?? [];
        if (!is_array($doneIds)) {
            $doneIds = [];
        }

        $task['subtasks'] = update_subtasks($task['subtasks'] ?? [], $doneIds, $username);
        $tasks[$index] = $task;

        if (!save_tasks($tasks)) {
            redirect_with('Unable to save checklist. Check permissions.', 'error', $returnTo, $allowedReturns);
        }

        log_audit('checklist_updated', $taskId, $user, ['assignee' => $username]);

        redirect_with('Checklist updated.', 'success', $returnTo, $allowedReturns);
    }

    if ($action === 'review') {
        require_owner();

        $taskId = (string)($_POST['task_id'] ?? '');
        $assignee = strtolower(trim((string)($_POST['assignee'] ?? '')));
        $quality = (float)($_POST['quality_score'] ?? 0);

        if ($taskId === '' || $assignee === '') {
            redirect_with('Task not found.', 'error', $returnTo, $allowedReturns);
        }

        $index = find_task_index($tasks, $taskId);
        if ($index === null) {
            redirect_with('Task not found.', 'error', $returnTo, $allowedReturns);
        }

        $task = $tasks[$index];
        $submission = task_submission($task, $assignee);
        if (!$submission) {
            redirect_with('Submission not found for this assignee.', 'error', $returnTo, $allowedReturns);
        }

        $quality = max(0.0, min(100.0, $quality));

        $submission['quality_score'] = $quality;
        $submission['reviewer'] = $user['display_name'] ?? $user['username'] ?? 'owner';
        $submission['review_date'] = date('Y-m-d');
        $task['submissions'][$assignee] = $submission;

        $tasks[$index] = $task;

        if (!save_tasks($tasks)) {
            redirect_with('Unable to save review. Check permissions.', 'error', $returnTo, $allowedReturns);
        }

        log_audit('task_reviewed', $taskId, $user, ['assignee' => $assignee, 'quality' => $quality]);

        redirect_with('Task marked as completed.', 'success', $returnTo, $allowedReturns);
    }

    if ($action === 'comment') {
        $taskId = (string)($_POST['task_id'] ?? '');
        $comment = trim((string)($_POST['comment'] ?? ''));

        if ($taskId === '' || $comment === '') {
            redirect_with('Comment cannot be empty.', 'error', $returnTo, $allowedReturns);
        }

        $index = find_task_index($tasks, $taskId);
        if ($index === null) {
            redirect_with('Task not found.', 'error', $returnTo, $allowedReturns);
        }

        $task = $tasks[$index];
        $username = (string)($user['username'] ?? '');
        $assignees = task_assignees($task);
        $isOwner = ($user['role'] ?? '') === 'owner';
        if (!$isOwner && !in_array($username, $assignees, true)) {
            redirect_with('You do not have access to this task.', 'error', $returnTo, $allowedReturns);
        }

        $mentions = mentions_from($comment);
        $task['comments'][] = [
            'id' => bin2hex(random_bytes(5)),
            'author' => $username,
            'author_name' => $user['display_name'] ?? $username,
            'message' => $comment,
            'mentions' => $mentions,
            'created_at' => date('c'),
        ];

        $tasks[$index] = $task;

        if (!save_tasks($tasks)) {
            redirect_with('Unable to save comment. Check permissions.', 'error', $returnTo, $allowedReturns);
        }

        log_audit('comment_added', $taskId, $user, ['mentions' => $mentions]);

        redirect_with('Comment added.', 'success', $returnTo, $allowedReturns);
    }

    redirect_with('Unknown action.', 'error', $returnTo, $allowedReturns);
}

$tasks = load_tasks();
$visibleTasks = [];
$username = (string)($user['username'] ?? '');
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

usort($visibleTasks, static function (array $a, array $b): int {
    return strcmp((string)($b['created_at'] ?? ''), (string)($a['created_at'] ?? ''));
});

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

$mentionData = [];
foreach ($users as $entry) {
    $mentionData[] = [
        'username' => (string)($entry['username'] ?? ''),
        'display_name' => (string)($entry['display_name'] ?? ''),
    ];
}
$mentionJson = json_encode($mentionData, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
$mentionJsonSafe = htmlspecialchars($mentionJson ?: '[]', ENT_NOQUOTES, 'UTF-8');

$pageTitle = $isOwner ? 'All Tasks' : 'My Tasks';
$pageSubtitle = $isOwner ? 'Review submissions, add comments, and track outcomes.' : 'Update checklist, submit time, and upload deliverables.';
$activeNav = 'tasks';
$autoTasks = '0';
$brandName = $isOwner ? 'Performance Calculator' : 'Task Portal';

$includeDrawer = true;
$includeMentions = true;

require __DIR__ . '/partials/layout_start.php';
?>

<?php if ($message !== ''): ?>
  <div class="card notice-card">
    <p class="status <?php echo $messageType === 'error' ? 'error' : 'success'; ?>"><?php echo h($message); ?></p>
  </div>
<?php endif; ?>

<section class="card table-card tasks-card">
  <div class="table-header">
    <div>
      <h2><?php echo $isOwner ? 'All Tasks' : 'My Tasks'; ?></h2>
      <p class="helper"><?php echo $isOwner ? 'Review submissions, add comments, and mark tasks as completed.' : 'Update checklist, submit time, and upload deliverables.'; ?></p>
    </div>
  </div>

  <div class="task-layout">
    <aside class="task-sidebar">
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

      <div class="task-filters" id="filters">
        <input type="text" id="filterSearch" placeholder="Search title, description, or project">
        <select id="filterStatus">
          <option value="all">All statuses</option>
          <option value="assigned">Assigned</option>
          <option value="submitted">Submitted</option>
          <option value="completed">Completed</option>
          <option value="overdue">Overdue</option>
        </select>
        <?php if ($isOwner): ?>
          <select id="filterAssignee">
            <option value="all">All assignees</option>
            <?php foreach ($employees as $employee): ?>
              <?php $uname = (string)($employee['username'] ?? ''); ?>
              <option value="<?php echo h($uname); ?>"><?php echo h((string)($employee['display_name'] ?? $uname)); ?></option>
            <?php endforeach; ?>
          </select>
        <?php endif; ?>
        <select id="filterPriority">
          <option value="all">All priorities</option>
          <option value="high">High</option>
          <option value="medium">Medium</option>
          <option value="low">Low</option>
        </select>
        <input type="date" id="filterFrom" title="Due date from">
        <input type="date" id="filterTo" title="Due date to">
        <input type="text" id="filterTags" placeholder="Tag filter">
        <button class="btn ghost" id="filterClear" type="button">Clear</button>
      </div>
    </aside>

    <div class="task-main">
      <div class="task-list" id="taskList">
        <?php if (count($visibleTasks) === 0): ?>
          <div class="empty-state">
            <div class="empty-illustration"></div>
            <h3>No tasks yet</h3>
            <p><?php echo $isOwner ? 'Create your first task to get started.' : 'You have no tasks assigned right now.'; ?></p>
          </div>
        <?php else: ?>
          <?php foreach ($visibleTasks as $task): ?>
            <?php
              $taskId = (string)($task['id'] ?? '');
              $assignees = task_assignees($task);
              $status = $isOwner ? overall_status($task) : task_status_for($task, $username);
              $statusLower = strtolower($status);
              $overdue = task_is_overdue($task, $isOwner ? null : $username);
              $priority = (string)($task['priority'] ?? 'Medium');
              $priorityLower = strtolower($priority);
              $dueDate = task_due_date($task);
              $tags = $task['tags'] ?? [];
              if (!is_array($tags)) {
                  $tags = [];
              }
              $title = (string)($task['title'] ?? '');
              $description = (string)($task['description'] ?? '');
              $projectId = (string)($task['project_id'] ?? '');
              $project = $projectId !== '' && isset($projectMap[$projectId]) ? $projectMap[$projectId] : null;
              $projectLabel = project_label($project, $task);
              $positionRequired = trim((string)($task['position_required'] ?? ''));
              $subtasks = $task['subtasks'] ?? [];
              if (!is_array($subtasks)) {
                  $subtasks = [];
              }
              $comments = $task['comments'] ?? [];
              if (!is_array($comments)) {
                  $comments = [];
              }
              $taskFiles = $task['task_files'] ?? [];
              if (!is_array($taskFiles)) {
                  $taskFiles = [];
              }
              $filterAssignees = implode(',', $assignees);
              $tagLower = implode(',', array_map('strtolower', $tags));
              $searchText = strtolower($title . ' ' . $description . ' ' . $projectLabel);

              $subtaskTotal = count($subtasks);
              $subtaskDone = 0;
              foreach ($subtasks as $subtask) {
                  $completedBy = $subtask['completed_by'] ?? [];
                  if (!is_array($completedBy)) {
                      $completedBy = [];
                  }
                  if ($isOwner) {
                      $subtaskDone += count(array_unique($completedBy));
                  } else {
                      if (in_array($username, $completedBy, true)) {
                          $subtaskDone++;
                      }
                  }
              }
              $subtaskDenom = $isOwner ? max(1, $subtaskTotal * max(1, count($assignees))) : max(1, $subtaskTotal);
              $subtaskPercent = $subtaskTotal === 0 ? 0 : (int)round(($subtaskDone / $subtaskDenom) * 100);

              $submissionCount = 0;
              if ($isOwner) {
                  foreach ($assignees as $assignee) {
                      if (task_submission($task, $assignee)) {
                          $submissionCount++;
                      }
                  }
              } else {
                  $submissionCount = task_submission($task, $username) ? 1 : 0;
              }
            ?>
            <article class="task-card <?php echo $overdue ? 'task-overdue' : ''; ?>" data-status="<?php echo h($statusLower); ?>" data-priority="<?php echo h($priorityLower); ?>" data-assignees="<?php echo h($filterAssignees); ?>" data-due="<?php echo h((string)$dueDate); ?>" data-tags="<?php echo h($tagLower); ?>" data-title="<?php echo h($searchText); ?>" data-title-text="<?php echo h($title); ?>" data-status-text="<?php echo h($status); ?>" data-priority-text="<?php echo h($priority); ?>" data-project-text="<?php echo h($projectLabel); ?>" data-position-text="<?php echo h($positionRequired); ?>" data-assignees-text="<?php echo h(implode(', ', array_map(static function ($name) use ($userMap) {
                return display_name_with_position((string)$name, $userMap);
              }, $assignees))); ?>" data-due-text="<?php echo h($dueDate ? fmt_date($dueDate) : 'No due date'); ?>" data-overdue="<?php echo $overdue ? '1' : '0'; ?>">
              <div class="task-head">
                <div>
                  <h3><?php echo h($title); ?></h3>
                  <?php if ($description !== ''): ?>
                    <p class="task-desc"><?php echo h($description); ?></p>
                  <?php endif; ?>
                  <div class="task-meta-row">
                    <span>Due: <?php echo h($dueDate ? fmt_date($dueDate) : 'No due date'); ?></span>
                    <span>Priority: <?php echo h($priority); ?></span>
                    <span>Allocated: <?php echo h(number_format((float)($task['allocated_time'] ?? 0), 1)); ?> hrs</span>
                  </div>
                  <div class="task-meta-row">
                    <span>Project: <?php echo h($projectLabel); ?></span>
                    <span>Assignees: <?php echo h(implode(', ', array_map(static function ($name) use ($userMap) {
                      return display_name_with_position((string)$name, $userMap);
                    }, $assignees))); ?></span>
                    <?php if ($positionRequired !== ''): ?>
                      <span>Position: <?php echo h($positionRequired); ?></span>
                    <?php endif; ?>
                  </div>
                  <?php if (count($tags) > 0): ?>
                    <div class="tag-list">
                      <?php foreach ($tags as $tag): ?>
                        <span class="tag"><?php echo h($tag); ?></span>
                      <?php endforeach; ?>
                    </div>
                  <?php endif; ?>
                </div>
                <div class="task-state">
                  <span class="badge badge-<?php echo h($statusLower); ?>"><?php echo h($status); ?></span>
                  <?php if ($overdue): ?>
                    <span class="badge badge-overdue">Overdue</span>
                  <?php endif; ?>
                </div>
              </div>

              <div class="task-summary-footer">
                <div class="summary-stats">
                  <span>Attachments: <?php echo h((string)count($taskFiles)); ?></span>
                  <span>Checklist: <?php echo h((string)$subtaskPercent); ?>%</span>
                  <span>Comments: <?php echo h((string)count($comments)); ?></span>
                  <span>Submissions: <?php echo h((string)$submissionCount); ?></span>
                </div>
                <div class="task-actions">
                  <button class="btn ghost" type="button" data-open-task>View details</button>
                </div>
              </div>

              <div class="task-detail" hidden>
                <div class="task-sections">
                  <div class="task-block">
                    <h4>Attachments</h4>
                    <?php if (count($taskFiles) === 0): ?>
                      <p class="helper">No files attached.</p>
                    <?php else: ?>
                      <div class="file-preview-grid">
                        <?php foreach ($taskFiles as $file): ?>
                          <?php $previewType = file_preview_type((string)($file['name'] ?? '')); ?>
                          <?php if ($previewType === 'image'): ?>
                            <a class="file-preview image" href="download.php?task=<?php echo h($taskId); ?>&file=<?php echo h((string)($file['id'] ?? '')); ?>&inline=1" target="_blank" rel="noopener">
                              <img src="download.php?task=<?php echo h($taskId); ?>&file=<?php echo h((string)($file['id'] ?? '')); ?>&inline=1" alt="<?php echo h((string)($file['name'] ?? '')); ?>">
                            </a>
                          <?php elseif ($previewType === 'pdf'): ?>
                            <a class="file-preview pdf" href="download.php?task=<?php echo h($taskId); ?>&file=<?php echo h((string)($file['id'] ?? '')); ?>&inline=1" target="_blank" rel="noopener">PDF</a>
                          <?php endif; ?>
                        <?php endforeach; ?>
                      </div>
                      <ul class="file-list">
                        <?php foreach ($taskFiles as $file): ?>
                          <li>
                            <a href="download.php?task=<?php echo h($taskId); ?>&file=<?php echo h((string)($file['id'] ?? '')); ?>">Download</a>
                            <?php if (is_previewable((string)($file['name'] ?? ''))): ?>
                              <a href="download.php?task=<?php echo h($taskId); ?>&file=<?php echo h((string)($file['id'] ?? '')); ?>&inline=1" target="_blank" rel="noopener">Preview</a>
                            <?php endif; ?>
                            <span class="file-name"><?php echo h((string)($file['name'] ?? 'file')); ?></span>
                          </li>
                        <?php endforeach; ?>
                      </ul>
                    <?php endif; ?>
                  </div>

                  <div class="task-block">
                    <h4>Checklist</h4>
                    <?php if (count($subtasks) === 0): ?>
                      <p class="helper">No checklist items.</p>
                    <?php else: ?>
                      <div class="progress">
                        <div class="progress-bar" style="width: <?php echo h((string)$subtaskPercent); ?>%;"></div>
                      </div>
                      <p class="helper"><?php echo h((string)$subtaskPercent); ?>% complete</p>
                      <?php if (!$isOwner): ?>
                        <form class="task-form" method="post" action="tasks.php">
                          <input type="hidden" name="csrf" value="<?php echo h(csrf_token()); ?>">
                          <input type="hidden" name="action" value="checklist">
                          <input type="hidden" name="task_id" value="<?php echo h($taskId); ?>">
                          <input type="hidden" name="return_to" value="tasks.php">
                          <div class="checklist">
                            <?php foreach ($subtasks as $subtask): ?>
                              <?php
                                $completedBy = $subtask['completed_by'] ?? [];
                                if (!is_array($completedBy)) {
                                    $completedBy = [];
                                }
                                $checked = in_array($username, $completedBy, true);
                              ?>
                              <label>
                                <input type="checkbox" name="subtasks_done[]" value="<?php echo h((string)($subtask['id'] ?? '')); ?>" <?php echo $checked ? 'checked' : ''; ?>>
                                <span><?php echo h((string)($subtask['text'] ?? '')); ?></span>
                              </label>
                            <?php endforeach; ?>
                          </div>
                          <button class="btn ghost" type="submit">Save checklist</button>
                        </form>
                      <?php else: ?>
                        <ul class="checklist">
                          <?php foreach ($subtasks as $subtask): ?>
                            <?php
                              $completedBy = $subtask['completed_by'] ?? [];
                              if (!is_array($completedBy)) {
                                  $completedBy = [];
                              }
                            ?>
                            <li>
                              <span><?php echo h((string)($subtask['text'] ?? '')); ?></span>
                              <?php if (count($completedBy) > 0): ?>
                              <small>Done by: <?php echo h(implode(', ', array_map(static function ($name) use ($userMap) {
                                  return display_name_with_position((string)$name, $userMap);
                                }, $completedBy))); ?></small>
                              <?php endif; ?>
                            </li>
                          <?php endforeach; ?>
                        </ul>
                      <?php endif; ?>
                    <?php endif; ?>
                  </div>

                  <div class="task-block">
                    <h4>Submissions</h4>
                    <?php if ($isOwner): ?>
                      <?php if (count($assignees) === 0): ?>
                        <p class="helper">No assignees.</p>
                      <?php else: ?>
                        <?php foreach ($assignees as $assignee): ?>
                          <?php
                            $submission = task_submission($task, $assignee);
                            $statusForAssignee = task_status_for($task, $assignee);
                          ?>
                          <div class="submission-card">
                            <div class="submission-head">
                            <strong><?php echo h(display_name_with_position($assignee, $userMap)); ?></strong>
                              <span class="badge badge-<?php echo h(strtolower($statusForAssignee)); ?>"><?php echo h($statusForAssignee); ?></span>
                            </div>
                            <?php if ($submission): ?>
                              <div>Actual time: <?php echo h(number_format((float)($submission['actual_time'] ?? 0), 1)); ?> hrs</div>
                              <div>Submitted: <?php echo h(fmt_datetime((string)($submission['submitted_at'] ?? ''))); ?></div>
                              <div>Details: <?php echo h((string)($submission['details'] ?? '')); ?></div>
                              <?php if (!empty($submission['review_date'])): ?>
                                <div>Quality: <?php echo h(number_format((float)($submission['quality_score'] ?? 0), 1)); ?></div>
                                <div>Reviewer: <?php echo h((string)($submission['reviewer'] ?? '')); ?></div>
                                <div>Reviewed: <?php echo h(fmt_date((string)($submission['review_date'] ?? ''))); ?></div>
                              <?php endif; ?>
                              <?php $submissionFiles = $submission['files'] ?? []; ?>
                              <?php if (is_array($submissionFiles) && count($submissionFiles) > 0): ?>
                                <div class="file-preview-grid">
                                  <?php foreach ($submissionFiles as $file): ?>
                                    <?php $previewType = file_preview_type((string)($file['name'] ?? '')); ?>
                                    <?php if ($previewType === 'image'): ?>
                                      <a class="file-preview image" href="download.php?task=<?php echo h($taskId); ?>&file=<?php echo h((string)($file['id'] ?? '')); ?>&inline=1" target="_blank" rel="noopener">
                                        <img src="download.php?task=<?php echo h($taskId); ?>&file=<?php echo h((string)($file['id'] ?? '')); ?>&inline=1" alt="<?php echo h((string)($file['name'] ?? '')); ?>">
                                      </a>
                                    <?php elseif ($previewType === 'pdf'): ?>
                                      <a class="file-preview pdf" href="download.php?task=<?php echo h($taskId); ?>&file=<?php echo h((string)($file['id'] ?? '')); ?>&inline=1" target="_blank" rel="noopener">PDF</a>
                                    <?php endif; ?>
                                  <?php endforeach; ?>
                                </div>
                                <ul class="file-list">
                                  <?php foreach ($submissionFiles as $file): ?>
                                    <li>
                                      <a href="download.php?task=<?php echo h($taskId); ?>&file=<?php echo h((string)($file['id'] ?? '')); ?>">Download</a>
                                      <?php if (is_previewable((string)($file['name'] ?? ''))): ?>
                                        <a href="download.php?task=<?php echo h($taskId); ?>&file=<?php echo h((string)($file['id'] ?? '')); ?>&inline=1" target="_blank" rel="noopener">Preview</a>
                                      <?php endif; ?>
                                      <span class="file-name"><?php echo h((string)($file['name'] ?? 'file')); ?></span>
                                    </li>
                                  <?php endforeach; ?>
                                </ul>
                              <?php endif; ?>
                              <?php if (!empty($submission['history'])): ?>
                                <details class="history">
                                  <summary>Version history (<?php echo h((string)count($submission['history'])); ?>)</summary>
                                  <?php foreach ($submission['history'] as $entry): ?>
                                    <div class="history-entry">
                                      <div>Submitted: <?php echo h(fmt_datetime((string)($entry['submitted_at'] ?? ''))); ?></div>
                                      <div>Details: <?php echo h((string)($entry['details'] ?? '')); ?></div>
                                      <?php $historyFiles = $entry['files'] ?? []; ?>
                                      <?php if (is_array($historyFiles) && count($historyFiles) > 0): ?>
                                        <ul class="file-list">
                                          <?php foreach ($historyFiles as $file): ?>
                                            <li>
                                              <span class="file-name"><?php echo h((string)($file['name'] ?? 'file')); ?></span>
                                            </li>
                                          <?php endforeach; ?>
                                        </ul>
                                      <?php endif; ?>
                                    </div>
                                  <?php endforeach; ?>
                                </details>
                              <?php endif; ?>
                            <?php else: ?>
                              <p class="helper">No submission yet.</p>
                            <?php endif; ?>

                            <?php if ($submission && empty($submission['review_date'])): ?>
                              <form class="task-form" method="post" action="tasks.php">
                                <input type="hidden" name="csrf" value="<?php echo h(csrf_token()); ?>">
                                <input type="hidden" name="action" value="review">
                                <input type="hidden" name="task_id" value="<?php echo h($taskId); ?>">
                                <input type="hidden" name="assignee" value="<?php echo h($assignee); ?>">
                                <input type="hidden" name="return_to" value="tasks.php">
                                <label>
                                  <span>Quality score</span>
                                  <input type="number" step="0.1" min="0" max="100" name="quality_score" required>
                                </label>
                                <button class="btn ghost" type="submit">Mark Completed</button>
                              </form>
                            <?php endif; ?>
                          </div>
                        <?php endforeach; ?>
                      <?php endif; ?>
                    <?php else: ?>
                      <?php
                        $submission = task_submission($task, $username);
                        $statusForAssignee = task_status_for($task, $username);
                      ?>
                      <?php if ($statusForAssignee === 'Completed'): ?>
                        <p class="helper">Task completed and reviewed.</p>
                      <?php else: ?>
                        <form class="task-form" method="post" action="tasks.php" enctype="multipart/form-data">
                          <input type="hidden" name="csrf" value="<?php echo h(csrf_token()); ?>">
                          <input type="hidden" name="action" value="submit">
                          <input type="hidden" name="task_id" value="<?php echo h($taskId); ?>">
                          <input type="hidden" name="return_to" value="tasks.php">
                          <label>
                            <span>Actual time (hrs)</span>
                            <input type="number" step="0.1" min="0" name="actual_time" required>
                          </label>
                          <label>
                            <span>Submission details</span>
                            <textarea name="submission_details" rows="3" required></textarea>
                          </label>
                          <label>
                            <span>Upload files (optional)</span>
                            <input type="file" name="submission_files[]" multiple>
                          </label>
                          <button class="btn ghost" type="submit">Submit Task</button>
                        </form>
                      <?php endif; ?>
                    <?php endif; ?>
                  </div>

                  <div class="task-block">
                    <h4>Comments</h4>
                    <?php if (count($comments) === 0): ?>
                      <p class="helper">No comments yet.</p>
                    <?php else: ?>
                      <ul class="comment-list">
                        <?php foreach ($comments as $comment): ?>
                          <li>
                            <div class="comment-head">
                              <span><?php echo h((string)($comment['author_name'] ?? $comment['author'] ?? '')); ?></span>
                              <span><?php echo h(fmt_datetime((string)($comment['created_at'] ?? ''))); ?></span>
                            </div>
                            <div class="comment-text"><?php echo h((string)($comment['message'] ?? '')); ?></div>
                          </li>
                        <?php endforeach; ?>
                      </ul>
                    <?php endif; ?>
                    <form class="task-form" method="post" action="tasks.php">
                      <input type="hidden" name="csrf" value="<?php echo h(csrf_token()); ?>">
                      <input type="hidden" name="action" value="comment">
                      <input type="hidden" name="task_id" value="<?php echo h($taskId); ?>">
                      <input type="hidden" name="return_to" value="tasks.php">
                      <label>
                        <span>Add comment</span>
                        <textarea name="comment" rows="2" data-mention="1" placeholder="Write a note and mention teammates with @username" required></textarea>
                      </label>
                      <button class="btn ghost" type="submit">Post Comment</button>
                    </form>
                  </div>
                </div>
              </div>
            </article>
          <?php endforeach; ?>
          <div class="empty-state filter-empty" style="display: none;">
            <div class="empty-illustration"></div>
            <h3>No matches</h3>
            <p>Try adjusting your filters.</p>
          </div>
        <?php endif; ?>
      </div>
    </div>
  </div>
</section>

<?php
require __DIR__ . '/partials/layout_end.php';
