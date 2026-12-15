<?php
/**
 * api/push.php - Web Push Notifications (Inscrição, Listagem e Envio)
 * Você Pode Tudo — Notificações em Tempo Real de Cursos e Vagas
 */

declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: SAMEORIGIN');

require_once __DIR__ . '/config.php';
vptApplyCors();

$cacheSubscriptions = __DIR__ . '/cache_push_subscriptions.json';
$cacheNotifications = __DIR__ . '/cache_push_notifications.json';

// Helper de Cache JSON
function loadJsonArray(string $path): array {
    if (file_exists($path)) {
        $data = json_decode(@file_get_contents($path) ?: '[]', true);
        if (is_array($data)) return $data;
    }
    return [];
}

function saveJsonArray(string $path, array $data): bool {
    return (bool) @file_put_contents($path, json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
}

// Cria tabela se não existir
function ensurePushTables(PDO $pdo): void {
    try {
        $pdo->exec("CREATE TABLE IF NOT EXISTS `push_subscriptions` (
            `id` INT AUTO_INCREMENT PRIMARY KEY,
            `endpoint` TEXT NOT NULL,
            `endpoint_hash` VARCHAR(64) NOT NULL UNIQUE,
            `keys_p256dh` TEXT NULL,
            `keys_auth` TEXT NULL,
            `user_agent` TEXT NULL,
            `ip_address` VARCHAR(45) NULL,
            `is_active` TINYINT(1) DEFAULT 1,
            `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX `idx_endpoint_hash` (`endpoint_hash`),
            INDEX `idx_active` (`is_active`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;");

        $pdo->exec("CREATE TABLE IF NOT EXISTS `push_notifications_history` (
            `id` INT AUTO_INCREMENT PRIMARY KEY,
            `title` VARCHAR(200) NOT NULL,
            `body` TEXT NOT NULL,
            `url` VARCHAR(500) NOT NULL,
            `sent_count` INT DEFAULT 0,
            `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;");
    } catch (\Throwable $t) {}
}

$action = $_GET['action'] ?? '';
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

// -----------------------------------------------------------------------------
// POST: Cancelar Inscrição de Notificação Push (Opt-out LGPD)
// -----------------------------------------------------------------------------
if ($method === 'POST' && $action === 'unsubscribe') {
    vptEnforceRateLimit('push_unsub', vptGetClientIp(), 15, 600);
    $rawInput = file_get_contents('php://input');
    $data = json_decode($rawInput, true);
    $endpoint = trim((string)($data['endpoint'] ?? ''));
    $endpointHash = trim((string)($data['endpoint_hash'] ?? ($endpoint !== '' ? hash('sha256', $endpoint) : '')));

    if ($endpointHash === '' || !preg_match('/^[a-f0-9]{64}$/i', $endpointHash)) {
        http_response_code(400);
        echo json_encode(['success' => false, 'error' => 'Endpoint ou hash de push inválido.']);
        exit;
    }

    $pdo = function_exists('tryGetDBConnection') ? tryGetDBConnection() : null;
    if ($pdo instanceof PDO) {
        try {
            $stmt = $pdo->prepare("DELETE FROM `push_subscriptions` WHERE `endpoint_hash` = ?");
            $stmt->execute([$endpointHash]);
        } catch (\Throwable $t) {}
    }

    $subs = loadJsonArray($cacheSubscriptions);
    $subs = array_values(array_filter($subs, fn($s) => ($s['endpoint_hash'] ?? '') !== $endpointHash));
    saveJsonArray($cacheSubscriptions, $subs);

    echo json_encode(['success' => true, 'message' => 'Notificações Push desativadas com sucesso.']);
    exit;
}

// -----------------------------------------------------------------------------
// POST: Registrar Inscrição de Notificação (do Navegador do Usuário)
// -----------------------------------------------------------------------------
if ($method === 'POST' && $action === 'subscribe') {
    vptEnforceRateLimit('push_sub', vptGetClientIp(), 15, 600);

    $rawInput = file_get_contents('php://input');
    if (strlen($rawInput) > 16384) {
        http_response_code(413);
        echo json_encode(['success' => false, 'error' => 'Payload de inscrição excede o limite permitido.']);
        exit;
    }
    $data = json_decode($rawInput, true);

    if (!is_array($data) || empty($data['endpoint'])) {
        http_response_code(400);
        echo json_encode(['success' => false, 'error' => 'Endpoint de push é obrigatório.']);
        exit;
    }

    $endpoint = trim((string) $data['endpoint']);
    if (!preg_match('#^https://#i', $endpoint) || !filter_var($endpoint, FILTER_VALIDATE_URL)) {
        http_response_code(400);
        echo json_encode(['success' => false, 'error' => 'Endpoint de push inválido: exige HTTPS.']);
        exit;
    }
    $endpointHash = hash('sha256', $endpoint);
    $p256dh = substr((string)($data['keys']['p256dh'] ?? ''), 0, 512);
    $auth = substr((string)($data['keys']['auth'] ?? ''), 0, 256);
    $ua = substr((string)($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 255);
    $ip = vptGetClientIp();

    $pdo = function_exists('tryGetDBConnection') ? tryGetDBConnection() : null;
    if ($pdo instanceof PDO) {
        try {
            ensurePushTables($pdo);
            $stmt = $pdo->prepare("INSERT INTO `push_subscriptions` (`endpoint`, `endpoint_hash`, `keys_p256dh`, `keys_auth`, `user_agent`, `ip_address`)
                                   VALUES (:endpoint, :hash, :p256dh, :auth, :ua, :ip)
                                   ON DUPLICATE KEY UPDATE `is_active` = 1");
            $stmt->execute([
                ':endpoint' => $endpoint,
                ':hash' => $endpointHash,
                ':p256dh' => $p256dh,
                ':auth' => $auth,
                ':ua' => substr($ua, 0, 255),
                ':ip' => substr($ip, 0, 45)
            ]);
        } catch (\Throwable $t) {
            error_log("[Push Sub DB Error] " . $t->getMessage());
        }
    }

    // Redundância JSON
    $subs = loadJsonArray($cacheSubscriptions);
    $exists = false;
    foreach ($subs as &$s) {
        if (($s['endpoint_hash'] ?? '') === $endpointHash) {
            $s['is_active'] = 1;
            $s['updated_at'] = date('Y-m-d H:i:s');
            $exists = true;
            break;
        }
    }
    unset($s);

    if (!$exists) {
        $subs[] = [
            'id' => count($subs) + 1,
            'endpoint' => $endpoint,
            'endpoint_hash' => $endpointHash,
            'keys' => ['p256dh' => $p256dh, 'auth' => $auth],
            'user_agent' => $ua,
            'is_active' => 1,
            'created_at' => date('Y-m-d H:i:s')
        ];
    }
    saveJsonArray($cacheSubscriptions, $subs);

    echo json_encode([
        'success' => true,
        'message' => 'Notificações ativadas com sucesso! Você será avisado quando novas vagas e cursos surgirem.'
    ]);
    exit;
}

// -----------------------------------------------------------------------------
// POST: Enviar Notificação Push (Acesso Administrativo)
// -----------------------------------------------------------------------------
if ($method === 'POST' && $action === 'send') {
    $auth = requireAdminPermission('push', 'create_edit');

    $rawInput = file_get_contents('php://input');
    $data = json_decode($rawInput, true);

    $title = trim((string)($data['title'] ?? 'Nova Oportunidade no Você Pode Tudo'));
    $body = trim((string)($data['body'] ?? 'Novos cursos gratuitos e vagas acabaram de ser adicionados!'));
    $url = trim((string)($data['url'] ?? 'https://vocepodetudo.com'));
    if (!preg_match('#^https?://#i', $url) && !str_starts_with($url, '/')) {
        http_response_code(400);
        echo json_encode(['success' => false, 'error' => 'URL de destino da notificação inválida.']);
        exit;
    }

    // Registrar no histórico de notificações
    $history = loadJsonArray($cacheNotifications);
    $subs = loadJsonArray($cacheSubscriptions);
    $activeCount = count(array_filter($subs, fn($s) => ($s['is_active'] ?? 1) == 1));

    $notificationRecord = [
        'id' => count($history) + 1,
        'title' => $title,
        'body' => $body,
        'url' => $url,
        'sent_count' => $activeCount,
        'created_at' => date('Y-m-d H:i:s')
    ];
    $history[] = $notificationRecord;
    saveJsonArray($cacheNotifications, $history);

    // Salvar no MySQL
    $pdo = function_exists('tryGetDBConnection') ? tryGetDBConnection() : null;
    if ($pdo instanceof PDO) {
        try {
            ensurePushTables($pdo);
            $stmt = $pdo->prepare("INSERT INTO `push_notifications_history` (`title`, `body`, `url`, `sent_count`) VALUES (?, ?, ?, ?)");
            $stmt->execute([$title, $body, $url, $activeCount]);
        } catch (\Throwable $t) {}
    }

    echo json_encode([
        'success' => true,
        'message' => "Notificação registrada com sucesso para {$activeCount} inscritos ativos!",
        'payload' => $notificationRecord
    ]);
    exit;
}

// -----------------------------------------------------------------------------
// GET: Status de Inscrições & Última Notificação (Público ou Admin)
// -----------------------------------------------------------------------------
if ($method === 'GET') {
    if ($action === 'latest') {
        // Retorna a última notificação para os navegadores verificarem
        $history = loadJsonArray($cacheNotifications);
        $latest = !empty($history) ? end($history) : null;
        echo json_encode(['success' => true, 'latest' => $latest]);
        exit;
    }

    // Listagem para o admin
    $auth = requireAdminPermission('push', 'view');

    $subs = loadJsonArray($cacheSubscriptions);
    $history = loadJsonArray($cacheNotifications);

    echo json_encode([
        'success' => true,
        'total_subscriptions' => count($subs),
        'active_subscriptions' => count(array_filter($subs, fn($s) => ($s['is_active'] ?? 1) == 1)),
        'history' => array_reverse($history)
    ]);
    exit;
}

http_response_code(405);
echo json_encode(['success' => false, 'error' => 'Método não permitido.']);
