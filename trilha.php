<?php
/**
 * trilha.php - Página Oficial de Trilha Guiada por Objetivo (SSR, SEO & Progresso Local)
 * Portal Você Pode Tudo — vocepodetudo.com
 */

declare(strict_types=1);

require_once __DIR__ . '/api/config.php';
require_once __DIR__ . '/api/trilhas.php';

$rawSlug = trim((string)($_GET['slug'] ?? ''));
if ($rawSlug === '') {
    $uriPath = parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH) ?: '';
    if (preg_match('#^/trilha/([a-zA-Z0-9_-]+)#i', $uriPath, $m)) {
        $rawSlug = $m[1];
    }
}
$slug = preg_replace('/[^a-zA-Z0-9_-]/', '', $rawSlug);
$track = $slug !== '' ? vptResolveTrack($slug) : null;

if (!$track || empty($track['steps'])) {
    http_response_code(404);
    ?>
    <!DOCTYPE html>
    <html lang="pt-BR">
    <head>
      <meta charset="UTF-8">
      <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
      <title>Trilha Não Encontrada — Você Pode Tudo</title>
      <meta name="robots" content="noindex, follow">
      <link rel="icon" type="image/png" sizes="32x32" href="/assets/logo-icon.png">
      <link rel="stylesheet" href="/src/tailwind.css?v=5.63.0">
      <script defer src="https://unpkg.com/lucide@0.344.0/dist/umd/lucide.min.js" integrity="sha384-tTkFttkBclaU1cloKwOi9xk3pbao3VZxTjLNBt8iFABWDBQibbAbWpVmO28zMuxq" crossorigin="anonymous" referrerpolicy="no-referrer"></script>
    </head>
    <body class="bg-slate-50 text-slate-800 font-sans min-h-screen flex flex-col justify-between">
      <?php
        $vptActiveNav = 'cursos';
        $vptHeaderSublabel = 'Trilhas Guiadas';
        include __DIR__ . '/includes/header-publico.php';
      ?>
      <main id="main-content" tabindex="-1" class="max-w-2xl mx-auto px-4 py-16 text-center flex-1 flex flex-col items-center justify-center">
        <div class="w-16 h-16 rounded-full bg-emerald-100 text-[#00702a] flex items-center justify-center mb-5">
          <i data-lucide="compass" class="w-8 h-8"></i>
        </div>
        <h1 class="text-2xl sm:text-3xl font-black text-slate-900 mb-3">Trilha Não Encontrada</h1>
        <p class="text-slate-600 text-sm max-w-md mx-auto mb-8 leading-relaxed">
          Esta trilha ainda não está disponível ou o endereço foi digitado incorretamente. Você pode explorar nossa trilha piloto de Primeiro Emprego ou navegar pelo catálogo completo.
        </p>
        <div class="flex flex-wrap items-center justify-center gap-3">
          <a href="/trilha/primeiro-emprego" class="px-5 py-2.5 rounded-xl font-bold text-sm bg-[#008031] hover:bg-[#006827] text-white shadow-sm transition-colors">
            Ver Trilha Primeiro Emprego
          </a>
          <a href="/#catalog-view" class="px-5 py-2.5 rounded-xl font-bold text-sm bg-slate-200 hover:bg-slate-300 text-slate-800 transition-colors">
            Explorar Catálogo
          </a>
        </div>
      </main>
      <?php include __DIR__ . '/includes/footer-publico.php'; ?>
      <script defer src="/src/shared-shell.js?v=5.63.0"></script>
      <script>document.addEventListener('DOMContentLoaded', function(){ if (window.lucide) window.lucide.createIcons(); });</script>
      <script defer src="/src/vlibras.js?v=5.63.0"></script>
    </body>
    </html>
    <?php
    exit;
}

$titleEsc = htmlspecialchars($track['title'], ENT_QUOTES, 'UTF-8');
$shortTitleEsc = htmlspecialchars($track['shortTitle'], ENT_QUOTES, 'UTF-8');
$subtitleEsc = htmlspecialchars($track['subtitle'], ENT_QUOTES, 'UTF-8');
$objectiveEsc = htmlspecialchars($track['objective'], ENT_QUOTES, 'UTF-8');
$canonicalUrl = 'https://vocepodetudo.com/trilha/' . rawurlencode($track['slug']);

$certSummaryText = $track['allFreeCert']
    ? "Todos os {$track['stepsCount']} cursos da trilha oferecem aulas e certificado gratuitos."
    : "{$track['freeCertCount']} de {$track['stepsCount']} cursos oferecem certificado gratuito; confira o selo de cada etapa.";

$seoTitle = htmlspecialchars("{$track['title']} ({$track['stepsCount']} Cursos • {$track['totalHours']}h) — Você Pode Tudo", ENT_QUOTES, 'UTF-8');
$seoDesc = htmlspecialchars("{$track['subtitle']} Carga total real de {$track['totalHours']}h em {$track['stepsCount']} cursos gratuitos selecionados. {$certSummaryText}", ENT_QUOTES, 'UTF-8');

// Montar Schema.org ItemList + Course + BreadcrumbList apenas com dados reais
$itemListElements = [];
foreach ($track['steps'] as $idx => $step) {
    $c = $step['course'];
    $cHours = (int)$step['hours'];
    $cUrl = 'https://vocepodetudo.com/curso/' . rawurlencode((string)$c['id']);
    $courseNode = [
        '@type' => 'Course',
        'name' => (string)$c['title'],
        'description' => (string)$c['description'],
        'url' => $cUrl,
        'inLanguage' => 'pt-BR',
        'isAccessibleForFree' => true,
        'provider' => [
            '@type' => 'Organization',
            'name' => (string)$c['provider'],
        ],
        'offers' => [
            '@type' => 'Offer',
            'category' => 'Free',
            'price' => '0.00',
            'priceCurrency' => 'BRL',
            'availability' => 'https://schema.org/InStock',
        ],
    ];
    if ($cHours > 0) {
        $courseNode['hasCourseInstance'] = [
            '@type' => 'CourseInstance',
            'courseMode' => 'Online',
            'courseWorkload' => "PT{$cHours}H",
        ];
    }
    $itemListElements[] = [
        '@type' => 'ListItem',
        'position' => $idx + 1,
        'item' => $courseNode,
    ];
}

$schemaGraph = [
    '@context' => 'https://schema.org',
    '@graph' => [
        [
            '@type' => 'ItemList',
            'name' => $track['title'],
            'description' => $track['objective'],
            'url' => $canonicalUrl,
            'numberOfItems' => $track['stepsCount'],
            'itemListOrder' => 'https://schema.org/ItemListOrderAscending',
            'itemListElement' => $itemListElements,
        ],
        [
            '@type' => 'BreadcrumbList',
            'itemListElement' => [
                [
                    '@type' => 'ListItem',
                    'position' => 1,
                    'name' => 'Início',
                    'item' => 'https://vocepodetudo.com/',
                ],
                [
                    '@type' => 'ListItem',
                    'position' => 2,
                    'name' => 'Trilhas Guiadas',
                    'item' => 'https://vocepodetudo.com/trilhas',
                ],
                [
                    '@type' => 'ListItem',
                    'position' => 3,
                    'name' => $track['shortTitle'],
                    'item' => $canonicalUrl,
                ],
            ],
        ],
    ],
];
?>
<!DOCTYPE html>
<html lang="pt-BR" class="scroll-smooth">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
  <title><?= $seoTitle ?></title>
  <meta name="description" content="<?= $seoDesc ?>">
  <meta name="robots" content="index, follow, max-image-preview:large, max-snippet:-1, max-video-preview:-1">
  <link rel="canonical" href="<?= htmlspecialchars($canonicalUrl, ENT_QUOTES, 'UTF-8') ?>">

  <meta property="og:type" content="website">
  <meta property="og:site_name" content="Você Pode Tudo">
  <meta property="og:locale" content="pt_BR">
  <meta property="og:url" content="<?= htmlspecialchars($canonicalUrl, ENT_QUOTES, 'UTF-8') ?>">
  <meta property="og:title" content="<?= $seoTitle ?>">
  <meta property="og:description" content="<?= $seoDesc ?>">
  <meta property="og:image" content="https://vocepodetudo.com/assets/og-thumb.jpg?v=1">
  <meta property="og:image:secure_url" content="https://vocepodetudo.com/assets/og-thumb.jpg?v=1">
  <meta property="og:image:width" content="300">
  <meta property="og:image:height" content="300">
  <meta property="og:image:type" content="image/jpeg">

  <meta name="twitter:card" content="summary">
  <meta name="twitter:title" content="<?= $seoTitle ?>">
  <meta name="twitter:description" content="<?= $seoDesc ?>">

  <link rel="icon" type="image/png" sizes="32x32" href="/assets/logo-icon.png">
  <link rel="icon" type="image/png" sizes="192x192" href="/assets/icon-192.png">
  <link rel="apple-touch-icon" href="/assets/icon-192.png">
  <link rel="manifest" href="/manifest.json">
  <meta name="theme-color" content="#009639">

  <link rel="preconnect" href="https://unpkg.com" crossorigin>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:wght@600;700;800&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap">
  
  <link rel="stylesheet" href="/src/tailwind.css?v=5.63.0">
  <link rel="stylesheet" href="/src/style.min.css?v=5.74.0">
  <script defer src="https://unpkg.com/lucide@0.344.0/dist/umd/lucide.min.js" integrity="sha384-tTkFttkBclaU1cloKwOi9xk3pbao3VZxTjLNBt8iFABWDBQibbAbWpVmO28zMuxq" crossorigin="anonymous" referrerpolicy="no-referrer"></script>

  <script src="/src/cookie-banner.js?v=5.21.0"></script>
  <script>
    window.dataLayer = window.dataLayer || [];
    function gtag(){dataLayer.push(arguments);}
    (function(){var c=null;try{c=localStorage.getItem('vpt_lgpd_consent');}catch(e){}var g=(c==='all')?'granted':'denied';gtag('consent','default',{'ad_storage':g,'ad_user_data':g,'ad_personalization':g,'analytics_storage':g,'wait_for_update':500});})();
  </script>
  <script async src="https://pagead2.googlesyndication.com/pagead/js/adsbygoogle.js?client=ca-pub-9421145457118515" crossorigin="anonymous"></script>

  <script type="application/ld+json">
  <?= json_encode($schemaGraph, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT) ?>
  </script>
</head>
<body class="bg-slate-50 text-slate-900 font-sans antialiased min-h-screen flex flex-col selection:bg-[#009639] selection:text-white overflow-x-hidden">

  <!-- Top Utility Bar -->
  <div class="bg-[#003819] text-emerald-50 py-1.5 px-4 text-xs font-semibold border-b border-emerald-900/60">
    <div class="max-w-7xl mx-auto flex items-center justify-between gap-2">
      <div class="flex items-center gap-2 min-w-0">
        <span class="inline-flex items-center justify-center w-2 h-2 rounded-full bg-[#ffcc29] flex-shrink-0"></span>
        <span class="truncate">Trilha Guiada por Objetivo — Catálogo Verificado</span>
      </div>
      <div class="flex items-center gap-4 text-[11px] flex-shrink-0">
        <a href="/curriculo" class="text-[#ffcc29] hover:underline font-bold">Criar Currículo Grátis</a>
      </div>
    </div>
  </div>

  <?php
    $vptActiveNav = 'cursos';
    $vptHeaderSublabel = 'Trilhas Guiadas';
    include __DIR__ . '/includes/header-publico.php';
  ?>

  <main id="main-content" tabindex="-1" class="flex-1 max-w-5xl mx-auto w-full px-4 sm:px-6 lg:px-8 py-6 sm:py-10 pb-24 sm:pb-14">

    <!-- Breadcrumb -->
    <nav class="flex items-center gap-2 text-xs font-semibold text-slate-500 mb-5 flex-wrap" aria-label="Navegação Estrutural">
      <a href="/" class="hover:text-[#009639] transition-colors">Início</a>
      <span class="text-slate-300">/</span>
      <a href="/trilhas" class="hover:text-[#009639] transition-colors">Trilhas Guiadas</a>
      <span class="text-slate-300">/</span>
      <span class="text-slate-900 font-bold"><?= $shortTitleEsc ?></span>
    </nav>

    <!-- Cabeçalho da Trilha -->
    <section class="bg-white rounded-2xl p-5 sm:p-8 border border-slate-200 shadow-xs mb-6 sm:mb-8">
      <div class="flex flex-wrap items-center gap-2 mb-3">
        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-lg text-xs font-bold bg-emerald-50 text-[#00702a] border border-emerald-200">
          <i data-lucide="compass" class="w-3.5 h-3.5"></i>
          <span>Trilha Guiada • <?= htmlspecialchars($track['badge'], ENT_QUOTES, 'UTF-8') ?></span>
        </span>
        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-lg text-xs font-semibold bg-slate-100 text-slate-700 border border-slate-200 tabular-nums">
          <i data-lucide="layers" class="w-3.5 h-3.5 text-slate-500"></i>
          <span><?= $track['stepsCount'] ?> passos em sequência</span>
        </span>
        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-lg text-xs font-semibold bg-slate-100 text-slate-700 border border-slate-200 tabular-nums">
          <i data-lucide="clock" class="w-3.5 h-3.5 text-slate-500"></i>
          <span><?= $track['totalHours'] ?>h totais reais</span>
        </span>
      </div>

      <h1 class="text-2xl sm:text-3xl lg:text-4xl font-black text-slate-900 tracking-tight leading-tight mb-3">
        <?= $titleEsc ?>
      </h1>
      <p class="text-sm sm:text-base text-slate-600 leading-relaxed max-w-3xl mb-5">
        <?= $objectiveEsc ?>
      </p>

      <!-- Barra de Progresso Local (sem login / LGPD) -->
      <div class="rounded-xl bg-slate-50 border border-slate-200 p-4 sm:p-5" aria-live="polite">
        <div class="flex flex-wrap items-center justify-between gap-2 mb-2">
          <div class="flex items-center gap-2 text-xs sm:text-sm font-bold text-slate-800">
            <i data-lucide="check-circle-2" class="w-4 h-4 text-[#008031]"></i>
            <span>Seu progresso nesta trilha</span>
          </div>
          <div class="flex items-center gap-3">
            <span id="track-progress-label" class="text-xs sm:text-sm font-black text-[#00702a] tabular-nums">
              0 de <?= $track['stepsCount'] ?> passos (0%)
            </span>
            <button type="button" id="track-reset-btn" class="hidden text-[11px] font-semibold text-slate-500 hover:text-slate-800 underline">
              Zerar
            </button>
          </div>
        </div>
        <div class="w-full h-3 bg-slate-200 rounded-full overflow-hidden" role="progressbar" aria-valuemin="0" aria-valuemax="<?= $track['stepsCount'] ?>" aria-valuenow="0" id="track-progressbar">
          <div id="track-progress-fill" class="h-full bg-[#008031] rounded-full transition-all duration-300" style="width: 0%;"></div>
        </div>
        <p class="text-[11px] text-slate-500 mt-2">
          Salvo apenas no seu navegador (sem login e sem coleta de dados pessoais).
        </p>
      </div>
    </section>

    <!-- Passos Numerados da Trilha -->
    <section aria-labelledby="steps-heading" class="mb-8 sm:mb-10">
      <div class="flex flex-wrap items-center justify-between gap-2 mb-4">
        <h2 id="steps-heading" class="text-lg sm:text-xl font-black text-slate-900">
          Passo a passo recomendado
        </h2>
        <span class="text-xs font-medium text-slate-500">
          <?= htmlspecialchars($certSummaryText, ENT_QUOTES, 'UTF-8') ?>
        </span>
      </div>

      <ol class="space-y-4">
        <?php foreach ($track['steps'] as $idx => $step):
          $stepNum = $idx + 1;
          $c = $step['course'];
          $cId = (string)$c['id'];
          $cTitle = htmlspecialchars((string)$c['title'], ENT_QUOTES, 'UTF-8');
          $cProvider = htmlspecialchars((string)$c['provider'], ENT_QUOTES, 'UTF-8');
          $cDesc = htmlspecialchars((string)$c['description'], ENT_QUOTES, 'UTF-8');
          $cLevel = htmlspecialchars((string)($c['level'] ?? 'Iniciante'), ENT_QUOTES, 'UTF-8');
          $cHours = (int)$step['hours'];
          $certMeta = $step['certMeta'];
          $verifiedBr = $step['verifiedDateBr'];
          $reason = htmlspecialchars((string)$step['reason'], ENT_QUOTES, 'UTF-8');
          $coursePageUrl = '/curso/' . rawurlencode($cId);
        ?>
        <li class="track-step-card bg-white rounded-2xl border border-slate-200 p-4 sm:p-6 shadow-xs transition-colors" data-course-id="<?= htmlspecialchars($cId, ENT_QUOTES, 'UTF-8') ?>">
          <div class="flex flex-col sm:flex-row sm:items-start gap-4">
            <!-- Número do Passo -->
            <div class="flex items-center justify-between sm:block">
              <div class="w-10 h-10 rounded-xl bg-[#008031] text-white font-black text-base flex items-center justify-center flex-shrink-0 tabular-nums shadow-xs">
                <?= $stepNum ?>
              </div>
              <!-- Checkbox mobile no topo direito -->
              <label class="sm:hidden inline-flex items-center gap-2 px-3 py-2 rounded-xl border border-slate-200 bg-slate-50 text-xs font-bold text-slate-700 cursor-pointer select-none min-h-[44px]">
                <input type="checkbox" class="track-step-checkbox w-4 h-4 accent-[#008031] rounded" value="<?= htmlspecialchars($cId, ENT_QUOTES, 'UTF-8') ?>" aria-label="Marcar passo <?= $stepNum ?> (<?= $cTitle ?>) como concluído">
                <span>Concluí</span>
              </label>
            </div>

            <!-- Conteúdo do Cartão -->
            <div class="flex-1 min-w-0">
              <?php if ($reason !== ''): ?>
                <p class="text-xs font-bold text-[#00702a] mb-1.5 leading-snug">
                  <?= $reason ?>
                </p>
              <?php endif; ?>

              <div class="flex flex-wrap items-start justify-between gap-3 mb-2">
                <h3 class="text-base sm:text-lg font-black text-slate-900 leading-snug">
                  <a href="<?= htmlspecialchars($coursePageUrl, ENT_QUOTES, 'UTF-8') ?>" class="hover:text-[#008031] transition-colors">
                    <?= $cTitle ?>
                  </a>
                </h3>
                <!-- Checkbox desktop -->
                <label class="hidden sm:inline-flex items-center gap-2 px-3 py-1.5 rounded-xl border border-slate-200 bg-slate-50 hover:bg-emerald-50/60 text-xs font-bold text-slate-700 cursor-pointer select-none flex-shrink-0 transition-colors min-h-[40px]">
                  <input type="checkbox" class="track-step-checkbox w-4 h-4 accent-[#008031] rounded" value="<?= htmlspecialchars($cId, ENT_QUOTES, 'UTF-8') ?>" aria-label="Marcar passo <?= $stepNum ?> (<?= $cTitle ?>) como concluído">
                  <span>Concluí</span>
                </label>
              </div>

              <p class="text-xs sm:text-sm text-slate-600 leading-relaxed mb-3">
                <?= $cDesc ?>
              </p>

              <!-- Metadados reais do curso -->
              <div class="flex flex-wrap items-center gap-2 mb-4">
                <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-xs font-bold bg-slate-100 text-slate-800 border border-slate-200">
                  <i data-lucide="building-2" class="w-3.5 h-3.5 text-slate-500"></i>
                  <span><?= $cProvider ?></span>
                </span>
                <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-xs font-semibold bg-slate-100 text-slate-700 border border-slate-200 tabular-nums">
                  <i data-lucide="clock" class="w-3.5 h-3.5 text-slate-500"></i>
                  <span><?= $cHours ?>h</span>
                </span>
                <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-xs font-semibold bg-slate-100 text-slate-700 border border-slate-200">
                  <i data-lucide="signal" class="w-3.5 h-3.5 text-slate-500"></i>
                  <span><?= $cLevel ?></span>
                </span>
                <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-xs font-semibold <?= htmlspecialchars((string)$certMeta['pageBadgeClasses'], ENT_QUOTES, 'UTF-8') ?>">
                  <i data-lucide="<?= htmlspecialchars((string)$certMeta['badgeIcon'], ENT_QUOTES, 'UTF-8') ?>" class="w-3.5 h-3.5"></i>
                  <span><?= htmlspecialchars((string)$certMeta['pageBadgeLabel'], ENT_QUOTES, 'UTF-8') ?></span>
                </span>
                <?php if ($verifiedBr !== ''): ?>
                  <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-xs font-semibold bg-emerald-50 text-[#00702a] border border-emerald-200">
                    <i data-lucide="shield-check" class="w-3.5 h-3.5"></i>
                    <span>Verificado em <?= htmlspecialchars($verifiedBr, ENT_QUOTES, 'UTF-8') ?></span>
                  </span>
                <?php endif; ?>
              </div>

              <div class="flex flex-wrap items-center gap-3">
                <a href="<?= htmlspecialchars($coursePageUrl, ENT_QUOTES, 'UTF-8') ?>" class="trilha-course-link inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl text-xs sm:text-sm font-bold bg-[#008031] hover:bg-[#006827] text-white transition-colors min-h-[44px] w-full sm:w-auto" data-course-id="<?= htmlspecialchars($cId, ENT_QUOTES, 'UTF-8') ?>" data-step-number="<?= $stepNum ?>">
                  <span>Ver detalhes e acessar curso</span>
                  <i data-lucide="arrow-right" class="w-4 h-4"></i>
                </a>
              </div>
            </div>
          </div>
        </li>
        <?php endforeach; ?>
      </ol>
    </section>

    <!-- Fechamento da Trilha: Ferramentas do Portal + Mural de Vagas -->
    <section aria-labelledby="closing-heading" class="mb-8 sm:mb-10">
      <h2 id="closing-heading" class="text-lg sm:text-xl font-black text-slate-900 mb-2">
        Fechamento da trilha: hora de se candidatar
      </h2>
      <p class="text-xs sm:text-sm text-slate-600 mb-4">
        Depois de concluir os cursos, use as ferramentas gratuitas do portal para transformar seu aprendizado em entrevista e vaga:
      </p>

      <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <?php foreach ($track['closingTools'] as $tool): ?>
          <a href="<?= htmlspecialchars($tool['url'], ENT_QUOTES, 'UTF-8') ?>" class="group bg-white rounded-2xl border border-slate-200 p-5 hover:border-[#008031] hover:shadow-sm transition-all flex flex-col justify-between min-h-[140px]">
            <div>
              <div class="w-10 h-10 rounded-xl bg-emerald-50 text-[#008031] flex items-center justify-center mb-3">
                <i data-lucide="<?= htmlspecialchars($tool['icon'], ENT_QUOTES, 'UTF-8') ?>" class="w-5 h-5"></i>
              </div>
              <h3 class="text-sm sm:text-base font-black text-slate-900 group-hover:text-[#008031] transition-colors mb-1">
                <?= htmlspecialchars($tool['title'], ENT_QUOTES, 'UTF-8') ?>
              </h3>
              <p class="text-xs text-slate-600 leading-relaxed">
                <?= htmlspecialchars($tool['description'], ENT_QUOTES, 'UTF-8') ?>
              </p>
            </div>
            <span class="mt-4 inline-flex items-center gap-1.5 text-xs font-bold text-[#00702a]">
              <span><?= htmlspecialchars($tool['cta'], ENT_QUOTES, 'UTF-8') ?></span>
              <i data-lucide="arrow-right" class="w-3.5 h-3.5"></i>
            </span>
          </a>
        <?php endforeach; ?>
      </div>
    </section>

    <!-- Leituras Relacionadas do Blog -->
    <?php if (!empty($track['relatedPosts'])): ?>
    <section aria-labelledby="blog-heading" class="bg-white rounded-2xl border border-slate-200 p-5 sm:p-7">
      <div class="flex items-center justify-between gap-2 mb-4 flex-wrap">
        <h2 id="blog-heading" class="text-lg font-black text-slate-900 flex items-center gap-2">
          <i data-lucide="newspaper" class="w-5 h-5 text-[#008031]"></i>
          <span>Guias relacionados no Blog</span>
        </h2>
        <a href="/blog" class="text-xs font-bold text-[#00702a] hover:underline">Ver todos os artigos</a>
      </div>

      <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <?php foreach ($track['relatedPosts'] as $post):
          $pSlug = (string)($post['slug'] ?? $post['id'] ?? '');
          $pTitle = htmlspecialchars((string)($post['title'] ?? ''), ENT_QUOTES, 'UTF-8');
          $pDate = !empty($post['publishedAt']) ? date('d/m/Y', strtotime((string)$post['publishedAt'])) : '';
        ?>
          <a href="/artigo/<?= rawurlencode($pSlug) ?>" class="block p-4 rounded-xl bg-slate-50 border border-slate-200 hover:border-[#008031] transition-colors">
            <?php if ($pDate !== ''): ?>
              <span class="text-[11px] font-semibold text-slate-500 block mb-1"><?= htmlspecialchars($pDate, ENT_QUOTES, 'UTF-8') ?></span>
            <?php endif; ?>
            <h3 class="text-xs sm:text-sm font-bold text-slate-900 leading-snug mb-2">
              <?= $pTitle ?>
            </h3>
            <span class="text-xs font-bold text-[#00702a] inline-flex items-center gap-1">
              <span>Ler artigo</span>
              <i data-lucide="arrow-right" class="w-3.5 h-3.5"></i>
            </span>
          </a>
        <?php endforeach; ?>
      </div>
    </section>
    <?php endif; ?>

  </main>

  <?php include __DIR__ . '/includes/footer-publico.php'; ?>
  <script defer src="/src/shared-shell.js?v=5.63.0"></script>

  <script type="application/json" id="vpt-trilha-boot"><?= json_encode(['slug' => $track['slug']], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?></script>
  <script>
    document.addEventListener('DOMContentLoaded', function() {
      if (window.lucide) window.lucide.createIcons();

      var trackSlug = (function(){ try { return (JSON.parse(document.getElementById('vpt-trilha-boot')?.textContent || '{}').slug) || ''; } catch (e) { return ''; } })();
      var storageKey = 'vpt_trilha_progress_v1';
      var checkboxes = Array.prototype.slice.call(document.querySelectorAll('.track-step-checkbox'));
      var progressLabel = document.getElementById('track-progress-label');
      var progressFill = document.getElementById('track-progress-fill');
      var progressBar = document.getElementById('track-progressbar');
      var resetBtn = document.getElementById('track-reset-btn');
      var totalSteps = <?= (int)$track['stepsCount'] ?>;

      function loadAllProgress() {
        try {
          var raw = localStorage.getItem(storageKey);
          var parsed = raw ? JSON.parse(raw) : {};
          return (parsed && typeof parsed === 'object') ? parsed : {};
        } catch (e) {
          return {};
        }
      }

      function saveTrackProgress(completedIds) {
        try {
          var all = loadAllProgress();
          all[trackSlug] = completedIds;
          localStorage.setItem(storageKey, JSON.stringify(all));
        } catch (e) {}
      }

      function syncUI(completedIds) {
        var set = {};
        completedIds.forEach(function(id) { set[id] = true; });

        checkboxes.forEach(function(cb) {
          cb.checked = !!set[cb.value];
        });

        document.querySelectorAll('.track-step-card').forEach(function(card) {
          var cid = card.getAttribute('data-course-id');
          if (set[cid]) {
            card.classList.add('border-emerald-300', 'bg-emerald-50/30');
          } else {
            card.classList.remove('border-emerald-300', 'bg-emerald-50/30');
          }
        });

        var doneCount = Object.keys(set).length;
        var pct = totalSteps > 0 ? Math.round((doneCount / totalSteps) * 100) : 0;
        if (progressLabel) {
          progressLabel.textContent = doneCount + ' de ' + totalSteps + ' passos (' + pct + '%)';
        }
        if (progressFill) {
          progressFill.style.width = pct + '%';
        }
        if (progressBar) {
          progressBar.setAttribute('aria-valuenow', String(doneCount));
        }
        if (resetBtn) {
          resetBtn.classList.toggle('hidden', doneCount === 0);
        }
      }

      var initialAll = loadAllProgress();
      var currentIds = Array.isArray(initialAll[trackSlug]) ? initialAll[trackSlug] : [];
      syncUI(currentIds);

      function trackGaEvent(eventName, params) {
        if (typeof window.gtag === 'function') {
          window.gtag('event', eventName, params || {});
        }
      }

      trackGaEvent('view_trilha', {
        trilha_slug: trackSlug,
        trilha_title: <?= json_encode($track['shortTitle'], JSON_UNESCAPED_UNICODE) ?>,
        steps_count: totalSteps,
        total_hours: <?= (int)$track['totalHours'] ?>
      });

      document.querySelectorAll('.trilha-course-link').forEach(function(link) {
        link.addEventListener('click', function() {
          trackGaEvent('click_trilha_course', {
            trilha_slug: trackSlug,
            course_id: link.getAttribute('data-course-id') || '',
            step_number: parseInt(link.getAttribute('data-step-number') || '0', 10)
          });
        });
      });

      checkboxes.forEach(function(cb) {
        cb.addEventListener('change', function() {
          var cid = cb.value;
          var nextSet = {};
          currentIds.forEach(function(id) { nextSet[id] = true; });
          if (cb.checked) {
            nextSet[cid] = true;
          } else {
            delete nextSet[cid];
          }
          currentIds = Object.keys(nextSet);
          saveTrackProgress(currentIds);
          syncUI(currentIds);

          if (cb.checked) {
            trackGaEvent('complete_trilha_step', {
              trilha_slug: trackSlug,
              course_id: cid,
              completed_steps: currentIds.length,
              total_steps: totalSteps
            });
          }
        });
      });

      if (resetBtn) {
        resetBtn.addEventListener('click', function() {
          currentIds = [];
          saveTrackProgress(currentIds);
          syncUI(currentIds);
        });
      }
    });
  </script>
  <script defer src="/src/vlibras.js?v=5.63.0"></script>
</body>
</html>
