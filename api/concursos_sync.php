<?php
/**
 * api/concursos_sync.php - Rotina de Atualização Automática de Status de Concursos
 * Desativa automaticamente editais cuja data de encerramento (registration_end) já passou.
 */

declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');

require_once __DIR__ . '/config.php';
vptApplyCors();

$isCli = (php_sapi_name() === 'cli' || empty($_SERVER['REMOTE_ADDR']));
if ($isCli || vptVerifyCronKey(CRON_SECRET_JOBS)) {
    // Autorizado via CLI ou Cron Key
} else {
    requireAdminPermission('jobs', 'create_edit');
}

$cacheFile = __DIR__ . '/cache_concursos.json';
$seedFile  = __DIR__ . '/seed_concursos.json';
$today = date('Y-m-d');
$autoClosed = 0;

$pdo = function_exists('tryGetDBConnection') ? tryGetDBConnection() : null;
if ($pdo) {
    try {
        $stmt = $pdo->prepare("UPDATE `public_concursos` SET status = 'encerrado' WHERE status <> 'encerrado' AND registration_end IS NOT NULL AND registration_end < ?");
        $stmt->execute([$today]);
        $autoClosed += $stmt->rowCount();
    } catch (Throwable $e) {
        error_log('Erro sync concursos MySQL: ' . $e->getMessage());
    }
}

$items = [];
foreach ([$cacheFile, $seedFile] as $path) {
    if (!file_exists($path)) continue;
    $raw = @file_get_contents($path);
    if (!$raw) continue;
    $decoded = json_decode((string)preg_replace('/^\xEF\xBB\xBF/', '', $raw), true);
    if (is_array($decoded)) {
        $items = $decoded;
        break;
    }
}

$abertos = 0;
$previstos = 0;
$encerrados = 0;

foreach ($items as &$it) {
    $reg = trim((string)($it['registration_end'] ?? ''));
    if ($reg !== '' && preg_match('/^\d{4}-\d{2}-\d{2}/', $reg, $m)) {
        $regIso = $m[0];
        if ($regIso < $today && ($it['status'] ?? '') !== 'encerrado') {
            $it['status'] = 'encerrado';
            $autoClosed++;
        }
    }
    $st = (string)($it['status'] ?? 'previsto');
    if ($st === 'aberto') $abertos++;
    elseif ($st === 'encerrado') $encerrados++;
    else $previstos++;
}
unset($it);

if (!empty($items)) {
    $encoded = json_encode(array_values($items), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    if ($encoded !== false) {
        @file_put_contents($cacheFile, $encoded);
        @file_put_contents($seedFile, $encoded);
    }
}

echo json_encode([
    'success' => true,
    'checked_at' => date('Y-m-d H:i:s'),
    'total' => count($items),
    'abertos' => $abertos,
    'previstos' => $previstos,
    'encerrados' => $encerrados,
    'auto_closed' => $autoClosed
], JSON_UNESCAPED_UNICODE);
