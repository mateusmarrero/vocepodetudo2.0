<?php
/**
 * instituicao.php - Página Individual de Análise por Instituição (SSR)
 * Portal Você Pode Tudo — vocepodetudo.com
 */

declare(strict_types=1);

$rawSlug = trim((string)($_GET['slug'] ?? ''));
if ($rawSlug === '') {
    $uriPath = parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH) ?: '';
    if (preg_match('#^/instituicao/([a-zA-Z0-9_-]+)#i', $uriPath, $m)) {
        $rawSlug = $m[1];
    }
}
$slug = preg_replace('/[^a-zA-Z0-9_-]/', '', $rawSlug);

require_once __DIR__ . '/api/config.php';
require_once __DIR__ . '/api/instituicoes.php';

$inst = vptFindInstitutionBySlug($slug);

if (!$inst) {
    http_response_code(404);
    header('Cache-Control: no-cache, no-store, must-revalidate, max-age=0');
    header('X-Robots-Tag: noindex, follow');
    ?>
    <!DOCTYPE html>
    <html lang="pt-BR">
    <head>
      <meta charset="UTF-8">
      <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
      <title>Instituição Não Encontrada — Você Pode Tudo</title>
      <meta name="robots" content="noindex, follow">
      <link rel="stylesheet" href="/src/tailwind.css?v=5.63.0">
      <link rel="stylesheet" href="/src/style.min.css?v=5.74.0">
    </head>
    <body class="bg-slate-50 text-slate-900 min-h-screen flex flex-col justify-between antialiased">
      <main class="max-w-xl mx-auto px-4 py-16 text-center flex-1 flex flex-col items-center justify-center">
        <h1 class="text-2xl sm:text-3xl font-black text-slate-900 mb-3">Instituição não encontrada</h1>
        <p class="text-sm text-slate-600 mb-6">Veja todas as instituições catalogadas no Você Pode Tudo com cursos gratuitos.</p>
        <a href="/instituicoes" class="px-5 py-3 rounded-xl bg-[#008031] text-white font-bold text-sm">Ver todas as instituições</a>
      </main>
    </body>
    </html>
    <?php
    exit;
}

$instName = $inst['name'];
$ed = $inst['editorial'];
$canonicalUrl = 'https://vocepodetudo.com/instituicao/' . rawurlencode($inst['slug']);
$seoTitle = "{$instName}: Análise Editorial e {$inst['total']} Cursos Gratuitos | Você Pode Tudo";
$seoDesc = "Veja os {$inst['total']} cursos de {$instName} catalogados no Você Pode Tudo ({$inst['free']} com certificado gratuito), áreas fortes e como emitir o certificado.";

$schemaGraph = [
    '@context' => 'https://schema.org',
    '@graph' => [
        [
            '@type' => 'CollectionPage',
            'name' => $instName . ' — Cursos Gratuitos',
            'description' => $seoDesc,
            'url' => $canonicalUrl,
            'inLanguage' => 'pt-BR',
        ],
        [
            '@type' => 'BreadcrumbList',
            'itemListElement' => [
                ['@type' => 'ListItem', 'position' => 1, 'name' => 'Início', 'item' => 'https://vocepodetudo.com/'],
                ['@type' => 'ListItem', 'position' => 2, 'name' => 'Instituições', 'item' => 'https://vocepodetudo.com/instituicoes'],
                ['@type' => 'ListItem', 'position' => 3, 'name' => $instName, 'item' => $canonicalUrl],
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
        <span class="truncate"><?= htmlspecialchars($instName, ENT_QUOTES, 'UTF-8') ?> — <?= $inst['total'] ?> Cursos Catalogados</span>
      </div>
      <div class="flex items-center gap-4 text-[11px] flex-shrink-0">
        <a href="/instituicoes" class="hover:text-[#ffcc29] transition-colors">Todas as Instituições</a>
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
      <a href="/instituicoes" class="hover:text-[#009639] transition-colors">Instituições</a>
      <span class="text-slate-300">/</span>
      <span class="text-slate-900 font-bold"><?= htmlspecialchars($instName, ENT_QUOTES, 'UTF-8') ?></span>
    </nav>

    <section class="bg-white rounded-2xl p-6 sm:p-8 border border-slate-200 shadow-xs mb-6">
      <h1 class="text-2xl sm:text-3xl font-black text-slate-900 leading-tight mb-2">
        <?= htmlspecialchars($instName, ENT_QUOTES, 'UTF-8') ?>
      </h1>
      <p class="text-sm text-slate-600 mb-5">
        Resumo factual do catálogo para esta instituição ofertante (aulas gratuitas em todos os cursos listados).
      </p>

      <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 text-xs">
        <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200">
          <span class="text-slate-500 font-bold block">Total no catálogo</span>
          <strong class="text-lg font-black text-slate-900 tabular-nums"><?= $inst['total'] ?> cursos</strong>
        </div>
        <div class="p-3.5 rounded-xl bg-emerald-50/70 border border-emerald-200">
          <span class="text-[#00702a] font-bold block">Certificado grátis</span>
          <strong class="text-lg font-black text-[#00702a] tabular-nums"><?= $inst['free'] ?></strong>
        </div>
        <div class="p-3.5 rounded-xl bg-amber-50/70 border border-amber-200">
          <span class="text-amber-900 font-bold block">Cert. pago / ouvinte</span>
          <strong class="text-lg font-black text-amber-900 tabular-nums"><?= $inst['paid'] ?> / <?= $inst['none'] ?></strong>
        </div>
        <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200">
          <span class="text-slate-500 font-bold block">Links verificados</span>
          <strong class="text-lg font-black text-[#002776] tabular-nums"><?= $inst['verifiedCount'] ?> de <?= $inst['total'] ?></strong>
        </div>
      </div>
    </section>

    <section class="bg-white rounded-2xl p-6 sm:p-8 border border-emerald-200 shadow-xs mb-8 space-y-4" aria-label="Análise Editorial Você Pode Tudo">
      <div class="inline-flex items-center gap-1.5 px-3 py-1 rounded-lg text-xs font-bold bg-emerald-50 text-[#00702a] border border-emerald-200">
        <i data-lucide="compass" class="w-3.5 h-3.5"></i>
        <span>Análise Editorial Você Pode Tudo</span>
      </div>
      <?php if ($ed): ?>
        <h2 class="text-lg sm:text-xl font-black text-slate-900"><?= htmlspecialchars($ed['headline'], ENT_QUOTES, 'UTF-8') ?></h2>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-xs sm:text-sm">
          <div class="p-4 rounded-xl bg-slate-50 border border-slate-200">
            <h3 class="font-black text-[#002776] uppercase text-xs mb-1">Perfil da instituição</h3>
            <p class="text-slate-700 leading-relaxed"><?= htmlspecialchars($ed['profile'], ENT_QUOTES, 'UTF-8') ?></p>
          </div>
          <div class="p-4 rounded-xl bg-slate-50 border border-slate-200">
            <h3 class="font-black text-[#002776] uppercase text-xs mb-1">Como funciona o certificado</h3>
            <p class="text-slate-700 leading-relaxed"><?= htmlspecialchars($ed['certHowItWorks'], ENT_QUOTES, 'UTF-8') ?></p>
          </div>
          <div class="p-4 rounded-xl bg-slate-50 border border-slate-200">
            <h3 class="font-black text-[#002776] uppercase text-xs mb-1">Áreas fortes</h3>
            <p class="text-slate-700 leading-relaxed"><?= htmlspecialchars($ed['strongAreas'], ENT_QUOTES, 'UTF-8') ?></p>
          </div>
          <div class="p-4 rounded-xl bg-emerald-50/50 border border-emerald-200">
            <h3 class="font-black text-[#00702a] uppercase text-xs mb-1">Nota da curadoria</h3>
            <p class="text-slate-700 leading-relaxed"><?= htmlspecialchars($ed['curationNote'], ENT_QUOTES, 'UTF-8') ?></p>
          </div>
        </div>
      <?php else: ?>
        <h2 class="text-lg sm:text-xl font-black text-slate-900">Perfil no Catálogo</h2>
        <p class="text-xs sm:text-sm text-slate-700 leading-relaxed">
          A instituição <strong><?= htmlspecialchars($instName, ENT_QUOTES, 'UTF-8') ?></strong> soma <strong><?= $inst['total'] ?></strong> curso<?= $inst['total'] === 1 ? '' : 's' ?> catalogado<?= $inst['total'] === 1 ? '' : 's' ?> no Você Pode Tudo, totalizando <strong><?= $inst['totalHours'] ?> horas</strong> de conteúdo online gratuito<?php if (!empty($inst['topAreas'])): ?> com foco principal em <strong><?= htmlspecialchars(implode(', ', $inst['topAreas']), ENT_QUOTES, 'UTF-8') ?></strong><?php endif; ?>.
        </p>
      <?php endif; ?>
    </section>

    <section aria-label="Lista de cursos da instituição">
      <h2 class="text-lg sm:text-xl font-black text-slate-900 mb-4">Cursos de <?= htmlspecialchars($instName, ENT_QUOTES, 'UTF-8') ?> (<?= $inst['total'] ?>)</h2>
      <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
        <?php foreach ($inst['courses'] as $c):
          $cUrl = '/curso/' . rawurlencode((string)$c['id']);
          $status = (string)($c['certificateStatus'] ?? (!empty($c['hasFreeCertificate']) ? 'free' : 'none'));
          $certLabel = $status === 'free' ? 'Certificado Grátis' : ($status === 'paid_optional' ? 'Cert. Pago Opcional' : 'Modo Ouvinte');
          $certClass = $status === 'free' ? 'bg-emerald-50 text-[#00702a] border-emerald-200' : 'bg-amber-50 text-amber-900 border-amber-200';
          $verBr = '';
          if (!empty($c['verifiedAt']) && preg_match('/^(\d{4})-(\d{2})-(\d{2})/', (string)$c['verifiedAt'], $vm)) {
              $verBr = "{$vm[3]}/{$vm[2]}/{$vm[1]}";
          }
        ?>
        <article class="bg-white rounded-2xl border border-slate-200 p-5 shadow-xs hover:border-[#008031] transition-all flex flex-col justify-between">
          <div>
            <div class="flex items-center justify-between gap-2 mb-2 flex-wrap">
              <span class="px-2.5 py-0.5 rounded-lg text-[11px] font-bold border <?= $certClass ?>">
                <?= htmlspecialchars($certLabel, ENT_QUOTES, 'UTF-8') ?>
              </span>
              <span class="text-[11px] font-bold text-slate-500 tabular-nums">
                <?= (int)($c['workloadHours'] ?? 20) ?>h<?= $verBr !== '' ? ' • Verif. ' . $verBr : '' ?>
              </span>
            </div>
            <h3 class="text-base font-black text-slate-900 leading-snug mb-2">
              <a href="<?= htmlspecialchars($cUrl, ENT_QUOTES, 'UTF-8') ?>" class="hover:text-[#008031] transition-colors">
                <?= htmlspecialchars((string)$c['title'], ENT_QUOTES, 'UTF-8') ?>
              </a>
            </h3>
            <p class="text-xs text-slate-600 leading-relaxed line-clamp-3 mb-4">
              <?= htmlspecialchars((string)($c['description'] ?? ''), ENT_QUOTES, 'UTF-8') ?>
            </p>
          </div>
          <a href="<?= htmlspecialchars($cUrl, ENT_QUOTES, 'UTF-8') ?>" class="inline-flex items-center justify-center gap-1.5 px-3.5 py-2 rounded-xl text-xs font-bold bg-slate-100 hover:bg-[#008031] text-slate-800 hover:text-white transition-colors">
            <span>Ver curadoria e acesso</span>
            <i data-lucide="arrow-right" class="w-3.5 h-3.5"></i>
          </a>
        </article>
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
