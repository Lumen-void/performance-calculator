<?php
declare(strict_types=1);
require_once __DIR__ . '/auth.php';

require_owner();

header('Content-Type: application/json');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

$maxSize = 10 * 1024 * 1024;
$allowedExtensions = ['csv', 'xlsx'];
$allowedMimes = [
    'csv' => [
        'text/plain',
        'text/csv',
        'application/csv',
        'application/vnd.ms-excel',
    ],
    'xlsx' => [
        'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        'application/octet-stream',
        'application/zip',
    ],
];

if (!isset($_FILES['file'])) {
    echo json_encode(['success' => false, 'error' => 'No file uploaded.']);
    exit;
}

$file = $_FILES['file'];
if (!isset($file['error']) || $file['error'] !== UPLOAD_ERR_OK) {
    echo json_encode(['success' => false, 'error' => 'File upload failed.']);
    exit;
}

if ($file['size'] > $maxSize) {
    echo json_encode(['success' => false, 'error' => 'File exceeds 10MB limit.']);
    exit;
}

$originalName = $file['name'] ?? '';
$extension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
if (!in_array($extension, $allowedExtensions, true)) {
    echo json_encode(['success' => false, 'error' => 'Only CSV and XLSX files are allowed.']);
    exit;
}

$finfo = new finfo(FILEINFO_MIME_TYPE);
$mime = $finfo->file($file['tmp_name']);
if (!in_array($mime, $allowedMimes[$extension], true)) {
    echo json_encode(['success' => false, 'error' => 'Invalid file type.']);
    exit;
}

$uploadDir = __DIR__ . '/uploads';
if (!is_dir($uploadDir)) {
    mkdir($uploadDir, 0775, true);
}

if (!is_writable($uploadDir)) {
    echo json_encode(['success' => false, 'error' => 'Uploads directory is not writable.']);
    exit;
}

$token = bin2hex(random_bytes(16));
$storedFile = $uploadDir . '/' . $token . '.' . $extension;

if (!move_uploaded_file($file['tmp_name'], $storedFile)) {
    echo json_encode(['success' => false, 'error' => 'Unable to store uploaded file.']);
    exit;
}

if ($extension === 'xlsx') {
    $autoloadPath = __DIR__ . '/vendor/autoload.php';
    if (file_exists($autoloadPath)) {
        require_once $autoloadPath;
    }
}

require_once __DIR__ . '/process.php';

$result = process_file($storedFile, $extension);
@unlink($storedFile);

if (isset($result['error'])) {
    echo json_encode(['success' => false, 'error' => $result['error']]);
    exit;
}

$payload = [
    'success' => true,
    'token' => $token,
    'kpis' => $result['kpis'],
    'employeeStats' => $result['employeeStats'],
];

if (file_put_contents($uploadDir . '/' . $token . '.json', json_encode($payload, JSON_UNESCAPED_SLASHES)) === false) {
    echo json_encode(['success' => false, 'error' => 'Unable to store processed results.']);
    exit;
}

echo json_encode($payload, JSON_UNESCAPED_SLASHES);
