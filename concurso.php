<?php
/**
 * concurso.php - Página Oficial Dedicada do Concurso Público (SSR, SEO & Conversão)
 * Portal Você Pode Tudo — vocepodetudo.com
 */

declare(strict_types=1);

$rawSlug = trim((string)($_GET['slug'] ?? ''));
if ($rawSlug === '') {
    $uriPath = parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH) ?: '';
    if (preg_match('#^/concurso/([a-zA-Z0-9_-]+)#i', $uriPath, $m)) {
        $rawSlug = $m[1];
    }
}
$slug = preg_replace('/[^a-z0-9-]/', '', strtolower($rawSlug));

require_once __DIR__ . '/api/config.php';

function concEscape(mixed $val): string {
    $decoded = html_entity_decode((string)($val ?? ''), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    return htmlspecialchars($decoded, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function concPlain(mixed $val): string {
    $decoded = html_entity_decode(strip_tags((string)($val ?? '')), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    return trim((string)preg_replace('/\s+/', ' ', $decoded));
}

function concNorm(string $text): string {
    $lower = mb_strtolower($text, 'UTF-8');
    $map = [
        'á' => 'a', 'à' => 'a', 'â' => 'a', 'ã' => 'a', 'ä' => 'a',
        'é' => 'e', 'è' => 'e', 'ê' => 'e', 'ë' => 'e',
        'í' => 'i', 'ì' => 'i', 'î' => 'i', 'ï' => 'i',
        'ó' => 'o', 'ò' => 'o', 'ô' => 'o', 'õ' => 'o', 'ö' => 'o',
        'ú' => 'u', 'ù' => 'u', 'û' => 'u', 'ü' => 'u',
        'ç' => 'c', 'ñ' => 'n'
    ];
    return trim((string)preg_replace('/\s+/', ' ', strtr($lower, $map)));
}

function concFormatDateBR(?string $iso): string {
    $val = trim((string)($iso ?? ''));
    if (preg_match('/^(\d{4})-(\d{2})-(\d{2})/', $val, $m)) {
        return "{$m[3]}/{$m[2]}/{$m[1]}";
    }
    return '';
}

function concResolveImage(array $item): string {
    $raw = trim((string)($item['image_url'] ?? ''));
    if ($raw !== '' && (strpos($raw, '/assets/') === 0 || preg_match('#^https?://#i', $raw))) {
        return $raw;
    }
    $itemSlug = preg_replace('/[^a-z0-9-]/', '', strtolower(trim((string)($item['slug'] ?? ''))));
    if ($itemSlug !== '' && file_exists(__DIR__ . '/assets/concursos/' . $itemSlug . '.jpg')) {
        return '/assets/concursos/' . $itemSlug . '.jpg';
    }
    return '/assets/concursos/default.jpg';
}

function concResolveItem(array $item): array {
    $today = date('Y-m-d');
    $reg = trim((string)($item['registration_end'] ?? ''));
    $regIso = preg_match('/^(\d{4}-\d{2}-\d{2})/', $reg, $m) ? $m[1] : null;
    $rawStatus = strtolower(trim((string)($item['status'] ?? 'previsto')));
    if (!in_array($rawStatus, ['aberto', 'previsto', 'encerrado'], true)) {
        $rawStatus = 'previsto';
    }
    $eff = $rawStatus;
    $daysLeft = null;
    if ($regIso !== null) {
        if ($regIso < $today) {
            $eff = 'encerrado';
        } else {
            $daysLeft = max(0, (int)floor((strtotime($regIso . ' 23:59:59') - time()) / 86400));
        }
    }
    $item['registration_end'] = $regIso;
    $item['effective_status'] = $eff;
    $item['days_left'] = $daysLeft;
    $item['image_url'] = concResolveImage($item);
    if (is_string($item['skills'] ?? null)) {
        $dec = json_decode($item['skills'], true);
        $item['skills'] = is_array($dec) ? $dec : [];
    } elseif (!is_array($item['skills'] ?? null)) {
        $item['skills'] = [];
    }
    return $item;
}

$allConcursos = [];
$pdo = function_exists('tryGetDBConnection') ? tryGetDBConnection() : null;
if ($pdo) {
    try {
        $rows = $pdo->query("SELECT * FROM `public_concursos` ORDER BY id DESC")->fetchAll(PDO::FETCH_ASSOC);
        if (is_array($rows) && !empty($rows)) {
            $allConcursos = $rows;
        }
    } catch (Throwable $e) {}
}

if (empty($allConcursos)) {
    foreach ([__DIR__ . '/api/cache_concursos.json', __DIR__ . '/api/seed_concursos.json'] as $path) {
        if (!file_exists($path)) continue;
        $raw = @file_get_contents($path);
        if (!$raw) continue;
        $decoded = json_decode((string)preg_replace('/^\xEF\xBB\xBF/', '', $raw), true);
        if (is_array($decoded) && !empty($decoded)) {
            $allConcursos = $decoded;
            break;
        }
    }
}

$allConcursos = array_map('concResolveItem', $allConcursos);
$concurso = null;
foreach ($allConcursos as $item) {
    if (($item['slug'] ?? '') === $slug) {
        $concurso = $item;
        break;
    }
}

if (!$concurso) {
    http_response_code(404);
    header('Cache-Control: no-cache, no-store, must-revalidate, max-age=0');
    header('X-Robots-Tag: noindex, follow');
    ?>
    <!DOCTYPE html>
    <html lang="pt-BR" class="scroll-smooth">
    <head>
      <meta charset="UTF-8">
      <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
      <title>Concurso Não Encontrado — Você Pode Tudo</title>
      <meta name="robots" content="noindex, follow">
      <link rel="icon" type="image/png" sizes="32x32" href="/assets/logo-icon.png">
      <link rel="stylesheet" href="/src/tailwind.css?v=5.64.0">
      <link rel="stylesheet" href="/src/style.min.css?v=5.74.0">
      <script defer src="https://unpkg.com/lucide@0.344.0/dist/umd/lucide.min.js" integrity="sha384-tTkFttkBclaU1cloKwOi9xk3pbao3VZxTjLNBt8iFABWDBQibbAbWpVmO28zMuxq" crossorigin="anonymous" referrerpolicy="no-referrer"></script>
    </head>
    <body class="bg-slate-50 text-slate-800 font-sans min-h-screen flex flex-col justify-between antialiased">
      <?php $vptActiveNav = 'concursos'; $vptHeaderSublabel = 'Concursos Públicos'; include __DIR__ . '/includes/header-publico.php'; ?>
      <main class="max-w-2xl mx-auto px-4 py-16 text-center flex-1 flex flex-col items-center justify-center">
        <div class="w-16 h-16 rounded-2xl bg-blue-50 text-[#002776] border border-blue-200 flex items-center justify-center mb-5">
          <i data-lucide="landmark" class="w-8 h-8"></i>
        </div>
        <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 mb-3">Concurso não encontrado</h1>
        <p class="text-sm text-slate-600 mb-6">Veja os editais ativos e previstos ou consulte nosso guia de preparação.</p>
        <div class="flex flex-wrap gap-3 justify-center">
          <a href="/concursos" class="px-5 py-2.5 rounded-xl font-bold text-sm bg-[#002776] text-white">Ver Concursos Ativos</a>
          <a href="/como-estudar-para-concursos" class="px-5 py-2.5 rounded-xl font-bold text-sm bg-white border border-slate-200 text-slate-800">Como Estudar</a>
        </div>
      </main>
      <?php include __DIR__ . '/includes/footer-publico.php'; ?>
      <script defer src="/src/shared-shell.js?v=5.63.0"></script>
      <script defer src="/src/vlibras.js?v=5.64.0"></script>
    </body>
    </html>
    <?php
    exit;
}

$effStatus = $concurso['effective_status'];
$isClosed = ($effStatus === 'encerrado');
$isOpen = ($effStatus === 'aberto');

$eduLabels = [
    'medio' => 'Nível Médio',
    'superior' => 'Nível Superior',
    'medio_superior' => 'Nível Médio e Superior'
];
$sphereLabels = [
    'federal' => 'Federal',
    'estadual' => 'Estadual',
    'municipal' => 'Municipal'
];

$title = concPlain($concurso['title'] ?? 'Concurso Público');
$organ = concPlain($concurso['organ'] ?? 'Órgão Público');
$board = concPlain($concurso['board'] ?? 'A definir');
$eduLabel = $eduLabels[$concurso['education'] ?? 'medio_superior'] ?? 'Médio e Superior';
$sphereLabel = $sphereLabels[$concurso['sphere'] ?? 'federal'] ?? 'Nacional';
$uf = concPlain($concurso['uf'] ?? 'Nacional');
$vacancies = concPlain($concurso['vacancies'] ?? 'A definir');
$salary = concPlain($concurso['salary'] ?? 'A definir');
$summary = concPlain($concurso['summary'] ?? '');
$requirements = concPlain($concurso['requirements'] ?? '');
$skills = is_array($concurso['skills'] ?? null) ? $concurso['skills'] : [];
$regEndBR = concFormatDateBR($concurso['registration_end'] ?? null);
$examDateBR = concFormatDateBR($concurso['exam_date'] ?? null);
$verifiedBR = concFormatDateBR($concurso['verified_at'] ?? null);
$officialUrl = trim((string)($concurso['official_url'] ?? ''));
$hasOfficialUrl = (bool)preg_match('#^https?://#i', $officialUrl);
$urlLabel = concPlain($concurso['url_label'] ?? 'Página da banca / órgão');
$concursoImageUrl = concResolveImage($concurso);
$concursoOgImageUrl = preg_match('#^https?://#i', $concursoImageUrl)
    ? $concursoImageUrl
    : ('https://vocepodetudo.com' . $concursoImageUrl);
$canonicalUrl = 'https://vocepodetudo.com/concurso/' . rawurlencode($slug);

$statusBadgeText = $isOpen ? 'Inscrições Abertas' : ($isClosed ? 'Inscrições Encerradas' : 'Previsto / Em Acompanhamento');
$statusBadgeClass = $isOpen
    ? 'bg-emerald-50 text-[#00702a] border-emerald-200'
    : ($isClosed ? 'bg-slate-100 text-slate-600 border-slate-300' : 'bg-amber-50 text-amber-800 border-amber-200');

// Cursos gratuitos relacionados às matérias e habilidades do concurso
$coursesCatalog = [];
foreach ([__DIR__ . '/api/cache_courses.json', __DIR__ . '/api/seed_courses.json'] as $cPath) {
    if (!file_exists($cPath)) continue;
    $rawC = @file_get_contents($cPath);
    if (!$rawC) continue;
    $decC = json_decode((string)preg_replace('/^\xEF\xBB\xBF/', '', $rawC), true);
    if (is_array($decC) && !empty($decC)) {
        $coursesCatalog = $decC;
        break;
    }
}

$concHaystack = concNorm($title . ' ' . $organ . ' ' . $summary . ' ' . implode(' ', $skills));
$concTokens = array_values(array_unique(array_filter(
    preg_split('/[^a-z0-9]+/', $concHaystack) ?: [],
    static fn(string $t): bool => strlen($t) >= 4 && !in_array($t, ['para', 'como', 'nivel', 'concurso', 'brasil', 'edital', 'area'], true)
)));

$scoredCourses = [];
foreach ($coursesCatalog as $c) {
    if (!is_array($c) || empty($c['isActive']) || empty($c['id']) || empty($c['title'])) continue;
    $cCat = strtolower(trim((string)($c['category'] ?? '')));
    $cTags = is_array($c['tags'] ?? null) ? implode(' ', $c['tags']) : '';
    $cText = concNorm(($c['title'] ?? '') . ' ' . ($c['description'] ?? '') . ' ' . ($c['categoryName'] ?? '') . ' ' . $cTags);
    $rel = 0.0;
    if ($cCat === 'concursos') $rel += 7.0;
    if (in_array($cCat, ['gestao', 'financas', 'produtividade', 'tecnologia'], true)) $rel += 2.0;
    $hits = 0;
    foreach ($concTokens as $tok) {
        if (strpos($cText, $tok) !== false) {
            $rel += 2.2;
            $hits++;
            if ($hits >= 6) break;
        }
    }
    $isFree = (($c['certificateStatus'] ?? '') === 'free') || !empty($c['hasFreeCertificate']);
    $qual = ($isFree ? 3.0 : 0.0) + (!empty($c['featured']) ? 1.5 : 0.0) + (min(5.0, (float)($c['rating'] ?? 0)) * 0.1);
    $scoredCourses[] = ['c' => $c, 'score' => $rel + $qual, 'rel' => $rel, 'isFree' => $isFree ? 1 : 0];
}
usort($scoredCourses, static function (array $a, array $b): int {
    if ($a['score'] !== $b['score']) return $b['score'] <=> $a['score'];
    if ($a['isFree'] !== $b['isFree']) return $b['isFree'] <=> $a['isFree'];
    return strcmp((string)$a['c']['title'], (string)$b['c']['title']);
});
$relatedCourses = array_map(static fn(array $x): array => $x['c'], array_slice($scoredCourses, 0, 4));

// Artigos relacionados do Blog (somente publicados)
$blogPosts = [];
foreach ([__DIR__ . '/api/cache_blog.json', __DIR__ . '/api/seed_blog.json'] as $bPath) {
    if (!file_exists($bPath)) continue;
    $rawB = @file_get_contents($bPath);
    if (!$rawB) continue;
    $decB = json_decode((string)preg_replace('/^\xEF\xBB\xBF/', '', $rawB), true);
    if (is_array($decB) && !empty($decB)) {
        $blogPosts = $decB;
        break;
    }
}
$nowIso = date('Y-m-d H:i:s');
$scoredPosts = [];
foreach ($blogPosts as $p) {
    if (!is_array($p) || empty($p['slug']) || empty($p['title'])) continue;
    if (($p['status'] ?? 'published') !== 'published') continue;
    $pubAt = trim((string)($p['published_at'] ?? $p['date'] ?? ''));
    if ($pubAt !== '' && $pubAt > $nowIso) continue;
    $pTags = is_array($p['tags'] ?? null) ? implode(' ', $p['tags']) : (string)($p['tags'] ?? '');
    $pText = concNorm(($p['title'] ?? '') . ' ' . ($p['excerpt'] ?? '') . ' ' . ($p['category'] ?? '') . ' ' . $pTags);
    $score = 0;
    foreach (['concurso', 'edital', 'estudar', 'aprovacao', 'curriculo', 'carreira', 'prova'] as $kw) {
        if (strpos($pText, $kw) !== false) $score += 3;
    }
    if (strpos($pText, concNorm($organ)) !== false) $score += 5;
    if ($score > 0) {
        $scoredPosts[] = ['p' => $p, 'score' => $score, 'date' => $pubAt];
    }
}
usort($scoredPosts, static fn(array $a, array $b): int => ($b['score'] <=> $a['score']) ?: strcmp($b['date'], $a['date']));
$relatedArticles = array_map(static fn(array $x): array => $x['p'], array_slice($scoredPosts, 0, 3));

// Outros concursos ativos/previstos
$otherConcursos = array_values(array_filter($allConcursos, static function (array $it) use ($slug): bool {
    return ($it['slug'] ?? '') !== $slug && ($it['effective_status'] ?? '') !== 'encerrado';
}));
$otherConcursos = array_slice($otherConcursos, 0, 3);

$metaDesc = mb_substr("{$title} ({$organ}). Status: {$statusBadgeText}. Veja matérias cobradas, cursos gratuitos indicados, artigos de preparação e link para {$urlLabel}.", 0, 158, 'UTF-8');
$waShareUrl = 'https://api.whatsapp.com/send?text=' . rawurlencode("Confira este concurso no Você Pode Tudo: {$title} ({$statusBadgeText}). Veja matérias e cursos gratuitos: {$canonicalUrl}?utm_source=whatsapp&utm_medium=share&utm_campaign=concursos");

$schemaGraph = [
    '@context' => 'https://schema.org',
    '@graph' => [
        [
            '@type' => 'WebPage',
            'name' => $title,
            'description' => $metaDesc,
            'url' => $canonicalUrl,
            'inLanguage' => 'pt-BR'
        ],
        [
            '@type' => 'BreadcrumbList',
            'itemListElement' => [
                ['@type' => 'ListItem', 'position' => 1, 'name' => 'Início', 'item' => 'https://vocepodetudo.com/'],
                ['@type' => 'ListItem', 'position' => 2, 'name' => 'Concursos Públicos', 'item' => 'https://vocepodetudo.com/concursos'],
                ['@type' => 'ListItem', 'position' => 3, 'name' => $title, 'item' => $canonicalUrl]
            ]
        ]
    ]
];

header('Cache-Control: public, max-age=300, stale-while-revalidate=600');
?>
<!DOCTYPE html>
<html lang="pt-BR" class="scroll-smooth">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
  <title><?= concEscape($title) ?> | Concursos | Você Pode Tudo</title>
  <meta name="description" content="<?= concEscape($metaDesc) ?>">
  <meta name="robots" content="index, follow, max-image-preview:large, max-snippet:-1">
  <link rel="canonical" href="<?= htmlspecialchars($canonicalUrl, ENT_QUOTES, 'UTF-8') ?>">
  <meta property="og:type" content="article">
  <meta property="og:locale" content="pt_BR">
  <meta property="og:site_name" content="Você Pode Tudo">
  <meta property="og:url" content="<?= htmlspecialchars($canonicalUrl, ENT_QUOTES, 'UTF-8') ?>">
  <meta property="og:title" content="<?= concEscape($title) ?>">
  <meta property="og:description" content="<?= concEscape($metaDesc) ?>">
  <meta property="og:image" content="https://vocepodetudo.com/assets/og-thumb.jpg?v=1">
  <meta property="og:image:secure_url" content="https://vocepodetudo.com/assets/og-thumb.jpg?v=1">
  <meta property="og:image:width" content="300">
  <meta property="og:image:height" content="300">
  <meta property="og:image:type" content="image/jpeg">
  <meta name="twitter:card" content="summary">
  <meta name="twitter:image" content="https://vocepodetudo.com/assets/og-thumb.jpg?v=1">
  <link rel="icon" type="image/png" sizes="32x32" href="/assets/logo-icon.png">
  <link rel="manifest" href="/manifest.json">
  <meta name="theme-color" content="#009639">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:wght@600;700;800&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap">
  <link rel="stylesheet" href="/src/tailwind.css?v=5.64.0">
  <link rel="stylesheet" href="/src/style.min.css?v=5.74.0">
  <script defer src="https://unpkg.com/lucide@0.344.0/dist/umd/lucide.min.js" integrity="sha384-tTkFttkBclaU1cloKwOi9xk3pbao3VZxTjLNBt8iFABWDBQibbAbWpVmO28zMuxq" crossorigin="anonymous" referrerpolicy="no-referrer"></script>
  <script src="/src/cookie-banner.js?v=5.67.0"></script>
  <script>
    window.dataLayer = window.dataLayer || [];
    function gtag(){dataLayer.push(arguments);}
    (function(){var c=null;try{c=localStorage.getItem('vpt_lgpd_consent');}catch(e){}var g=(c==='all')?'granted':'denied';gtag('consent','default',{'ad_storage':g,'ad_user_data':g,'ad_personalization':g,'analytics_storage':g,'wait_for_update':500});})();
  </script>
  <script async src="https://pagead2.googlesyndication.com/pagead/js/adsbygoogle.js?client=ca-pub-9421145457118515" crossorigin="anonymous"></script>
  <script type="application/ld+json"><?= json_encode($schemaGraph, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?></script>
</head>
<body class="bg-slate-50 text-slate-900 font-sans antialiased min-h-screen flex flex-col selection:bg-[#009639] selection:text-white">

  <?php
    $vptActiveNav = 'concursos';
    $vptHeaderSublabel = 'Concursos Públicos';
    include __DIR__ . '/includes/header-publico.php';
  ?>

  <main id="main-content" class="flex-1 max-w-7xl mx-auto w-full px-4 sm:px-6 lg:px-8 py-6 sm:py-10">

    <nav class="flex items-center gap-2 text-xs font-semibold text-slate-500 mb-6 flex-wrap" aria-label="Navegação Estrutural">
      <a href="/" class="hover:text-[#009639] transition-colors">Início</a>
      <span class="text-slate-300">/</span>
      <a href="/concursos" class="hover:text-[#002776] transition-colors">Concursos Públicos</a>
      <span class="text-slate-300">/</span>
      <span class="text-slate-900 font-bold truncate max-w-xs sm:max-w-md"><?= concEscape($organ) ?></span>
    </nav>

    <?php if ($isClosed): ?>
    <div class="mb-6 p-4 rounded-2xl bg-amber-50 border border-amber-300 text-amber-950 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
      <div class="text-xs sm:text-sm font-semibold">
        <strong>Inscrições encerradas<?= $regEndBR !== '' ? ' em ' . concEscape($regEndBR) : '' ?>.</strong>
        Esta página segue disponível para consulta do histórico e preparação para próximos editais.
      </div>
      <a href="/concursos" class="px-4 py-2 rounded-xl bg-[#002776] text-white text-xs font-bold shrink-0 text-center">Ver Concursos Ativos</a>
    </div>
    <?php endif; ?>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">

      <div class="lg:col-span-8 space-y-6">
        <section class="bg-white rounded-2xl overflow-hidden border border-slate-200/90 shadow-xs">
          <div class="relative h-48 sm:h-60 bg-slate-100 overflow-hidden">
            <img
              src="<?= htmlspecialchars($concursoImageUrl, ENT_QUOTES, 'UTF-8') ?>"
              alt="<?= concEscape($title) ?>"
              width="800"
              height="450"
              loading="eager"
              fetchpriority="high"
              decoding="async"
              class="w-full h-full object-cover"
            >
            <div class="absolute inset-0 bg-gradient-to-t from-slate-950/75 via-slate-950/20 to-transparent"></div>
            <div class="absolute bottom-4 left-6 right-6 flex flex-wrap items-center gap-2">
              <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-bold border shadow-xs <?= $statusBadgeClass ?>">
                <?= concEscape($statusBadgeText) ?>
              </span>
              <?php if ($isOpen && $concurso['days_left'] !== null): ?>
              <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-bold bg-blue-50 text-[#002776] border border-blue-200 tabular-nums shadow-xs">
                <?= (int)$concurso['days_left'] === 0 ? 'Último dia de inscrição' : ((int)$concurso['days_left'] . ' dias restantes') ?>
              </span>
              <?php endif; ?>
              <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold bg-slate-900/75 text-white border border-white/20 backdrop-blur-xs">
                <?= concEscape($sphereLabel) ?> • <?= concEscape($uf) ?>
              </span>
              <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold bg-slate-900/75 text-white border border-white/20 backdrop-blur-xs">
                <?= concEscape($eduLabel) ?>
              </span>
            </div>
          </div>

          <div class="p-6 sm:p-8">
          <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 leading-tight mb-2">
            <?= concEscape($title) ?>
          </h1>
          <p class="text-base font-bold text-[#002776] mb-5"><?= concEscape($organ) ?></p>

          <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 pt-5 border-t border-slate-100 text-xs">
            <div class="bg-slate-50 rounded-xl p-3 border border-slate-100">
              <span class="text-slate-500 font-semibold block mb-0.5">Banca Organizadora</span>
              <strong class="text-slate-900 font-bold"><?= concEscape($board) ?></strong>
            </div>
            <div class="bg-slate-50 rounded-xl p-3 border border-slate-100">
              <span class="text-slate-500 font-semibold block mb-0.5">Vagas</span>
              <strong class="text-slate-900 font-bold"><?= concEscape($vacancies) ?></strong>
            </div>
            <div class="bg-slate-50 rounded-xl p-3 border border-slate-100">
              <span class="text-slate-500 font-semibold block mb-0.5">Remuneração</span>
              <strong class="text-[#00702a] font-bold tabular-nums"><?= concEscape($salary) ?></strong>
            </div>
            <div class="bg-slate-50 rounded-xl p-3 border border-slate-100">
              <span class="text-slate-500 font-semibold block mb-0.5">Inscrições / Prova</span>
              <strong class="text-slate-900 font-bold tabular-nums">
                <?= $regEndBR !== '' ? ('Até ' . concEscape($regEndBR)) : 'A definir' ?>
                <?= $examDateBR !== '' ? (' • Prova ' . concEscape($examDateBR)) : '' ?>
              </strong>
            </div>
          </div>
          <?php if ($verifiedBR !== ''): ?>
          <p class="text-[11px] text-slate-500 mt-4">Informações conferidas em <?= concEscape($verifiedBR) ?>. Consulte sempre o edital publicado pela banca.</p>
          <?php endif; ?>
          </div>
        </section>

        <section class="bg-white rounded-2xl p-6 sm:p-8 border border-slate-200/90 shadow-xs space-y-3">
          <h2 class="text-lg font-extrabold text-slate-900">Panorama do Concurso e Requisitos</h2>
          <p class="text-sm text-slate-700 leading-relaxed"><?= concEscape($summary) ?></p>
          <?php if ($requirements !== ''): ?>
          <div class="p-4 rounded-xl bg-slate-50 border border-slate-200/80 text-xs sm:text-sm text-slate-700 leading-relaxed">
            <strong class="text-slate-900 block mb-1">Requisitos principais:</strong>
            <?= concEscape($requirements) ?>
          </div>
          <?php endif; ?>
        </section>

        <?php if (!empty($skills)): ?>
        <section class="bg-white rounded-2xl p-6 sm:p-8 border border-slate-200/90 shadow-xs space-y-4">
          <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
            <div>
              <h2 class="text-lg font-extrabold text-slate-900">Habilidades e Matérias Necessárias</h2>
              <p class="text-xs text-slate-500">Principais disciplinas e competências cobradas para este perfil de prova.</p>
            </div>
            <a href="/como-estudar-para-concursos" class="text-xs font-bold text-[#00702a] hover:underline shrink-0">Montar ciclo de estudos →</a>
          </div>
          <div class="flex flex-wrap gap-2">
            <?php foreach ($skills as $sk): ?>
            <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs font-bold bg-blue-50 text-[#002776] border border-blue-200">
              <i data-lucide="check-circle-2" class="w-3.5 h-3.5 text-[#009639]"></i>
              <span><?= concEscape($sk) ?></span>
            </span>
            <?php endforeach; ?>
          </div>
        </section>
        <?php endif; ?>

        <!-- Ganchos para Ferramentas do Portal -->
        <section class="bg-white rounded-2xl p-6 sm:p-8 border border-slate-200/90 shadow-xs space-y-4">
          <h2 class="text-lg font-extrabold text-slate-900">Ferramentas Gratuitas para Acelerar sua Aprovação</h2>
          <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3.5">
            <a href="/como-estudar-para-concursos" class="group rounded-xl overflow-hidden bg-emerald-50/50 hover:bg-emerald-50 border border-emerald-200 transition-all flex flex-col justify-between">
              <div>
                <div class="relative h-28 bg-slate-100 overflow-hidden">
                  <img src="/assets/concursos/tool-estudar.jpg" alt="Guia Como Estudar para Concursos" width="400" height="225" loading="lazy" decoding="async" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300">
                  <span class="absolute bottom-2 left-2 w-7 h-7 rounded-lg bg-[#00702a] text-white flex items-center justify-center shadow-xs">
                    <i data-lucide="book-open" class="w-3.5 h-3.5"></i>
                  </span>
                </div>
                <div class="p-3.5 space-y-1">
                  <strong class="text-xs font-black text-[#00702a] block">Guia Como Estudar</strong>
                  <span class="text-[11px] text-slate-600 block leading-relaxed">Gere seu ciclo semanal de teoria, questões e revisão.</span>
                </div>
              </div>
              <div class="px-3.5 pb-3 text-[11px] font-bold text-[#00702a] inline-flex items-center justify-between">
                <span>Acessar</span>
                <i data-lucide="arrow-right" class="w-3.5 h-3.5"></i>
              </div>
            </a>
            <a href="/aluno" class="group rounded-xl overflow-hidden bg-slate-50 hover:bg-blue-50/60 border border-slate-200 transition-all flex flex-col justify-between">
              <div>
                <div class="relative h-28 bg-slate-100 overflow-hidden">
                  <img src="/assets/concursos/tool-aluno.jpg" alt="Área do Aluno Você Pode Tudo" width="400" height="225" loading="lazy" decoding="async" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300">
                  <span class="absolute bottom-2 left-2 w-7 h-7 rounded-lg bg-[#002776] text-white flex items-center justify-center shadow-xs">
                    <i data-lucide="graduation-cap" class="w-3.5 h-3.5"></i>
                  </span>
                </div>
                <div class="p-3.5 space-y-1">
                  <strong class="text-xs font-black text-[#002776] block">Área do Aluno</strong>
                  <span class="text-[11px] text-slate-600 block leading-relaxed">Salve cursos favoritos e acompanhe sua trilha de base.</span>
                </div>
              </div>
              <div class="px-3.5 pb-3 text-[11px] font-bold text-[#002776] inline-flex items-center justify-between">
                <span>Acessar</span>
                <i data-lucide="arrow-right" class="w-3.5 h-3.5"></i>
              </div>
            </a>
            <a href="/vagas" class="group rounded-xl overflow-hidden bg-slate-50 hover:bg-blue-50/60 border border-slate-200 transition-all flex flex-col justify-between">
              <div>
                <div class="relative h-28 bg-slate-100 overflow-hidden">
                  <img src="/assets/concursos/tool-vagas.jpg" alt="Mural de Vagas e Estágios" width="400" height="225" loading="lazy" decoding="async" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300">
                  <span class="absolute bottom-2 left-2 w-7 h-7 rounded-lg bg-[#002776] text-white flex items-center justify-center shadow-xs">
                    <i data-lucide="briefcase" class="w-3.5 h-3.5"></i>
                  </span>
                </div>
                <div class="p-3.5 space-y-1">
                  <strong class="text-xs font-black text-[#002776] block">Mural de Vagas</strong>
                  <span class="text-[11px] text-slate-600 block leading-relaxed">Busque estágio ou emprego enquanto se prepara.</span>
                </div>
              </div>
              <div class="px-3.5 pb-3 text-[11px] font-bold text-[#002776] inline-flex items-center justify-between">
                <span>Acessar</span>
                <i data-lucide="arrow-right" class="w-3.5 h-3.5"></i>
              </div>
            </a>
            <a href="/curriculo" class="group rounded-xl overflow-hidden bg-slate-50 hover:bg-emerald-50/60 border border-slate-200 transition-all flex flex-col justify-between">
              <div>
                <div class="relative h-28 bg-slate-100 overflow-hidden">
                  <img src="/assets/concursos/tool-curriculo.jpg" alt="Criador de Currículo ATS Grátis" width="400" height="225" loading="lazy" decoding="async" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300">
                  <span class="absolute bottom-2 left-2 w-7 h-7 rounded-lg bg-[#00702a] text-white flex items-center justify-center shadow-xs">
                    <i data-lucide="file-check-2" class="w-3.5 h-3.5"></i>
                  </span>
                </div>
                <div class="p-3.5 space-y-1">
                  <strong class="text-xs font-black text-[#00702a] block">Currículo ATS Grátis</strong>
                  <span class="text-[11px] text-slate-600 block leading-relaxed">Monte seu PDF para seleções temporárias ou CLT.</span>
                </div>
              </div>
              <div class="px-3.5 pb-3 text-[11px] font-bold text-[#00702a] inline-flex items-center justify-between">
                <span>Acessar</span>
                <i data-lucide="arrow-right" class="w-3.5 h-3.5"></i>
              </div>
            </a>
          </div>
        </section>
      </div>

      <aside class="lg:col-span-4 lg:sticky lg:top-24 space-y-5">
        <div class="bg-white rounded-2xl p-6 border border-slate-200/90 shadow-sm space-y-4">
          <div class="space-y-1">
            <span class="text-[11px] font-bold uppercase tracking-wider text-[#00702a]">Acompanhamento Independente</span>
            <h2 class="text-lg font-extrabold text-slate-900">Fonte e Edital</h2>
            <p class="text-xs text-slate-600 leading-relaxed">
              O Você Pode Tudo não realiza inscrições. Confira cronogramas, editais e comunicados diretamente na página oficial responsável.
            </p>
          </div>

          <?php if ($hasOfficialUrl): ?>
          <a
            id="btn-concurso-official"
            href="<?= htmlspecialchars($officialUrl, ENT_QUOTES, 'UTF-8') ?>"
            target="_blank"
            rel="noopener noreferrer"
            data-track-event="concurso_outbound_click"
            data-track-label="<?= concEscape($slug) ?>"
            class="w-full py-3.5 px-4 rounded-xl bg-[#002776] hover:bg-[#001a4e] text-white font-bold text-sm shadow-sm transition-all flex items-center justify-center gap-2 text-center"
          >
            <span><?= concEscape($urlLabel) ?></span>
            <i data-lucide="external-link" class="w-4 h-4"></i>
          </a>
          <?php endif; ?>

          <div class="grid grid-cols-2 gap-2 pt-2 border-t border-slate-100">
            <a
              href="<?= htmlspecialchars($waShareUrl, ENT_QUOTES, 'UTF-8') ?>"
              target="_blank"
              rel="noopener noreferrer"
              data-track-event="tool_share_whatsapp"
              data-track-label="concurso-<?= concEscape($slug) ?>"
              class="py-2.5 px-3 rounded-xl bg-emerald-50 hover:bg-emerald-100 text-[#00702a] border border-emerald-200 font-bold text-xs flex items-center justify-center gap-1.5 transition-colors"
            >
              <i data-lucide="share-2" class="w-3.5 h-3.5"></i>
              <span>WhatsApp</span>
            </a>
            <button
              type="button"
              id="btn-copy-concurso-link"
              class="py-2.5 px-3 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 border border-slate-200 font-bold text-xs flex items-center justify-center gap-1.5 transition-colors cursor-pointer"
            >
              <i data-lucide="link" class="w-3.5 h-3.5"></i>
              <span id="copy-concurso-link-label">Copiar Link</span>
            </button>
          </div>
        </div>
      </aside>
    </div>

    <?php if (!empty($relatedCourses)): ?>
    <section class="mt-12 pt-8 border-t border-slate-200/80 space-y-5">
      <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-3">
        <div>
          <h2 class="text-xl font-extrabold text-slate-900">Cursos Gratuitos Indicados para Este Concurso</h2>
          <p class="text-xs sm:text-sm text-slate-600 mt-0.5">Base gratuita do catálogo alinhada às matérias e competências deste certame.</p>
        </div>
        <a href="/" class="text-xs font-bold text-[#00702a] hover:underline flex items-center gap-1 shrink-0">
          <span>Ver catálogo completo</span>
          <i data-lucide="arrow-right" class="w-3.5 h-3.5"></i>
        </a>
      </div>
      <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
        <?php foreach ($relatedCourses as $rc):
          $rcId = (string)$rc['id'];
          $rcUrl = '/curso/' . rawurlencode($rcId);
          $rcFree = (($rc['certificateStatus'] ?? '') === 'free') || !empty($rc['hasFreeCertificate']);
          $rcHours = (int)($rc['workloadHours'] ?? 0);
          $rcProv = concPlain($rc['providerTag'] ?? $rc['provider'] ?? 'Instituição');
          $rcImgRaw = trim((string)($rc['imageUrl'] ?? ''));
          $rcImg = (preg_match('#^https?://#i', $rcImgRaw) || strpos($rcImgRaw, '/assets/') === 0) ? $rcImgRaw : '/assets/og-banner.jpg';
        ?>
        <article class="group bg-white rounded-2xl overflow-hidden border border-slate-200/90 shadow-xs hover:shadow-md transition-all flex flex-col justify-between">
          <div>
            <a href="<?= htmlspecialchars($rcUrl, ENT_QUOTES, 'UTF-8') ?>" data-track-event="related_course_click" data-track-label="<?= concEscape($rcId) ?>" class="block relative h-36 bg-slate-100 overflow-hidden">
              <img src="<?= htmlspecialchars($rcImg, ENT_QUOTES, 'UTF-8') ?>" alt="<?= concEscape($rc['title']) ?>" width="600" height="338" loading="lazy" decoding="async" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300">
            </a>
            <div class="p-5">
              <div class="flex items-center justify-between gap-2 mb-2 flex-wrap">
                <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold border <?= $rcFree ? 'bg-emerald-50 text-[#00702a] border-emerald-200' : 'bg-slate-100 text-slate-700 border-slate-200' ?>">
                  <?= $rcFree ? 'Certificado Grátis' : 'Aulas Grátis' ?>
                </span>
                <?php if ($rcHours > 0): ?>
                <span class="text-[11px] font-semibold text-slate-500 tabular-nums"><?= $rcHours ?>h</span>
                <?php endif; ?>
              </div>
              <h3 class="text-sm font-extrabold text-slate-900 leading-snug mb-1 line-clamp-2">
                <a href="<?= htmlspecialchars($rcUrl, ENT_QUOTES, 'UTF-8') ?>" data-track-event="related_course_click" data-track-label="<?= concEscape($rcId) ?>" class="hover:text-[#00702a] hover:underline"><?= concEscape($rc['title']) ?></a>
              </h3>
              <p class="text-xs font-semibold text-slate-500 mb-2"><?= concEscape($rcProv) ?></p>
              <?php if (!empty($rc['description'])): ?>
              <p class="text-xs text-slate-600 line-clamp-2 leading-relaxed"><?= concEscape(concPlain($rc['description'])) ?></p>
              <?php endif; ?>
            </div>
          </div>
          <a href="<?= htmlspecialchars($rcUrl, ENT_QUOTES, 'UTF-8') ?>" data-track-event="related_course_click" data-track-label="<?= concEscape($rcId) ?>" class="mx-5 mb-5 pt-2.5 border-t border-slate-100 text-xs font-bold text-[#00702a] hover:underline inline-flex items-center justify-between">
            <span>Ver curso grátis</span>
            <i data-lucide="arrow-right" class="w-3.5 h-3.5"></i>
          </a>
        </article>
        <?php endforeach; ?>
      </div>
    </section>
    <?php endif; ?>

    <?php if (!empty($relatedArticles)): ?>
    <section class="mt-12 pt-8 border-t border-slate-200/80 space-y-5">
      <div class="flex items-center justify-between gap-4">
        <h2 class="text-xl font-extrabold text-slate-900">Artigos e Guias de Preparação</h2>
        <a href="/blog" class="text-xs font-bold text-[#002776] hover:underline flex items-center gap-1">
          <span>Ver todos os artigos</span>
          <i data-lucide="arrow-right" class="w-3.5 h-3.5"></i>
        </a>
      </div>
      <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
        <?php foreach ($relatedArticles as $ra):
          $raUrl = '/artigo/' . rawurlencode((string)$ra['slug']);
          $raCover = trim((string)($ra['cover_image'] ?? ''));
          if ($raCover === '' || (!preg_match('#^https?://#i', $raCover) && strpos($raCover, '/') !== 0)) {
              $raCover = '/assets/og-banner.jpg';
          }
          $raCat = ucwords(str_replace('_', ' ', (string)($ra['category'] ?? 'Carreira')));
          $raRead = (int)($ra['read_time_minutes'] ?? 0);
        ?>
        <article class="group bg-white rounded-2xl overflow-hidden border border-slate-200/90 shadow-xs hover:shadow-md transition-all flex flex-col justify-between">
          <div>
            <a href="<?= htmlspecialchars($raUrl, ENT_QUOTES, 'UTF-8') ?>" class="block relative h-40 bg-slate-100 overflow-hidden">
              <img src="<?= htmlspecialchars($raCover, ENT_QUOTES, 'UTF-8') ?>" alt="<?= concEscape($ra['title']) ?>" width="640" height="360" loading="lazy" decoding="async" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300">
            </a>
            <div class="p-5">
              <div class="flex items-center justify-between gap-2 text-[11px] font-bold text-slate-500 mb-2">
                <span class="px-2 py-0.5 rounded-md bg-blue-50 text-[#002776] border border-blue-200"><?= concEscape($raCat) ?></span>
                <?php if ($raRead > 0): ?><span class="tabular-nums"><?= $raRead ?> min</span><?php endif; ?>
              </div>
              <h3 class="text-sm font-extrabold text-slate-900 leading-snug mb-1.5 line-clamp-2">
                <a href="<?= htmlspecialchars($raUrl, ENT_QUOTES, 'UTF-8') ?>" class="hover:text-[#002776] hover:underline"><?= concEscape($ra['title']) ?></a>
              </h3>
              <?php if (!empty($ra['excerpt'])): ?>
              <p class="text-xs text-slate-600 line-clamp-2 leading-relaxed"><?= concEscape(concPlain($ra['excerpt'])) ?></p>
              <?php endif; ?>
            </div>
          </div>
          <a href="<?= htmlspecialchars($raUrl, ENT_QUOTES, 'UTF-8') ?>" class="mx-5 mb-5 pt-2.5 border-t border-slate-100 text-xs font-bold text-[#002776] hover:underline inline-flex items-center justify-between">
            <span>Ler artigo completo</span>
            <i data-lucide="arrow-right" class="w-3.5 h-3.5"></i>
          </a>
        </article>
        <?php endforeach; ?>
      </div>
    </section>
    <?php endif; ?>

    <?php if (!empty($otherConcursos)): ?>
    <section class="mt-12 pt-8 border-t border-slate-200/80 space-y-5">
      <div class="flex items-center justify-between gap-4">
        <h2 class="text-xl font-extrabold text-slate-900">Outros Concursos Ativos e Previstos</h2>
        <a href="/concursos" class="text-xs font-bold text-[#002776] hover:underline flex items-center gap-1">
          <span>Ver painel completo</span>
          <i data-lucide="arrow-right" class="w-3.5 h-3.5"></i>
        </a>
      </div>
      <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
        <?php foreach ($otherConcursos as $oc):
          $ocUrl = '/concurso/' . rawurlencode((string)$oc['slug']);
          $ocOpen = ($oc['effective_status'] ?? '') === 'aberto';
          $ocImg = concResolveImage($oc);
        ?>
        <article class="group bg-white rounded-2xl overflow-hidden border border-slate-200/90 shadow-xs hover:shadow-md transition-all flex flex-col justify-between">
          <div>
            <a href="<?= htmlspecialchars($ocUrl, ENT_QUOTES, 'UTF-8') ?>" class="block relative h-36 bg-slate-100 overflow-hidden">
              <img src="<?= htmlspecialchars($ocImg, ENT_QUOTES, 'UTF-8') ?>" alt="<?= concEscape($oc['title']) ?>" width="640" height="360" loading="lazy" decoding="async" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300">
              <div class="absolute inset-0 bg-gradient-to-t from-slate-950/65 via-transparent to-transparent"></div>
              <span class="absolute top-3 left-3 inline-block px-2.5 py-0.5 rounded-full text-[11px] font-bold border shadow-xs <?= $ocOpen ? 'bg-emerald-50 text-[#00702a] border-emerald-200' : 'bg-amber-50 text-amber-800 border-amber-200' ?>">
                <?= $ocOpen ? 'Inscrições Abertas' : 'Previsto' ?>
              </span>
            </a>
            <div class="p-5">
              <h3 class="text-sm font-extrabold text-slate-900 leading-snug mb-1">
                <a href="<?= htmlspecialchars($ocUrl, ENT_QUOTES, 'UTF-8') ?>" class="hover:text-[#002776] hover:underline"><?= concEscape($oc['title']) ?></a>
              </h3>
              <p class="text-xs font-semibold text-slate-500"><?= concEscape($oc['organ'] ?? '') ?></p>
            </div>
          </div>
          <a href="<?= htmlspecialchars($ocUrl, ENT_QUOTES, 'UTF-8') ?>" class="mx-5 mb-5 pt-2.5 border-t border-slate-100 text-xs font-bold text-[#002776] hover:underline inline-flex items-center justify-between">
            <span>Ver detalhes do concurso</span>
            <i data-lucide="arrow-right" class="w-3.5 h-3.5"></i>
          </a>
        </article>
        <?php endforeach; ?>
      </div>
    </section>
    <?php endif; ?>

  </main>

  <?php include __DIR__ . '/includes/footer-publico.php'; ?>
  <script defer src="/src/shared-shell.js?v=5.63.0"></script>
  <script>
    document.addEventListener('DOMContentLoaded', function() {
      if (window.lucide) window.lucide.createIcons();
      var copyBtn = document.getElementById('btn-copy-concurso-link');
      var copyLabel = document.getElementById('copy-concurso-link-label');
      if (copyBtn && copyLabel) {
        copyBtn.addEventListener('click', function() {
          if (navigator.clipboard && navigator.clipboard.writeText) {
            navigator.clipboard.writeText(window.location.href).then(function() {
              copyLabel.textContent = 'Link Copiado!';
              setTimeout(function() { copyLabel.textContent = 'Copiar Link'; }, 2000);
            }).catch(function() {});
          }
        });
      }
      var offBtn = document.getElementById('btn-concurso-official');
      if (offBtn) {
        offBtn.addEventListener('click', function() {
          fetch('/api/concursos.php?action=click&slug=' + encodeURIComponent(<?= json_encode($slug) ?>)).catch(function() {});
        });
      }
    });
  </script>
  <script defer src="/src/vlibras.js?v=5.64.0"></script>
</body>
</html>
