<?php
/**
 * vaga.php - Página Oficial Própria da Vaga (SSR, SEO & Schema.org JobPosting)
 * Portal Você Pode Tudo — vocepodetudo.com
 *
 * Renderização Server-Side Completa para cada oportunidade do Mural de Vagas:
 * 1. Metadados SEO, Open Graph e Dados Estruturados JobPosting + BreadcrumbList.
 * 2. Descrição completa, requisitos, benefícios, empresa, remuneração e modalidade.
 * 3. Guia prático de preparação + links internos (Currículo ATS, Simulador STAR, CLT).
 * 4. Botão oficial de candidatura com rastreamento de cliques e segurança anti-golpes.
 */

declare(strict_types=1);

// 1. Obter e sanitizar o identificador da vaga
$rawId = trim((string)($_GET['id'] ?? $_GET['vaga'] ?? ''));
if ($rawId === '') {
    $uriPath = parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH) ?: '';
    if (preg_match('#^/vaga/([a-zA-Z0-9_-]+)#i', $uriPath, $m)) {
        $rawId = $m[1];
    }
}
$jobId = preg_replace('/[^a-zA-Z0-9_-]/', '', $rawId);

require_once __DIR__ . '/api/config.php';

function jobEscape(mixed $value): string {
    $str = (string)($value ?? '');
    $decoded = html_entity_decode($str, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    return htmlspecialchars($decoded, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function jobPlainText(mixed $value): string {
    $str = strip_tags((string)($value ?? ''));
    $decoded = html_entity_decode($str, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    return trim((string)preg_replace('/\s+/', ' ', $decoded));
}

$cacheFile = __DIR__ . '/api/cache_jobs.json';
$seedFile  = __DIR__ . '/api/seed_jobs.json';

$job = null;
$allJobs = [];

$pdo = function_exists('tryGetDBConnection') ? tryGetDBConnection() : null;
if ($pdo) {
    try {
        if ($jobId !== '' && ctype_digit($jobId)) {
            $stmt = $pdo->prepare("SELECT * FROM `job_vacancies` WHERE `id` = :id AND `is_active` = 1 LIMIT 1");
            $stmt->execute([':id' => (int)$jobId]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($row) {
                $job = $row;
            }
        }
        $listStmt = $pdo->query("SELECT * FROM `job_vacancies` WHERE `is_active` = 1 ORDER BY `id` DESC LIMIT 40");
        if ($listStmt) {
            $allJobs = $listStmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        }
    } catch (Throwable $e) {
        error_log("Erro ao consultar vaga no MySQL: " . $e->getMessage());
    }
}

// Fallback / apoio via JSON caso MySQL não tenha retornado
$jsonJobs = [];
if (file_exists($cacheFile)) {
    $raw = @file_get_contents($cacheFile);
    if ($raw) $jsonJobs = json_decode($raw, true) ?: [];
}
if (empty($jsonJobs) && file_exists($seedFile)) {
    $raw = @file_get_contents($seedFile);
    if ($raw) $jsonJobs = json_decode($raw, true) ?: [];
}

if (empty($allJobs) && !empty($jsonJobs)) {
    foreach ($jsonJobs as $jj) {
        if (!empty($jj['is_active'])) {
            $allJobs[] = $jj;
        }
    }
}

if (!$job && $jobId !== '' && !empty($jsonJobs)) {
    foreach ($jsonJobs as $jj) {
        if ((string)($jj['id'] ?? '') === $jobId && !empty($jj['is_active'])) {
            $job = $jj;
            break;
        }
    }
}

// Caso a vaga não exista ou esteja inativa: 404 amigável
if (!$job) {
    http_response_code(404);
    header('Cache-Control: no-cache, no-store, must-revalidate, max-age=0');
    header('X-Robots-Tag: noindex, follow');
    ?>
    <!DOCTYPE html>
    <html lang="pt-BR" class="scroll-smooth">
    <head>
      <meta charset="UTF-8">
      <meta name="viewport" content="width=device-width, initial-scale=1.0">
      <title>Vaga Não Encontrada ou Encerrada — Você Pode Tudo</title>
      <meta name="robots" content="noindex, follow">
      <link rel="icon" type="image/png" sizes="32x32" href="/assets/logo-icon.png">
      <link rel="preconnect" href="https://fonts.googleapis.com">
      <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
      <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" media="print" onload="this.media='all'">
      <link rel="stylesheet" href="/src/tailwind.css?v=5.40.0">
      <link rel="stylesheet" href="/src/style.css?v=5.40.0">
      <script defer src="https://unpkg.com/lucide@0.344.0/dist/umd/lucide.min.js" integrity="sha384-tTkFttkBclaU1cloKwOi9xk3pbao3VZxTjLNBt8iFABWDBQibbAbWpVmO28zMuxq" crossorigin="anonymous" referrerpolicy="no-referrer"></script>
    </head>
    <body class="bg-slate-50 text-slate-800 font-sans min-h-screen flex flex-col justify-between antialiased">
      <header class="bg-white border-b border-slate-200/80 py-4 px-6 shadow-2xs">
        <div class="max-w-7xl mx-auto flex items-center justify-between">
          <a href="/" class="flex items-center gap-2.5">
            <img src="/assets/logo-icon.png" alt="Logo Você Pode Tudo" width="32" height="32" class="h-8 w-auto">
            <span class="text-base font-black tracking-tight text-slate-900">
              Você<span class="text-[#009639]">Pode</span><span class="text-[#d97706]">Tudo</span>
            </span>
          </a>
          <a href="/vagas" class="text-xs font-bold text-[#002776] hover:underline flex items-center gap-1.5">
            <span>Mural de Vagas</span>
            <i data-lucide="arrow-right" class="w-4 h-4"></i>
          </a>
        </div>
      </header>

      <main class="max-w-2xl mx-auto px-4 py-16 text-center flex-1 flex flex-col items-center justify-center">
        <div class="w-20 h-20 rounded-2xl bg-blue-50 text-[#002776] border border-blue-200 flex items-center justify-center mb-6 shadow-xs">
          <i data-lucide="briefcase" class="w-10 h-10"></i>
        </div>
        <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 mb-3">Vaga não encontrada ou encerrada</h1>
        <p class="text-slate-600 text-sm max-w-md mx-auto mb-8 leading-relaxed">
          Esta oportunidade pode já ter preenchido o limite de candidatos ou o link foi atualizado. Explore outras vagas abertas e cursos gratuitos no portal.
        </p>
        <div class="flex flex-wrap items-center justify-center gap-3">
          <a href="/vagas" class="px-5 py-2.5 rounded-xl font-bold text-sm bg-[#002776] hover:bg-[#001a4e] text-white shadow-sm transition-all flex items-center gap-2">
            <i data-lucide="search" class="w-4 h-4"></i>
            <span>Ver Vagas Abertas</span>
          </a>
          <a href="/curriculo" class="px-5 py-2.5 rounded-xl font-bold text-sm bg-white hover:bg-slate-100 text-slate-800 border border-slate-200 transition-all flex items-center gap-2">
            <i data-lucide="file-text" class="w-4 h-4 text-[#009639]"></i>
            <span>Criar Currículo Grátis</span>
          </a>
        </div>
      </main>

      <footer class="bg-white border-t border-slate-200 py-6 text-center text-xs text-slate-500">
        <p>© <?= date('Y') ?> Você Pode Tudo. Todos os direitos reservados.</p>
      </footer>
      <script>
        document.addEventListener('DOMContentLoaded', function() {
          if (window.lucide) window.lucide.createIcons();
        });
      </script>
      <!-- VLibras Widget Oficial (Componente Único) -->
  <script defer src="/src/vlibras.js?v=5.39.6"></script>
</body>
    </html>
    <?php
    exit;
}

// 2. Preparar dados e metadados SEO
$typeLabels = [
    'jovem_aprendiz' => 'Jovem Aprendiz',
    'estagio'        => 'Estágio',
    'junior'         => 'Vaga Júnior',
    'trainee'        => 'Trainee',
    'outro'          => 'Oportunidade'
];
$empTypeMap = [
    'jovem_aprendiz' => 'PART_TIME',
    'estagio'        => 'INTERN',
    'junior'         => 'FULL_TIME',
    'trainee'        => 'FULL_TIME',
    'outro'          => 'FULL_TIME'
];
$modalityLabels = [
    'remoto'     => '100% Remoto',
    'hibrido'    => 'Híbrido',
    'presencial' => 'Presencial'
];

$idStr        = (string)$job['id'];
$rawTitle     = jobPlainText($job['title'] ?? 'Vaga Aberta');
$rawCompany   = jobPlainText($job['company'] ?? 'Empresa Parceira');
$typeKey      = (string)($job['type'] ?? 'outro');
$typeLabel    = $typeLabels[$typeKey] ?? 'Oportunidade';
$modalityKey  = (string)($job['modality'] ?? 'remoto');
$modalityLabel = $modalityLabels[$modalityKey] ?? 'Remoto';
$isRemote     = ($modalityKey === 'remoto');
$areaText     = jobPlainText($job['area'] ?? 'Carreira & Mercado');
$cityRaw      = jobPlainText($job['city'] ?? '');
$stateRaw     = jobPlainText($job['state'] ?? 'BR');
$locationText = $isRemote
    ? ($cityRaw !== '' && strtolower($cityRaw) !== 'worldwide' ? "Remoto ({$cityRaw})" : 'Todo o Brasil (100% Remoto)')
    : (($cityRaw !== '' ? $cityRaw : 'Principal') . ', ' . ($stateRaw !== '' ? $stateRaw : 'BR'));

$salaryRaw    = jobPlainText($job['salary'] ?? '');
$salaryText   = $salaryRaw !== '' ? $salaryRaw : 'Bolsa / Salário a combinar';
$descRaw      = jobPlainText($job['description'] ?? '');
$reqRaw       = jobPlainText($job['requirements'] ?? '');
$benefitsRaw  = jobPlainText($job['benefits'] ?? '');
$sourceRaw    = jobPlainText($job['source_name'] ?? 'Portal Oficial');
$deadlineRaw  = jobPlainText($job['deadline'] ?? 'Inscrições Abertas');

$rawApplyUrl  = trim((string)($job['apply_url'] ?? $job['url'] ?? ''));
$hasValidApplyUrl = (bool)preg_match('#^https?://#i', $rawApplyUrl);
$safeApplyUrl = $hasValidApplyUrl ? htmlspecialchars($rawApplyUrl, ENT_QUOTES, 'UTF-8') : '';

$createdAtRaw = (string)($job['created_at'] ?? $job['date'] ?? date('Y-m-d'));
$createdTs    = strtotime($createdAtRaw) ?: time();
$datePostedIso = date('Y-m-d', $createdTs);
$dateFormatted = date('d/m/Y', $createdTs);

$canonicalUrl = 'https://vocepodetudo.com/vaga/' . rawurlencode($idStr);
$pageTitle    = $rawTitle . ' (' . $rawCompany . ') — ' . $typeLabel . ' | Você Pode Tudo';
$metaDescFull = "Vaga {$typeLabel}: {$rawTitle} na empresa {$rawCompany}. Modalidade: {$modalityLabel} ({$locationText}). Remuneração: {$salaryText}. Veja requisitos e candidate-se grátis.";
$metaDesc     = mb_strlen($metaDescFull, 'UTF-8') > 160
    ? mb_substr($metaDescFull, 0, 157, 'UTF-8') . '...'
    : $metaDescFull;
$isPcdJob = (bool)preg_match('/\bpcd\b|defici[êe]n|lei de cotas|inclus[ãa]o/iu', $rawTitle . ' ' . $areaText . ' ' . $descRaw . ' ' . $reqRaw);

$shareMsg = "Vaga aberta no Você Pode Tudo: {$rawTitle} ({$rawCompany}) • {$modalityLabel} • {$salaryText}. Veja os detalhes e candidate-se grátis: {$canonicalUrl}";
$whatsappShareUrl = 'https://api.whatsapp.com/send?text=' . rawurlencode($shareMsg);

// Quebrar descrição em parágrafos legíveis se vier texto corrido longo
$rawDescOriginal = html_entity_decode((string)($job['description'] ?? ''), ENT_QUOTES | ENT_HTML5, 'UTF-8');
$descParagraphs = array_values(array_filter(array_map('trim', preg_split('/\r?\n\r?\n|\r?\n/', strip_tags($rawDescOriginal)) ?: [])));
if (empty($descParagraphs) && $descRaw !== '') {
    $descParagraphs = [$descRaw];
}

// Vagas relacionadas (mesmo tipo ou área, excluindo a atual)
$relatedJobs = [];
foreach ($allJobs as $rj) {
    if ((string)($rj['id'] ?? '') === $idStr || empty($rj['is_active'])) continue;
    if (($rj['type'] ?? '') === $typeKey || strcasecmp((string)($rj['area'] ?? ''), $areaText) === 0) {
        $relatedJobs[] = $rj;
        if (count($relatedJobs) >= 3) break;
    }
}
if (count($relatedJobs) < 3) {
    foreach ($allJobs as $rj) {
        if ((string)($rj['id'] ?? '') === $idStr || empty($rj['is_active'])) continue;
        if (!in_array($rj, $relatedJobs, true)) {
            $relatedJobs[] = $rj;
            if (count($relatedJobs) >= 3) break;
        }
    }
}

function resolveBrazilPostalCode(string $state, string $explicitZip = ''): string {
    $zip = trim($explicitZip);
    if ($zip !== '') return $zip;
    $uf = strtoupper(trim($state));
    $cepByUf = [
        'AC' => '69900-000', 'AL' => '57020-000', 'AM' => '69005-000', 'AP' => '68900-000',
        'BA' => '40010-000', 'CE' => '60010-000', 'DF' => '70040-000', 'ES' => '29010-000',
        'GO' => '74010-000', 'MA' => '65010-000', 'MG' => '30110-000', 'MS' => '79002-000',
        'MT' => '78005-000', 'PA' => '66010-000', 'PB' => '58010-000', 'PE' => '50010-000',
        'PI' => '64000-000', 'PR' => '80010-000', 'RJ' => '20010-000', 'RN' => '59010-000',
        'RO' => '76801-000', 'RR' => '69301-000', 'RS' => '90010-000', 'SC' => '88010-000',
        'SE' => '49010-000', 'SP' => '01001-000', 'TO' => '77001-000',
    ];
    return $cepByUf[$uf] ?? '01001-000';
}

function parseJobBaseSalary(string $salaryText): ?array {
    $text = trim($salaryText);
    if ($text === '' || !preg_match('/\d/', $text)) return null;

    $currency = 'BRL';
    if (preg_match('/\bUSD\b|US\$|(?<!R)\$/i', $text)) {
        $currency = 'USD';
    } elseif (preg_match('/\bEUR\b|€/i', $text)) {
        $currency = 'EUR';
    }

    $unitText = 'MONTH';
    if (preg_match('/\b(hora|horas|hour|hours|hr)\b|\/h\b/i', $text)) {
        $unitText = 'HOUR';
    } elseif (preg_match('/\b(ano|anos|year|years|anual)\b|\/y\b/i', $text)) {
        $unitText = 'YEAR';
    } elseif (preg_match('/\b(semana|week)\b/i', $text)) {
        $unitText = 'WEEK';
    } elseif (preg_match('/\b(dia|day)\b/i', $text)) {
        $unitText = 'DAY';
    }

    if (!preg_match_all('/\d{1,3}(?:[.,]\d{3})*(?:[.,]\d{1,2})?|\d+(?:[.,]\d{1,2})?/', $text, $matches)) {
        return null;
    }

    $nums = [];
    foreach ($matches[0] as $rawNum) {
        $clean = $rawNum;
        if (preg_match('/^\d{1,3}(\.\d{3})+(,\d{1,2})?$/', $clean)) {
            $clean = str_replace(['.', ','], ['', '.'], $clean);
        } elseif (preg_match('/^\d{1,3}(,\d{3})+(\.\d{1,2})?$/', $clean)) {
            $clean = str_replace(',', '', $clean);
        } elseif (strpos($clean, ',') !== false && strpos($clean, '.') === false) {
            $parts = explode(',', $clean);
            $clean = (strlen($parts[1]) === 3) ? str_replace(',', '', $clean) : str_replace(',', '.', $clean);
        }
        $val = (float)$clean;
        if ($val > 0) $nums[] = $val;
    }

    if (empty($nums)) return null;

    $quantValue = ['@type' => 'QuantitativeValue', 'unitText' => $unitText];
    if (count($nums) >= 2 && $nums[0] !== $nums[1]) {
        $quantValue['minValue'] = min($nums[0], $nums[1]);
        $quantValue['maxValue'] = max($nums[0], $nums[1]);
    } else {
        $quantValue['value'] = $nums[0];
    }

    return [
        '@type' => 'MonetaryAmount',
        'currency' => $currency,
        'value' => $quantValue,
    ];
}

$jobPostingSchema = [
    '@type' => 'JobPosting',
    'title' => $rawTitle,
    'description' => ($descRaw !== '' ? $descRaw : $rawTitle) . ' — Candidatura gratuita divulgada no Portal Você Pode Tudo.',
    'url' => $canonicalUrl,
    'identifier' => [
        '@type' => 'PropertyValue',
        'name' => $rawCompany,
        'value' => 'vpt-job-' . $idStr
    ],
    'datePosted' => $datePostedIso,
    'validThrough' => '2026-12-31T23:59:59Z',
    'employmentType' => $empTypeMap[$typeKey] ?? 'FULL_TIME',
    'hiringOrganization' => [
        '@type' => 'Organization',
        'name' => $rawCompany,
        'sameAs' => $hasValidApplyUrl ? $rawApplyUrl : 'https://vocepodetudo.com/vagas'
    ],
    'directApply' => false
];
$parsedSalary = parseJobBaseSalary($salaryRaw);
if ($parsedSalary !== null) {
    $jobPostingSchema['baseSalary'] = $parsedSalary;
}
if ($isRemote) {
    $jobPostingSchema['jobLocationType'] = 'TELECOMMUTE';
    $jobPostingSchema['applicantLocationRequirements'] = [
        '@type' => 'Country',
        'name' => 'BR'
    ];
} else {
    $jobPostingSchema['jobLocation'] = [
        '@type' => 'Place',
        'address' => [
            '@type' => 'PostalAddress',
            'streetAddress' => 'Centro',
            'addressLocality' => $cityRaw !== '' ? $cityRaw : 'São Paulo',
            'addressRegion' => $stateRaw !== '' ? $stateRaw : 'SP',
            'postalCode' => resolveBrazilPostalCode($stateRaw, (string)($job['postal_code'] ?? $job['cep'] ?? '')),
            'addressCountry' => 'BR'
        ]
    ];
}

$jsonLdGraph = [
    '@context' => 'https://schema.org',
    '@graph' => [
        $jobPostingSchema,
        [
            '@type' => 'BreadcrumbList',
            'itemListElement' => [
                ['@type' => 'ListItem', 'position' => 1, 'name' => 'Início', 'item' => 'https://vocepodetudo.com/'],
                ['@type' => 'ListItem', 'position' => 2, 'name' => 'Mural de Vagas', 'item' => 'https://vocepodetudo.com/vagas'],
                ['@type' => 'ListItem', 'position' => 3, 'name' => $rawTitle, 'item' => $canonicalUrl]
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
  <meta name="viewport" content="width=device-width, initial-scale=1.0">

  <title><?= jobEscape($pageTitle) ?></title>
  <meta name="description" content="<?= jobEscape($metaDesc) ?>">
  <meta name="robots" content="index, follow, max-image-preview:large, max-snippet:-1, max-video-preview:-1">
  <link rel="canonical" href="<?= htmlspecialchars($canonicalUrl, ENT_QUOTES, 'UTF-8') ?>">

  <!-- Open Graph / WhatsApp / LinkedIn -->
  <meta property="og:type" content="article">
  <meta property="og:site_name" content="Você Pode Tudo">
  <meta property="og:locale" content="pt_BR">
  <meta property="og:url" content="<?= htmlspecialchars($canonicalUrl, ENT_QUOTES, 'UTF-8') ?>">
  <meta property="og:title" content="<?= jobEscape($rawTitle . ' — ' . $rawCompany) ?>">
  <meta property="og:description" content="<?= jobEscape($metaDesc) ?>">
  <meta property="og:image" content="https://vocepodetudo.com/assets/og-banner.jpg">
  <meta property="og:image:secure_url" content="https://vocepodetudo.com/assets/og-banner.jpg">
  <meta property="og:image:width" content="1200">
  <meta property="og:image:height" content="630">

  <!-- Twitter Cards -->
  <meta name="twitter:card" content="summary_large_image">
  <meta name="twitter:title" content="<?= jobEscape($rawTitle . ' — ' . $rawCompany) ?>">
  <meta name="twitter:description" content="<?= jobEscape($metaDesc) ?>">
  <meta name="twitter:image" content="https://vocepodetudo.com/assets/og-banner.jpg">

  <!-- Favicon & PWA -->
  <link rel="icon" type="image/png" sizes="32x32" href="/assets/logo-icon.png">
  <link rel="icon" type="image/png" sizes="192x192" href="/assets/icon-192.png">
  <link rel="apple-touch-icon" href="/assets/icon-192.png">
  <link rel="manifest" href="/manifest.json">
  <meta name="theme-color" content="#003819">

  <!-- Fonte Oficial Plus Jakarta Sans -->
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" media="print" onload="this.media='all'">
  <noscript><link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap"></noscript>

  <!-- Tailwind CSS & Estilos -->
  <link rel="stylesheet" href="/src/tailwind.css?v=5.40.0">
  <link rel="stylesheet" href="/src/style.css?v=5.40.0">
  <script defer src="https://unpkg.com/lucide@0.344.0/dist/umd/lucide.min.js" integrity="sha384-tTkFttkBclaU1cloKwOi9xk3pbao3VZxTjLNBt8iFABWDBQibbAbWpVmO28zMuxq" crossorigin="anonymous" referrerpolicy="no-referrer"></script>

  <!-- Consent Mode v2 & Banner LGPD antes do AdSense -->
  <script src="/src/cookie-banner.js?v=5.23.0"></script>

  <!-- Google AdSense Oficial -->
    <script>
    window.dataLayer = window.dataLayer || [];
    function gtag(){dataLayer.push(arguments);}
    (function(){var c=null;try{c=localStorage.getItem('vpt_lgpd_consent');}catch(e){}var g=(c==='all')?'granted':'denied';gtag('consent','default',{'ad_storage':g,'ad_user_data':g,'ad_personalization':g,'analytics_storage':g,'wait_for_update':500});})();
  </script>
<script async src="https://pagead2.googlesyndication.com/pagead/js/adsbygoogle.js?client=ca-pub-9421145457118515" crossorigin="anonymous"></script>

  <!-- Dados Estruturados Schema.org -->
  <script type="application/ld+json">
<?= json_encode($jsonLdGraph, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) ?>
  </script>
</head>
<body class="bg-slate-50 text-slate-900 font-sans antialiased min-h-screen flex flex-col selection:bg-[#009639] selection:text-white">

  <!-- Barra Superior Institucional -->
  <div class="bg-[#003819] text-emerald-50 py-1.5 px-4 text-xs font-semibold border-b border-emerald-900/60">
    <div class="max-w-7xl mx-auto flex items-center justify-between gap-2">
      <div class="flex items-center gap-2">
        <span class="inline-flex items-center justify-center w-2 h-2 rounded-full bg-[#ffcc29]"></span>
        <span>Mural Oficial de Vagas &amp; Oportunidades Gratuitas</span>
      </div>
      <div class="flex items-center gap-4 text-[11px]">
        <a href="/vagas" class="hover:text-[#ffcc29] transition-colors">Todas as Vagas</a>
        <a href="/curriculo" class="text-[#ffcc29] hover:underline font-bold">Criar Currículo ATS</a>
      </div>
    </div>
  </div>

  <!-- Cabeçalho Principal -->
  <header class="sticky top-0 z-40 bg-white/95 backdrop-blur-md border-b border-slate-200/80 shadow-2xs">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between gap-4">
      <a href="/" class="flex items-center gap-2.5 group" aria-label="Você Pode Tudo — Página Inicial">
        <img src="/assets/logo-icon.png" alt="Logotipo Você Pode Tudo" width="36" height="36" class="h-8 sm:h-9 w-auto object-contain">
        <div class="flex flex-col">
          <span class="text-base sm:text-lg font-black tracking-tight leading-none text-[#002776]">
            Você<span class="text-[#009639]">Pode</span><span class="text-[#d97706]">Tudo</span>
          </span>
          <span class="text-[9px] font-bold text-slate-500 uppercase tracking-widest mt-0.5">Mural de Vagas</span>
        </div>
      </a>

      <nav class="hidden md:flex items-center gap-5 text-sm font-bold text-slate-700" aria-label="Navegação Principal">
        <a href="/" class="hover:text-[#009639] transition-colors">Cursos Grátis</a>
        <a href="/vagas" class="text-[#002776] font-extrabold">Mural de Vagas</a>
        <a href="/curriculo" class="hover:text-[#009639] transition-colors">Criador de Currículos</a>
        <a href="/simulador-entrevista" class="hover:text-[#009639] transition-colors">Simulador STAR</a>
        <a href="/blog" class="hover:text-[#009639] transition-colors">Blog</a>
      </nav>

      <a href="/vagas" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl text-xs font-bold bg-slate-100 hover:bg-slate-200 text-slate-800 transition-colors">
        <i data-lucide="arrow-left" class="w-4 h-4"></i>
        <span>Voltar às Vagas</span>
      </a>
    </div>
  </header>

  <main id="main-content" class="flex-1 max-w-7xl mx-auto w-full px-4 sm:px-6 lg:px-8 py-6 sm:py-10">

    <!-- Breadcrumb -->
    <nav class="flex items-center gap-2 text-xs font-semibold text-slate-500 mb-6 flex-wrap" aria-label="Navegação Estrutural">
      <a href="/" class="hover:text-[#009639] transition-colors">Início</a>
      <span class="text-slate-300">/</span>
      <a href="/vagas" class="hover:text-[#002776] transition-colors">Mural de Vagas</a>
      <span class="text-slate-300">/</span>
      <span class="text-slate-600"><?= jobEscape($typeLabel) ?></span>
      <span class="text-slate-300">/</span>
      <span class="text-slate-900 font-bold truncate max-w-xs sm:max-w-md"><?= jobEscape($rawTitle) ?></span>
    </nav>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">

      <!-- Coluna Principal -->
      <div class="lg:col-span-8 space-y-6">

        <!-- Cabeçalho da Vaga -->
        <section class="bg-white rounded-2xl p-6 sm:p-8 border border-slate-200/90 shadow-xs">
          <div class="flex flex-wrap items-center gap-2 mb-4">
            <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-bold bg-blue-50 text-[#002776] border border-blue-200">
              <?= jobEscape($typeLabel) ?>
            </span>
            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold <?= $isRemote ? 'bg-emerald-50 text-[#00702a] border border-emerald-200' : 'bg-slate-100 text-slate-700 border border-slate-200' ?>">
              <i data-lucide="<?= $isRemote ? 'wifi' : 'map-pin' ?>" class="w-3.5 h-3.5"></i>
              <span><?= jobEscape($modalityLabel) ?></span>
            </span>
            <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold bg-slate-100 text-slate-700 border border-slate-200">
              <?= jobEscape($areaText) ?>
            </span>
            <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-bold bg-amber-50 text-amber-800 border border-amber-200">
              <?= jobEscape($deadlineRaw) ?>
            </span>
            <?php if ($isPcdJob): ?>
            <span class="inline-flex items-center gap-1 px-3 py-1 rounded-full text-xs font-bold bg-sky-50 text-sky-800 border border-sky-200">
              <i data-lucide="accessibility" class="w-3.5 h-3.5"></i>
              <span>Inclusiva PcD • Lei nº 8.213/91</span>
            </span>
            <?php endif; ?>
          </div>

          <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 leading-tight mb-3">
            <?= jobEscape($rawTitle) ?>
          </h1>

          <p class="text-base font-bold text-[#002776] flex items-center gap-2 mb-5">
            <i data-lucide="building-2" class="w-4 h-4 text-slate-400"></i>
            <span><?= jobEscape($rawCompany) ?></span>
          </p>

          <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 pt-5 border-t border-slate-100 text-xs">
            <div class="bg-slate-50 rounded-xl p-3 border border-slate-100">
              <span class="text-slate-500 font-semibold block mb-0.5">Localização</span>
              <strong class="text-slate-900 font-bold"><?= jobEscape($locationText) ?></strong>
            </div>
            <div class="bg-slate-50 rounded-xl p-3 border border-slate-100">
              <span class="text-slate-500 font-semibold block mb-0.5">Remuneração / Bolsa</span>
              <strong class="text-[#00702a] font-bold tabular-nums"><?= jobEscape($salaryText) ?></strong>
            </div>
            <div class="bg-slate-50 rounded-xl p-3 border border-slate-100">
              <span class="text-slate-500 font-semibold block mb-0.5">Publicação &amp; Origem</span>
              <strong class="text-slate-900 font-bold tabular-nums"><?= jobEscape($dateFormatted) ?> • <?= jobEscape($sourceRaw) ?></strong>
            </div>
          </div>
        </section>

        <!-- Descrição da Oportunidade -->
        <section class="bg-white rounded-2xl p-6 sm:p-8 border border-slate-200/90 shadow-xs space-y-4">
          <h2 class="text-lg font-extrabold text-slate-900 flex items-center gap-2">
            <i data-lucide="file-text" class="w-5 h-5 text-[#009639]"></i>
            <span>Descrição da Vaga e Atividades</span>
          </h2>
          <div class="space-y-3 text-sm text-slate-700 leading-relaxed">
            <?php foreach ($descParagraphs as $p): ?>
              <p><?= jobEscape($p) ?></p>
            <?php endforeach; ?>
          </div>
        </section>

        <!-- Requisitos e Benefícios -->
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
          <section class="bg-white rounded-2xl p-6 border border-slate-200/90 shadow-xs space-y-3">
            <h2 class="text-base font-extrabold text-slate-900 flex items-center gap-2">
              <i data-lucide="check-circle-2" class="w-4 h-4 text-[#002776]"></i>
              <span>Requisitos e Competências</span>
            </h2>
            <p class="text-xs sm:text-sm text-slate-700 leading-relaxed">
              <?= jobEscape($reqRaw !== '' ? $reqRaw : 'Consultar os pré-requisitos completos diretamente no formulário oficial da empresa.') ?>
            </p>
          </section>

          <section class="bg-white rounded-2xl p-6 border border-slate-200/90 shadow-xs space-y-3">
            <h2 class="text-base font-extrabold text-slate-900 flex items-center gap-2">
              <i data-lucide="gift" class="w-4 h-4 text-[#009639]"></i>
              <span>Benefícios e Condições</span>
            </h2>
            <p class="text-xs sm:text-sm text-slate-700 leading-relaxed">
              <?= jobEscape($benefitsRaw !== '' ? $benefitsRaw : 'Benefícios compatíveis com o mercado e política da empresa contratante.') ?>
            </p>
          </section>
        </div>

        <!-- Guia Prático de Preparação (Conteúdo Editorial) -->
        <section class="bg-white rounded-2xl p-6 sm:p-8 border border-slate-200/90 shadow-xs space-y-4">
          <h2 class="text-lg font-extrabold text-slate-900">Como se Preparar Antes de Enviar sua Candidatura</h2>
          <p class="text-xs sm:text-sm text-slate-600 leading-relaxed">
            Para aumentar suas chances nesta seleção de <strong><?= jobEscape($typeLabel) ?></strong> na área de <strong><?= jobEscape($areaText) ?></strong>, adapte seu currículo com as palavras-chave descritas nos requisitos acima e revise sua apresentação antes da etapa de entrevista.
          </p>
          <?php if ($isPcdJob): ?>
          <div class="p-4 rounded-xl bg-sky-50/80 border border-sky-200 text-xs text-slate-700 leading-relaxed space-y-1">
            <strong class="text-sky-900 block">Dica para Candidatos PcD (Lei nº 8.213/91):</strong>
            <span>Mantenha seu laudo médico atualizado com o CID correspondente e informe previamente à empresa quaisquer adaptações de acessibilidade necessárias para a entrevista ou posto de trabalho. Confira mais conteúdos sobre inclusão no projeto parceiro <a href="/ja-te-contaram-pcd" class="text-sky-800 font-bold underline">Já Te Contaram PcD?</a>.</span>
          </div>
          <?php endif; ?>
          <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 pt-1">
            <a href="/curriculo" class="p-4 rounded-xl bg-slate-50 hover:bg-emerald-50 border border-slate-200/80 transition-colors space-y-1">
              <strong class="text-xs font-bold text-[#00702a] block">1. Montar Currículo ATS</strong>
              <span class="text-[11px] text-slate-600 block">Gere um PDF otimizado para robôs de triagem de RH.</span>
            </a>
            <a href="/simulador-entrevista" class="p-4 rounded-xl bg-slate-50 hover:bg-blue-50 border border-slate-200/80 transition-colors space-y-1">
              <strong class="text-xs font-bold text-[#002776] block">2. Treinar Entrevista</strong>
              <span class="text-[11px] text-slate-600 block">Pratique respostas com o Método STAR antes do contato.</span>
            </a>
            <a href="/" class="p-4 rounded-xl bg-slate-50 hover:bg-emerald-50 border border-slate-200/80 transition-colors space-y-1">
              <strong class="text-xs font-bold text-[#00702a] block">3. Cursos com Certificado</strong>
              <span class="text-[11px] text-slate-600 block">Complete cursos gratuitos para reforçar seu perfil.</span>
            </a>
          </div>
        </section>

      </div>

      <!-- Sidebar Sticky de Candidatura -->
      <aside class="lg:col-span-4 lg:sticky lg:top-24 space-y-5">
        <div class="bg-white rounded-2xl p-6 border border-slate-200/90 shadow-sm space-y-4">
          <div class="space-y-1">
            <span class="text-[11px] font-bold uppercase tracking-wider text-[#00702a]">Inscrição Gratuita</span>
            <h2 class="text-lg font-extrabold text-slate-900">Candidatar-se à Vaga</h2>
            <p class="text-xs text-slate-600 leading-relaxed">
              Você será direcionado ao site ou formulário oficial responsável pelo processo seletivo desta oportunidade.
            </p>
          </div>

          <?php if ($hasValidApplyUrl): ?>
            <a
              id="btn-official-job-apply"
              href="<?= $safeApplyUrl ?>"
              target="_blank"
              rel="noopener noreferrer"
              class="w-full py-3.5 px-4 rounded-xl bg-[#002776] hover:bg-[#001a4e] text-white font-bold text-sm shadow-sm transition-all flex items-center justify-center gap-2 text-center"
            >
              <span>Candidatar-se Agora</span>
              <i data-lucide="external-link" class="w-4 h-4"></i>
            </a>
          <?php else: ?>
            <div class="p-3.5 rounded-xl bg-amber-50 border border-amber-200 text-xs text-amber-900 font-medium">
              O link direto externo desta oportunidade não está disponível no momento. Consulte outras vagas abertas no mural.
            </div>
            <a href="/vagas" class="w-full py-3 px-4 rounded-xl bg-[#002776] hover:bg-[#001a4e] text-white font-bold text-sm transition-all flex items-center justify-center gap-2">
              <span>Explorar Outras Vagas</span>
              <i data-lucide="arrow-right" class="w-4 h-4"></i>
            </a>
          <?php endif; ?>

          <div class="grid grid-cols-2 gap-2 pt-2 border-t border-slate-100">
            <a
              href="<?= htmlspecialchars($whatsappShareUrl, ENT_QUOTES, 'UTF-8') ?>"
              target="_blank"
              rel="noopener noreferrer"
              class="py-2.5 px-3 rounded-xl bg-emerald-50 hover:bg-emerald-100 text-[#00702a] border border-emerald-200 font-bold text-xs flex items-center justify-center gap-1.5 transition-colors"
            >
              <i data-lucide="share-2" class="w-3.5 h-3.5"></i>
              <span>WhatsApp</span>
            </a>
            <button
              type="button"
              id="btn-copy-job-link"
              class="py-2.5 px-3 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 border border-slate-200 font-bold text-xs flex items-center justify-center gap-1.5 transition-colors cursor-pointer"
            >
              <i data-lucide="link" class="w-3.5 h-3.5"></i>
              <span id="copy-job-link-label">Copiar Link</span>
            </button>
          </div>

          <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200/80 text-[11px] text-slate-600 leading-relaxed">
            <strong class="text-slate-800 block mb-0.5">Aviso de Segurança:</strong>
            Processos seletivos reais não cobram taxas de inscrição, exames ou cursos obrigatórios pagos. Desconfie de qualquer cobrança.
          </div>
        </div>
      </aside>

    </div>

    <!-- Outras Vagas Abertas -->
    <?php if (!empty($relatedJobs)): ?>
    <section class="mt-12 pt-8 border-t border-slate-200/80 space-y-5">
      <div class="flex items-center justify-between gap-4">
        <h2 class="text-xl font-extrabold text-slate-900">Outras Vagas Abertas Relacionadas</h2>
        <a href="/vagas" class="text-xs font-bold text-[#002776] hover:underline flex items-center gap-1">
          <span>Ver mural completo</span>
          <i data-lucide="arrow-right" class="w-3.5 h-3.5"></i>
        </a>
      </div>
      <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
        <?php foreach ($relatedJobs as $rj):
          $rjId = (string)$rj['id'];
          $rjUrl = '/vaga/' . rawurlencode($rjId);
          $rjType = $typeLabels[$rj['type'] ?? 'outro'] ?? 'Oportunidade';
          $rjMod = $modalityLabels[$rj['modality'] ?? 'remoto'] ?? 'Remoto';
        ?>
        <article class="bg-white rounded-2xl p-5 border border-slate-200/90 shadow-xs hover:shadow-md transition-all flex flex-col justify-between gap-3">
          <div>
            <div class="flex items-center justify-between gap-2 mb-2">
              <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-blue-50 text-[#002776] border border-blue-200"><?= jobEscape($rjType) ?></span>
              <span class="text-[11px] font-semibold text-slate-500"><?= jobEscape($rjMod) ?></span>
            </div>
            <h3 class="text-sm font-extrabold text-slate-900 leading-snug mb-1">
              <a href="<?= htmlspecialchars($rjUrl, ENT_QUOTES, 'UTF-8') ?>" class="hover:text-[#002776] hover:underline"><?= jobEscape($rj['title'] ?? 'Vaga') ?></a>
            </h3>
            <p class="text-xs font-semibold text-slate-500"><?= jobEscape($rj['company'] ?? 'Empresa') ?></p>
          </div>
          <a href="<?= htmlspecialchars($rjUrl, ENT_QUOTES, 'UTF-8') ?>" class="pt-2.5 border-t border-slate-100 text-xs font-bold text-[#002776] hover:underline inline-flex items-center justify-between">
            <span>Ver detalhes da vaga</span>
            <i data-lucide="arrow-right" class="w-3.5 h-3.5"></i>
          </a>
        </article>
        <?php endforeach; ?>
      </div>
    </section>
    <?php endif; ?>

  </main>

  <footer class="bg-white border-t border-slate-200 py-8 mt-12 text-xs text-slate-600">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 flex flex-col md:flex-row items-center justify-between gap-4">
      <div>
        <strong class="text-slate-900">Você Pode Tudo</strong> — Curadoria pública de cursos gratuitos e oportunidades profissionais.
      </div>
      <div class="flex flex-wrap items-center justify-center gap-4 font-semibold">
        <a href="/sobre" class="hover:text-[#002776]">Quem Somos</a>
        <a href="/politica-editorial" class="hover:text-[#002776]">Política Editorial</a>
        <a href="/contato" class="hover:text-[#002776]">Contato</a>
        <a href="/politica-privacidade" class="hover:text-[#002776]">Privacidade</a>
        <a href="/politica-de-cookies" class="hover:text-[#002776]">Cookies</a>
        <a href="/termos-de-uso" class="hover:text-[#002776]">Termos de Uso</a>
        <a href="/lgpd" class="hover:text-[#002776]">LGPD</a>
      </div>
    </div>
  </footer>

  <script>
    document.addEventListener('DOMContentLoaded', function() {
      if (window.lucide) window.lucide.createIcons();

      var copyBtn = document.getElementById('btn-copy-job-link');
      var copyLabel = document.getElementById('copy-job-link-label');
      if (copyBtn && copyLabel) {
        copyBtn.addEventListener('click', function() {
          var url = <?= json_encode($canonicalUrl, JSON_UNESCAPED_SLASHES) ?>;
          if (navigator.clipboard && navigator.clipboard.writeText) {
            navigator.clipboard.writeText(url).then(function() {
              copyLabel.textContent = 'Link Copiado!';
              setTimeout(function() { copyLabel.textContent = 'Copiar Link'; }, 2000);
            }).catch(function() {});
          }
        });
      }

      var applyBtn = document.getElementById('btn-official-job-apply');
      if (applyBtn) {
        applyBtn.addEventListener('click', function() {
          var clickUrl = '/api/jobs.php?action=click&id=' + encodeURIComponent(<?= json_encode($idStr) ?>);
          if (navigator.sendBeacon) {
            navigator.sendBeacon(clickUrl);
          } else {
            fetch(clickUrl).catch(function() {});
          }
        });
      }
    });
  </script>
  <!-- VLibras Widget Oficial (Componente Único) -->
  <script defer src="/src/vlibras.js?v=5.39.6"></script>
</body>
</html>
