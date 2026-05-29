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
    $destination = $target && in_array($target, $allowedReturns, true) ? $target : 'users.php';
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
    $users = load_users();
    $dataDir = __DIR__ . '/data';
    if (!is_dir($dataDir) || !is_writable($dataDir)) {
        redirect_with('Data directory is not writable. Please fix permissions on /data.', 'error', $returnTo, $allowedReturns);
    }

    if ($action === 'create') {
        $username = strtolower(trim((string)($_POST['username'] ?? '')));
        $displayName = trim((string)($_POST['display_name'] ?? ''));
        $position = trim((string)($_POST['position'] ?? ''));
        $email = trim((string)($_POST['email'] ?? ''));
        $password = (string)($_POST['password'] ?? '');

        if ($username === '' || $password === '') {
            redirect_with('Username and password are required.', 'error', $returnTo, $allowedReturns);
        }

        if (!preg_match('/^[a-z0-9._-]{3,20}$/', $username)) {
            redirect_with('Username must be 3-20 characters and use letters, numbers, dot, underscore, or dash.', 'error', $returnTo, $allowedReturns);
        }

        if (find_user($users, $username)) {
            redirect_with('Username already exists.', 'error', $returnTo, $allowedReturns);
        }

        $users[] = [
            'username' => $username,
            'display_name' => $displayName !== '' ? $displayName : $username,
            'role' => 'employee',
            'position' => $position,
            'email' => $email,
            'password_hash' => password_hash($password, PASSWORD_DEFAULT),
            'created_at' => date('c'),
        ];

        if (!save_users($users)) {
            redirect_with('Unable to save users. Check data folder permissions.', 'error', $returnTo, $allowedReturns);
        }
        redirect_with('Employee account created.', 'success', $returnTo, $allowedReturns);
    }

    if ($action === 'reset') {
        $username = strtolower(trim((string)($_POST['username'] ?? '')));
        $password = (string)($_POST['password'] ?? '');
        if ($username === '' || $password === '') {
            redirect_with('Username and new password are required.', 'error', $returnTo, $allowedReturns);
        }

        foreach ($users as &$entry) {
            if (($entry['username'] ?? '') === $username) {
                $entry['password_hash'] = password_hash($password, PASSWORD_DEFAULT);
                if (!save_users($users)) {
                    redirect_with('Unable to save users. Check data folder permissions.', 'error', $returnTo, $allowedReturns);
                }
                redirect_with('Password updated.', 'success', $returnTo, $allowedReturns);
            }
        }
        unset($entry);

        redirect_with('User not found.', 'error', $returnTo, $allowedReturns);
    }

    if ($action === 'update') {
        $username = strtolower(trim((string)($_POST['username'] ?? '')));
        $email = trim((string)($_POST['email'] ?? ''));
        $position = trim((string)($_POST['position'] ?? ''));

        if ($username === '') {
            redirect_with('Username is required.', 'error', $returnTo, $allowedReturns);
        }

        foreach ($users as &$entry) {
            if (($entry['username'] ?? '') === $username) {
                $entry['email'] = $email;
                $entry['position'] = $position;
                if (!save_users($users)) {
                    redirect_with('Unable to save users. Check data folder permissions.', 'error', $returnTo, $allowedReturns);
                }
                redirect_with('User details updated.', 'success', $returnTo, $allowedReturns);
            }
        }
        unset($entry);

        redirect_with('User not found.', 'error', $returnTo, $allowedReturns);
    }

    if ($action === 'delete') {
        $username = strtolower(trim((string)($_POST['username'] ?? '')));
        $current = current_user();

        if ($username === '' || ($current['username'] ?? '') === $username) {
            redirect_with('Cannot delete this account.', 'error', $returnTo, $allowedReturns);
        }

        $owners = array_filter($users, static function ($entry) {
            return ($entry['role'] ?? '') === 'owner';
        });

        $targetIsOwner = false;
        foreach ($users as $entry) {
            if (($entry['username'] ?? '') === $username && ($entry['role'] ?? '') === 'owner') {
                $targetIsOwner = true;
                break;
            }
        }

        if ($targetIsOwner && count($owners) <= 1) {
            redirect_with('At least one owner account is required.', 'error', $returnTo, $allowedReturns);
        }

        $users = array_values(array_filter($users, static function ($entry) use ($username) {
            return ($entry['username'] ?? '') !== $username;
        }));

        if (!save_users($users)) {
            redirect_with('Unable to save users. Check data folder permissions.', 'error', $returnTo, $allowedReturns);
        }
        redirect_with('User deleted.', 'success', $returnTo, $allowedReturns);
    }

    redirect_with('Unknown action.', 'error', $returnTo, $allowedReturns);
}

$pageTitle = 'User Management';
$pageSubtitle = 'Create employee logins, set positions, reset passwords, or update contact info.';
$activeNav = 'users';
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
      <h2>User Management</h2>
      <p class="helper">Create employee logins, set positions, reset passwords, or update contact info.</p>
    </div>
  </div>

  <div class="manage-grid">
    <form class="manage-form" method="post" action="users.php">
      <input type="hidden" name="csrf" value="<?php echo h(csrf_token()); ?>">
      <input type="hidden" name="action" value="create">
      <input type="hidden" name="return_to" value="users.php">
      <h3>Create Employee</h3>
      <label>
        <span>Username</span>
        <input type="text" name="username" required placeholder="e.g. john.doe" autocomplete="username">
      </label>
      <label>
        <span>Display name</span>
        <input type="text" name="display_name" placeholder="John Doe" autocomplete="name">
      </label>
      <label>
        <span>Position</span>
        <input type="text" name="position" placeholder="e.g. Senior Associate">
      </label>
      <label>
        <span>Email</span>
        <input type="email" name="email" placeholder="user@email.com" autocomplete="email">
      </label>
      <label>
        <span>Temporary password</span>
        <input type="text" name="password" required autocomplete="new-password">
      </label>
      <button class="btn primary" type="submit">Create</button>
    </form>

    <form class="manage-form" method="post" action="users.php">
      <input type="hidden" name="csrf" value="<?php echo h(csrf_token()); ?>">
      <input type="hidden" name="action" value="reset">
      <input type="hidden" name="return_to" value="users.php">
      <h3>Reset Password</h3>
      <label>
        <span>Username</span>
        <input type="text" name="username" required autocomplete="username">
      </label>
      <label>
        <span>New password</span>
        <input type="text" name="password" required autocomplete="new-password">
      </label>
      <button class="btn ghost" type="submit">Reset</button>
    </form>

    <form class="manage-form" method="post" action="users.php">
      <input type="hidden" name="csrf" value="<?php echo h(csrf_token()); ?>">
      <input type="hidden" name="action" value="update">
      <input type="hidden" name="return_to" value="users.php">
      <h3>Update Details</h3>
      <label>
        <span>Username</span>
        <input type="text" name="username" required autocomplete="username">
      </label>
      <label>
        <span>Position</span>
        <input type="text" name="position" placeholder="e.g. Manager">
      </label>
      <label>
        <span>Email</span>
        <input type="email" name="email" placeholder="user@email.com" autocomplete="email">
      </label>
      <button class="btn ghost" type="submit">Update</button>
    </form>
  </div>

  <div class="table-wrap">
    <table class="user-table">
      <thead>
        <tr>
          <th>Employee</th>
          <th>Username</th>
          <th>Position</th>
          <th>Email</th>
          <th>Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php if (count($employees) === 0): ?>
          <tr>
            <td colspan="5" class="empty">No employee accounts yet.</td>
          </tr>
        <?php else: ?>
          <?php foreach ($employees as $employee): ?>
            <tr>
              <td><?php echo h((string)($employee['display_name'] ?? $employee['username'])); ?></td>
              <td><?php echo h((string)($employee['username'] ?? '')); ?></td>
              <td><?php echo h((string)($employee['position'] ?? '-')); ?></td>
              <td><?php echo h((string)($employee['email'] ?? '')); ?></td>
              <td>
                <form method="post" action="users.php" class="inline-form">
                  <input type="hidden" name="csrf" value="<?php echo h(csrf_token()); ?>">
                  <input type="hidden" name="action" value="delete">
                  <input type="hidden" name="username" value="<?php echo h((string)($employee['username'] ?? '')); ?>">
                  <input type="hidden" name="return_to" value="users.php">
                  <button class="btn ghost" type="submit">Delete</button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</section>

<?php
require __DIR__ . '/partials/layout_end.php';
