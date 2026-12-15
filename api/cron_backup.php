<?php
/**
 * api/cron_backup.php - Rotina Automatizada de Backup + Teste de Integridade/Restauração
 * Portal Você Pode Tudo — vocepodetudo.com
 */

declare(strict_types=1);

require_once __DIR__ . '/config.php';

$isCli = (php_sapi_name() === 'cli' || empty($_SERVER['REMOTE_ADDR']));
if (!$isCli) {
    vptApplyCors();
    header('Content-Type: application/json; charset=utf-8');
    header('X-Content-Type-Options: nosniff');
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'OPTIONS') {
        http_response_code(200);
        exit;
    }
    $cronSecret = vptSecret('CRON_SECRET_BACKUP', defined('CRON_SECRET_SOCIAL') ? (string)CRON_SECRET_SOCIAL : '');
    if ($cronSecret !== '' && function_exists('vptVerifyCronKey') && vptVerifyCronKey($cronSecret)) {
        // Autorizado via Cron Key em tempo constante
    } else {
        requireAdminPermission('system', 'edit');
    }
}

// 1. Diretório isolado fora de public_html (ou fallback privado protegido por .htaccess)
$privateDir = dirname(__DIR__, 2) . '/vpt_backups';
if (!is_dir($privateDir)) {
    @mkdir($privateDir, 0750, true);
}
if (!is_dir($privateDir) || !is_writable($privateDir)) {
    $privateDir = __DIR__ . '/backups_private';
    if (!is_dir($privateDir)) {
        @mkdir($privateDir, 0750, true);
    }
    $htPath = $privateDir . '/.htaccess';
    if (is_dir($privateDir) && !is_file($htPath)) {
        @file_put_contents($htPath, "Require all denied\n");
    }
}

if (!is_dir($privateDir) || !is_writable($privateDir)) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Diretório privado de backup indisponível.']);
    exit;
}

$snapshot = [
    'generated_at' => date('c'),
    'tables' => [],
    'json_caches' => [],
];

$allowedTables = [
    'admin_users',
    'courses',
    'students',
    'student_courses',
    'student_career_tests',
    'generated_resumes',
    'job_vacancies',
    'blog_posts',
    'course_ratings',
    'admin_audit_logs',
    'newsletter_subscribers',
];

$pdo = function_exists('tryGetDBConnection') ? tryGetDBConnection() : null;
$totalRows = 0;

if ($pdo instanceof PDO) {
    foreach ($allowedTables as $table) {
        try {
            $check = $pdo->query("SHOW TABLES LIKE '$table'");
            if (!$check || $check->rowCount() === 0) {
                continue;
            }
            $rows = $pdo->query("SELECT * FROM `$table`")->fetchAll(PDO::FETCH_ASSOC);
            if ($table === 'admin_users' || $table === 'students') {
                foreach ($rows as &$r) {
                    unset($r['password_hash'], $r['totp_secret']);
                }
                unset($r);
            }
            $snapshot['tables'][$table] = $rows;
            $totalRows += count($rows);
        } catch (\Throwable $t) {
            error_log("[Cron Backup DB $table] " . $t->getMessage());
        }
    }
}

$cacheFiles = [
    'cache_courses.json',
    'cache_blog_posts.json',
    'cache_vacancies.json',
    'cache_students.json',
    'cache_generated_resumes.json',
    'cache_newsletter.json',
];

foreach ($cacheFiles as $bname) {
    $fpath = __DIR__ . '/' . $bname;
    if (!is_file($fpath)) {
        continue;
    }
    $decoded = json_decode((string)@file_get_contents($fpath), true);
    if (!is_array($decoded)) {
        continue;
    }
    if ($bname === 'cache_students.json' && isset($decoded['students']) && is_array($decoded['students'])) {
        foreach ($decoded['students'] as &$stRow) {
            unset($stRow['password_hash']);
        }
        unset($stRow);
    }
    $snapshot['json_caches'][$bname] = $decoded;
}

$jsonPayload = json_encode($snapshot, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
if ($jsonPayload === false) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Falha ao serializar snapshot.']);
    exit;
}

$stamp = date('Ymd_His');
$useGzip = function_exists('gzencode');
$filename = 'backup_vpt_' . $stamp . ($useGzip ? '.json.gz' : '.json');
$targetPath = $privateDir . '/' . $filename;
$bytesToWrite = $useGzip ? gzencode($jsonPayload, 6) : $jsonPayload;

if ($bytesToWrite === false || @file_put_contents($targetPath, $bytesToWrite, LOCK_EX) === false) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Falha ao gravar arquivo de backup.']);
    exit;
}

// 2. Teste automático de restauração / integridade em memória
$restoreTestOk = false;
$verifiedTables = 0;
$verifiedRows = 0;
$readBack = @file_get_contents($targetPath);
if ($readBack !== false) {
    $plainJson = $useGzip && function_exists('gzdecode') ? @gzdecode($readBack) : $readBack;
    if (is_string($plainJson)) {
        $restored = json_decode($plainJson, true);
        if (is_array($restored) && isset($restored['generated_at'], $restored['tables']) && is_array($restored['tables'])) {
            $verifiedTables = count($restored['tables']);
            foreach ($restored['tables'] as $tRows) {
                if (is_array($tRows)) {
                    $verifiedRows += count($tRows);
                }
            }
            $restoreTestOk = ($verifiedRows === $totalRows);
        }
    }
}

// 3. Rotação: manter apenas os últimos 7 backups
$removedOld = 0;
$existing = glob($privateDir . '/backup_vpt_*.json*') ?: [];
rsort($existing, SORT_STRING);
if (count($existing) > 7) {
    foreach (array_slice($existing, 7) as $oldFile) {
        if (@unlink($oldFile)) {
            $removedOld++;
        }
    }
}

$result = [
    'success' => $restoreTestOk,
    'backup_file' => $filename,
    'storage_scope' => (strpos($privateDir, 'backups_private') !== false) ? 'private_subfolder' : 'outside_webroot',
    'size_bytes' => @filesize($targetPath) ?: 0,
    'tables_count' => $verifiedTables,
    'rows_count' => $verifiedRows,
    'restore_test_ok' => $restoreTestOk,
    'retained_backups' => min(7, count($existing)),
    'rotated_removed' => $removedOld,
    'executed_at' => date('c'),
];

if (function_exists('vptRecordAuditLog')) {
    vptRecordAuditLog('system_cron', 'cron_backup_run', [
        'file' => $filename,
        'rows' => $verifiedRows,
        'restore_test_ok' => $restoreTestOk
    ]);
}

echo json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
