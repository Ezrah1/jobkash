<?php

declare(strict_types=1);

if (php_sapi_name() !== 'cli') {
    http_response_code(403);
    echo "Forbidden\n";
    exit(1);
}

define('APP_ROOT', dirname(__DIR__));

// Simple autoloader (same as index.php)
spl_autoload_register(function ($class) {
    $prefix = 'App\\';
    $baseDir = APP_ROOT . '/src/App/';
    $len = strlen($prefix);
    if (strncmp($prefix, $class, $len) !== 0) {
        return;
    }
    $relativeClass = substr($class, $len);
    $file = $baseDir . str_replace('\\', '/', $relativeClass) . '.php';
    if (file_exists($file)) {
        require $file;
    }
});

// Load environment variables manually.
// Prefer a .env stored OUTSIDE the public web root (production hardening),
// then fall back to one inside the project root (local development).
$envCandidates = [
    dirname(APP_ROOT) . '/private/.env', // outside web root (HestiaCP private dir, within open_basedir)
    APP_ROOT . '/.env',                  // project root (local/dev fallback)
];
foreach ($envCandidates as $envPath) {
    if (is_file($envPath)) {
        $lines = file($envPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        foreach ($lines as $line) {
            if (strpos($line, '=') !== false && strpos($line, '#') !== 0) {
                [$key, $value] = explode('=', $line, 2);
                $_ENV[trim($key)] = trim($value);
            }
        }
        break;
    }
}

$options = getopt('', ['count::', 'country::', 'attempts::', 'respect-setting']);
$count = isset($options['count']) ? (int)$options['count'] : 50;
$country = isset($options['country']) ? (string)$options['country'] : 'US';
$attempts = isset($options['attempts']) ? (int)$options['attempts'] : 8;
if ($count <= 0) {
    $count = 50;
}
if ($attempts <= 0) {
    $attempts = 8;
}

// When invoked by the scheduler (--respect-setting), honour the admin
// "WhatJobs auto-sync" toggle so disabling it in the panel stops cron imports.
// Manual runs (admin button / CLI without the flag) always proceed.
if (isset($options['respect-setting'])) {
    try {
        $db = new App\Services\DatabaseService();
        $row = $db->queryOne(
            "SELECT setting_value FROM site_settings WHERE setting_key = 'whatjobs_auto_sync' AND is_active = 1"
        );
        if ($row !== null && (string)($row['setting_value'] ?? '1') !== '1') {
            $skipReason = 'whatjobs_auto_sync is disabled in admin settings';
            (new App\Services\WhatJobsApiService())->recordImportRun('auto', 'skipped', 0, $skipReason);
            echo json_encode([
                'success' => true,
                'skipped' => true,
                'reason'  => $skipReason
            ], JSON_PRETTY_PRINT) . PHP_EOL;
            exit(0);
        }
    } catch (Throwable $e) {
        // Fail open: if the toggle cannot be read, continue with the import.
        error_log('WhatJobs auto-sync setting check failed: ' . $e->getMessage());
    }
}

$importSource = isset($options['respect-setting']) ? 'auto' : 'cli';

try {
    $whatJobsService = new App\Services\WhatJobsApiService();
    $result = $whatJobsService->importRandomJobs($count, $country, $attempts);
    $imported = (int) ($result['imported'] ?? 0);
    $whatJobsService->recordImportRun($importSource, 'success', $imported);

    echo json_encode([
        'success' => true,
        'count' => $count,
        'country' => $country,
        'attempts' => $attempts,
        'result' => $result
    ], JSON_PRETTY_PRINT) . PHP_EOL;
} catch (Exception $e) {
    try {
        (new App\Services\WhatJobsApiService())->recordImportRun($importSource, 'failed', 0, $e->getMessage());
    } catch (Throwable $ignored) {
        // Best-effort metadata only
    }
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ], JSON_PRETTY_PRINT) . PHP_EOL;
    exit(1);
}
