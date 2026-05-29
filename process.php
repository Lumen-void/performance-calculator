<?php
declare(strict_types=1);

function normalize_header(string $value): string
{
    $value = strtolower(trim($value));
    $value = preg_replace('/\s+/', ' ', $value);
    return $value;
}

function header_contains(string $header, string $needle): bool
{
    if ($header === '') {
        return false;
    }
    return strpos($header, $needle) !== false;
}

function row_has_headers(array $row): bool
{
    $foundTaskId = false;
    $foundAssigned = false;

    foreach ($row as $cell) {
        $header = normalize_header((string)$cell);
        if (!$foundTaskId && header_contains($header, 'task id')) {
            $foundTaskId = true;
        }
        if (!$foundAssigned && header_contains($header, 'assigned to')) {
            $foundAssigned = true;
        }
        if ($foundTaskId && $foundAssigned) {
            return true;
        }
    }

    return false;
}

function is_row_blank(array $row): bool
{
    foreach ($row as $cell) {
        if ($cell === null) {
            continue;
        }
        if (is_string($cell)) {
            if (trim($cell) !== '') {
                return false;
            }
        } else {
            if ($cell !== '') {
                return false;
            }
        }
    }
    return true;
}

function parse_float($value): float
{
    if ($value === null) {
        return 0.0;
    }
    if (is_numeric($value)) {
        return (float)$value;
    }
    $value = trim((string)$value);
    if ($value === '') {
        return 0.0;
    }
    $value = preg_replace('/[^0-9.\-]/', '', $value);
    if ($value === '' || $value === '-' || $value === '.') {
        return 0.0;
    }
    return (float)$value;
}

function safe_div(float $numerator, float $denominator): float
{
    if ($denominator == 0.0) {
        return 0.0;
    }
    return $numerator / $denominator;
}

function build_header_map(array $headerRow): array
{
    $targets = [
        'assigned_to' => 'assigned to',
        'task_status' => 'task status',
        'allocated_time' => 'allocated time',
        'actual_time' => 'actual time',
        'quality_score' => 'quality score',
        'performance_weightage' => 'performance weightage',
        'reviewer' => 'reviewer',
        'review_date' => 'review date',
    ];

    $map = [];

    foreach ($headerRow as $index => $cell) {
        $header = normalize_header((string)$cell);
        if ($header === '') {
            continue;
        }
        foreach ($targets as $key => $needle) {
            if (!isset($map[$key]) && header_contains($header, $needle)) {
                $map[$key] = $index;
            }
        }
    }

    $required = [
        'assigned_to',
        'task_status',
        'allocated_time',
        'actual_time',
        'quality_score',
        'performance_weightage',
    ];

    foreach ($required as $key) {
        if (!isset($map[$key])) {
            return ['error' => 'Missing required column: ' . $key];
        }
    }

    return ['map' => $map];
}

function init_employee(string $name): array
{
    return [
        'employee' => $name,
        'totalTasks' => 0,
        'completedTasks' => 0,
        'eligibleTasks' => 0,
        'sumQuality' => 0.0,
        'sumTaskPerf' => 0.0,
        'sumWeightedContribution' => 0.0,
        'sumWeightage' => 0.0,
    ];
}

function apply_task_metrics(array &$employees, string $employeeName, bool $isCompleted, float $qualityScore, float $taskPerf, float $weightedContribution, float $weightageNormalized, bool $eligible): void
{
    if (!isset($employees[$employeeName])) {
        $employees[$employeeName] = init_employee($employeeName);
    }

    $employees[$employeeName]['totalTasks']++;

    if ($isCompleted) {
        $employees[$employeeName]['completedTasks']++;
        $employees[$employeeName]['sumQuality'] += $qualityScore;
        $employees[$employeeName]['sumTaskPerf'] += $taskPerf;
        $employees[$employeeName]['sumWeightedContribution'] += $weightedContribution;
        $employees[$employeeName]['sumWeightage'] += $weightageNormalized;
        if ($eligible) {
            $employees[$employeeName]['eligibleTasks']++;
        }
    }
}

function process_rows(array $rows, int $headerIndex): array
{
    $headerRow = $rows[$headerIndex] ?? [];
    $mapResult = build_header_map($headerRow);
    if (isset($mapResult['error'])) {
        return ['error' => $mapResult['error']];
    }
    $map = $mapResult['map'];

    $employees = [];
    $totalTasks = 0;
    $completedTasks = 0;
    $openTasks = 0;
    $sumActualCompleted = 0.0;

    $rowCount = count($rows);
    for ($i = $headerIndex + 1; $i < $rowCount; $i++) {
        $row = $rows[$i];
        if (is_row_blank($row)) {
            continue;
        }

        $assigned = isset($row[$map['assigned_to']]) ? trim((string)$row[$map['assigned_to']]) : '';
        if ($assigned === '') {
            $assigned = 'Unassigned';
        }

        $status = isset($row[$map['task_status']]) ? trim((string)$row[$map['task_status']]) : '';
        $statusLower = strtolower($status);
        $isCompleted = $statusLower !== '' && strpos($statusLower, 'completed') !== false;

        $allocated = isset($row[$map['allocated_time']]) ? parse_float($row[$map['allocated_time']]) : 0.0;
        $actual = isset($row[$map['actual_time']]) ? parse_float($row[$map['actual_time']]) : 0.0;
        $quality = isset($row[$map['quality_score']]) ? parse_float($row[$map['quality_score']]) : 0.0;
        $weightage = isset($row[$map['performance_weightage']]) ? parse_float($row[$map['performance_weightage']]) : 0.0;
        $weightageNormalized = $weightage / 100.0;

        $reviewer = isset($map['reviewer']) && isset($row[$map['reviewer']]) ? trim((string)$row[$map['reviewer']]) : '';
        $reviewDate = isset($map['review_date']) && isset($row[$map['review_date']]) ? $row[$map['review_date']] : '';
        $reviewDateHasValue = false;
        if ($reviewDate !== null) {
            if (is_string($reviewDate)) {
                $reviewDateHasValue = trim($reviewDate) !== '';
            } else {
                $reviewDateHasValue = $reviewDate !== '';
            }
        }

        $totalTasks++;
        if ($isCompleted) {
            $completedTasks++;
            $sumActualCompleted += $actual;
        } else {
            $openTasks++;
        }

        $penalty = 0.0;
        if ($allocated > 0 && $actual > $allocated) {
            $penalty = (($actual - $allocated) / $allocated) * 100.0;
            if ($penalty > 30.0) {
                $penalty = 30.0;
            }
        }

        $taskPerf = 0.0;
        if ($isCompleted) {
            $taskPerf = $quality * (1.0 - ($penalty / 100.0));
            if ($taskPerf < 0.0) {
                $taskPerf = 0.0;
            }
            if ($taskPerf > 100.0) {
                $taskPerf = 100.0;
            }
        }

        $weightedContribution = $taskPerf * $weightageNormalized;

        $eligible = $isCompleted && $quality >= 80.0 && $reviewer !== '' && $reviewDateHasValue;

        apply_task_metrics(
            $employees,
            $assigned,
            $isCompleted,
            $quality,
            $taskPerf,
            $weightedContribution,
            $weightageNormalized,
            $eligible
        );
    }

    $kpis = [
        'totalTasks' => $totalTasks,
        'openTasks' => $openTasks,
        'completedTasks' => $completedTasks,
        'avgActualTimeCompleted' => safe_div($sumActualCompleted, (float)$completedTasks),
    ];

    $employeeStats = array_values($employees);

    return [
        'kpis' => $kpis,
        'employeeStats' => $employeeStats,
    ];
}

function process_csv(string $path): array
{
    $handle = fopen($path, 'r');
    if ($handle === false) {
        return ['error' => 'Unable to read CSV file.'];
    }

    $rows = [];
    while (($row = fgetcsv($handle)) !== false) {
        $rows[] = $row;
    }
    fclose($handle);

    if (count($rows) === 0) {
        return ['error' => 'CSV file appears to be empty.'];
    }

    $headerIndex = -1;
    $maxScan = min(50, count($rows));
    for ($i = 0; $i < $maxScan; $i++) {
        if (row_has_headers($rows[$i])) {
            $headerIndex = $i;
            break;
        }
    }

    if ($headerIndex === -1) {
        return ['error' => 'Could not find Task Tracker header row in CSV.'];
    }

    return process_rows($rows, $headerIndex);
}

function process_xlsx(string $path): array
{
    if (!class_exists('PhpOffice\\PhpSpreadsheet\\IOFactory')) {
        return ['error' => 'PhpSpreadsheet is not installed. Run composer install.'];
    }

    $spreadsheet = \PhpOffice\PhpSpreadsheet\IOFactory::load($path);
    $sheets = $spreadsheet->getWorksheetIterator();

    foreach ($sheets as $sheet) {
        $highestRow = $sheet->getHighestRow();
        if ($highestRow < 1) {
            continue;
        }
        $highestColumn = $sheet->getHighestColumn();
        $maxScan = min(50, $highestRow);

        $headerRowIndex = null;
        $headerRow = [];

        for ($row = 1; $row <= $maxScan; $row++) {
            $rowData = $sheet->rangeToArray("A{$row}:{$highestColumn}{$row}", null, true, false, false);
            $rowValues = $rowData[0] ?? [];
            if (row_has_headers($rowValues)) {
                $headerRowIndex = $row;
                $headerRow = $rowValues;
                break;
            }
        }

        if ($headerRowIndex === null) {
            continue;
        }

        $mapResult = build_header_map($headerRow);
        if (isset($mapResult['error'])) {
            return ['error' => $mapResult['error']];
        }
        $map = $mapResult['map'];

        $employees = [];
        $totalTasks = 0;
        $completedTasks = 0;
        $openTasks = 0;
        $sumActualCompleted = 0.0;

        for ($row = $headerRowIndex + 1; $row <= $highestRow; $row++) {
            $rowData = $sheet->rangeToArray("A{$row}:{$highestColumn}{$row}", null, true, false, false);
            $rowValues = $rowData[0] ?? [];

            if (is_row_blank($rowValues)) {
                continue;
            }

            $assigned = isset($rowValues[$map['assigned_to']]) ? trim((string)$rowValues[$map['assigned_to']]) : '';
            if ($assigned === '') {
                $assigned = 'Unassigned';
            }

            $status = isset($rowValues[$map['task_status']]) ? trim((string)$rowValues[$map['task_status']]) : '';
            $statusLower = strtolower($status);
            $isCompleted = $statusLower !== '' && strpos($statusLower, 'completed') !== false;

            $allocated = isset($rowValues[$map['allocated_time']]) ? parse_float($rowValues[$map['allocated_time']]) : 0.0;
            $actual = isset($rowValues[$map['actual_time']]) ? parse_float($rowValues[$map['actual_time']]) : 0.0;
            $quality = isset($rowValues[$map['quality_score']]) ? parse_float($rowValues[$map['quality_score']]) : 0.0;
            $weightage = isset($rowValues[$map['performance_weightage']]) ? parse_float($rowValues[$map['performance_weightage']]) : 0.0;
            $weightageNormalized = $weightage / 100.0;

            $reviewer = isset($map['reviewer']) && isset($rowValues[$map['reviewer']]) ? trim((string)$rowValues[$map['reviewer']]) : '';
            $reviewDate = isset($map['review_date']) && isset($rowValues[$map['review_date']]) ? $rowValues[$map['review_date']] : '';
            $reviewDateHasValue = false;
            if ($reviewDate !== null) {
                if (is_string($reviewDate)) {
                    $reviewDateHasValue = trim($reviewDate) !== '';
                } else {
                    $reviewDateHasValue = $reviewDate !== '';
                }
            }

            $totalTasks++;
            if ($isCompleted) {
                $completedTasks++;
                $sumActualCompleted += $actual;
            } else {
                $openTasks++;
            }

            $penalty = 0.0;
            if ($allocated > 0 && $actual > $allocated) {
                $penalty = (($actual - $allocated) / $allocated) * 100.0;
                if ($penalty > 30.0) {
                    $penalty = 30.0;
                }
            }

            $taskPerf = 0.0;
            if ($isCompleted) {
                $taskPerf = $quality * (1.0 - ($penalty / 100.0));
                if ($taskPerf < 0.0) {
                    $taskPerf = 0.0;
                }
                if ($taskPerf > 100.0) {
                    $taskPerf = 100.0;
                }
            }

            $weightedContribution = $taskPerf * $weightageNormalized;

            $eligible = $isCompleted && $quality >= 80.0 && $reviewer !== '' && $reviewDateHasValue;

            apply_task_metrics(
                $employees,
                $assigned,
                $isCompleted,
                $quality,
                $taskPerf,
                $weightedContribution,
                $weightageNormalized,
                $eligible
            );
        }

        $kpis = [
            'totalTasks' => $totalTasks,
            'openTasks' => $openTasks,
            'completedTasks' => $completedTasks,
            'avgActualTimeCompleted' => safe_div($sumActualCompleted, (float)$completedTasks),
        ];

        $employeeStats = array_values($employees);

        return [
            'kpis' => $kpis,
            'employeeStats' => $employeeStats,
        ];
    }

    return ['error' => 'Could not find Task Tracker header row in any worksheet.'];
}

function process_file(string $path, string $extension): array
{
    $extension = strtolower($extension);
    if ($extension === 'csv') {
        return process_csv($path);
    }
    if ($extension === 'xlsx') {
        return process_xlsx($path);
    }
    return ['error' => 'Unsupported file type.'];
}
