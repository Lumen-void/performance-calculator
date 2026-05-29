const state = {
  token: null,
  source: null,
  kpis: null,
  employeeStats: [],
  projectKpis: null,
  projectStats: [],
};

const fileInput = document.getElementById('fileInput');
const uploadForm = document.getElementById('uploadForm');
const statusEl = document.getElementById('status');
const exportBtn = document.getElementById('exportBtn');
const loadTasksBtn = document.getElementById('loadTasksBtn');
const simpleAvgToggle = document.getElementById('simpleAvg');
const capToggle = document.getElementById('capPayout');

const kpiTotal = document.getElementById('kpiTotal');
const kpiOpen = document.getElementById('kpiOpen');
const kpiCompleted = document.getElementById('kpiCompleted');
const kpiAvgTime = document.getElementById('kpiAvgTime');
const kpiProjectsTotal = document.getElementById('kpiProjectsTotal');
const kpiProjectsCompleted = document.getElementById('kpiProjectsCompleted');
const kpiProjectsRevenue = document.getElementById('kpiProjectsRevenue');
const tableBody = document.querySelector('#employeeTable tbody');
const projectTableBody = document.querySelector('#projectTable tbody');
const taskList = document.getElementById('taskList');
const filterSearch = document.getElementById('filterSearch');
const filterStatus = document.getElementById('filterStatus');
const filterAssignee = document.getElementById('filterAssignee');
const filterPriority = document.getElementById('filterPriority');
const filterFrom = document.getElementById('filterFrom');
const filterTo = document.getElementById('filterTo');
const filterTags = document.getElementById('filterTags');
const filterClear = document.getElementById('filterClear');
const drawer = document.getElementById('taskDrawer');
const drawerOverlay = document.getElementById('drawerOverlay');
const drawerClose = document.getElementById('drawerClose');
const drawerTitle = document.getElementById('drawerTitle');
const drawerMeta = document.getElementById('drawerMeta');
const drawerBadges = document.getElementById('drawerBadges');
const drawerContent = document.getElementById('drawerContent');

const assignAssignees = document.getElementById('assignAssignees');
const assignProject = document.getElementById('assignProject');
const assignPosition = document.getElementById('assignPosition');
const assignDue = document.getElementById('assignDue');
const assignPriority = document.getElementById('assignPriority');
const assignAllocated = document.getElementById('assignAllocated');
const assignWeightage = document.getElementById('assignWeightage');
const summaryAssignees = document.getElementById('summaryAssignees');
const summaryProject = document.getElementById('summaryProject');
const summaryDue = document.getElementById('summaryDue');
const summaryPriority = document.getElementById('summaryPriority');
const summaryAllocated = document.getElementById('summaryAllocated');
const summaryWeightage = document.getElementById('summaryWeightage');
const summaryPosition = document.getElementById('summaryPosition');

const mentionDataEl = document.getElementById('mentionData');
let mentionUsers = [];
if (mentionDataEl) {
  try {
    mentionUsers = JSON.parse(mentionDataEl.textContent || '[]');
  } catch (error) {
    mentionUsers = [];
  }
}

function setStatus(message, type = '') {
  if (!statusEl) {
    return;
  }
  statusEl.textContent = message;
  statusEl.className = 'status' + (type ? ` ${type}` : '');
}

function formatNumber(value, decimals = 2) {
  const num = Number.isFinite(value) ? value : 0;
  return num.toFixed(decimals);
}

function formatInteger(value) {
  const num = Number.isFinite(value) ? value : 0;
  return Math.round(num).toString();
}

function formatCurrency(value) {
  const num = Number.isFinite(value) ? value : 0;
  return `INR ${num.toLocaleString('en-IN', { minimumFractionDigits: 0, maximumFractionDigits: 2 })}`;
}

function computeMetrics(stat, options) {
  const completed = Number(stat.completedTasks) || 0;
  const sumQuality = Number(stat.sumQuality) || 0;
  const sumTaskPerf = Number(stat.sumTaskPerf) || 0;
  const sumWeightedContribution = Number(stat.sumWeightedContribution) || 0;
  const sumWeightage = Number(stat.sumWeightage) || 0;
  const eligibleTasks = Number(stat.eligibleTasks) || 0;

  const avgQuality = completed ? sumQuality / completed : 0;
  const avgPerfWeighted = sumWeightage ? sumWeightedContribution / sumWeightage : 0;
  const avgPerfSimple = completed ? sumTaskPerf / completed : 0;
  const avgPerf = options.simpleAvg ? avgPerfSimple : avgPerfWeighted;
  const eligibleRate = completed ? eligibleTasks / completed : 0;
  let payout = eligibleRate * avgPerf;
  if (options.cap80) {
    payout = Math.min(80, payout);
  }

  return {
    avgQuality,
    avgPerf,
    payout,
  };
}

function setKpiLoading(isLoading) {
  const cards = document.querySelectorAll('.kpi-card');
  cards.forEach((card) => {
    card.classList.toggle('loading', isLoading);
  });
}

function renderKpis() {
  if (!kpiTotal || !kpiOpen || !kpiCompleted || !kpiAvgTime) {
    return;
  }
  if (!state.kpis) {
    kpiTotal.textContent = '--';
    kpiOpen.textContent = '--';
    kpiCompleted.textContent = '--';
    kpiAvgTime.textContent = '--';
    return;
  }

  kpiTotal.textContent = formatInteger(state.kpis.totalTasks);
  kpiOpen.textContent = formatInteger(state.kpis.openTasks);
  kpiCompleted.textContent = formatInteger(state.kpis.completedTasks);
  kpiAvgTime.textContent = formatNumber(state.kpis.avgActualTimeCompleted, 2);
}

function renderTable() {
  if (!tableBody || !simpleAvgToggle || !capToggle) {
    return;
  }
  tableBody.innerHTML = '';

  if (!state.employeeStats.length) {
    const row = document.createElement('tr');
    const cell = document.createElement('td');
    cell.colSpan = 7;
    cell.className = 'empty';
    cell.textContent = 'No data yet.';
    row.appendChild(cell);
    tableBody.appendChild(row);
    if (exportBtn) {
      exportBtn.classList.add('disabled');
      exportBtn.setAttribute('aria-disabled', 'true');
      exportBtn.href = '#';
    }
    return;
  }

  const options = {
    simpleAvg: simpleAvgToggle.checked,
    cap80: capToggle.checked,
  };

  state.employeeStats.forEach((stat) => {
    const metrics = computeMetrics(stat, options);
    const row = document.createElement('tr');
    const cells = [
      stat.employee || '',
      formatInteger(stat.totalTasks),
      formatInteger(stat.completedTasks),
      formatNumber(metrics.avgQuality, 2),
      formatNumber(metrics.avgPerf, 2),
      formatInteger(stat.eligibleTasks),
      formatNumber(metrics.payout, 2),
    ];

    cells.forEach((value) => {
      const td = document.createElement('td');
      td.textContent = value;
      row.appendChild(td);
    });

    tableBody.appendChild(row);
  });

  if (exportBtn) {
    const avg = options.simpleAvg ? 'simple' : 'weighted';
    const cap = options.cap80 ? '1' : '0';
    if (state.source === 'tasks') {
      exportBtn.href = `export.php?source=tasks&avg=${avg}&cap=${cap}`;
      exportBtn.classList.remove('disabled');
      exportBtn.setAttribute('aria-disabled', 'false');
    } else if (state.token) {
      exportBtn.href = `export.php?token=${state.token}&avg=${avg}&cap=${cap}`;
      exportBtn.classList.remove('disabled');
      exportBtn.setAttribute('aria-disabled', 'false');
    } else {
      exportBtn.classList.add('disabled');
      exportBtn.setAttribute('aria-disabled', 'true');
      exportBtn.href = '#';
    }
  }
}

function renderProjectRevenue() {
  if (!kpiProjectsTotal || !kpiProjectsCompleted || !kpiProjectsRevenue || !projectTableBody) {
    return;
  }

  if (!state.projectKpis) {
    kpiProjectsTotal.textContent = '--';
    kpiProjectsCompleted.textContent = '--';
    kpiProjectsRevenue.textContent = '--';
    projectTableBody.innerHTML = '';
    const row = document.createElement('tr');
    const cell = document.createElement('td');
    cell.colSpan = 6;
    cell.className = 'empty';
    cell.textContent = state.source === 'tasks'
      ? 'No project data yet.'
      : 'Project revenue is available when loading assigned tasks.';
    row.appendChild(cell);
    projectTableBody.appendChild(row);
    return;
  }

  kpiProjectsTotal.textContent = formatInteger(state.projectKpis.totalProjects);
  kpiProjectsCompleted.textContent = formatInteger(state.projectKpis.completedProjects);
  kpiProjectsRevenue.textContent = formatCurrency(state.projectKpis.completedRevenue);

  projectTableBody.innerHTML = '';
  if (!state.projectStats.length) {
    const row = document.createElement('tr');
    const cell = document.createElement('td');
    cell.colSpan = 6;
    cell.className = 'empty';
    cell.textContent = 'No project data yet.';
    row.appendChild(cell);
    projectTableBody.appendChild(row);
    return;
  }

  state.projectStats.forEach((project) => {
    const row = document.createElement('tr');
    const cells = [
      project.client_name || '-',
      project.project_name || '-',
      formatInteger(project.task_total),
      formatInteger(project.task_completed),
      project.status || 'Active',
      formatCurrency(Number(project.project_value) || 0),
    ];

    cells.forEach((value) => {
      const td = document.createElement('td');
      td.textContent = value;
      row.appendChild(td);
    });

    projectTableBody.appendChild(row);
  });
}

async function handleUpload(event) {
  event.preventDefault();
  const file = fileInput.files[0];
  if (!file) {
    setStatus('Please select a CSV or XLSX file.', 'error');
    return;
  }

  setStatus('Processing file…');
  setKpiLoading(true);

  const formData = new FormData();
  formData.append('file', file);

  try {
    const response = await fetch('upload.php', {
      method: 'POST',
      body: formData,
    });

    const data = await response.json();
    if (!data.success) {
      throw new Error(data.error || 'Unable to process file.');
    }

    state.token = data.token;
    state.source = 'upload';
    state.kpis = data.kpis;
    state.employeeStats = data.employeeStats || [];
    state.projectKpis = null;
    state.projectStats = [];

    setStatus('File processed successfully.', 'success');
    renderKpis();
    renderTable();
    renderProjectRevenue();
    setKpiLoading(false);
  } catch (error) {
    setStatus(error.message || 'Upload failed.', 'error');
    state.token = null;
    state.source = null;
    state.kpis = null;
    state.employeeStats = [];
    state.projectKpis = null;
    state.projectStats = [];
    renderKpis();
    renderTable();
    renderProjectRevenue();
    setKpiLoading(false);
  }
}

async function loadTasksPerformance() {
  try {
    setStatus('Loading task data…');
    setKpiLoading(true);
    const response = await fetch('performance_data.php');
    const data = await response.json();
    if (!data.success) {
      throw new Error(data.error || 'Unable to load performance data.');
    }
    state.token = null;
    state.source = 'tasks';
    state.kpis = data.kpis;
    state.employeeStats = data.employeeStats || [];
    state.projectKpis = data.projectKpis || null;
    state.projectStats = data.projectStats || [];
    setStatus('Task data loaded.', 'success');
    renderKpis();
    renderTable();
    renderProjectRevenue();
    setKpiLoading(false);
  } catch (error) {
    setStatus(error.message || 'Unable to load performance data.', 'error');
    setKpiLoading(false);
  }
}

if (uploadForm) {
  uploadForm.addEventListener('submit', handleUpload);
}

if (loadTasksBtn) {
  loadTasksBtn.addEventListener('click', (event) => {
    event.preventDefault();
    loadTasksPerformance();
  });
}

if (simpleAvgToggle) {
  simpleAvgToggle.addEventListener('change', renderTable);
}
if (capToggle) {
  capToggle.addEventListener('change', renderTable);
}

if (fileInput) {
  fileInput.addEventListener('change', () => {
    const label = document.querySelector('.file-label span');
    if (!label) {
      return;
    }
    if (fileInput.files.length) {
      label.textContent = fileInput.files[0].name;
    } else {
      label.textContent = 'Drop CSV or XLSX here';
    }
  });
}

renderKpis();
renderTable();
renderProjectRevenue();

if (document.body.dataset.autoTasks === '1') {
  loadTasksPerformance();
}

function applyTaskFilters() {
  if (!taskList) {
    return;
  }
  const cards = taskList.querySelectorAll('.task-card');
  const search = (filterSearch?.value || '').toLowerCase().trim();
  const status = filterStatus?.value || 'all';
  const assignee = filterAssignee?.value || 'all';
  const priority = filterPriority?.value || 'all';
  const from = filterFrom?.value || '';
  const to = filterTo?.value || '';
  const tag = (filterTags?.value || '').toLowerCase().trim();

  let visibleCount = 0;
  cards.forEach((card) => {
    const dataStatus = card.dataset.status || '';
    const dataAssignees = (card.dataset.assignees || '').toLowerCase();
    const dataPriority = card.dataset.priority || '';
    const dataDue = card.dataset.due || '';
    const dataTags = (card.dataset.tags || '').toLowerCase();
    const dataTitle = (card.dataset.title || '').toLowerCase();
    const isOverdue = card.dataset.overdue === '1';

    let matches = true;

    if (search && !dataTitle.includes(search)) {
      matches = false;
    }
    if (status !== 'all') {
      if (status === 'overdue') {
        if (!isOverdue) {
          matches = false;
        }
      } else if (dataStatus !== status) {
        matches = false;
      }
    }
    if (assignee !== 'all' && !dataAssignees.includes(assignee.toLowerCase())) {
      matches = false;
    }
    if (priority !== 'all' && dataPriority !== priority) {
      matches = false;
    }
    if (from && (!dataDue || dataDue < from)) {
      matches = false;
    }
    if (to && (!dataDue || dataDue > to)) {
      matches = false;
    }
    if (tag && !dataTags.includes(tag)) {
      matches = false;
    }

    card.style.display = matches ? '' : 'none';
    if (matches) {
      visibleCount += 1;
    }
  });

  const empty = taskList.querySelector('.filter-empty');
  if (empty) {
    empty.style.display = visibleCount === 0 ? 'flex' : 'none';
  }
}

function bindFilter(control, event = 'input') {
  if (!control) {
    return;
  }
  control.addEventListener(event, applyTaskFilters);
}

bindFilter(filterSearch);
bindFilter(filterStatus, 'change');
bindFilter(filterAssignee, 'change');
bindFilter(filterPriority, 'change');
bindFilter(filterFrom, 'change');
bindFilter(filterTo, 'change');
bindFilter(filterTags);

if (filterClear) {
  filterClear.addEventListener('click', () => {
    if (filterSearch) filterSearch.value = '';
    if (filterStatus) filterStatus.value = 'all';
    if (filterAssignee) filterAssignee.value = 'all';
    if (filterPriority) filterPriority.value = 'all';
    if (filterFrom) filterFrom.value = '';
    if (filterTo) filterTo.value = '';
    if (filterTags) filterTags.value = '';
    applyTaskFilters();
  });
}

applyTaskFilters();

function openDrawer(card) {
  if (!drawer || !drawerContent || !card) {
    return;
  }
  const detail = card.querySelector('.task-detail');
  if (drawerTitle) {
    drawerTitle.textContent = card.dataset.titleText || 'Task Details';
  }
  if (drawerMeta) {
    const due = card.dataset.dueText || 'No due date';
    const priority = card.dataset.priorityText || 'Medium';
    const assignees = card.dataset.assigneesText || '';
    const project = card.dataset.projectText || 'No client project';
    const position = card.dataset.positionText || '';
    const positionText = position ? ` • Position: ${position}` : '';
    drawerMeta.textContent = `Project: ${project} • Due: ${due} • Priority: ${priority} • Assignees: ${assignees}${positionText}`;
  }
  if (drawerBadges) {
    drawerBadges.innerHTML = '';
    const statusText = card.dataset.statusText || '';
    const statusBadge = document.createElement('span');
    statusBadge.className = `badge badge-${card.dataset.status || ''}`;
    statusBadge.textContent = statusText;
    drawerBadges.appendChild(statusBadge);
    if (card.dataset.overdue === '1') {
      const overdueBadge = document.createElement('span');
      overdueBadge.className = 'badge badge-overdue';
      overdueBadge.textContent = 'Overdue';
      drawerBadges.appendChild(overdueBadge);
    }
  }
  drawerContent.innerHTML = detail ? detail.innerHTML : '';
  drawer.classList.add('open');
  if (drawerOverlay) {
    drawerOverlay.classList.add('open');
  }
  document.body.classList.add('drawer-open');
}

function closeDrawer() {
  if (drawer) {
    drawer.classList.remove('open');
  }
  if (drawerOverlay) {
    drawerOverlay.classList.remove('open');
  }
  document.body.classList.remove('drawer-open');
}

if (taskList) {
  taskList.addEventListener('click', (event) => {
    const button = event.target.closest('[data-open-task]');
    if (!button) {
      return;
    }
    const card = button.closest('.task-card');
    openDrawer(card);
  });
}

if (drawerOverlay) {
  drawerOverlay.addEventListener('click', closeDrawer);
}
if (drawerClose) {
  drawerClose.addEventListener('click', closeDrawer);
}
document.addEventListener('keydown', (event) => {
  if (event.key === 'Escape') {
    closeDrawer();
  }
});

function updateAssignSummary() {
  if (!summaryAssignees) {
    return;
  }
  if (assignPosition && assignAssignees) {
    const required = (assignPosition.value || '').toLowerCase();
    Array.from(assignAssignees.options).forEach((option) => {
      const optionPosition = (option.dataset.position || '').toLowerCase();
      if (!required) {
        option.disabled = false;
        return;
      }
      const matches = optionPosition === required;
      if (!matches) {
        option.selected = false;
      }
      option.disabled = !matches;
    });
  }
  const assigneesCount = assignAssignees ? assignAssignees.selectedOptions.length : 0;
  summaryAssignees.textContent = String(assigneesCount);
  if (summaryProject) {
    let projectLabel = 'No client project';
    if (assignProject && assignProject.selectedOptions.length) {
      const selected = assignProject.selectedOptions[0];
      if (selected && selected.value) {
        projectLabel = selected.textContent || 'Not set';
      }
    }
    summaryProject.textContent = projectLabel;
  }
  if (summaryDue) {
    summaryDue.textContent = assignDue && assignDue.value ? assignDue.value : 'Not set';
  }
  if (summaryPriority) {
    summaryPriority.textContent = assignPriority?.value || 'Medium';
  }
  if (summaryAllocated) {
    summaryAllocated.textContent = `${assignAllocated?.value || 0} hrs`;
  }
  if (summaryWeightage) {
    summaryWeightage.textContent = `${assignWeightage?.value || 0}%`;
  }
  if (summaryPosition) {
    summaryPosition.textContent = assignPosition?.value || 'Any';
  }
}

if (assignAssignees) {
  assignAssignees.addEventListener('change', updateAssignSummary);
}
if (assignProject) {
  assignProject.addEventListener('change', updateAssignSummary);
}
if (assignPosition) {
  assignPosition.addEventListener('change', updateAssignSummary);
}
if (assignDue) {
  assignDue.addEventListener('change', updateAssignSummary);
}
if (assignPriority) {
  assignPriority.addEventListener('change', updateAssignSummary);
}
if (assignAllocated) {
  assignAllocated.addEventListener('input', updateAssignSummary);
}
if (assignWeightage) {
  assignWeightage.addEventListener('input', updateAssignSummary);
}
updateAssignSummary();

const mentionBox = document.createElement('div');
mentionBox.className = 'mention-suggestions';
mentionBox.style.display = 'none';
document.body.appendChild(mentionBox);
let mentionTarget = null;
let mentionStart = null;

function hideMentions() {
  mentionBox.style.display = 'none';
  mentionTarget = null;
  mentionStart = null;
}

function showMentions(items, rect) {
  if (!items.length) {
    hideMentions();
    return;
  }
  mentionBox.innerHTML = '';
  items.forEach((item) => {
    const option = document.createElement('button');
    option.type = 'button';
    option.className = 'mention-option';
    option.textContent = `${item.display_name || item.username} (@${item.username})`;
    option.dataset.username = item.username;
    mentionBox.appendChild(option);
  });
  mentionBox.style.left = `${rect.left + window.scrollX}px`;
  mentionBox.style.top = `${rect.bottom + window.scrollY + 6}px`;
  mentionBox.style.display = 'flex';
}

function updateMentions(textarea) {
  const cursor = textarea.selectionStart;
  const value = textarea.value.slice(0, cursor);
  const match = value.match(/@([a-z0-9._-]{0,20})$/i);
  if (!match) {
    hideMentions();
    return;
  }
  const query = match[1].toLowerCase();
  const candidates = mentionUsers.filter((user) => {
    if (!user.username) {
      return false;
    }
    if (query === '') {
      return true;
    }
    return user.username.toLowerCase().startsWith(query) || (user.display_name || '').toLowerCase().includes(query);
  });
  const items = candidates.slice(0, 6);
  const rect = textarea.getBoundingClientRect();
  mentionTarget = textarea;
  mentionStart = cursor - match[0].length;
  showMentions(items, rect);
}

document.addEventListener('input', (event) => {
  const target = event.target;
  if (!(target instanceof HTMLTextAreaElement)) {
    return;
  }
  if (target.dataset.mention !== '1') {
    return;
  }
  updateMentions(target);
});

document.addEventListener('click', (event) => {
  const button = event.target.closest('.mention-option');
  if (button && mentionTarget) {
    const username = button.dataset.username || '';
    const value = mentionTarget.value;
    const cursor = mentionTarget.selectionStart;
    const start = mentionStart ?? cursor;
    const before = value.slice(0, start);
    const after = value.slice(cursor);
    mentionTarget.value = `${before}@${username} ${after}`;
    const newCursor = before.length + username.length + 2;
    mentionTarget.focus();
    mentionTarget.setSelectionRange(newCursor, newCursor);
    hideMentions();
    return;
  }
  if (!event.target.closest('.mention-suggestions')) {
    hideMentions();
  }
});

function setupReveal() {
  const elements = document.querySelectorAll(
    '.card, .task-card, .stat-pill, .task-block, .task-filters, .task-summary, .assign-summary, .task-sidebar, .task-main'
  );
  elements.forEach((el, idx) => {
    el.classList.add('reveal');
    const delay = Math.min(idx, 8) * 60;
    el.style.setProperty('--reveal-delay', `${delay}ms`);
  });

  if (!('IntersectionObserver' in window)) {
    elements.forEach((el) => el.classList.add('is-visible'));
    return;
  }

  const observer = new IntersectionObserver(
    (entries) => {
      entries.forEach((entry) => {
        if (entry.isIntersecting) {
          entry.target.classList.add('is-visible');
          observer.unobserve(entry.target);
        }
      });
    },
    { threshold: 0.15 }
  );

  elements.forEach((el) => observer.observe(el));
}

setupReveal();
