<?php
/**
 * api/cron_retention.php - Rotina Automatizada de Retenção e Descarte (LGPD / Marco Civil)
 * Portal Você Pode Tudo — vocepodetudo.com
 *
 * Prazos aplicados conforme politica-privacidade.html:
 * - Logs técnicos de auditoria/acesso: 180 dias (6 meses)
 * - Mensagens de contato: 365 dias (12 meses)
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
    $cronSecret = vptSecret('CRON_SECRET_RETENTION', defined('CRON_SECRET_SOCIAL') ? (string)CRON_SECRET_SOCIAL : '');
    if ($cronSecret !== '' && function_exists('vptVerifyCronKey') && vptVerifyCronKey($cronSecret)) {
        // Autorizado via Cron Key em tempo constante
    } else {
        requireAdminPermission('system', 'edit');
    }
}

$dryRun = $isCli
    ? in_array('--dry-run', $argv ?? [], true)
    : (isset($_GET['dry_run']) && $_GET['dry_run'] === '1');

$auditCutoffTs = time() - (180 * 86400);
$auditCutoffSql = date('Y-m-d H:i:s', $auditCutoffTs);
$contactCutoffTs = time() - (365 * 86400);
$contactCutoffSql = date('Y-m-d H:i:s', $contactCutoffTs);

$summary = [
    'success' => true,
    'dry_run' => $dryRun,
    'executed_at' => date('Y-m-d H:i:s'),
    'policies' => [
        'audit_logs_days' => 180,
        'contacts_days' => 365,
    ],
    'purged' => [
        'db_admin_audit_logs' => 0,
        'json_audit_logs' => 0,
        'db_contacts' => 0,
        'json_contacts' => 0,
    ],
];

$pdo = function_exists('tryGetDBConnection') ? tryGetDBConnection() : null;
if ($pdo instanceof PDO) {
    try {
        if ($dryRun) {
            $st = $pdo->prepare("SELECT COUNT(*) FROM `admin_audit_logs` WHERE `created_at` < ?");
            $st->execute([$auditCutoffSql]);
            $summary['purged']['db_admin_audit_logs'] = (int)$st->fetchColumn();
        } else {
            $st = $pdo->prepare("DELETE FROM `admin_audit_logs` WHERE `created_at` < ?");
            $st->execute([$auditCutoffSql]);
            $summary['purged']['db_admin_audit_logs'] = $st->rowCount();
        }
    } catch (\Throwable $t) {
        error_log('[Retention Cron Audit DB] ' . $t->getMessage());
    }

    try {
        $chk = $pdo->query("SHOW TABLES LIKE 'contacts'");
        if ($chk && $chk->fetchColumn()) {
            if ($dryRun) {
                $st = $pdo->prepare("SELECT COUNT(*) FROM `contacts` WHERE `created_at` < ?");
                $st->execute([$contactCutoffSql]);
                $summary['purged']['db_contacts'] = (int)$st->fetchColumn();
            } else {
                $st = $pdo->prepare("DELETE FROM `contacts` WHERE `created_at` < ?");
                $st->execute([$contactCutoffSql]);
                $summary['purged']['db_contacts'] = $st->rowCount();
            }
        }
    } catch (\Throwable $t) {
        error_log('[Retention Cron Contacts DB] ' . $t->getMessage());
    }
}

$purgeJsonCache = static function (string $filePath, int $cutoffTs, bool $dryRun): int {
    if (!is_file($filePath)) {
        return 0;
    }
    $raw = @file_get_contents($filePath);
    if (!$raw) {
        return 0;
    }
    $items = json_decode($raw, true);
    if (!is_array($items)) {
        return 0;
    }
    $kept = [];
    $removed = 0;
    foreach ($items as $item) {
        if (!is_array($item)) {
            continue;
        }
        $dateRaw = $item['created_at'] ?? $item['date'] ?? $item['timestamp'] ?? '';
        $ts = $dateRaw !== '' ? strtotime((string)$dateRaw) : false;
        if ($ts !== false && $ts < $cutoffTs) {
            $removed++;
        } else {
            $kept[] = $item;
        }
    }
    if (!$dryRun && $removed > 0) {
        @file_put_contents($filePath, json_encode(array_values($kept), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE), LOCK_EX);
    }
    return $removed;
};

$summary['purged']['json_audit_logs'] = $purgeJsonCache(__DIR__ . '/cache_audit_logs.json', $auditCutoffTs, $dryRun);
$summary['purged']['json_contacts'] = $purgeJsonCache(__DIR__ . '/cache_contacts.json', $contactCutoffTs, $dryRun);

if (!$dryRun && function_exists('vptRecordAuditLog')) {
    vptRecordAuditLog('system_cron', 'cron_retention_run', $summary['purged']);
}

echo json_encode($summary, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
