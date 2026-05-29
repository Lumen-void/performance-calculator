<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/page_context.php';
require_owner();

$pageTitle = 'Performance';
$pageSubtitle = 'Upload tracker files or review task performance and completed project revenue.';
$activeNav = 'performance';
$autoTasks = '1';
$brandName = 'Performance Calculator';

require __DIR__ . '/partials/layout_start.php';
?>

<?php if ($message !== ''): ?>
  <div class="card notice-card">
    <p class="status <?php echo $messageType === 'error' ? 'error' : 'success'; ?>"><?php echo h($message); ?></p>
  </div>
<?php endif; ?>

<section class="card upload-card">
  <form id="uploadForm" class="upload-form">
    <div class="file-input">
      <input id="fileInput" type="file" name="file" accept=".csv,.xlsx" required>
      <div class="file-label">
        <span>Drop CSV or XLSX here</span>
        <small>Max 10MB • Task Tracker sheet auto-detected</small>
      </div>
    </div>
    <button class="btn primary" type="submit">Process File</button>
  </form>
  <div id="status" class="status"></div>
</section>

<section class="results">
  <div class="kpis">
    <div class="card kpi-card">
      <h3>Total Tasks</h3>
      <p id="kpiTotal">--</p>
    </div>
    <div class="card kpi-card">
      <h3>Open Tasks</h3>
      <p id="kpiOpen">--</p>
    </div>
    <div class="card kpi-card">
      <h3>Completed Tasks</h3>
      <p id="kpiCompleted">--</p>
    </div>
    <div class="card kpi-card">
      <h3>Avg Actual Time (Completed)</h3>
      <p id="kpiAvgTime">--</p>
    </div>
  </div>

  <div class="card table-card">
    <div class="table-header">
      <div>
        <h2>Employee Performance</h2>
        <p class="helper">Calculated from completed tasks only.</p>
      </div>
      <div class="controls">
        <label class="toggle">
          <input type="checkbox" id="simpleAvg">
          <span>Use simple average</span>
        </label>
        <label class="toggle">
          <input type="checkbox" id="capPayout" checked>
          <span>Cap payout at 80%</span>
        </label>
        <a id="loadTasksBtn" class="btn ghost" href="#">Load assigned tasks</a>
        <a id="exportBtn" class="btn ghost disabled" href="#" aria-disabled="true">Export CSV</a>
      </div>
    </div>
    <div class="table-wrap">
      <table id="employeeTable">
        <thead>
          <tr>
            <th>Employee</th>
            <th>Total Tasks</th>
            <th>Completed</th>
            <th>Avg Quality</th>
            <th>Avg Performance</th>
            <th>Eligible Tasks</th>
            <th>Monthly Payout %</th>
          </tr>
        </thead>
        <tbody>
          <tr>
            <td colspan="7" class="empty">No performance data yet.</td>
          </tr>
        </tbody>
      </table>
    </div>
  </div>
</section>

<section class="card table-card project-revenue">
  <div class="table-header">
    <div>
      <h2>Project Revenue</h2>
      <p class="helper">Calculated from projects where every task is marked completed.</p>
    </div>
  </div>
  <div class="project-kpis">
    <div class="stat-pill">
      <span>Total projects</span>
      <strong id="kpiProjectsTotal">--</strong>
    </div>
    <div class="stat-pill">
      <span>Completed projects</span>
      <strong id="kpiProjectsCompleted">--</strong>
    </div>
    <div class="stat-pill">
      <span>Completed revenue (INR)</span>
      <strong id="kpiProjectsRevenue">--</strong>
    </div>
  </div>
  <div class="table-wrap">
    <table id="projectTable">
      <thead>
        <tr>
          <th>Client</th>
          <th>Project</th>
          <th>Tasks</th>
          <th>Completed</th>
          <th>Status</th>
          <th>Revenue (INR)</th>
        </tr>
      </thead>
      <tbody>
        <tr>
          <td colspan="6" class="empty">No project data yet.</td>
        </tr>
      </tbody>
    </table>
  </div>
</section>

<?php
require __DIR__ . '/partials/layout_end.php';
