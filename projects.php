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
    $destination = $target && in_array($target, $allowedReturns, true) ? $target : 'projects.php';
    header('Location: ' . $destination . '?msg=' . urlencode($message) . '&type=' . urlencode($type));
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = (string)($_POST['csrf'] ?? '');
    if (!verify_csrf($token)) {
        http_response_code(400);
        echo 'Invalid request.';
        exit;
    }

    $action = (string)($_POST['action'] ?? '');
    $returnTo = (string)($_POST['return_to'] ?? '');
    $dataDir = __DIR__ . '/data';
    if (!is_dir($dataDir) || !is_writable($dataDir)) {
        redirect_with('Data directory is not writable. Please fix permissions on /data.', 'error', $returnTo, $allowedReturns);
    }

    if ($action === 'create') {
        $clientName = trim((string)($_POST['client_name'] ?? ''));
        $projectName = trim((string)($_POST['project_name'] ?? ''));
        $description = trim((string)($_POST['project_description'] ?? ''));
        $projectValueRaw = trim((string)($_POST['project_value'] ?? ''));
        $projectValue = 0.0;
        if ($projectValueRaw !== '') {
            $projectValue = max(0.0, (float)$projectValueRaw);
        }

        if ($clientName === '' || $projectName === '') {
            redirect_with('Client name and project name are required.', 'error', $returnTo, $allowedReturns);
        }

        $clientKey = strtolower($clientName);
        $projectKey = strtolower($projectName);
        foreach ($projects as $project) {
            $existingClient = strtolower((string)($project['client_name'] ?? ''));
            $existingProject = strtolower((string)($project['project_name'] ?? ''));
            if ($existingClient === $clientKey && $existingProject === $projectKey) {
                redirect_with('That client project already exists.', 'error', $returnTo, $allowedReturns);
            }
        }

        $projects[] = [
            'id' => generate_project_id(),
            'client_name' => $clientName,
            'project_name' => $projectName,
            'description' => $description,
            'project_value' => $projectValue,
            'created_by' => $user['username'] ?? 'owner',
            'created_at' => date('c'),
        ];

        if (!save_projects($projects)) {
            redirect_with('Unable to save project. Check permissions.', 'error', $returnTo, $allowedReturns);
        }

        redirect_with('Client project added.', 'success', $returnTo, $allowedReturns);
    }

    redirect_with('Unknown action.', 'error', $returnTo, $allowedReturns);
}

$pageTitle = 'Client Projects';
$pageSubtitle = 'Manage client projects and capture revenue for completed delivery.';
$activeNav = 'projects';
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
      <h2>Client Projects</h2>
      <p class="helper">Add client projects, optional revenue, and link tasks when applicable.</p>
    </div>
  </div>
  <div class="manage-grid">
    <form class="manage-form" method="post" action="projects.php">
      <input type="hidden" name="csrf" value="<?php echo h(csrf_token()); ?>">
      <input type="hidden" name="action" value="create">
      <input type="hidden" name="return_to" value="projects.php">
      <h3>Add Project</h3>
      <label>
        <span>Client name</span>
        <input type="text" name="client_name" required placeholder="e.g. Nova Retail Co.">
      </label>
      <label>
        <span>Project name</span>
        <input type="text" name="project_name" required placeholder="e.g. Website revamp">
      </label>
      <label>
        <span>Project notes (optional)</span>
        <textarea name="project_description" rows="3" placeholder="Key deliverables, milestones, or scope notes"></textarea>
      </label>
      <label>
        <span>Project revenue (INR)</span>
        <input type="number" name="project_value" step="0.01" min="0" placeholder="e.g. 250000">
      </label>
      <button class="btn primary" type="submit">Add Project</button>
    </form>
  </div>

  <div class="table-wrap">
    <table class="project-table">
      <thead>
        <tr>
          <th>Client</th>
          <th>Project</th>
          <th>Notes</th>
          <th>Revenue</th>
          <th>Created</th>
        </tr>
      </thead>
      <tbody>
        <?php if (count($projects) === 0): ?>
          <tr>
            <td colspan="5" class="empty">No client projects yet.</td>
          </tr>
        <?php else: ?>
          <?php foreach ($projects as $project): ?>
            <?php $projectNotes = trim((string)($project['description'] ?? '')); ?>
            <tr>
              <td><?php echo h((string)($project['client_name'] ?? '')); ?></td>
              <td><?php echo h((string)($project['project_name'] ?? '')); ?></td>
              <td><?php echo $projectNotes !== '' ? h($projectNotes) : '-'; ?></td>
              <td><?php echo h(fmt_currency_inr($project['project_value'] ?? null)); ?></td>
              <td><?php echo h(fmt_date((string)($project['created_at'] ?? ''))); ?></td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</section>

<?php
require __DIR__ . '/partials/layout_end.php';
