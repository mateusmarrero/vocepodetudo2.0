<?php
/**
 * Healthcheck operacional do portal (sem exposição de PII ou detalhes internos).
 */
require_once __DIR__ . '/config.php';

$method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
if ($method !== 'GET' && $method !== 'HEAD') {
    jsonResponse(['status' => 'error', 'message' => 'Método não permitido.'], 405);
}

$dbOk = false;
$pdo = tryGetDBConnection();
if ($pdo instanceof PDO) {
    try {
        $stmt = $pdo->query('SELECT 1');
        $dbOk = ($stmt !== false);
    } catch (Throwable $e) {
        error_log('Healthcheck DB query failed: ' . $e->getMessage());
        $dbOk = false;
    }
}

$payload = [
    'status' => $dbOk ? 'ok' : 'degraded',
    'db' => $dbOk ? 'ok' : 'error',
    'timestamp' => gmdate('c'),
];

jsonResponse($payload, $dbOk ? 200 : 503);
