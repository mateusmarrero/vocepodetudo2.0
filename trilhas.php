<?php
/**
 * trilhas.php - Índice Oficial das Trilhas Guiadas por Objetivo (SSR)
 * Portal Você Pode Tudo — vocepodetudo.com
 */

declare(strict_types=1);

require_once __DIR__ . '/api/config.php';
require_once __DIR__ . '/api/trilhas.php';

$tracks = vptGetAllPublishedTracks();
$totalTracks = count($tracks);
$canonicalUrl = 'https://vocepodetudo.com/trilhas';
$seoTitle = 'Trilhas Guiadas por Objetivo — Cursos Gratuitos em Sequência | Você Pode Tudo';
$seoDesc = 'Não sabe por onde começar? Escolha uma das ' . $totalTracks . ' trilhas guiadas por objetivo (Primeiro Emprego, TI do Zero, Administração, Atendimento, Finanças e Serviço Público) com cursos reais e cargas horárias verificadas.';

$itemListElements = [];
foreach ($tracks as $idx => $t) {
    $itemListElements[] = [
        '@type' => 'ListItem',
        'position' => $idx + 1,
        'name' => $t['title'],
        'url' => 'https://vocepodetudo.com/trilha/' . rawurlencode($t['slug']),
    ];
}

$schemaGraph = [
    '@context' => 'https://schema.org',
    '@graph' => [
        [
            '@type' => 'CollectionPage',
            'name' => 'Trilhas Guiadas por Objetivo',
            'description' => $seoDesc,
            'url' => $canonicalUrl,
            'inLanguage' => 'pt-BR',
        ],
        [
            '@type' => 'ItemList',
            'name' => 'Trilhas de Aprendizagem Você Pode Tudo',
            'numberOfItems' => $totalTracks,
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
  <title><?= htmlspecialchars($seoTitle, ENT_QUOTES, 'UTF-8') ?></title>
  <meta name="description" content="<?= htmlspecialchars($seoDesc, ENT_QUOTES, 'UTF-8') ?>">
  <meta name="robots" content="index, follow, max-image-preview:large, max-snippet:-1, max-video-preview:-1">
  <link rel="canonical" href="<?= htmlspecialchars($canonicalUrl, ENT_QUOTES, 'UTF-8') ?>">

  <meta property="og:type" content="website">
  <meta property="og:site_name" content="Você Pode Tudo">
  <meta property="og:locale" content="pt_BR">
  <meta property="og:url" content="<?= htmlspecialchars($canonicalUrl, ENT_QUOTES, 'UTF-8') ?>">
  <meta property="og:title" content="<?= htmlspecialchars($seoTitle, ENT_QUOTES, 'UTF-8') ?>">
  <meta property="og:description" content="<?= htmlspecialchars($seoDesc, ENT_QUOTES, 'UTF-8') ?>">
  <meta property="og:image" content="https://vocepodetudo.com/assets/og-thumb.jpg?v=1">
  <meta property="og:image:secure_url" content="https://vocepodetudo.com/assets/og-thumb.jpg?v=1">
  <meta property="og:image:width" content="300">
  <meta property="og:image:height" content="300">
  <meta property="og:image:type" content="image/jpeg">

  <link rel="icon" type="image/png" sizes="32x32" href="/assets/logo-icon.png">
  <link rel="icon" type="image/png" sizes="192x192" href="/assets/icon-192.png">
  <link rel="apple-touch-icon" href="/assets/icon-192.png">
  <link rel="manifest" href="/manifest.json">
  <meta name="theme-color" content="#009639">

  <link rel="preconnect" href="https://unpkg.com" crossorigin>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,600;12..96,700;12..96,800&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap">
  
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

  <div class="bg-[#003819] text-emerald-50 py-1.5 px-4 text-xs font-semibold border-b border-emerald-900/60">
    <div class="max-w-7xl mx-auto flex items-center justify-between gap-2">
      <div class="flex items-center gap-2 min-w-0">
        <span class="inline-flex items-center justify-center w-2 h-2 rounded-full bg-[#ffcc29] flex-shrink-0"></span>
        <span class="truncate">Trilhas Guiadas por Objetivo — <?= $totalTracks ?> Roteiros Prontos</span>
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

  <main id="main-content" tabindex="-1" class="flex-1 max-w-6xl mx-auto w-full px-4 sm:px-6 lg:px-8 py-6 sm:py-10 pb-24 sm:pb-14">

    <nav class="flex items-center gap-2 text-xs font-semibold text-slate-500 mb-5 flex-wrap" aria-label="Navegação Estrutural">
      <a href="/" class="hover:text-[#009639] transition-colors">Início</a>
      <span class="text-slate-300">/</span>
      <span class="text-slate-900 font-bold">Trilhas Guiadas</span>
    </nav>

    <section class="bg-white rounded-2xl p-6 sm:p-8 border border-slate-200 shadow-xs mb-8">
      <div class="inline-flex items-center gap-1.5 px-3 py-1 rounded-lg text-xs font-bold bg-emerald-50 dark:bg-emerald-950/50 text-[#00702a] dark:text-emerald-300 border border-emerald-200 mb-3">
        <i data-lucide="compass" class="w-3.5 h-3.5"></i>
        <span>Comece por um objetivo</span>
      </div>
      <h1 class="text-2xl sm:text-3xl lg:text-4xl font-black text-slate-900 tracking-tight leading-tight mb-3">
        Trilhas Guiadas de Cursos Gratuitos
      </h1>
      <p class="text-sm sm:text-base text-slate-600 leading-relaxed max-w-3xl">
        Em vez de procurar cursos soltos, escolha seu objetivo abaixo e siga uma sequência lógica do básico ao aplicado — com cargas horárias reais, selo de certificado verificado por etapa e ferramentas práticas de fechamento.
      </p>
    </section>

    <section aria-label="Lista de trilhas por objetivo" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5 mb-10">
      <?php foreach ($tracks as $t):
        $tUrl = '/trilha/' . rawurlencode($t['slug']);
        $certBadge = $t['allFreeCert']
            ? 'Certificado grátis em todas as etapas'
            : "{$t['freeCertCount']}/{$t['stepsCount']} com certificado grátis";
      ?>
      <article class="bg-white rounded-2xl border border-slate-200 p-5 sm:p-6 shadow-xs hover:border-[#008031] hover:shadow-md transition-all flex flex-col justify-between">
        <div>
          <div class="flex items-center justify-between gap-2 mb-3">
            <div class="w-10 h-10 rounded-xl bg-emerald-50 text-[#008031] flex items-center justify-center flex-shrink-0">
              <i data-lucide="<?= htmlspecialchars($t['icon'], ENT_QUOTES, 'UTF-8') ?>" class="w-5 h-5"></i>
            </div>
            <span class="inline-flex items-center px-2.5 py-1 rounded-lg text-[11px] font-bold bg-slate-100 text-slate-700 border border-slate-200">
              <?= htmlspecialchars($t['badge'], ENT_QUOTES, 'UTF-8') ?>
            </span>
          </div>

          <h2 class="text-lg font-black text-slate-900 leading-snug mb-2">
            <a href="<?= htmlspecialchars($tUrl, ENT_QUOTES, 'UTF-8') ?>" class="hover:text-[#008031] transition-colors">
              <?= htmlspecialchars($t['shortTitle'], ENT_QUOTES, 'UTF-8') ?>
            </a>
          </h2>
          <p class="text-xs sm:text-sm text-slate-600 leading-relaxed mb-4">
            <?= htmlspecialchars($t['subtitle'], ENT_QUOTES, 'UTF-8') ?>
          </p>

          <div class="flex flex-wrap items-center gap-2 mb-4">
            <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-xs font-semibold bg-slate-100 text-slate-700 tabular-nums">
              <i data-lucide="layers" class="w-3.5 h-3.5 text-slate-500"></i>
              <span><?= $t['stepsCount'] ?> cursos</span>
            </span>
            <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-xs font-semibold bg-slate-100 text-slate-700 tabular-nums">
              <i data-lucide="clock" class="w-3.5 h-3.5 text-slate-500"></i>
              <span><?= $t['totalHours'] ?>h reais</span>
            </span>
            <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-xs font-semibold bg-emerald-50 dark:bg-emerald-950/50 text-[#00702a] dark:text-emerald-300 border border-emerald-200">
              <i data-lucide="award" class="w-3.5 h-3.5"></i>
              <span><?= htmlspecialchars($certBadge, ENT_QUOTES, 'UTF-8') ?></span>
            </span>
          </div>
        </div>

        <a href="<?= htmlspecialchars($tUrl, ENT_QUOTES, 'UTF-8') ?>" class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl text-xs sm:text-sm font-bold bg-[#008031] hover:bg-[#006827] text-white transition-colors min-h-[44px] w-full">
          <span>Começar trilha</span>
          <i data-lucide="arrow-right" class="w-4 h-4"></i>
        </a>
      </article>
      <?php endforeach; ?>
    </section>

    <section class="bg-slate-100/80 dark:bg-slate-800/80 border border-slate-200 rounded-2xl p-5 sm:p-6 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
      <div>
        <h2 class="text-base font-black text-slate-900 mb-1">Prefere explorar o catálogo completo?</h2>
        <p class="text-xs sm:text-sm text-slate-600">Navegue por todos os 538 cursos gratuitos de 55 instituições com filtros por área, nível e certificado.</p>
      </div>
      <a href="/#catalog-view" class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl text-xs sm:text-sm font-bold bg-white hover:bg-slate-50 text-slate-800 border border-slate-300 transition-colors min-h-[44px] flex-shrink-0 w-full sm:w-auto">
        <span>Ver catálogo completo</span>
        <i data-lucide="arrow-right" class="w-4 h-4"></i>
      </a>
    </section>

  </main>

  <?php include __DIR__ . '/includes/footer-publico.php'; ?>
  <script defer src="/src/shared-shell.js?v=5.63.0"></script>
  <script>
    document.addEventListener('DOMContentLoaded', function() {
      if (window.lucide) window.lucide.createIcons();
    });
  </script>
  <script defer src="/src/vlibras.js?v=5.63.0"></script>
</body>
</html>
