<?php
/**
 * artigo.php - Página Oficial Própria do Artigo (SSR & SEO)
 * Portal Você Pode Tudo — vocepodetudo.com
 * 
 * Renderização completa Server-Side para leitores e motores de busca (Googlebot),
 * com Metadados Open Graph ricos, Schema.org Article/NewsArticle, BreadcrumbList,
 * barra de progresso de leitura, narração de texto por voz (TTS), CTAs inteligentes
 * e compartilhamento social otimizado para WhatsApp.
 */

declare(strict_types=1);

// 1. Obter e sanitizar o slug requisitado
$rawSlug = trim((string)($_GET['slug'] ?? $_GET['artigo'] ?? $_GET['p'] ?? ''));
if (empty($rawSlug)) {
    // Tentar extrair do REQUEST_URI caso venha por rewrite direto
    $uriPath = parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH) ?: '';
    if (preg_match('#^/(?:artigo|blog)/([a-zA-Z0-9_-]+)#i', $uriPath, $m)) {
        $rawSlug = $m[1];
    }
}

$slug = preg_replace('/[^a-zA-Z0-9_-]/', '', $rawSlug);

// Mapeamento de fallback para slugs legados corrigidos (301 permanente mesmo sem MySQL)
$legacySlugRedirects = [
    'soft-skills-vs-hard-skills-mercado-de-trabalho' => 'soft-skills-12-habilidades-comportamentais-mais-valorizadas',
    'transicao-de-carreira-tecnologia-gratuita' => 'os-10-melhores-cursos-gratuitos-com-certificado-oficial-2026',
];

function redirectPermanentToSlug(string $targetSlug): void {
    $location = 'https://vocepodetudo.com/artigo/' . urlencode($targetSlug);
    header('Location: ' . $location, true, 301);
    header('Cache-Control: public, max-age=3600');
    exit;
}

// 2. Carregar o artigo do Banco de Dados MySQL ou Cache/Seed JSON
require_once __DIR__ . '/api/config.php';
require_once __DIR__ . '/api/author_profiles.php';

// Verificar se a requisição possui sessão/token válido de administrador
$adminUser = function_exists('checkAdminSession') ? checkAdminSession() : null;
$isAdmin = ($adminUser !== null);

$cacheFile = __DIR__ . '/api/cache_blog.json';
$seedFile  = __DIR__ . '/api/seed_blog.json';

$post = null;
$allPosts = [];
$isPreview = false;

// Tentar buscar no MySQL se disponível (busca estrita por slug — evita coerção numérica tipo '10-foo' -> id=10)
$pdo = function_exists('tryGetDBConnection') ? tryGetDBConnection() : null;
if ($pdo && !empty($slug)) {
    try {
        // 2.1 Busca estrita por slug exato
        $stmt = $pdo->prepare("SELECT * FROM `blog_posts` WHERE `slug` = :slug AND `is_published` = 1 LIMIT 1");
        $stmt->execute([':slug' => $slug]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($row) {
            $postScheduled = !empty($row['created_at']) && (strtotime($row['created_at']) > time());
            if ($postScheduled) {
                if ($isAdmin) {
                    $post = $row;
                    $isPreview = true;
                }
            } else {
                $post = $row;
            }
        } else {
            // 2.2 Verificar histórico de slugs alterados (Redirecionamento 301)
            try {
                $histStmt = $pdo->prepare("
                    SELECT bp.`slug`, bp.`created_at`
                    FROM `blog_slug_history` h
                    INNER JOIN `blog_posts` bp ON bp.`id` = h.`post_id`
                    WHERE h.`old_slug` = :old_slug AND bp.`is_published` = 1
                    LIMIT 1
                ");
                $histStmt->execute([':old_slug' => $slug]);
                $histRow = $histStmt->fetch(PDO::FETCH_ASSOC);
                if ($histRow && !empty($histRow['slug']) && $histRow['slug'] !== $slug) {
                    $histScheduled = !empty($histRow['created_at']) && (strtotime($histRow['created_at']) > time());
                    if (!$histScheduled) {
                        redirectPermanentToSlug((string)$histRow['slug']);
                    }
                }
            } catch (Throwable $eHist) {
                // Tabela blog_slug_history ainda pode não existir antes da primeira execução da API
            }

            // 2.3 Redirecionamento legado conhecido (caso histórico ainda não tenha sido semeado no DB)
            if (isset($legacySlugRedirects[$slug])) {
                $targetSlug = $legacySlugRedirects[$slug];
                $tStmt = $pdo->prepare("SELECT `slug`, `created_at` FROM `blog_posts` WHERE `slug` = :slug AND `is_published` = 1 LIMIT 1");
                $tStmt->execute([':slug' => $targetSlug]);
                $tRow = $tStmt->fetch(PDO::FETCH_ASSOC);
                if ($tRow && !empty($tRow['created_at']) && strtotime($tRow['created_at']) <= time()) {
                    redirectPermanentToSlug((string)$tRow['slug']);
                }
            }

            // 2.4 Acesso por ID estritamente numérico (/artigo/6): redirecionar 301 para slug canônico
            if (ctype_digit($slug)) {
                $idStmt = $pdo->prepare("SELECT * FROM `blog_posts` WHERE `id` = :id AND `is_published` = 1 LIMIT 1");
                $idStmt->execute([':id' => (int)$slug]);
                $idRow = $idStmt->fetch(PDO::FETCH_ASSOC);
                if ($idRow && !empty($idRow['slug'])) {
                    $idScheduled = !empty($idRow['created_at']) && (strtotime($idRow['created_at']) > time());
                    if (!$idScheduled) {
                        redirectPermanentToSlug((string)$idRow['slug']);
                    } elseif ($isAdmin) {
                        $post = $idRow;
                        $isPreview = true;
                    }
                }
            }
        }
    } catch (Throwable $e) {
        error_log("Erro ao consultar artigo no MySQL: " . $e->getMessage());
    }
}

// Carregar Cache/Seed JSON para artigos relacionados e fallback quando MySQL estiver indisponível
if (file_exists($cacheFile)) {
    $content = @file_get_contents($cacheFile);
    if ($content) $allPosts = json_decode($content, true) ?: [];
}
if (empty($allPosts) && file_exists($seedFile)) {
    $content = @file_get_contents($seedFile);
    if ($content) $allPosts = json_decode($content, true) ?: [];
}

if (!$post && !empty($slug) && !empty($allPosts)) {
    $nowTs = time();
    // Fallback estrito por slug
    foreach ($allPosts as $p) {
        if (($p['slug'] ?? '') !== $slug) continue;
        if ((int)($p['is_published'] ?? 1) !== 1) continue;

        $pScheduled = !empty($p['created_at']) && (strtotime($p['created_at']) > $nowTs);
        if ($pScheduled) {
            if ($isAdmin) {
                $post = $p;
                $isPreview = true;
                break;
            }
            continue;
        }
        $post = $p;
        break;
    }

    // Fallback de redirecionamento legado conhecido no JSON
    if (!$post && isset($legacySlugRedirects[$slug])) {
        $targetSlug = $legacySlugRedirects[$slug];
        foreach ($allPosts as $p) {
            if (($p['slug'] ?? '') === $targetSlug && (int)($p['is_published'] ?? 1) === 1) {
                $pScheduled = !empty($p['created_at']) && (strtotime($p['created_at']) > $nowTs);
                if (!$pScheduled) {
                    redirectPermanentToSlug($targetSlug);
                }
            }
        }
    }

    // Fallback estritamente numérico por ID no JSON -> 301 para slug canônico
    if (!$post && ctype_digit($slug)) {
        foreach ($allPosts as $p) {
            if ((string)($p['id'] ?? '') !== $slug) continue;
            if ((int)($p['is_published'] ?? 1) !== 1) continue;
            $pScheduled = !empty($p['created_at']) && (strtotime($p['created_at']) > $nowTs);
            if (!$pScheduled && !empty($p['slug'])) {
                redirectPermanentToSlug((string)$p['slug']);
            } elseif ($pScheduled && $isAdmin) {
                $post = $p;
                $isPreview = true;
                break;
            }
        }
    }
}

// Caso o artigo não exista ou ainda não tenha sido publicado: Exibir página 404 amigável
if (!$post) {
    http_response_code(404);
    // Garantir que a resposta 404 nunca seja armazenada em cache por navegadores ou proxies,
    // assegurando que assim que o artigo atingir o horário de publicação ele fique imediatamente disponível.
    header('Cache-Control: no-cache, no-store, must-revalidate, max-age=0');
    header('Pragma: no-cache');
    header('Expires: 0');
    header('X-Robots-Tag: noindex, nofollow');

    $pageTitle = "Artigo Não Encontrado — Você Pode Tudo";
    $metaDescription = "O artigo que você procura não está mais disponível ou mudou de endereço. Confira os artigos mais recentes do Blog Você Pode Tudo.";
    ?>
    <!DOCTYPE html>
    <html lang="pt-BR">
    <head>
      <meta charset="UTF-8">
      <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
      <title><?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?></title>
      <meta name="robots" content="noindex, follow">
  <!-- Tailwind CSS Pré-compilado (Performance Máxima) -->
  <link rel="stylesheet" href="/src/tailwind.css?v=5.63.0">
      <script defer src="https://unpkg.com/lucide@0.344.0/dist/umd/lucide.min.js" integrity="sha384-tTkFttkBclaU1cloKwOi9xk3pbao3VZxTjLNBt8iFABWDBQibbAbWpVmO28zMuxq" crossorigin="anonymous" referrerpolicy="no-referrer"></script>
      <link rel="stylesheet" href="/src/style.min.css?v=5.74.0">
    </head>
    <body class="bg-slate-50 text-slate-800 min-h-screen flex flex-col justify-between antialiased">
  <a href="#main-content" class="sr-only focus:not-sr-only focus:fixed focus:top-2 focus:left-2 focus:z-50 focus:px-4 focus:py-2 focus:bg-[#ffcc29] focus:text-slate-950 focus:font-black focus:rounded-xl focus:shadow-2xl focus:outline-none focus:ring-4 focus:ring-blue-600">Ir para o conteúdo principal</a>
      <header class="bg-white border-b border-slate-200 py-4 px-6 shadow-xs">
        <div class="max-w-7xl mx-auto flex items-center justify-between">
          <a href="/" class="flex items-center gap-2.5 group">
            <img src="/assets/logo-icon.png" alt="Logo Oficial Você Pode Tudo" width="36" height="36" class="h-8 sm:h-9 w-auto object-contain">
            <span class="text-base font-black tracking-tight text-slate-900">
              Você<span class="text-[#009639]">Pode</span><span class="text-[#ffcc29]">Tudo</span>
            </span>
          </a>
          <a href="/blog" class="text-xs font-bold text-emerald-700 hover:text-emerald-800 flex items-center gap-1.5">
            <i data-lucide="book-open" class="w-4 h-4"></i>
            <span>Voltar ao Blog</span>
          </a>
        </div>
      </header>

      <main id="main-content" tabindex="-1" class="max-w-2xl mx-auto px-4 py-16 text-center flex-1 flex flex-col items-center justify-center">
        <div class="w-20 h-20 rounded-full bg-emerald-100 text-emerald-700 flex items-center justify-center mb-6 shadow-inner">
          <i data-lucide="file-question" class="w-10 h-10"></i>
        </div>
        <h1 class="text-3xl font-black text-slate-900 mb-3">Ops! Artigo não encontrado</h1>
        <p class="text-slate-600 text-sm max-w-md mx-auto mb-8 leading-relaxed">
          O conteúdo que você tentou acessar pode ter sido atualizado ou mudado de link. Mas temos dezenas de outros artigos práticos de carreira prontos para você.
        </p>
        <div class="flex flex-wrap items-center justify-center gap-3">
          <a href="/blog" class="px-6 py-3 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-sm shadow-md transition-colors flex items-center gap-2">
            <i data-lucide="compass" class="w-4 h-4"></i>
            <span>Explorar Todos os Artigos</span>
          </a>
          <a href="/" class="px-6 py-3 rounded-xl bg-white hover:bg-slate-100 text-slate-700 font-bold text-sm border border-slate-200 shadow-xs transition-colors flex items-center gap-2">
            <i data-lucide="home" class="w-4 h-4"></i>
            <span>Ir para o Início</span>
          </a>
        </div>
      </main>

      <footer class="bg-slate-900 text-slate-400 pt-6 pb-24 sm:pb-6 text-center text-xs">
        <p>© 2026 Você Pode Tudo. Todos os direitos reservados.</p>
      </footer>
      <script>
        document.addEventListener('DOMContentLoaded', () => {
          if (window.lucide) window.lucide.createIcons();
        });
      </script>
      <!-- VLibras Widget Oficial (Componente Único) -->
  <script defer src="/src/vlibras.js?v=5.64.0"></script>
</body>
    </html>
    <?php
    exit;
}

// 3. Mapeamento e Preparação dos Dados do Artigo
$title = (string)($post['title'] ?? 'Artigo Você Pode Tudo');
$excerpt = (string)($post['excerpt'] ?? 'Confira as melhores dicas de carreira, currículo e empregabilidade no portal Você Pode Tudo.');
$author = (string)($post['author'] ?? 'Equipe Editorial Você Pode Tudo');
$categoryKey = (string)($post['category'] ?? 'carreira');

// Mapeamento Oficial de Especialistas E-E-A-T + Perfis Dinâmicos do Admin
$expert = vptResolveArticleAuthor($pdo, $author, $categoryKey);
$displayAuthorName = !empty($author) && strpos($author, 'Equipe') === false ? $author : ($expert['name'] ?? 'Equipe Editorial Você Pode Tudo');

$schemaAuthor = [
    '@type' => 'Person',
    'name' => $expert['name'] ?? $displayAuthorName,
    'url' => 'https://vocepodetudo.com/politica-editorial',
];
if (!empty($expert['role'])) {
    $schemaAuthor['jobTitle'] = $expert['role'];
}
if (!empty($expert['avatar'])) {
    $schemaAuthor['image'] = $expert['avatar'];
}
if (!empty($expert['bio'])) {
    $schemaAuthor['description'] = $expert['bio'];
}
if (!empty($expert['linkedin'])) {
    $schemaAuthor['sameAs'] = [$expert['linkedin']];
}
$readTime = (int)($post['read_time_minutes'] ?? 5);
if ($readTime <= 0) $readTime = 5;
$viewsCount = max(0, (int)($post['views_count'] ?? 0));

// Normalização da Imagem de Capa (HD 1200x630 para página/Schema.org) e Miniatura Compacta (300x300 para WhatsApp/OG)
$rawCoverImage = !empty($post['cover_image']) ? trim((string)$post['cover_image']) : '';
$ogShareImage = 'https://vocepodetudo.com/assets/og-thumb.jpg?v=1';
if (!empty($rawCoverImage)) {
    if (preg_match('#^https?://#i', $rawCoverImage)) {
        $coverImage = $rawCoverImage;
        if (strpos($coverImage, 'images.unsplash.com') !== false) {
            $baseUnsplash = explode('?', $coverImage)[0];
            $coverImage = $baseUnsplash . '?w=1200&h=630&auto=format&fit=crop&q=85';
            // Miniatura quadrada 300x300 para preview compacto no WhatsApp
            $ogShareImage = $baseUnsplash . '?w=300&h=300&auto=format&fit=crop&q=80';
        }
    } else {
        $cleanPath = ltrim($rawCoverImage, './');
        $coverImage = 'https://vocepodetudo.com/' . $cleanPath;
    }
} else {
    // Imagem padrão de alta resolução para a página
    $coverImage = 'https://images.unsplash.com/photo-1522202176988-66273c2fd55f?w=1200&h=630&auto=format&fit=crop&q=85';
}

// Tipo MIME dinâmico para a tag og:image:type
$ogImageExt = strtolower(pathinfo(parse_url($ogShareImage, PHP_URL_PATH) ?? '', PATHINFO_EXTENSION));
$imageMimeType = ($ogImageExt === 'png') ? 'image/png' : (($ogImageExt === 'webp') ? 'image/webp' : 'image/jpeg');
$slugStr = (string)($post['slug'] ?? $slug);
$canonicalUrl = 'https://vocepodetudo.com/artigo/' . urlencode($slugStr);
function vptSanitizeArticleHtml(string $html): string {
    $clean = preg_replace('#<(script|iframe|object|embed|form|style)[^>]*>.*?</\1>#is', '', $html);
    $clean = preg_replace('#<(script|iframe|object|embed|form)[^>]*\/?>#is', '', (string)$clean);
    $clean = preg_replace('/\s+on[a-z]+\s*=\s*(?:"[^"]*"|\'[^\']*\'|[^\s>]+)/i', '', (string)$clean);
    $clean = preg_replace('/(href|src)\s*=\s*(["\'])\s*(?:javascript|vbscript|data:text\/html)[^"\']*\2/i', '$1=$2#$2', (string)$clean);
    return (string)$clean;
}

$contentHtml = (string)($post['content'] ?? '<p>' . htmlspecialchars($excerpt, ENT_QUOTES, 'UTF-8') . '</p>');
// Sanitizar qualquer quebra de linha escapada como texto literal (\r\n, \n) que possa ter ter vazado de dumps legados
$contentHtml = str_replace(["\\r\\n", "\\r", "\\n"], "\n", $contentHtml);
$contentHtml = vptSanitizeArticleHtml($contentHtml);

$isSponsored = !empty($post['is_sponsored'])
    || !empty($post['sponsored'])
    || in_array(mb_strtolower(trim((string)($post['category'] ?? '')), 'UTF-8'), ['patrocinado', 'publieditorial', 'publi'], true);

if ($isSponsored) {
    $contentHtml = preg_replace_callback('/<a\s+([^>]*href=["\']https?:\/\/[^"\']+["\'][^>]*)>/i', function ($m) {
        $attrs = $m[1];
        if (stripos($attrs, 'rel=') !== false) {
            return '<a ' . preg_replace('/rel=(["\'])([^"\']*)\1/i', 'rel=$1sponsored noopener noreferrer $2$1', $attrs) . '>';
        }
        return '<a ' . $attrs . ' rel="sponsored noopener noreferrer">';
    }, $contentHtml);
}




// Função para gerar o Sumário Clicável dos Principais Temas (Table of Contents Dinâmico)
function generateArticleTableOfContents(string &$contentHtml): string {
    $headingTag = 'h2';
    preg_match_all('/<h2([^>]*)>(.*?)<\/h2>/is', $contentHtml, $matches, PREG_SET_ORDER);
    if (count($matches) < 2) {
        $headingTag = 'h3';
        preg_match_all('/<h3([^>]*)>(.*?)<\/h3>/is', $contentHtml, $matches, PREG_SET_ORDER);
    }
    if (count($matches) < 2) return '';

    $tocItems = [];
    $index = 0;

    $pattern = '/<' . $headingTag . '([^>]*)>(.*?)<\/' . $headingTag . '>/is';
    $contentHtml = preg_replace_callback($pattern, function($m) use (&$tocItems, &$index, $headingTag) {
        $index++;
        $attributes = $m[1];
        $innerHtml = $m[2];
        $cleanText = trim(strip_tags($innerHtml));
        if (empty($cleanText)) {
            $cleanText = "Tópico {$index}";
        }

        // Determinar ID da âncora de navegação rápida
        if (preg_match('~id=["\']([^"\']+)["\']~i', $attributes, $idM)) {
            $anchorId = $idM[1];
        } else {
            $trans = @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $cleanText) ?: $cleanText;
            $slugPart = strtolower(preg_replace('/[^a-zA-Z0-9]+/', '-', $trans));
            $slugPart = trim($slugPart, '-');
            $anchorId = 'tema-' . $index . ($slugPart !== '' ? '-' . substr($slugPart, 0, 40) : '');
            $attributes .= ' id="' . htmlspecialchars($anchorId, ENT_QUOTES, 'UTF-8') . '"';
        }

        // Adicionar classe scroll-mt-24 para compensar a navbar fixa
        if (preg_match('~class=["\']([^"\']+)["\']~i', $attributes, $clsM)) {
            if (strpos($clsM[1], 'scroll-mt') === false) {
                $attributes = preg_replace('~class=["\']([^"\']+)["\']~i', 'class="$1 scroll-mt-24"', $attributes);
            }
        } else {
            $attributes .= ' class="scroll-mt-24"';
        }

        $tocItems[] = [
            'num' => $index,
            'id' => $anchorId,
            'title' => $cleanText
        ];

        return "<{$headingTag}{$attributes}>{$innerHtml}</{$headingTag}>";
    }, $contentHtml);

    if (empty($tocItems)) return '';

    $count = count($tocItems);
    $html = "\n      <!-- Sumário Clicável dos Principais Temas (Índice de Leitura Rápida) -->\n";
    $html .= "      <nav aria-label=\"Sumário dos temas do artigo\" id=\"article-toc\" class=\"my-8 p-5 sm:p-6 rounded-3xl bg-slate-50/95 border-2 border-emerald-500/30 shadow-xs transition-all print:hidden\">\n";
    $html .= "        <div class=\"flex items-center justify-between gap-3 mb-3 pb-3 border-b border-slate-200\">\n";
    $html .= "          <div class=\"flex items-center gap-2.5\">\n";
    $html .= "            <span class=\"w-8 h-8 rounded-xl bg-emerald-100 text-[#005e24] flex items-center justify-center flex-shrink-0 shadow-2xs\">\n";
    $html .= "              <i data-lucide=\"list-ordered\" class=\"w-4 h-4 text-[#009639]\"></i>\n";
    $html .= "            </span>\n";
    $html .= "            <div>\n";
    $html .= "              <h3 class=\"text-sm sm:text-base font-black text-slate-900 leading-tight\">Sumário dos Principais Temas</h3>\n";
    $html .= "              <span class=\"text-[10px] font-bold text-slate-500 uppercase tracking-wider\">{$count} seções para navegação rápida</span>\n";
    $html .= "            </div>\n";
    $html .= "          </div>\n";
    $html .= "          <button type=\"button\" id=\"toc-toggle-btn\" onclick=\"toggleArticleToc()\" class=\"px-2.5 py-1 rounded-lg text-xs font-bold text-slate-600 hover:bg-slate-200 transition-colors flex items-center gap-1 cursor-pointer\" aria-expanded=\"true\" title=\"Expandir ou recolher lista de temas\">\n";
    $html .= "            <span id=\"toc-toggle-text\">Ocultar</span>\n";
    $html .= "            <i data-lucide=\"chevron-up\" class=\"w-3.5 h-3.5 transition-transform duration-200\" id=\"toc-toggle-icon\"></i>\n";
    $html .= "          </button>\n";
    $html .= "        </div>\n";
    $html .= "        <ol id=\"toc-list\" class=\"space-y-1 text-xs text-slate-700 font-medium pl-0 list-none transition-all\">\n";

    foreach ($tocItems as $item) {
        $safeTitle = htmlspecialchars($item['title'], ENT_QUOTES, 'UTF-8');
        $safeId = htmlspecialchars($item['id'], ENT_QUOTES, 'UTF-8');
        $num = $item['num'];
        $html .= "          <li>\n";
        $html .= "            <a href=\"#{$safeId}\" class=\"toc-jump-link flex items-start gap-2.5 p-2 rounded-xl hover:bg-emerald-50/80 hover:text-[#005e24] transition-colors group\">\n";
        $html .= "              <span class=\"w-5 h-5 rounded-lg bg-emerald-100 text-emerald-800 font-black text-[10px] flex items-center justify-center flex-shrink-0 mt-0.5 group-hover:bg-[#009639] group-hover:text-white transition-colors\">{$num}</span>\n";
        $html .= "              <span class=\"leading-relaxed group-hover:underline font-semibold\">{$safeTitle}</span>\n";
        $html .= "            </a>\n";
        $html .= "          </li>\n";
    }

    $html .= "        </ol>\n";
    $html .= "      </nav>\n";

    return $html;
}

$tocHtml = generateArticleTableOfContents($contentHtml);

function extractGeoKeyPoints(string $html, int $limit = 4): array {
    $points = [];
    if (preg_match_all('/<h2[^>]*>(.*?)<\/h2>/is', $html, $matches)) {
        foreach ($matches[1] as $raw) {
            $clean = trim((string)preg_replace('/\s+/', ' ', html_entity_decode(strip_tags($raw), ENT_QUOTES | ENT_HTML5, 'UTF-8')));
            if ($clean === '' || mb_strlen($clean, 'UTF-8') < 6) continue;
            $points[] = $clean;
            if (count($points) >= $limit) break;
        }
    }
    return $points;
}

function extractGeoFaqPairs(string $html, int $limit = 4): array {
    $pairs = [];
    if (!preg_match_all('/<(h2|h3)[^>]*>(.*?)<\/\1>\s*(?:<[^>]+>\s*)*<p[^>]*>(.*?)<\/p>/is', $html, $matches, PREG_SET_ORDER)) {
        return [];
    }
    $seen = [];
    foreach ($matches as $m) {
        $q = trim((string)preg_replace('/\s+/', ' ', html_entity_decode(strip_tags($m[2]), ENT_QUOTES | ENT_HTML5, 'UTF-8')));
        $a = trim((string)preg_replace('/\s+/', ' ', html_entity_decode(strip_tags($m[3]), ENT_QUOTES | ENT_HTML5, 'UTF-8')));
        if ($q === '' || mb_strlen($a, 'UTF-8') < 40) continue;
        $isQuestion = (substr($q, -1) === '?') || (bool)preg_match('/^(como|o que|qual|quais|quando|por que|onde|vale a pena)\b/iu', $q);
        if (!$isQuestion) continue;
        $key = mb_strtolower($q, 'UTF-8');
        if (isset($seen[$key])) continue;
        $seen[$key] = true;
        if (mb_strlen($a, 'UTF-8') > 350) {
            $a = mb_substr($a, 0, 347, 'UTF-8') . '...';
        }
        $pairs[] = ['question' => $q, 'answer' => $a];
        if (count($pairs) >= $limit) break;
    }
    return count($pairs) >= 2 ? $pairs : [];
}

$geoKeyPoints = extractGeoKeyPoints($contentHtml, 4);
$geoFaqPairs = extractGeoFaqPairs($contentHtml, 4);

// Dicionário de Categorias Amigáveis e Cores (alinhado com 100% das categorias do banco)
$categoryMap = [
    'carreira'              => ['label' => 'Desenvolvimento Profissional', 'badgeBg' => 'bg-emerald-500', 'badgeText' => 'text-white',     'border' => 'border-emerald-500'],
    'primeiro_emprego'      => ['label' => 'Primeiro Emprego',         'badgeBg' => 'bg-emerald-600', 'badgeText' => 'text-white',     'border' => 'border-emerald-600'],
    'curriculo_linkedin'    => ['label' => 'Currículo & LinkedIn',     'badgeBg' => 'bg-blue-600',    'badgeText' => 'text-white',     'border' => 'border-blue-600'],
    'curriculo'             => ['label' => 'Currículo Profissional',   'badgeBg' => 'bg-blue-600',    'badgeText' => 'text-white',     'border' => 'border-blue-600'],
    'entrevistas'           => ['label' => 'Entrevistas de Emprego',   'badgeBg' => 'bg-blue-700',    'badgeText' => 'text-white',     'border' => 'border-blue-700'],
    'entrevista'            => ['label' => 'Dicas de Entrevista',      'badgeBg' => 'bg-blue-700',    'badgeText' => 'text-white',     'border' => 'border-blue-700'],
    'estudos'               => ['label' => 'Estudos & Certificações',  'badgeBg' => 'bg-[#002776]',  'badgeText' => 'text-white',     'border' => 'border-[#002776]'],
    'estudos_e_ferramentas' => ['label' => 'Estudos & Ferramentas',    'badgeBg' => 'bg-[#002776]',  'badgeText' => 'text-white',     'border' => 'border-[#002776]'],
    'tecnologia'            => ['label' => 'Carreira em TI',           'badgeBg' => 'bg-blue-600',    'badgeText' => 'text-white',     'border' => 'border-blue-600'],
    'direitos'              => ['label' => 'Direitos Trabalhistas',    'badgeBg' => 'bg-amber-600',    'badgeText' => 'text-white',     'border' => 'border-amber-600'],
    'clt'                   => ['label' => 'Direitos Trabalhistas',    'badgeBg' => 'bg-amber-600',    'badgeText' => 'text-white',     'border' => 'border-amber-600'],
    'financas'              => ['label' => 'Educação Financeira',      'badgeBg' => 'bg-amber-500',   'badgeText' => 'text-slate-950', 'border' => 'border-amber-500'],
    'cidadania_digital'     => ['label' => 'Cidadania Digital',        'badgeBg' => 'bg-sky-600',     'badgeText' => 'text-white',     'border' => 'border-sky-600'],
    'produtividade'         => ['label' => 'Produtividade',            'badgeBg' => 'bg-blue-600',  'badgeText' => 'text-white',     'border' => 'border-blue-600'],
    'acessibilidade'        => ['label' => 'Acessibilidade & Inclusão','badgeBg' => 'bg-emerald-600',    'badgeText' => 'text-white',     'border' => 'border-emerald-600'],
    'empreendedorismo'      => ['label' => 'Empreendedorismo',         'badgeBg' => 'bg-amber-600',   'badgeText' => 'text-white',     'border' => 'border-amber-600'],
    'academico'             => ['label' => 'Vida Acadêmica & Lattes',  'badgeBg' => 'bg-emerald-600',    'badgeText' => 'text-white',     'border' => 'border-emerald-600'],
    'dicas'                 => ['label' => 'Dicas Práticas',           'badgeBg' => 'bg-emerald-600', 'badgeText' => 'text-white',     'border' => 'border-emerald-600']
];
$currentCat = $categoryMap[$categoryKey] ?? ['label' => ucwords(str_replace('_', ' ', $categoryKey)), 'badgeBg' => 'bg-emerald-600', 'badgeText' => 'text-white', 'border' => 'border-emerald-600'];

// Processar Tags
$tags = [];
if (!empty($post['tags'])) {
    if (is_array($post['tags'])) {
        $tags = $post['tags'];
    } else {
        $tags = array_filter(array_map('trim', explode(',', (string)$post['tags'])));
    }
}
if (empty($tags)) {
    $tags = ['Carreira', 'Dicas Profissionais', 'Empregabilidade', 'Você Pode Tudo'];
}

// Formatar data em português por extenso
function formatBrazilianFullDate(?string $dateStr): string {
    if (empty($dateStr)) return date('d/m/Y');
    $time = strtotime($dateStr);
    if (!$time) return date('d/m/Y');
    
    $meses = [
        1 => 'janeiro', 2 => 'fevereiro', 3 => 'março', 4 => 'abril',
        5 => 'maio', 6 => 'junho', 7 => 'julho', 8 => 'agosto',
        9 => 'setembro', 10 => 'outubro', 11 => 'novembro', 12 => 'dezembro'
    ];
    $dia = (int)date('d', $time);
    $mes = $meses[(int)date('n', $time)] ?? '';
    $ano = date('Y', $time);
    return "{$dia} de {$mes} de {$ano}";
}

$datePublishedIso = !empty($post['created_at']) ? date('c', strtotime($post['created_at'])) : date('c');
$dateModifiedIso = (!empty($post['updated_at']) && strtotime((string)$post['updated_at']) > strtotime((string)($post['created_at'] ?? 'now')))
    ? date('c', strtotime((string)$post['updated_at']))
    : $datePublishedIso;
$dateFormatted = formatBrazilianFullDate($post['created_at'] ?? null);
$dateModifiedFormatted = ($dateModifiedIso !== $datePublishedIso) ? formatBrazilianFullDate((string)$post['updated_at']) : null;
$articleWordCount = max(1, str_word_count(strip_tags($contentHtml)));

// Buscar Artigos Relacionados (Apenas artigos EFETIVAMENTE PUBLICADOS)
$relatedPosts = [];
if (!empty($allPosts)) {
    $nowTs = time();
    $publishedPool = array_filter($allPosts, function($other) use ($nowTs) {
        $isPub = (int)($other['is_published'] ?? 1) === 1;
        $dateTs = !empty($other['created_at']) ? strtotime($other['created_at']) : 0;
        return $isPub && $dateTs <= $nowTs;
    });

    foreach ($publishedPool as $other) {
        if (($other['slug'] ?? '') !== $slugStr && (string)($other['id'] ?? '') !== (string)($post['id'] ?? '')) {
            if (($other['category'] ?? '') === $categoryKey) {
                $relatedPosts[] = $other;
            }
        }
        if (count($relatedPosts) >= 3) break;
    }
    // Se não encontrou 3 da mesma categoria, preencher com os primeiros disponíveis do pool publicado
    if (count($relatedPosts) < 3) {
        foreach ($publishedPool as $other) {
            if (($other['slug'] ?? '') !== $slugStr && (string)($other['id'] ?? '') !== (string)($post['id'] ?? '')) {
                if (!in_array($other, $relatedPosts, true)) {
                    $relatedPosts[] = $other;
                }
            }
            if (count($relatedPosts) >= 3) break;
        }
    }
}

// Configuração do Smart CTA de acordo com o tema
$ctaConfig = [
    'badge' => 'Ferramenta 100% Gratuita',
    'title' => 'Turbine seu Currículo com Cursos Gratuitos',
    'desc'  => 'Capacite-se com 538 cursos com aulas gratuitas (527 com certificado gratuito) e aumente suas chances de contratação.',
    'btn'   => 'Ver Cursos Gratuitos',
    'url'   => '/',
    'icon'  => 'graduation-cap',
    'bg'    => 'from-emerald-700 to-emerald-800'
];

$titleLower = mb_strtolower($title, 'UTF-8');
if ($categoryKey === 'academico' || str_contains($titleLower, 'lattes') || str_contains($titleLower, 'abnt') || str_contains($titleLower, 'acadêmica') || str_contains($titleLower, 'academico') || str_contains($titleLower, 'artigo científico')) {
    $ctaConfig = [
        'badge' => 'Central Acadêmica & Ferramentas',
        'title' => 'Crie seu Currículo Lattes e Referências ABNT',
        'desc'  => 'Acesse gratuitamente o Assistente de Preenchimento do Lattes CNPq e o Gerador Automático de Referências ABNT NBR 6023:2018.',
        'btn'   => 'Acessar Ferramentas Acadêmicas',
        'url'   => '/central-academica',
        'icon'  => 'book-open',
        'bg'    => 'from-emerald-700 to-emerald-900'
    ];
} elseif (in_array($categoryKey, ['curriculo', 'curriculo_linkedin'], true) || str_contains($titleLower, 'currículo') || str_contains($titleLower, 'curriculo') || str_contains($titleLower, 'ats')) {
    $ctaConfig = [
        'badge' => 'Criador Profissional ATS',
        'title' => 'Crie seu Currículo Perfeito em Minutos',
        'desc'  => 'Preencha seus dados de forma guiada, exporte em PDF de alta qualidade e seja notado pelos recrutadores e sistemas de RH.',
        'btn'   => 'Criar Currículo Grátis',
        'url'   => '/curriculo',
        'icon'  => 'file-check-2',
        'bg'    => 'from-blue-700 to-[#002776]'
    ];
} elseif (in_array($categoryKey, ['entrevista', 'entrevistas'], true) || str_contains($titleLower, 'entrevista') || str_contains($titleLower, 'rh') || str_contains($titleLower, 'star')) {
    $ctaConfig = [
        'badge' => 'Simulador Interativo STAR',
        'title' => 'Treine para Entrevistas de Emprego Reais',
        'desc'  => 'Pratique 45 perguntas reais de RH divididas em 9 áreas com cronômetro, análise do Método STAR e emissão de laudo em PDF.',
        'btn'   => 'Treinar Entrevista Agora',
        'url'   => '/simulador-entrevista',
        'icon'  => 'message-square',
        'bg'    => 'from-[#002776] to-[#00471b]'
    ];
} elseif (in_array($categoryKey, ['clt', 'direitos'], true) || str_contains($titleLower, 'rescisão') || str_contains($titleLower, 'rescisao') || str_contains($titleLower, 'demissão') || str_contains($titleLower, 'trabalhista')) {
    $ctaConfig = [
        'badge' => 'Cálculo Conforme a CLT 2026',
        'title' => 'Calcule sua Rescisão Trabalhista Grátis',
        'desc'  => 'Descubra exatamente quanto você tem a receber: saldo de salário, aviso prévio, férias proporcionais, 13º e multa do FGTS.',
        'btn'   => 'Calcular Rescisão Grátis',
        'url'   => '/calculadora-trabalhista',
        'icon'  => 'calculator',
        'bg'    => 'from-amber-700 to-red-800'
    ];
}

// Cabeçalhos de Cache & Indexação
if ($isPreview) {
    // Pré-visualização administrativa de artigo agendado: NUNCA armazenar em cache público ou intermediário
    header('X-Robots-Tag: noindex, nofollow, noarchive');
    header('Cache-Control: private, no-store, no-cache, must-revalidate, max-age=0');
    header('Pragma: no-cache');
    header('Expires: 0');
} else {
    // Artigo publicado: cache público moderado (contagem de views via beacon assíncrono em POST)
    header('Cache-Control: public, max-age=300, stale-while-revalidate=600');
}
?>
<!DOCTYPE html>
<html lang="pt-BR" class="scroll-smooth">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">

  <!-- SEO Primário -->
  <title><?= htmlspecialchars($title, ENT_QUOTES, 'UTF-8') ?><?= $isPreview ? ' [PREVIEW]' : '' ?> — Você Pode Tudo</title>
  <meta name="description" content="<?= htmlspecialchars($excerpt, ENT_QUOTES, 'UTF-8') ?>">
  <meta name="keywords" content="<?= htmlspecialchars(implode(', ', $tags), ENT_QUOTES, 'UTF-8') ?>, blog vocepodetudo">
  <meta name="author" content="<?= htmlspecialchars($author, ENT_QUOTES, 'UTF-8') ?>">
  <?php if ($isPreview): ?>
  <meta name="robots" content="noindex, nofollow, noarchive">
  <?php else: ?>
  <meta name="robots" content="index, follow, max-image-preview:large, max-snippet:-1, max-video-preview:-1">
  <?php endif; ?>
  <link rel="canonical" href="<?= $canonicalUrl ?>">

  <!-- Open Graph / WhatsApp / Facebook / LinkedIn / Telegram -->
  <meta property="og:locale" content="pt_BR">
  <meta property="og:type" content="article">
  <meta property="og:site_name" content="Você Pode Tudo">
  <meta property="og:title" content="<?= htmlspecialchars($title, ENT_QUOTES, 'UTF-8') ?>">
  <meta property="og:description" content="<?= htmlspecialchars($excerpt, ENT_QUOTES, 'UTF-8') ?>">
  <meta property="og:image" content="<?= htmlspecialchars($ogShareImage, ENT_QUOTES, 'UTF-8') ?>">
  <meta property="og:image:secure_url" content="<?= htmlspecialchars($ogShareImage, ENT_QUOTES, 'UTF-8') ?>">
  <meta property="og:image:width" content="300">
  <meta property="og:image:height" content="300">
  <meta property="og:image:type" content="<?= $imageMimeType ?>">
  <meta property="og:image:alt" content="<?= htmlspecialchars($title, ENT_QUOTES, 'UTF-8') ?>">
  <meta property="og:url" content="<?= $canonicalUrl ?>">
  <meta property="article:published_time" content="<?= $datePublishedIso ?>">
  <meta property="article:modified_time" content="<?= $dateModifiedIso ?>">
  <meta property="article:author" content="<?= htmlspecialchars($author, ENT_QUOTES, 'UTF-8') ?>">
  <meta property="article:section" content="<?= htmlspecialchars($currentCat['label'], ENT_QUOTES, 'UTF-8') ?>">
  <?php foreach ($tags as $t): ?>
  <meta property="article:tag" content="<?= htmlspecialchars($t, ENT_QUOTES, 'UTF-8') ?>">
  <?php endforeach; ?>

  <!-- Fallback direto para WhatsApp, Telegram e navegadores móveis -->
  <link rel="image_src" href="<?= htmlspecialchars($ogShareImage, ENT_QUOTES, 'UTF-8') ?>">

  <!-- Twitter / X Cards com Miniatura Compacta -->
  <meta name="twitter:card" content="summary">
  <meta name="twitter:site" content="@vocepodetudo">
  <meta name="twitter:creator" content="@vocepodetudo">
  <meta name="twitter:title" content="<?= htmlspecialchars($title, ENT_QUOTES, 'UTF-8') ?>">
  <meta name="twitter:description" content="<?= htmlspecialchars($excerpt, ENT_QUOTES, 'UTF-8') ?>">
  <meta name="twitter:image" content="<?= htmlspecialchars($ogShareImage, ENT_QUOTES, 'UTF-8') ?>">
  <meta name="twitter:image:alt" content="<?= htmlspecialchars($title, ENT_QUOTES, 'UTF-8') ?>">

  <!-- Favicon e Ícones PWA -->
  <link rel="icon" type="image/png" sizes="32x32" href="/assets/logo-icon.png">
  <link rel="icon" type="image/png" sizes="192x192" href="/assets/icon-192.png">
  <link rel="apple-touch-icon" sizes="192x192" href="/assets/icon-192.png">
  <link rel="manifest" href="/manifest.json">
  <meta name="theme-color" content="#009639">

  <!-- Resource Hints & Fonte Oficial Plus Jakarta Sans -->
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,600;12..96,700;12..96,800&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap">
  
  <!-- Tailwind CSS Pré-compilado (Performance Máxima) -->
  <link rel="stylesheet" href="/src/tailwind.css?v=5.63.0">

  <!-- Lucide Icons -->
  <script defer src="https://unpkg.com/lucide@0.344.0/dist/umd/lucide.min.js" integrity="sha384-tTkFttkBclaU1cloKwOi9xk3pbao3VZxTjLNBt8iFABWDBQibbAbWpVmO28zMuxq" crossorigin="anonymous" referrerpolicy="no-referrer"></script>

  <!-- Estilos Globais -->
  <link rel="stylesheet" href="/src/style.min.css?v=5.74.0">

  <!-- Estilos Ricos de Leitura Tipográfica e Impressão -->
  <style>
    .article-body {
      font-size: 1.05rem;
      line-height: 1.85;
      color: #334155;
    }
    .article-body p {
      margin-bottom: 1.4rem;
    }
    
    .article-body h2, .article-body h3 {
      scroll-margin-top: 5.5rem;
    }
    .toc-jump-link.active-toc {
      background-color: rgba(16, 185, 129, 0.15) !important;
      color: #005e24 !important;
      font-weight: 700 !important;
    }
      .article-body h2 {
      font-size: 1.55rem;
      font-weight: 800;
      color: #0f172a;
      margin-top: 2.25rem;
      margin-bottom: 0.85rem;
      line-height: 1.35;
      position: relative;
      padding-bottom: 0.35rem;
      border-bottom: 2px solid #e2e8f0;
    }
    .article-body h3 {
      font-size: 1.25rem;
      font-weight: 700;
      color: #1e293b;
      margin-top: 1.75rem;
      margin-bottom: 0.65rem;
      line-height: 1.4;
    }
    .article-body ul, .article-body ol {
      margin-bottom: 1.4rem;
      padding-left: 1.6rem;
    }
    .article-body ul {
      list-style-type: disc;
    }
    .article-body ol {
      list-style-type: decimal;
    }
    .article-body li {
      margin-bottom: 0.5rem;
    }
    .article-body strong {
      color: #0f172a;
      font-weight: 700;
    }
    .article-body blockquote {
      border-left: 4px solid #009B3A;
      padding-left: 1.25rem;
      margin: 1.5rem 0;
      font-style: italic;
      color: #475569;
      background: #f8fafc;
      padding-top: 0.75rem;
      padding-bottom: 0.75rem;
      border-radius: 0 0.75rem 0.75rem 0;
    }
    /* Links em linha regulares no corpo do texto */
    .article-body a:not([class*="btn"]):not([class*="rounded"]):not(.toc-jump-link) {
      color: #008031;
      text-decoration: underline;
      font-weight: 600;
      transition: color 0.15s ease;
    }
    .article-body a:not([class*="btn"]):not([class*="rounded"]):not(.toc-jump-link):hover {
      color: #005e24;
    }

    /* Botões de Ação em Caixas Especiais do Artigo */
    .article-body a.btn-action,
    .article-body a[class*="btn-"],
    .article-body a[style*="background"],
    .article-body a[class*="bg-purple"],
    .article-body a[class*="bg-blue"],
    .article-body a[class*="bg-[#002776]"] {
      text-decoration: none !important;
      color: #ffffff !important;
    }
    .article-body a.btn-action *,
    .article-body a[class*="btn-"] *,
    .article-body a[class*="bg-purple"] *,
    .article-body a[class*="bg-blue"] *,
    .article-body a[class*="bg-[#002776]"] * {
      color: #ffffff !important;
    }

    /* Sumário do Artigo (TOC) - Contraste Perfeito e Legibilidade AAA */
    #article-toc, .reader-dynamic-toc {
      background-color: #f8fafc !important;
      border: 2px solid rgba(16, 185, 129, 0.3) !important;
    }
    .article-body a.toc-jump-link,
    .reader-dynamic-toc a.reader-toc-link {
      color: #0f172a !important;
      text-decoration: none !important;
      font-weight: 600 !important;
    }
    .article-body a.toc-jump-link .toc-title,
    .reader-dynamic-toc a.reader-toc-link .toc-title {
      color: #0f172a !important;
      font-weight: 600 !important;
    }
    .article-body a.toc-jump-link:hover,
    .reader-dynamic-toc a.reader-toc-link:hover {
      background-color: rgba(16, 185, 129, 0.12) !important;
      color: #005e24 !important;
    }
    .article-body a.toc-jump-link:hover .toc-title,
    .reader-dynamic-toc a.reader-toc-link:hover .toc-title {
      color: #005e24 !important;
    }
    .article-body a.toc-jump-link.active-toc,
    .reader-dynamic-toc a.reader-toc-link.active-toc {
      background-color: rgba(16, 185, 129, 0.22) !important;
      color: #005e24 !important;
      font-weight: 700 !important;
    }
    .article-body a.toc-jump-link.active-toc .toc-title,
    .reader-dynamic-toc a.reader-toc-link.active-toc .toc-title {
      color: #005e24 !important;
      font-weight: 700 !important;
    }
    .article-body a.toc-jump-link .toc-num,
    .reader-dynamic-toc a.reader-toc-link .toc-num {
      background-color: #d1fae5 !important;
      color: #065f46 !important;
      font-weight: 900 !important;
    }
    .article-body a.toc-jump-link:hover .toc-num,
    .reader-dynamic-toc a.reader-toc-link:hover .toc-num {
      background-color: #009639 !important;
      color: #ffffff !important;
    }

    /* Tabelas Comparativas Ricas e Responsivas */
    .article-body .table-wrapper {
      width: 100%;
      overflow-x: auto;
      margin: 1.75rem 0;
      border-radius: 1rem;
      border: 1px solid #e2e8f0;
      box-shadow: 0 1px 3px rgba(0,0,0,0.05);
    }
    .article-body table {
      width: 100%;
      border-collapse: collapse;
      font-size: 0.875rem;
      text-align: left;
    }
    .article-body th {
      background: #f1f5f9;
      color: #0f172a;
      font-weight: 800;
      padding: 0.75rem 1rem;
      border-bottom: 2px solid #cbd5e1;
    }
    .article-body td {
      padding: 0.75rem 1rem;
      border-bottom: 1px solid #e2e8f0;
      color: #334155;
    }
    .article-body tr:last-child td {
      border-bottom: none;
    }
    .article-body tr:nth-child(even) {
      background: #f8fafc;
    }

    /* Caixas de Destaque / Callouts */
    .callout-dica {
      background: #f0fdf4;
      border-left: 4px solid #16a34a;
      border-radius: 0 1rem 1rem 0;
      padding: 1rem 1.25rem;
      margin: 1.5rem 0;
      color: #166534;
    }
    .callout-alerta {
      background: #fffbeb;
      border-left: 4px solid #f59e0b;
      border-radius: 0 1rem 1rem 0;
      padding: 1rem 1.25rem;
      margin: 1.5rem 0;
      color: #92400e;
    }
    .callout-exemplo {
      background: #f0f9ff;
      border-left: 4px solid #0284c7;
      border-radius: 0 1rem 1rem 0;
      padding: 1rem 1.25rem;
      margin: 1.5rem 0;
      color: #075985;
    }

    /* FAQ Box */
    .article-faq {
      margin-top: 2.5rem;
      padding-top: 2rem;
      border-top: 2px dashed #e2e8f0;
    }

    /* Impressão Limpa sem Cabeçalhos/Anúncios */
    @media print {
      header, footer, aside, #reading-progress-bar, #share-bar-top, #article-social-footer, #article-reactions, #smart-cta-banner, #related-articles-section, #floating-whatsapp-widget, #mobile-bottom-bar, #tts-audio-box {
        display: none !important;
      }
      body {
        background: white !important;
        color: black !important;
      }
      .article-body {
        font-size: 11pt !important;
        line-height: 1.6 !important;
      }
    }
  </style>

  <?php if (!$isPreview): ?>
  <!-- Schema.org Estruturado: BlogPosting e BreadcrumbList -->
  <script type="application/ld+json">
  {
    "@context": "https://schema.org",
    "@graph": [
      {
        "@type": "BlogPosting",
        "@id": <?= json_encode($canonicalUrl . '#article') ?>,
        "isPartOf": {
          "@type": "WebPage",
          "@id": <?= json_encode($canonicalUrl) ?>
        },
        "headline": <?= json_encode($title) ?>,
        "description": <?= json_encode($excerpt) ?>,
        "inLanguage": "pt-BR",
        "image": [<?= json_encode($coverImage) ?>],
        "datePublished": <?= json_encode($datePublishedIso) ?>,
        "dateModified": <?= json_encode($dateModifiedIso) ?>,
        "wordCount": <?= $articleWordCount ?>,
        "timeRequired": "PT<?= $readTime ?>M",
        "mainEntityOfPage": <?= json_encode($canonicalUrl) ?>,
        "author": <?= json_encode($schemaAuthor, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>,
        "publisher": {
          "@type": "Organization",
          "name": "Você Pode Tudo",
          "url": "https://vocepodetudo.com",
          "logo": {
            "@type": "ImageObject",
            "url": "https://vocepodetudo.com/assets/logo.png"
          }
        },
        "articleSection": <?= json_encode($currentCat['label']) ?>,
        "keywords": <?= json_encode(implode(', ', $tags)) ?>
      },
      {
        "@type": "BreadcrumbList",
        "@id": <?= json_encode($canonicalUrl . '#breadcrumb') ?>,
        "itemListElement": [
          {
            "@type": "ListItem",
            "position": 1,
            "name": "Início",
            "item": "https://vocepodetudo.com/"
          },
          {
            "@type": "ListItem",
            "position": 2,
            "name": "Blog de Carreira",
            "item": "https://vocepodetudo.com/blog"
          },
          {
            "@type": "ListItem",
            "position": 3,
            "name": <?= json_encode($currentCat['label']) ?>,
            "item": <?= json_encode("https://vocepodetudo.com/blog?cat=" . urlencode($categoryKey)) ?>
          },
          {
            "@type": "ListItem",
            "position": 4,
            "name": <?= json_encode($title) ?>,
            "item": <?= json_encode($canonicalUrl) ?>
          }
        ]
      }<?php if (!empty($geoFaqPairs)): ?>,
      {
        "@type": "FAQPage",
        "@id": <?= json_encode($canonicalUrl . '#faq') ?>,
        "mainEntity": <?= json_encode(array_map(static function (array $item): array {
            return [
                '@type' => 'Question',
                'name' => $item['question'],
                'acceptedAnswer' => [
                    '@type' => 'Answer',
                    'text' => $item['answer'],
                ],
            ];
        }, $geoFaqPairs), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>
      }
      <?php endif; ?>
    ]
  }
  </script>
  <?php else: ?>
  <!-- Pré-visualização Administrativa: NewsArticle suprimido para impedir indexação e rastreamento de dados de artigo futuro -->
  <script type="application/ld+json">
  {
    "@context": "https://schema.org",
    "@type": "BreadcrumbList",
    "itemListElement": [
      {
        "@type": "ListItem",
        "position": 1,
        "name": "Início",
        "item": "https://vocepodetudo.com/"
      },
      {
        "@type": "ListItem",
        "position": 2,
        "name": "Blog de Carreira",
        "item": "https://vocepodetudo.com/blog"
      }
    ]
  }
  </script>
  <?php endif; ?>

  <!-- Consent Mode v2 & Banner LGPD -->
  <script src="/src/cookie-banner.js?v=5.67.0"></script>

  <!-- Google AdSense Oficial -->
    <script>
    window.dataLayer = window.dataLayer || [];
    function gtag(){dataLayer.push(arguments);}
    (function(){var c=null;try{c=localStorage.getItem('vpt_lgpd_consent');}catch(e){}var g=(c==='all')?'granted':'denied';gtag('consent','default',{'ad_storage':g,'ad_user_data':g,'ad_personalization':g,'analytics_storage':g,'wait_for_update':500});})();
  </script>
<script async src="https://pagead2.googlesyndication.com/pagead/js/adsbygoogle.js?client=ca-pub-9421145457118515" crossorigin="anonymous"></script>
</head>
<body class="bg-slate-50 text-slate-800 antialiased min-h-screen flex flex-col font-sans">

  <?php if ($isPreview): ?>
  <!-- Banner Visual de Pré-Visualização Administrativa (Artigo Agendado) -->
  <div class="bg-amber-500 text-slate-950 px-4 py-3 border-b-2 border-amber-600 font-bold text-sm shadow-md sticky top-0 z-50">
    <div class="max-w-7xl mx-auto flex items-center justify-between gap-3">
      <div class="flex items-center gap-2.5">
        <i data-lucide="shield-alert" class="w-5 h-5 flex-shrink-0 text-slate-950"></i>
        <div>
          <span class="font-black text-sm uppercase tracking-wide">Modo de Pré-visualização Administrativa</span>
          <span class="block text-xs font-semibold text-slate-900 mt-0.5">
            Este artigo está <strong>agendado</strong> para publicação oficial em: <strong><?= date('d/m/Y \à\s H:i', strtotime($post['created_at'])) ?> (Horário de Brasília)</strong>.
            Visitantes anônimos e robôs de busca recebem <strong>HTTP 404 (Artigo Não Encontrado)</strong>.
          </span>
        </div>
      </div>
      <div class="flex items-center gap-2 flex-shrink-0">
        <span class="px-2.5 py-1 rounded bg-slate-950 text-amber-400 text-xs font-black uppercase">noindex</span>
        <a href="/painel-gestao" class="px-3 py-1 rounded bg-slate-900 hover:bg-slate-800 text-white text-xs font-bold transition-colors">Voltar ao Painel</a>
      </div>
    </div>
  </div>
  <?php endif; ?>

  <!-- Barra de Progresso de Leitura Fixa no Topo -->
  <div id="reading-progress-bar" class="fixed top-0 left-0 h-1 bg-gradient-to-r from-emerald-500 via-emerald-400 to-[#FFDF00] z-50 transition-colors duration-150 w-0"></div>

  <!-- Barra de Utilidades do Topo -->
  <aside class="bg-gradient-to-r from-[#005e24] via-[#008031] to-[#005e24] text-white border-b-2 border-[#ffcc29] text-xs py-2 px-3 select-none relative z-40 max-w-full">
    <div class="max-w-7xl mx-auto flex items-center justify-between gap-2 flex-wrap">
      <div class="flex items-center gap-2 flex-wrap min-w-0">
        <a href="/blog" class="inline-flex items-center gap-1 text-white hover:text-[#ffdf00] font-black transition-colors whitespace-nowrap" title="Voltar ao Blog">
          <i data-lucide="arrow-left" class="w-3.5 h-3.5"></i>
          <span>Voltar ao Blog</span>
        </a>
        <span class="text-white/40 hidden sm:inline">|</span>
        <span class="text-emerald-100 hidden sm:inline">Portal de Conteúdo Aberto • 100% Gratuito</span>
      </div>

      <div class="flex items-center flex-wrap gap-x-2.5 gap-y-1 min-w-0">
        <a href="/vagas" class="text-xs font-bold text-[#ffdf00] hover:text-white underline cursor-pointer inline-flex items-center gap-1 whitespace-nowrap">
          <i data-lucide="briefcase" class="w-3 h-3"></i>
          <span>Mural de Vagas</span>
        </a>
        <span class="text-white/40">|</span>
        <a href="/curriculo" class="text-xs font-bold text-emerald-100 hover:text-white underline cursor-pointer inline-flex items-center gap-1 whitespace-nowrap">
          <i data-lucide="file-check-2" class="w-3 h-3"></i>
          <span>Criar Currículo ATS</span>
        </a>
        <span class="text-white/40 hidden sm:inline">|</span>
        <a href="/simulador-entrevista" class="hidden sm:inline-flex text-xs font-bold text-emerald-200 hover:text-white underline cursor-pointer items-center gap-1 whitespace-nowrap">
          <i data-lucide="message-square" class="w-3 h-3"></i>
          <span>Simulador de Entrevistas</span>
        </a>
      </div>
    </div>
  </aside>

  <?php
    $vptActiveNav = 'blog';
    $vptHeaderSublabel = 'Blog de Carreira';
    include __DIR__ . '/includes/header-publico.php';
  ?>

  <!-- Conteúdo Principal do Artigo -->
  <main id="main-content" tabindex="-1" class="flex-1 py-8 px-4 sm:px-6">
    <article class="max-w-3xl mx-auto bg-white rounded-3xl border border-slate-200/80 shadow-sm overflow-hidden p-6 sm:p-10">

      <!-- Breadcrumbs Estruturados -->
      <nav aria-label="Breadcrumb" class="mb-6 text-xs text-slate-500 flex items-center gap-1.5 flex-wrap">
        <a href="/" class="hover:text-emerald-700 transition-colors flex items-center gap-1">
          <i data-lucide="home" class="w-3.5 h-3.5"></i>
          <span>Início</span>
        </a>
        <span>/</span>
        <a href="/blog" class="hover:text-emerald-700 transition-colors">Blog</a>
        <span>/</span>
        <a href="/blog?cat=<?= urlencode($categoryKey) ?>" class="text-emerald-700 font-semibold hover:underline">
          <?= htmlspecialchars($currentCat['label'], ENT_QUOTES, 'UTF-8') ?>
        </a>
        <span>/</span>
        <span class="text-slate-400 truncate max-w-[200px] sm:max-w-xs" title="<?= htmlspecialchars($title, ENT_QUOTES, 'UTF-8') ?>">
          <?= htmlspecialchars($title, ENT_QUOTES, 'UTF-8') ?>
        </span>
      </nav>

      <!-- Badge de Categoria & Tempo de Leitura -->
      <div class="flex items-center gap-2 mb-4 flex-wrap">
        <span class="px-3 py-1 rounded-full text-xs font-black uppercase tracking-wider <?= $currentCat['badgeBg'] ?> <?= $currentCat['badgeText'] ?> shadow-xs">
          <?= htmlspecialchars($currentCat['label'], ENT_QUOTES, 'UTF-8') ?>
        </span>
        <?php if (!empty($isSponsored)): ?>
        <span class="inline-flex items-center gap-1 px-3 py-1 rounded-full text-xs font-black uppercase tracking-wider bg-amber-100 text-amber-900 border border-amber-300 shadow-xs">
          Conteúdo Patrocinado / Publieditorial
        </span>
        <?php endif; ?>
        <span class="inline-flex items-center gap-1 text-xs font-bold text-slate-500 bg-slate-100 px-3 py-1 rounded-full">
          <i data-lucide="clock" class="w-3.5 h-3.5 text-emerald-600"></i>
          <span><?= $readTime ?> min de leitura</span>
        </span>
      </div>

      <!-- Título Principal do Artigo -->
      <h1 class="text-2xl sm:text-4xl font-black text-slate-900 leading-tight sm:leading-snug mb-4 tracking-tight">
        <?= htmlspecialchars($title, ENT_QUOTES, 'UTF-8') ?>
      </h1>

      <!-- Resumo / Lead Excerpt -->
      <p class="text-base sm:text-lg text-slate-600 font-normal leading-relaxed mb-6 border-l-4 border-emerald-500 pl-4 py-1 bg-emerald-50/40 rounded-r-xl">
        <?= htmlspecialchars($excerpt, ENT_QUOTES, 'UTF-8') ?>
      </p>

      <!-- Metadados do Autor, Data & Barra de Ferramentas de Leitura -->
      <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 py-4 border-y border-slate-100 mb-8">
        <div class="flex items-center gap-3">
          <?php if (!empty($expert['avatar'])): ?>
          <img src="<?= htmlspecialchars($expert['avatar'], ENT_QUOTES, 'UTF-8') ?>"
               alt="<?= htmlspecialchars($expert['name'] ?? $author, ENT_QUOTES, 'UTF-8') ?>"
               loading="lazy"
               class="w-11 h-11 rounded-2xl object-cover shadow-sm flex-shrink-0 border border-slate-200">
          <?php else: ?>
          <div class="w-11 h-11 rounded-2xl bg-gradient-to-br from-[#005e24] to-emerald-600 text-white font-black flex items-center justify-center text-sm shadow-sm flex-shrink-0">
            <?= mb_strtoupper(mb_substr($author, 0, 2, 'UTF-8'), 'UTF-8') ?>
          </div>
          <?php endif; ?>
          <div>
            <div class="text-xs font-bold text-slate-900 flex items-center gap-1.5">
              <span><?= htmlspecialchars($author, ENT_QUOTES, 'UTF-8') ?></span>
              <i data-lucide="badge-check" class="w-3.5 h-3.5 text-emerald-600" title="Autoria Editorial do Portal"></i>
            </div>
            <div class="text-[11px] text-slate-500 flex items-center gap-1.5 flex-wrap">
              <span>Publicado em <?= $dateFormatted ?><?php if ($dateModifiedFormatted): ?> (Atualizado em <?= $dateModifiedFormatted ?>)<?php endif; ?></span>
              <span>•</span>
              <span>Atualizado para 2026</span>
            </div>
          </div>
        </div>

        <!-- Botões de Acessibilidade & Ações Rápidas -->
        <div class="flex items-center gap-2 flex-wrap">
          <!-- Botão Ouvir Artigo (Web Speech API) -->
          <div id="tts-audio-box" class="flex items-center gap-1">
            <button 
              type="button" 
              id="article-tts-play-btn" 
              class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs transition-colors shadow-xs cursor-pointer"
              title="Escutar este artigo em voz alta"
            >
              <i data-lucide="volume-2" class="w-3.5 h-3.5"></i>
              <span id="article-tts-label">Ouvir Artigo</span>
            </button>
            <button 
              type="button" 
              id="article-tts-stop-btn" 
              class="hidden px-2 py-1.5 rounded-xl bg-slate-200 hover:bg-amber-100 hover:text-amber-600 text-slate-700 font-bold text-xs transition-colors cursor-pointer"
              title="Interromper leitura"
            >
              <i data-lucide="square" class="w-3.5 h-3.5"></i>
            </button>
          </div>

          <!-- Botão de Imprimir Artigo -->
          <button 
            type="button" 
            onclick="window.print()" 
            class="p-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 transition-colors cursor-pointer" 
            title="Imprimir Artigo ou Salvar em PDF"
          >
            <i data-lucide="printer" class="w-4 h-4"></i>
          </button>

          <!-- Botão de Copiar Link -->
          <button 
            type="button" 
            id="article-copy-link-top-btn" 
            class="p-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 transition-colors cursor-pointer" 
            title="Copiar link do artigo"
          >
            <i data-lucide="link" class="w-4 h-4"></i>
          </button>
        </div>
      </div>

      <!-- Barra de Compartilhamento Rápido no Início do Artigo -->
      <div id="share-bar-top" class="flex flex-wrap items-center justify-between gap-3 px-4 py-3 mb-8 rounded-2xl bg-slate-50 border border-slate-200/80" aria-label="Compartilhar este artigo">
        <span class="text-xs font-bold text-slate-600 flex items-center gap-1.5">
          <i data-lucide="share-2" class="w-3.5 h-3.5 text-emerald-600"></i>
          <span>Compartilhar artigo:</span>
        </span>
        <div class="flex items-center gap-2 flex-wrap">
          <button
            type="button"
            id="share-native-top-btn"
            class="js-share-native-btn px-3 py-1.5 rounded-xl bg-[#002776] hover:bg-[#001a4e] text-white font-black text-xs shadow-2xs transition-transform hover:scale-105 flex items-center gap-1.5 cursor-pointer"
            title="Compartilhar no celular"
          >
            <i data-lucide="share-2" class="w-3.5 h-3.5"></i>
            <span>Compartilhar</span>
          </button>
          <a
            href="https://api.whatsapp.com/send?text=<?= urlencode('Confira este excelente artigo no Você Pode Tudo: "' . $title . '" — ' . $canonicalUrl) ?>"
            target="_blank"
            rel="noopener noreferrer"
            class="px-3 py-1.5 rounded-xl bg-[#25D366] hover:bg-[#20ba59] text-white font-bold text-xs shadow-2xs transition-transform hover:scale-105 flex items-center gap-1.5 cursor-pointer"
            title="Compartilhar no WhatsApp"
          >
            <svg class="w-3.5 h-3.5 fill-current text-white flex-shrink-0" viewBox="0 0 24 24" aria-hidden="true"><path d="M.057 24l1.687-6.163c-1.041-1.804-1.588-3.849-1.587-5.946.003-6.556 5.338-11.891 11.893-11.891 3.181.001 6.167 1.24 8.413 3.488 2.245 2.248 3.481 5.236 3.48 8.414-.003 6.557-5.338 11.892-11.893 11.892-1.99-.001-3.951-.5-5.688-1.448l-6.305 1.654zm6.597-3.807c1.676.995 3.276 1.591 5.392 1.592 5.448 0 9.886-4.434 9.889-9.885.002-5.462-4.415-9.89-9.881-9.892-5.452 0-9.887 4.434-9.889 9.884-.001 2.225.651 3.891 1.746 5.634l-.999 3.648 3.742-.981zm11.387-5.464c-.074-.124-.272-.198-.57-.347-.297-.149-1.758-.868-2.031-.967-.272-.099-.47-.149-.669.149-.198.297-.768.967-.941 1.165-.173.198-.347.223-.644.074-.297-.149-1.255-.462-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.297-.347.446-.521.151-.172.2-.296.3-.495.099-.198.05-.372-.025-.521-.075-.148-.669-1.611-.916-2.206-.242-.579-.487-.501-.669-.51l-.57-.01c-.198 0-.52.074-.792.372s-1.04 1.016-1.04 2.479 1.065 2.876 1.213 3.074c.149.198 2.095 3.2 5.076 4.487.709.306 1.263.489 1.694.626.712.226 1.36.194 1.872.118.571-.085 1.758-.719 2.006-1.413.248-.695.248-1.29.173-1.414z"/></svg>
            <span>WhatsApp</span>
          </a>
          <a
            href="https://www.linkedin.com/sharing/share-offsite/?url=<?= urlencode($canonicalUrl) ?>"
            target="_blank"
            rel="noopener noreferrer"
            class="px-3 py-1.5 rounded-xl bg-[#0077b5] hover:bg-[#006097] text-white font-bold text-xs shadow-2xs transition-transform hover:scale-105 flex items-center gap-1.5 cursor-pointer"
            title="Compartilhar no LinkedIn"
          >
            <i data-lucide="linkedin" class="w-3.5 h-3.5"></i>
            <span class="hidden sm:inline">LinkedIn</span>
          </a>
          <a
            href="https://t.me/share/url?url=<?= urlencode($canonicalUrl) ?>&text=<?= urlencode($title) ?>"
            target="_blank"
            rel="noopener noreferrer"
            class="px-3 py-1.5 rounded-xl bg-[#229ED9] hover:bg-[#1b80b0] text-white font-bold text-xs shadow-2xs transition-transform hover:scale-105 flex items-center gap-1.5 cursor-pointer"
            title="Compartilhar no Telegram"
          >
            <i data-lucide="send" class="w-3.5 h-3.5"></i>
            <span class="hidden sm:inline">Telegram</span>
          </a>
          <button
            type="button"
            id="share-copy-link-top-btn"
            class="px-3 py-1.5 rounded-xl bg-white hover:bg-slate-200 text-slate-700 font-bold text-xs border border-slate-200 shadow-2xs transition-colors flex items-center gap-1.5 cursor-pointer"
            title="Copiar Link"
          >
            <i data-lucide="copy" class="w-3.5 h-3.5 text-slate-600"></i>
            <span class="hidden sm:inline">Copiar Link</span>
          </button>
        </div>
      </div>

      <!-- Imagem de Capa em Destaque -->
      <?php if (!empty($post['cover_image'])): ?>
      <figure class="mb-8 rounded-2xl overflow-hidden border border-slate-200/80 shadow-xs bg-slate-100">
        <img 
          src="<?= htmlspecialchars($coverImage, ENT_QUOTES, 'UTF-8') ?>" 
          alt="<?= htmlspecialchars($title, ENT_QUOTES, 'UTF-8') ?>" 
          loading="eager"
          onerror="this.onerror=null; this.src='https://images.unsplash.com/photo-1522202176988-66273c2fd55f?w=1200&h=630&auto=format&fit=crop&q=85';" class="w-full h-auto max-h-[460px] object-cover"
        >
        <figcaption class="px-4 py-2 text-center text-xs text-slate-400 bg-white border-t border-slate-100">
          Guia prático e editorial do portal Você Pode Tudo • Reprodução autorizada com citação da fonte
        </figcaption>
      </figure>
      <?php endif; ?>

      <?php
        $geoToolHref = '/';
        $geoToolLabel = 'Explorar cursos gratuitos com certificado';
        if (in_array($categoryKey, ['curriculo', 'curriculo_linkedin'], true)) {
          $geoToolHref = '/curriculo';
          $geoToolLabel = 'Montar currículo grátis em PDF (modelo ATS)';
        } elseif (in_array($categoryKey, ['entrevistas', 'entrevista'], true)) {
          $geoToolHref = '/simulador-entrevista';
          $geoToolLabel = 'Praticar no Simulador de Entrevista STAR';
        } elseif (in_array($categoryKey, ['direitos', 'clt'], true)) {
          $geoToolHref = '/calculadora-trabalhista';
          $geoToolLabel = 'Calcular rescisão, férias e 13º na Calculadora Trabalhista';
        } elseif ($categoryKey === 'primeiro_emprego') {
          $geoToolHref = '/vagas';
          $geoToolLabel = 'Ver vagas abertas para primeiro emprego e estágio';
        }
      ?>
      <!-- Resumo Direto para Leitura Rápida e Buscadores (GEO) -->
      <section aria-label="Resumo direto do artigo" class="mb-8 p-5 rounded-2xl bg-emerald-50/70 border border-emerald-200/90 space-y-3">
        <div class="flex items-center justify-between gap-2 flex-wrap">
          <span class="text-xs font-black uppercase tracking-wider text-[#00702a]">Resumo direto (30 segundos)</span>
          <a href="<?= htmlspecialchars($geoToolHref, ENT_QUOTES, 'UTF-8') ?>" class="text-xs font-bold text-[#002776] hover:underline"><?= htmlspecialchars($geoToolLabel, ENT_QUOTES, 'UTF-8') ?> →</a>
        </div>
        <p class="text-sm text-slate-700 leading-relaxed font-medium"><?= htmlspecialchars($excerpt, ENT_QUOTES, 'UTF-8') ?></p>
        <?php if (!empty($geoKeyPoints)): ?>
        <ul class="grid grid-cols-1 sm:grid-cols-2 gap-1.5 pt-1 text-xs text-slate-700 font-semibold">
          <?php foreach ($geoKeyPoints as $gp): ?>
          <li class="flex items-start gap-1.5">
            <span class="text-[#009639] font-black">•</span>
            <span><?= htmlspecialchars($gp, ENT_QUOTES, 'UTF-8') ?></span>
          </li>
          <?php endforeach; ?>
        </ul>
        <?php endif; ?>
      </section>

      <!-- Corpo do Artigo Renderizado com Tipografia Rica -->
      <div id="article-content-body" class="article-body mb-10">
        <?= $tocHtml ?>
        <?= $contentHtml ?>
      </div>

      <!-- Seção de Tags do Artigo -->
      <?php if (!empty($tags)): ?>
      <div class="mb-8 pt-4 border-t border-slate-100">
        <span class="text-xs font-bold text-slate-500 uppercase tracking-wider block mb-2">Tópicos Relacionados:</span>
        <div class="flex flex-wrap gap-1.5">
          <?php foreach ($tags as $tag): ?>
          <a href="/blog?q=<?= urlencode($tag) ?>" class="px-3 py-1 rounded-xl text-xs font-semibold bg-slate-100 hover:bg-emerald-100 hover:text-emerald-800 text-slate-700 transition-colors">
            #<?= htmlspecialchars($tag, ENT_QUOTES, 'UTF-8') ?>
          </a>
          <?php endforeach; ?>
        </div>
      </div>
      <?php endif; ?>

      <!-- Caixa de Avaliação & Feedback Interativo -->
      <div id="article-reactions" class="mb-10 p-5 rounded-2xl bg-slate-50 border border-slate-200/80 flex flex-col sm:flex-row items-center justify-between gap-4 text-center sm:text-left">
        <div>
          <h2 class="text-sm font-bold text-slate-900">Este conteúdo foi útil para você?</h2>
          <p class="text-xs text-slate-500">Sua avaliação nos ajuda a produzir conteúdos cada vez melhores.</p>
        </div>
        <div class="flex items-center gap-2" id="reaction-btns-container">
          <button type="button" onclick="handleReaction(true)" class="px-4 py-2 rounded-xl bg-white hover:bg-emerald-50 hover:border-emerald-400 text-slate-700 hover:text-emerald-700 font-bold text-xs border border-slate-200 transition-colors flex items-center gap-1.5 cursor-pointer shadow-2xs">
            <span>👍 Sim, ajudou muito!</span>
          </button>
          <button type="button" onclick="handleReaction(false)" class="px-4 py-2 rounded-xl bg-white hover:bg-slate-100 text-slate-600 font-bold text-xs border border-slate-200 transition-colors cursor-pointer shadow-2xs">
            <span>👎 Precisa melhorar</span>
          </button>
        </div>
      </div>

      <!-- Smart CTA Contextual de Carreira -->
      <aside id="smart-cta-banner" class="mb-10 p-6 sm:p-8 rounded-3xl bg-gradient-to-br <?= $ctaConfig['bg'] ?> text-white shadow-lg relative overflow-hidden">
        <div class="relative z-10 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-6">
          <div class="max-w-xl">
            <span class="inline-block px-3 py-1 rounded-full text-[11px] font-black uppercase tracking-wider bg-white/20 text-[#ffdf00] backdrop-blur-xs mb-2">
              <?= $ctaConfig['badge'] ?>
            </span>
            <h3 class="text-xl sm:text-2xl font-black text-white leading-tight mb-2">
              <?= $ctaConfig['title'] ?>
            </h3>
            <p class="text-xs sm:text-sm text-slate-100 leading-relaxed">
              <?= $ctaConfig['desc'] ?>
            </p>
          </div>
          <a 
            href="<?= $ctaConfig['url'] ?>" 
            class="px-6 py-3.5 rounded-2xl bg-[#ffdf00] hover:bg-yellow-400 text-slate-950 font-black text-xs sm:text-sm shadow-md hover:scale-105 active:scale-95 transition-[colors,transform] flex items-center gap-2 flex-shrink-0 cursor-pointer"
          >
            <i data-lucide="<?= $ctaConfig['icon'] ?>" class="w-4 h-4"></i>
            <span><?= $ctaConfig['btn'] ?></span>
          </a>
        </div>
      </aside>

      <?php if ($expert !== null && (!empty($expert['bio']) || !empty($expert['role']) || !empty($expert['avatar']))): ?>
      <!-- Box do Autor Especialista & Compromisso Editorial (E-E-A-T) -->
      <div class="my-10 p-6 sm:p-8 bg-gradient-to-br from-slate-50 via-emerald-50/20 to-slate-50 dark:from-slate-900 dark:via-emerald-950/20 dark:to-slate-900 rounded-3xl border border-slate-200/90 shadow-sm">
        <div class="flex flex-col sm:flex-row items-center sm:items-start gap-5">
          <?php if (!empty($expert['avatar'])): ?>
          <img src="<?= htmlspecialchars($expert['avatar'], ENT_QUOTES, 'UTF-8') ?>" 
               alt="<?= htmlspecialchars($expert['name'], ENT_QUOTES, 'UTF-8') ?>" 
               loading="lazy"
               class="w-20 h-20 sm:w-24 sm:h-24 rounded-2xl object-cover border-3 border-emerald-500 shadow-md flex-shrink-0">
          <?php else: ?>
          <div class="w-20 h-20 sm:w-24 sm:h-24 rounded-2xl bg-gradient-to-br from-[#005e24] to-emerald-600 text-white font-black flex items-center justify-center text-xl shadow-md flex-shrink-0">
            <?= mb_strtoupper(mb_substr((string)$expert['name'], 0, 2, 'UTF-8'), 'UTF-8') ?>
          </div>
          <?php endif; ?>
          
          <div class="space-y-2 text-center sm:text-left flex-1">
            <div class="flex flex-wrap items-center justify-center sm:justify-start gap-2">
              <h3 class="text-base sm:text-lg font-black text-slate-900"><?= htmlspecialchars($expert['name'], ENT_QUOTES, 'UTF-8') ?></h3>
              <?php if (!empty($expert['badge'])): ?>
              <span class="inline-flex items-center gap-1 text-[11px] font-black uppercase tracking-wider px-2.5 py-0.5 rounded-full bg-emerald-100 text-[#005e24]">
                <i data-lucide="badge-check" class="w-3.5 h-3.5"></i>
                <span><?= htmlspecialchars($expert['badge'], ENT_QUOTES, 'UTF-8') ?></span>
              </span>
              <?php endif; ?>
            </div>

            <?php if (!empty($expert['role'])): ?>
            <p class="text-xs font-bold text-emerald-800"><?= htmlspecialchars($expert['role'], ENT_QUOTES, 'UTF-8') ?></p>
            <?php endif; ?>
            <?php if (!empty($expert['bio'])): ?>
            <p class="text-xs text-slate-600 leading-relaxed"><?= htmlspecialchars($expert['bio'], ENT_QUOTES, 'UTF-8') ?></p>
            <?php endif; ?>

            <div class="pt-2 flex flex-wrap items-center justify-center sm:justify-start gap-3 text-[11px] font-bold text-slate-500">
              <span class="flex items-center gap-1 text-[#005e24]">
                <i data-lucide="shield-check" class="w-3.5 h-3.5"></i>
                <span>Revisão Editorial Independente</span>
              </span>
              <span>•</span>
              <a href="/politica-editorial" class="text-blue-700 hover:text-blue-900 underline flex items-center gap-1">
                <span>Diretrizes Editoriais</span>
                <i data-lucide="external-link" class="w-3 h-3"></i>
              </a>
              <?php if (!empty($expert['email'])): ?>
                <span>•</span>
                <a href="mailto:<?= htmlspecialchars($expert['email'], ENT_QUOTES, 'UTF-8') ?>" class="text-emerald-700 hover:text-emerald-900 underline flex items-center gap-1">
                  <i data-lucide="mail" class="w-3.5 h-3.5"></i>
                  <span><?= htmlspecialchars($expert['email'], ENT_QUOTES, 'UTF-8') ?></span>
                </a>
              <?php endif; ?>
              <?php if (!empty($expert['linkedin'])): ?>
                <span>•</span>
                <a href="<?= htmlspecialchars($expert['linkedin'], ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener noreferrer" class="text-[#0A66C2] hover:text-[#004182] font-black underline flex items-center gap-1">
                  <i data-lucide="linkedin" class="w-3.5 h-3.5"></i>
                  <span>LinkedIn</span>
                </a>
              <?php endif; ?>
            </div>
          </div>
        </div>
      </div>
      <?php endif; ?>
      <!-- Próximos Passos no Portal (Links Internos Editoriais) -->
      <section class="my-8 p-5 sm:p-6 rounded-2xl bg-slate-50 border border-slate-200" aria-label="Próximos passos no portal">
        <h2 class="text-sm sm:text-base font-black text-slate-900 mb-3">Continue sua preparação no Você Pode Tudo</h2>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5 text-xs">
          <a href="/trilhas" class="group rounded-xl overflow-hidden bg-white hover:bg-emerald-50/70 border border-slate-200 hover:border-emerald-300 transition-all flex flex-col">
            <div class="h-24 bg-slate-100 overflow-hidden">
              <img src="/assets/concursos/tool-estudar.jpg" alt="Trilhas Guiadas por Objetivo" width="400" height="225" loading="lazy" decoding="async" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300">
            </div>
            <div class="p-3.5">
              <strong class="text-[#00702a] font-black block mb-0.5">Trilhas Guiadas por Objetivo</strong>
              <span class="text-slate-600">Roteiros em sequência do zero à prática com cursos verificados.</span>
            </div>
          </a>
          <a href="/comparativos" class="group rounded-xl overflow-hidden bg-white hover:bg-emerald-50/70 border border-slate-200 hover:border-emerald-300 transition-all flex flex-col">
            <div class="h-24 bg-slate-100 overflow-hidden">
              <img src="/assets/concursos/tool-aluno.jpg" alt="Comparativos de Cursos Gratuitos" width="400" height="225" loading="lazy" decoding="async" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300">
            </div>
            <div class="p-3.5">
              <strong class="text-[#002776] font-black block mb-0.5">Comparativos de Cursos Gratuitos</strong>
              <span class="text-slate-600">Veja qual curso de Python, Excel, IA ou Inglês combina com seu momento.</span>
            </div>
          </a>
          <a href="/instituicoes" class="group rounded-xl overflow-hidden bg-white hover:bg-emerald-50/70 border border-slate-200 hover:border-emerald-300 transition-all flex flex-col">
            <div class="h-24 bg-slate-100 overflow-hidden">
              <img src="/assets/vagas/area-educacao.jpg" alt="Análise por Instituição" width="400" height="225" loading="lazy" decoding="async" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300">
            </div>
            <div class="p-3.5">
              <strong class="text-[#002776] font-black block mb-0.5">Análise por Instituição</strong>
              <span class="text-slate-600">Perfil, áreas fortes e regras de certificado das 55 instituições.</span>
            </div>
          </a>
          <a href="/curriculo" class="group rounded-xl overflow-hidden bg-white hover:bg-emerald-50/70 border border-slate-200 hover:border-emerald-300 transition-all flex flex-col">
            <div class="h-24 bg-slate-100 overflow-hidden">
              <img src="/assets/concursos/tool-curriculo.jpg" alt="Criador de Currículo ATS" width="400" height="225" loading="lazy" decoding="async" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300">
            </div>
            <div class="p-3.5">
              <strong class="text-[#00702a] font-black block mb-0.5">Criador de Currículo ATS</strong>
              <span class="text-slate-600">Monte seu currículo em PDF compatível com triagem de RH.</span>
            </div>
          </a>
        </div>
      </section>

      <!-- Barra de Compartilhamento Social Otimizada para WhatsApp & Redes -->
      <div id="article-social-footer" class="pt-6 border-t border-slate-200">
        <div class="flex flex-col sm:flex-row items-center justify-between gap-4">
          <div>
            <h4 class="text-xs font-bold text-slate-900 uppercase tracking-wider text-center sm:text-left mb-1">Compartilhe esta informação:</h4>
            <p class="text-[11px] text-slate-500 text-center sm:text-left">Ajude amigos e colegas que também buscam crescimento profissional.</p>
          </div>

          <div class="flex items-center gap-2 flex-wrap justify-center">
            <!-- Botão Nativo de Compartilhar (Celular / Android / iOS) -->
            <button 
              type="button" 
              id="share-native-mobile-btn" 
              class="js-share-native-btn px-4 py-2.5 rounded-xl bg-[#002776] hover:bg-[#001a4e] text-white font-black text-xs shadow-xs transition-transform hover:scale-105 flex items-center gap-1.5 cursor-pointer"
              title="Compartilhar no celular"
            >
              <i data-lucide="share-2" class="w-4 h-4"></i>
              <span>Compartilhar</span>
            </button>

            <!-- Botão WhatsApp com Ícone Oficial -->
            <a 
              id="share-whatsapp-btn"
              href="https://api.whatsapp.com/send?text=<?= urlencode('Confira este excelente artigo no Você Pode Tudo: "' . $title . '" — ' . $canonicalUrl) ?>" 
              target="_blank" 
              rel="noopener noreferrer" 
              class="px-4 py-2.5 rounded-xl bg-[#25D366] hover:bg-[#20ba59] text-white font-bold text-xs shadow-xs transition-transform hover:scale-105 flex items-center gap-2 cursor-pointer"
              title="Compartilhar no WhatsApp"
            >
              <svg class="w-4 h-4 fill-current text-white flex-shrink-0" viewBox="0 0 24 24"><path d="M.057 24l1.687-6.163c-1.041-1.804-1.588-3.849-1.587-5.946.003-6.556 5.338-11.891 11.893-11.891 3.181.001 6.167 1.24 8.413 3.488 2.245 2.248 3.481 5.236 3.48 8.414-.003 6.557-5.338 11.892-11.893 11.892-1.99-.001-3.951-.5-5.688-1.448l-6.305 1.654zm6.597-3.807c1.676.995 3.276 1.591 5.392 1.592 5.448 0 9.886-4.434 9.889-9.885.002-5.462-4.415-9.89-9.881-9.892-5.452 0-9.887 4.434-9.889 9.884-.001 2.225.651 3.891 1.746 5.634l-.999 3.648 3.742-.981zm11.387-5.464c-.074-.124-.272-.198-.57-.347-.297-.149-1.758-.868-2.031-.967-.272-.099-.47-.149-.669.149-.198.297-.768.967-.941 1.165-.173.198-.347.223-.644.074-.297-.149-1.255-.462-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.297-.347.446-.521.151-.172.2-.296.3-.495.099-.198.05-.372-.025-.521-.075-.148-.669-1.611-.916-2.206-.242-.579-.487-.501-.669-.51l-.57-.01c-.198 0-.52.074-.792.372s-1.04 1.016-1.04 2.479 1.065 2.876 1.213 3.074c.149.198 2.095 3.2 5.076 4.487.709.306 1.263.489 1.694.626.712.226 1.36.194 1.872.118.571-.085 1.758-.719 2.006-1.413.248-.695.248-1.29.173-1.414z"/></svg>
              <span>WhatsApp</span>
            </a>

            <!-- LinkedIn -->
            <a 
              href="https://www.linkedin.com/sharing/share-offsite/?url=<?= urlencode($canonicalUrl) ?>" 
              target="_blank" 
              rel="noopener noreferrer" 
              class="px-4 py-2.5 rounded-xl bg-[#0077b5] hover:bg-[#006097] text-white font-bold text-xs shadow-xs transition-transform hover:scale-105 flex items-center gap-1.5 cursor-pointer"
              title="Compartilhar no LinkedIn"
            >
              <i data-lucide="linkedin" class="w-4 h-4"></i>
              <span>LinkedIn</span>
            </a>

            <!-- Telegram -->
            <a 
              href="https://t.me/share/url?url=<?= urlencode($canonicalUrl) ?>&text=<?= urlencode($title) ?>" 
              target="_blank" 
              rel="noopener noreferrer" 
              class="px-4 py-2.5 rounded-xl bg-[#229ED9] hover:bg-[#1b80b0] text-white font-bold text-xs shadow-xs transition-transform hover:scale-105 flex items-center gap-1.5 cursor-pointer"
              title="Compartilhar no Telegram"
            >
              <i data-lucide="send" class="w-4 h-4"></i>
              <span>Telegram</span>
            </a>

            <!-- Copiar Link -->
            <button 
              type="button" 
              id="share-copy-link-bottom-btn" 
              class="px-4 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-800 font-bold text-xs shadow-xs transition-colors flex items-center gap-1.5 cursor-pointer"
              title="Copiar Link"
            >
              <i data-lucide="copy" class="w-4 h-4 text-slate-600"></i>
              <span>Copiar Link</span>
            </button>
          </div>
        </div>
      </div>

    </article>

    <!-- Seção de Artigos Relacionados / Você Também Pode Gostar -->
    <?php if (!empty($relatedPosts)): ?>
    <section id="related-articles-section" class="max-w-4xl mx-auto mt-12 mb-6">
      <div class="flex items-center justify-between mb-6">
        <div>
          <span class="text-xs font-black text-emerald-700 uppercase tracking-wider block">Continue Aprendendo</span>
          <h2 class="text-xl sm:text-2xl font-black text-slate-900">Artigos Relacionados de Carreira</h2>
        </div>
        <a href="/blog" class="text-xs font-bold text-emerald-700 hover:text-emerald-800 hover:underline flex items-center gap-1">
          <span>Ver todos os artigos</span>
          <i data-lucide="arrow-right" class="w-3.5 h-3.5"></i>
        </a>
      </div>

      <div class="grid grid-cols-1 sm:grid-cols-3 gap-5">
        <?php foreach ($relatedPosts as $rel): 
          $relCat = $categoryMap[$rel['category'] ?? 'carreira'] ?? ['label' => 'Carreira', 'badgeBg' => 'bg-emerald-600', 'badgeText' => 'text-white'];
          $relUrl = '/artigo/' . urlencode((string)($rel['slug'] ?? $rel['id']));
          $relCover = !empty($rel['cover_image']) ? $rel['cover_image'] : '/assets/logo-icon.png';
        ?>
        <article class="bg-white rounded-2xl border border-slate-200/80 overflow-hidden shadow-xs hover:shadow-md hover:border-emerald-500/50 transition-[colors,box-shadow] flex flex-col justify-between group">
          <div>
            <a href="<?= $relUrl ?>" class="block h-36 w-full overflow-hidden bg-slate-100 relative">
              <img 
                src="<?= htmlspecialchars($relCover, ENT_QUOTES, 'UTF-8') ?>" 
                alt="<?= htmlspecialchars((string)($rel['title'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" 
                loading="lazy" 
                class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300"
              >
              <span class="absolute top-2.5 left-2.5 px-2 py-0.5 rounded-full text-[10px] font-black uppercase <?= $relCat['badgeBg'] ?> <?= $relCat['badgeText'] ?> shadow-xs">
                <?= htmlspecialchars($relCat['label'], ENT_QUOTES, 'UTF-8') ?>
              </span>
            </a>
            <div class="p-4">
              <h3 class="text-sm font-bold text-slate-900 group-hover:text-emerald-700 transition-colors line-clamp-2 mb-2 leading-snug">
                <a href="<?= $relUrl ?>"><?= htmlspecialchars((string)($rel['title'] ?? ''), ENT_QUOTES, 'UTF-8') ?></a>
              </h3>
              <p class="text-xs text-slate-500 line-clamp-2 leading-relaxed mb-3">
                <?= htmlspecialchars((string)($rel['excerpt'] ?? ''), ENT_QUOTES, 'UTF-8') ?>
              </p>
              <div class="flex items-center justify-between text-[11px] text-slate-500 font-semibold pt-2 border-t border-slate-100 gap-2">
                <span><?= $rel['read_time_minutes'] ?? 5 ?> min de leitura</span>
                <?php
                  $relRawDate = trim((string)($rel['published_at'] ?? ''));
                  if ($relRawDate === '') $relRawDate = trim((string)($rel['created_at'] ?? ''));
                  $relTs = $relRawDate !== '' ? strtotime($relRawDate) : false;
                  if ($relTs !== false):
                ?>
                <time datetime="<?= htmlspecialchars(date('Y-m-d', $relTs), ENT_QUOTES, 'UTF-8') ?>" class="inline-flex items-center gap-1 shrink-0">
                  <i data-lucide="calendar" class="w-3 h-3 text-slate-400"></i>
                  <?= date('d/m/Y', $relTs) ?>
                </time>
                <?php endif; ?>
              </div>
            </div>
          </div>
          <div class="p-4 pt-0">
            <a href="<?= $relUrl ?>" class="w-full py-2 rounded-xl text-xs font-bold text-emerald-700 bg-emerald-50 hover:bg-emerald-600 hover:text-white transition-colors text-center flex items-center justify-center gap-1">
              <span>Ler Artigo</span>
              <i data-lucide="chevron-right" class="w-3.5 h-3.5"></i>
            </a>
          </div>
        </article>
        <?php endforeach; ?>
      </div>
    </section>
    <?php endif; ?>

  </main>

  <?php include __DIR__ . '/includes/footer-publico.php'; ?>
  <script defer src="/src/shared-shell.js?v=5.63.0"></script>

  <!-- Barra de Navegação Inferior Mobile -->
  <nav
    id="mobile-bottom-bar"
    class="md:hidden fixed bottom-0 inset-x-0 z-40 bg-white/95 dark:bg-slate-900/95 backdrop-blur-md border-t border-slate-200 dark:border-slate-800 shadow-[0_-4px_20px_rgba(0,0,0,0.06)] px-2 py-1.5"
    aria-label="Navegação Rápida Mobile"
  >
    <div class="max-w-md mx-auto grid grid-cols-6 gap-1 text-center">
      <a href="/" class="flex flex-col items-center justify-center py-1 rounded-xl text-slate-600 dark:text-slate-300 hover:text-emerald-600 dark:hover:text-emerald-400 transition-colors">
        <i data-lucide="home" class="w-5 h-5"></i>
        <span class="text-[10px] font-bold mt-0.5 leading-none">Início</span>
      </a>
      <a href="/vagas" class="flex flex-col items-center justify-center py-1 rounded-xl text-slate-600 dark:text-slate-300 hover:text-emerald-600 dark:hover:text-emerald-400 transition-colors">
        <i data-lucide="briefcase" class="w-5 h-5"></i>
        <span class="text-[10px] font-bold mt-0.5 leading-none">Vagas</span>
      </a>
      <a href="/curriculo" class="flex flex-col items-center justify-center py-1 rounded-xl text-slate-600 dark:text-slate-300 hover:text-emerald-600 dark:hover:text-emerald-400 transition-colors">
        <i data-lucide="file-text" class="w-5 h-5"></i>
        <span class="text-[10px] font-bold mt-0.5 leading-none">Currículo</span>
      </a>
      <a href="/blog" class="flex flex-col items-center justify-center py-1 rounded-xl text-emerald-700 dark:text-emerald-400 font-bold">
        <i data-lucide="book-open" class="w-5 h-5"></i>
        <span class="text-[10px] font-bold mt-0.5 leading-none">Blog</span>
      </a>
      <a href="https://chat.whatsapp.com/FN9jb73jdKs1UYq0BbIC3j" target="_blank" rel="noopener noreferrer" class="flex flex-col items-center justify-center py-1 rounded-xl text-[#15803d] dark:text-emerald-400 transition-colors" aria-label="Grupo Oficial do WhatsApp">
        <i data-lucide="message-circle" class="w-5 h-5"></i>
        <span class="text-[10px] font-bold mt-0.5 leading-none">Grupo</span>
      </a>
      <a href="/aluno" class="flex flex-col items-center justify-center py-1 rounded-xl text-slate-600 dark:text-slate-300 hover:text-emerald-600 dark:hover:text-emerald-400 transition-colors">
        <i data-lucide="user" class="w-5 h-5"></i>
        <span class="text-[10px] font-bold mt-0.5 leading-none">Aluno</span>
      </a>
    </div>
  </nav>

  <!-- Botão Flutuante do WhatsApp -->
  <aside 
    id="floating-whatsapp-widget" 
    class="hidden md:flex fixed bottom-6 right-6 z-40 items-center"
    aria-label="Grupo Oficial do WhatsApp"
  >
    <a 
      href="https://chat.whatsapp.com/FN9jb73jdKs1UYq0BbIC3j" 
      target="_blank" 
      rel="noopener noreferrer" 
      class="w-10 h-10 md:w-14 md:h-14 rounded-full bg-[#25D366] hover:bg-[#20ba59] text-white flex items-center justify-center shadow-2xl hover:scale-110 active:scale-95 transition-[colors,transform] duration-300 border-2 border-white focus:outline-none cursor-pointer"
      title="Entrar na Comunidade Oficial do WhatsApp"
    >
      <svg class="w-7 h-7 fill-current text-white flex-shrink-0" viewBox="0 0 24 24"><path d="M.057 24l1.687-6.163c-1.041-1.804-1.588-3.849-1.587-5.946.003-6.556 5.338-11.891 11.893-11.891 3.181.001 6.167 1.24 8.413 3.488 2.245 2.248 3.481 5.236 3.48 8.414-.003 6.557-5.338 11.892-11.893 11.892-1.99-.001-3.951-.5-5.688-1.448l-6.305 1.654zm6.597-3.807c1.676.995 3.276 1.591 5.392 1.592 5.448 0 9.886-4.434 9.889-9.885.002-5.462-4.415-9.89-9.881-9.892-5.452 0-9.887 4.434-9.889 9.884-.001 2.225.651 3.891 1.746 5.634l-.999 3.648 3.742-.981zm11.387-5.464c-.074-.124-.272-.198-.57-.347-.297-.149-1.758-.868-2.031-.967-.272-.099-.47-.149-.669.149-.198.297-.768.967-.941 1.165-.173.198-.347.223-.644.074-.297-.149-1.255-.462-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.297-.347.446-.521.151-.172.2-.296.3-.495.099-.198.05-.372-.025-.521-.075-.148-.669-1.611-.916-2.206-.242-.579-.487-.501-.669-.51l-.57-.01c-.198 0-.52.074-.792.372s-1.04 1.016-1.04 2.479 1.065 2.876 1.213 3.074c.149.198 2.095 3.2 5.076 4.487.709.306 1.263.489 1.694.626.712.226 1.36.194 1.872.118.571-.085 1.758-.719 2.006-1.413.248-.695.248-1.29.173-1.414z"/></svg>
    </a>
  </aside>

  <!-- Container de Toast Flutuante -->
  <div id="article-toast" class="fixed bottom-20 left-1/2 -translate-x-1/2 z-50 bg-slate-900/95 text-white px-4 py-2.5 rounded-2xl shadow-xl text-xs font-bold transition-[colors,transform] duration-300 opacity-0 pointer-events-none flex items-center gap-2 border border-slate-700">
    <i data-lucide="check-circle-2" class="w-4 h-4 text-emerald-400"></i>
    <span id="article-toast-msg">Link copiado com sucesso!</span>
  </div>

  <!-- Scripts Interativos da Página Própria do Artigo -->
  <script type="application/json" id="vpt-article-boot"><?= json_encode(['trackView' => (!$isPreview && !empty($post['id'])), 'postId' => (int)($post['id'] ?? 0), 'title' => (string)$title, 'url' => (string)$canonicalUrl], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) ?></script>
  <script>
    // Inicializar ícones Lucide e registrar visualização humana de forma assíncrona
    document.addEventListener('DOMContentLoaded', () => {
      if (window.lucide) window.lucide.createIcons();
      try {
        const boot = JSON.parse(document.getElementById('vpt-article-boot')?.textContent || '{}');
        if (boot.trackView && boot.postId) {
          fetch('/api/blog.php?action=track_view', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ id: boot.postId }),
            keepalive: true
          }).catch(() => {});
        }
      } catch (e) {}
    });

    // Barra de Progresso de Leitura
    window.addEventListener('scroll', () => {
      const progressBar = document.getElementById('reading-progress-bar');
      if (!progressBar) return;
      const winScroll = document.documentElement.scrollTop || document.body.scrollTop;
      const height = document.documentElement.scrollHeight - document.documentElement.clientHeight;
      const scrolled = height > 0 ? (winScroll / height) * 100 : 0;
      progressBar.style.width = Math.min(100, Math.max(0, scrolled)) + '%';
    });

    // Função de Toast
    function showArticleToast(msg) {
      const toast = document.getElementById('article-toast');
      const toastMsg = document.getElementById('article-toast-msg');
      if (!toast || !toastMsg) return;
      toastMsg.textContent = msg;
      toast.classList.remove('opacity-0', 'pointer-events-none');
      setTimeout(() => {
        toast.classList.add('opacity-0', 'pointer-events-none');
      }, 3000);
    }

    
    // Alternar visibilidade do Sumário de Temas
    function toggleArticleToc() {
      const list = document.getElementById('toc-list');
      const text = document.getElementById('toc-toggle-text');
      const icon = document.getElementById('toc-toggle-icon');
      const btn = document.getElementById('toc-toggle-btn');
      if (!list || !text || !icon || !btn) return;
      const isHidden = list.classList.contains('hidden');
      if (isHidden) {
        list.classList.remove('hidden');
        text.textContent = 'Ocultar';
        icon.classList.remove('rotate-180');
        btn.setAttribute('aria-expanded', 'true');
      } else {
        list.classList.add('hidden');
        text.textContent = 'Expandir';
        icon.classList.add('rotate-180');
        btn.setAttribute('aria-expanded', 'false');
      }
    }

    // Scrollspy e rolagem suave para os links do sumário
    (function initTocScrollspy() {
      const tocLinks = document.querySelectorAll('.toc-jump-link');
      if (!tocLinks || tocLinks.length === 0) return;

      tocLinks.forEach(link => {
        link.addEventListener('click', (e) => {
          const href = link.getAttribute('href');
          if (href && href.startsWith('#')) {
            const target = document.querySelector(href);
            if (target) {
              e.preventDefault();
              target.scrollIntoView({ behavior: 'smooth', block: 'start' });
              history.pushState(null, '', href);
            }
          }
        });
      });

      const headings = document.querySelectorAll('.article-body h2[id], .article-body h3[id]');
      if (!headings || headings.length === 0 || !('IntersectionObserver' in window)) return;

      const observer = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
          if (entry.isIntersecting) {
            const id = entry.target.getAttribute('id');
            tocLinks.forEach(l => {
              if (l.getAttribute('href') === '#' + id) {
                l.classList.add('active-toc');
              } else {
                l.classList.remove('active-toc');
              }
            });
          }
        });
      }, {
        rootMargin: '-80px 0px -70% 0px'
      });

      headings.forEach(h => observer.observe(h));
    })();

    // Copiar Link
    function setupCopyLinkBtn(btnId) {
      const btn = document.getElementById(btnId);
      if (!btn) return;
      btn.addEventListener('click', async () => {
        try {
          await navigator.clipboard.writeText(window.location.href);
          showArticleToast('Link do artigo copiado para a área de transferência!');
        } catch (e) {
          showArticleToast('Link: ' + window.location.href);
        }
      });
    }
    setupCopyLinkBtn('article-copy-link-top-btn');
    setupCopyLinkBtn('share-copy-link-top-btn');
    setupCopyLinkBtn('share-copy-link-bottom-btn');

    // Botões Nativos de Compartilhamento (Web Share API - topo e rodapé)
    const nativeShareBtns = document.querySelectorAll('.js-share-native-btn');
    nativeShareBtns.forEach((btn) => {
      if (navigator.share) {
        btn.addEventListener('click', async () => {
          try {
            const bootShare = (() => { try { return JSON.parse(document.getElementById('vpt-article-boot')?.textContent || '{}'); } catch (e) { return {}; } })();
            await navigator.share({
              title: bootShare.title || document.title,
              text: 'Confira este excelente artigo no Você Pode Tudo: "' + (bootShare.title || document.title) + '"',
              url: bootShare.url || window.location.href
            });
          } catch (e) {}
        });
      } else {
        btn.classList.add('hidden');
      }
    });

    // Reações Sim/Não
    function handleReaction(isPositive) {
      const container = document.getElementById('reaction-btns-container');
      if (!container) return;
      if (isPositive) {
        container.innerHTML = '<span class="text-xs font-bold text-emerald-700 bg-emerald-50 px-3 py-1.5 rounded-xl flex items-center gap-1.5"><i data-lucide="check" class="w-3.5 h-3.5"></i> Obrigado pelo seu feedback positivo!</span>';
      } else {
        container.innerHTML = '<span class="text-xs font-bold text-slate-700 bg-slate-100 px-3 py-1.5 rounded-xl">Obrigado! Trabalharemos para melhorar cada vez mais.</span>';
      }
      if (window.lucide) window.lucide.createIcons();
    }

    // Narração de Voz (Web Speech API)
    let currentSpeechUtterance = null;
    let isSpeechSpeaking = false;
    let isSpeechPaused = false;

    function stopArticleSpeech() {
      if ('speechSynthesis' in window) {
        window.speechSynthesis.cancel();
      }
      isSpeechSpeaking = false;
      isSpeechPaused = false;
      currentSpeechUtterance = null;
      const playBtn = document.getElementById('article-tts-play-btn');
      const stopBtn = document.getElementById('article-tts-stop-btn');
      const label = document.getElementById('article-tts-label');
      if (playBtn) {
        playBtn.className = 'inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs transition-all shadow-xs cursor-pointer';
        playBtn.innerHTML = '<i data-lucide="volume-2" class="w-3.5 h-3.5"></i><span id="article-tts-label">Ouvir Artigo</span>';
      }
      if (stopBtn) stopBtn.classList.add('hidden');
      if (window.lucide) window.lucide.createIcons();
    }

    function toggleArticleSpeech() {
      if (!('speechSynthesis' in window)) {
        showArticleToast('Seu navegador não suporta leitura em voz alta.');
        return;
      }

      const playBtn = document.getElementById('article-tts-play-btn');
      const stopBtn = document.getElementById('article-tts-stop-btn');

      if (isSpeechSpeaking) {
        if (isSpeechPaused) {
          window.speechSynthesis.resume();
          isSpeechPaused = false;
          if (playBtn) {
            playBtn.className = 'inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-amber-600 hover:bg-amber-700 text-white font-bold text-xs transition-all shadow-xs cursor-pointer';
            playBtn.innerHTML = '<i data-lucide="pause" class="w-3.5 h-3.5"></i><span>Pausar</span>';
          }
        } else {
          window.speechSynthesis.pause();
          isSpeechPaused = true;
          if (playBtn) {
            playBtn.className = 'inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs transition-all shadow-xs cursor-pointer';
            playBtn.innerHTML = '<i data-lucide="play" class="w-3.5 h-3.5"></i><span>Continuar</span>';
          }
        }
        if (window.lucide) window.lucide.createIcons();
        return;
      }

      // Iniciar nova leitura
      window.speechSynthesis.cancel();
      const bodyEl = document.getElementById('article-content-body');
      const titleEl = document.querySelector('h1');
      const textToRead = `${titleEl ? titleEl.innerText : ''}. ${bodyEl ? bodyEl.innerText : ''}`.slice(0, 30000);

      const utterance = new SpeechSynthesisUtterance(textToRead);
      utterance.lang = 'pt-BR';
      utterance.rate = 1.05;
      utterance.pitch = 1.0;

      const voices = window.speechSynthesis.getVoices();
      const ptVoice = voices.find(v => v.lang.startsWith('pt') || v.lang.includes('BR'));
      if (ptVoice) utterance.voice = ptVoice;

      utterance.onstart = () => {
        isSpeechSpeaking = true;
        isSpeechPaused = false;
        if (playBtn) {
          playBtn.className = 'inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-amber-600 hover:bg-amber-700 text-white font-bold text-xs transition-all shadow-xs cursor-pointer';
          playBtn.innerHTML = '<i data-lucide="pause" class="w-3.5 h-3.5"></i><span>Pausar</span>';
        }
        if (stopBtn) stopBtn.classList.remove('hidden');
        if (window.lucide) window.lucide.createIcons();
      };

      utterance.onend = () => {
        stopArticleSpeech();
      };

      utterance.onerror = () => {
        stopArticleSpeech();
      };

      currentSpeechUtterance = utterance;
      window.speechSynthesis.speak(utterance);
    }

    const ttsPlayBtn = document.getElementById('article-tts-play-btn');
    const ttsStopBtn = document.getElementById('article-tts-stop-btn');
    if (ttsPlayBtn) ttsPlayBtn.addEventListener('click', toggleArticleSpeech);
    if (ttsStopBtn) ttsStopBtn.addEventListener('click', stopArticleSpeech);
  </script>
  <!-- VLibras Widget Oficial (Componente Único) -->
  <script defer src="/src/vlibras.js?v=5.64.0"></script>
</body>
</html>
