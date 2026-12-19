<?php
/**
 * Resolução Segura de Perfis Públicos de Autores Editoriais
 * Portal Você Pode Tudo — E-E-A-T & Autoria Real
 *
 * Regras de privacidade:
 * - Nunca expõe phone, linkedin_url de admin_users ou dados de usuários sem perfil público de autor.
 * - Preserva integralmente os dados oficiais de Mateus S. Marrero e Moises Souza.
 */

declare(strict_types=1);

/**
 * Retorna o mapa oficial dos especialistas fundadores/legados do portal.
 */
function vptGetLegacyEditorialAuthors(): array {
    return [
        'mateus' => [
            'name' => 'Mateus S. Marrero',
            'role' => 'Fundador & Responsável Editorial',
            'badge' => 'Fundador • Tecnologia & Segurança da Informação',
            'department' => '',
            'bio' => 'Profissional de Tecnologia da Informação, formado em Gestão de TI e pós-graduado em Segurança da Informação. Entusiasta da educação, inovação e inclusão digital. Idealizador do Você Pode Tudo, projeto dedicado à democratização do conhecimento e ao acesso gratuito a oportunidades de desenvolvimento pessoal e profissional.',
            'avatar' => 'https://vocepodetudo.com/assets/mateus-marrero.jpg',
            'email' => '',
            'linkedin' => 'https://www.linkedin.com/in/mateus-marrero-68466820/',
            'is_legacy' => true,
        ],
        'moises' => [
            'name' => 'Moises Souza',
            'role' => 'Especialista em Empregabilidade & Inclusão | CEO Já Te Contaram PcD?',
            'badge' => 'Editor de Currículo, Entrevistas & Direitos CLT',
            'department' => '',
            'bio' => 'CEO e criador da Já Te Contaram PcD?, palestrante e consultor especializado em diversidade, inclusão e acessibilidade organizacional. Atua apoiando empresas de diferentes segmentos e portes na construção de culturas mais inclusivas, lideranças preparadas e processos mais justos e acessíveis, unindo visão estratégica, sensibilidade humana e foco em resultados práticos.',
            'avatar' => 'https://vocepodetudo.com/assets/moises-souza.jpg',
            'email' => '',
            'linkedin' => 'https://www.linkedin.com/in/moises-inclus%C3%A3o-16781171/',
            'is_legacy' => true,
        ],
    ];
}

/**
 * Normaliza string para comparação tolerante a maiúsculas/acento/espaços extras.
 */
function vptNormalizeAuthorMatch(string $value): string {
    $value = trim(mb_strtolower($value, 'UTF-8'));
    $value = preg_replace('/\s+/', ' ', $value) ?? $value;
    return $value;
}

/**
 * Extrai o nome base de uma assinatura no formato "Nome — Cargo/Portal".
 */
function vptExtractAuthorBaseName(string $author): string {
    $parts = preg_split('/\s*[—–\-|]\s*/u', trim($author), 2);
    return trim((string)($parts[0] ?? $author));
}

/**
 * Formata uma linha pública de admin_users para exibição editorial (sem dados privados).
 */
function vptFormatPublicAdminAuthor(array $row): array {
    $firstName = trim((string)($row['first_name'] ?? ''));
    $lastName = trim((string)($row['last_name'] ?? ''));
    $fullName = trim((string)($row['full_name'] ?? ''));
    $displayName = trim($firstName . ' ' . $lastName);
    if ($displayName === '') {
        $displayName = $fullName !== '' ? $fullName : (string)($row['username'] ?? 'Equipe Editorial');
    }

    $jobTitle = trim((string)($row['job_title'] ?? ''));
    $department = trim((string)($row['department'] ?? ''));

    return [
        'name' => $displayName,
        'role' => $jobTitle,
        'badge' => $department !== '' ? $department : 'Autoria Editorial do Portal',
        'department' => $department,
        'bio' => trim((string)($row['bio'] ?? '')),
        'avatar' => trim((string)($row['avatar_url'] ?? '')),
        'email' => trim((string)($row['email'] ?? '')),
        'linkedin' => '',
        'is_legacy' => false,
    ];
}

/**
 * Resolve o perfil público do autor de um artigo a partir do campo author e categoria.
 * Retorna null se o autor não corresponder a Mateus, Moisés nem a um perfil público em admin_users.
 */
function vptResolveArticleAuthor(?PDO $pdo, string $author, string $categoryKey = ''): ?array {
    $legacy = vptGetLegacyEditorialAuthors();
    $authorTrimmed = trim($author);
    $authorLower = vptNormalizeAuthorMatch($authorTrimmed);
    $baseName = vptExtractAuthorBaseName($authorTrimmed);
    $baseLower = vptNormalizeAuthorMatch($baseName);

    // 1. Correspondência explícita aos especialistas legados
    if ($authorLower !== '' && (str_contains($authorLower, 'mateus') || str_contains($authorLower, 'marrero'))) {
        return $legacy['mateus'];
    }
    if ($authorLower !== '' && (str_contains($authorLower, 'moises') || str_contains($authorLower, 'moisés'))) {
        return $legacy['moises'];
    }

    $isGenericTeam = ($authorLower === '' || str_starts_with($authorLower, 'equipe'));
    if ($isGenericTeam) {
        if (in_array($categoryKey, ['tecnologia', 'programacao', 'ia', 'informatica', 'excel', 'estudos_e_ferramentas', 'cidadania_digital'], true)) {
            return $legacy['mateus'];
        }
        return $legacy['moises'];
    }

    // 2. Busca em admin_users por autor ativo com perfil público preenchido
    if ($pdo instanceof PDO && $baseLower !== '') {
        try {
            $stmt = $pdo->query("SELECT username, full_name, first_name, last_name, email, job_title, department, bio, avatar_url FROM admin_users WHERE is_active = 1 AND (expires_at IS NULL OR expires_at > NOW())");
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
            foreach ($rows as $row) {
                $first = vptNormalizeAuthorMatch((string)($row['first_name'] ?? ''));
                $full = vptNormalizeAuthorMatch((string)($row['full_name'] ?? ''));
                $user = vptNormalizeAuthorMatch((string)($row['username'] ?? ''));

                $matched = false;
                if ($first !== '' && ($baseLower === $first || str_starts_with($baseLower, $first . ' '))) {
                    $matched = true;
                } elseif ($full !== '' && ($baseLower === $full || $authorLower === $full || str_contains($authorLower, $full))) {
                    $matched = true;
                } elseif ($user !== '' && $baseLower === $user) {
                    $matched = true;
                }

                if ($matched) {
                    $formatted = vptFormatPublicAdminAuthor($row);
                    if ($formatted['avatar'] !== '' || $formatted['bio'] !== '' || $formatted['role'] !== '') {
                        return $formatted;
                    }
                }
            }
        } catch (Throwable $e) {
            error_log('[AuthorProfiles] ' . $e->getMessage());
        }
    }

    return null;
}

/**
 * Retorna autores públicos adicionais da tabela admin_users para a página /politica-editorial.
 * Exige avatar_url, job_title e bio preenchidos para não expor usuários operacionais internos.
 */
function vptGetPublicEditorialTeam(?PDO $pdo): array {
    if (!($pdo instanceof PDO)) {
        return [];
    }

    $members = [];
    try {
        $stmt = $pdo->query("SELECT id, username, full_name, first_name, last_name, email, job_title, department, bio, avatar_url FROM admin_users WHERE is_active = 1 AND (expires_at IS NULL OR expires_at > NOW()) AND COALESCE(TRIM(bio), '') <> '' AND COALESCE(TRIM(job_title), '') <> '' AND COALESCE(TRIM(avatar_url), '') <> '' ORDER BY id ASC");
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        foreach ($rows as $row) {
            $fullLower = vptNormalizeAuthorMatch((string)($row['full_name'] ?? '') . ' ' . (string)($row['first_name'] ?? ''));
            if (str_contains($fullLower, 'mateus') || str_contains($fullLower, 'marrero') || str_contains($fullLower, 'moises') || str_contains($fullLower, 'moisés')) {
                continue;
            }
            $members[] = vptFormatPublicAdminAuthor($row);
        }
    } catch (Throwable $e) {
        error_log('[AuthorProfiles Team] ' . $e->getMessage());
    }

    return $members;
}
