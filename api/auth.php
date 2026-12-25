<?php
/**
 * API de Autenticação Segura (Login & Troca de Senha com BCRYPT + 2FA TOTP RFC 6238)
 * Portal Você Pode Tudo
 */

require_once __DIR__ . '/config.php';

// Funções Nativas de Autenticação em Duas Etapas (2FA / TOTP)
function base32Decode($b32) {
    $b32 = strtoupper(preg_replace('/[^A-Z2-7]/', '', $b32));
    if (empty($b32)) return '';
    $chars = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
    $binary = '';
    for ($i = 0; $i < strlen($b32); $i++) {
        $val = strpos($chars, $b32[$i]);
        if ($val === false) continue;
        $binary .= str_pad(decbin($val), 5, '0', STR_PAD_LEFT);
    }
    $bytes = '';
    for ($i = 0; $i + 8 <= strlen($binary); $i += 8) {
        $bytes .= chr(bindec(substr($binary, $i, 8)));
    }
    return $bytes;
}

function verifyTotp($secretBase32, $code, $discrepancy = 1) {
    $secret = base32Decode($secretBase32);
    if (!$secret) return false;
    $timeStep = 30;
    $currentTime = floor(time() / $timeStep);
    $inputCode = str_pad(trim($code), 6, '0', STR_PAD_LEFT);

    for ($i = -$discrepancy; $i <= $discrepancy; $i++) {
        $time = $currentTime + $i;
        $timePacked = pack('N*', 0) . pack('N*', $time);
        $hash = hash_hmac('sha1', $timePacked, $secret, true);
        $offset = ord(substr($hash, -1)) & 0x0F;
        $part = substr($hash, $offset, 4);
        $value = unpack('N', $part)[1] & 0x7FFFFFFF;
        $calculatedCode = str_pad($value % 1000000, 6, '0', STR_PAD_LEFT);
        if (hash_equals($calculatedCode, $inputCode)) {
            return true;
        }
    }
    return false;
}

function generateBase32Secret($length = 16) {
    $chars = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
    $secret = '';
    for ($i = 0; $i < $length; $i++) {
        $secret .= $chars[random_int(0, strlen($chars) - 1)];
    }
    return $secret;
}

/**
 * Obtém o IP real da conexão direta sem confiar em headers forjáveis pelo cliente.
 */
function getClientIp() {
    return function_exists('vptGetClientIp') ? vptGetClientIp() : ($_SERVER['REMOTE_ADDR'] ?? '127.0.0.1');
}

function getRateLimitFile($ip) {
    return rtrim(sys_get_temp_dir(), '/\\') . DIRECTORY_SEPARATOR . 'vpt_auth_rl_' . hash('sha256', $ip) . '.json';
}

/**
 * Verifica se o IP está bloqueado por excesso de tentativas falhas.
 */
function checkAuthRateLimit($ip, $maxAttempts = 8, $windowSeconds = 900) {
    $file = getRateLimitFile($ip);
    if (!is_file($file)) return;
    $raw = @file_get_contents($file);
    $data = $raw ? json_decode($raw, true) : null;
    if (!is_array($data)) return;

    $now = time();
    $attempts = array_values(array_filter($data['attempts'] ?? [], function ($ts) use ($now, $windowSeconds) {
        return is_int($ts) && ($now - $ts) < $windowSeconds;
    }));

    if (count($attempts) >= $maxAttempts) {
        $oldest = min($attempts);
        $retryAfter = max(1, $windowSeconds - ($now - $oldest));
        if (function_exists('vptRecordAuditLog')) {
            vptRecordAuditLog('rate_limit', 'admin_auth_rate_limited', ['key_hash' => substr(hash('sha256', (string)$ip), 0, 12), 'retry_after' => $retryAfter]);
        }
        header('Retry-After: ' . $retryAfter);
        jsonResponse([
            'error' => true,
            'message' => 'Muitas tentativas de login. Aguarde alguns minutos e tente novamente.'
        ], 429);
    }
}

function recordAuthFailure($ip, $windowSeconds = 900) {
    $file = getRateLimitFile($ip);
    $now = time();
    $attempts = [];
    if (is_file($file)) {
        $raw = @file_get_contents($file);
        $data = $raw ? json_decode($raw, true) : null;
        if (is_array($data['attempts'] ?? null)) {
            $attempts = array_values(array_filter($data['attempts'], function ($ts) use ($now, $windowSeconds) {
                return is_int($ts) && ($now - $ts) < $windowSeconds;
            }));
        }
    }
    $attempts[] = $now;
    @file_put_contents($file, json_encode(['attempts' => $attempts]), LOCK_EX);
}

function clearAuthRateLimit($ip) {
    $file = getRateLimitFile($ip);
    if (is_file($file)) {
        @unlink($file);
    }
}

function vptCreateAdminChallenge(): array {
    $a = random_int(2, 9);
    $b = random_int(2, 9);
    $payload = [
        'ans' => (string)($a + $b),
        'exp' => time() + 600,
        'nonce' => bin2hex(random_bytes(8))
    ];
    $b64 = rtrim(strtr(base64_encode(json_encode($payload)), '+/', '-_'), '=');
    $sig = hash_hmac('sha256', 'vpt_adm_cap|' . $b64, JWT_SECRET);
    return [
        'question' => "Quanto é {$a} + {$b}?",
        'challenge_token' => $b64 . '.' . $sig
    ];
}

function vptVerifyAdminChallenge(string $token, string $answer): bool {
    $parts = explode('.', trim($token), 2);
    if (count($parts) !== 2) return false;
    [$b64, $sig] = $parts;
    $expectedSig = hash_hmac('sha256', 'vpt_adm_cap|' . $b64, JWT_SECRET);
    if (!hash_equals($expectedSig, $sig)) return false;
    $raw = base64_decode(strtr($b64, '-_', '+/'), true);
    $data = $raw ? json_decode($raw, true) : null;
    if (!is_array($data) || empty($data['exp']) || (int)$data['exp'] < time()) return false;
    return hash_equals((string)($data['ans'] ?? ''), trim($answer));
}

$action = $_GET['action'] ?? 'login';
$method = $_SERVER['REQUEST_METHOD'];

// Obter corpo da requisição estritamente via JSON ou POST (NUNCA via GET para credenciais)
$inputRaw = file_get_contents('php://input');
$inputData = json_decode($inputRaw, true);
if (!is_array($inputData)) {
    $inputData = $_POST;
}

switch ($action) {
    case 'challenge':
        $ch = vptCreateAdminChallenge();
        jsonResponse(['success' => true, 'question' => $ch['question'], 'challenge_token' => $ch['challenge_token']]);
        break;

    case 'login':
        if ($method !== 'POST') {
            jsonResponse(['error' => true, 'message' => 'Método não permitido. Utilize POST para autenticação.'], 405);
        }

        $username = trim($inputData['username'] ?? '');
        $password = trim($inputData['password'] ?? '');
        $captchaToken = trim((string)($inputData['captcha_token'] ?? ''));
        $captchaAnswer = trim((string)($inputData['captcha_answer'] ?? ''));
        $clientIp = getClientIp();

        checkAuthRateLimit($clientIp);

        if ($captchaToken === '' || $captchaAnswer === '' || !vptVerifyAdminChallenge($captchaToken, $captchaAnswer)) {
            recordAuthFailure($clientIp);
            usleep(250000);
            jsonResponse(['error' => true, 'message' => 'Verificação anti-bot incorreta ou expirada. Responda novamente.', 'refresh_captcha' => true], 400);
        }

        if (empty($password)) {
            jsonResponse(['error' => true, 'message' => 'Informe a senha de acesso.'], 400);
        }

        if (empty($username)) {
            $username = 'admin';
        }
        $rateKey = $clientIp . '|' . strtolower($username);
        checkAuthRateLimit($rateKey);

        $pdo = function_exists('tryGetDBConnection') ? tryGetDBConnection() : null;
        if (!$pdo) {
            jsonResponse(['error' => true, 'message' => 'Serviço temporariamente indisponível. Tente novamente mais tarde.'], 503);
        }

        // Migração suave e garantia das colunas de governança, permissões e 2FA TOTP
        ensureAdminUsersSchema($pdo);

        // Buscar usuário estritamente na base de dados (incluindo status, expiração, permissões e 2FA)
        $stmt = $pdo->prepare("SELECT id, username, full_name, email, password_hash, role, permissions, is_active, expires_at, must_change_password, token_version, totp_secret, totp_enabled FROM admin_users WHERE username = ? LIMIT 1");
        $stmt->execute([$username]);
        $user = $stmt->fetch();

        // Se o usuário informado for 'administrador', mapear para a conta 'admin'
        if (!$user && ($username === 'administrador')) {
            $stmt = $pdo->prepare("SELECT id, username, full_name, email, password_hash, role, permissions, is_active, expires_at, must_change_password, token_version, totp_secret, totp_enabled FROM admin_users WHERE username = 'admin' LIMIT 1");
            $stmt->execute();
            $user = $stmt->fetch();
        }

        $isValid = false;
        $needsPasswordRehash = false;
        if ($user && !empty($user['password_hash'])) {
            $storedHash = (string)$user['password_hash'];
            if (password_verify($password, $storedHash)) {
                $isValid = true;
                $needsPasswordRehash = function_exists('vptPasswordNeedsRehash') && vptPasswordNeedsRehash($storedHash);
            } elseif (strlen($storedHash) === 64 && ctype_xdigit($storedHash)) {
                $legacySha = hash('sha256', $password);
                if (hash_equals(strtolower($storedHash), $legacySha)) {
                    $isValid = true;
                    $needsPasswordRehash = true;
                }
            }
        } else {
            // Verificação simulada em tempo constante para mitigar enumeração de usuários por timing
            password_verify($password, '$2y$10$usesomesillystringfore7hnbRJHxXVLeakoG8K30oukPsA.ztMG');
        }

        if (!$isValid) {
            // Delay intencional para mitigar timing attacks e ataques de força bruta
            recordAuthFailure($clientIp);
            recordAuthFailure($rateKey);
            if (function_exists('vptRecordAuditLog')) {
                vptRecordAuditLog($username ?: 'anonymous', 'admin_login_failed', ['reason' => 'invalid_credentials']);
            }
            usleep(250000); // 250ms
            jsonResponse(['error' => true, 'message' => 'Usuário ou senha incorretos.'], 401);
        }

        // Bloqueio por conta suspensa ou expirada
        if (empty($user['is_active'])) {
            if (function_exists('vptRecordAuditLog')) {
                vptRecordAuditLog($user['username'] ?? $username, 'admin_login_failed', ['reason' => 'account_suspended']);
            }
            jsonResponse(['error' => true, 'message' => 'Sua conta está suspensa. Entre em contato com o Super Administrador.'], 403);
        }
        if (!empty($user['expires_at']) && strtotime((string)$user['expires_at']) <= time()) {
            if (function_exists('vptRecordAuditLog')) {
                vptRecordAuditLog($user['username'] ?? $username, 'admin_login_failed', ['reason' => 'account_expired']);
            }
            jsonResponse(['error' => true, 'message' => 'O acesso temporário desta conta expirou. Entre em contato com o Super Administrador.'], 403);
        }

        // Validação Estrita de 2FA (TOTP) se estiver ativado para a conta
        $hasTotp = !empty($user['totp_enabled']) && !empty($user['totp_secret']);
        $totpCode = trim($inputData['totp_code'] ?? '');

        if ($hasTotp) {
            if (empty($totpCode)) {
                jsonResponse([
                    'requires_2fa' => true,
                    'message' => 'Código de verificação em duas etapas (2FA) necessário.'
                ], 200);
            }
            $plainTotpSecret = function_exists('vptDecryptSecret')
                ? vptDecryptSecret((string)$user['totp_secret'])
                : (string)$user['totp_secret'];
            if (!verifyTotp($plainTotpSecret, $totpCode)) {
                recordAuthFailure($clientIp);
                recordAuthFailure($rateKey);
                if (function_exists('vptRecordAuditLog')) {
                    vptRecordAuditLog($user['username'] ?? $username, 'admin_login_failed', ['reason' => 'invalid_2fa']);
                }
                usleep(250000);
                jsonResponse(['error' => true, 'message' => 'Código 2FA incorreto ou expirado.'], 401);
            }
        }

        clearAuthRateLimit($clientIp);
        clearAuthRateLimit($rateKey);

        $userId = (int)$user['id'];
        $finalUsername = $user['username'];
        $userRole = !empty($user['role']) ? $user['role'] : 'viewer';
        $tokenVersion = max(1, (int)($user['token_version'] ?? 1));
        $permissions = resolveUserPermissions($user);

        try {
            if ($needsPasswordRehash && function_exists('vptHashPassword')) {
                $rehashed = vptHashPassword($password);
                $updLogin = $pdo->prepare("UPDATE admin_users SET password_hash = ?, last_login_at = NOW(), last_login_ip = ? WHERE id = ?");
                $updLogin->execute([$rehashed, $clientIp, $userId]);
            } else {
                $updLogin = $pdo->prepare("UPDATE admin_users SET last_login_at = NOW(), last_login_ip = ? WHERE id = ?");
                $updLogin->execute([$clientIp, $userId]);
            }
        } catch (Throwable $e) {}
        if (function_exists('vptRecordAuditLog')) {
            vptRecordAuditLog($finalUsername, 'admin_login_success', ['role' => $userRole]);
        }

        // Se a senha foi verificada com sucesso via BCRYPT, gera token JWT assinado criptograficamente com role e token_version
        $token = generateToken($userId, $finalUsername, $userRole, $tokenVersion);
        if (function_exists('vptSetAuthCookies')) {
            vptSetAuthCookies('vpt_auth_token', $token, 43200);
        }

        jsonResponse([
            'success' => true,
            'message' => 'Login realizado com sucesso.',
            'token' => $token,
            'user_id' => $userId,
            'username' => $finalUsername,
            'full_name' => $user['full_name'] ?: $finalUsername,
            'first_name' => $user['first_name'] ?? '',
            'last_name' => $user['last_name'] ?? '',
            'email' => $user['email'] ?? '',
            'job_title' => $user['job_title'] ?? '',
            'department' => $user['department'] ?? '',
            'bio' => $user['bio'] ?? '',
            'phone' => $user['phone'] ?? '',
            'linkedin_url' => $user['linkedin_url'] ?? '',
            'avatar_url' => $user['avatar_url'] ?? '',
            'role' => $userRole,
            'permissions' => $permissions,
            'must_change_password' => !empty($user['must_change_password'])
        ]);
        break;

    case 'verify':
        $userData = requireAdmin(true); // Valida sessão em tempo real no banco
        if (empty($_COOKIE['vpt_auth_token']) && function_exists('vptSetAuthCookies')) {
            $headersV = function_exists('getallheaders') ? getallheaders() : [];
            $authV = $headersV['Authorization'] ?? $headersV['authorization'] ?? $_SERVER['HTTP_AUTHORIZATION'] ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '';
            if (preg_match('/Bearer\s(\S+)/', $authV, $mV)) {
                vptSetAuthCookies('vpt_auth_token', $mV[1], 43200);
            }
        }
        jsonResponse([
            'success' => true,
            'valid' => true,
            'user_id' => (int)($userData['uid'] ?? 0),
            'username' => $userData['user'],
            'full_name' => $userData['full_name'] ?? $userData['user'],
            'first_name' => $userData['first_name'] ?? '',
            'last_name' => $userData['last_name'] ?? '',
            'email' => $userData['email'] ?? '',
            'job_title' => $userData['job_title'] ?? '',
            'department' => $userData['department'] ?? '',
            'bio' => $userData['bio'] ?? '',
            'phone' => $userData['phone'] ?? '',
            'linkedin_url' => $userData['linkedin_url'] ?? '',
            'avatar_url' => $userData['avatar_url'] ?? '',
            'role' => $userData['role'] ?? 'admin',
            'permissions' => $userData['permissions'] ?? [],
            'must_change_password' => !empty($userData['must_change_password'])
        ]);
        break;

    case 'get_2fa_status':
        $userData = requireAdmin(true);
        $pdo = getDBConnection();
        $stmt = $pdo->prepare("SELECT totp_enabled FROM admin_users WHERE id = ? LIMIT 1");
        $stmt->execute([$userData['uid']]);
        $u = $stmt->fetch();
        jsonResponse([
            'success' => true,
            'enabled' => !empty($u['totp_enabled'])
        ]);
        break;

    case 'setup_2fa':
        $userData = requireAdmin(true); // Qualquer usuário administrativo ativo pode configurar seu próprio 2FA
        $secret = generateBase32Secret(16);
        $otpauthUrl = "otpauth://totp/VocePodeTudo:" . urlencode($userData['user']) . "?secret={$secret}&issuer=VocePodeTudo";
        jsonResponse([
            'success' => true,
            'secret' => $secret,
            'otpauth_url' => $otpauthUrl
        ]);
        break;

    case 'enable_2fa':
        if ($method !== 'POST') {
            jsonResponse(['error' => true, 'message' => 'Método não permitido.'], 405);
        }
        $userData = requireAdmin(true);
        $secret = trim($inputData['secret'] ?? '');
        $code = trim($inputData['code'] ?? '');
        if (empty($secret) || empty($code)) {
            jsonResponse(['error' => true, 'message' => 'Chave secreta e código são obrigatórios.'], 400);
        }
        if (!verifyTotp($secret, $code)) {
            jsonResponse(['error' => true, 'message' => 'Código 2FA incorreto. Verifique o horário do seu celular.'], 400);
        }
        $pdo = getDBConnection();
        $storedSecret = function_exists('vptEncryptSecret') ? vptEncryptSecret($secret) : $secret;
        $stmt = $pdo->prepare("UPDATE admin_users SET totp_secret = ?, totp_enabled = 1 WHERE id = ?");
        $stmt->execute([$storedSecret, $userData['uid']]);
        if (function_exists('vptRecordAuditLog')) {
            vptRecordAuditLog($userData['user'] ?? 'admin', 'admin_2fa_enabled', ['uid' => (int)$userData['uid']]);
        }
        jsonResponse(['success' => true, 'message' => 'Autenticação em duas etapas ativada com sucesso!']);
        break;

    case 'disable_2fa':
        if ($method !== 'POST') {
            jsonResponse(['error' => true, 'message' => 'Método não permitido.'], 405);
        }
        $userData = requireAdmin(true);
        $clientIp = getClientIp();
        checkAuthRateLimit($clientIp . '|disable_2fa|' . ($userData['uid'] ?? 0), 5, 900);
        $password = trim($inputData['password'] ?? '');
        $pdo = getDBConnection();
        $stmt = $pdo->prepare("SELECT password_hash FROM admin_users WHERE id = ? LIMIT 1");
        $stmt->execute([$userData['uid']]);
        $u = $stmt->fetch();
        if (!$u || !password_verify($password, $u['password_hash'])) {
            recordAuthFailure($clientIp . '|disable_2fa|' . ($userData['uid'] ?? 0));
            usleep(250000);
            jsonResponse(['error' => true, 'message' => 'Senha incorreta para desativar 2FA.'], 401);
        }
        clearAuthRateLimit($clientIp . '|disable_2fa|' . ($userData['uid'] ?? 0));
        $stmt = $pdo->prepare("UPDATE admin_users SET totp_secret = NULL, totp_enabled = 0 WHERE id = ?");
        $stmt->execute([$userData['uid']]);
        if (function_exists('vptRecordAuditLog')) {
            vptRecordAuditLog($userData['user'] ?? 'admin', 'admin_2fa_disabled', ['uid' => (int)$userData['uid']]);
        }
        jsonResponse(['success' => true, 'message' => 'Autenticação em duas etapas desativada com sucesso.']);
        break;

    case 'change_password':
        if ($method !== 'POST') {
            jsonResponse(['error' => true, 'message' => 'Método não permitido. Utilize POST.'], 405);
        }
        $userData = requireAdmin(true); // Qualquer usuário ativo pode alterar a própria senha
        $clientIp = getClientIp();
        checkAuthRateLimit($clientIp . '|chg_pwd|' . ($userData['uid'] ?? 0), 5, 900);
        $currentPassword = trim($inputData['current_password'] ?? '');
        $newPassword = trim($inputData['new_password'] ?? '');

        if (strlen($newPassword) < 8) {
            jsonResponse(['error' => true, 'message' => 'A nova senha deve ter no mínimo 8 caracteres.'], 400);
        }

        $pdo = getDBConnection();
        $stmt = $pdo->prepare("SELECT id, password_hash FROM admin_users WHERE id = ? LIMIT 1");
        $stmt->execute([$userData['uid']]);
        $user = $stmt->fetch();

        if (!$user || !password_verify($currentPassword, $user['password_hash'])) {
            recordAuthFailure($clientIp . '|chg_pwd|' . ($userData['uid'] ?? 0));
            usleep(250000);
            jsonResponse(['error' => true, 'message' => 'A senha atual informada está incorreta.'], 401);
        }
        clearAuthRateLimit($clientIp . '|chg_pwd|' . ($userData['uid'] ?? 0));

        // Criptografar nova senha com Argon2id/Bcrypt, limpar flag de troca obrigatória e revogar sessões antigas via token_version
        $newHash = function_exists('vptHashPassword') ? vptHashPassword($newPassword) : password_hash($newPassword, PASSWORD_BCRYPT);
        $updateStmt = $pdo->prepare("UPDATE admin_users SET password_hash = ?, must_change_password = 0, token_version = COALESCE(token_version, 1) + 1 WHERE id = ?");
        $updateStmt->execute([$newHash, $userData['uid']]);
        $tvStmt = $pdo->prepare("SELECT token_version, role, username FROM admin_users WHERE id = ? LIMIT 1");
        $tvStmt->execute([$userData['uid']]);
        $updatedUser = $tvStmt->fetch() ?: [];
        $newTokenVersion = max(1, (int)($updatedUser['token_version'] ?? 1));
        $newToken = generateToken((int)$userData['uid'], $updatedUser['username'] ?? ($userData['user'] ?? 'admin'), $updatedUser['role'] ?? ($userData['role'] ?? 'viewer'), $newTokenVersion);
        if (function_exists('vptSetAuthCookies')) {
            vptSetAuthCookies('vpt_auth_token', $newToken, 43200);
        }
        if (function_exists('vptRecordAuditLog')) {
            vptRecordAuditLog($userData['user'] ?? 'admin', 'admin_password_changed', ['uid' => (int)$userData['uid']]);
        }

        jsonResponse([
            'success' => true,
            'message' => 'Senha alterada com sucesso no banco de dados! Sessões anteriores foram encerradas.',
            'token' => $newToken
        ]);
        break;

    case 'logout':
        if (function_exists('vptClearAuthCookies')) {
            vptClearAuthCookies('vpt_auth_token');
        }
        jsonResponse(['success' => true, 'message' => 'Sessão encerrada com segurança.']);
        break;

    default:
        jsonResponse(['error' => true, 'message' => 'Ação não reconhecida.'], 404);
}
