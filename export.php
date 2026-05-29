<?php
declare(strict_types=1);
require_once __DIR__ . '/auth.php';

require_owner();

function safe_div(float $numerator, float $denominator): float
{
    if ($denominator == 0.0) {
        return 0.0;
    }
    return $numerator / $denominator;
}

$source = (string)($_GET['source'] ?? '');
$data = null;

if ($source === 'tasks') {
    require_once __DIR__ . '/tasks_lib.php';
    require_once __DIR__ . '/process.php';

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
        http_response_code(500);
        echo 'Unable to calculate performance.';
        exit;
    }

    $data = $result;
} else {
    $token = $_GET['token'] ?? '';
    if (!preg_match('/^[a-f0-9]{32}$/', $token)) {
        http_response_code(400);
        echo 'Invalid token.';
        exit;
    }

    $path = __DIR__ . '/uploads/' . $token . '.json';
    if (!is_file($path)) {
        http_response_code(404);
        echo 'Token not found.';
        exit;
    }

    $data = json_decode((string)file_get_contents($path), true);
    if (!is_array($data)) {
        http_response_code(500);
        echo 'Invalid data.';
        exit;
    }
}

$avgMode = $_GET['avg'] ?? 'weighted';
$useSimpleAverage = $avgMode === 'simple';
$cap = ($_GET['cap'] ?? '1') !== '0';

$rows = $data['employeeStats'] ?? [];

header('Content-Type: text/csv');
header('Content-Disposition: attachment; filename="employee-performance-' . date('Y-m-d') . '.csv"');

$output = fopen('php://output', 'w');

fputcsv($output, [
    'Employee',
    'Total Tasks',
    'Completed Tasks',
    'Avg Quality (Completed)',
    'Avg Performance (Completed)',
    'Eligible Tasks',
    'Monthly Variable Pay Payout %',
]);

foreach ($rows as $stat) {
    $completed = (float)($stat['completedTasks'] ?? 0);
    $sumQuality = (float)($stat['sumQuality'] ?? 0);
    $sumTaskPerf = (float)($stat['sumTaskPerf'] ?? 0);
    $sumWeightedContribution = (float)($stat['sumWeightedContribution'] ?? 0);
    $sumWeightage = (float)($stat['sumWeightage'] ?? 0);
    $eligibleTasks = (float)($stat['eligibleTasks'] ?? 0);

    $avgQuality = safe_div($sumQuality, $completed);
    $avgPerfWeighted = safe_div($sumWeightedContribution, $sumWeightage);
    $avgPerfSimple = safe_div($sumTaskPerf, $completed);
    $avgPerf = $useSimpleAverage ? $avgPerfSimple : $avgPerfWeighted;
    $eligibleRate = safe_div($eligibleTasks, $completed);
    $payout = $eligibleRate * $avgPerf;
    if ($cap && $payout > 80.0) {
        $payout = 80.0;
    }

    fputcsv($output, [
        (string)($stat['employee'] ?? ''),
        (int)($stat['totalTasks'] ?? 0),
        (int)($stat['completedTasks'] ?? 0),
        number_format($avgQuality, 2, '.', ''),
        number_format($avgPerf, 2, '.', ''),
        (int)($stat['eligibleTasks'] ?? 0),
        number_format($payout, 2, '.', ''),
    ]);
}

fclose($output);
