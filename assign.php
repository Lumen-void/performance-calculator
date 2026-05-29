<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/page_context.php';
require_owner();

$pageTitle = 'Assign Task';
$pageSubtitle = 'Create tasks for client projects or internal work and send them to your team.';
$activeNav = 'assign';
$autoTasks = '0';
$brandName = 'Performance Calculator';

$positions = [];
foreach ($employees as $employee) {
    $position = trim((string)($employee['position'] ?? ''));
    if ($position !== '') {
        $positions[$position] = true;
    }
}
$positions = array_keys($positions);
sort($positions, SORT_NATURAL | SORT_FLAG_CASE);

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
      <h2>Assign Task</h2>
      <p class="helper">Send tasks with priority, due dates, tags, and attachments.</p>
    </div>
  </div>

  <form class="manage-form assign-form" method="post" action="tasks.php" enctype="multipart/form-data">
    <input type="hidden" name="csrf" value="<?php echo h(csrf_token()); ?>">
    <input type="hidden" name="action" value="create">
    <input type="hidden" name="return_to" value="assign.php">
    <div class="assign-grid">
      <div class="assign-main">
        <details class="form-section" open>
          <summary>Details</summary>
          <label>
            <span>Task title</span>
            <input type="text" name="title" required autocomplete="off" id="assignTitle">
          </label>
          <label>
            <span>Description</span>
            <textarea name="description" rows="3" placeholder="Optional details for the employee" id="assignDescription"></textarea>
          </label>
          <label>
            <span>Client project (optional)</span>
            <select name="project_id" id="assignProject">
              <option value="">No client project (internal task)</option>
              <?php foreach ($projects as $project): ?>
                <?php $projectId = (string)($project['id'] ?? ''); ?>
                <option value="<?php echo h($projectId); ?>">
                  <?php echo h((string)($project['client_name'] ?? '')); ?> - <?php echo h((string)($project['project_name'] ?? '')); ?>
                </option>
              <?php endforeach; ?>
            </select>
          </label>
          <label>
            <span>Assign to (multi-select)</span>
            <select name="assignees[]" multiple required id="assignAssignees" <?php echo $hasEmployees ? '' : 'disabled'; ?>>
              <?php foreach ($employees as $employee): ?>
                <?php $uname = (string)($employee['username'] ?? ''); ?>
                <?php $position = trim((string)($employee['position'] ?? '')); ?>
                <option value="<?php echo h($uname); ?>" data-position="<?php echo h($position); ?>">
                  <?php
                    $label = (string)($employee['display_name'] ?? $uname);
                    if ($position !== '') {
                        $label .= ' — ' . $position;
                    }
                    echo h($label);
                  ?>
                </option>
              <?php endforeach; ?>
            </select>
          </label>
          <label>
            <span>Required position (optional)</span>
            <select name="position_required" id="assignPosition">
              <option value="">No position requirement</option>
              <?php foreach ($positions as $position): ?>
                <option value="<?php echo h($position); ?>"><?php echo h($position); ?></option>
              <?php endforeach; ?>
            </select>
          </label>
        </details>

        <details class="form-section" open>
          <summary>Timeline & Priority</summary>
          <div class="field-grid">
            <label>
              <span>Allocated time (hrs)</span>
              <input type="number" step="0.1" min="0" name="allocated_time" required id="assignAllocated">
            </label>
            <label>
              <span>Performance weightage (%)</span>
              <input type="number" step="0.1" min="0" max="100" name="performance_weightage" required id="assignWeightage">
            </label>
          </div>
          <div class="field-grid">
            <label>
              <span>Due date</span>
              <input type="date" name="due_date" id="assignDue">
            </label>
            <label>
              <span>Priority</span>
              <select name="priority" id="assignPriority">
                <option value="Low">Low</option>
                <option value="Medium" selected>Medium</option>
                <option value="High">High</option>
              </select>
            </label>
          </div>
        </details>

        <details class="form-section" open>
          <summary>Checklist & Files</summary>
          <label>
            <span>Tags (comma separated)</span>
            <input type="text" name="tags" placeholder="Design, Copy, Urgent" id="assignTags">
          </label>
          <label>
            <span>Subtasks (one per line)</span>
            <textarea name="subtasks" rows="4" placeholder="Draft outline\nCreate images\nQA review" id="assignSubtasks"></textarea>
          </label>
          <label>
            <span>Task files (any format)</span>
            <input type="file" name="task_files[]" multiple>
          </label>
        </details>
      </div>
      <aside class="assign-side">
        <div class="assign-summary">
          <h4>Task Snapshot</h4>
          <div class="summary-line"><span>Assignees</span><strong id="summaryAssignees">0</strong></div>
          <div class="summary-line"><span>Project</span><strong id="summaryProject">No client project</strong></div>
          <div class="summary-line"><span>Due date</span><strong id="summaryDue">Not set</strong></div>
          <div class="summary-line"><span>Priority</span><strong id="summaryPriority">Medium</strong></div>
          <div class="summary-line"><span>Allocated</span><strong id="summaryAllocated">0 hrs</strong></div>
          <div class="summary-line"><span>Weightage</span><strong id="summaryWeightage">0%</strong></div>
          <div class="summary-line"><span>Position</span><strong id="summaryPosition">Any</strong></div>
        </div>
        <button class="btn primary" type="submit" <?php echo $canAssign ? '' : 'disabled'; ?>>Assign Task</button>
        <?php if (!$canAssign): ?>
          <p class="status error">
            Create at least one employee account before assigning tasks.
          </p>
        <?php endif; ?>
      </aside>
    </div>
  </form>
</section>

<?php
require __DIR__ . '/partials/layout_end.php';
