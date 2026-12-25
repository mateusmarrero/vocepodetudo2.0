<?php
/**
 * api/contact.php - Fale Conosco & Central de Mensagens Administrativa
 * Você Pode Tudo — Plataforma Oficial
 */

declare(strict_types=1);

require_once __DIR__ . '/config.php';
header('Content-Type: application/json; charset=utf-8');
vptApplyCors();

$cacheFile = __DIR__ . '/cache_contacts.json';

// Helper para ler mensagens do cache
function loadContactsCache(string $path): array {
    if (file_exists($path)) {
        $raw = @file_get_contents($path);
        if ($raw) {
            $data = json_decode($raw, true);
            if (is_array($data)) return $data;
        }
    }
    return [];
}

// Helper para salvar mensagens no cache
function saveContactsCache(string $path, array $data): bool {
    return (bool) @file_put_contents($path, json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
}

// -------------------------------------------------------------
// VERIFICA SE É UMA REQUISIÇÃO ADMINISTRATIVA
// -------------------------------------------------------------
$headers = function_exists('getallheaders') ? getallheaders() : [];
$authHeader = $headers['Authorization'] ?? $headers['authorization'] ?? $_SERVER['HTTP_AUTHORIZATION'] ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '';
$isAdminReq = !empty($authHeader) && stripos($authHeader, 'Bearer ') === 0;
$requestedAction = (string) ($_GET['action'] ?? '');
$isAdminAction = in_array($requestedAction, ['list', 'update_status', 'delete', 'reply'], true);

if ($isAdminReq || isset($_GET['admin']) || $isAdminAction) {
    $action = $requestedAction !== '' ? $requestedAction : 'list';
    $contactPerm = ($action === 'delete') ? 'delete' : (($action === 'list') ? 'view' : 'create_edit');
    $auth = requireAdminPermission('messages', $contactPerm);
    $contacts = loadContactsCache($cacheFile);

    // 1. LISTAR MENSAGENS COM FILTRO E BUSCA
    if ($action === 'list') {
        $filterStatus = $_GET['status'] ?? 'all';
        $search = trim(mb_strtolower((string) ($_GET['search'] ?? '')));

        $filtered = array_filter($contacts, function($c) use ($filterStatus, $search) {
            if ($filterStatus !== 'all' && ($c['status'] ?? 'nao_lida') !== $filterStatus) {
                return false;
            }
            if (!empty($search)) {
                $haystack = mb_strtolower(($c['nome'] ?? '') . ' ' . ($c['email'] ?? '') . ' ' . ($c['assunto'] ?? '') . ' ' . ($c['mensagem'] ?? ''));
                if (strpos($haystack, $search) === false) return false;
            }
            return true;
        });

        // Contadores
        $unreadCount = count(array_filter($contacts, fn($c) => ($c['status'] ?? 'nao_lida') === 'nao_lida'));
        $repliedCount = count(array_filter($contacts, fn($c) => ($c['status'] ?? '') === 'respondida'));
        $archivedCount = count(array_filter($contacts, fn($c) => ($c['status'] ?? '') === 'arquivada'));

        jsonResponse([
            'success' => true,
            'total' => count($contacts),
            'unread_count' => $unreadCount,
            'replied_count' => $repliedCount,
            'archived_count' => $archivedCount,
            'messages' => array_values($filtered)
        ]);
    }

    // 2. ATUALIZAR STATUS DA MENSAGEM (ex: nao_lida -> lida, respondida, arquivada)
    if ($action === 'update_status' && $_SERVER['REQUEST_METHOD'] === 'POST') {
        $input = json_decode(file_get_contents('php://input'), true);

        $id = trim((string) ($input['id'] ?? ''));
        $newStatus = trim((string) ($input['status'] ?? 'lida'));

        $allowedStatuses = ['nao_lida', 'lida', 'respondida', 'arquivada'];
        if (!in_array($newStatus, $allowedStatuses, true)) {
            jsonResponse(['success' => false, 'error' => 'Status inválido.'], 400);
        }

        $found = false;
        foreach ($contacts as &$c) {
            if (($c['id'] ?? '') === $id) {
                $c['status'] = $newStatus;
                $c['updated_at'] = date('Y-m-d H:i:s');
                $found = true;
                break;
            }
        }
        unset($c);

        if (!$found) {
            jsonResponse(['success' => false, 'error' => 'Mensagem não encontrada.'], 404);
        }

        saveContactsCache($cacheFile, $contacts);
        jsonResponse(['success' => true, 'message' => "Status atualizado para '$newStatus'."]);
    }

    // 3. EXCLUIR MENSAGEM
    if ($action === 'delete' && $_SERVER['REQUEST_METHOD'] === 'POST') {
        $input = json_decode(file_get_contents('php://input'), true);

        $id = trim((string) ($input['id'] ?? ''));

        $initialCount = count($contacts);
        $contacts = array_values(array_filter($contacts, fn($c) => ($c['id'] ?? '') !== $id));

        if (count($contacts) === $initialCount) {
            jsonResponse(['success' => false, 'error' => 'Mensagem não encontrada.'], 404);
        }

        saveContactsCache($cacheFile, $contacts);
        jsonResponse(['success' => true, 'message' => 'Mensagem excluída com sucesso.']);
    }

    // 4. REGISTRAR RESPOSTA ENVIADA AO VISITANTE
    if ($action === 'reply' && $_SERVER['REQUEST_METHOD'] === 'POST') {
        $input = json_decode(file_get_contents('php://input'), true);

        $id = trim((string) ($input['id'] ?? ''));
        $replyText = trim((string) ($input['reply_text'] ?? ''));

        if (empty($id) || empty($replyText)) {
            jsonResponse(['success' => false, 'error' => 'ID e texto da resposta são obrigatórios.'], 400);
        }

        $targetMsg = null;
        foreach ($contacts as &$c) {
            if (($c['id'] ?? '') === $id) {
                $c['status'] = 'respondida';
                $c['reply'] = htmlspecialchars($replyText, ENT_QUOTES, 'UTF-8');
                $c['replied_at'] = date('Y-m-d H:i:s');
                $c['replied_by'] = $auth['username'] ?? 'admin';
                $targetMsg = $c;
                break;
            }
        }
        unset($c);

        if (!$targetMsg) {
            jsonResponse(['success' => false, 'error' => 'Mensagem não encontrada.'], 404);
        }

        saveContactsCache($cacheFile, $contacts);

        // Tentativa de envio real por e-mail se mail() habilitado
        $destEmail = str_replace(["\r", "\n", "\0"], '', (string)($targetMsg['email'] ?? ''));
        if (filter_var($destEmail, FILTER_VALIDATE_EMAIL)) {
            $safeSubj = str_replace(["\r", "\n", "\0"], ' ', (string)($targetMsg['assunto'] ?? 'Contato'));
            $safeNome = str_replace(["\r", "\n", "\0"], ' ', (string)($targetMsg['nome'] ?? 'Visitante'));
            $subj = "Re: " . $safeSubj . " — Você Pode Tudo";
            $body = "Olá, " . $safeNome . "!\n\n" .
                    "Recebemos sua mensagem enviada pelo Portal Você Pode Tudo e estamos respondendo:\n\n" .
                    $replyText . "\n\n" .
                    "---\nEquipe Você Pode Tudo\nhttps://vocepodetudo.com";
            $headers = "From: contato@vocepodetudo.com\r\n" .
                       "Reply-To: contato@vocepodetudo.com\r\n" .
                       "X-Mailer: PHP/" . phpversion();
            @mail($destEmail, $subj, $body, $headers);
        }

        jsonResponse([
            'success' => true, 
            'message' => 'Resposta registrada e e-mail encaminhado ao visitante.'
        ]);
    }

    jsonResponse(['success' => false, 'error' => 'Ação administrativa inválida.'], 400);
}

// -------------------------------------------------------------
// ENVIO PÚBLICO DE MENSAGEM (FORMULÁRIO DE CONTATO)
// -------------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'GET' && ($_GET['action'] ?? '') === 'challenge') {
    $a = random_int(2, 9);
    $b = random_int(2, 9);
    $payload = [
        'ans' => (string)($a + $b),
        'exp' => time() + 900,
        'nonce' => bin2hex(random_bytes(8))
    ];
    $b64 = rtrim(strtr(base64_encode(json_encode($payload)), '+/', '-_'), '=');
    $sig = hash_hmac('sha256', 'vpt_contact_cap|' . $b64, JWT_SECRET);
    echo json_encode([
        'success' => true,
        'question' => "Quanto é {$a} + {$b}?",
        'challenge_token' => $b64 . '.' . $sig
    ]);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Método não permitido']);
    exit;
}

vptEnforceRateLimit('contact_submit', vptGetClientIp(), 5, 600);

$rawBody = file_get_contents('php://input');
if (strlen((string)$rawBody) > 16384) {
    http_response_code(413);
    echo json_encode(['success' => false, 'message' => 'Conteúdo muito grande. Reduza o tamanho da mensagem.']);
    exit;
}

$input = json_decode((string)$rawBody, true);

// Honeypot anti-spam
if (!empty($input['website_hp'])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Solicitação rejeitada pela proteção anti-spam.']);
    exit;
}

// Desafio anti-bot (obrigatório para o formulário /contato ou quando enviado)
$formOrigin = (string)($input['form_origin'] ?? '');
$captchaToken = trim((string)($input['captcha_token'] ?? ''));
$captchaAnswer = trim((string)($input['captcha_answer'] ?? ''));
if ($formOrigin === 'contato' || $captchaToken !== '') {
    $capOk = false;
    $parts = explode('.', $captchaToken, 2);
    if (count($parts) === 2) {
        [$b64, $sig] = $parts;
        $expectedSig = hash_hmac('sha256', 'vpt_contact_cap|' . $b64, JWT_SECRET);
        if (hash_equals($expectedSig, $sig)) {
            $rawCap = base64_decode(strtr($b64, '-_', '+/'), true);
            $capData = $rawCap ? json_decode($rawCap, true) : null;
            if (is_array($capData) && !empty($capData['exp']) && (int)$capData['exp'] >= time()) {
                $capOk = hash_equals((string)($capData['ans'] ?? ''), $captchaAnswer);
            }
        }
    }
    if (!$capOk) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Verificação anti-spam incorreta ou expirada. Responda o cálculo novamente.', 'refresh_captcha' => true]);
        exit;
    }
}

$nome = mb_substr(trim(str_replace(["\r", "\n", "\0"], ' ', (string) ($input['nome'] ?? ''))), 0, 120);
$email = trim(str_replace(["\r", "\n", "\0"], '', (string) ($input['email'] ?? '')));
$assunto = mb_substr(trim(str_replace(["\r", "\n", "\0"], ' ', (string) ($input['assunto'] ?? 'Contato Geral'))), 0, 150);
$mensagem = mb_substr(trim(str_replace("\0", '', (string) ($input['mensagem'] ?? ''))), 0, 4000);

if (preg_match('/\b(?:javascript|vbscript):|data:(?:text\/html|image\/svg\+xml)/i', $assunto . ' ' . $mensagem)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Conteúdo não permitido detectado na mensagem.']);
    exit;
}

if (empty($nome) || empty($email) || empty($mensagem)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Por favor, preencha seu nome, e-mail e sua mensagem.']);
    exit;
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'O e-mail informado é inválido.']);
    exit;
}

$contacts = loadContactsCache($cacheFile);

$novaMensagem = [
    'id' => uniqid('msg_'),
    'data' => date('Y-m-d H:i:s'),
    'ip' => vptGetClientIp(),
    'nome' => htmlspecialchars($nome, ENT_QUOTES, 'UTF-8'),
    'email' => htmlspecialchars($email, ENT_QUOTES, 'UTF-8'),
    'assunto' => htmlspecialchars($assunto, ENT_QUOTES, 'UTF-8'),
    'mensagem' => htmlspecialchars($mensagem, ENT_QUOTES, 'UTF-8'),
    'status' => 'nao_lida'
];

array_unshift($contacts, $novaMensagem);

// Limitar histórico a 500 mensagens
if (count($contacts) > 500) {
    $contacts = array_slice($contacts, 0, 500);
}

if (!saveContactsCache($cacheFile, $contacts)) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Não foi possível salvar sua mensagem no momento. Envie diretamente para contato@vocepodetudo.com.'
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

// Notificar administrador por e-mail se configurado (cabeçalhos sanitizados contra CRLF injection)
@mail('contato@vocepodetudo.com', "[Você Pode Tudo] Nova mensagem de $nome: $assunto", "Mensagem de: $nome ($email)\n\n$mensagem", "From: contato@vocepodetudo.com\r\nReply-To: $email");

echo json_encode([
    'success' => true,
    'message' => 'Mensagem enviada com sucesso! Nossa equipe entrará em contato em breve.'
], JSON_UNESCAPED_UNICODE);
