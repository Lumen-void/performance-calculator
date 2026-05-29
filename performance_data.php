<?php
declare(strict_types=1);
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/tasks_lib.php';
require_once __DIR__ . '/projects_lib.php';
require_once __DIR__ . '/includes/page_helpers.php';
require_once __DIR__ . '/process.php';

require_owner();

header('Content-Type: application/json');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

$tasks = load_tasks();
$rows = [];

$rows[] = [
    'Assigned To',
    'Task Status',
    'Allocated Time (Hrs)',
    'Actual Time (Hrs)',
    'Quality Score (0-100)',
    'Performance Weightage (%)',
    'Reviewer',
    'Review Date',
];

foreach ($tasks as $task) {
    $assignees = task_assignees($task);
    foreach ($assignees as $assignee) {
        $submission = task_submission($task, $assignee);
        $status = task_status_for($task, $assignee);
        $normalizedStatus = $status === 'Completed' ? 'Completed' : 'Open';

        $rows[] = [
            $assignee,
            $normalizedStatus,
            $task['allocated_time'] ?? 0,
            $submission['actual_time'] ?? 0,
            $submission['quality_score'] ?? 0,
            $task['performance_weightage'] ?? 0,
            $submission['reviewer'] ?? '',
            $submission['review_date'] ?? '',
        ];
    }
}

$result = process_rows($rows, 0);

if (isset($result['error'])) {
    echo json_encode(['success' => false, 'error' => $result['error']]);
    exit;
}

$payload = [
    'success' => true,
    'source' => 'tasks',
    'kpis' => $result['kpis'],
    'employeeStats' => $result['employeeStats'],
];

$projects = load_projects();
$projectStats = [];
foreach ($projects as $project) {
    $projectId = (string)($project['id'] ?? '');
    if ($projectId === '') {
        continue;
    }
    $projectStats[$projectId] = [
        'project_id' => $projectId,
        'client_name' => (string)($project['client_name'] ?? ''),
        'project_name' => (string)($project['project_name'] ?? ''),
        'project_value' => (float)($project['project_value'] ?? 0),
        'task_total' => 0,
        'task_completed' => 0,
    ];
}

foreach ($tasks as $task) {
    $projectId = (string)($task['project_id'] ?? '');
    if ($projectId === '' || !isset($projectStats[$projectId])) {
        continue;
    }
    $projectStats[$projectId]['task_total']++;
    if (overall_status($task) === 'Completed') {
        $projectStats[$projectId]['task_completed']++;
    }
}

$projectRows = [];
$completedProjects = 0;
$completedRevenue = 0.0;
foreach ($projectStats as $stat) {
    $taskTotal = (int)($stat['task_total'] ?? 0);
    $taskCompleted = (int)($stat['task_completed'] ?? 0);
    $status = 'No tasks';
    $isCompleted = false;
    if ($taskTotal > 0) {
        if ($taskCompleted >= $taskTotal) {
            $status = 'Completed';
            $isCompleted = true;
        } else {
            $status = 'Active';
        }
    }
    if ($isCompleted) {
        $completedProjects++;
        $completedRevenue += (float)($stat['project_value'] ?? 0);
    }

    $projectRows[] = [
        'project_id' => (string)($stat['project_id'] ?? ''),
        'client_name' => (string)($stat['client_name'] ?? ''),
        'project_name' => (string)($stat['project_name'] ?? ''),
        'project_value' => (float)($stat['project_value'] ?? 0),
        'task_total' => $taskTotal,
        'task_completed' => $taskCompleted,
        'status' => $status,
    ];
}

usort($projectRows, static function (array $a, array $b): int {
    $clientCmp = strcmp((string)($a['client_name'] ?? ''), (string)($b['client_name'] ?? ''));
    if ($clientCmp !== 0) {
        return $clientCmp;
    }
    return strcmp((string)($a['project_name'] ?? ''), (string)($b['project_name'] ?? ''));
});

$payload['projectKpis'] = [
    'totalProjects' => count($projectRows),
    'completedProjects' => $completedProjects,
    'completedRevenue' => $completedRevenue,
];
$payload['projectStats'] = $projectRows;

echo json_encode($payload, JSON_UNESCAPED_SLASHES);
