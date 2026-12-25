<?php
/**
 * api/blog.php - Blog & Central de Artigos de Carreira, Dicas de Entrevista e Empregabilidade
 * Você Pode Tudo — Plataforma Oficial
 */

declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: SAMEORIGIN');

require_once __DIR__ . '/config.php';
vptApplyCors();

$cacheFile = __DIR__ . '/cache_blog.json';
$seedFile = __DIR__ . '/seed_blog.json';

// Função auxiliar para carregar posts do arquivo JSON
function loadBlogFromCache(string $file, string $seed): array {
    if (file_exists($file)) {
        $content = @file_get_contents($file);
        if ($content) {
            $data = json_decode($content, true);
            if (is_array($data)) return $data;
        }
    }
    if (file_exists($seed)) {
        $content = @file_get_contents($seed);
        if ($content) {
            $data = json_decode($content, true);
            if (is_array($data)) {
                @file_put_contents($file, json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
                return $data;
            }
        }
    }
    return [];
}

// Salvar dados nos arquivos de cache e seed JSON de forma sincronizada
function saveBlogToCache(string $file, array $posts): bool {
    return (bool) @file_put_contents($file, json_encode($posts, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
}

function syncBlogJsonStores(string $cacheFile, string $seedFile, array $posts): void {
    saveBlogToCache($cacheFile, $posts);
    saveBlogToCache($seedFile, $posts);
}

// Gerador de slug normalizado para PT-BR (com fallback seguro sem dependência de intl)
function generateSlug(string $text): string {
    $map = [
        'á'=>'a','à'=>'a','ã'=>'a','â'=>'a','ä'=>'a','Á'=>'a','À'=>'a','Ã'=>'a','Â'=>'a','Ä'=>'a',
        'é'=>'e','è'=>'e','ê'=>'e','ë'=>'e','É'=>'e','È'=>'e','Ê'=>'e','Ë'=>'e',
        'í'=>'i','ì'=>'i','î'=>'i','ï'=>'i','Í'=>'i','Ì'=>'i','Î'=>'i','Ï'=>'i',
        'ó'=>'o','ò'=>'o','õ'=>'o','ô'=>'o','ö'=>'o','Ó'=>'o','Ò'=>'o','Õ'=>'o','Ô'=>'o','Ö'=>'o',
        'ú'=>'u','ù'=>'u','û'=>'u','ü'=>'u','Ú'=>'u','Ù'=>'u','Û'=>'u','Ü'=>'u',
        'ç'=>'c','Ç'=>'c','ñ'=>'n','Ñ'=>'n'
    ];
    $text = strtr($text, $map);
    if (function_exists('transliterator_transliterate')) {
        $trans = @transliterator_transliterate('Any-Latin; Latin-ASCII; Lower()', $text);
        if (is_string($trans) && $trans !== '') $text = $trans;
    }
    $text = strtolower($text);
    $text = preg_replace('/[^a-z0-9\-]/', '-', $text);
    $text = preg_replace('/-+/', '-', $text);
    $slug = trim((string)$text, '-');
    return substr($slug, 0, 180);
}

// Verifica coerência lexical básica entre slug e título para impedir incompatibilidades críticas
function checkSlugTitleCoherence(string $slug, string $title): array {
    $stopwords = ['para','como','com','sem','dos','das','nos','nas','que','por','uma','uns','mais','nao','em','de','do','da','2026','guia','completo','voce','pode','tudo','seu','sua','seus','suas','sobre','entre','qual','quais'];
    $normTitle = generateSlug($title);
    $titleTokens = array_values(array_filter(explode('-', $normTitle), fn($w) => strlen($w) >= 3 && !in_array($w, $stopwords, true)));
    $slugTokens  = array_values(array_filter(explode('-', generateSlug($slug)), fn($w) => strlen($w) >= 3 && !in_array($w, $stopwords, true)));

    if (count($slugTokens) < 2 || count($titleTokens) === 0) {
        return ['coherent' => true, 'matched' => count($slugTokens), 'slug_tokens' => count($slugTokens), 'ratio' => 1.0];
    }
    $titleSet = array_flip($titleTokens);
    $matched = 0;
    foreach ($slugTokens as $tok) {
        if (isset($titleSet[$tok])) $matched++;
    }
    $ratio = $matched / max(1, count($slugTokens));
    return [
        'coherent' => ($matched > 0),
        'matched' => $matched,
        'slug_tokens' => count($slugTokens),
        'ratio' => round($ratio, 2)
    ];
}

function slugExistsInStore(?PDO $pdo, array $allPosts, string $slug, int $excludeId = 0): ?int {
    if ($pdo) {
        try {
            $stmt = $pdo->prepare("SELECT `id` FROM `blog_posts` WHERE `slug` = ? AND `id` != ? LIMIT 1");
            $stmt->execute([$slug, $excludeId]);
            $foundId = $stmt->fetchColumn();
            if ($foundId) return (int)$foundId;
        } catch (Throwable $e) {}
    }
    foreach ($allPosts as $p) {
        if ((int)($p['id'] ?? 0) !== $excludeId && ($p['slug'] ?? '') === $slug) {
            return (int)($p['id'] ?? 0);
        }
    }
    return null;
}

function ensureUniqueSlug(?PDO $pdo, array $allPosts, string $baseSlug, int $excludeId = 0): string {
    $base = generateSlug($baseSlug);
    if ($base === '') $base = 'artigo';
    $candidate = $base;
    $counter = 2;
    while (slugExistsInStore($pdo, $allPosts, $candidate, $excludeId) !== null) {
        $candidate = substr($base, 0, 170) . '-' . $counter;
        $counter++;
    }
    return $candidate;
}

function recordSlugHistory(?PDO $pdo, int $postId, string $oldSlug): void {
    if (!$pdo || $postId <= 0 || $oldSlug === '') return;
    try {
        $stmt = $pdo->prepare("INSERT IGNORE INTO `blog_slug_history` (`post_id`, `old_slug`) VALUES (?, ?)");
        $stmt->execute([$postId, $oldSlug]);
    } catch (Throwable $e) {
        error_log("Erro ao registrar histórico de slug: " . $e->getMessage());
    }
}

// Tentar conexão com MySQL
$pdo = function_exists('tryGetDBConnection') ? tryGetDBConnection() : null;

// Auto-criação das tabelas se MySQL conectado
if ($pdo) {
    try {
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS `blog_posts` (
              `id` INT AUTO_INCREMENT PRIMARY KEY,
              `slug` VARCHAR(255) NOT NULL UNIQUE,
              `title` VARCHAR(255) NOT NULL,
              `category` VARCHAR(50) NOT NULL DEFAULT 'carreira',
              `excerpt` TEXT NOT NULL,
              `content` MEDIUMTEXT NOT NULL,
              `author` VARCHAR(100) NOT NULL DEFAULT 'Equipe Você Pode Tudo',
              `read_time_minutes` INT NOT NULL DEFAULT 5,
              `cover_image` VARCHAR(500) NULL,
              `tags` VARCHAR(255) NULL,
              `views_count` INT NOT NULL DEFAULT 0,
              `is_published` TINYINT(1) NOT NULL DEFAULT 1,
              `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
              `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
              INDEX `idx_blog_category` (`category`),
              INDEX `idx_blog_published` (`is_published`),
              INDEX `idx_blog_created` (`created_at`),
              INDEX `idx_blog_views` (`views_count`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");

        $pdo->exec("
            CREATE TABLE IF NOT EXISTS `blog_slug_history` (
              `id` INT AUTO_INCREMENT PRIMARY KEY,
              `post_id` INT NOT NULL,
              `old_slug` VARCHAR(255) NOT NULL UNIQUE,
              `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
              INDEX `idx_slug_hist_post` (`post_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");

        // Garantir que a coluna category no MySQL suporte novas categorias flexíveis e coluna show_in_pcd exista
        try {
            $pdo->exec("ALTER TABLE `blog_posts` MODIFY COLUMN `category` VARCHAR(50) NOT NULL DEFAULT 'carreira'");
        } catch (Throwable $e) {}
        try {
            $colPcd = $pdo->query("SHOW COLUMNS FROM `blog_posts` LIKE 'show_in_pcd'");
            if ($colPcd && $colPcd->rowCount() === 0) {
                $pdo->exec("ALTER TABLE `blog_posts` ADD COLUMN `show_in_pcd` TINYINT(1) NOT NULL DEFAULT 0 AFTER `is_published`");
            }
        } catch (Throwable $e) {}

        // Preservar mapeamentos históricos 301 semânticos conhecidos (ID 13 Soft Skills e ID 5 Cursos Gratuitos)
        try {
            $pdo->exec("INSERT IGNORE INTO `blog_slug_history` (`post_id`, `old_slug`) VALUES (13, 'soft-skills-vs-hard-skills-mercado-de-trabalho'), (5, 'transicao-de-carreira-tecnologia-gratuita')");
        } catch (Throwable $e) {}

        // Seed inicial ou sincronização de novos artigos no MySQL
        $seedData = loadBlogFromCache($cacheFile, $seedFile);
        if (!empty($seedData)) {
            $existingRows = $pdo->query("SELECT `id`, `slug` FROM `blog_posts`")->fetchAll(PDO::FETCH_ASSOC);
            $existingSlugMap = [];
            foreach ($existingRows as $er) {
                $existingSlugMap[(int)$er['id']] = (string)$er['slug'];
            }
            $forceSync = count($existingSlugMap) < count($seedData);

            $ins = $pdo->prepare("
                INSERT INTO `blog_posts` 
                (`id`, `slug`, `title`, `category`, `excerpt`, `content`, `author`, `read_time_minutes`, `cover_image`, `tags`, `views_count`, `is_published`, `created_at`)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                ON DUPLICATE KEY UPDATE
                `slug` = VALUES(`slug`),
                `title` = VALUES(`title`),
                `category` = VALUES(`category`),
                `excerpt` = VALUES(`excerpt`),
                `content` = VALUES(`content`),
                `author` = VALUES(`author`),
                `read_time_minutes` = VALUES(`read_time_minutes`),
                `cover_image` = VALUES(`cover_image`),
                `tags` = VALUES(`tags`),
                `created_at` = VALUES(`created_at`)
            ");

            foreach ($seedData as $p) {
                $pid = (int)($p['id'] ?? 0);
                if ($forceSync || !isset($existingSlugMap[$pid])) {
                    $newSlug = !empty($p['slug']) ? (string)$p['slug'] : generateSlug($p['title'] ?? 'artigo');
                    if ($pid > 0 && isset($existingSlugMap[$pid]) && $existingSlugMap[$pid] !== '' && $existingSlugMap[$pid] !== $newSlug) {
                        recordSlugHistory($pdo, $pid, $existingSlugMap[$pid]);
                        try {
                            $pdo->prepare("DELETE FROM `blog_slug_history` WHERE `post_id` = ? AND `old_slug` = ?")->execute([$pid, $newSlug]);
                        } catch (Throwable $eDel) {}
                    }
                    $tagsVal = is_array($p['tags'] ?? null) ? implode(',', $p['tags']) : ($p['tags'] ?? null);
                    $ins->execute([
                        $p['id'] ?? null,
                        $newSlug,
                        $p['title'] ?? 'Sem título',
                        $p['category'] ?? 'carreira',
                        $p['excerpt'] ?? '',
                        $p['content'] ?? '',
                        $p['author'] ?? 'Equipe Você Pode Tudo',
                        (int)($p['read_time_minutes'] ?? 5),
                        $p['cover_image'] ?? null,
                        $tagsVal,
                        (int)($p['views_count'] ?? 0),
                        (int)($p['is_published'] ?? 1),
                        $p['created_at'] ?? date('Y-m-d H:i:s')
                    ]);
                }
            }
        }
    } catch (Throwable $e) {
        error_log("Erro ao gerenciar tabela blog_posts: " . $e->getMessage());
    }
}

$action = $_GET['action'] ?? 'list';
$method = $_SERVER['REQUEST_METHOD'];

// Verificação centralizada de sessão administrativa (validação de role + DB em tempo real)
$adminUser = function_exists('checkAdminSession') ? checkAdminSession() : null;
$isAdmin = ($adminUser !== null);

// =============================================================
// 0. UPLOAD SEGURO DE IMAGEM PARA POST DO BLOG (Admin Apenas)
// =============================================================
if ($action === 'upload_image') {
    if ($method !== 'POST') {
        jsonResponse(['error' => true, 'message' => 'Método inválido. Utilize POST.'], 405);
    }
    $auth = requireAdminPermission('blog', 'create_edit');

    if (empty($_FILES['image']) || !is_array($_FILES['image'])) {
        jsonResponse(['error' => true, 'message' => 'Nenhuma imagem foi enviada.'], 400);
    }

    $file = $_FILES['image'];
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        jsonResponse(['error' => true, 'message' => 'Falha no recebimento do arquivo de imagem.'], 400);
    }

    $maxBytes = 5 * 1024 * 1024; // 5 MB
    if ((int)($file['size'] ?? 0) <= 0 || (int)$file['size'] > $maxBytes) {
        jsonResponse(['error' => true, 'message' => 'A imagem deve ter no máximo 5 MB.'], 400);
    }

    $tmpPath = (string)($file['tmp_name'] ?? '');
    if ($tmpPath === '' || !is_uploaded_file($tmpPath)) {
        jsonResponse(['error' => true, 'message' => 'Arquivo temporário de upload inválido.'], 400);
    }

    $finfo = function_exists('finfo_open') ? @finfo_open(FILEINFO_MIME_TYPE) : false;
    $mime = $finfo ? (string)@finfo_file($finfo, $tmpPath) : '';
    if ($finfo) @finfo_close($finfo);

    $allowedMimes = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp'
    ];
    if (!isset($allowedMimes[$mime])) {
        jsonResponse(['error' => true, 'message' => 'Formato inválido. Envie apenas imagens JPG, PNG ou WebP.'], 400);
    }

    if (@getimagesize($tmpPath) === false) {
        jsonResponse(['error' => true, 'message' => 'O arquivo enviado não é uma imagem válida.'], 400);
    }

    $uploadDir = dirname(__DIR__) . '/assets/blog';
    if (!is_dir($uploadDir) && !@mkdir($uploadDir, 0755, true)) {
        jsonResponse(['error' => true, 'message' => 'Não foi possível criar o diretório de imagens do blog.'], 500);
    }

    $ext = $allowedMimes[$mime];
    $filename = 'blog-' . date('Ymd-His') . '-' . bin2hex(random_bytes(4)) . '.' . $ext;
    $destPath = $uploadDir . '/' . $filename;

    if (!@move_uploaded_file($tmpPath, $destPath)) {
        jsonResponse(['error' => true, 'message' => 'Não foi possível salvar a imagem no servidor.'], 500);
    }

    jsonResponse([
        'success' => true,
        'url' => '/assets/blog/' . $filename,
        'message' => 'Imagem enviada com sucesso!'
    ]);
}

// =============================================================
// 1. LISTAGEM DE ARTIGOS (Público ou Admin)
// =============================================================
if ($action === 'list') {
    $category = trim($_GET['category'] ?? '');
    $search = trim($_GET['q'] ?? '');
    $limit = max(1, min(500, (int)($_GET['limit'] ?? 12)));
    $page = max(1, (int)($_GET['page'] ?? 1));
    $offset = ($page - 1) * $limit;
    $includeDrafts = isset($_GET['include_drafts']) && $_GET['include_drafts'] === '1';
    $onlyPcd = isset($_GET['pcd']) && $_GET['pcd'] === '1';

    // Apenas exibe rascunhos/agendados se solicitados por sessão administrativa validada
    $isAdminList = $includeDrafts && $isAdmin;

    if ($pdo) {
        try {
            $sql = "SELECT `id`, `slug`, `title`, `category`, `excerpt`, `author`, `read_time_minutes`, `cover_image`, `tags`, `views_count`, `is_published`, `show_in_pcd`, `created_at` FROM `blog_posts` WHERE 1=1";
            $params = [];

            if (!$isAdminList) {
                $sql .= " AND `is_published` = 1 AND `created_at` <= NOW()";
            }

            if ($onlyPcd) {
                $sql .= " AND `show_in_pcd` = 1";
            }

            if (!empty($category) && $category !== 'todos') {
                $sql .= " AND `category` = ?";
                $params[] = $category;
            }

            if (!empty($search)) {
                $sql .= " AND (`title` LIKE ? OR `excerpt` LIKE ? OR `tags` LIKE ?)";
                $like = "%$search%";
                $params[] = $like;
                $params[] = $like;
                $params[] = $like;
            }

            // Total de registros
            $countSql = "SELECT COUNT(*) FROM (" . $sql . ") as total_table";
            $countStmt = $pdo->prepare($countSql);
            $countStmt->execute($params);
            $total = (int)$countStmt->fetchColumn();

            // Ordenação por mais recentes
            $sql .= " ORDER BY `created_at` DESC, `id` DESC LIMIT " . (int)$limit . " OFFSET " . (int)$offset;
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            $posts = $stmt->fetchAll();

            jsonResponse([
                'success' => true,
                'total' => $total,
                'page' => $page,
                'limit' => $limit,
                'posts' => $posts
            ]);
        } catch (Throwable $e) {
            error_log("Erro na busca MySQL de blog: " . $e->getMessage());
        }
    }

    // Fallback: Cache JSON
    $nowStr = date('Y-m-d H:i:s');
    $all = loadBlogFromCache($cacheFile, $seedFile);
    $filtered = array_filter($all, function($p) use ($isAdminList, $onlyPcd, $category, $search, $nowStr) {
        if (!$isAdminList) {
            if (empty($p['is_published'])) return false;
            if (!empty($p['created_at']) && $p['created_at'] > $nowStr) return false;
        }
        if ($onlyPcd && empty($p['show_in_pcd'])) return false;
        if (!empty($category) && $category !== 'todos' && ($p['category'] ?? '') !== $category) return false;
        if (!empty($search)) {
            $text = mb_strtolower(($p['title'] ?? '') . ' ' . ($p['excerpt'] ?? '') . ' ' . ($p['tags'] ?? ''));
            if (mb_strpos($text, mb_strtolower($search)) === false) return false;
        }
        return true;
    });

    // Ordenar decrescente por created_at e ID (espelhando ORDER BY created_at DESC, id DESC)
    usort($filtered, function($a, $b) {
        $dateCmp = strcmp((string)($b['created_at'] ?? ''), (string)($a['created_at'] ?? ''));
        if ($dateCmp !== 0) return $dateCmp;
        return ($b['id'] ?? 0) <=> ($a['id'] ?? 0);
    });

    $total = count($filtered);
    $slice = array_slice($filtered, $offset, $limit);

    // Omitir campo content no resumo de listagem para economizar payload
    $summary = array_map(function($p) {
        unset($p['content']);
        return $p;
    }, $slice);

    jsonResponse([
        'success' => true,
        'total' => $total,
        'page' => $page,
        'limit' => $limit,
        'posts' => array_values($summary)
    ]);
}

// =============================================================
// 2. DETALHES DE UM ARTIGO (Público - com incremento de view)
// =============================================================
if ($action === 'get') {
    $id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
    $slug = trim($_GET['slug'] ?? '');

    if ($id <= 0 && empty($slug)) {
        jsonResponse(['error' => true, 'message' => 'Identificador ou slug do artigo não informado.'], 400);
    }

    if ($pdo) {
        try {
            if ($id > 0) {
                $stmt = $pdo->prepare("SELECT * FROM `blog_posts` WHERE `id` = ? LIMIT 1");
                $stmt->execute([$id]);
            } else {
                $stmt = $pdo->prepare("SELECT * FROM `blog_posts` WHERE `slug` = ? LIMIT 1");
                $stmt->execute([$slug]);
            }
            $post = $stmt->fetch();

            if ($post) {
                // Verificar permissão para posts agendados ou rascunhos
                $isPostPublished = (int)($post['is_published'] ?? 1) === 1;
                $isPostScheduled = !empty($post['created_at']) && strtotime($post['created_at']) > time();
                if (!$isAdmin && (!$isPostPublished || $isPostScheduled)) {
                    // Visitante anônimo: retorna HTTP 404 real para não vazar a existência do artigo futuro
                    jsonResponse(['error' => true, 'message' => 'Artigo não encontrado.'], 404);
                }

                // Anti-Inflação de Cliques: Apenas visitantes humanos reais, sem bots, sem admins e com deduplicação de 2h
                $userAgent = strtolower($_SERVER['HTTP_USER_AGENT'] ?? '');
                $isBot = empty($userAgent) || (bool)preg_match('/(bot|crawl|spider|slurp|facebookexternalhit|whatsapp|telegrambot|twitterbot|pinterest|google|bing|yahoo|duckduckgo|yandex|baidu|curl|wget|python|headless|lighthouse)/i', $userAgent);
                $viewCookie = $_COOKIE['vpt_viewed_articles'] ?? '';
                $viewedList = array_filter(explode(',', $viewCookie));
                $articleIdStr = (string)$post['id'];
                $alreadyViewed = in_array($articleIdStr, $viewedList, true);

                if (!$isAdmin && !$isBot && !$alreadyViewed && !$isPostScheduled) {
                    $pdo->prepare("UPDATE `blog_posts` SET `views_count` = `views_count` + 1 WHERE `id` = ?")->execute([$post['id']]);
                    $post['views_count'] = (int)$post['views_count'] + 1;
                    $viewedList[] = $articleIdStr;
                    if (count($viewedList) > 50) array_shift($viewedList);
                    @setcookie('vpt_viewed_articles', implode(',', $viewedList), [
                        'expires' => time() + 7200,
                        'path' => '/',
                        'secure' => true,
                        'httponly' => true,
                        'samesite' => 'Lax'
                    ]);
                }
                jsonResponse(['success' => true, 'post' => $post]);
            }
        } catch (Throwable $e) {
            error_log("Erro no get MySQL de blog: " . $e->getMessage());
        }
    }

    // Fallback: Cache JSON
    $all = loadBlogFromCache($cacheFile, $seedFile);
    foreach ($all as &$p) {
        if (($id > 0 && ($p['id'] ?? 0) === $id) || (!empty($slug) && ($p['slug'] ?? '') === $slug)) {
            $isPostPublished = (int)($p['is_published'] ?? 1) === 1;
            $isPostScheduled = !empty($p['created_at']) && strtotime($p['created_at']) > time();
            if (!$isAdmin && (!$isPostPublished || $isPostScheduled)) {
                // Visitante anônimo: retorna HTTP 404 real para não vazar a existência do artigo futuro
                jsonResponse(['error' => true, 'message' => 'Artigo não encontrado.'], 404);
            }

            $userAgent = strtolower($_SERVER['HTTP_USER_AGENT'] ?? '');
            $isBot = empty($userAgent) || (bool)preg_match('/(bot|crawl|spider|slurp|facebookexternalhit|whatsapp|telegrambot|twitterbot|pinterest|google|bing|yahoo|duckduckgo|yandex|baidu|curl|wget|python|headless|lighthouse)/i', $userAgent);
            $viewCookie = $_COOKIE['vpt_viewed_articles'] ?? '';
            $viewedList = array_filter(explode(',', $viewCookie));
            $articleIdStr = (string)($p['id'] ?? '');
            $alreadyViewed = in_array($articleIdStr, $viewedList, true);

            if (!$isAdmin && !$isBot && !$alreadyViewed && !$isPostScheduled) {
                $p['views_count'] = ($p['views_count'] ?? 0) + 1;
                saveBlogToCache($cacheFile, $all);
                $viewedList[] = $articleIdStr;
                if (count($viewedList) > 50) array_shift($viewedList);
                @setcookie('vpt_viewed_articles', implode(',', $viewedList), [
                    'expires' => time() + 7200,
                    'path' => '/',
                    'secure' => true,
                    'httponly' => true,
                    'samesite' => 'Lax'
                ]);
            }
            jsonResponse(['success' => true, 'post' => $p]);
        }
    }

    jsonResponse(['error' => true, 'message' => 'Artigo não encontrado.'], 404);
}

function vptSanitizeBlogHtml(string $html): string {
    $html = trim($html);
    if ($html === '') {
        return '';
    }
    if (!class_exists('DOMDocument')) {
        return strip_tags($html, '<p><br><h2><h3><h4><h5><h6><strong><b><em><i><u><s><ul><ol><li><blockquote><a><img><hr><table><thead><tbody><tfoot><tr><th><td><figure><figcaption><code><pre>');
    }

    $prevUseErrors = libxml_use_internal_errors(true);
    $dom = new DOMDocument('1.0', 'UTF-8');
    $wrapped = '<!DOCTYPE html><html><head><meta charset="UTF-8"></head><body><div id="vpt-root">' . $html . '</div></body></html>';
    $dom->loadHTML('<?xml encoding="utf-8" ?>' . $wrapped, LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
    libxml_clear_errors();
    libxml_use_internal_errors($prevUseErrors);

    $blockedTags = ['script', 'iframe', 'object', 'embed', 'applet', 'form', 'input', 'button', 'textarea', 'select', 'style', 'link', 'meta', 'base', 'svg', 'math'];
    $allowedTags = [
        'p', 'br', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6',
        'strong', 'b', 'em', 'i', 'u', 's', 'del', 'mark', 'small', 'sub', 'sup',
        'ul', 'ol', 'li', 'blockquote', 'a', 'img', 'hr',
        'table', 'thead', 'tbody', 'tfoot', 'tr', 'th', 'td',
        'figure', 'figcaption', 'code', 'pre', 'span', 'div', 'section', 'article', 'aside', 'details', 'summary', 'dl', 'dt', 'dd'
    ];
    $allowedAttrs = ['href', 'src', 'alt', 'title', 'class', 'id', 'target', 'rel', 'width', 'height', 'loading', 'decoding', 'colspan', 'rowspan', 'open', 'scope', 'aria-label'];

    $root = $dom->getElementById('vpt-root');
    if (!$root) {
        return strip_tags($html);
    }

    $sanitizeNode = null;
    $sanitizeNode = function (DOMNode $node) use (&$sanitizeNode, $blockedTags, $allowedTags, $allowedAttrs): void {
        $children = [];
        foreach ($node->childNodes as $child) {
            $children[] = $child;
        }
        foreach ($children as $child) {
            if (!($child instanceof DOMElement)) {
                continue;
            }
            $tag = strtolower($child->tagName);
            if (in_array($tag, $blockedTags, true)) {
                $node->removeChild($child);
                continue;
            }
            $sanitizeNode($child);
            if (!in_array($tag, $allowedTags, true)) {
                while ($child->firstChild) {
                    $node->insertBefore($child->firstChild, $child);
                }
                $node->removeChild($child);
                continue;
            }
            if ($child->hasAttributes()) {
                $attrsToRemove = [];
                foreach ($child->attributes as $attr) {
                    $attrName = strtolower($attr->nodeName);
                    $attrVal = trim($attr->nodeValue);
                    if (strpos($attrName, 'on') === 0 || !in_array($attrName, $allowedAttrs, true)) {
                        $attrsToRemove[] = $attr->nodeName;
                        continue;
                    }
                    if ($attrName === 'href' || $attrName === 'src') {
                        $cleanUrl = preg_replace('/[\x00-\x20]+/', '', $attrVal);
                        $isAllowedScheme = preg_match('~^(https?://|/|#)~i', $cleanUrl)
                            || ($attrName === 'href' && preg_match('~^mailto:~i', $cleanUrl));
                        if (!$isAllowedScheme || preg_match('/^(?:javascript|vbscript|data):/i', $cleanUrl)) {
                            $attrsToRemove[] = $attr->nodeName;
                        }
                    }
                }
                foreach ($attrsToRemove as $rmAttr) {
                    $child->removeAttribute($rmAttr);
                }
            }
            if ($tag === 'a' && strtolower((string)$child->getAttribute('target')) === '_blank') {
                $existingRel = preg_split('/\s+/', trim((string)$child->getAttribute('rel')), -1, PREG_SPLIT_NO_EMPTY) ?: [];
                foreach (['noopener', 'noreferrer'] as $reqRel) {
                    if (!in_array($reqRel, $existingRel, true)) {
                        $existingRel[] = $reqRel;
                    }
                }
                $child->setAttribute('rel', implode(' ', $existingRel));
            }
        }
    };

    $sanitizeNode($root);

    $out = '';
    foreach ($root->childNodes as $child) {
        $out .= $dom->saveHTML($child);
    }
    return trim($out);
}

// =============================================================
// 3. SALVAR / EDITAR ARTIGO (Admin Apenas)
// =============================================================
if ($action === 'save') {
    if ($method !== 'POST') {
        jsonResponse(['error' => true, 'message' => 'Método inválido.'], 405);
    }

    $auth = requireAdminPermission('blog', 'create_edit');

    $raw = file_get_contents('php://input');
    $data = json_decode($raw, true);
    if (!is_array($data)) $data = $_POST;

    $id = isset($data['id']) ? (int)$data['id'] : 0;
    $title = trim($data['title'] ?? '');
    $category = trim($data['category'] ?? 'carreira');
    $excerpt = trim($data['excerpt'] ?? '');
    $content = vptSanitizeBlogHtml(trim($data['content'] ?? ''));
    $author = trim($data['author'] ?? 'Equipe Você Pode Tudo');
    $readTime = max(1, (int)($data['read_time_minutes'] ?? 5));
    $coverImage = trim($data['cover_image'] ?? '');
    $tags = trim($data['tags'] ?? '');
    $isPublished = isset($data['is_published']) ? (int)(bool)$data['is_published'] : 1;
    $showInPcd = !empty($data['show_in_pcd']) ? 1 : 0;
    $viewsCount = isset($data['views_count']) ? max(0, (int)$data['views_count']) : null;

    if (empty($title) || empty($content)) {
        jsonResponse(['error' => true, 'message' => 'Título e conteúdo completo são obrigatórios.'], 400);
    }

    if (empty($excerpt)) {
        $clean = strip_tags($content);
        $excerpt = mb_substr($clean, 0, 180) . (mb_strlen($clean) > 180 ? '...' : '');
    }

    $all = loadBlogFromCache($cacheFile, $seedFile);
    $rawSlugInput = trim((string)($data['slug'] ?? ''));
    $confirmSlugMismatch = !empty($data['confirm_slug_mismatch']);
    $oldSlug = '';

    if ($id > 0) {
        if ($pdo) {
            try {
                $curStmt = $pdo->prepare("SELECT `slug` FROM `blog_posts` WHERE `id` = ? LIMIT 1");
                $curStmt->execute([$id]);
                $oldSlug = (string)($curStmt->fetchColumn() ?: '');
            } catch (Throwable $e) {}
        }
        if ($oldSlug === '') {
            foreach ($all as $item) {
                if ((int)($item['id'] ?? 0) === $id) {
                    $oldSlug = (string)($item['slug'] ?? '');
                    break;
                }
            }
        }
        $slug = $rawSlugInput !== '' ? generateSlug($rawSlugInput) : ($oldSlug !== '' ? $oldSlug : generateSlug($title));
        if ($slug === '') $slug = generateSlug($title) ?: ('artigo-' . $id);

        $conflictId = slugExistsInStore($pdo, $all, $slug, $id);
        if ($conflictId !== null) {
            jsonResponse([
                'error' => true,
                'message' => "Conflito de URL: o slug \"{$slug}\" já pertence a outro artigo (ID #{$conflictId}). Escolha um slug exclusivo."
            ], 409);
        }
    } else {
        $desired = $rawSlugInput !== '' ? generateSlug($rawSlugInput) : generateSlug($title);
        if ($desired === '') $desired = 'artigo-' . time();
        if ($rawSlugInput !== '') {
            $conflictId = slugExistsInStore($pdo, $all, $desired, 0);
            if ($conflictId !== null) {
                jsonResponse([
                    'error' => true,
                    'message' => "Conflito de URL: o slug \"{$desired}\" já pertence a outro artigo (ID #{$conflictId})."
                ], 409);
            }
            $slug = $desired;
        } else {
            $slug = ensureUniqueSlug($pdo, $all, $desired, 0);
        }
    }

    $coherence = checkSlugTitleCoherence($slug, $title);
    if (!$coherence['coherent'] && !$confirmSlugMismatch) {
        jsonResponse([
            'error' => true,
            'code' => 'SLUG_TITLE_MISMATCH',
            'message' => "Inconsistência detectada: o slug \"{$slug}\" não compartilha palavras-chave com o título informado. Atualize o slug para corresponder ao tema ou marque a confirmação manual."
        ], 422);
    }

    $savedId = $id;

    // Processar created_at / agendamento
    $createdAtInput = trim($data['created_at'] ?? '');
    $finalCreatedAt = null;
    if (!empty($createdAtInput)) {
        $ts = strtotime($createdAtInput);
        if ($ts !== false) {
            $finalCreatedAt = date('Y-m-d H:i:s', $ts);
        }
    }

    if ($pdo) {
        try {
            if ($id > 0) {
                if ($viewsCount !== null) {
                    if ($finalCreatedAt !== null) {
                        $stmt = $pdo->prepare("
                            UPDATE `blog_posts` SET
                                `slug` = ?, `title` = ?, `category` = ?, `excerpt` = ?, `content` = ?,
                                `author` = ?, `read_time_minutes` = ?, `cover_image` = ?, `tags` = ?,
                                `is_published` = ?, `show_in_pcd` = ?, `created_at` = ?, `views_count` = ?
                            WHERE `id` = ?
                        ");
                        $stmt->execute([
                            $slug, $title, $category, $excerpt, $content,
                            $author, $readTime, $coverImage, $tags,
                            $isPublished, $showInPcd, $finalCreatedAt, $viewsCount, $id
                        ]);
                    } else {
                        $stmt = $pdo->prepare("
                            UPDATE `blog_posts` SET
                                `slug` = ?, `title` = ?, `category` = ?, `excerpt` = ?, `content` = ?,
                                `author` = ?, `read_time_minutes` = ?, `cover_image` = ?, `tags` = ?,
                                `is_published` = ?, `show_in_pcd` = ?, `views_count` = ?
                            WHERE `id` = ?
                        ");
                        $stmt->execute([
                            $slug, $title, $category, $excerpt, $content,
                            $author, $readTime, $coverImage, $tags,
                            $isPublished, $showInPcd, $viewsCount, $id
                        ]);
                    }
                } else {
                    if ($finalCreatedAt !== null) {
                        $stmt = $pdo->prepare("
                            UPDATE `blog_posts` SET
                                `slug` = ?, `title` = ?, `category` = ?, `excerpt` = ?, `content` = ?,
                                `author` = ?, `read_time_minutes` = ?, `cover_image` = ?, `tags` = ?,
                                `is_published` = ?, `show_in_pcd` = ?, `created_at` = ?
                            WHERE `id` = ?
                        ");
                        $stmt->execute([
                            $slug, $title, $category, $excerpt, $content,
                            $author, $readTime, $coverImage, $tags,
                            $isPublished, $showInPcd, $finalCreatedAt, $id
                        ]);
                    } else {
                        $stmt = $pdo->prepare("
                            UPDATE `blog_posts` SET
                                `slug` = ?, `title` = ?, `category` = ?, `excerpt` = ?, `content` = ?,
                                `author` = ?, `read_time_minutes` = ?, `cover_image` = ?, `tags` = ?,
                                `is_published` = ?, `show_in_pcd` = ?
                            WHERE `id` = ?
                        ");
                        $stmt->execute([
                            $slug, $title, $category, $excerpt, $content,
                            $author, $readTime, $coverImage, $tags,
                            $isPublished, $showInPcd, $id
                        ]);
                    }
                }

                if ($oldSlug !== '' && $oldSlug !== $slug) {
                    recordSlugHistory($pdo, $id, $oldSlug);
                    try {
                        $pdo->prepare("DELETE FROM `blog_slug_history` WHERE `post_id` = ? AND `old_slug` = ?")->execute([$id, $slug]);
                    } catch (Throwable $eDel) {}
                }
            } else {
                $initialViews = $viewsCount !== null ? $viewsCount : 0;
                $stmt = $pdo->prepare("
                    INSERT INTO `blog_posts` 
                    (`slug`, `title`, `category`, `excerpt`, `content`, `author`, `read_time_minutes`, `cover_image`, `tags`, `views_count`, `is_published`, `show_in_pcd`, `created_at`)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                ");
                $stmt->execute([
                    $slug, $title, $category, $excerpt, $content,
                    $author, $readTime, $coverImage, $tags, $initialViews, $isPublished, $showInPcd,
                    $finalCreatedAt ?: date('Y-m-d H:i:s')
                ]);
                $savedId = (int)$pdo->lastInsertId();
            }
        } catch (Throwable $e) {
            error_log("Erro no save MySQL de blog: " . $e->getMessage());
            jsonResponse(['error' => true, 'message' => 'Erro ao salvar artigo no banco de dados. Verifique se o slug já está em uso.'], 500);
        }
    }

    // Sincronizar cache JSON e seed JSON
    if ($savedId > 0 && $id > 0) {
        foreach ($all as &$p) {
            if ((int)($p['id'] ?? 0) === $id) {
                $p['slug'] = $slug;
                $p['title'] = $title;
                $p['category'] = $category;
                $p['excerpt'] = $excerpt;
                $p['content'] = $content;
                $p['author'] = $author;
                $p['read_time_minutes'] = $readTime;
                $p['cover_image'] = $coverImage;
                $p['tags'] = $tags;
                $p['is_published'] = $isPublished;
                $p['show_in_pcd'] = $showInPcd;
                if ($finalCreatedAt !== null) {
                    $p['created_at'] = $finalCreatedAt;
                }
                if ($viewsCount !== null) {
                    $p['views_count'] = $viewsCount;
                }
                break;
            }
        }
        unset($p);
    } else {
        if ($savedId <= 0) {
            $savedId = !empty($all) ? max(array_column($all, 'id')) + 1 : 1;
        }
        $newPost = [
            'id' => $savedId,
            'slug' => $slug,
            'title' => $title,
            'category' => $category,
            'excerpt' => $excerpt,
            'content' => $content,
            'author' => $author,
            'read_time_minutes' => $readTime,
            'cover_image' => $coverImage,
            'tags' => $tags,
            'views_count' => $viewsCount !== null ? $viewsCount : 0,
            'is_published' => $isPublished,
            'show_in_pcd' => $showInPcd,
            'created_at' => $finalCreatedAt ?: date('Y-m-d H:i:s')
        ];
        array_unshift($all, $newPost);
    }
    syncBlogJsonStores($cacheFile, $seedFile, $all);

    jsonResponse([
        'success' => true,
        'message' => $id > 0 ? 'Artigo atualizado com sucesso!' : 'Novo artigo salvo com sucesso!',
        'id' => $savedId,
        'slug' => $slug,
        'redirect_registered' => ($id > 0 && $oldSlug !== '' && $oldSlug !== $slug)
    ]);
}

// =============================================================
// 3.05. CONTROLE DIRETO DE CLIQUES / VIEWS (Admin Apenas)
// =============================================================
if ($action === 'update_views') {
    if ($method !== 'POST') {
        jsonResponse(['error' => true, 'message' => 'Método inválido.'], 405);
    }
    $auth = requireAdminPermission('blog', 'create_edit');

    $raw = file_get_contents('php://input');
    $data = json_decode($raw, true);
    if (!is_array($data)) $data = $_POST;

    $id = isset($data['id']) ? (int)$data['id'] : 0;
    if ($id <= 0) {
        jsonResponse(['error' => true, 'message' => 'ID do artigo inválido.'], 400);
    }

    $viewsCount = isset($data['views_count']) ? max(0, (int)$data['views_count']) : 0;

    // Atualizar no MySQL
    if ($pdo) {
        try {
            $stmt = $pdo->prepare("UPDATE `blog_posts` SET `views_count` = ? WHERE `id` = ?");
            $stmt->execute([$viewsCount, $id]);
        } catch (Throwable $e) {
            error_log("Erro ao atualizar cliques no MySQL: " . $e->getMessage());
        }
    }

    // Sincronizar cache JSON e seed JSON
    $all = loadBlogFromCache($cacheFile, $seedFile);
    $found = false;
    foreach ($all as &$p) {
        if (($p['id'] ?? 0) === $id) {
            $p['views_count'] = $viewsCount;
            $found = true;
            break;
        }
    }
    unset($p);

    if ($found) {
        saveBlogToCache($cacheFile, $all);
        saveBlogToCache($seedFile, $all);
    }

    jsonResponse([
        'success' => true,
        'id' => $id,
        'views_count' => $viewsCount,
        'message' => "Contagem de cliques atualizada com sucesso para {$viewsCount}!"
    ]);
}

// =============================================================
// 3.1. CONTROLE E REAGENDAMENTO RÁPIDO (Admin Apenas)
// =============================================================
if ($action === 'quick_schedule') {
    if ($method !== 'POST') {
        jsonResponse(['error' => true, 'message' => 'Método inválido.'], 405);
    }

    $auth = requireAdminPermission('blog', 'create_edit');

    $raw = file_get_contents('php://input');
    $data = json_decode($raw, true);
    if (!is_array($data)) $data = $_POST;

    $id = (int)($data['id'] ?? 0);
    $newDate = trim($data['created_at'] ?? '');
    $publishNow = !empty($data['publish_now']);

    if ($id <= 0) {
        jsonResponse(['error' => true, 'message' => 'ID do artigo inválido.'], 400);
    }

    if ($publishNow) {
        $finalDate = date('Y-m-d H:i:s');
    } else {
        $ts = strtotime($newDate);
        if ($ts === false) {
            jsonResponse(['error' => true, 'message' => 'Data/hora informada é inválida.'], 400);
        }
        $finalDate = date('Y-m-d H:i:s', $ts);
    }

    if ($pdo) {
        try {
            $stmt = $pdo->prepare("UPDATE `blog_posts` SET `created_at` = ?, `is_published` = 1 WHERE `id` = ?");
            $stmt->execute([$finalDate, $id]);
        } catch (Throwable $e) {
            error_log("Erro no quick_schedule MySQL: " . $e->getMessage());
        }
    }

    $all = loadBlogFromCache($cacheFile, $seedFile);
    foreach ($all as &$p) {
        if ((int)($p['id'] ?? 0) === $id) {
            $p['created_at'] = $finalDate;
            $p['is_published'] = 1;
            break;
        }
    }
    unset($p);
    syncBlogJsonStores($cacheFile, $seedFile, $all);

    jsonResponse([
        'success' => true,
        'message' => $publishNow ? 'Artigo publicado imediatamente com sucesso!' : 'Data de agendamento alterada com sucesso!',
        'created_at' => $finalDate
    ]);
}

// =============================================================
// 4. ALTERAR STATUS (Ativo / Pausado) (Admin Apenas)
// =============================================================
if ($action === 'toggle') {
    if ($method !== 'POST') {
        jsonResponse(['error' => true, 'message' => 'Método inválido.'], 405);
    }

    $auth = requireAdminPermission('blog', 'create_edit');

    $raw = file_get_contents('php://input');
    $data = json_decode($raw, true);
    if (!is_array($data)) $data = $_POST;

    $id = (int)($data['id'] ?? 0);
    if ($id <= 0) {
        jsonResponse(['error' => true, 'message' => 'ID de artigo inválido.'], 400);
    }

    $newStatus = 1;

    if ($pdo) {
        try {
            $stmt = $pdo->prepare("SELECT `is_published` FROM `blog_posts` WHERE `id` = ? LIMIT 1");
            $stmt->execute([$id]);
            $current = $stmt->fetchColumn();
            $newStatus = $current ? 0 : 1;

            $upd = $pdo->prepare("UPDATE `blog_posts` SET `is_published` = ? WHERE `id` = ?");
            $upd->execute([$newStatus, $id]);
        } catch (Throwable $e) {
            error_log("Erro no toggle MySQL de blog: " . $e->getMessage());
        }
    }

    $all = loadBlogFromCache($cacheFile, $seedFile);
    foreach ($all as &$p) {
        if ((int)($p['id'] ?? 0) === $id) {
            $newStatus = !empty($p['is_published']) ? 0 : 1;
            $p['is_published'] = $newStatus;
            break;
        }
    }
    unset($p);
    syncBlogJsonStores($cacheFile, $seedFile, $all);

    jsonResponse([
        'success' => true,
        'is_published' => $newStatus,
        'message' => $newStatus === 1 ? 'Artigo publicado com sucesso!' : 'Artigo movido para rascunho.'
    ]);
}

// =============================================================
// 5. EXCLUIR ARTIGO (Admin Apenas)
// =============================================================
if ($action === 'delete') {
    if ($method !== 'POST') {
        jsonResponse(['error' => true, 'message' => 'Método inválido.'], 405);
    }

    $auth = requireAdminPermission('blog', 'delete');

    $raw = file_get_contents('php://input');
    $data = json_decode($raw, true);
    if (!is_array($data)) $data = $_POST;

    $id = (int)($data['id'] ?? 0);
    if ($id <= 0) {
        jsonResponse(['error' => true, 'message' => 'ID de artigo inválido.'], 400);
    }

    if ($pdo) {
        try {
            $stmt = $pdo->prepare("DELETE FROM `blog_posts` WHERE `id` = ?");
            $stmt->execute([$id]);
            $pdo->prepare("DELETE FROM `blog_slug_history` WHERE `post_id` = ?")->execute([$id]);
        } catch (Throwable $e) {
            error_log("Erro no delete MySQL de blog: " . $e->getMessage());
        }
    }

    $all = loadBlogFromCache($cacheFile, $seedFile);
    $all = array_filter($all, function($p) use ($id) {
        return (int)($p['id'] ?? 0) !== $id;
    });
    syncBlogJsonStores($cacheFile, $seedFile, array_values($all));

    jsonResponse(['success' => true, 'message' => 'Artigo excluído permanentemente.']);
}

// =============================================================
// 6. EXPORTAR LISTA DE ARTIGOS (CSV - Admin Apenas)
// =============================================================

// ==========================================
// EXPORTAR LISTA DO BLOG EM TXT (CONTROLE INTERNO)
// ==========================================
if ($action === 'export_txt') {
    $auth = requireAdminPermission('blog', 'export');

    $posts = [];
    if ($pdo) {
        try {
            $stmt = $pdo->query("SELECT * FROM `blog_posts` ORDER BY `created_at` ASC");
            $posts = $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (Throwable $e) {
            $posts = [];
        }
    }
    if (empty($posts)) {
        $posts = loadBlogFromCache($cacheFile, $seedFile);
        usort($posts, function($a, $b) {
            return strcmp($a['created_at'] ?? '', $b['created_at'] ?? '');
        });
    }

    $filename = 'artigos_blog_controle_interno_' . date('Y-m-d') . '.txt';
    header('Content-Type: text/plain; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Pragma: no-cache');
    header('Expires: 0');

    $sep = str_repeat('=', 80) . "\r\n";
    $subSep = str_repeat('-', 80) . "\r\n";

    echo $sep;
    echo "PORTAL VOCÊ PODE TUDO (vocepodetudo.com)\r\n";
    echo "CONTROLE INTERNO EDITORIAL — LISTA COMPLETA DE ARTIGOS DO BLOG\r\n";
    echo $sep;
    echo "Data de Emissão: " . date('d/m/Y H:i:s') . "\r\n";
    echo "Total de Artigos Listados: " . count($posts) . " item(ns)\r\n";
    echo "Finalidade: Gestão editorial, planejamento de pautas, agendamentos e arquivo offline.\r\n";
    echo $sep . "\r\n";

    $now = date('Y-m-d H:i:s');
    $index = 1;
    foreach ($posts as $p) {
        $numStr = str_pad($index++, 3, '0', STR_PAD_LEFT);
        $isPub = (int)($p['is_published'] ?? 1) === 1;
        $createdAt = $p['created_at'] ?? '';
        $statusStr = 'Rascunho / Pausado';
        if ($isPub) {
            $statusStr = ($createdAt > $now) ? 'Agendado Futuro' : 'No Ar (Publicado)';
        }

        $fullUrl = 'https://vocepodetudo.com/artigo/' . urlencode((string)($p['slug'] ?? $p['id'] ?? ''));
        $excerpt = preg_replace('/\s+/', ' ', trim(strip_tags((string)($p['excerpt'] ?? ''))));

        echo "[$numStr] " . ($p['title'] ?? 'Sem Título') . "\r\n";
        echo $subSep;
        echo "• ID do Sistema: " . ($p['id'] ?? '') . "\r\n";
        echo "• Categoria: " . ($p['category'] ?? 'Geral') . "\r\n";
        echo "• Status Editorial: $statusStr\r\n";
        echo "• Data / Agendamento: $createdAt\r\n";
        echo "• Tempo de Leitura: " . ($p['read_time_minutes'] ?? 5) . " min | Leituras: " . ($p['views_count'] ?? 0) . "\r\n";
        echo "• Autor: " . ($p['author'] ?? 'Equipe Você Pode Tudo') . "\r\n";
        echo "• Palavras-Chave / Tags: " . ($p['tags'] ?? 'Geral') . "\r\n";
        echo "• Link Oficial: $fullUrl\r\n";
        if (!empty($excerpt)) {
            echo "• Resumo da Pauta:\r\n  $excerpt\r\n";
        }
        echo $subSep . "\r\n";
    }

    echo $sep;
    echo "FIM DO RELATÓRIO EDITORIAL DE CONTROLE INTERNO — VOCÊ PODE TUDO\r\n";
    echo $sep;
    exit;
}

if ($action === 'export_csv') {
    $auth = requireAdminPermission('blog', 'export');

    // Verificação estrita de privilégio: apenas Administrador Pleno (role === 'admin')
    $role = $auth['role'] ?? '';
    if ($role !== 'admin') {
        jsonResponse([
            'error' => true,
            'message' => 'Acesso negado. A exportação da lista de artigos é exclusiva para o administrador.'
        ], 403);
    }

    $posts = [];
    if ($pdo) {
        try {
            $stmt = $pdo->query("SELECT * FROM `blog_posts` ORDER BY `created_at` ASC");
            $posts = $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (Throwable $e) {
            $posts = [];
        }
    }
    if (empty($posts)) {
        $posts = loadBlogFromCache($cacheFile, $seedFile);
        usort($posts, function($a, $b) {
            return strcmp($a['created_at'] ?? '', $b['created_at'] ?? '');
        });
    }

    $filename = 'artigos_blog_vocepodetudo_' . date('Y-m-d') . '.csv';
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Pragma: no-cache');
    header('Expires: 0');

    $output = fopen('php://output', 'w');
    // Escrever BOM UTF-8 para compatibilidade nativa perfeita com Excel
    fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));

    $delimiter = ';';
    $headers = [
        'ID',
        'Título',
        'Slug',
        'Categoria',
        'Data / Agendamento',
        'Status',
        'Tempo de Leitura (min)',
        'Visualizações',
        'Autor',
        'Tags',
        'Resumo',
        'URL Completa'
    ];
    fputcsv($output, $headers, $delimiter);

    $now = date('Y-m-d H:i:s');
    foreach ($posts as $p) {
        $isPub = (int)($p['is_published'] ?? 1) === 1;
        $createdAt = $p['created_at'] ?? '';
        $statusStr = 'Rascunho / Pausado';
        if ($isPub) {
            $statusStr = ($createdAt > $now) ? 'Agendado Futuro' : 'No Ar (Publicado)';
        }

        $row = [
            $p['id'] ?? '',
            $p['title'] ?? '',
            $p['slug'] ?? '',
            $p['category'] ?? '',
            $createdAt,
            $statusStr,
            $p['read_time_minutes'] ?? 5,
            $p['views_count'] ?? 0,
            $p['author'] ?? 'Equipe Você Pode Tudo',
            $p['tags'] ?? '',
            preg_replace('/\s+/', ' ', trim(strip_tags((string)($p['excerpt'] ?? '')))),
            'https://vocepodetudo.com/artigo/' . urlencode((string)($p['slug'] ?? $p['id'] ?? ''))
        ];
        fputcsv($output, array_map('sanitizeCsvField', $row), $delimiter);
    }

    fclose($output);
    exit;
}

// =============================================================
// 7. AÇÕES EM LOTE (Bulk Actions - Admin Apenas)
// =============================================================
if ($action === 'bulk_action') {
    if ($method !== 'POST') {
        jsonResponse(['error' => true, 'message' => 'Método inválido.'], 405);
    }
    $auth = requireAdminPermission('blog', 'create_edit');
    $role = $auth['role'] ?? '';
    if ($role !== 'admin') {
        jsonResponse(['error' => true, 'message' => 'Acesso negado. Ações em lote são exclusivas do administrador.'], 403);
    }

    $raw = file_get_contents('php://input');
    $data = json_decode($raw, true);
    if (!is_array($data)) $data = $_POST;

    $actionType = trim((string)($data['action_type'] ?? ''));
    $ids = array_map('intval', (array)($data['ids'] ?? []));
    $ids = array_values(array_filter($ids, function($v) { return $v > 0; }));

    if (empty($ids)) {
        jsonResponse(['error' => true, 'message' => 'Nenhum artigo selecionado para operação em lote.'], 400);
    }

    $all = loadBlogFromCache($cacheFile, $seedFile);
    $affected = 0;
    $now = date('Y-m-d H:i:s');

    if ($actionType === 'delete') {
        if ($pdo) {
            $inQuery = implode(',', array_fill(0, count($ids), '?'));
            try {
                $stmt = $pdo->prepare("DELETE FROM `blog_posts` WHERE `id` IN ($inQuery)");
                $stmt->execute(array_values($ids));
            } catch (Throwable $e) {}
        }
        $all = array_filter($all, function($p) use ($ids, &$affected) {
            if (in_array((int)($p['id'] ?? 0), $ids, true)) {
                $affected++;
                return false;
            }
            return true;
        });
        saveBlogToCache($cacheFile, array_values($all));
        saveBlogToCache($seedFile, array_values($all));
        jsonResponse(['success' => true, 'affected' => $affected, 'message' => "{$affected} artigos excluídos permanentemente."]);
    }

    if ($actionType === 'publish_now') {
        foreach ($all as &$p) {
            if (in_array((int)($p['id'] ?? 0), $ids, true)) {
                $p['is_published'] = 1;
                $p['created_at'] = $now;
                $affected++;
                if ($pdo) {
                    try {
                        $stmt = $pdo->prepare("UPDATE `blog_posts` SET `is_published` = 1, `created_at` = ? WHERE `id` = ?");
                        $stmt->execute([$now, (int)$p['id']]);
                    } catch (Throwable $e) {}
                }
            }
        }
        unset($p);
        saveBlogToCache($cacheFile, $all);
        saveBlogToCache($seedFile, $all);
        jsonResponse(['success' => true, 'affected' => $affected, 'message' => "{$affected} artigos publicados imediatamente!"]);
    }

    if ($actionType === 'to_draft') {
        foreach ($all as &$p) {
            if (in_array((int)($p['id'] ?? 0), $ids, true)) {
                $p['is_published'] = 0;
                $affected++;
                if ($pdo) {
                    try {
                        $stmt = $pdo->prepare("UPDATE `blog_posts` SET `is_published` = 0 WHERE `id` = ?");
                        $stmt->execute([(int)$p['id']]);
                    } catch (Throwable $e) {}
                }
            }
        }
        unset($p);
        saveBlogToCache($cacheFile, $all);
        saveBlogToCache($seedFile, $all);
        jsonResponse(['success' => true, 'affected' => $affected, 'message' => "{$affected} artigos movidos para rascunho."]);
    }

    if ($actionType === 'reschedule_days') {
        $days = (int)($data['days'] ?? 7);
        foreach ($all as &$p) {
            if (in_array((int)($p['id'] ?? 0), $ids, true)) {
                $currentTs = !empty($p['created_at']) ? strtotime($p['created_at']) : time();
                $newTs = $currentTs + ($days * 86400);
                $newDate = date('Y-m-d H:i:s', $newTs);
                $p['created_at'] = $newDate;
                $affected++;
                if ($pdo) {
                    try {
                        $stmt = $pdo->prepare("UPDATE `blog_posts` SET `created_at` = ? WHERE `id` = ?");
                        $stmt->execute([$newDate, (int)$p['id']]);
                    } catch (Throwable $e) {}
                }
            }
        }
        unset($p);
        saveBlogToCache($cacheFile, $all);
        saveBlogToCache($seedFile, $all);
        $signal = $days >= 0 ? "+{$days}" : "{$days}";
        jsonResponse(['success' => true, 'affected' => $affected, 'message' => "{$affected} artigos reagendados ({$signal} dias)!"]);
    }

    if ($actionType === 'reset_views') {
        if ($pdo) {
            $inQuery = implode(',', array_fill(0, count($ids), '?'));
            try {
                $stmt = $pdo->prepare("UPDATE `blog_posts` SET `views_count` = 0 WHERE `id` IN ($inQuery)");
                $stmt->execute(array_values($ids));
            } catch (Throwable $e) {}
        }
        foreach ($all as &$p) {
            if (in_array((int)($p['id'] ?? 0), $ids, true)) {
                $p['views_count'] = 0;
                $affected++;
            }
        }
        unset($p);
        saveBlogToCache($cacheFile, $all);
        saveBlogToCache($seedFile, $all);
        jsonResponse(['success' => true, 'affected' => $affected, 'message' => "Contagem de cliques zerada para {$affected} artigos!"]);
    }

    if ($actionType === 'set_views') {
        $newViews = max(0, (int)($data['views_count'] ?? 0));
        if ($pdo) {
            $inQuery = implode(',', array_fill(0, count($ids), '?'));
            try {
                $stmt = $pdo->prepare("UPDATE `blog_posts` SET `views_count` = ? WHERE `id` IN ($inQuery)");
                $stmt->execute(array_merge([$newViews], array_values($ids)));
            } catch (Throwable $e) {}
        }
        foreach ($all as &$p) {
            if (in_array((int)($p['id'] ?? 0), $ids, true)) {
                $p['views_count'] = $newViews;
                $affected++;
            }
        }
        unset($p);
        saveBlogToCache($cacheFile, $all);
        saveBlogToCache($seedFile, $all);
        jsonResponse(['success' => true, 'affected' => $affected, 'message' => "Cliques atualizados para {$newViews} em {$affected} artigos!"]);
    }

    jsonResponse(['error' => true, 'message' => 'Tipo de ação em lote não reconhecida.'], 400);
}

// =============================================================
// 8. IMPORTAR ARTIGOS EM LOTE (JSON/CSV Processado - Admin Apenas)
// =============================================================
if ($action === 'import_batch') {
    if ($method !== 'POST') {
        jsonResponse(['error' => true, 'message' => 'Método inválido.'], 405);
    }
    $auth = requireAdminPermission('blog', 'create_edit');
    $role = $auth['role'] ?? '';
    if ($role !== 'admin') {
        jsonResponse(['error' => true, 'message' => 'Acesso negado. Importação é exclusiva do administrador.'], 403);
    }

    $raw = file_get_contents('php://input');
    $data = json_decode($raw, true);
    if (!is_array($data) || empty($data['posts'])) {
        jsonResponse(['error' => true, 'message' => 'Lista de artigos inválida ou vazia.'], 400);
    }

    $incoming = (array)$data['posts'];
    $all = loadBlogFromCache($cacheFile, $seedFile);
    
    // Obter maior ID atual e slugs existentes
    $maxId = 0;
    $existingSlugs = [];
    foreach ($all as $p) {
        $pid = (int)($p['id'] ?? 0);
        if ($pid > $maxId) $maxId = $pid;
        if (!empty($p['slug'])) $existingSlugs[$p['slug']] = true;
    }

    $imported = 0;
    foreach ($incoming as $item) {
        $title = trim((string)($item['title'] ?? ''));
        if (empty($title)) continue;

        $baseSlug = !empty($item['slug']) ? generateSlug((string)$item['slug']) : generateSlug($title);
        $slug = $baseSlug;
        $counter = 1;
        while (isset($existingSlugs[$slug])) {
            $slug = "{$baseSlug}-{$counter}";
            $counter++;
        }
        $existingSlugs[$slug] = true;

        $maxId++;
        $newPost = [
            'id' => $maxId,
            'slug' => $slug,
            'title' => $title,
            'category' => !empty($item['category']) ? trim((string)$item['category']) : 'carreira',
            'excerpt' => trim((string)($item['excerpt'] ?? '')),
            'content' => !empty($item['content']) ? (string)$item['content'] : '<p>' . htmlspecialchars($item['excerpt'] ?? $title) . '</p>',
            'author' => !empty($item['author']) ? trim((string)$item['author']) : 'Equipe Você Pode Tudo',
            'read_time_minutes' => max(1, (int)($item['read_time_minutes'] ?? $item['read_time'] ?? 5)),
            'cover_image' => !empty($item['cover_image']) ? trim((string)$item['cover_image']) : null,
            'tags' => !empty($item['tags']) ? trim((string)$item['tags']) : 'Carreira, Emprego',
            'views_count' => 0,
            'is_published' => isset($item['is_published']) ? (int)$item['is_published'] : 1,
            'created_at' => !empty($item['created_at']) ? trim((string)$item['created_at']) : date('Y-m-d H:i:s')
        ];

        if ($pdo) {
            try {
                $stmt = $pdo->prepare("
                    INSERT INTO `blog_posts` 
                    (`slug`, `title`, `category`, `excerpt`, `content`, `author`, `read_time_minutes`, `cover_image`, `tags`, `views_count`, `is_published`, `created_at`) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                ");
                $stmt->execute([
                    $newPost['slug'],
                    $newPost['title'],
                    $newPost['category'],
                    $newPost['excerpt'],
                    $newPost['content'],
                    $newPost['author'],
                    $newPost['read_time_minutes'],
                    $newPost['cover_image'],
                    $newPost['tags'],
                    0,
                    $newPost['is_published'],
                    $newPost['created_at']
                ]);
                $newPost['id'] = (int)$pdo->lastInsertId();
            } catch (Throwable $e) {}
        }

        $all[] = $newPost;
        $imported++;
    }

    saveBlogToCache($cacheFile, $all);
    saveBlogToCache($seedFile, $all);

    jsonResponse([
        'success' => true,
        'imported' => $imported,
        'total' => count($all),
        'message' => "Importação concluída com sucesso! {$imported} novos artigos cadastrados."
    ]);
}

// =============================================================
// 9. REGISTRO ASSÍNCRONO DE VISUALIZAÇÃO HUMANA (Beacon POST)
// =============================================================
if ($action === 'track_view') {
    $raw = file_get_contents('php://input');
    $data = json_decode($raw, true);
    $id = isset($data['id']) ? (int)$data['id'] : (int)($_GET['id'] ?? 0);
    if ($id <= 0) {
        jsonResponse(['success' => false, 'message' => 'ID inválido.'], 400);
    }

    $adminUser = function_exists('checkAdminSession') ? checkAdminSession() : null;
    $userAgent = strtolower($_SERVER['HTTP_USER_AGENT'] ?? '');
    $isBot = empty($userAgent) || (bool)preg_match('/(bot|crawl|spider|slurp|facebookexternalhit|whatsapp|telegrambot|twitterbot|pinterest|google|bing|yahoo|duckduckgo|yandex|baidu|curl|wget|python|headless|lighthouse)/i', $userAgent);
    $viewCookie = $_COOKIE['vpt_viewed_articles'] ?? '';
    $viewedList = array_filter(explode(',', $viewCookie));
    $articleIdStr = (string)$id;

    if ($adminUser || $isBot || in_array($articleIdStr, $viewedList, true)) {
        jsonResponse(['success' => true, 'counted' => false]);
    }

    if ($pdo) {
        try {
            $stmt = $pdo->prepare("UPDATE `blog_posts` SET `views_count` = `views_count` + 1 WHERE `id` = ? AND `is_published` = 1 AND `created_at` <= NOW()");
            $stmt->execute([$id]);
        } catch (Throwable $e) {
            error_log("Erro track_view MySQL: " . $e->getMessage());
        }
    }

    $viewedList[] = $articleIdStr;
    if (count($viewedList) > 50) array_shift($viewedList);
    @setcookie('vpt_viewed_articles', implode(',', $viewedList), [
        'expires' => time() + 7200,
        'path' => '/',
        'secure' => true,
        'httponly' => true,
        'samesite' => 'Lax'
    ]);

    jsonResponse(['success' => true, 'counted' => true]);
}

// =============================================================
// 10. AUDITORIA DE INTEGRIDADE DE SLUGS & SEO (Admin Apenas)
// =============================================================
if ($action === 'audit_integrity') {
    $auth = requireAdminPermission('blog', 'view');
    $rows = [];
    if ($pdo) {
        try {
            $rows = $pdo->query("SELECT `id`, `slug`, `title`, `category`, `is_published`, `created_at` FROM `blog_posts` ORDER BY `id` ASC")->fetchAll(PDO::FETCH_ASSOC);
        } catch (Throwable $e) {}
    }
    if (empty($rows)) {
        $rows = loadBlogFromCache($cacheFile, $seedFile);
    }

    $slugCounts = [];
    $mismatches = [];
    foreach ($rows as $r) {
        $s = (string)($r['slug'] ?? '');
        $t = (string)($r['title'] ?? '');
        $slugCounts[$s] = ($slugCounts[$s] ?? 0) + 1;
        $coh = checkSlugTitleCoherence($s, $t);
        if (!$coh['coherent']) {
            $mismatches[] = [
                'id' => (int)($r['id'] ?? 0),
                'slug' => $s,
                'title' => $t,
                'ratio' => $coh['ratio']
            ];
        }
    }
    $duplicateSlugs = array_keys(array_filter($slugCounts, fn($c) => $c > 1));
    $historyCount = 0;
    if ($pdo) {
        try {
            $historyCount = (int)$pdo->query("SELECT COUNT(*) FROM `blog_slug_history`")->fetchColumn();
        } catch (Throwable $e) {}
    }

    jsonResponse([
        'success' => true,
        'total_articles' => count($rows),
        'duplicate_slugs' => $duplicateSlugs,
        'slug_mismatches' => $mismatches,
        'history_redirects_count' => $historyCount
    ]);
}

jsonResponse(['error' => true, 'message' => 'Ação não reconhecida.'], 404);
