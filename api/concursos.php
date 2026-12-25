<?php
/**
 * api/concursos.php - API Pública e Administrativa de Concursos Públicos
 * Você Pode Tudo — Qualificação & Oportunidades
 */

declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: SAMEORIGIN');

require_once __DIR__ . '/config.php';
vptApplyCors();

$cacheFile = __DIR__ . '/cache_concursos.json';
$seedFile  = __DIR__ . '/seed_concursos.json';

function vptNormalizeConcursoDate(?string $raw): ?string {
    $val = trim((string)($raw ?? ''));
    if ($val === '') return null;
    if (preg_match('/^(\d{4})-(\d{2})-(\d{2})/', $val, $m)) {
        if (checkdate((int)$m[2], (int)$m[3], (int)$m[1])) {
            return sprintf('%04d-%02d-%02d', (int)$m[1], (int)$m[2], (int)$m[3]);
        }
    }
    return null;
}

function vptResolveConcursoImage(array $item): string {
    $raw = trim((string)($item['image_url'] ?? ''));
    if ($raw !== '' && (strpos($raw, '/assets/') === 0 || preg_match('#^https?://#i', $raw))) {
        return $raw;
    }
    $slug = preg_replace('/[^a-z0-9-]/', '', strtolower(trim((string)($item['slug'] ?? ''))));
    if ($slug !== '' && file_exists(__DIR__ . '/../assets/concursos/' . $slug . '.jpg')) {
        return '/assets/concursos/' . $slug . '.jpg';
    }
    return '/assets/concursos/default.jpg';
}

function vptResolveConcursoStatus(array $item): array {
    $today = date('Y-m-d');
    $regEnd = vptNormalizeConcursoDate(isset($item['registration_end']) ? (string)$item['registration_end'] : null);
    $rawStatus = strtolower(trim((string)($item['status'] ?? 'previsto')));
    if (!in_array($rawStatus, ['aberto', 'previsto', 'encerrado'], true)) {
        $rawStatus = 'previsto';
    }

    $effectiveStatus = $rawStatus;
    $daysLeft = null;

    if ($regEnd !== null) {
        if ($regEnd < $today) {
            $effectiveStatus = 'encerrado';
        } else {
            $diff = (int)floor((strtotime($regEnd . ' 23:59:59') - time()) / 86400);
            $daysLeft = max(0, $diff);
        }
    }

    $item['registration_end'] = $regEnd;
    $item['effective_status'] = $effectiveStatus;
    $item['is_open'] = ($effectiveStatus === 'aberto');
    $item['days_left'] = $daysLeft;
    $item['image_url'] = vptResolveConcursoImage($item);
    if (is_string($item['skills'] ?? null)) {
        $decodedSkills = json_decode($item['skills'], true);
        $item['skills'] = is_array($decodedSkills) ? $decodedSkills : [];
    } elseif (!is_array($item['skills'] ?? null)) {
        $item['skills'] = [];
    }
    return $item;
}

function vptLoadConcursosJson(string $cacheFile, string $seedFile): array {
    foreach ([$cacheFile, $seedFile] as $path) {
        if (!file_exists($path)) continue;
        $raw = @file_get_contents($path);
        if (!$raw) continue;
        $raw = (string)preg_replace('/^\xEF\xBB\xBF/', '', $raw);
        $data = json_decode($raw, true);
        if (is_array($data)) return $data;
    }
    return [];
}

function vptSaveConcursosJson(string $cacheFile, string $seedFile, array $items): void {
    $encoded = json_encode(array_values($items), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    if ($encoded !== false) {
        @file_put_contents($cacheFile, $encoded);
        @file_put_contents($seedFile, $encoded);
    }
}

$pdo = function_exists('tryGetDBConnection') ? tryGetDBConnection() : null;
if ($pdo) {
    try {
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS `public_concursos` (
              `id` INT AUTO_INCREMENT PRIMARY KEY,
              `slug` VARCHAR(140) NOT NULL UNIQUE,
              `title` VARCHAR(220) NOT NULL,
              `organ` VARCHAR(180) NOT NULL,
              `status` ENUM('aberto','previsto','encerrado') NOT NULL DEFAULT 'previsto',
              `registration_end` DATE NULL,
              `exam_date` DATE NULL,
              `vacancies` VARCHAR(160) NULL,
              `salary` VARCHAR(140) NULL,
              `education` VARCHAR(40) NOT NULL DEFAULT 'medio_superior',
              `sphere` VARCHAR(40) NOT NULL DEFAULT 'federal',
              `uf` VARCHAR(30) NOT NULL DEFAULT 'Nacional',
              `board` VARCHAR(100) NULL,
              `official_url` VARCHAR(500) NOT NULL,
              `url_label` VARCHAR(120) NULL,
              `summary` TEXT NOT NULL,
              `requirements` TEXT NULL,
              `skills` TEXT NULL,
              `verified_at` DATE NULL,
              `clicks_count` INT NOT NULL DEFAULT 0,
              `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
              `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
              INDEX `idx_conc_status` (`status`),
              INDEX `idx_conc_reg_end` (`registration_end`),
              INDEX `idx_conc_sphere` (`sphere`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");

        $countCheck = (int)$pdo->query("SELECT COUNT(*) FROM `public_concursos`")->fetchColumn();
        if ($countCheck === 0) {
            $seedItems = vptLoadConcursosJson($cacheFile, $seedFile);
            if (!empty($seedItems)) {
                $ins = $pdo->prepare("
                    INSERT INTO `public_concursos`
                    (slug, title, organ, status, registration_end, exam_date, vacancies, salary, education, sphere, uf, board, official_url, url_label, summary, requirements, skills, verified_at, clicks_count)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                ");
                foreach ($seedItems as $c) {
                    $ins->execute([
                        (string)($c['slug'] ?? ''),
                        (string)($c['title'] ?? ''),
                        (string)($c['organ'] ?? ''),
                        (string)($c['status'] ?? 'previsto'),
                        vptNormalizeConcursoDate($c['registration_end'] ?? null),
                        vptNormalizeConcursoDate($c['exam_date'] ?? null),
                        (string)($c['vacancies'] ?? ''),
                        (string)($c['salary'] ?? ''),
                        (string)($c['education'] ?? 'medio_superior'),
                        (string)($c['sphere'] ?? 'federal'),
                        (string)($c['uf'] ?? 'Nacional'),
                        (string)($c['board'] ?? ''),
                        (string)($c['official_url'] ?? ''),
                        (string)($c['url_label'] ?? ''),
                        (string)($c['summary'] ?? ''),
                        (string)($c['requirements'] ?? ''),
                        json_encode(is_array($c['skills'] ?? null) ? $c['skills'] : [], JSON_UNESCAPED_UNICODE),
                        vptNormalizeConcursoDate($c['verified_at'] ?? null),
                        (int)($c['clicks_count'] ?? 0)
                    ]);
                }
            }
        }
    } catch (Throwable $e) {
        error_log('Erro public_concursos DDL/seed: ' . $e->getMessage());
    }
}

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$action = (string)($_GET['action'] ?? 'list');

// POST administrativo: cadastrar ou atualizar concurso
if ($method === 'POST') {
    requireAdminPermission('jobs', 'create_edit');
    $input = json_decode((string)file_get_contents('php://input'), true);
    if (!is_array($input)) {
        jsonResponse(['success' => false, 'error' => 'Payload inválido.'], 400);
    }

    $slug = preg_replace('/[^a-z0-9-]/', '', strtolower(trim((string)($input['slug'] ?? ''))));
    $title = trim((string)($input['title'] ?? ''));
    $organ = trim((string)($input['organ'] ?? ''));
    $officialUrl = trim((string)($input['official_url'] ?? ''));
    if ($slug === '' || $title === '' || $organ === '' || !preg_match('#^https?://#i', $officialUrl)) {
        jsonResponse(['success' => false, 'error' => 'Campos obrigatórios inválidos (slug, title, organ, official_url).'], 400);
    }

    $status = in_array(($input['status'] ?? ''), ['aberto', 'previsto', 'encerrado'], true) ? $input['status'] : 'previsto';
    $regEnd = vptNormalizeConcursoDate($input['registration_end'] ?? null);
    $examDate = vptNormalizeConcursoDate($input['exam_date'] ?? null);
    $skills = is_array($input['skills'] ?? null) ? array_values(array_filter(array_map('trim', $input['skills']))) : [];

    $rawImage = trim((string)($input['image_url'] ?? ''));
    $imageUrl = ($rawImage !== '' && (strpos($rawImage, '/assets/') === 0 || preg_match('#^https?://#i', $rawImage)))
        ? $rawImage
        : vptResolveConcursoImage(['slug' => $slug]);

    $record = [
        'slug' => $slug,
        'title' => $title,
        'organ' => $organ,
        'status' => $status,
        'registration_end' => $regEnd,
        'exam_date' => $examDate,
        'vacancies' => trim((string)($input['vacancies'] ?? '')),
        'salary' => trim((string)($input['salary'] ?? '')),
        'education' => trim((string)($input['education'] ?? 'medio_superior')),
        'sphere' => trim((string)($input['sphere'] ?? 'federal')),
        'uf' => trim((string)($input['uf'] ?? 'Nacional')),
        'board' => trim((string)($input['board'] ?? 'A definir')),
        'official_url' => $officialUrl,
        'url_label' => trim((string)($input['url_label'] ?? 'Página da banca / órgão')),
        'summary' => trim((string)($input['summary'] ?? '')),
        'requirements' => trim((string)($input['requirements'] ?? '')),
        'skills' => $skills,
        'image_url' => $imageUrl,
        'verified_at' => vptNormalizeConcursoDate($input['verified_at'] ?? date('Y-m-d')),
        'clicks_count' => (int)($input['clicks_count'] ?? 0)
    ];

    if ($pdo) {
        try {
            $stmt = $pdo->prepare("
                INSERT INTO `public_concursos`
                (slug, title, organ, status, registration_end, exam_date, vacancies, salary, education, sphere, uf, board, official_url, url_label, summary, requirements, skills, verified_at, clicks_count)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                ON DUPLICATE KEY UPDATE
                  title = VALUES(title), organ = VALUES(organ), status = VALUES(status),
                  registration_end = VALUES(registration_end), exam_date = VALUES(exam_date),
                  vacancies = VALUES(vacancies), salary = VALUES(salary), education = VALUES(education),
                  sphere = VALUES(sphere), uf = VALUES(uf), board = VALUES(board),
                  official_url = VALUES(official_url), url_label = VALUES(url_label),
                  summary = VALUES(summary), requirements = VALUES(requirements),
                  skills = VALUES(skills), verified_at = VALUES(verified_at)
            ");
            $stmt->execute([
                $record['slug'], $record['title'], $record['organ'], $record['status'],
                $record['registration_end'], $record['exam_date'], $record['vacancies'], $record['salary'],
                $record['education'], $record['sphere'], $record['uf'], $record['board'],
                $record['official_url'], $record['url_label'], $record['summary'], $record['requirements'],
                json_encode($record['skills'], JSON_UNESCAPED_UNICODE), $record['verified_at'], $record['clicks_count']
            ]);
        } catch (Throwable $e) {
            error_log('Erro upsert concurso MySQL: ' . $e->getMessage());
        }
    }

    $items = vptLoadConcursosJson($cacheFile, $seedFile);
    $updated = false;
    foreach ($items as &$it) {
        if (($it['slug'] ?? '') === $slug) {
            $it = array_merge($it, $record);
            $updated = true;
            break;
        }
    }
    unset($it);
    if (!$updated) array_unshift($items, $record);
    vptSaveConcursosJson($cacheFile, $seedFile, $items);

    jsonResponse(['success' => true, 'concurso' => vptResolveConcursoStatus($record)]);
}

// Rotas GET públicas
$rawList = [];
if ($pdo) {
    try {
        $rows = $pdo->query("SELECT * FROM `public_concursos` ORDER BY CASE WHEN status='aberto' THEN 0 WHEN status='previsto' THEN 1 ELSE 2 END, registration_end ASC, id DESC")->fetchAll(PDO::FETCH_ASSOC);
        if (is_array($rows) && !empty($rows)) {
            $rawList = $rows;
        }
    } catch (Throwable $e) {}
}
if (empty($rawList)) {
    $rawList = vptLoadConcursosJson($cacheFile, $seedFile);
}

$resolved = array_map('vptResolveConcursoStatus', $rawList);

if ($action === 'click') {
    $slug = preg_replace('/[^a-z0-9-]/', '', strtolower(trim((string)($_GET['slug'] ?? ''))));
    if ($slug !== '' && $pdo) {
        try {
            $stmt = $pdo->prepare("UPDATE `public_concursos` SET clicks_count = clicks_count + 1 WHERE slug = ?");
            $stmt->execute([$slug]);
        } catch (Throwable $e) {}
    }
    jsonResponse(['success' => true]);
}

if ($action === 'detail') {
    $slug = preg_replace('/[^a-z0-9-]/', '', strtolower(trim((string)($_GET['slug'] ?? ''))));
    foreach ($resolved as $item) {
        if (($item['slug'] ?? '') === $slug) {
            jsonResponse(['success' => true, 'concurso' => $item]);
        }
    }
    jsonResponse(['success' => false, 'error' => 'Concurso não encontrado.'], 404);
}

$statusFilter = strtolower(trim((string)($_GET['status'] ?? 'ativos')));
$filtered = array_values(array_filter($resolved, static function (array $item) use ($statusFilter): bool {
    $eff = $item['effective_status'] ?? 'previsto';
    if ($statusFilter === 'all') return true;
    if ($statusFilter === 'ativos') return $eff === 'aberto' || $eff === 'previsto';
    return $eff === $statusFilter;
}));

usort($filtered, static function (array $a, array $b): int {
    $rank = ['aberto' => 0, 'previsto' => 1, 'encerrado' => 2];
    $ra = $rank[$a['effective_status'] ?? 'previsto'] ?? 2;
    $rb = $rank[$b['effective_status'] ?? 'previsto'] ?? 2;
    if ($ra !== $rb) return $ra <=> $rb;
    return strcmp((string)($a['title'] ?? ''), (string)($b['title'] ?? ''));
});

jsonResponse([
    'success' => true,
    'total' => count($filtered),
    'counts' => [
        'aberto' => count(array_filter($resolved, static fn($i) => ($i['effective_status'] ?? '') === 'aberto')),
        'previsto' => count(array_filter($resolved, static fn($i) => ($i['effective_status'] ?? '') === 'previsto')),
        'encerrado' => count(array_filter($resolved, static fn($i) => ($i['effective_status'] ?? '') === 'encerrado')),
    ],
    'concursos' => $filtered
]);
