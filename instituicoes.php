<?php
/**
 * instituicoes.php - Diretório e Análise Editorial das Instituições (SSR)
 * Portal Você Pode Tudo — vocepodetudo.com
 */

declare(strict_types=1);

require_once __DIR__ . '/api/config.php';
require_once __DIR__ . '/api/instituicoes.php';

$institutions = vptGetAllInstitutionsSummary();
$totalInstitutions = count($institutions);
$topTen = array_values(array_filter($institutions, static fn($i) => !empty($i['editorial'])));
$others = array_values(array_filter($institutions, static fn($i) => empty($i['editorial'])));

$canonicalUrl = 'https://vocepodetudo.com/instituicoes';
$seoTitle = "Análise das {$totalInstitutions} Instituições com Cursos Gratuitos | Você Pode Tudo";
$seoDesc = "Conheça o perfil, áreas fortes e regras de certificado das {$totalInstitutions} instituições catalogadas no Você Pode Tudo, com destaque editorial para as 10 principais.";

$itemListElements = [];
foreach ($topTen as $idx => $inst) {
    $itemListElements[] = [
        '@type' => 'ListItem',
        'position' => $idx + 1,
        'name' => $inst['name'],
        'url' => 'https://vocepodetudo.com/instituicao/' . rawurlencode($inst['slug']),
    ];
}

$schemaGraph = [
    '@context' => 'https://schema.org',
    '@graph' => [
        [
            '@type' => 'CollectionPage',
            'name' => 'Instituições de Ensino Catalogadas',
            'description' => $seoDesc,
            'url' => $canonicalUrl,
            'inLanguage' => 'pt-BR',
        ],
        [
            '@type' => 'ItemList',
            'name' => 'Principais Instituições com Cursos Gratuitos',
            'numberOfItems' => count($topTen),
            'itemListElement' => $itemListElements,
        ],
        [
            '@type' => 'BreadcrumbList',
            'itemListElement' => [
                ['@type' => 'ListItem', 'position' => 1, 'name' => 'Início', 'item' => 'https://vocepodetudo.com/'],
                ['@type' => 'ListItem', 'position' => 2, 'name' => 'Instituições', 'item' => $canonicalUrl],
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

  <div class="bg-[#003819] text-emerald-50 py-1.5 px-4 text-xs font-semibold border-b border-emerald-900/60">
    <div class="max-w-7xl mx-auto flex items-center justify-between gap-2">
      <div class="flex items-center gap-2 min-w-0">
        <span class="inline-flex items-center justify-center w-2 h-2 rounded-full bg-[#ffcc29] flex-shrink-0"></span>
        <span class="truncate">Análise Editorial de <?= $totalInstitutions ?> Instituições Catalogadas</span>
      </div>
      <div class="flex items-center gap-4 text-[11px] flex-shrink-0">
        <a href="/trilhas" class="hover:text-[#ffcc29] transition-colors">Trilhas Guiadas</a>
        <a href="/comparativos" class="text-[#ffcc29] hover:underline font-bold">Comparativos</a>
      </div>
    </div>
  </div>

  <?php
    $vptActiveNav = 'cursos';
    $vptHeaderSublabel = 'Instituições';
    include __DIR__ . '/includes/header-publico.php';
  ?>

  <main id="main-content" tabindex="-1" class="flex-1 max-w-6xl mx-auto w-full px-4 sm:px-6 lg:px-8 py-6 sm:py-10 pb-24 sm:pb-14">

    <nav class="flex items-center gap-2 text-xs font-semibold text-slate-500 mb-5 flex-wrap" aria-label="Navegação Estrutural">
      <a href="/" class="hover:text-[#009639] transition-colors">Início</a>
      <span class="text-slate-300">/</span>
      <span class="text-slate-900 font-bold">Instituições</span>
    </nav>

    <section class="bg-white rounded-2xl p-6 sm:p-8 border border-slate-200 shadow-xs mb-8">
      <div class="inline-flex items-center gap-1.5 px-3 py-1 rounded-lg text-xs font-bold bg-emerald-50 dark:bg-emerald-950/50 text-[#00702a] dark:text-emerald-300 border border-emerald-200 mb-3">
        <i data-lucide="building-2" class="w-3.5 h-3.5"></i>
        <span>Curadoria por Instituição</span>
      </div>
      <h1 class="text-2xl sm:text-3xl lg:text-4xl font-black text-slate-900 tracking-tight leading-tight mb-3">
        Guia das <?= $totalInstitutions ?> Instituições do Catálogo
      </h1>
      <p class="text-sm sm:text-base text-slate-600 leading-relaxed max-w-3xl">
        Antes de se matricular, entenda o perfil de cada plataforma ofertante: quantos cursos gratuitos reais ela possui, quais áreas são seu ponto forte e como funciona a emissão de certificado.
      </p>
    </section>

    <section aria-label="Top 10 instituições com análise editorial" class="mb-10">
      <h2 class="text-lg sm:text-xl font-black text-slate-900 mb-4">10 Instituições com Análise Editorial Completa</h2>
      <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
        <?php foreach ($topTen as $inst):
          $ed = $inst['editorial'];
          $url = '/instituicao/' . rawurlencode($inst['slug']);
        ?>
        <article class="bg-white rounded-2xl border border-slate-200 p-5 sm:p-6 shadow-xs hover:border-[#008031] transition-all flex flex-col justify-between">
          <div>
            <div class="flex items-start justify-between gap-3 mb-2">
              <h3 class="text-lg font-black text-slate-900 leading-snug">
                <a href="<?= htmlspecialchars($url, ENT_QUOTES, 'UTF-8') ?>" class="hover:text-[#008031] transition-colors">
                  <?= htmlspecialchars($inst['name'], ENT_QUOTES, 'UTF-8') ?>
                </a>
              </h3>
              <span class="px-2.5 py-1 rounded-lg text-xs font-black bg-emerald-50 dark:bg-emerald-950/50 text-[#00702a] dark:text-emerald-300 border border-emerald-200 flex-shrink-0 tabular-nums">
                <?= $inst['total'] ?> cursos
              </span>
            </div>
            <p class="text-xs font-bold text-[#002776] mb-2"><?= htmlspecialchars($ed['headline'], ENT_QUOTES, 'UTF-8') ?></p>
            <p class="text-xs sm:text-sm text-slate-600 leading-relaxed mb-3"><?= htmlspecialchars($ed['profile'], ENT_QUOTES, 'UTF-8') ?></p>
            <div class="text-xs text-slate-700 bg-slate-50 rounded-xl p-3 border border-slate-200/80 mb-4 space-y-1">
              <div><strong>Certificados grátis:</strong> <span class="tabular-nums"><?= $inst['free'] ?> de <?= $inst['total'] ?></span></div>
              <div><strong>Áreas fortes:</strong> <?= htmlspecialchars($ed['strongAreas'], ENT_QUOTES, 'UTF-8') ?></div>
            </div>
          </div>
          <a href="<?= htmlspecialchars($url, ENT_QUOTES, 'UTF-8') ?>" class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl text-xs sm:text-sm font-bold bg-[#008031] hover:bg-[#006827] text-white transition-colors min-h-[44px] w-full">
            <span>Ver análise e <?= $inst['total'] ?> cursos</span>
            <i data-lucide="arrow-right" class="w-4 h-4"></i>
          </a>
        </article>
        <?php endforeach; ?>
      </div>
    </section>

    <section aria-label="Demais instituições do catálogo" class="bg-white rounded-2xl border border-slate-200 p-6 sm:p-8 shadow-xs">
      <h2 class="text-lg sm:text-xl font-black text-slate-900 mb-2">Outras <?= count($others) ?> Instituições Catalogadas</h2>
      <p class="text-xs sm:text-sm text-slate-600 mb-5">Clique em qualquer instituição para ver o detalhamento de certificados e a lista completa de cursos disponíveis.</p>
      <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
        <?php foreach ($others as $inst):
          $url = '/instituicao/' . rawurlencode($inst['slug']);
        ?>
        <a href="<?= htmlspecialchars($url, ENT_QUOTES, 'UTF-8') ?>" class="p-3.5 rounded-xl bg-slate-50 hover:bg-emerald-50/70 border border-slate-200 hover:border-emerald-300 transition-colors flex items-center justify-between gap-2">
          <div class="min-w-0">
            <strong class="text-xs sm:text-sm font-bold text-slate-900 block truncate"><?= htmlspecialchars($inst['name'], ENT_QUOTES, 'UTF-8') ?></strong>
            <span class="text-[11px] text-slate-500 block truncate"><?= htmlspecialchars(implode(', ', array_slice($inst['topAreas'], 0, 2)) ?: 'Qualificação', ENT_QUOTES, 'UTF-8') ?></span>
          </div>
          <span class="text-xs font-black text-[#00702a] bg-white px-2.5 py-1 rounded-lg border border-slate-200 flex-shrink-0 tabular-nums">
            <?= $inst['total'] ?>
          </span>
        </a>
        <?php endforeach; ?>
      </div>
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
