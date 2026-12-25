<?php
/**
 * API de Administração de Usuários & Permissões Granulares
 * Portal Você Pode Tudo — CRUD Completo, Presets, Sessões, Status, Expiração e 2FA
 */

declare(strict_types=1);

require_once __DIR__ . '/config.php';

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$action = $_GET['action'] ?? ($method === 'GET' ? 'list' : '');

$rawBody = file_get_contents('php://input');
$input = json_decode($rawBody, true);
if (!is_array($input)) {
    $input = $_POST;
}

/**
 * Registra evento na tabela admin_audit_logs.
 */
function logUserAdminAudit(PDO $pdo, string $actor, string $auditAction, string $details): void {
    try {
        $pdo->exec("CREATE TABLE IF NOT EXISTS `admin_audit_logs` (
            `id` INT AUTO_INCREMENT PRIMARY KEY,
            `admin_username` VARCHAR(100) NOT NULL,
            `action` VARCHAR(100) NOT NULL,
            `details` TEXT NULL,
            `ip_address` VARCHAR(45) NULL,
            `user_agent` VARCHAR(255) NULL,
            `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;");
        $ip = function_exists('vptGetClientIp') ? vptGetClientIp() : ($_SERVER['REMOTE_ADDR'] ?? '127.0.0.1');
        $ua = substr($_SERVER['HTTP_USER_AGENT'] ?? '', 0, 255);
        $stmt = $pdo->prepare("INSERT INTO `admin_audit_logs` (`admin_username`, `action`, `details`, `ip_address`, `user_agent`) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([$actor, $auditAction, $details, $ip, $ua]);
    } catch (Throwable $e) {
        error_log('[AdminUsers Audit] ' . $e->getMessage());
    }
}

/**
 * Formata um registro de usuário para resposta segura (sem password_hash nem totp_secret).
 */
function formatAdminUserRow(array $row): array {
    $expiresAt = $row['expires_at'] ?? null;
    $isExpired = (!empty($expiresAt) && strtotime((string)$expiresAt) <= time());
    return [
        'id' => (int)$row['id'],
        'username' => (string)$row['username'],
        'full_name' => (string)($row['full_name'] ?? ''),
        'first_name' => (string)($row['first_name'] ?? ''),
        'last_name' => (string)($row['last_name'] ?? ''),
        'email' => (string)($row['email'] ?? ''),
        'job_title' => (string)($row['job_title'] ?? ''),
        'department' => (string)($row['department'] ?? ''),
        'bio' => (string)($row['bio'] ?? ''),
        'phone' => (string)($row['phone'] ?? ''),
        'linkedin_url' => (string)($row['linkedin_url'] ?? ''),
        'avatar_url' => (string)($row['avatar_url'] ?? ''),
        'role' => (string)($row['role'] ?? 'custom'),
        'permissions' => resolveUserPermissions($row),
        'is_active' => !empty($row['is_active']),
        'is_expired' => $isExpired,
        'expires_at' => $expiresAt,
        'must_change_password' => !empty($row['must_change_password']),
        'token_version' => (int)($row['token_version'] ?? 1),
        'notes' => (string)($row['notes'] ?? ''),
        'totp_enabled' => !empty($row['totp_enabled']),
        'last_login_at' => $row['last_login_at'] ?? null,
        'last_login_ip' => $row['last_login_ip'] ?? null,
        'created_by' => $row['created_by'] ?? null,
        'created_at' => $row['created_at'] ?? null,
        'updated_at' => $row['updated_at'] ?? null,
        'is_protected' => ((string)$row['username'] === 'admin')
    ];
}

/**
 * Verifica se existe outro usuário ativo e não expirado capaz de gerenciar usuários.
 */
function hasOtherActiveUserManager(PDO $pdo, int $excludeUserId): bool {
    $stmt = $pdo->prepare("SELECT id, username, role, permissions, is_active, expires_at FROM admin_users WHERE id != ? AND is_active = 1");
    $stmt->execute([$excludeUserId]);
    $rows = $stmt->fetchAll();
    foreach ($rows as $row) {
        if (!empty($row['expires_at']) && strtotime((string)$row['expires_at']) <= time()) {
            continue;
        }
        $perms = resolveUserPermissions($row);
        if (!empty($perms['users']['create_edit']) && !empty($perms['users']['view'])) {
            return true;
        }
    }
    return false;
}

/**
 * Normaliza e valida data/hora de expiração opcional.
 */
function parseOptionalExpiresAt($raw): ?string {
    $val = trim((string)($raw ?? ''));
    if ($val === '') {
        return null;
    }
    $val = str_replace('T', ' ', $val);
    $ts = strtotime($val);
    if ($ts === false) {
        jsonResponse(['error' => true, 'message' => 'Data de expiração inválida.'], 400);
    }
    return date('Y-m-d H:i:s', $ts);
}

/**
 * Valida e normaliza campos de perfil pessoal do usuário administrativo.
 */
function sanitizeAdminProfileInput(array $input, array $existing = [], string $fallbackUsername = ''): array {
    $hasFirst = array_key_exists('first_name', $input);
    $hasLast = array_key_exists('last_name', $input);
    $firstName = trim((string)($hasFirst ? $input['first_name'] : ($existing['first_name'] ?? '')));
    $lastName = trim((string)($hasLast ? $input['last_name'] : ($existing['last_name'] ?? '')));
    $rawFullName = trim((string)($input['full_name'] ?? ($existing['full_name'] ?? '')));

    if (mb_strlen($firstName) > 80 || mb_strlen($lastName) > 80) {
        jsonResponse(['error' => true, 'message' => 'Nome e sobrenome devem ter no máximo 80 caracteres cada.'], 400);
    }

    if ($hasFirst || $hasLast) {
        $combined = trim($firstName . ' ' . $lastName);
        $fullName = $combined !== '' ? $combined : ($rawFullName !== '' ? $rawFullName : $fallbackUsername);
    } else {
        $fullName = $rawFullName !== '' ? $rawFullName : $fallbackUsername;
    }
    if (mb_strlen($fullName) > 120) {
        $fullName = mb_substr($fullName, 0, 120);
    }

    $email = trim((string)(array_key_exists('email', $input) ? $input['email'] : ($existing['email'] ?? '')));
    if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        jsonResponse(['error' => true, 'message' => 'Informe um endereço de e-mail válido.'], 400);
    }

    $jobTitle = trim((string)(array_key_exists('job_title', $input) ? $input['job_title'] : ($existing['job_title'] ?? '')));
    if (mb_strlen($jobTitle) > 120) {
        jsonResponse(['error' => true, 'message' => 'O cargo deve ter no máximo 120 caracteres.'], 400);
    }

    $department = trim((string)(array_key_exists('department', $input) ? $input['department'] : ($existing['department'] ?? '')));
    if (mb_strlen($department) > 100) {
        jsonResponse(['error' => true, 'message' => 'O departamento/área deve ter no máximo 100 caracteres.'], 400);
    }

    $phone = trim((string)(array_key_exists('phone', $input) ? $input['phone'] : ($existing['phone'] ?? '')));
    if (mb_strlen($phone) > 40) {
        jsonResponse(['error' => true, 'message' => 'O telefone/WhatsApp deve ter no máximo 40 caracteres.'], 400);
    }

    $bio = trim((string)(array_key_exists('bio', $input) ? $input['bio'] : ($existing['bio'] ?? '')));
    if (mb_strlen($bio) > 1000) {
        jsonResponse(['error' => true, 'message' => 'O campo "Sobre si" deve ter no máximo 1000 caracteres.'], 400);
    }

    $linkedinUrl = trim((string)(array_key_exists('linkedin_url', $input) ? $input['linkedin_url'] : ($existing['linkedin_url'] ?? '')));
    if ($linkedinUrl !== '') {
        if (mb_strlen($linkedinUrl) > 255 || !preg_match('#^https?://#i', $linkedinUrl) || !filter_var($linkedinUrl, FILTER_VALIDATE_URL)) {
            jsonResponse(['error' => true, 'message' => 'Informe uma URL válida do LinkedIn iniciando com http:// ou https://.'], 400);
        }
    }

    $avatarUrl = trim((string)(array_key_exists('avatar_url', $input) ? $input['avatar_url'] : ($existing['avatar_url'] ?? '')));
    if ($avatarUrl !== '') {
        $isHttp = preg_match('#^https?://#i', $avatarUrl) && filter_var($avatarUrl, FILTER_VALIDATE_URL);
        $isRelativeSafe = preg_match('#^(/|\./)?[a-zA-Z0-9._/\-]+$#', $avatarUrl) && !str_contains($avatarUrl, '..');
        if (mb_strlen($avatarUrl) > 255 || (!$isHttp && !$isRelativeSafe)) {
            jsonResponse(['error' => true, 'message' => 'Informe uma URL válida (https://...) ou caminho relativo seguro para a foto de perfil.'], 400);
        }
    }

    return [
        'first_name' => $firstName !== '' ? $firstName : null,
        'last_name' => $lastName !== '' ? $lastName : null,
        'full_name' => $fullName,
        'email' => $email !== '' ? $email : null,
        'job_title' => $jobTitle !== '' ? $jobTitle : null,
        'department' => $department !== '' ? $department : null,
        'phone' => $phone !== '' ? $phone : null,
        'bio' => $bio !== '' ? $bio : null,
        'linkedin_url' => $linkedinUrl !== '' ? $linkedinUrl : null,
        'avatar_url' => $avatarUrl !== '' ? $avatarUrl : null,
    ];
}

$pdo = getDBConnection();
ensureAdminUsersSchema($pdo);

switch ($action) {
    case 'my_profile':
        $auth = requireAdmin(true);
        $selfId = (int)($auth['uid'] ?? 0);
        if ($selfId <= 0) {
            jsonResponse(['error' => true, 'message' => 'Sessão inválida.'], 401);
        }

        $stmt = $pdo->prepare("SELECT id, username, full_name, first_name, last_name, email, job_title, department, bio, phone, linkedin_url, avatar_url, role, permissions, is_active, expires_at, must_change_password, token_version, notes, totp_enabled, last_login_at, last_login_ip, created_by, created_at, updated_at FROM admin_users WHERE id = ? LIMIT 1");
        $stmt->execute([$selfId]);
        $existing = $stmt->fetch();
        if (!$existing) {
            jsonResponse(['error' => true, 'message' => 'Usuário não encontrado.'], 404);
        }

        if ($method === 'GET') {
            jsonResponse([
                'success' => true,
                'profile' => formatAdminUserRow($existing)
            ]);
        }

        if ($method !== 'POST' && $method !== 'PUT') {
            jsonResponse(['error' => true, 'message' => 'Método não permitido.'], 405);
        }

        $profile = sanitizeAdminProfileInput($input, $existing, (string)$existing['username']);
        $upd = $pdo->prepare("UPDATE admin_users SET first_name = ?, last_name = ?, full_name = ?, email = ?, job_title = ?, department = ?, phone = ?, bio = ?, linkedin_url = ?, avatar_url = ? WHERE id = ?");
        $upd->execute([
            $profile['first_name'],
            $profile['last_name'],
            $profile['full_name'],
            $profile['email'],
            $profile['job_title'],
            $profile['department'],
            $profile['phone'],
            $profile['bio'],
            $profile['linkedin_url'],
            $profile['avatar_url'],
            $selfId
        ]);

        $stmt->execute([$selfId]);
        $updated = $stmt->fetch();

        logUserAdminAudit($pdo, (string)$auth['user'], 'user_self_profile_update', "Atualizou o próprio perfil ({$profile['full_name']})");

        jsonResponse([
            'success' => true,
            'message' => 'Suas informações de perfil foram atualizadas com sucesso!',
            'profile' => formatAdminUserRow($updated)
        ]);
        break;

    case 'list':
        $auth = requireAdminPermission('users', 'view');
        $stmt = $pdo->query("SELECT id, username, full_name, first_name, last_name, email, job_title, department, bio, phone, linkedin_url, avatar_url, role, permissions, is_active, expires_at, must_change_password, token_version, notes, totp_enabled, last_login_at, last_login_ip, created_by, created_at, updated_at FROM admin_users ORDER BY (username = 'admin') DESC, id ASC");
        $rows = $stmt->fetchAll();
        $users = array_map('formatAdminUserRow', $rows);

        jsonResponse([
            'success' => true,
            'users' => $users,
            'catalog' => getAdminPermissionCatalog(),
            'presets' => getAdminPermissionPresets(),
            'current_user_id' => (int)($auth['uid'] ?? 0)
        ]);
        break;

    case 'create':
        if ($method !== 'POST') {
            jsonResponse(['error' => true, 'message' => 'Método não permitido.'], 405);
        }
        $auth = requireAdminPermission('users', 'create_edit');

        $username = trim((string)($input['username'] ?? ''));
        $profile = sanitizeAdminProfileInput($input, [], $username);
        $password = (string)($input['password'] ?? '');
        $role = trim((string)($input['role'] ?? 'custom'));
        $isActive = isset($input['is_active']) ? (int)!empty($input['is_active']) : 1;
        $mustChangePassword = !empty($input['must_change_password']) ? 1 : 0;
        $expiresAt = parseOptionalExpiresAt($input['expires_at'] ?? null);
        $notes = trim((string)($input['notes'] ?? ''));

        if (!preg_match('/^[a-zA-Z0-9._-]{3,50}$/', $username)) {
            jsonResponse(['error' => true, 'message' => 'O nome de usuário deve ter entre 3 e 50 caracteres (letras, números, ., _ ou -).'], 400);
        }
        if (strtolower($username) === 'administrador') {
            jsonResponse(['error' => true, 'message' => 'O identificador "administrador" é reservado pelo sistema.'], 400);
        }
        if (strlen(trim($password)) < 8) {
            jsonResponse(['error' => true, 'message' => 'A senha inicial deve ter no mínimo 8 caracteres.'], 400);
        }

        $allowedRoles = ['super_admin', 'admin', 'editor', 'moderator', 'viewer', 'custom'];
        if (!in_array($role, $allowedRoles, true)) {
            $role = 'custom';
        }
        $actorIsSuper = (($auth['user'] ?? '') === 'admin' || ($auth['role'] ?? '') === 'super_admin');
        if (!$actorIsSuper && in_array($role, ['super_admin', 'admin'], true)) {
            jsonResponse(['error' => true, 'message' => 'Apenas um Super Administrador pode atribuir perfis de Administrador Pleno ou Super Admin.'], 403);
        }

        $dupStmt = $pdo->prepare("SELECT id FROM admin_users WHERE LOWER(username) = LOWER(?) LIMIT 1");
        $dupStmt->execute([$username]);
        if ($dupStmt->fetch()) {
            jsonResponse(['error' => true, 'message' => 'Já existe um usuário com este login.'], 409);
        }

        $permissionsMatrix = isset($input['permissions']) && is_array($input['permissions'])
            ? sanitizePermissionsMatrix($input['permissions'])
            : (getAdminPermissionPresets()[$role]['permissions'] ?? buildEmptyPermissionsMatrix(false));

        if ($role === 'super_admin') {
            $permissionsMatrix = buildEmptyPermissionsMatrix(true);
        } elseif (!$actorIsSuper) {
            // Garante que um não-super-admin não conceda permissões acima das suas próprias
            $actorPerms = $auth['permissions'] ?? [];
            foreach ($permissionsMatrix as $mod => $acts) {
                if (!is_array($acts)) continue;
                foreach ($acts as $act => $val) {
                    if ($val && empty($actorPerms[$mod][$act])) {
                        $permissionsMatrix[$mod][$act] = false;
                    }
                }
            }
        }

        $passwordHash = function_exists('vptHashPassword') ? vptHashPassword($password) : password_hash($password, PASSWORD_BCRYPT);
        $permsJson = json_encode($permissionsMatrix, JSON_UNESCAPED_UNICODE);

        $ins = $pdo->prepare("INSERT INTO admin_users (username, full_name, first_name, last_name, email, job_title, department, phone, bio, linkedin_url, avatar_url, password_hash, role, permissions, is_active, expires_at, must_change_password, token_version, notes, created_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1, ?, ?)");
        $ins->execute([
            $username,
            $profile['full_name'],
            $profile['first_name'],
            $profile['last_name'],
            $profile['email'],
            $profile['job_title'],
            $profile['department'],
            $profile['phone'],
            $profile['bio'],
            $profile['linkedin_url'],
            $profile['avatar_url'],
            $passwordHash,
            $role,
            $permsJson,
            $isActive,
            $expiresAt,
            $mustChangePassword,
            $notes !== '' ? $notes : null,
            $auth['user']
        ]);

        $newId = (int)$pdo->lastInsertId();
        $rowStmt = $pdo->prepare("SELECT * FROM admin_users WHERE id = ? LIMIT 1");
        $rowStmt->execute([$newId]);
        $created = $rowStmt->fetch();

        logUserAdminAudit($pdo, (string)$auth['user'], 'user_create', "Criou usuário '{$username}' (perfil: {$role}, ativo: {$isActive})");

        jsonResponse([
            'success' => true,
            'message' => "Usuário '{$username}' criado com sucesso!",
            'user' => formatAdminUserRow($created)
        ], 201);
        break;

    case 'update':
        if ($method !== 'POST' && $method !== 'PUT') {
            jsonResponse(['error' => true, 'message' => 'Método não permitido.'], 405);
        }
        $auth = requireAdminPermission('users', 'create_edit');

        $targetId = (int)($input['id'] ?? 0);
        if ($targetId <= 0) {
            jsonResponse(['error' => true, 'message' => 'ID do usuário inválido.'], 400);
        }

        $stmt = $pdo->prepare("SELECT * FROM admin_users WHERE id = ? LIMIT 1");
        $stmt->execute([$targetId]);
        $existing = $stmt->fetch();
        if (!$existing) {
            jsonResponse(['error' => true, 'message' => 'Usuário não encontrado.'], 404);
        }

        $isProtectedMain = ((string)$existing['username'] === 'admin');
        $isSelf = ($targetId === (int)($auth['uid'] ?? 0));
        $actorIsSuper = (($auth['user'] ?? '') === 'admin' || ($auth['role'] ?? '') === 'super_admin');
        if ($isProtectedMain && ($auth['user'] ?? '') !== 'admin') {
            jsonResponse(['error' => true, 'message' => 'Apenas o próprio administrador principal pode alterar credenciais da conta raiz.'], 403);
        }

        $username = trim((string)($input['username'] ?? $existing['username']));
        $profile = sanitizeAdminProfileInput($input, $existing, $username);
        $password = (string)($input['password'] ?? '');
        $role = trim((string)($input['role'] ?? ($existing['role'] ?? 'custom')));
        $isActive = isset($input['is_active']) ? (int)!empty($input['is_active']) : (int)$existing['is_active'];
        $mustChangePassword = isset($input['must_change_password']) ? (!empty($input['must_change_password']) ? 1 : 0) : (int)$existing['must_change_password'];
        $expiresAt = array_key_exists('expires_at', $input) ? parseOptionalExpiresAt($input['expires_at']) : ($existing['expires_at'] ?? null);
        $notes = array_key_exists('notes', $input) ? trim((string)($input['notes'] ?? '')) : (string)($existing['notes'] ?? '');

        if ($isProtectedMain) {
            $username = 'admin';
            $role = 'admin';
            $isActive = 1;
            $expiresAt = null;
        }

        if (!preg_match('/^[a-zA-Z0-9._-]{3,50}$/', $username)) {
            jsonResponse(['error' => true, 'message' => 'O nome de usuário deve ter entre 3 e 50 caracteres válidos.'], 400);
        }

        $dupStmt = $pdo->prepare("SELECT id FROM admin_users WHERE LOWER(username) = LOWER(?) AND id != ? LIMIT 1");
        $dupStmt->execute([$username, $targetId]);
        if ($dupStmt->fetch()) {
            jsonResponse(['error' => true, 'message' => 'Já existe outro usuário utilizando este login.'], 409);
        }

        $allowedRoles = ['super_admin', 'admin', 'editor', 'moderator', 'viewer', 'custom'];
        if (!in_array($role, $allowedRoles, true)) {
            $role = 'custom';
        }
        if (!$isProtectedMain && !$actorIsSuper && in_array($role, ['super_admin', 'admin'], true)) {
            jsonResponse(['error' => true, 'message' => 'Apenas um Super Administrador pode atribuir perfis de Administrador Pleno ou Super Admin.'], 403);
        }

        $permissionsMatrix = isset($input['permissions']) && is_array($input['permissions'])
            ? sanitizePermissionsMatrix($input['permissions'])
            : resolveUserPermissions($existing);

        if ($isProtectedMain || $role === 'super_admin') {
            $permissionsMatrix = buildEmptyPermissionsMatrix(true);
        } elseif (!$actorIsSuper) {
            $actorPerms = $auth['permissions'] ?? [];
            foreach ($permissionsMatrix as $mod => $acts) {
                if (!is_array($acts)) continue;
                foreach ($acts as $act => $val) {
                    if ($val && empty($actorPerms[$mod][$act])) {
                        $permissionsMatrix[$mod][$act] = false;
                    }
                }
            }
        }

        if ($isSelf) {
            if (!$isActive) {
                jsonResponse(['error' => true, 'message' => 'Você não pode suspender sua própria conta.'], 400);
            }
            if (!empty($expiresAt) && strtotime($expiresAt) <= time()) {
                jsonResponse(['error' => true, 'message' => 'Você não pode definir uma data de expiração já vencida para sua própria conta.'], 400);
            }
            if (empty($permissionsMatrix['users']['view']) || empty($permissionsMatrix['users']['create_edit'])) {
                jsonResponse(['error' => true, 'message' => 'Você não pode remover sua própria permissão de administrar usuários.'], 400);
            }
        }

        $willLoseUserManagement = (!$isActive || (!empty($expiresAt) && strtotime($expiresAt) <= time()) || empty($permissionsMatrix['users']['create_edit']));
        if ($willLoseUserManagement && !hasOtherActiveUserManager($pdo, $targetId)) {
            jsonResponse(['error' => true, 'message' => 'Operação bloqueada: é obrigatório manter ao menos um administrador ativo com gestão de usuários.'], 400);
        }

        $newTokenVersion = (int)($existing['token_version'] ?? 1);
        $forceSessionInvalidation = (!$isActive && !empty($existing['is_active'])) || !empty($input['invalidate_sessions']);

        $passwordSql = '';
        $params = [
            $username,
            $profile['full_name'],
            $profile['first_name'],
            $profile['last_name'],
            $profile['email'],
            $profile['job_title'],
            $profile['department'],
            $profile['phone'],
            $profile['bio'],
            $profile['linkedin_url'],
            $profile['avatar_url'],
            $role,
            json_encode($permissionsMatrix, JSON_UNESCAPED_UNICODE),
            $isActive,
            $expiresAt,
            $mustChangePassword,
            $notes !== '' ? $notes : null
        ];

        if (trim($password) !== '') {
            if (strlen(trim($password)) < 8) {
                jsonResponse(['error' => true, 'message' => 'A nova senha deve ter no mínimo 8 caracteres.'], 400);
            }
            $passwordSql = ', password_hash = ?';
            $params[] = function_exists('vptHashPassword') ? vptHashPassword($password) : password_hash($password, PASSWORD_BCRYPT);
            $forceSessionInvalidation = true;
        }

        if ($forceSessionInvalidation) {
            $newTokenVersion++;
        }

        $params[] = $newTokenVersion;
        $params[] = $targetId;

        $sql = "UPDATE admin_users SET username = ?, full_name = ?, first_name = ?, last_name = ?, email = ?, job_title = ?, department = ?, phone = ?, bio = ?, linkedin_url = ?, avatar_url = ?, role = ?, permissions = ?, is_active = ?, expires_at = ?, must_change_password = ?, notes = ?{$passwordSql}, token_version = ? WHERE id = ?";
        $upd = $pdo->prepare($sql);
        $upd->execute($params);

        $rowStmt = $pdo->prepare("SELECT * FROM admin_users WHERE id = ? LIMIT 1");
        $rowStmt->execute([$targetId]);
        $updated = $rowStmt->fetch();

        logUserAdminAudit($pdo, (string)$auth['user'], 'user_update', "Atualizou usuário '{$username}' (ID {$targetId}, perfil: {$role}, ativo: {$isActive})");

        jsonResponse([
            'success' => true,
            'message' => "Usuário '{$username}' atualizado com sucesso!",
            'user' => formatAdminUserRow($updated)
        ]);
        break;

    case 'toggle_status':
        if ($method !== 'POST') {
            jsonResponse(['error' => true, 'message' => 'Método não permitido.'], 405);
        }
        $auth = requireAdminPermission('users', 'create_edit');
        $targetId = (int)($input['id'] ?? 0);
        if ($targetId <= 0) {
            jsonResponse(['error' => true, 'message' => 'ID do usuário inválido.'], 400);
        }

        $stmt = $pdo->prepare("SELECT * FROM admin_users WHERE id = ? LIMIT 1");
        $stmt->execute([$targetId]);
        $existing = $stmt->fetch();
        if (!$existing) {
            jsonResponse(['error' => true, 'message' => 'Usuário não encontrado.'], 404);
        }

        if ((string)$existing['username'] === 'admin') {
            jsonResponse(['error' => true, 'message' => 'A conta principal oficial não pode ser suspensa.'], 400);
        }
        if ($targetId === (int)($auth['uid'] ?? 0)) {
            jsonResponse(['error' => true, 'message' => 'Você não pode suspender a própria conta.'], 400);
        }

        $newActive = empty($existing['is_active']) ? 1 : 0;
        if ($newActive === 0 && !hasOtherActiveUserManager($pdo, $targetId)) {
            jsonResponse(['error' => true, 'message' => 'Operação bloqueada: mantenha ao menos um administrador ativo com gestão de usuários.'], 400);
        }

        $newVersion = (int)($existing['token_version'] ?? 1) + ($newActive === 0 ? 1 : 0);
        $upd = $pdo->prepare("UPDATE admin_users SET is_active = ?, token_version = ? WHERE id = ?");
        $upd->execute([$newActive, $newVersion, $targetId]);

        $statusLabel = $newActive ? 'ativado' : 'suspenso';
        logUserAdminAudit($pdo, (string)$auth['user'], 'user_status', "Usuário '{$existing['username']}' foi {$statusLabel}");

        jsonResponse([
            'success' => true,
            'message' => "Usuário '{$existing['username']}' {$statusLabel} com sucesso!",
            'is_active' => (bool)$newActive
        ]);
        break;

    case 'revoke_sessions':
        if ($method !== 'POST') {
            jsonResponse(['error' => true, 'message' => 'Método não permitido.'], 405);
        }
        $auth = requireAdminPermission('users', 'create_edit');
        $targetId = (int)($input['id'] ?? 0);
        $stmt = $pdo->prepare("SELECT id, username, token_version FROM admin_users WHERE id = ? LIMIT 1");
        $stmt->execute([$targetId]);
        $existing = $stmt->fetch();
        if (!$existing) {
            jsonResponse(['error' => true, 'message' => 'Usuário não encontrado.'], 404);
        }
        if ((string)$existing['username'] === 'admin' && ($auth['user'] ?? '') !== 'admin') {
            jsonResponse(['error' => true, 'message' => 'Apenas o administrador principal pode encerrar sessões da conta raiz.'], 403);
        }

        $newVersion = (int)($existing['token_version'] ?? 1) + 1;
        $upd = $pdo->prepare("UPDATE admin_users SET token_version = ? WHERE id = ?");
        $upd->execute([$newVersion, $targetId]);

        logUserAdminAudit($pdo, (string)$auth['user'], 'user_revoke_sessions', "Encerrou todas as sessões ativas de '{$existing['username']}'");

        jsonResponse([
            'success' => true,
            'message' => "Todas as sessões de '{$existing['username']}' foram encerradas imediatamente."
        ]);
        break;

    case 'reset_2fa':
        if ($method !== 'POST') {
            jsonResponse(['error' => true, 'message' => 'Método não permitido.'], 405);
        }
        $auth = requireAdminPermission('users', 'create_edit');
        $targetId = (int)($input['id'] ?? 0);
        $stmt = $pdo->prepare("SELECT id, username FROM admin_users WHERE id = ? LIMIT 1");
        $stmt->execute([$targetId]);
        $existing = $stmt->fetch();
        if (!$existing) {
            jsonResponse(['error' => true, 'message' => 'Usuário não encontrado.'], 404);
        }
        if ((string)$existing['username'] === 'admin' && ($auth['user'] ?? '') !== 'admin') {
            jsonResponse(['error' => true, 'message' => 'Apenas o administrador principal pode redefinir o 2FA da conta raiz.'], 403);
        }

        $upd = $pdo->prepare("UPDATE admin_users SET totp_secret = NULL, totp_enabled = 0 WHERE id = ?");
        $upd->execute([$targetId]);

        logUserAdminAudit($pdo, (string)$auth['user'], 'user_reset_2fa', "Removeu 2FA de '{$existing['username']}'");

        jsonResponse([
            'success' => true,
            'message' => "Autenticação 2FA removida para '{$existing['username']}'."
        ]);
        break;

    case 'delete':
        if ($method !== 'POST' && $method !== 'DELETE') {
            jsonResponse(['error' => true, 'message' => 'Método não permitido.'], 405);
        }
        $auth = requireAdminPermission('users', 'delete');
        $targetId = (int)($input['id'] ?? ($_GET['id'] ?? 0));
        if ($targetId <= 0) {
            jsonResponse(['error' => true, 'message' => 'ID do usuário inválido.'], 400);
        }

        $stmt = $pdo->prepare("SELECT * FROM admin_users WHERE id = ? LIMIT 1");
        $stmt->execute([$targetId]);
        $existing = $stmt->fetch();
        if (!$existing) {
            jsonResponse(['error' => true, 'message' => 'Usuário não encontrado.'], 404);
        }

        if ((string)$existing['username'] === 'admin') {
            jsonResponse(['error' => true, 'message' => 'A conta principal oficial não pode ser excluída.'], 400);
        }
        if ($targetId === (int)($auth['uid'] ?? 0)) {
            jsonResponse(['error' => true, 'message' => 'Você não pode excluir sua própria conta enquanto está logado.'], 400);
        }
        if (!hasOtherActiveUserManager($pdo, $targetId)) {
            jsonResponse(['error' => true, 'message' => 'Operação bloqueada: é obrigatório manter ao menos um administrador ativo com gestão de usuários.'], 400);
        }

        $del = $pdo->prepare("DELETE FROM admin_users WHERE id = ?");
        $del->execute([$targetId]);

        logUserAdminAudit($pdo, (string)$auth['user'], 'user_delete', "Excluiu o usuário '{$existing['username']}' (ID {$targetId})");

        jsonResponse([
            'success' => true,
            'message' => "Usuário '{$existing['username']}' excluído permanentemente."
        ]);
        break;

    default:
        jsonResponse(['error' => true, 'message' => 'Ação não reconhecida.'], 404);
}
