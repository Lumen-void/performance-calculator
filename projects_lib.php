<?php
declare(strict_types=1);

function projects_file(): string
{
    return __DIR__ . '/data/projects.json';
}

function ensure_projects_store(): void
{
    $dir = __DIR__ . '/data';
    if (!is_dir($dir)) {
        mkdir($dir, 0775, true);
    }

    $path = projects_file();
    if (!is_file($path)) {
        file_put_contents($path, json_encode([], JSON_UNESCAPED_SLASHES));
    }
}

function load_projects(): array
{
    ensure_projects_store();
    $data = json_decode((string)file_get_contents(projects_file()), true);
    if (!is_array($data)) {
        return [];
    }
    return $data;
}

function save_projects(array $projects): bool
{
    ensure_projects_store();
    return file_put_contents(projects_file(), json_encode($projects, JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT)) !== false;
}

function generate_project_id(): string
{
    return 'P-' . date('YmdHis') . '-' . bin2hex(random_bytes(3));
}

function find_project(array $projects, string $projectId): ?array
{
    foreach ($projects as $project) {
        if (($project['id'] ?? '') === $projectId) {
            return $project;
        }
    }
    return null;
}
