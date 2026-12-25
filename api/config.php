<?php
/**
 * Configuração Geral da API & Conexão MySQL (PDO)
 * Portal Você Pode Tudo — ServerByte / cPanel
 */

// Padronização Estrita do Fuso Horário Oficial (Horário de Brasília - UTC-3)
date_default_timezone_set('America/Sao_Paulo');

// Desabilitar exibição direta de erros no frontend em produção (mas logar no servidor)
ini_set('display_errors', 0);
ini_set('log_errors', 1);
error_reporting(E_ALL);
if (!headers_sent()) {
    @header_remove('X-Powered-By');
}

/**
 * Carrega segredos a partir de variáveis de ambiente ou api/secrets.php (não versionado)
 */
function vptSecret(string $key, string $default = ''): string {
    static $secrets = null;
    if ($secrets === null) {
        $secretsFile = __DIR__ . '/secrets.php';
        $loaded = is_file($secretsFile) ? @include $secretsFile : null;
        $secrets = is_array($loaded) ? $loaded : [];
    }
    $envVal = getenv($key);
    if ($envVal !== false && $envVal !== '') {
        return (string) $envVal;
    }
    if (!empty($_ENV[$key])) {
        return (string) $_ENV[$key];
    }
    if (isset($secrets[$key]) && $secrets[$key] !== '') {
        return (string) $secrets[$key];
    }
    return $default;
}

/**
 * Aplica política CORS estrita baseada em allowlist (elimina Access-Control-Allow-Origin: *)
 */
function vptApplyCors(): void {
    $origin = $_SERVER['HTTP_ORIGIN'] ?? '';
    $allowedOrigins = [
        'https://vocepodetudo.com',
        'https://www.vocepodetudo.com'
    ];
    $serverName = strtolower((string)($_SERVER['SERVER_NAME'] ?? ''));
    if ($serverName === 'localhost' || $serverName === '127.0.0.1' || getenv('VPT_ENV') === 'local') {
        $allowedOrigins = array_merge($allowedOrigins, [
            'http://localhost:3000',
            'http://localhost:3333',
            'http://localhost:3456',
            'http://127.0.0.1:8998',
            'http://127.0.0.1:8999'
        ]);
    }
    if (!headers_sent()) {
        if ($origin !== '' && in_array($origin, $allowedOrigins, true)) {
            header("Access-Control-Allow-Origin: $origin");
            header('Access-Control-Allow-Credentials: true');
            header('Vary: Origin');
        } elseif ($origin !== '') {
            header('Vary: Origin');
        }
        header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
        header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With, X-Cron-Key, Origin, Accept');
    }
}

/**
 * Obtém o IP real da conexão direta sem confiar em headers forjáveis para Rate Limit
 */
function vptGetClientIp(): string {
    $remoteAddr = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
    return filter_var($remoteAddr, FILTER_VALIDATE_IP) ? $remoteAddr : '127.0.0.1';
}

/**
 * Rate Limiter leve persistido com hash SHA-256 para proteção contra força bruta e spam
 */
function vptEnforceRateLimit(string $scope, string $identifier, int $maxHits = 10, int $windowSeconds = 300): void {
    $file = __DIR__ . '/cache_ratelimit.json';
    $now = time();
    $key = hash('sha256', $scope . '|' . $identifier);

    $fp = @fopen($file, 'c+');
    $store = [];
    if ($fp) {
        @flock($fp, LOCK_EX);
        $raw = stream_get_contents($fp);
        $decoded = $raw ? json_decode($raw, true) : null;
        if (is_array($decoded)) {
            $store = $decoded;
        }
        // Limpar janelas antigas para evitar crescimento indefinido
        foreach ($store as $k => $timestamps) {
            if (!is_array($timestamps)) {
                unset($store[$k]);
                continue;
            }
            $fresh = array_values(array_filter($timestamps, function ($ts) use ($now, $windowSeconds) {
                return is_int($ts) && ($now - $ts) < $windowSeconds;
            }));
            if (empty($fresh)) {
                unset($store[$k]);
            } else {
                $store[$k] = $fresh;
            }
        }
        if (count($store) > 2000) {
            $store = array_slice($store, -1000, null, true);
        }

        $hits = $store[$key] ?? [];
        if (count($hits) >= $maxHits) {
            @flock($fp, LOCK_UN);
            @fclose($fp);
            $retryAfter = max(1, $windowSeconds - ($now - min($hits)));
            if (!headers_sent()) {
                header('Retry-After: ' . $retryAfter);
            }
            jsonResponse([
                'error' => true,
                'message' => 'Muitas requisições em pouco tempo. Aguarde alguns minutos e tente novamente.'
            ], 429);
        }

        $hits[] = $now;
        $store[$key] = $hits;
        ftruncate($fp, 0);
        rewind($fp);
        fwrite($fp, json_encode($store));
        @flock($fp, LOCK_UN);
        @fclose($fp);
    }
}

/**
 * Valida chave de Cron em tempo constante (suporta Header X-Cron-Key ou parâmetro)
 */
function vptVerifyCronKey(string $expectedSecret): bool {
    if ($expectedSecret === '') {
        return false;
    }
    $headerOrPost = (string)($_SERVER['HTTP_X_CRON_KEY'] ?? $_POST['cron_key'] ?? '');
    $provided = $headerOrPost;
    if ($provided === '' && isset($_GET['cron_key']) && $_GET['cron_key'] !== '') {
        $provided = (string)$_GET['cron_key'];
        error_log('[Security] cron_key via GET está obsoleto; migre para header X-Cron-Key.');
    }
    if ($provided === '') {
        return false;
    }
    return hash_equals($expectedSecret, $provided);
}

// Aplicar CORS restrito por origem permitida
vptApplyCors();

if (isset($_SERVER['REQUEST_METHOD']) && $_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

// Configurações do Banco de Dados MySQL na ServerByte / StackCP (carregadas de api/secrets.php ou ambiente)
define('DB_HOST', vptSecret('DB_HOST'));
define('DB_NAME', vptSecret('DB_NAME'));
define('DB_USER', vptSecret('DB_USER'));
define('DB_PASS', vptSecret('DB_PASS'));
define('DB_CHARSET', 'utf8mb4');

// Chaves Secretas para Assinatura de Tokens (HMAC-SHA256) e Cron - Carregadas fora do código-fonte
define('JWT_SECRET', vptSecret('JWT_SECRET'));
define('JWT_STUDENT_SECRET', vptSecret('JWT_STUDENT_SECRET'));
define('CRON_SECRET_JOBS', vptSecret('CRON_SECRET_JOBS'));
define('CRON_SECRET_COURSES', vptSecret('CRON_SECRET_COURSES'));
define('CRON_SECRET_LINKS', vptSecret('CRON_SECRET_LINKS'));
define('CRON_SECRET_SOCIAL', vptSecret('CRON_SECRET_SOCIAL'));
define('TOKEN_EXPIRATION_SECONDS', 86400 * 7); // 7 dias de validade do token

/**
 * Retorna conexão PDO ativa com o MySQL
 */
function getDBConnection() {
    static $pdo = null;
    if ($pdo !== null) {
        return $pdo;
    }

    $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];

    try {
        $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        // Garantir que a sessão MySQL opere estritamente no fuso de Brasília (UTC-3)
        $pdo->exec("SET time_zone = '-03:00'");
        return $pdo;
    } catch (PDOException $e) {
        error_log("Erro de Conexão MySQL: " . $e->getMessage());
        // Resposta segura em produção: NUNCA vazar detalhes de infraestrutura ou diagnóstico
        jsonResponse([
            'error' => true,
            'message' => 'Serviço temporariamente indisponível. Tente novamente mais tarde.'
        ], 503);
    }
}

/**
 * Tenta conexão PDO sem interromper a execução com jsonResponse caso falhe
 */
function tryGetDBConnection() {
    static $attempted = false;
    static $safePdo = null;

    if ($attempted) return $safePdo;
    $attempted = true;

    $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
        PDO::ATTR_TIMEOUT            => 2
    ];

    try {
        $safePdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        // Garantir que a sessão MySQL opere estritamente no fuso de Brasília (UTC-3)
        $safePdo->exec("SET time_zone = '-03:00'");
        return $safePdo;
    } catch (Throwable $e) {
        error_log("tryGetDBConnection failed: " . $e->getMessage());
        return null;
    }
}

/**
 * Responde em JSON com código HTTP apropriado
 */
function jsonResponse($data, $statusCode = 200) {
    http_response_code($statusCode);
    header('Content-Type: application/json; charset=UTF-8');
    header('Cache-Control: private, no-cache, no-store, must-revalidate, max-age=0');
    header('Pragma: no-cache');
    header('Expires: 0');
    vptApplyCors();
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('Strict-Transport-Security: max-age=63072000; includeSubDomains; preload');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

// Definição central de módulos, presets e permissões granulares
require_once __DIR__ . '/permissions.php';

/**
 * Gera Token Criptográfico Seguro de Administrador (HMAC-SHA256)
 * Suporta múltiplos perfis ('super_admin', 'admin', 'editor', 'moderator', 'viewer', 'custom') e token_version
 */
function generateToken($userId, $username, $role = 'viewer', $tokenVersion = 1) {
    if (!is_string(JWT_SECRET) || strlen(JWT_SECRET) < 16) {
        error_log('[Auth] JWT_SECRET ausente ou curto demais.');
        jsonResponse(['error' => true, 'message' => 'Configuração de segurança do servidor indisponível.'], 500);
    }
    $allowedRoles = ['super_admin', 'admin', 'editor', 'moderator', 'viewer', 'custom'];
    $validRole = in_array((string)$role, $allowedRoles, true) ? (string)$role : 'custom';
    $header = base64_encode(json_encode(['typ' => 'JWT', 'alg' => 'HS256']));
    $payload = base64_encode(json_encode([
        'uid' => (int)$userId,
        'user' => $username,
        'role' => $validRole,
        'tv' => max(1, (int)$tokenVersion),
        'exp' => time() + TOKEN_EXPIRATION_SECONDS,
        'iat' => time()
    ]));
    $signature = hash_hmac('sha256', "$header.$payload", JWT_SECRET);
    return "$header.$payload.$signature";
}

/**
 * Valida Token Criptográfico com segredo configurável
 */
function verifyToken($token, $secret = JWT_SECRET) {
    if (!is_string($secret) || strlen($secret) < 16) {
        return false;
    }
    if (!$token || substr_count($token, '.') !== 2) {
        return false;
    }
    list($header, $payload, $signature) = explode('.', $token);
    $expectedSignature = hash_hmac('sha256', "$header.$payload", $secret);

    if (!hash_equals($expectedSignature, $signature)) {
        return false;
    }

    $data = json_decode(base64_decode($payload), true);
    if (!$data || !isset($data['exp']) || time() > $data['exp']) {
        return false; // Expirado ou inválido
    }

    return $data;
}

/**
 * Proteção de Rota: Exige autenticação e autorização explícita de Administrador (Role + Permissões em Tempo Real)
 * Valida status ativo, expiração e token_version diretamente no banco de dados.
 */
function requireAdmin($allowViewer = false, $module = null, $action = null) {
    $headers = function_exists('getallheaders') ? getallheaders() : [];
    $authHeader = $headers['Authorization'] ?? $headers['authorization'] ?? $_SERVER['HTTP_AUTHORIZATION'] ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '';

    $token = '';
    $reqMethod = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
    $csrfHeader = (string)($headers['X-CSRF-Token'] ?? $headers['x-csrf-token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    $csrfCookie = (string)($_COOKIE['vpt_csrf_token'] ?? '');
    $hasValidCsrf = ($csrfHeader !== '' && $csrfCookie !== '' && hash_equals($csrfCookie, $csrfHeader));
    if (preg_match('/Bearer\s(\S+)/', $authHeader, $matches)) {
        $token = $matches[1];
    } elseif (isset($_COOKIE['vpt_auth_token']) && (in_array($reqMethod, ['GET', 'HEAD'], true) || $hasValidCsrf)) {
        $token = $_COOKIE['vpt_auth_token'];
    }

    if (empty($token)) {
        jsonResponse([
            'error' => true,
            'message' => 'Autenticação necessária. Token de administrador ausente.'
        ], 401);
    }

    // 1. Validação Criptográfica da Assinatura e Expiração usando a chave de Administrador
    $userData = verifyToken($token, JWT_SECRET);
    if (!$userData) {
        jsonResponse([
            'error' => true,
            'message' => 'Token de administrador inválido ou expirado. Faça login novamente.'
        ], 401);
    }

    // 2. Verificação Estrita de Role (Mitigação P0 contra Escalada de Privilégios: Sem papel implícito)
    $isStudent = (isset($userData['role']) && $userData['role'] === 'student') || isset($userData['sub']);
    $role = (string)($userData['role'] ?? '');
    $allowedRoles = ['super_admin', 'admin', 'editor', 'moderator', 'viewer', 'custom'];
    $isStaff = (!empty($userData['user']) && in_array($role, $allowedRoles, true));

    if ($isStudent || !$isStaff) {
        jsonResponse([
            'error' => true,
            'message' => 'Acesso negado. Esta operação exige privilégios administrativos.'
        ], 403);
    }

    // 3. Validação em Tempo Real no Banco de Dados (Status, Expiração, Revogação de Sessão e Permissões)
    $pdo = function_exists('tryGetDBConnection') ? tryGetDBConnection() : null;
    if ($pdo instanceof PDO) {
        ensureAdminUsersSchema($pdo);
        $stmt = $pdo->prepare("SELECT id, username, full_name, first_name, last_name, email, job_title, department, bio, phone, linkedin_url, avatar_url, role, permissions, is_active, expires_at, must_change_password, token_version, totp_enabled FROM admin_users WHERE id = ? LIMIT 1");
        $stmt->execute([(int)($userData['uid'] ?? 0)]);
        $dbUser = $stmt->fetch();

        if (!$dbUser) {
            jsonResponse([
                'error' => true,
                'message' => 'Usuário administrativo não encontrado ou removido. Faça login novamente.'
            ], 401);
        }

        if (empty($dbUser['is_active'])) {
            jsonResponse([
                'error' => true,
                'message' => 'Sua conta administrativa foi suspensa. Contate o Super Administrador.'
            ], 403);
        }

        if (!empty($dbUser['expires_at']) && strtotime((string)$dbUser['expires_at']) <= time()) {
            jsonResponse([
                'error' => true,
                'message' => 'O acesso temporário desta conta expirou. Contate o Super Administrador.'
            ], 403);
        }

        $tokenVersion = (int)($userData['tv'] ?? 1);
        $dbTokenVersion = (int)($dbUser['token_version'] ?? 1);
        if ($tokenVersion !== $dbTokenVersion) {
            jsonResponse([
                'error' => true,
                'message' => 'Sessão encerrada pelo administrador. Faça login novamente.'
            ], 401);
        }

        $role = !empty($dbUser['role']) ? (string)$dbUser['role'] : $role;
        $userData['role'] = $role;
        $userData['user'] = $dbUser['username'];
        $userData['full_name'] = $dbUser['full_name'] ?? $dbUser['username'];
        $userData['first_name'] = $dbUser['first_name'] ?? '';
        $userData['last_name'] = $dbUser['last_name'] ?? '';
        $userData['email'] = $dbUser['email'] ?? '';
        $userData['job_title'] = $dbUser['job_title'] ?? '';
        $userData['department'] = $dbUser['department'] ?? '';
        $userData['bio'] = $dbUser['bio'] ?? '';
        $userData['phone'] = $dbUser['phone'] ?? '';
        $userData['linkedin_url'] = $dbUser['linkedin_url'] ?? '';
        $userData['avatar_url'] = $dbUser['avatar_url'] ?? '';
        $userData['must_change_password'] = !empty($dbUser['must_change_password']);
        $userData['permissions'] = resolveUserPermissions($dbUser);
    } else {
        jsonResponse([
            'error' => true,
            'message' => 'Serviço de validação administrativa temporariamente indisponível.'
        ], 503);
    }

    // 4. Verificação Granular de Módulo e Ação (quando especificada pela rota)
    if ($module !== null && $action !== null) {
        if (!hasAdminPermission($userData, (string)$module, (string)$action)) {
            jsonResponse([
                'error' => true,
                'message' => 'Acesso negado: você não possui permissão para esta ação (' . $module . ':' . $action . ').'
            ], 403);
        }
        return $userData;
    }

    // 5. Fallback para rotas legadas sem módulo explícito
    if (!$allowViewer && $role === 'viewer') {
        jsonResponse([
            'error' => true,
            'message' => 'Acesso negado: Perfil de visualizador possui permissão apenas de leitura.'
        ], 403);
    }

    return $userData;
}

/**
 * Verifica silenciosamente (sem encerrar com JSON 401) se há sessão administrativa válida via cookie HttpOnly.
 * Usado por admin.php para decidir se renderiza apenas a tela de login ou o painel completo.
 */
function vptGetAuthenticatedAdminSilent(): ?array {
    $token = (string)($_COOKIE['vpt_auth_token'] ?? '');
    if ($token === '') return null;

    $userData = verifyToken($token, JWT_SECRET);
    if (!is_array($userData)) return null;

    $isStudent = (isset($userData['role']) && $userData['role'] === 'student') || isset($userData['sub']);
    $role = (string)($userData['role'] ?? '');
    $allowedRoles = ['super_admin', 'admin', 'editor', 'moderator', 'viewer', 'custom'];
    if ($isStudent || empty($userData['user']) || !in_array($role, $allowedRoles, true)) {
        return null;
    }

    $pdo = function_exists('tryGetDBConnection') ? tryGetDBConnection() : null;
    if (!($pdo instanceof PDO)) return null;

    try {
        ensureAdminUsersSchema($pdo);
        $stmt = $pdo->prepare("SELECT id, username, full_name, role, permissions, is_active, expires_at, must_change_password, token_version FROM admin_users WHERE id = ? LIMIT 1");
        $stmt->execute([(int)($userData['uid'] ?? 0)]);
        $dbUser = $stmt->fetch();
        if (!$dbUser || empty($dbUser['is_active'])) return null;
        if (!empty($dbUser['expires_at']) && strtotime((string)$dbUser['expires_at']) <= time()) return null;
        if ((int)($userData['tv'] ?? 1) !== (int)($dbUser['token_version'] ?? 1)) return null;

        $userData['role'] = !empty($dbUser['role']) ? (string)$dbUser['role'] : $role;
        $userData['user'] = $dbUser['username'];
        $userData['full_name'] = $dbUser['full_name'] ?? $dbUser['username'];
        $userData['permissions'] = resolveUserPermissions($dbUser);
        return $userData;
    } catch (Throwable $e) {
        return null;
    }
}

/**
 * Helper explícito para exigir permissão granular em um módulo e ação
 */
function requireAdminPermission(string $module, string $action = 'view'): array {
    $allowViewer = ($action === 'view');
    return requireAdmin($allowViewer, $module, $action);
}

/**
 * Helper explícito para rotas de leitura administrativa (permite admin e viewer)
 */
function requireAdminRead() {
    return requireAdmin(true);
}

/**
 * Helper explícito para rotas de escrita/mutação administrativa (estrito para admin pleno)
 */
function requireAdminWrite() {
    return requireAdmin(false);
}

/**
 * Alias de compatibilidade retroativa para rotas administrativas existentes
 */
function requireAuth($allowViewer = false) {
    return requireAdmin($allowViewer);
}

/**
 * Verifica de forma não-bloqueante se a requisição atual possui sessão/token válido de administrador.
 * Retorna os dados do usuário administrativo autenticado ou null caso seja visitante anônimo ou inválido.
 * NUNCA aceita tokens por parâmetro GET para evitar vazamento ou contorno de links.
 */
function checkAdminSession(): ?array {
    $headers = function_exists('getallheaders') ? getallheaders() : [];
    $authHeader = $headers['Authorization'] ?? $headers['authorization'] ?? $_SERVER['HTTP_AUTHORIZATION'] ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '';

    $token = '';
    $reqMethod = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
    $csrfHeader = (string)($headers['X-CSRF-Token'] ?? $headers['x-csrf-token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    $csrfCookie = (string)($_COOKIE['vpt_csrf_token'] ?? '');
    $hasValidCsrf = ($csrfHeader !== '' && $csrfCookie !== '' && hash_equals($csrfCookie, $csrfHeader));
    if (preg_match('/Bearer\s(\S+)/', $authHeader, $matches)) {
        $token = $matches[1];
    } elseif (isset($_COOKIE['vpt_auth_token']) && (in_array($reqMethod, ['GET', 'HEAD'], true) || $hasValidCsrf)) {
        $token = $_COOKIE['vpt_auth_token'];
    }

    if (empty($token)) {
        return null;
    }

    $userData = verifyToken($token, JWT_SECRET);
    if (!$userData) {
        return null;
    }

    // Verificação Estrita de Role: Sem papel administrativo implícito
    $isStudent = (isset($userData['role']) && $userData['role'] === 'student') || isset($userData['sub']);
    $role = (string)($userData['role'] ?? '');
    $allowedRoles = ['super_admin', 'admin', 'editor', 'moderator', 'viewer', 'custom'];
    $isStaff = (!empty($userData['user']) && in_array($role, $allowedRoles, true));

    if ($isStudent || !$isStaff) {
        return null;
    }

    // Quando o token possui uid e MySQL está ativo, valida status/expiração/token_version em tempo real
    if (!empty($userData['uid'])) {
        $pdo = function_exists('tryGetDBConnection') ? tryGetDBConnection() : null;
        if ($pdo instanceof PDO) {
            try {
                ensureAdminUsersSchema($pdo);
                $stmt = $pdo->prepare("SELECT id, username, role, is_active, expires_at, token_version FROM admin_users WHERE id = ? LIMIT 1");
                $stmt->execute([(int)$userData['uid']]);
                $dbUser = $stmt->fetch();
                if (!$dbUser || empty($dbUser['is_active'])) {
                    return null;
                }
                if (!empty($dbUser['expires_at']) && strtotime((string)$dbUser['expires_at']) <= time()) {
                    return null;
                }
                if ((int)($userData['tv'] ?? 1) !== (int)($dbUser['token_version'] ?? 1)) {
                    return null;
                }
                $userData['role'] = !empty($dbUser['role']) ? (string)$dbUser['role'] : $role;
                $userData['user'] = $dbUser['username'];
            } catch (Throwable $e) {
                return null;
            }
        }
    }

    return $userData;
}

/**
 * Gera Token de Acesso do Aluno com Chave Isolada (HMAC-SHA256)
 */
function generateStudentToken($studentId, $name, $email) {
    if (!is_string(JWT_STUDENT_SECRET) || strlen(JWT_STUDENT_SECRET) < 16) {
        error_log('[Auth] JWT_STUDENT_SECRET ausente ou curto demais.');
        jsonResponse(['error' => true, 'message' => 'Configuração de segurança do servidor indisponível.'], 500);
    }
    $header = base64_encode(json_encode(['typ' => 'JWT', 'alg' => 'HS256']));
    $payload = base64_encode(json_encode([
        'sub' => (int) $studentId,
        'name' => $name,
        'email' => $email,
        'role' => 'student',
        'exp' => time() + (TOKEN_EXPIRATION_SECONDS * 4), // 28 dias para comodidade do aluno
        'iat' => time()
    ]));
    $signature = hash_hmac('sha256', "$header.$payload", JWT_STUDENT_SECRET);
    return "$header.$payload.$signature";
}

/**
 * Proteção de Rota: Exige autenticação de Aluno (Valida Role 'student' e Chave de Aluno)
 */
function requireStudentAuth() {
    $headers = function_exists('getallheaders') ? getallheaders() : [];
    $authHeader = $headers['Authorization'] ?? $headers['authorization'] ?? ($_SERVER['HTTP_AUTHORIZATION'] ?? '');

    $token = '';
    $reqMethod = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
    $csrfHeader = (string)($headers['X-CSRF-Token'] ?? $headers['x-csrf-token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    $csrfCookie = (string)($_COOKIE['vpt_csrf_token'] ?? '');
    $hasValidCsrf = ($csrfHeader !== '' && $csrfCookie !== '' && hash_equals($csrfCookie, $csrfHeader));
    if (preg_match('/Bearer\s(\S+)/', $authHeader, $matches)) {
        $token = $matches[1];
    } elseif (isset($_COOKIE['vpt_student_token']) && (in_array($reqMethod, ['GET', 'HEAD'], true) || $hasValidCsrf)) {
        $token = $_COOKIE['vpt_student_token'];
    }

    if (empty($token)) {
        jsonResponse([
            'error' => true,
            'message' => 'Autenticação de aluno necessária. Token ausente.'
        ], 401);
    }

    // 1. Validar exclusivamente com a chave isolada de alunos
    $tokenData = verifyToken($token, JWT_STUDENT_SECRET);

    // 2. Garantir que a role seja estritamente 'student' e possua 'sub'
    if (!$tokenData || ($tokenData['role'] ?? '') !== 'student' || empty($tokenData['sub'])) {
        jsonResponse([
            'error' => true,
            'message' => 'Sessão do aluno expirada ou inválida. Por favor, faça login.'
        ], 401);
    }

    // 3. Verificação em tempo real no MySQL (conta ativa / não excluída)
    $pdo = function_exists('tryGetDBConnection') ? tryGetDBConnection() : null;
    if ($pdo instanceof PDO) {
        try {
            $stmt = $pdo->prepare("SELECT id, is_active FROM students WHERE id = ? LIMIT 1");
            $stmt->execute([(int)$tokenData['sub']]);
            $dbStudent = $stmt->fetch();
            if (!$dbStudent) {
                jsonResponse([
                    'error' => true,
                    'message' => 'Conta de aluno não encontrada ou removida. Faça login novamente.'
                ], 401);
            }
            if (isset($dbStudent['is_active']) && (int)$dbStudent['is_active'] === 0) {
                jsonResponse([
                    'error' => true,
                    'message' => 'Sua conta de aluno foi suspensa. Contate o suporte.'
                ], 403);
            }
        } catch (Throwable $e) {
            error_log('[requireStudentAuth] Falha na validação de aluno no banco: ' . $e->getMessage());
        }
    }

    return $tokenData;
}

/**
 * Sanitiza valores para exportação segura em arquivos CSV (Anti-Formula Injection / CWE-1236)
 * Previne execução de comandos arbitrários no Excel/Calc via =, +, -, @, \t, \r
 */
function sanitizeCsvField($value): string {
    if ($value === null) {
        return '';
    }
    $str = (string) $value;
    $trimmed = ltrim($str);
    if ($trimmed !== '' && in_array($trimmed[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
        return "'" . $str;
    }
    return $str;
}

/**
 * Validação rigorosa contra SSRF (Server-Side Request Forgery / CWE-918)
 * Garante que a URL externa aponte estritamente para endereços IP públicos e protocolos HTTP/HTTPS
 */
function isSafePublicUrl(string $url, ?string &$resolvedIp = null): bool {
    $parsed = parse_url($url);
    if (!$parsed || empty($parsed['scheme']) || empty($parsed['host'])) {
        return false;
    }

    $scheme = strtolower($parsed['scheme']);
    if ($scheme !== 'http' && $scheme !== 'https') {
        return false;
    }

    $host = strtolower($parsed['host']);
    
    // Bloqueio imediato de nomes locais e metadados
    if (in_array($host, ['localhost', 'loopback', 'metadata.google.internal', 'instance-data'], true)) {
        return false;
    }

    // Se for IP direto, valida
    if (filter_var($host, FILTER_VALIDATE_IP)) {
        $ip = $host;
    } else {
        // Resolução DNS
        $ips = @gethostbynamel($host);
        if (!$ips || empty($ips)) {
            return false;
        }
        $ip = $ips[0];
    }

    $resolvedIp = $ip;

    // Garante que o IP seja IPv4 ou IPv6 estritamente público
    $isPublic = filter_var(
        $ip,
        FILTER_VALIDATE_IP,
        FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE
    );

    if (!$isPublic) {
        return false;
    }

    // Verificações adicionais de faixas sensíveis (ex: AWS/GCP/Azure link-local metadata 169.254.x.x)
    if (strpos($ip, '169.254.') === 0 || strpos($ip, '127.') === 0 || strpos($ip, '0.') === 0) {
        return false;
    }

    return true;
}

/**
 * Registra uma ação de auditoria de forma centralizada (MySQL com fallback para JSON).
 * Nunca grava senhas, tokens ou segredos.
 */
function vptRecordAuditLog(string $username, string $action, $details = ''): bool {
    $detailsStr = is_array($details)
        ? (json_encode($details, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '')
        : (string)$details;
    $username = mb_substr(trim($username) !== '' ? trim($username) : 'system', 0, 100);
    $action = mb_substr(trim($action) !== '' ? trim($action) : 'unknown', 0, 100);
    $ip = vptGetClientIp();
    $ua = substr((string)($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 255);

    $pdo = function_exists('tryGetDBConnection') ? tryGetDBConnection() : null;
    if ($pdo instanceof PDO) {
        try {
            $pdo->exec("CREATE TABLE IF NOT EXISTS `admin_audit_logs` (
                `id` INT AUTO_INCREMENT PRIMARY KEY,
                `admin_username` VARCHAR(100) NOT NULL,
                `action` VARCHAR(100) NOT NULL,
                `details` TEXT NULL,
                `ip_address` VARCHAR(45) NULL,
                `user_agent` VARCHAR(255) NULL,
                `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                INDEX `idx_admin_username` (`admin_username`),
                INDEX `idx_action` (`action`),
                INDEX `idx_created_at` (`created_at`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;");
            $stmt = $pdo->prepare("INSERT INTO `admin_audit_logs` (`admin_username`, `action`, `details`, `ip_address`, `user_agent`)
                                   VALUES (?, ?, ?, ?, ?)");
            $stmt->execute([$username, $action, $detailsStr, $ip, $ua]);
            return true;
        } catch (\Throwable $t) {
            error_log("[Audit Log SQL Error] " . $t->getMessage());
        }
    }

    $cacheAuditFile = __DIR__ . '/cache_audit_logs.json';
    $logs = [];
    if (file_exists($cacheAuditFile)) {
        $raw = @file_get_contents($cacheAuditFile);
        if ($raw) {
            $logs = json_decode($raw, true) ?: [];
        }
    }

    $entry = [
        'id' => uniqid('log_'),
        'admin_username' => htmlspecialchars($username, ENT_QUOTES, 'UTF-8'),
        'action' => htmlspecialchars($action, ENT_QUOTES, 'UTF-8'),
        'details' => htmlspecialchars($detailsStr, ENT_QUOTES, 'UTF-8'),
        'ip_address' => $ip,
        'user_agent' => htmlspecialchars($ua, ENT_QUOTES, 'UTF-8'),
        'created_at' => date('Y-m-d H:i:s')
    ];

    array_unshift($logs, $entry);
    if (count($logs) > 1000) {
        $logs = array_slice($logs, 0, 1000);
    }

    @file_put_contents($cacheAuditFile, json_encode($logs, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE), LOCK_EX);
    return true;
}

/**
 * Criptografia autenticada em repouso (AES-256-GCM) para segredos TOTP e tokens OAuth.
 */
function vptGetEncryptionKey(): string {
    $fallback = defined('JWT_SECRET') ? (string)JWT_SECRET : '';
    $raw = vptSecret('DATA_ENCRYPTION_KEY', $fallback);
    if (!is_string($raw) || strlen($raw) < 16) {
        throw new \RuntimeException('Chave de criptografia não configurada.');
    }
    return hash('sha256', $raw, true);
}

function vptEncryptSecret(string $plain): string {
    if ($plain === '' || strpos($plain, 'enc:v1:') === 0) {
        return $plain;
    }
    if (!function_exists('openssl_encrypt')) {
        error_log('[Security] OpenSSL indisponível para criptografia de segredo.');
        throw new \RuntimeException('Criptografia indisponível no servidor.');
    }
    $iv = random_bytes(12);
    $tag = '';
    $cipher = openssl_encrypt($plain, 'aes-256-gcm', vptGetEncryptionKey(), OPENSSL_RAW_DATA, $iv, $tag, '', 16);
    if ($cipher === false || strlen($tag) !== 16) {
        error_log('[Security] Falha ao criptografar segredo com AES-256-GCM.');
        throw new \RuntimeException('Falha na criptografia do segredo.');
    }
    return 'enc:v1:' . base64_encode($iv . $tag . $cipher);
}

function vptDecryptSecret(string $value): string {
    if ($value === '' || strpos($value, 'enc:v1:') !== 0 || !function_exists('openssl_decrypt')) {
        return $value;
    }
    $decoded = base64_decode(substr($value, 7), true);
    if ($decoded === false || strlen($decoded) <= 28) {
        return '';
    }
    $iv = substr($decoded, 0, 12);
    $tag = substr($decoded, 12, 16);
    $cipher = substr($decoded, 28);
    $plain = openssl_decrypt($cipher, 'aes-256-gcm', vptGetEncryptionKey(), OPENSSL_RAW_DATA, $iv, $tag, '');
    return $plain === false ? '' : $plain;
}

/**
 * Emite cookies HttpOnly para autenticação e cookie CSRF pareado (Double Submit).
 */
function vptSetAuthCookies(string $cookieName, string $token, int $ttlSeconds = 43200): void {
    if (headers_sent() || php_sapi_name() === 'cli') {
        return;
    }
    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || ((int)($_SERVER['SERVER_PORT'] ?? 0) === 443)
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
    $expires = time() + max(60, $ttlSeconds);
    setcookie($cookieName, $token, [
        'expires' => $expires,
        'path' => '/',
        'secure' => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax'
    ]);
    try {
        $csrfToken = bin2hex(random_bytes(24));
    } catch (\Throwable $t) {
        $csrfToken = hash('sha256', uniqid('', true));
    }
    setcookie('vpt_csrf_token', $csrfToken, [
        'expires' => $expires,
        'path' => '/',
        'secure' => $isHttps,
        'httponly' => false,
        'samesite' => 'Lax'
    ]);
}

function vptClearAuthCookies(string $cookieName): void {
    if (headers_sent() || php_sapi_name() === 'cli') {
        return;
    }
    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || ((int)($_SERVER['SERVER_PORT'] ?? 0) === 443)
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
    $expired = time() - 3600;
    foreach ([$cookieName, 'vpt_csrf_token'] as $name) {
        setcookie($name, '', [
            'expires' => $expired,
            'path' => '/',
            'secure' => $isHttps,
            'httponly' => ($name === $cookieName),
            'samesite' => 'Lax'
        ]);
    }
}

/**
 * Fonte única de verdade para rotulagem de certificado e limpeza de tags promocionais (PHP).
 * Mantém paridade 1:1 com src/course-cert.js.
 */
function vptGetCourseCertMeta(array $course): array {
    $rawStatus = (string)($course['certificateStatus'] ?? '');
    if (in_array($rawStatus, ['free', 'paid_optional', 'none'], true)) {
        $status = $rawStatus;
    } elseif (!empty($course['hasFreeCertificate'])) {
        $status = 'free';
    } else {
        $noteLower = mb_strtolower((string)($course['certificateNote'] ?? ''), 'UTF-8');
        $status = (strpos($noteLower, 'opcional') !== false || strpos($noteLower, 'pago') !== false || strpos($noteLower, 'cert. pago') !== false)
            ? 'paid_optional'
            : 'none';
    }

    $map = [
        'free' => [
            'status' => 'free',
            'hasFreeCertificate' => true,
            'badgeLabel' => 'Certificado Gratuito',
            'pageBadgeLabel' => 'Certificado Gratuito Incluso',
            'shortLabel' => 'Gratuito incluso',
            'cardCostLabel' => '100% Gratuito',
            'defaultNote' => 'Certificado gratuito incluso',
            'badgeClasses' => 'bg-emerald-100 text-[#00702a] border border-emerald-300',
            'pageBadgeClasses' => 'bg-emerald-50 text-[#00702a] border border-emerald-300',
            'badgeTextClass' => 'text-[#00702a]',
            'badgeIcon' => 'check-circle-2',
            'metaDescCondition' => 'Aulas e certificado gratuitos na plataforma ofertante',
            'shareCertText' => 'curso gratuito com certificado',
            'accessInvestmentLabel' => 'Investimento',
            'accessInvestmentValue' => '100% Gratuito',
            'sidebarHeadline' => 'Grátis',
            'sidebarDesc' => 'Aulas e certificado gratuitos na plataforma ofertante.',
            'certificationSummary' => 'Gratuita inclusa',
            'tableCertCell' => 'Gratuito incluso na plataforma da instituição',
        ],
        'paid_optional' => [
            'status' => 'paid_optional',
            'hasFreeCertificate' => false,
            'badgeLabel' => 'Aulas Grátis • Cert. Pago',
            'pageBadgeLabel' => 'Aulas grátis • Cert. pago',
            'shortLabel' => 'Aulas grátis • Cert. pago',
            'cardCostLabel' => 'Aulas grátis • Cert. pago',
            'defaultNote' => 'Aulas gratuitas • Certificado opcional pago na plataforma',
            'badgeClasses' => 'bg-amber-100 text-amber-900 border border-amber-300',
            'pageBadgeClasses' => 'bg-amber-50 text-amber-900 border border-amber-300',
            'badgeTextClass' => 'text-amber-800',
            'badgeIcon' => 'info',
            'metaDescCondition' => 'Aulas grátis • Cert. pago (emissão opcional na plataforma)',
            'shareCertText' => 'curso com aulas grátis e certificado opcional pago',
            'accessInvestmentLabel' => 'Acesso às Aulas',
            'accessInvestmentValue' => 'Aulas grátis • Cert. pago',
            'sidebarHeadline' => 'Aulas Grátis',
            'sidebarDesc' => 'Aulas: 100% gratuitas • Certificado: opcional pago na plataforma.',
            'certificationSummary' => 'Opcional (paga)',
            'tableCertCell' => 'Opcional e pago na plataforma da instituição (aulas gratuitas)',
        ],
        'none' => [
            'status' => 'none',
            'hasFreeCertificate' => false,
            'badgeLabel' => 'Sem Certificado (Ouvinte)',
            'pageBadgeLabel' => 'Sem Certificado (Modo Ouvinte)',
            'shortLabel' => 'Sem certificado (Ouvinte)',
            'cardCostLabel' => 'Sem Certificado (Ouvinte)',
            'defaultNote' => 'Sem certificado (modo ouvinte gratuito)',
            'badgeClasses' => 'bg-slate-100 text-slate-800 border border-slate-300',
            'pageBadgeClasses' => 'bg-slate-100 text-slate-800 border border-slate-300',
            'badgeTextClass' => 'text-slate-700',
            'badgeIcon' => 'book-open',
            'metaDescCondition' => 'Aulas gratuitas em modo ouvinte, sem emissão de certificado',
            'shareCertText' => 'curso em modo ouvinte com aulas gratuitas',
            'accessInvestmentLabel' => 'Acesso às Aulas',
            'accessInvestmentValue' => 'Aulas grátis (Ouvinte)',
            'sidebarHeadline' => 'Aulas Grátis',
            'sidebarDesc' => 'Aulas: 100% gratuitas em modo ouvinte (sem certificado).',
            'certificationSummary' => 'Sem certificado',
            'tableCertCell' => 'Não emite certificado (modo ouvinte gratuito)',
        ],
    ];

    return $map[$status];
}

function vptStripOfficialTags(array $tags): array {
    $filtered = [];
    foreach ($tags as $t) {
        $val = trim((string)$t);
        if ($val === '') continue;
        if (preg_match('/^oficial$/iu', $val)) continue;
        if (preg_match('/certificado\s+oficial/iu', $val)) continue;
        $filtered[] = $val;
    }
    return array_values($filtered);
}

function vptFormatCoursePageTitle(string $rawTitle, string $rawProviderTag, array $certMeta): string {
    $title = trim($rawTitle);
    $providerTag = trim($rawProviderTag);
    $hasFreeWord = (bool)preg_match('/\b(gr[aá]tis|gratuit[ao]s?)\b/iu', $title);
    $status = $certMeta['status'] ?? 'none';

    if ($status === 'free') {
        $lead = $hasFreeWord ? $title : "{$title} Grátis";
        return "{$lead} | {$providerTag} — Você Pode Tudo";
    }
    if ($status === 'paid_optional') {
        $cleanTitle = trim((string)preg_replace('/\s+(?:gr[aá]tis|gratuit[ao]s?)$/iu', '', $title));
        if ($cleanTitle === '') $cleanTitle = $title;
        return "{$cleanTitle} — Aulas grátis • Cert. pago | {$providerTag} — Você Pode Tudo";
    }
    if ($hasFreeWord) {
        return "{$title} (Modo Ouvinte) | {$providerTag} — Você Pode Tudo";
    }
    return "{$title} — Aulas grátis (Modo Ouvinte) | {$providerTag} — Você Pode Tudo";
}

function vptFormatCourseSocialTitle(string $rawTitle, string $rawProvider, array $certMeta): string {
    $title = trim($rawTitle);
    $provider = trim($rawProvider);
    $hasFreeWord = (bool)preg_match('/\b(gr[aá]tis|gratuit[ao]s?)\b/iu', $title);
    $status = $certMeta['status'] ?? 'none';

    if ($status === 'free') {
        $lead = $hasFreeWord ? $title : "{$title} — Curso Gratuito";
        return "{$lead} | {$provider}";
    }
    if ($status === 'paid_optional') {
        return "{$title} — Aulas grátis • Cert. pago | {$provider}";
    }
    return $hasFreeWord
        ? "{$title} (Modo Ouvinte) | {$provider}"
        : "{$title} — Aulas grátis (Modo Ouvinte) | {$provider}";
}

function vptFormatCourseMetaDescription(string $rawTitle, int $workload, string $rawProvider, array $certMeta): string {
    $title = trim($rawTitle);
    $provider = trim($rawProvider);
    $status = $certMeta['status'] ?? 'none';

    if ($status === 'free') {
        return "Curso {$title} com {$workload}h ministrado por {$provider}. Aulas e certificado gratuitos na instituição. Veja pré-requisitos e acesse a plataforma.";
    }
    if ($status === 'paid_optional') {
        return "Curso {$title} ({$workload}h) ministrado por {$provider}. Aulas grátis • Cert. pago (emissão opcional na plataforma). Veja pré-requisitos e acesse a instituição.";
    }
    return "Curso {$title} ({$workload}h) ministrado por {$provider}. Aulas gratuitas em modo ouvinte, sem emissão de certificado. Veja detalhes e acesse a plataforma.";
}

function vptHasRealSyllabus(array $detail): bool {
    if (empty($detail['hasVerifiedSyllabus']) || empty($detail['syllabus']) || !is_array($detail['syllabus'])) {
        return false;
    }
    foreach ($detail['syllabus'] as $mod) {
        $text = trim((string)($mod['title'] ?? '')) . ' ' . trim((string)($mod['description'] ?? ''));
        if (preg_match('/Fundamentos e Prática de |Fundamentos da Pele, Cabelo|Prepare-se para o processo seletivo do IFRS|Curso gratuito oficial do IFRS \(/iu', $text)) {
            return false;
        }
    }
    return true;
}

function vptGetFactualTargetAudience(array $detail): string {
    $val = trim((string)($detail['targetAudience'] ?? ''));
    if ($val === '') return '';
    $boilerplate = [
        'Analistas, assistentes administrativos, estudantes de TI, gestores e profissionais que trabalham com métricas e relatórios.',
        'Iniciantes em tecnologia, estudantes de computação, profissionais em transição de carreira e desenvolvedores em busca de reciclagem.',
        'Técnicos e auxiliares de enfermagem, cuidadores de idosos, agentes de saúde, socorristas e estudantes de graduação em saúde.',
        'Profissionais de estética, manicures, cabeleireiros, maquiadores, micropigmentadores e empreendedores da área da beleza.',
        'Estudantes, profissionais em busca de qualificação e pessoas interessadas em adquirir novas competências.'
    ];
    if (in_array($val, $boilerplate, true) || preg_match('/qualquer pessoa interessada em dominar/iu', $val)) {
        return '';
    }
    return $val;
}

function vptGetFactualMinEducation(array $detail): string {
    $val = trim((string)($detail['minEducation'] ?? ''));
    if ($val === '') return '';
    $boilerplate = [
        'Ensino Médio em andamento ou completo',
        'Ensino Fundamental II ou Médio em andamento',
        'Ensino Médio completo ou Superior em andamento'
    ];
    if (in_array($val, $boilerplate, true)) {
        return '';
    }
    return $val;
}

function vptNormalizeVerifiedIso(?string $rawDate): string {
    $s = trim((string)($rawDate ?? ''));
    if ($s === '') return '';
    if (preg_match('/^(\d{4}-\d{2}-\d{2})/', $s, $m)) {
        $dt = DateTime::createFromFormat('Y-m-d', $m[1]);
        if ($dt && $dt->format('Y-m-d') === $m[1]) {
            return $m[1];
        }
    }
    return '';
}

function vptFormatCourseVerifiedDate(?string $rawDate): string {
    $iso = vptNormalizeVerifiedIso($rawDate);
    if ($iso === '') return '';
    $dt = DateTime::createFromFormat('Y-m-d', $iso);
    return $dt ? $dt->format('d/m/Y') : '';
}

function vptHashPassword(string $password): string {
    $algo = defined('PASSWORD_ARGON2ID') ? PASSWORD_ARGON2ID : PASSWORD_BCRYPT;
    $hash = password_hash($password, $algo);
    if ($hash === false) {
        $hash = password_hash($password, PASSWORD_BCRYPT);
    }
    return (string)$hash;
}

function vptPasswordNeedsRehash(string $hash): bool {
    $algo = defined('PASSWORD_ARGON2ID') ? PASSWORD_ARGON2ID : PASSWORD_BCRYPT;
    return password_needs_rehash($hash, $algo);
}

function vptIsValidHttpsUrl(string $url): bool {
    $trimmed = trim($url);
    if ($trimmed === '' || !filter_var($trimmed, FILTER_VALIDATE_URL)) {
        return false;
    }
    $parts = @parse_url($trimmed);
    if (!is_array($parts)) {
        return false;
    }
    $scheme = strtolower((string)($parts['scheme'] ?? ''));
    $host = trim((string)($parts['host'] ?? ''));
    return $scheme === 'https' && $host !== '';
}
