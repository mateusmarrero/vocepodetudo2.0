<?php
/**
 * comparativos.php - Comparativos Honestos de Cursos Gratuitos (SSR)
 * Portal Você Pode Tudo — vocepodetudo.com
 */

declare(strict_types=1);

require_once __DIR__ . '/api/config.php';
require_once __DIR__ . '/api/instituicoes.php';

$allCourses = vptLoadAllCoursesForInstitutions();
$byId = [];
foreach ($allCourses as $c) {
    if (!empty($c['id'])) {
        $byId[(string)$c['id']] = $c;
    }
}

$comparisons = [
    [
        'id' => 'python',
        'title' => 'Python Gratuito: Curso em Vídeo vs. USP vs. Cisco vs. Bradesco',
        'summary' => 'Todos ensinam Python gratuitamente online, mas mudam bastante no ritmo didático, pré-requisitos e custo do certificado.',
        'items' => [
            ['id' => 'cv-python3', 'bestFor' => 'Quem está começando do zero absoluto e quer explicação detalhada em português com mais de 100 desafios corrigidos.'],
            ['id' => 'usp-python', 'bestFor' => 'Quem já tem base de lógica/exatas e busca rigor acadêmico do IME-USP (lembrando que o certificado no Coursera é pago opcional).'],
            ['id' => 'cisco-python-essentials', 'bestFor' => 'Quem mira o mercado de TI e deseja preparação alinhada à trilha técnica da Cisco Networking Academy.'],
            ['id' => 'ev-python-basico', 'bestFor' => 'Quem prefere carga mais curta (24h) para ter um primeiro contato prático com a linguagem e certificado gratuito na Escola Virtual.'],
        ],
    ],
    [
        'id' => 'excel-dados',
        'title' => 'Excel e Análise de Dados: Fundação Bradesco vs. Escola do Trabalhador 4.0 vs. Microsoft Learn',
        'summary' => 'Comparativo direto para quem precisa escolher entre dominar planilhas primeiro ou já avançar para dashboards no Power BI.',
        'items' => [
            ['id' => 'excel-basico', 'bestFor' => 'Quem quer começar do básico ao intermediário em planilhas sem pular etapas.'],
            ['id' => 'fb-excel-completo', 'bestFor' => 'Quem já usa o básico e precisa de PROCV, PROCX, validação de dados e tabelas dinâmicas para rotina corporativa.'],
            ['id' => 'et40-analise-dados-excel-powerbi', 'bestFor' => 'Quem busca fazer a ponte prática entre planilhas do Excel e painéis no Power BI em um único curso em português.'],
            ['id' => 'ms-powerbi', 'bestFor' => 'Quem já domina planilhas e quer focar 100% em visualização de dados e modelagem no Power BI pela Microsoft Learn.'],
        ],
    ],
    [
        'id' => 'ia',
        'title' => 'Inteligência Artificial: Microsoft Learn vs. Escola do Trabalhador 4.0 vs. Google vs. Oracle ONE',
        'summary' => 'Compare cargas curtas de introdução à IA Generativa com programas extensos de formação.',
        'items' => [
            ['id' => 'ms-ia-generativa', 'bestFor' => 'Quem quer entender IA Generativa e Azure AI com ementa estruturada em 8 módulos já catalogados no portal (15h).'],
            ['id' => 'mte-microsoft-azure-ia-900', 'bestFor' => 'Quem busca preparação em português (25h) alinhada aos fundamentos de IA da Microsoft pelo programa MTE/Microsoft.'],
            ['id' => 'google-ia-generativa', 'bestFor' => 'Quem procura uma introdução rápida (10h) sobre LLMs e IA generativa no ecossistema Google.'],
            ['id' => 'oracle-one-tech', 'bestFor' => 'Quem tem disponibilidade para uma jornada longa (100h em 5 fases) com edições periódicas da Oracle e Alura.'],
        ],
    ],
    [
        'id' => 'ciberseguranca',
        'title' => 'Cibersegurança: Cisco Networking Academy vs. Hackers do Bem (RNP / MCTI)',
        'summary' => 'Escolha conforme o tempo disponível: introdução rápida para validar interesse ou trilha nacional extensa.',
        'items' => [
            ['id' => 'cisco-ciberseguranca', 'bestFor' => 'Quem quer uma visão introdutória objetiva (15h) de conceitos de segurança digital e proteção de redes.'],
            ['id' => 'hdb-nivelamento', 'bestFor' => 'Quem precisa reforçar a base de redes e sistemas operacionais (30h) antes de avançar em segurança defensiva.'],
            ['id' => 'hdb-formacao-completa', 'bestFor' => 'Quem busca formação nacional completa (120h) cobrindo vulnerabilidades, GRC e defesa cibernética.'],
        ],
    ],
    [
        'id' => 'ingles',
        'title' => 'Inglês Gratuito: Duolingo vs. IFRS',
        'summary' => 'Diferença prática entre estudo diário em modo ouvinte (sem certificado) e curso formal com carga horária para faculdade.',
        'items' => [
            ['id' => 'ingles-basico', 'bestFor' => 'Quem quer criar hábito diário de vocabulário e escuta rápida no celular, sem precisar de certificado formal.'],
            ['id' => 'ifrs-ingles-1', 'bestFor' => 'Quem precisa de certificado gratuito com carga horária (30h) emitido por instituição pública federal (IFRS).'],
        ],
    ],
];

$canonicalUrl = 'https://vocepodetudo.com/comparativos';
$seoTitle = 'Comparativos Honestos de Cursos Gratuitos (Python, Excel, IA, Inglês) | Você Pode Tudo';
$seoDesc = 'Compare cursos gratuitos lado a lado com dados reais do catálogo: carga horária, nível, regras de certificado e para quem cada curso serve melhor.';

$schemaGraph = [
    '@context' => 'https://schema.org',
    '@graph' => [
        [
            '@type' => 'CollectionPage',
            'name' => 'Comparativos de Cursos Gratuitos',
            'description' => $seoDesc,
            'url' => $canonicalUrl,
            'inLanguage' => 'pt-BR',
        ],
        [
            '@type' => 'BreadcrumbList',
            'itemListElement' => [
                ['@type' => 'ListItem', 'position' => 1, 'name' => 'Início', 'item' => 'https://vocepodetudo.com/'],
                ['@type' => 'ListItem', 'position' => 2, 'name' => 'Comparativos', 'item' => $canonicalUrl],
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
        <span class="truncate">Comparativos Práticos de Cursos Gratuitos — Dados Reais</span>
      </div>
      <div class="flex items-center gap-4 text-[11px] flex-shrink-0">
        <a href="/trilhas" class="hover:text-[#ffcc29] transition-colors">Trilhas Guiadas</a>
        <a href="/instituicoes" class="text-[#ffcc29] hover:underline font-bold">Instituições</a>
      </div>
    </div>
  </div>

  <?php
    $vptActiveNav = 'cursos';
    $vptHeaderSublabel = 'Comparativos';
    include __DIR__ . '/includes/header-publico.php';
  ?>

  <main id="main-content" tabindex="-1" class="flex-1 max-w-6xl mx-auto w-full px-4 sm:px-6 lg:px-8 py-6 sm:py-10 pb-24 sm:pb-14 space-y-8">

    <nav class="flex items-center gap-2 text-xs font-semibold text-slate-500 flex-wrap" aria-label="Navegação Estrutural">
      <a href="/" class="hover:text-[#009639] transition-colors">Início</a>
      <span class="text-slate-300">/</span>
      <span class="text-slate-900 font-bold">Comparativos de Cursos</span>
    </nav>

    <section class="bg-white rounded-2xl p-6 sm:p-8 border border-slate-200 shadow-xs">
      <div class="inline-flex items-center gap-1.5 px-3 py-1 rounded-lg text-xs font-bold bg-emerald-50 text-[#00702a] border border-emerald-200 mb-3">
        <i data-lucide="scale" class="w-3.5 h-3.5"></i>
        <span>Escolha sem dúvida</span>
      </div>
      <h1 class="text-2xl sm:text-3xl lg:text-4xl font-black text-slate-900 tracking-tight leading-tight mb-3">
        Comparativos Honestos de Cursos Gratuitos
      </h1>
      <p class="text-sm sm:text-base text-slate-600 leading-relaxed max-w-3xl">
        Quando existem vários cursos gratuitos sobre o mesmo assunto, o melhor depende do seu nível atual, tempo disponível e necessidade de certificado. Compare abaixo os principais grupos com dados verificáveis do catálogo.
      </p>
    </section>

    <?php foreach ($comparisons as $comp): ?>
    <section id="<?= htmlspecialchars($comp['id'], ENT_QUOTES, 'UTF-8') ?>" class="bg-white rounded-2xl p-6 sm:p-8 border border-slate-200 shadow-xs space-y-4">
      <div>
        <h2 class="text-lg sm:text-xl font-black text-slate-900 mb-1"><?= htmlspecialchars($comp['title'], ENT_QUOTES, 'UTF-8') ?></h2>
        <p class="text-xs sm:text-sm text-slate-600"><?= htmlspecialchars($comp['summary'], ENT_QUOTES, 'UTF-8') ?></p>
      </div>

      <div class="overflow-x-auto rounded-xl border border-slate-200">
        <table class="w-full text-left text-xs border-collapse">
          <thead class="bg-slate-100 text-slate-700 font-black">
            <tr>
              <th scope="col" class="py-3 px-4 border-b border-slate-200">Curso e Instituição</th>
              <th scope="col" class="py-3 px-4 border-b border-slate-200">Carga &amp; Nível</th>
              <th scope="col" class="py-3 px-4 border-b border-slate-200">Certificado</th>
              <th scope="col" class="py-3 px-4 border-b border-slate-200">Para quem serve melhor</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-slate-100 text-slate-700">
            <?php foreach ($comp['items'] as $item):
              $c = $byId[$item['id']] ?? null;
              if (!$c) continue;
              $status = (string)($c['certificateStatus'] ?? (!empty($c['hasFreeCertificate']) ? 'free' : 'none'));
              $certLabel = $status === 'free' ? 'Gratuito' : ($status === 'paid_optional' ? 'Pago opcional (aulas grátis)' : 'Modo ouvinte (sem certificado)');
              $verBr = '';
              if (!empty($c['verifiedAt']) && preg_match('/^(\d{4})-(\d{2})-(\d{2})/', (string)$c['verifiedAt'], $vm)) {
                  $verBr = "Verif. {$vm[3]}/{$vm[2]}/{$vm[1]}";
              }
            ?>
            <tr class="hover:bg-slate-50/70">
              <td class="py-3.5 px-4 align-top">
                <a href="/curso/<?= htmlspecialchars((string)$c['id'], ENT_QUOTES, 'UTF-8') ?>" class="font-black text-[#002776] hover:underline block">
                  <?= htmlspecialchars((string)$c['title'], ENT_QUOTES, 'UTF-8') ?>
                </a>
                <span class="text-[11px] font-semibold text-slate-500 block mt-0.5"><?= htmlspecialchars((string)$c['provider'], ENT_QUOTES, 'UTF-8') ?><?= $verBr !== '' ? ' • ' . $verBr : '' ?></span>
              </td>
              <td class="py-3.5 px-4 align-top whitespace-nowrap font-semibold tabular-nums">
                <?= (int)($c['workloadHours'] ?? 20) ?>h • <?= htmlspecialchars((string)($c['level'] ?? 'Iniciante'), ENT_QUOTES, 'UTF-8') ?>
              </td>
              <td class="py-3.5 px-4 align-top font-bold <?= $status === 'free' ? 'text-[#00702a]' : 'text-amber-800' ?>">
                <?= htmlspecialchars($certLabel, ENT_QUOTES, 'UTF-8') ?>
              </td>
              <td class="py-3.5 px-4 align-top leading-relaxed">
                <?= htmlspecialchars($item['bestFor'], ENT_QUOTES, 'UTF-8') ?>
              </td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </section>
    <?php endforeach; ?>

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
