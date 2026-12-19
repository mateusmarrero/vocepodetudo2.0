<?php
/**
 * Definição Central de Módulos, Ações, Presets e Resolução de Permissões
 * Portal Você Pode Tudo — Administração de Usuários & RBAC Granular
 */

/**
 * Garante que a tabela admin_users possua todas as colunas de governança, status e permissões.
 */
function ensureAdminUsersSchema(PDO $pdo): void {
    static $migrated = false;
    if ($migrated) {
        return;
    }
    $migrated = true;

    $columns = [
        "ALTER TABLE `admin_users` ADD COLUMN IF NOT EXISTS `full_name` VARCHAR(120) NULL",
        "ALTER TABLE `admin_users` ADD COLUMN IF NOT EXISTS `first_name` VARCHAR(80) NULL",
        "ALTER TABLE `admin_users` ADD COLUMN IF NOT EXISTS `last_name` VARCHAR(80) NULL",
        "ALTER TABLE `admin_users` ADD COLUMN IF NOT EXISTS `email` VARCHAR(150) NULL",
        "ALTER TABLE `admin_users` ADD COLUMN IF NOT EXISTS `job_title` VARCHAR(120) NULL",
        "ALTER TABLE `admin_users` ADD COLUMN IF NOT EXISTS `department` VARCHAR(100) NULL",
        "ALTER TABLE `admin_users` ADD COLUMN IF NOT EXISTS `bio` TEXT NULL",
        "ALTER TABLE `admin_users` ADD COLUMN IF NOT EXISTS `phone` VARCHAR(40) NULL",
        "ALTER TABLE `admin_users` ADD COLUMN IF NOT EXISTS `linkedin_url` VARCHAR(255) NULL",
        "ALTER TABLE `admin_users` ADD COLUMN IF NOT EXISTS `avatar_url` VARCHAR(255) NULL",
        "ALTER TABLE `admin_users` ADD COLUMN IF NOT EXISTS `role` VARCHAR(32) NOT NULL DEFAULT 'admin'",
        "ALTER TABLE `admin_users` ADD COLUMN IF NOT EXISTS `permissions` LONGTEXT NULL",
        "ALTER TABLE `admin_users` ADD COLUMN IF NOT EXISTS `is_active` TINYINT(1) NOT NULL DEFAULT 1",
        "ALTER TABLE `admin_users` ADD COLUMN IF NOT EXISTS `expires_at` DATETIME NULL",
        "ALTER TABLE `admin_users` ADD COLUMN IF NOT EXISTS `must_change_password` TINYINT(1) NOT NULL DEFAULT 0",
        "ALTER TABLE `admin_users` ADD COLUMN IF NOT EXISTS `token_version` INT NOT NULL DEFAULT 1",
        "ALTER TABLE `admin_users` ADD COLUMN IF NOT EXISTS `notes` TEXT NULL",
        "ALTER TABLE `admin_users` ADD COLUMN IF NOT EXISTS `totp_secret` VARCHAR(64) NULL",
        "ALTER TABLE `admin_users` ADD COLUMN IF NOT EXISTS `totp_enabled` TINYINT(1) NOT NULL DEFAULT 0",
        "ALTER TABLE `admin_users` ADD COLUMN IF NOT EXISTS `last_login_at` DATETIME NULL",
        "ALTER TABLE `admin_users` ADD COLUMN IF NOT EXISTS `last_login_ip` VARCHAR(45) NULL",
        "ALTER TABLE `admin_users` ADD COLUMN IF NOT EXISTS `created_by` VARCHAR(50) NULL",
        "ALTER TABLE `admin_users` ADD COLUMN IF NOT EXISTS `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP"
    ];

    foreach ($columns as $sql) {
        try {
            $pdo->exec($sql);
        } catch (Throwable $e) {
            // Ignora caso o MySQL/MariaDB antigo não suporte IF NOT EXISTS em algum ambiente
        }
    }
}

/**
 * Catálogo oficial de módulos e ações do Painel Administrativo.
 */
function getAdminPermissionCatalog(): array {
    return [
        'overview' => [
            'label' => 'Visão Geral & Métricas',
            'group' => 'Principal',
            'actions' => ['view' => 'Visualizar']
        ],
        'mediakit' => [
            'label' => 'Mídia Kit & Links',
            'group' => 'Principal',
            'actions' => ['view' => 'Visualizar', 'create_edit' => 'Editar']
        ],
        'seo' => [
            'label' => 'SEO & Indexação',
            'group' => 'Principal',
            'actions' => ['view' => 'Visualizar', 'create_edit' => 'Editar']
        ],
        'banners' => [
            'label' => 'Banners & Avisos Visuais',
            'group' => 'Principal',
            'actions' => ['view' => 'Visualizar', 'create_edit' => 'Criar/Editar', 'delete' => 'Excluir']
        ],
        'courses' => [
            'label' => 'Cursos',
            'group' => 'Conteúdo',
            'actions' => ['view' => 'Visualizar', 'create_edit' => 'Criar/Editar', 'delete' => 'Excluir']
        ],
        'curation' => [
            'label' => 'Curadoria de Cursos',
            'group' => 'Conteúdo',
            'actions' => ['view' => 'Visualizar', 'create_edit' => 'Aprovar/Editar', 'delete' => 'Rejeitar/Excluir']
        ],
        'blog' => [
            'label' => 'Blog & Artigos',
            'group' => 'Conteúdo',
            'actions' => ['view' => 'Visualizar', 'create_edit' => 'Criar/Editar', 'delete' => 'Excluir', 'export' => 'Exportar']
        ],
        'quiz' => [
            'label' => 'Teste Vocacional / Quiz',
            'group' => 'Conteúdo',
            'actions' => ['view' => 'Visualizar', 'create_edit' => 'Criar/Editar', 'delete' => 'Excluir']
        ],
        'students' => [
            'label' => 'Alunos',
            'group' => 'Pessoas & Vagas',
            'actions' => ['view' => 'Visualizar', 'create_edit' => 'Editar', 'delete' => 'Excluir', 'export' => 'Exportar']
        ],
        'jobs' => [
            'label' => 'Vagas de Emprego',
            'group' => 'Pessoas & Vagas',
            'actions' => ['view' => 'Visualizar', 'create_edit' => 'Criar/Editar', 'delete' => 'Excluir']
        ],
        'resumes' => [
            'label' => 'Currículos Gerados',
            'group' => 'Pessoas & Vagas',
            'actions' => ['view' => 'Visualizar', 'delete' => 'Excluir', 'export' => 'Exportar']
        ],
        'announcement' => [
            'label' => 'Avisos Globais',
            'group' => 'Comunicação',
            'actions' => ['view' => 'Visualizar', 'create_edit' => 'Criar/Editar', 'delete' => 'Excluir']
        ],
        'newsletter' => [
            'label' => 'Newsletter',
            'group' => 'Comunicação',
            'actions' => ['view' => 'Visualizar', 'create_edit' => 'Gerenciar/Enviar', 'delete' => 'Excluir', 'export' => 'Exportar']
        ],
        'push' => [
            'label' => 'Notificações Push',
            'group' => 'Comunicação',
            'actions' => ['view' => 'Visualizar', 'create_edit' => 'Enviar/Editar', 'delete' => 'Excluir']
        ],
        'social' => [
            'label' => 'Redes Sociais',
            'group' => 'Comunicação',
            'actions' => ['view' => 'Visualizar', 'create_edit' => 'Configurar/Postar']
        ],
        'messages' => [
            'label' => 'Mensagens de Contato',
            'group' => 'Atendimento & Logs',
            'actions' => ['view' => 'Visualizar', 'create_edit' => 'Responder/Marcar', 'delete' => 'Excluir']
        ],
        'ratings' => [
            'label' => 'Avaliações',
            'group' => 'Atendimento & Logs',
            'actions' => ['view' => 'Visualizar', 'create_edit' => 'Moderar', 'delete' => 'Excluir']
        ],
        'audit' => [
            'label' => 'Logs de Auditoria',
            'group' => 'Sistema',
            'actions' => ['view' => 'Visualizar']
        ],
        'system' => [
            'label' => 'Sistema, Segurança & Backup',
            'group' => 'Sistema',
            'actions' => ['view' => 'Visualizar', 'create_edit' => 'Configurar', 'backup' => 'Backup/Restaurar']
        ],
        'users' => [
            'label' => 'Usuários & Permissões',
            'group' => 'Sistema',
            'actions' => ['view' => 'Visualizar', 'create_edit' => 'Criar/Editar', 'delete' => 'Excluir']
        ]
    ];
}

/**
 * Constrói uma matriz de permissões vazia (tudo false) ou cheia (tudo true).
 */
function buildEmptyPermissionsMatrix(bool $defaultValue = false): array {
    $catalog = getAdminPermissionCatalog();
    $matrix = [];
    foreach ($catalog as $module => $meta) {
        $matrix[$module] = [];
        foreach (array_keys($meta['actions']) as $action) {
            $matrix[$module][$action] = $defaultValue;
        }
    }
    return $matrix;
}

/**
 * Presets prontos aplicáveis em 1 clique.
 */
function getAdminPermissionPresets(): array {
    $allTrue = buildEmptyPermissionsMatrix(true);

    $adminNoUsers = $allTrue;
    $adminNoUsers['users'] = ['view' => false, 'create_edit' => false, 'delete' => false];

    $editor = buildEmptyPermissionsMatrix(false);
    foreach (['overview', 'mediakit', 'seo', 'banners', 'courses', 'curation', 'blog', 'quiz', 'jobs', 'announcement', 'social'] as $mod) {
        if (isset($editor[$mod]['view'])) $editor[$mod]['view'] = true;
        if (isset($editor[$mod]['create_edit'])) $editor[$mod]['create_edit'] = true;
    }

    $moderator = buildEmptyPermissionsMatrix(false);
    foreach (['overview', 'students', 'curation', 'jobs', 'resumes', 'messages', 'ratings', 'newsletter'] as $mod) {
        if (isset($moderator[$mod]['view'])) $moderator[$mod]['view'] = true;
        if (isset($moderator[$mod]['create_edit'])) $moderator[$mod]['create_edit'] = true;
    }

    $viewer = buildEmptyPermissionsMatrix(false);
    foreach (array_keys($viewer) as $mod) {
        if ($mod === 'users') continue;
        if (isset($viewer[$mod]['view'])) $viewer[$mod]['view'] = true;
    }

    return [
        'super_admin' => [
            'label' => 'Super Admin (Acesso Total)',
            'permissions' => $allTrue
        ],
        'admin' => [
            'label' => 'Administrador Operacional',
            'permissions' => $adminNoUsers
        ],
        'editor' => [
            'label' => 'Editor de Conteúdo',
            'permissions' => $editor
        ],
        'moderator' => [
            'label' => 'Moderador / Suporte',
            'permissions' => $moderator
        ],
        'viewer' => [
            'label' => 'Visualizador (Somente Leitura)',
            'permissions' => $viewer
        ]
    ];
}

/**
 * Sanitiza uma matriz de permissões recebida do cliente para aceitar apenas módulos e ações válidas.
 */
function sanitizePermissionsMatrix($rawPermissions): array {
    $catalog = getAdminPermissionCatalog();
    $clean = buildEmptyPermissionsMatrix(false);
    if (!is_array($rawPermissions)) {
        return $clean;
    }

    foreach ($catalog as $module => $meta) {
        if (!isset($rawPermissions[$module]) || !is_array($rawPermissions[$module])) {
            continue;
        }
        foreach (array_keys($meta['actions']) as $action) {
            $clean[$module][$action] = !empty($rawPermissions[$module][$action]);
        }
        // Regra de consistência: qualquer ação de escrita/exclusão/exportação implica 'view'
        $hasAnyAction = false;
        foreach ($clean[$module] as $act => $allowed) {
            if ($act !== 'view' && $allowed) {
                $hasAnyAction = true;
                break;
            }
        }
        if ($hasAnyAction && isset($clean[$module]['view'])) {
            $clean[$module]['view'] = true;
        }
    }

    return $clean;
}

/**
 * Resolve a matriz efetiva de permissões de um registro de admin_users.
 */
function resolveUserPermissions(array $dbUser): array {
    $role = (string)($dbUser['role'] ?? 'viewer');
    $username = (string)($dbUser['username'] ?? '');

    // Conta principal oficial ou super_admin sempre mantém acesso total
    if ($username === 'admin' || $role === 'super_admin') {
        return buildEmptyPermissionsMatrix(true);
    }

    if (!empty($dbUser['permissions'])) {
        $decoded = is_array($dbUser['permissions'])
            ? $dbUser['permissions']
            : json_decode((string)$dbUser['permissions'], true);
        if (is_array($decoded)) {
            return sanitizePermissionsMatrix($decoded);
        }
    }

    $presets = getAdminPermissionPresets();
    if (isset($presets[$role])) {
        return $presets[$role]['permissions'];
    }

    return buildEmptyPermissionsMatrix(false);
}

/**
 * Verifica se o usuário autenticado possui permissão específica em um módulo/ação.
 */
function hasAdminPermission(array $authUser, string $module, string $action = 'view'): bool {
    if (($authUser['user'] ?? '') === 'admin' || ($authUser['role'] ?? '') === 'super_admin') {
        return true;
    }
    $perms = $authUser['permissions'] ?? [];
    if (!is_array($perms)) {
        return false;
    }
    return !empty($perms[$module][$action]);
}
