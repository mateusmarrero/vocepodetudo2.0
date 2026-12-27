<?php
/**
 * como-curamos.php - Metodologia Transparente de Curadoria e Manutenção (SSR)
 * Portal Você Pode Tudo — vocepodetudo.com
 */

declare(strict_types=1);

require_once __DIR__ . '/api/config.php';
require_once __DIR__ . '/api/instituicoes.php';

$allCourses = vptLoadAllCoursesForInstitutions();
$totalCourses = count($allCourses);
$freeCertCount = 0;
$paidCertCount = 0;
$auditCount = 0;
$verifiedCount = 0;
$syllabusCount = 0;
$providersSet = [];

foreach ($allCourses as $c) {
    $status = (string)($c['certificateStatus'] ?? (!empty($c['hasFreeCertificate']) ? 'free' : 'none'));
    if ($status === 'free') {
        $freeCertCount++;
    } elseif ($status === 'paid_optional') {
        $paidCertCount++;
    } else {
        $auditCount++;
    }
    if (!empty($c['verifiedAt'])) {
        $verifiedCount++;
    }
    if (!empty($c['hasVerifiedSyllabus'])) {
        $syllabusCount++;
    }
    if (!empty($c['provider'])) {
        $providersSet[(string)$c['provider']] = true;
    }
}
$totalInstitutions = count($providersSet);

$canonicalUrl = 'https://vocepodetudo.com/como-curamos';
$seoTitle = 'Como Curamos o Catálogo — Metodologia, Fontes e Verificação | Você Pode Tudo';
$seoDesc = "Entenda como o Você Pode Tudo verifica gratuitamente {$totalCourses} cursos de {$totalInstitutions} instituições, classifica certificados e mantém datas de revisão.";

$schemaGraph = [
    '@context' => 'https://schema.org',
    '@graph' => [
        [
            '@type' => 'WebPage',
            'name' => 'Como Curamos o Catálogo — Você Pode Tudo',
            'description' => $seoDesc,
            'url' => $canonicalUrl,
            'inLanguage' => 'pt-BR',
        ],
        [
            '@type' => 'BreadcrumbList',
            'itemListElement' => [
                ['@type' => 'ListItem', 'position' => 1, 'name' => 'Início', 'item' => 'https://vocepodetudo.com/'],
                ['@type' => 'ListItem', 'position' => 2, 'name' => 'Como Curamos', 'item' => $canonicalUrl],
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
        <span class="truncate">Metodologia de Curadoria Independente — Você Pode Tudo</span>
      </div>
      <div class="flex items-center gap-4 text-[11px] flex-shrink-0">
        <a href="/instituicoes" class="hover:text-[#ffcc29] transition-colors">Instituições</a>
        <a href="/politica-editorial" class="text-[#ffcc29] hover:underline font-bold">Política Editorial</a>
      </div>
    </div>
  </div>

  <?php
    $vptActiveNav = 'cursos';
    $vptHeaderSublabel = 'Como Curamos';
    include __DIR__ . '/includes/header-publico.php';
  ?>

  <main id="main-content" tabindex="-1" class="flex-1 max-w-4xl mx-auto w-full px-4 sm:px-6 lg:px-8 py-6 sm:py-10 pb-24 sm:pb-14 space-y-6">

    <nav class="flex items-center gap-2 text-xs font-semibold text-slate-500 flex-wrap" aria-label="Navegação Estrutural">
      <a href="/" class="hover:text-[#009639] transition-colors">Início</a>
      <span class="text-slate-300">/</span>
      <span class="text-slate-900 font-bold">Como Curamos</span>
    </nav>

    <section class="bg-white rounded-2xl p-6 sm:p-8 border border-slate-200 shadow-xs">
      <div class="inline-flex items-center gap-1.5 px-3 py-1 rounded-lg text-xs font-bold bg-emerald-50 text-[#00702a] border border-emerald-200 mb-3">
        <i data-lucide="shield-check" class="w-3.5 h-3.5"></i>
        <span>Transparência Editorial</span>
      </div>
      <h1 class="text-2xl sm:text-3xl font-black text-slate-900 leading-tight mb-3">
        Como Curamos e Verificamos o Catálogo
      </h1>
      <p class="text-sm sm:text-base text-slate-600 leading-relaxed">
        O Você Pode Tudo não hospeda aulas nem emite certificados próprios. Nosso trabalho editorial é selecionar, classificar e manter atualizados cursos com aulas gratuitas de instituições reconhecidas, apontando sempre o link direto da instituição ofertante.
      </p>

      <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 mt-6 text-xs">
        <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200">
          <span class="text-slate-500 font-bold block">Cursos ativos</span>
          <strong class="text-lg font-black text-slate-900 tabular-nums"><?= $totalCourses ?></strong>
        </div>
        <div class="p-3.5 rounded-xl bg-emerald-50/70 border border-emerald-200">
          <span class="text-[#00702a] font-bold block">Certificado grátis</span>
          <strong class="text-lg font-black text-[#00702a] tabular-nums"><?= $freeCertCount ?></strong>
        </div>
        <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200">
          <span class="text-slate-500 font-bold block">Instituições</span>
          <strong class="text-lg font-black text-[#002776] tabular-nums"><?= $totalInstitutions ?></strong>
        </div>
        <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200">
          <span class="text-slate-500 font-bold block">Links com data verif.</span>
          <strong class="text-lg font-black text-slate-900 tabular-nums"><?= $verifiedCount ?> / <?= $totalCourses ?></strong>
        </div>
      </div>
    </section>

    <section class="bg-white rounded-2xl p-6 sm:p-8 border border-slate-200 shadow-xs space-y-5 text-sm text-slate-700 leading-relaxed">
      <div>
        <h2 class="text-lg font-black text-slate-900 mb-1.5">1. Critérios de inclusão de cursos e instituições</h2>
        <p>Priorizamos instituições públicas (como IFRS, EV.G/ENAP, UNA-SUS, AEB, Banco Central), fundações educacionais e programas abertos de empresas de tecnologia com acesso gratuito às aulas. Não aceitamos páginas com cobrança obrigatória de mensalidade para assistir ao conteúdo principal.</p>
      </div>

      <div>
        <h2 class="text-lg font-black text-slate-900 mb-1.5">2. Classificação honesta de certificado (3 status)</h2>
        <p>Evitamos promessas genéricas de "tudo com certificado grátis". No catálogo atual de <strong><?= $totalCourses ?></strong> cursos, distinguimos explicitamente:</p>
        <ul class="list-disc pl-5 mt-2 space-y-1">
          <li><strong>Certificado gratuito (<?= $freeCertCount ?> cursos):</strong> aulas e emissão digital gratuitas pela instituição mediante cumprimento das avaliações.</li>
          <li><strong>Certificado pago opcional (<?= $paidCertCount ?> cursos):</strong> aulas gratuitas em modo ouvinte, com taxa opcional caso o aluno queira emitir certificado na plataforma hospedeira.</li>
          <li><strong>Modo ouvinte / sem certificado (<?= $auditCount ?> cursos):</strong> estudo livre gratuito sem emissão de comprovante ou certificado.</li>
        </ul>
      </div>

      <div>
        <h2 class="text-lg font-black text-slate-900 mb-1.5">3. Como catalogamos ementas e datas de verificação</h2>
        <p>Atualmente, <strong><?= $syllabusCount ?></strong> cursos possuem ementa modular catalogada diretamente a partir da página pública da instituição. Quando a instituição exige login prévio ou não expõe os módulos publicamente, mantemos o encaminhamento honesto com link direto para a página do curso em vez de inventar módulos.</p>
        <p class="mt-2">A data exibida como <em>Verif. DD/MM/AAAA</em> indica a última checagem bem-sucedida da URL e das condições do curso na plataforma ofertante. Quando um link retorna erro (como 404), a data de verificação não é atribuída até a revisão da URL.</p>
      </div>

      <div>
        <h2 class="text-lg font-black text-slate-900 mb-1.5">4. Frequência de revisão e canal de correção</h2>
        <p>Os links principais passam por checagem recorrente e atualização de catálogo registrada na página inicial. Responsável editorial: <strong>Mateus S. Marrero</strong> (<a href="/sobre" class="text-[#002776] font-bold underline">Quem Somos</a>). Se você encontrar qualquer curso desatualizado, link quebrado ou alteração de gratuidade, envie um aviso pela página <a href="/contato" class="text-[#002776] font-bold underline">Fale Conosco</a>.</p>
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
