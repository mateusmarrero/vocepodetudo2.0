<?php
/**
 * curso.php - Página Oficial Própria do Curso (SSR, SEO Avançado & Detalhes Completos)
 * Portal Você Pode Tudo — vocepodetudo.com
 * 
 * Renderização Server-Side Completa com:
 * 1. Dados estruturados Schema.org (Course, BreadcrumbList, FAQPage).
 * 2. Ementa curricular detalhada módulo a módulo com tópicos.
 * 3. Resultados de aprendizagem (o que você vai aprender).
 * 4. Metodologia, nota mínima e sistema de avaliação autoinstrucional.
 * 5. Validade legal da certificação (LDB Lei 9.394/96, horas complementares e concursos).
 * 6. Dicas práticas de currículo e palavras-chave ATS para recrutamento.
 * 7. FAQ com respostas diretas a dúvidas frequentes.
 * 8. Perfil da instituição certificadora parceira.
 * 9. Botão de inscrição e acesso ao curso oficial exclusivo dentro desta página.
 */

declare(strict_types=1);

// 1. Obter e sanitizar o identificador do curso
$rawId = trim((string)($_GET['id'] ?? $_GET['curso'] ?? ''));
if (empty($rawId)) {
    $uriPath = parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH) ?: '';
    if (preg_match('#^/curso/([a-zA-Z0-9_-]+)#i', $uriPath, $m)) {
        $rawId = $m[1];
    }
}

$courseId = preg_replace('/[^a-zA-Z0-9_-]/', '', $rawId);

$legacyCourseRedirects = [
    'usp-coursera-ciencia-computacao-python' => 'usp-python',
    'ev-comunicacao-escrita-redacao'         => 'fb-comunicacao-escrita',
    'como-fazer-curriculo'                   => 'curriculo-ats',
    'python-basico'                          => 'cv-python3',
    'ia-microsoft'                           => 'ms-ia-generativa',
    'dio-bootcamp'                           => 'dio-bootcamps',
    'evg-lgpd-privacidade-conformidade'      => 'evg-lgpd',
];
if (isset($legacyCourseRedirects[$courseId])) {
    header('Location: https://vocepodetudo.com/curso/' . rawurlencode($legacyCourseRedirects[$courseId]), true, 301);
    header('Cache-Control: public, max-age=3600');
    exit;
}

// 2. Carregar o curso do Banco de Dados MySQL ou Cache/Seed JSON
require_once __DIR__ . '/api/config.php';

$cacheFile = __DIR__ . '/api/cache_courses.json';
$seedFile  = __DIR__ . '/api/seed_courses.json';
$detailsFile = __DIR__ . '/api/cache_course_details.json';

$course = null;
$allCourses = [];
$allDetails = [];

// Carregar detalhes enriquecidos
if (file_exists($detailsFile)) {
    $contentDetails = @file_get_contents($detailsFile);
    if ($contentDetails) {
        $allDetails = json_decode($contentDetails, true) ?: [];
    }
}

// Tentar carregar do MySQL se disponível
$pdo = function_exists('tryGetDBConnection') ? tryGetDBConnection() : null;
if ($pdo && !empty($courseId)) {
    try {
        $stmt = $pdo->prepare("
            SELECT 
                id, title, provider, provider_tag AS providerTag, provider_color AS providerColor,
                category, description, url, workload_hours AS workloadHours,
                has_free_certificate AS hasFreeCertificate, certificate_note AS certificateNote,
                level, tags, featured, rating, reviews_count AS reviewsCount,
                is_active AS isActive
            FROM courses 
            WHERE id = :id AND is_active = 1
            LIMIT 1
        ");
        $stmt->execute([':id' => $courseId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($row) {
            $row['hasFreeCertificate'] = (bool)$row['hasFreeCertificate'];
            $row['featured'] = (bool)$row['featured'];
            $row['rating'] = isset($row['rating']) ? (float)$row['rating'] : 0.0;
            $row['reviewsCount'] = isset($row['reviewsCount']) ? (int)$row['reviewsCount'] : 0;
            $row['workloadHours'] = (int)($row['workloadHours'] ?? 20);
            if (!empty($row['tags']) && is_string($row['tags'])) {
                $decTags = json_decode($row['tags'], true);
                $row['tags'] = is_array($decTags) ? $decTags : array_filter(explode(',', $row['tags']));
            }
            $course = $row;
        }
    } catch (Throwable $e) {
        error_log("Erro ao consultar curso no MySQL: " . $e->getMessage());
    }
}

// Carregar catálogo de apoio (Cache ou Seed) para enriquecer dados e obter cursos relacionados
if (file_exists($cacheFile)) {
    $content = @file_get_contents($cacheFile);
    if ($content) $allCourses = json_decode($content, true) ?: [];
}
if (empty($allCourses) && file_exists($seedFile)) {
    $content = @file_get_contents($seedFile);
    if ($content) $allCourses = json_decode($content, true) ?: [];
}

// Fallback do curso nos arquivos JSON se não veio do MySQL
if (!$course && !empty($courseId)) {
    foreach ($allCourses as $c) {
        if ($c['id'] === $courseId && (!isset($c['isActive']) || $c['isActive'])) {
            $course = $c;
            break;
        }
    }
}

// Enriquecer dados canônicos (imagem, certificateStatus, certificateNote, categoryName) a partir do catálogo cache/seed
if ($course) {
    foreach ($allCourses as $c) {
        if ($c['id'] === $course['id']) {
            if (!empty($c['url'])) {
                $course['url'] = $c['url'];
            }
            if (!empty($c['description'])) {
                $course['description'] = $c['description'];
            }
            if (empty($course['imageUrl']) && !empty($c['imageUrl'])) {
                $course['imageUrl'] = $c['imageUrl'];
            }
            if (empty($course['certificateStatus']) && !empty($c['certificateStatus'])) {
                $course['certificateStatus'] = $c['certificateStatus'];
            }
            if (!empty($c['certificateNote'])) {
                $course['certificateNote'] = $c['certificateNote'];
            }
            if (isset($c['hasFreeCertificate'])) {
                $course['hasFreeCertificate'] = (bool)$c['hasFreeCertificate'];
            }
            if (empty($course['categoryName']) && !empty($c['categoryName'])) {
                $course['categoryName'] = $c['categoryName'];
            }
            if (!isset($course['verifiedAt']) && !empty($c['verifiedAt'])) {
                $course['verifiedAt'] = $c['verifiedAt'];
            }
            break;
        }
    }
}

// Imagem padrão defensiva
$defaultImage = 'https://images.unsplash.com/photo-1516321318423-f06f85e504b3?auto=format&fit=crop&w=800&q=80';
$rawCoverImage = !empty($course['imageUrl']) ? trim((string)$course['imageUrl']) : '';
$ogShareImage = 'https://vocepodetudo.com/assets/og-thumb.jpg?v=1';
if (!empty($rawCoverImage)) {
    if (preg_match('#^https?://#i', $rawCoverImage)) {
        $coverImage = $rawCoverImage;
        if (strpos($coverImage, 'images.unsplash.com') !== false) {
            $baseUnsplash = explode('?', $coverImage)[0];
            $coverImage = $baseUnsplash . '?w=1200&h=630&auto=format&fit=crop&q=85';
            $ogShareImage = $baseUnsplash . '?w=300&h=300&auto=format&fit=crop&q=80';
        }
    } else {
        $cleanPath = ltrim($rawCoverImage, './');
        $coverImage = 'https://vocepodetudo.com/' . $cleanPath;
    }
} else {
    $coverImage = $defaultImage;
}
$ogImageExt = strtolower(pathinfo(parse_url($ogShareImage, PHP_URL_PATH) ?? '', PATHINFO_EXTENSION));
$imageMimeType = ($ogImageExt === 'png') ? 'image/png' : (($ogImageExt === 'webp') ? 'image/webp' : 'image/jpeg');

// Se o curso não existe, retornar 404 amigável
if (!$course) {
    http_response_code(404);
    ?>
    <!DOCTYPE html>
    <html lang="pt-BR">
    <head>
      <meta charset="UTF-8">
      <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
      <title>Curso Não Encontrado — Você Pode Tudo</title>
      <meta name="robots" content="noindex, follow">
      <link rel="icon" type="image/png" sizes="32x32" href="/assets/logo-icon.png">
  <!-- Tailwind CSS Pré-compilado (Performance Máxima) -->
  <link rel="stylesheet" href="/src/tailwind.css?v=5.63.0">
      <script defer src="https://unpkg.com/lucide@0.344.0/dist/umd/lucide.min.js" integrity="sha384-tTkFttkBclaU1cloKwOi9xk3pbao3VZxTjLNBt8iFABWDBQibbAbWpVmO28zMuxq" crossorigin="anonymous" referrerpolicy="no-referrer"></script>
    </head>
    <body class="bg-slate-50 text-slate-800 font-sans min-h-screen flex flex-col justify-between">
  <a href="#main-content" class="sr-only focus:not-sr-only focus:fixed focus:top-2 focus:left-2 focus:z-50 focus:px-4 focus:py-2 focus:bg-[#ffcc29] focus:text-slate-950 focus:font-black focus:rounded-xl focus:shadow-2xl focus:outline-none focus:ring-4 focus:ring-blue-600">Ir para o conteúdo principal</a>
      <?php include __DIR__ . '/includes/header-publico.php'; ?>

      <main id="main-content" tabindex="-1" class="max-w-2xl mx-auto px-4 py-16 text-center flex-1 flex flex-col items-center justify-center">
        <?php
          $notFoundTotal = count($allCourses) > 0 ? count($allCourses) : 538;
          $notFoundFreeCert = count($allCourses) > 0
            ? count(array_filter($allCourses, static fn($item) => !empty($item['hasFreeCertificate']) || ($item['certificateStatus'] ?? '') === 'free'))
            : 527;
        ?>
        <div class="w-20 h-20 rounded-full bg-emerald-100 text-[#00702a] flex items-center justify-center mb-6 shadow-inner">
          <i data-lucide="book-x" class="w-10 h-10"></i>
        </div>
        <h1 class="text-3xl font-black text-slate-900 mb-3">Curso Não Encontrado</h1>
        <p class="text-slate-600 text-sm max-w-md mx-auto mb-8 leading-relaxed">
          O curso que você buscou pode ter sido atualizado ou o link está incorreto. Mas não se preocupe: temos <?= $notFoundTotal ?> cursos com aulas gratuitas (<?= $notFoundFreeCert ?> com certificado grátis) esperando por você!
        </p>
        <div class="flex flex-wrap items-center justify-center gap-3">
          <a href="/" class="px-5 py-2.5 rounded-xl font-bold text-sm bg-[#009639] hover:bg-emerald-700 text-white shadow-md transition-colors flex items-center gap-2">
            <i data-lucide="search" class="w-4 h-4"></i>
            <span>Ver Catálogo Completo</span>
          </a>
          <a href="/curriculo" class="px-5 py-2.5 rounded-xl font-bold text-sm bg-slate-200 hover:bg-slate-300 text-slate-800 transition-colors flex items-center gap-2">
            <i data-lucide="file-text" class="w-4 h-4"></i>
            <span>Criador de Currículos</span>
          </a>
        </div>
      </main>

      <?php include __DIR__ . '/includes/footer-publico.php'; ?>
      <script type="application/json" id="vpt-course-boot"><?= json_encode([
    'resumeText' => "• {$course['title']} — {$course['provider']} (Carga Horária: {$workload}h)",
    'courseId' => (string)($course['id'] ?? ''),
    'courseTitle' => (string)($course['title'] ?? ''),
    'courseProvider' => (string)($course['provider'] ?? ''),
    'courseCategory' => (string)($course['categoryName'] ?? $course['category'] ?? 'Geral'),
    'courseUrl' => (string)$courseUrl
  ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) ?></script>
  <script>lucide.createIcons();</script>
      <!-- VLibras Widget Oficial (Componente Único) -->
  <script defer src="/src/vlibras.js?v=5.63.0"></script>
</body>
    </html>
    <?php
    exit;
}

// 3. Preparar variáveis e metadados SEO ricos
$title = htmlspecialchars((string)$course['title'], ENT_QUOTES, 'UTF-8');
$provider = htmlspecialchars((string)$course['provider'], ENT_QUOTES, 'UTF-8');
$providerTag = htmlspecialchars((string)($course['providerTag'] ?? $course['provider']), ENT_QUOTES, 'UTF-8');
$providerColor = htmlspecialchars((string)($course['providerColor'] ?? 'bg-slate-100 text-slate-800 border-slate-300 font-black'), ENT_QUOTES, 'UTF-8');
$rawCategoryLabel = (string)($course['categoryName'] ?? $course['category'] ?? 'Tecnologia');
if (strtolower($rawCategoryLabel) === 'outros') { $rawCategoryLabel = 'Geral'; }
$category = htmlspecialchars(mb_strtoupper(mb_substr($rawCategoryLabel, 0, 1, 'UTF-8'), 'UTF-8') . mb_substr($rawCategoryLabel, 1, null, 'UTF-8'), ENT_QUOTES, 'UTF-8');
$description = htmlspecialchars((string)$course['description'], ENT_QUOTES, 'UTF-8');
$workload = (int)($course['workloadHours'] ?? 20);
$level = htmlspecialchars((string)($course['level'] ?? 'Iniciante'), ENT_QUOTES, 'UTF-8');
$certMeta = vptGetCourseCertMeta($course);
$certStatus = $certMeta['status'];
$hasCert = $certMeta['hasFreeCertificate'];
$verifiedAtIso = vptNormalizeVerifiedIso($course['verifiedAt'] ?? null);
$verifiedDateBr = vptFormatCourseVerifiedDate($course['verifiedAt'] ?? null);
$certNote = htmlspecialchars((string)($course['certificateNote'] ?? $certMeta['defaultNote']), ENT_QUOTES, 'UTF-8');
$seoPageTitle = htmlspecialchars(vptFormatCoursePageTitle((string)$course['title'], (string)($course['providerTag'] ?? $course['provider']), $certMeta), ENT_QUOTES, 'UTF-8');
$seoSocialTitle = htmlspecialchars(vptFormatCourseSocialTitle((string)$course['title'], (string)$course['provider'], $certMeta), ENT_QUOTES, 'UTF-8');
$seoMetaDescription = htmlspecialchars(vptFormatCourseMetaDescription((string)$course['title'], $workload, (string)$course['provider'], $certMeta), ENT_QUOTES, 'UTF-8');
$realRatingEntry = null;
$ratingsCacheFile = __DIR__ . '/api/cache_ratings.json';
if (file_exists($ratingsCacheFile)) {
    $ratingsMap = json_decode((string)@file_get_contents($ratingsCacheFile), true);
    if (is_array($ratingsMap) && isset($ratingsMap[$course['id']]) && is_array($ratingsMap[$course['id']])) {
        $realRatingEntry = $ratingsMap[$course['id']];
    }
}
if ($realRatingEntry === null && $pdo instanceof PDO) {
    try {
        $rStmt = $pdo->prepare("SELECT AVG(rating) AS avg_rating, COUNT(*) AS total_count FROM course_ratings WHERE course_id = ? AND is_approved = 1");
        $rStmt->execute([$course['id']]);
        $rRow = $rStmt->fetch(PDO::FETCH_ASSOC);
        if ($rRow && (int)($rRow['total_count'] ?? 0) > 0) {
            $realRatingEntry = ['avg' => (float)$rRow['avg_rating'], 'count' => (int)$rRow['total_count']];
        }
    } catch (Throwable $eIgnore) {}
}
$hasRealRating = is_array($realRatingEntry) && (int)($realRatingEntry['count'] ?? 0) > 0 && (float)($realRatingEntry['avg'] ?? 0) > 0;
$rating = $hasRealRating ? number_format((float)$realRatingEntry['avg'], 1) : '0.0';
$reviews = $hasRealRating ? (int)$realRatingEntry['count'] : 0;
$courseUrl = htmlspecialchars((string)$course['url'], ENT_QUOTES, 'UTF-8');
$rawCoursePath = trim((string)parse_url((string)$course['url'], PHP_URL_PATH), '/');
$isGenericInstitutionHome = ($rawCoursePath === '');
$canonicalUrl = 'https://vocepodetudo.com/curso/' . htmlspecialchars((string)$course['id'], ENT_QUOTES, 'UTF-8');
$shareCertText = $certMeta['shareCertText'];
$shareMessage = "Olha esse {$shareCertText} que encontrei no Você Pode Tudo: \"{$course['title']}\" ({$course['provider']}) com {$workload}h de conteúdo! Veja os detalhes: {$canonicalUrl}";
$whatsappShareUrl = 'https://api.whatsapp.com/send?text=' . urlencode($shareMessage);
$telegramShareUrl = 'https://t.me/share/url?url=' . urlencode($canonicalUrl) . '&text=' . urlencode($shareMessage);

// Tags do curso (sem #Oficial)
$tags = vptStripOfficialTags(is_array($course['tags'] ?? null) ? $course['tags'] : []);

// Obter detalhes do cache enriquecido (sem inventar ementa de modelo)
$d = $allDetails[$course['id']] ?? [];
$hasVerifiedSyllabus = vptHasRealSyllabus($d);
$syllabus = $hasVerifiedSyllabus ? $d['syllabus'] : [];
$curation = (isset($d['curation']) && is_array($d['curation'])) ? $d['curation'] : null;
$coursesById = [];
foreach ($allCourses as $ac) {
    if (!empty($ac['id'])) {
        $coursesById[(string)$ac['id']] = $ac;
    }
}

$learningOutcomes = ($hasVerifiedSyllabus && !empty($d['learningOutcomes']) && is_array($d['learningOutcomes']))
    ? array_values(array_filter($d['learningOutcomes'], function ($item) {
        return trim((string)$item) !== '';
    }))
    : [];
if ($certStatus !== 'free' && !empty($learningOutcomes)) {
    $learningOutcomes = array_values(array_filter($learningOutcomes, function ($item) {
        return stripos((string)$item, 'certifica') === false;
    }));
}

$passingScore = htmlspecialchars((string)($d['passingScore'] ?? '60%'), ENT_QUOTES, 'UTF-8');
$rawMinEducation = vptGetFactualMinEducation($d);
$rawTargetAudience = vptGetFactualTargetAudience($d);
$minEducation = htmlspecialchars($rawMinEducation, ENT_QUOTES, 'UTF-8');
$targetAudience = htmlspecialchars($rawTargetAudience, ENT_QUOTES, 'UTF-8');
$providerProfile = $d['providerProfile'] ?? [
    'name' => $course['provider'],
    'description' => "{$course['provider']} é uma instituição que disponibiliza conteúdos educacionais gratuitos online.",
    'badge' => 'Instituição Ofertante',
    'website' => $course['url']
];
if (stripos((string)($providerProfile['badge'] ?? ''), 'oficial') !== false) {
    $providerProfile['badge'] = 'Instituição Ofertante';
}
$faqs = !empty($d['faqs']) ? $d['faqs'] : (!empty($d['faq']) ? $d['faq'] : []);

// Cursos Relacionados da mesma categoria
$relatedCourses = [];
$currentCatLower = mb_strtolower($category);
foreach ($allCourses as $rc) {
    if ($rc['id'] !== $course['id'] && (!isset($rc['isActive']) || $rc['isActive'])) {
        $rcCatLower = mb_strtolower((string)($rc['categoryName'] ?? $rc['category'] ?? ''));
        if ($rcCatLower === $currentCatLower) {
            $relatedCourses[] = $rc;
            if (count($relatedCourses) >= 3) break;
        }
    }
}
if (count($relatedCourses) < 3) {
    foreach ($allCourses as $rc) {
        if ($rc['id'] !== $course['id'] && !in_array($rc, $relatedCourses, true) && (!isset($rc['isActive']) || $rc['isActive'])) {
            $relatedCourses[] = $rc;
            if (count($relatedCourses) >= 3) break;
        }
    }
}

// Construção de dados estruturados JSON-LD do FAQ
$faqJsonElements = [];
foreach ($faqs as $faqItem) {
    $faqJsonElements[] = [
        '@type' => 'Question',
        'name' => $faqItem['q'],
        'acceptedAnswer' => [
            '@type' => 'Answer',
            'text' => $faqItem['a']
        ]
    ];
}
?>
<!DOCTYPE html>
<html lang="pt-BR" class="scroll-smooth">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
  
  <!-- SEO & Meta Tags Oficiais do Google -->
  <title><?= $seoPageTitle ?></title>
  <meta name="description" content="<?= $seoMetaDescription ?>">
  <meta name="keywords" content="<?= $title ?>, <?= $provider ?>, <?= $hasCert ? 'certificado gratuito ' . $title . ', ' : ($certStatus === 'paid_optional' ? 'aulas gratis certificado pago, ' : 'modo ouvinte aulas gratis, ') ?>vocepodetudo">
  <meta name="robots" content="index, follow, max-image-preview:large, max-snippet:-1, max-video-preview:-1">
  <link rel="canonical" href="<?= $canonicalUrl ?>">

  <!-- Open Graph / Redes Sociais / WhatsApp -->
  <meta property="og:type" content="article">
  <meta property="og:site_name" content="Você Pode Tudo">
  <meta property="og:locale" content="pt_BR">
  <meta property="og:url" content="<?= $canonicalUrl ?>">
  <meta property="og:title" content="<?= $seoSocialTitle ?>">
  <meta property="og:description" content="<?= $description ?> Carga horária: <?= $workload ?>h. <?= htmlspecialchars($certMeta['metaDescCondition'], ENT_QUOTES, 'UTF-8') ?>.">
  <meta property="og:image" content="<?= htmlspecialchars($ogShareImage, ENT_QUOTES, 'UTF-8') ?>">
  <meta property="og:image:secure_url" content="<?= htmlspecialchars($ogShareImage, ENT_QUOTES, 'UTF-8') ?>">
  <meta property="og:image:width" content="300">
  <meta property="og:image:height" content="300">
  <meta property="og:image:type" content="<?= $imageMimeType ?>">
  <meta property="og:image:alt" content="Capa do curso <?= $title ?>">

  <!-- Twitter Cards -->
  <meta name="twitter:card" content="summary">
  <meta name="twitter:title" content="<?= $seoSocialTitle ?>">
  <meta name="twitter:description" content="<?= $seoMetaDescription ?>">
  <meta name="twitter:image" content="<?= htmlspecialchars($ogShareImage, ENT_QUOTES, 'UTF-8') ?>">

  <!-- Favicon & PWA -->
  <link rel="icon" type="image/png" sizes="32x32" href="/assets/logo-icon.png">
  <link rel="icon" type="image/png" sizes="192x192" href="/assets/icon-192.png">
  <link rel="apple-touch-icon" href="/assets/icon-192.png">
  <link rel="manifest" href="/manifest.json">
  <meta name="theme-color" content="#009639">

  <!-- Pré-conexão & Fonte Oficial Plus Jakarta Sans -->
  <link rel="preconnect" href="https://images.unsplash.com" crossorigin>
  <link rel="preconnect" href="https://unpkg.com" crossorigin>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,600;12..96,700;12..96,800&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap">
  
  <!-- Tailwind CSS Pré-compilado (Performance Máxima) -->
  <link rel="stylesheet" href="/src/tailwind.css?v=5.63.0">
  <link rel="stylesheet" href="/src/style.min.css?v=5.74.0">
  <script defer src="https://unpkg.com/lucide@0.344.0/dist/umd/lucide.min.js" integrity="sha384-tTkFttkBclaU1cloKwOi9xk3pbao3VZxTjLNBt8iFABWDBQibbAbWpVmO28zMuxq" crossorigin="anonymous" referrerpolicy="no-referrer"></script>

  <!-- Consent Mode v2 & Banner LGPD -->
  <script src="/src/cookie-banner.js?v=5.21.0"></script>

  <!-- Google AdSense Oficial -->
    <script type="application/json" id="vpt-course-boot"><?= json_encode([
    'resumeText' => "• {$course['title']} — {$course['provider']} (Carga Horária: {$workload}h)",
    'courseId' => (string)($course['id'] ?? ''),
    'courseTitle' => (string)($course['title'] ?? ''),
    'courseProvider' => (string)($course['provider'] ?? ''),
    'courseCategory' => (string)($course['categoryName'] ?? $course['category'] ?? 'Geral'),
    'courseUrl' => (string)$courseUrl
  ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) ?></script>
  <script>
    window.dataLayer = window.dataLayer || [];
    function gtag(){dataLayer.push(arguments);}
    (function(){var c=null;try{c=localStorage.getItem('vpt_lgpd_consent');}catch(e){}var g=(c==='all')?'granted':'denied';gtag('consent','default',{'ad_storage':g,'ad_user_data':g,'ad_personalization':g,'analytics_storage':g,'wait_for_update':500});})();
  </script>
<script async src="https://pagead2.googlesyndication.com/pagead/js/adsbygoogle.js?client=ca-pub-9421145457118515" crossorigin="anonymous"></script>

  <!-- Dados Estruturados Schema.org para o Google (Course, BreadcrumbList e FAQPage) -->
  <script type="application/ld+json">
  {
    "@context": "https://schema.org",
    "@graph": [
      {
        "@type": "Course",
        "name": <?= json_encode($course['title'], JSON_UNESCAPED_UNICODE) ?>,
        "description": <?= json_encode($course['description'], JSON_UNESCAPED_UNICODE) ?>,
        "provider": {
          "@type": "Organization",
          "name": <?= json_encode($course['provider'], JSON_UNESCAPED_UNICODE) ?>,
          "sameAs": <?= json_encode($course['url'], JSON_UNESCAPED_UNICODE) ?>
        },
        "image": <?= json_encode($coverImage, JSON_UNESCAPED_UNICODE) ?>,
        "inLanguage": "pt-BR",
        "isAccessibleForFree": true,
        "offers": {
          "@type": "Offer",
          "category": "Free",
          "price": "0.00",
          "priceCurrency": "BRL",
          "availability": "https://schema.org/InStock"<?php if ($verifiedAtIso !== ''): ?>,
          "validFrom": "<?= htmlspecialchars($verifiedAtIso, ENT_QUOTES, 'UTF-8') ?>"<?php endif; ?>
        },
        "hasCourseInstance": {
          "@type": "CourseInstance",
          "courseMode": "Online",
          "courseWorkload": "PT<?= $workload ?>H"
        }<?php if ($hasRealRating): ?>,
        "aggregateRating": {
          "@type": "AggregateRating",
          "ratingValue": <?= $rating ?>,
          "reviewCount": <?= $reviews ?>,
          "bestRating": 5,
          "worstRating": 1
        }<?php endif; ?>
      },
      {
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
            "name": "Cursos Gratuitos",
            "item": "https://vocepodetudo.com/"
          },
          {
            "@type": "ListItem",
            "position": 3,
            "name": <?= json_encode($category, JSON_UNESCAPED_UNICODE) ?>,
            "item": <?php
              $catSlugMap = [
                'informatica' => '/cursos-gratis-informatica',
                'excel' => '/cursos-gratis-excel',
                'programacao' => '/cursos-gratis-programacao',
                'ia' => '/cursos-gratis-ia',
                'administracao' => '/cursos-gratis-administracao',
                'ingles' => '/cursos-gratis-ingles',
              ];
              $catKeyNorm = strtolower(trim((string)($course['category'] ?? '')));
              $catBreadcrumbUrl = isset($catSlugMap[$catKeyNorm])
                ? 'https://vocepodetudo.com' . $catSlugMap[$catKeyNorm]
                : 'https://vocepodetudo.com/?categoria=' . urlencode((string)$course['category']);
              echo json_encode($catBreadcrumbUrl, JSON_UNESCAPED_UNICODE);
            ?>
          },
          {
            "@type": "ListItem",
            "position": 4,
            "name": <?= json_encode($course['title'], JSON_UNESCAPED_UNICODE) ?>,
            "item": <?= json_encode($canonicalUrl, JSON_UNESCAPED_UNICODE) ?>
          }
        ]
      }
      <?php if (!empty($faqJsonElements)): ?>
      ,
      {
        "@type": "FAQPage",
        "mainEntity": <?= json_encode($faqJsonElements, JSON_UNESCAPED_UNICODE) ?>
      }
      <?php endif; ?>
    ]
  }
  </script>

  <style>
    .line-clamp-2 { display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; }
    .line-clamp-3 { display: -webkit-box; -webkit-line-clamp: 3; -webkit-box-orient: vertical; overflow: hidden; }
    @media (max-width: 640px) {
      .touch-target { min-height: 48px; min-width: 48px; }
    }
  </style>
</head>
<body class="bg-slate-50 text-slate-900 font-sans antialiased min-h-screen flex flex-col selection:bg-[#009639] selection:text-white">

  <!-- Top Utility Bar Nacional -->
  <div class="bg-[#003819] text-emerald-50 py-1.5 px-4 text-xs font-semibold border-b border-emerald-900/60">
    <div class="max-w-7xl mx-auto flex items-center justify-between">
      <div class="flex items-center gap-2">
        <span class="inline-flex items-center justify-center w-2 h-2 rounded-full bg-[#ffcc29]"></span>
        <span>Guia de Cursos Gratuitos no Brasil</span>
      </div>
      <div class="flex items-center gap-4 text-[11px]">
        <span class="hidden sm:inline text-emerald-100">Curadoria Independente de Cursos Livres</span>
        <a href="/curriculo" class="text-[#ffcc29] hover:underline font-bold">Criar Currículo Grátis</a>
      </div>
    </div>
  </div>

  <?php
    $vptActiveNav = 'cursos';
    $vptHeaderSublabel = 'Cursos Gratuitos';
    include __DIR__ . '/includes/header-publico.php';
  ?>

  <!-- Miolo Principal da Página -->
  <main id="main-content" tabindex="-1" class="flex-1 max-w-7xl mx-auto w-full px-4 sm:px-6 lg:px-8 py-6 sm:py-10">
    
    <!-- Breadcrumbs de Navegação e Indexação -->
    <nav class="flex items-center gap-2 text-xs font-semibold text-slate-500 mb-6 flex-wrap" aria-label="Navegação Estrutural">
      <a href="/" class="hover:text-[#009639] transition-colors">Início</a>
      <span class="text-slate-300">/</span>
      <a href="/#catalog-view" class="hover:text-[#009639] transition-colors">Cursos Gratuitos</a>
      <span class="text-slate-300">/</span>
      <span class="text-slate-600"><?= $category ?></span>
      <span class="text-slate-300">/</span>
      <span class="text-slate-900 font-bold truncate max-w-xs sm:max-w-md"><?= $title ?></span>
    </nav>

    <!-- Layout Dividido em Duas Colunas -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
      
      <!-- Coluna Principal Esquerda (Informações, Capa, Ementa, ATS, FAQs) -->
      <div class="lg:col-span-8 space-y-6 sm:space-y-8">
        
        <!-- Header do Curso -->
        <div class="bg-white rounded-xl p-6 sm:p-8 border border-slate-200 shadow-xs">
          
          <!-- Badges de Categoria e Instituição -->
          <div class="flex flex-wrap items-center gap-2 mb-4">
            <span class="inline-flex items-center px-3 py-1 rounded-lg text-xs font-semibold border <?= $providerColor ?>">
              <?= $providerTag ?>
            </span>
            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-lg text-xs font-medium bg-slate-100 text-slate-700 border border-slate-200">
              <i data-lucide="tag" class="w-3.5 h-3.5 text-slate-500"></i>
              <?= $category ?>
            </span>
            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-lg text-xs font-semibold <?= $certMeta['pageBadgeClasses'] ?>">
              <i data-lucide="<?= $certMeta['badgeIcon'] ?>" class="w-3.5 h-3.5"></i>
              <?= htmlspecialchars($certMeta['pageBadgeLabel'], ENT_QUOTES, 'UTF-8') ?>
            </span>
          </div>

          <!-- Título do Curso -->
          <h1 class="text-2xl sm:text-3xl font-bold text-slate-900 leading-tight mb-4 tracking-tight">
            <?= $title ?>
          </h1>

          <!-- Resumo de Avaliações e Carga Horária -->
          <div class="flex flex-wrap items-center gap-4 text-xs sm:text-sm text-slate-600 font-semibold pb-6 border-b border-slate-100 tabular-nums">
            <?php if ($hasRealRating): ?>
            <div class="flex items-center gap-1 text-amber-700">
              <i data-lucide="star" class="w-4 h-4 fill-amber-400 text-amber-500"></i>
              <strong class="font-black text-slate-900"><?= $rating ?></strong>
              <span class="text-slate-500">(<?= number_format($reviews, 0, ',', '.') ?> avaliações de alunos)</span>
            </div>
            <?php else: ?>
            <div class="flex items-center gap-1.5 text-[#00702a]">
              <i data-lucide="<?= $verifiedDateBr !== '' ? 'shield-check' : 'layers' ?>" class="w-4 h-4 text-[#009639]"></i>
              <strong class="font-bold"><?= $verifiedDateBr !== '' ? 'Link e condições verificados em ' . htmlspecialchars($verifiedDateBr, ENT_QUOTES, 'UTF-8') : 'Curadoria Independente' ?></strong>
            </div>
            <?php endif; ?>
            <span class="text-slate-300">•</span>
            <div class="flex items-center gap-1.5">
              <i data-lucide="clock" class="w-4 h-4 text-[#009639]"></i>
              <span><strong><?= $workload ?> horas</strong> estimadas</span>
            </div>
            <span class="text-slate-300">•</span>
            <div class="flex items-center gap-1.5">
              <i data-lucide="bar-chart-2" class="w-4 h-4 text-[#002776]"></i>
              <span>Nível <strong><?= $level ?></strong></span>
            </div>
          </div>

          <!-- Imagem de Capa em Alta Resolução Otimizada para Mobile -->
          <div class="relative w-full aspect-video rounded-2xl overflow-hidden bg-slate-100 my-6 shadow-sm border border-slate-200">
            <img 
              src="<?= htmlspecialchars($coverImage, ENT_QUOTES, 'UTF-8') ?>" 
              alt="Capa do curso <?= $title ?>" 
              width="1200" 
              height="675" 
              fetchpriority="high"
              decoding="async"
              class="w-full h-full object-cover"
              onerror="this.onerror=null;this.src='https://images.unsplash.com/photo-1516321318423-f06f85e504b3?auto=format&fit=crop&w=800&q=80';"
            >
            <div class="absolute inset-0 bg-gradient-to-t from-black/50 via-transparent to-transparent opacity-40"></div>
          </div>

          <!-- 6 Cards de Destaques Rápidos -->
          <div class="grid grid-cols-2 sm:grid-cols-3 gap-3 my-6">
            <div class="p-3 bg-emerald-50/60 dark:bg-emerald-950/40 rounded-2xl border border-emerald-200">
              <span class="text-[10px] font-bold uppercase tracking-wider text-emerald-800 block"><?= htmlspecialchars($certMeta['accessInvestmentLabel'], ENT_QUOTES, 'UTF-8') ?></span>
              <strong class="text-[#00702a] text-sm font-black flex items-center gap-1 mt-0.5">
                <i data-lucide="check" class="w-4 h-4"></i> <?= htmlspecialchars($certMeta['accessInvestmentValue'], ENT_QUOTES, 'UTF-8') ?>
              </strong>
            </div>
            <div class="p-3 bg-blue-50/60 dark:bg-blue-950/40 rounded-2xl border border-blue-200">
              <span class="text-[10px] font-bold uppercase tracking-wider text-blue-800 block">Formato</span>
              <strong class="text-blue-900 text-sm font-black flex items-center gap-1 mt-0.5">
                <i data-lucide="monitor" class="w-4 h-4"></i> Online (EAD)
              </strong>
            </div>
            <div class="p-3 bg-slate-50 rounded-2xl border border-slate-200">
              <span class="text-[10px] font-bold uppercase tracking-wider text-slate-600 block">Carga Horária</span>
              <strong class="text-slate-900 text-sm font-black flex items-center gap-1 mt-0.5">
                <i data-lucide="clock" class="w-4 h-4 text-[#009639]"></i> <?= $workload ?>h <?= $hasCert ? 'de curso' : 'de conteúdo' ?>
              </strong>
            </div>
            <div class="p-3 bg-amber-50/60 dark:bg-amber-950/40 rounded-2xl border border-amber-200">
              <span class="text-[10px] font-bold uppercase tracking-wider text-amber-800 block">Avaliação</span>
              <strong class="text-amber-950 text-sm font-black flex items-center gap-1 mt-0.5">
                <i data-lucide="check-circle" class="w-4 h-4"></i> <?= $certStatus === 'none' ? 'Estudo Livre' : ($certStatus === 'paid_optional' ? 'Opcional' : 'Mínimo ' . $passingScore) ?>
              </strong>
            </div>
            <div class="p-3 bg-slate-50 rounded-2xl border border-slate-200">
              <span class="text-[10px] font-bold uppercase tracking-wider text-slate-500 block"><?= $minEducation !== '' ? 'Pré-requisitos' : 'Nível' ?></span>
              <strong class="text-slate-800 text-xs font-bold block truncate mt-0.5" title="<?= $minEducation !== '' ? $minEducation : $level ?>">
                <?= $minEducation !== '' ? $minEducation : $level ?>
              </strong>
            </div>
            <div class="p-3 bg-slate-50 rounded-2xl border border-slate-200">
              <span class="text-[10px] font-bold uppercase tracking-wider text-slate-500 block">Certificação</span>
              <strong class="text-slate-800 text-xs font-bold block truncate mt-0.5">
                <?= htmlspecialchars($certMeta['certificationSummary'], ENT_QUOTES, 'UTF-8') ?>
              </strong>
            </div>
          </div>

          <!-- Descrição Detalhada -->
          <div class="text-slate-700 leading-relaxed text-sm sm:text-base pt-4 border-t border-slate-100">
            <h2 class="text-lg sm:text-xl font-black text-slate-900 mb-3 flex items-center gap-2">
              <i data-lucide="book-open" class="w-5 h-5 text-[#009639]"></i>
              <span>Visão Geral e Apresentação do Curso</span>
            </h2>
            <p class="mb-4 text-justify"><?= $description ?></p>
            <p class="text-slate-600">
              Oferecido por <strong><?= $provider ?></strong>, este programa possui acesso online sem cobrança de mensalidade. O conteúdo fica disponível na plataforma da instituição para estudo pelo smartphone, tablet ou computador.
            </p>

            <!-- Tabela Semântica de Ficha Técnica -->
            <div class="mt-6 overflow-hidden rounded-2xl border border-slate-200">
              <table class="w-full text-left text-xs border-collapse">
                <thead class="bg-slate-100 text-slate-700 font-black">
                  <tr>
                    <th scope="col" class="py-3 px-4 border-b border-slate-200">Especificação</th>
                    <th scope="col" class="py-3 px-4 border-b border-slate-200">Detalhe e Condições</th>
                  </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-slate-700">
                  <tr class="hover:bg-slate-50/50">
                    <td class="py-2.5 px-4 font-bold text-slate-900">Instituição Ofertante</td>
                    <td class="py-2.5 px-4"><?= $provider ?></td>
                  </tr>
                  <tr class="hover:bg-slate-50/50">
                    <td class="py-2.5 px-4 font-bold text-slate-900">Acesso às Aulas</td>
                    <td class="py-2.5 px-4 text-[#00702a] font-black">R$ 0,00 (Aulas gratuitas)</td>
                  </tr>
                  <tr class="hover:bg-slate-50/50">
                    <td class="py-2.5 px-4 font-bold text-slate-900">Carga Horária Estimada</td>
                    <td class="py-2.5 px-4"><?= $workload ?> horas</td>
                  </tr>
                  <tr class="hover:bg-slate-50/50">
                    <td class="py-2.5 px-4 font-bold text-slate-900">Modalidade de Ensino</td>
                    <td class="py-2.5 px-4">100% Online (EAD Autoinstrucional)</td>
                  </tr>
                  <tr class="hover:bg-slate-50/50">
                    <td class="py-2.5 px-4 font-bold text-slate-900">Certificado</td>
                    <td class="py-2.5 px-4"><?= htmlspecialchars($certMeta['tableCertCell'], ENT_QUOTES, 'UTF-8') ?></td>
                  </tr>
                  <?php if ($verifiedDateBr !== ''): ?>
                  <tr class="hover:bg-slate-50/50">
                    <td class="py-2.5 px-4 font-bold text-slate-900">Verificação</td>
                    <td class="py-2.5 px-4 font-semibold text-[#00702a]">Verificado em <?= htmlspecialchars($verifiedDateBr, ENT_QUOTES, 'UTF-8') ?></td>
                  </tr>
                  <?php endif; ?>
            <?php if ($certStatus === 'free'): ?>
                  <tr class="hover:bg-slate-50/50">
                    <td class="py-2.5 px-4 font-bold text-slate-900">Critério de Aprovação</td>
                    <td class="py-2.5 px-4">Nota mínima <?= $passingScore ?> nas avaliações da plataforma</td>
                  </tr>
                  <?php endif; ?>
                  <tr class="hover:bg-slate-50/50">
                    <td class="py-2.5 px-4 font-bold text-slate-900">Enquadramento</td>
                    <td class="py-2.5 px-4">Cursos Livres — Lei Federal nº 9.394/96 (LDB) e Decreto nº 5.154/04</td>
                  </tr>
                </tbody>
              </table>
            </div>
          </div>

        </div>

        <?php if (!empty($curation)): ?>
        <?php
          $curationHost = '';
          $rawCurationSource = (string)($curation['sourceUrl'] ?? $course['url'] ?? '');
          if ($rawCurationSource !== '') {
              $parsedHost = parse_url($rawCurationSource, PHP_URL_HOST);
              if (is_string($parsedHost) && $parsedHost !== '') {
                  $curationHost = preg_replace('/^www\./i', '', $parsedHost);
              }
          }
          $curationOutcomes = (!empty($curation['practicalOutcomes']) && is_array($curation['practicalOutcomes']))
              ? array_values(array_filter($curation['practicalOutcomes'], static fn($x) => trim((string)$x) !== ''))
              : [];
          $curationRelated = (!empty($curation['relatedReasons']) && is_array($curation['relatedReasons']))
              ? $curation['relatedReasons']
              : [];
        ?>
        <!-- Bloco Editorial Próprio: Curadoria Você Pode Tudo -->
        <section class="bg-white rounded-3xl p-6 sm:p-8 border border-emerald-200/90 shadow-xs space-y-6" aria-label="Curadoria Você Pode Tudo">
          <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 border-b border-slate-100 pb-4">
            <div>
              <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-black uppercase tracking-wider bg-emerald-50 text-[#00702a] border border-emerald-200 mb-1.5">
                <i data-lucide="compass" class="w-3.5 h-3.5 text-[#009639]"></i>
                <span>Curadoria Você Pode Tudo</span>
              </span>
              <h2 class="text-xl sm:text-2xl font-black text-slate-900 leading-tight">
                Análise Editorial &amp; Guia Prático
              </h2>
            </div>
            <?php if ($verifiedDateBr !== ''): ?>
            <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs font-bold bg-slate-50 text-slate-700 border border-slate-200 self-start sm:self-auto">
              <i data-lucide="shield-check" class="w-4 h-4 text-[#009639]"></i>
              <span>Conferido em <?= htmlspecialchars($verifiedDateBr, ENT_QUOTES, 'UTF-8') ?><?= $curationHost !== '' ? ' • fonte: ' . htmlspecialchars($curationHost, ENT_QUOTES, 'UTF-8') : '' ?></span>
            </span>
            <?php endif; ?>
          </div>

          <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-xs sm:text-sm">
            <?php if (!empty($curation['forWhom'])): ?>
            <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200/90 space-y-1.5">
              <h3 class="text-xs font-black uppercase tracking-wider text-[#002776] flex items-center gap-1.5">
                <i data-lucide="users" class="w-4 h-4 text-[#009639]"></i>
                <span>Para quem é</span>
              </h3>
              <p class="text-slate-700 leading-relaxed font-medium"><?= htmlspecialchars((string)$curation['forWhom'], ENT_QUOTES, 'UTF-8') ?></p>
            </div>
            <?php endif; ?>

            <?php if (!empty($curation['prerequisites'])): ?>
            <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200/90 space-y-1.5">
              <h3 class="text-xs font-black uppercase tracking-wider text-[#002776] flex items-center gap-1.5">
                <i data-lucide="list-checks" class="w-4 h-4 text-[#009639]"></i>
                <span>Pré-requisitos</span>
              </h3>
              <p class="text-slate-700 leading-relaxed font-medium"><?= htmlspecialchars((string)$curation['prerequisites'], ENT_QUOTES, 'UTF-8') ?></p>
            </div>
            <?php endif; ?>

            <?php if (!empty($curation['realisticDuration'])): ?>
            <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200/90 space-y-1.5">
              <h3 class="text-xs font-black uppercase tracking-wider text-[#002776] flex items-center gap-1.5">
                <i data-lucide="clock" class="w-4 h-4 text-[#009639]"></i>
                <span>Tempo realista de conclusão</span>
              </h3>
              <p class="text-slate-700 leading-relaxed font-medium"><?= htmlspecialchars((string)$curation['realisticDuration'], ENT_QUOTES, 'UTF-8') ?></p>
            </div>
            <?php endif; ?>

            <?php if (!empty($curation['certificateHowItWorks'])): ?>
            <div class="p-4 rounded-2xl bg-emerald-50/50 border border-emerald-200/90 space-y-1.5">
              <h3 class="text-xs font-black uppercase tracking-wider text-[#00702a] flex items-center gap-1.5">
                <i data-lucide="award" class="w-4 h-4 text-[#009639]"></i>
                <span>Como o certificado funciona</span>
              </h3>
              <p class="text-slate-700 leading-relaxed font-medium"><?= htmlspecialchars((string)$curation['certificateHowItWorks'], ENT_QUOTES, 'UTF-8') ?></p>
            </div>
            <?php endif; ?>
          </div>

          <?php if (!empty($curationOutcomes)): ?>
          <div class="pt-2">
            <h3 class="text-sm sm:text-base font-black text-slate-900 mb-3 flex items-center gap-2">
              <i data-lucide="check-circle-2" class="w-4 h-4 text-[#009639]"></i>
              <span>O que você sai sabendo fazer</span>
            </h3>
            <ul class="grid grid-cols-1 sm:grid-cols-2 gap-2.5 text-xs sm:text-sm">
              <?php foreach ($curationOutcomes as $outItem): ?>
              <li class="flex items-start gap-2.5 p-3 rounded-xl bg-slate-50 border border-slate-200/80 text-slate-800 font-medium">
                <i data-lucide="check" class="w-4 h-4 text-[#009639] flex-shrink-0 mt-0.5"></i>
                <span><?= htmlspecialchars((string)$outItem, ENT_QUOTES, 'UTF-8') ?></span>
              </li>
              <?php endforeach; ?>
            </ul>
          </div>
          <?php endif; ?>

          <?php
            $resolvedRelated = [];
            foreach ($curationRelated as $relItem) {
                $relId = (string)($relItem['courseId'] ?? '');
                $relReason = trim((string)($relItem['reason'] ?? ''));
                if ($relId !== '' && isset($coursesById[$relId]) && $relReason !== '') {
                    $resolvedRelated[] = ['course' => $coursesById[$relId], 'reason' => $relReason];
                }
            }
          ?>
          <?php if (!empty($resolvedRelated)): ?>
          <div class="pt-3 border-t border-slate-100">
            <h3 class="text-sm sm:text-base font-black text-slate-900 mb-3 flex items-center gap-2">
              <i data-lucide="git-branch" class="w-4 h-4 text-[#002776]"></i>
              <span>Cursos relacionados e por quê</span>
            </h3>
            <div class="space-y-2.5">
              <?php foreach ($resolvedRelated as $rr): ?>
              <?php $rc = $rr['course']; ?>
              <a href="/curso/<?= htmlspecialchars((string)$rc['id'], ENT_QUOTES, 'UTF-8') ?>" class="block p-3.5 rounded-2xl bg-slate-50 hover:bg-emerald-50/60 dark:bg-emerald-950/40 border border-slate-200 hover:border-emerald-300 transition-colors">
                <div class="flex flex-wrap items-center justify-between gap-2 mb-1">
                  <strong class="text-xs sm:text-sm font-black text-[#002776]"><?= htmlspecialchars((string)$rc['title'], ENT_QUOTES, 'UTF-8') ?></strong>
                  <span class="text-[11px] font-bold text-slate-500"><?= htmlspecialchars((string)$rc['provider'], ENT_QUOTES, 'UTF-8') ?> • <?= (int)($rc['workloadHours'] ?? 20) ?>h</span>
                </div>
                <p class="text-xs text-slate-600 leading-relaxed"><?= htmlspecialchars($rr['reason'], ENT_QUOTES, 'UTF-8') ?></p>
              </a>
              <?php endforeach; ?>
            </div>
          </div>
          <?php endif; ?>
        </section>
        <?php endif; ?>

        <!-- O Que Você Vai Aprender (Apenas quando houver tópicos reais verificados) -->
        <?php if (!empty($learningOutcomes)): ?>
        <div class="bg-white rounded-3xl p-6 sm:p-8 border border-slate-200/80 shadow-xs">
          <h2 class="text-xl sm:text-2xl font-black text-slate-900 mb-2 flex items-center gap-2">
            <i data-lucide="target" class="w-5 h-5 text-[#009639]"></i>
            <span>O Que Você Vai Aprender na Prática</span>
          </h2>
          <p class="text-xs sm:text-sm text-slate-500 mb-6">Competências e habilidades conferidas para este programa:</p>

          <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
            <?php foreach ($learningOutcomes as $outcome): ?>
              <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200/90 flex items-start gap-3">
                <div class="w-6 h-6 rounded-full bg-emerald-100 text-[#00702a] flex items-center justify-center flex-shrink-0 mt-0.5">
                  <i data-lucide="check" class="w-3.5 h-3.5 font-black"></i>
                </div>
                <span class="text-xs sm:text-sm font-semibold text-slate-800 leading-snug">
                  <?= htmlspecialchars($outcome, ENT_QUOTES, 'UTF-8') ?>
                </span>
              </div>
            <?php endforeach; ?>
          </div>
        </div>
        <?php endif; ?>

        <?php if ($hasVerifiedSyllabus): ?>
        <!-- Ementa Completa e Módulos Estruturados (Apenas quando há ementa real verificada) -->
        <div class="bg-white rounded-3xl p-6 sm:p-8 border border-slate-200/80 shadow-xs">
          <div class="flex items-center justify-between mb-6 gap-3 flex-wrap">
            <div>
              <h2 class="text-xl font-bold text-slate-900 flex items-center gap-2">
                <i data-lucide="layers" class="w-5 h-5 text-[#008031]"></i>
                <span>Ementa do Curso</span>
              </h2>
              <p class="text-xs sm:text-sm text-slate-500 mt-1">Conteúdo programático conferido para esta formação<?php
                if (!empty($d['syllabusSource'])) {
                    $sylHost = parse_url((string)$d['syllabusSource'], PHP_URL_HOST);
                    $sylHostClean = is_string($sylHost) ? preg_replace('/^www\./i', '', $sylHost) : '';
                    if ($sylHostClean !== '') {
                        echo ' — Fonte: ' . htmlspecialchars($sylHostClean, ENT_QUOTES, 'UTF-8');
                        if ($verifiedDateBr !== '') {
                            echo ' • Catalogado em ' . htmlspecialchars($verifiedDateBr, ENT_QUOTES, 'UTF-8');
                        }
                    }
                }
              ?>:</p>
            </div>
            <span class="text-xs font-semibold px-3 py-1 rounded-lg bg-emerald-50 text-[#00702a] border border-emerald-200 tabular-nums">
              <?= count($syllabus) ?> Módulos
            </span>
          </div>

          <div class="space-y-4">
            <?php foreach ($syllabus as $idx => $mod): ?>
              <div class="border border-slate-200 rounded-xl p-4 sm:p-5 bg-slate-50/50">
                <div class="flex items-start gap-3">
                  <div class="w-8 h-8 rounded-lg bg-[#008031] text-white font-semibold text-sm flex items-center justify-center flex-shrink-0 tabular-nums">
                    <?= $mod['number'] ?? ($idx + 1) ?>
                  </div>
                  <div class="flex-1">
                    <h3 class="font-bold text-slate-900 text-sm sm:text-base mb-1.5">
                      <?= htmlspecialchars($mod['title'], ENT_QUOTES, 'UTF-8') ?>
                    </h3>
                    <p class="text-xs sm:text-sm text-slate-600 mb-3.5 leading-relaxed">
                      <?= htmlspecialchars($mod['description'], ENT_QUOTES, 'UTF-8') ?>
                    </p>
                    <?php if (!empty($mod['topics']) && is_array($mod['topics'])): ?>
                      <div class="flex flex-wrap gap-2">
                        <?php foreach ($mod['topics'] as $topic): ?>
                          <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-lg text-xs font-medium bg-white border border-slate-200 text-slate-700 shadow-2xs">
                            <span class="w-1.5 h-1.5 rounded-full bg-[#009639]"></span>
                            <?= htmlspecialchars($topic, ENT_QUOTES, 'UTF-8') ?>
                          </span>
                        <?php endforeach; ?>
                      </div>
                    <?php endif; ?>
                  </div>
                </div>
              </div>
            <?php endforeach; ?>
          </div>
        </div>
        <?php else: ?>
        <!-- Detalhes do Curso (Somente dados factuais disponíveis na base, sem prometer ementa ausente) -->
        <div class="bg-white rounded-xl p-6 sm:p-8 border border-slate-200 shadow-xs">
          <div class="mb-5">
            <h2 class="text-xl font-bold text-slate-900 flex items-center gap-2">
              <i data-lucide="info" class="w-5 h-5 text-[#002776]"></i>
              <span>Detalhes do Curso</span>
            </h2>
            <p class="text-xs sm:text-sm text-slate-500 mt-1">Dados cadastrados na curadoria do portal para esta formação:</p>
          </div>

          <dl class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs sm:text-sm mb-5">
            <div class="p-3.5 rounded-2xl bg-slate-50 border border-slate-200">
              <dt class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Instituição Ofertante</dt>
              <dd class="font-bold text-slate-900 mt-0.5"><?= $provider ?></dd>
            </div>
            <div class="p-3.5 rounded-2xl bg-slate-50 border border-slate-200">
              <dt class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Carga Horária</dt>
              <dd class="font-bold text-slate-900 mt-0.5"><?= $workload ?> horas estimadas</dd>
            </div>
            <div class="p-3.5 rounded-2xl bg-slate-50 border border-slate-200">
              <dt class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Status do Certificado</dt>
              <dd class="font-bold <?= $certMeta['badgeTextClass'] ?> mt-0.5"><?= htmlspecialchars($certMeta['pageBadgeLabel'], ENT_QUOTES, 'UTF-8') ?></dd>
            </div>
            <div class="p-3.5 rounded-2xl bg-slate-50 border border-slate-200">
              <dt class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Nível</dt>
              <dd class="font-bold text-slate-900 mt-0.5"><?= $level ?></dd>
            </div>
            <?php if ($minEducation !== ''): ?>
            <div class="p-3.5 rounded-2xl bg-slate-50 border border-slate-200 sm:col-span-2">
              <dt class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Pré-requisitos informados</dt>
              <dd class="font-semibold text-slate-800 mt-0.5 leading-relaxed"><?= $minEducation ?></dd>
            </div>
            <?php endif; ?>
            <?php if ($targetAudience !== ''): ?>
            <div class="p-3.5 rounded-2xl bg-slate-50 border border-slate-200 sm:col-span-2">
              <dt class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Para quem é</dt>
              <dd class="font-semibold text-slate-800 mt-0.5 leading-relaxed"><?= $targetAudience ?></dd>
            </div>
            <?php endif; ?>
            <?php if ($verifiedDateBr !== ''): ?>
            <div class="p-3.5 rounded-2xl bg-emerald-50/70 border border-emerald-200 sm:col-span-2">
              <dt class="text-[11px] font-bold uppercase tracking-wider text-emerald-900">Conferência na Instituição</dt>
              <dd class="font-bold text-[#00702a] mt-0.5">Link e condições verificados em <?= htmlspecialchars($verifiedDateBr, ENT_QUOTES, 'UTF-8') ?></dd>
            </div>
            <?php endif; ?>
          </dl>

          <div class="rounded-2xl border-2 border-dashed border-blue-200 bg-blue-50/50 p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div class="space-y-1">
              <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[10px] font-bold uppercase tracking-wider bg-blue-100 text-[#002776]">
                <i data-lucide="external-link" class="w-3 h-3" aria-hidden="true"></i>
                Ementa na instituição
              </span>
              <p class="text-xs text-slate-700 leading-relaxed">Os módulos detalhados deste curso ainda não foram catalogados localmente. Consulte o conteúdo programático completo diretamente na página da instituição.</p>
            </div>
            <a href="<?= $courseUrl ?>" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl text-xs font-black bg-[#002776] hover:bg-blue-900 text-white transition-colors shrink-0">
              <span>Consultar ementa (<?= $providerTag ?>)</span>
              <i data-lucide="external-link" class="w-3.5 h-3.5" aria-hidden="true"></i>
            </a>
          </div>
        </div>
        <?php endif; ?>

        <!-- Metodologia e Certificação -->
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
          
          <!-- Metodologia -->
          <div class="bg-white rounded-3xl p-6 border border-slate-200/80 shadow-xs">
            <div class="w-10 h-10 rounded-xl bg-blue-100 text-blue-800 flex items-center justify-center mb-4">
              <i data-lucide="clipboard-check" class="w-5 h-5"></i>
            </div>
            <h3 class="text-base font-black text-slate-900 mb-2">Metodologia & Acesso</h3>
            <ul class="text-xs text-slate-600 space-y-2 leading-relaxed">
              <li class="flex items-start gap-2">
                <i data-lucide="check" class="w-4 h-4 text-[#009639] flex-shrink-0 mt-0.5"></i>
                <span><strong>Autoinstrucional:</strong> estude no seu ritmo pela plataforma de <?= $provider ?>.</span>
              </li>
              <li class="flex items-start gap-2">
                <i data-lucide="check" class="w-4 h-4 text-[#009639] flex-shrink-0 mt-0.5"></i>
                <span><strong>Acesso online:</strong> compatível com celular, tablet ou computador.</span>
              </li>
              <?php if ($verifiedDateBr !== ''): ?>
            <div class="flex items-center gap-2">
              <i data-lucide="shield-check" class="w-4 h-4 text-[#009639] flex-shrink-0"></i>
              <span>Link e condições verificados em <strong><?= htmlspecialchars($verifiedDateBr, ENT_QUOTES, 'UTF-8') ?></strong></span>
            </div>
            <?php endif; ?>
            <?php if ($certStatus === 'free'): ?>
              <li class="flex items-start gap-2">
                <i data-lucide="check" class="w-4 h-4 text-[#009639] flex-shrink-0 mt-0.5"></i>
                <span><strong>Aprovação:</strong> atinja os critérios da plataforma (referência de <strong><?= $passingScore ?></strong>) para emitir o certificado.</span>
              </li>
              <?php elseif ($certStatus === 'paid_optional'): ?>
              <li class="flex items-start gap-2">
                <i data-lucide="info" class="w-4 h-4 text-amber-600 flex-shrink-0 mt-0.5"></i>
                <span><strong>Modo ouvinte gratuito:</strong> você assiste às aulas gratuitamente; atividades avaliativas para certificado exigem opção paga na plataforma.</span>
              </li>
              <?php else: ?>
              <li class="flex items-start gap-2">
                <i data-lucide="info" class="w-4 h-4 text-slate-500 flex-shrink-0 mt-0.5"></i>
                <span><strong>Estudo livre:</strong> curso aberto em modo ouvinte para aprendizado prático, sem exigência de prova para certificação.</span>
              </li>
              <?php endif; ?>
            </ul>
          </div>

          <!-- Condições do Certificado -->
          <div class="bg-white rounded-3xl p-6 border border-slate-200/80 shadow-xs">
            <div class="w-10 h-10 rounded-xl <?= $certStatus === 'free' ? 'bg-emerald-100 text-[#00702a]' : 'bg-amber-100 text-amber-800' ?> flex items-center justify-center mb-4">
              <i data-lucide="<?= $certStatus === 'free' ? 'shield-check' : 'info' ?>" class="w-5 h-5"></i>
            </div>
            <h3 class="text-base font-black text-slate-900 mb-2">Condições do Certificado</h3>
            <?php if ($verifiedDateBr !== ''): ?>
            <div class="flex items-center gap-2">
              <i data-lucide="shield-check" class="w-4 h-4 text-[#009639] flex-shrink-0"></i>
              <span>Link e condições verificados em <strong><?= htmlspecialchars($verifiedDateBr, ENT_QUOTES, 'UTF-8') ?></strong></span>
            </div>
            <?php endif; ?>
            <?php if ($certStatus === 'free'): ?>
            <ul class="text-xs text-slate-600 space-y-2 leading-relaxed">
              <li class="flex items-start gap-2">
                <i data-lucide="check" class="w-4 h-4 text-[#009639] flex-shrink-0 mt-0.5"></i>
                <span><strong>Emissão gratuita:</strong> emitido diretamente por <?= $provider ?> após conclusão, sem custo.</span>
              </li>
              <li class="flex items-start gap-2">
                <i data-lucide="check" class="w-4 h-4 text-[#009639] flex-shrink-0 mt-0.5"></i>
                <span><strong>Horas complementares:</strong> pode ser aceito como horas complementares (cursos livres, Lei nº 9.394/96); confirme previamente com sua instituição de ensino.</span>
              </li>
              <li class="flex items-start gap-2">
                <i data-lucide="check" class="w-4 h-4 text-[#009639] flex-shrink-0 mt-0.5"></i>
                <span><strong>Concursos e seleções:</strong> eventual aceitação depende das regras de cada edital ou recrutador.</span>
              </li>
            </ul>
            <?php elseif ($certStatus === 'paid_optional'): ?>
            <ul class="text-xs text-slate-600 space-y-2 leading-relaxed">
              <li class="flex items-start gap-2">
                <i data-lucide="info" class="w-4 h-4 text-amber-600 flex-shrink-0 mt-0.5"></i>
                <span><strong>Certificado opcional pago:</strong> as aulas são gratuitas no modo ouvinte, mas a emissão de certificado pela plataforma ofertante (<?= $provider ?>) possui taxa opcional.</span>
              </li>
              <li class="flex items-start gap-2">
                <i data-lucide="info" class="w-4 h-4 text-amber-600 flex-shrink-0 mt-0.5"></i>
                <span><strong>Consulta prévia:</strong> se precisar de horas complementares na faculdade, confirme com sua coordenação e verifique o valor vigente diretamente no site da plataforma antes de contratar.</span>
              </li>
            </ul>
            <?php else: ?>
            <ul class="text-xs text-slate-600 space-y-2 leading-relaxed">
              <li class="flex items-start gap-2">
                <i data-lucide="info" class="w-4 h-4 text-slate-500 flex-shrink-0 mt-0.5"></i>
                <span><strong>Sem emissão de certificado:</strong> este curso funciona em modo ouvinte gratuito apenas para estudo, não emitindo certificado nem comprovante para horas complementares.</span>
              </li>
            </ul>
            <?php endif; ?>
          </div>

        </div>

        <!-- Seção de Alavancagem no Currículo (Dicas ATS) -->
        <div class="bg-slate-50 rounded-xl p-6 sm:p-8 border border-slate-200 shadow-xs">
          <div class="flex items-start gap-4 mb-4">
            <div class="w-10 h-10 rounded-lg bg-[#008031] text-white flex items-center justify-center flex-shrink-0">
              <i data-lucide="file-check-2" class="w-5 h-5"></i>
            </div>
            <div>
              <h2 class="text-xl font-bold text-slate-900 leading-tight">Como Destacar Este Curso no seu Currículo</h2>
              <p class="text-xs sm:text-sm text-slate-600 mt-1">Dicas estratégicas para ser aprovado nos softwares de recrutamento (ATS da Gupy, Kenoby e Vagas):</p>
            </div>
          </div>

          <div class="bg-white rounded-xl p-5 border border-slate-200 text-xs sm:text-sm text-slate-700 space-y-4 mb-6">
            <div>
              <span class="text-xs font-semibold text-slate-600 block mb-1.5">Texto pronto para a seção "Cursos e Certificações":</span>
              <div class="p-3 bg-slate-50 rounded-lg border border-dashed border-slate-300 font-mono text-xs text-slate-800 leading-relaxed select-all flex items-center justify-between gap-2">
                <span>• <?= $title ?> — <?= $provider ?> (Carga Horária: <?= $workload ?>h)</span>
                <button id="copy-cv-text-btn" class="px-3 py-1.5 rounded-lg text-xs font-semibold bg-emerald-50 hover:bg-emerald-100 text-[#00702a] border border-emerald-200 transition-colors flex-shrink-0">
                  Copiar
                </button>
              </div>
            </div>

            <!-- Palavras-chave ATS -->
            <?php $cleanAtsKeywords = vptStripOfficialTags(is_array($d['resumeTips']['atsKeywords'] ?? null) ? $d['resumeTips']['atsKeywords'] : []); ?>
            <?php if (!empty($cleanAtsKeywords)): ?>
              <div>
                <span class="text-xs font-semibold text-slate-600 block mb-1.5">Palavras-chave essenciais para incluir no CV:</span>
                <div class="flex flex-wrap gap-2">
                  <?php foreach ($cleanAtsKeywords as $kw): ?>
                    <span class="px-2.5 py-0.5 rounded-md text-xs font-medium bg-slate-50 text-slate-700 border border-slate-200">
                      #<?= htmlspecialchars($kw, ENT_QUOTES, 'UTF-8') ?>
                    </span>
                  <?php endforeach; ?>
                </div>
              </div>
            <?php endif; ?>

            <div class="p-3 bg-amber-50 rounded-lg border border-amber-200 text-xs text-amber-950 leading-relaxed">
              <strong>Dica para entrevista:</strong> <?= htmlspecialchars($d['resumeTips']['interviewTip'] ?? "Enfatize aos recrutadores como a carga horária de {$workload}h pelo {$provider} contribuiu para sua capacidade técnica e postura profissional.", ENT_QUOTES, 'UTF-8') ?>
            </div>
          </div>

          <div class="flex flex-wrap items-center gap-3">
            <a href="/curriculo" class="px-5 py-3 rounded-lg font-semibold text-xs sm:text-sm bg-[#008031] hover:bg-[#006827] text-white transition-colors flex items-center gap-2">
              <i data-lucide="file-text" class="w-4 h-4"></i>
              <span>Criar Currículo Grátis com Este Curso</span>
            </a>
            <a href="/simulador-entrevista" class="px-5 py-3 rounded-lg font-semibold text-xs sm:text-sm bg-white hover:bg-slate-100 text-slate-800 border border-slate-300 transition-colors flex items-center gap-2">
              <i data-lucide="mic" class="w-4 h-4 text-[#002776]"></i>
              <span>Simular Entrevista com Inteligência Artificial</span>
            </a>
          </div>
        </div>

        <!-- Sobre a Instituição Ofertante -->
        <div class="bg-white rounded-xl p-6 sm:p-8 border border-slate-200 shadow-xs">
          <div class="flex items-center gap-2 text-xs font-bold text-emerald-700 uppercase tracking-wider mb-2">
            <i data-lucide="building" class="w-4 h-4"></i>
            <span>Instituição Ofertante</span>
          </div>
          <h2 class="text-xl font-black text-slate-900 mb-3"><?= htmlspecialchars($providerProfile['name'] ?? $provider, ENT_QUOTES, 'UTF-8') ?></h2>
          <p class="text-xs sm:text-sm text-slate-600 leading-relaxed mb-4">
            <?= htmlspecialchars($providerProfile['description'] ?? '', ENT_QUOTES, 'UTF-8') ?>
          </p>
          <div class="inline-flex items-center gap-2 px-3 py-1.5 rounded-xl bg-slate-100 text-slate-700 text-xs font-bold border border-slate-200">
            <i data-lucide="award" class="w-4 h-4 text-[#009639]"></i>
            <span><?= htmlspecialchars($providerProfile['badge'] ?? 'Instituição Ofertante', ENT_QUOTES, 'UTF-8') ?></span>
          </div>
        </div>

        <!-- Curadoria Especializada & Responsabilidade Editorial (E-E-A-T) -->
        <?php
          $isPcdCourse = ($category === 'acessibilidade') || in_array($courseId, ['libras-basico', 'ciee-libras-usp', 'tecnologia-assistiva', 'escolavirtual-libras', 'ciee-diversidade', 'sebrae-atendimento-inclusivo'], true) || (strpos(mb_strtolower($title . ' ' . $description, 'UTF-8'), 'pcd') !== false) || (strpos(mb_strtolower($title . ' ' . $description, 'UTF-8'), 'deficiên') !== false);
          $curatorProfile = $isPcdCourse ? [
            'name' => 'Moises Souza',
            'role' => 'Especialista em Empregabilidade & Inclusão | CEO Já Te Contaram PcD?',
            'badge' => 'Curador Especialista PcD & Acessibilidade',
            'bio' => 'CEO e criador da Já Te Contaram PcD?, palestrante e consultor especializado em diversidade, inclusão e acessibilidade organizacional. Responsável pela curadoria técnica e validação de acessibilidade dos cursos desta categoria.',
            'avatar' => 'https://vocepodetudo.com/assets/moises-souza.jpg',
            'linkedin' => 'https://www.linkedin.com/in/moises-inclus%C3%A3o-16781171/'
          ] : [
            'name' => 'Mateus S. Marrero',
            'role' => 'Fundador & Responsável Editorial',
            'badge' => 'Fundador • Tecnologia & Curadoria Editorial',
            'bio' => 'Profissional de TI e Segurança da Informação, idealizador do Você Pode Tudo. Responsável pela checagem de gratuidade, links das instituições e integridade do catálogo.',
            'avatar' => 'https://vocepodetudo.com/assets/mateus-marrero.jpg',
            'linkedin' => 'https://www.linkedin.com/in/mateus-marrero-68466820/'
          ];
        ?>
        <div class="bg-gradient-to-br from-slate-50 via-emerald-50/20 to-slate-50 dark:from-slate-900 dark:via-emerald-950/20 dark:to-slate-900 rounded-3xl p-6 sm:p-8 border border-slate-200/90 shadow-xs">
          <div class="flex items-center gap-2 text-xs font-bold text-emerald-700 uppercase tracking-wider mb-3">
            <i data-lucide="check-circle" class="w-4 h-4 text-[#009639]"></i>
            <span>Curadoria Independente do Portal</span>
          </div>
          <div class="flex flex-col sm:flex-row items-center sm:items-start gap-4">
            <img src="<?= htmlspecialchars($curatorProfile['avatar'], ENT_QUOTES, 'UTF-8') ?>" 
                 alt="<?= htmlspecialchars($curatorProfile['name'], ENT_QUOTES, 'UTF-8') ?>" 
                 class="w-16 h-16 sm:w-20 sm:h-20 rounded-2xl object-cover border-2 border-emerald-500 shadow-sm flex-shrink-0">
            <div class="space-y-1.5 text-center sm:text-left flex-1">
              <div class="flex flex-wrap items-center justify-center sm:justify-start gap-2">
                <h3 class="text-base font-black text-slate-900"><?= htmlspecialchars($curatorProfile['name'], ENT_QUOTES, 'UTF-8') ?></h3>
                <span class="inline-flex items-center gap-1 text-[10px] font-black uppercase tracking-wider px-2 py-0.5 rounded-full bg-emerald-100 text-[#005e24]">
                  <i data-lucide="badge-check" class="w-3 h-3"></i>
                  <span><?= htmlspecialchars($curatorProfile['badge'], ENT_QUOTES, 'UTF-8') ?></span>
                </span>
              </div>
              <p class="text-xs font-bold text-emerald-800"><?= htmlspecialchars($curatorProfile['role'], ENT_QUOTES, 'UTF-8') ?></p>
              <p class="text-xs text-slate-600 leading-relaxed"><?= htmlspecialchars($curatorProfile['bio'], ENT_QUOTES, 'UTF-8') ?></p>
              <?php if (!empty($curatorProfile['linkedin'])): ?>
                <div class="pt-1">
                  <a href="<?= htmlspecialchars($curatorProfile['linkedin'], ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-1 text-xs text-[#0A66C2] hover:text-[#004182] font-black">
                    <i data-lucide="linkedin" class="w-3.5 h-3.5"></i>
                    <span>Ver Perfil Profissional</span>
                  </a>
                </div>
              <?php endif; ?>
            </div>
          </div>
        </div>

        <!-- Perguntas Frequentes (FAQ) -->
        <?php if (!empty($faqs)): ?>
          <div class="bg-white rounded-3xl p-6 sm:p-8 border border-slate-200/80 shadow-xs">
            <h2 class="text-xl sm:text-2xl font-black text-slate-900 mb-2 flex items-center gap-2">
              <i data-lucide="help-circle" class="w-5 h-5 text-[#009639]"></i>
              <span>Perguntas Frequentes sobre Este Curso</span>
            </h2>
            <p class="text-xs sm:text-sm text-slate-500 mb-6">Tire suas dúvidas antes de iniciar seus estudos:</p>

            <div class="space-y-3.5">
              <?php foreach ($faqs as $fItem): ?>
                <div class="border border-slate-200 rounded-2xl p-4 sm:p-5 bg-slate-50/60">
                  <h3 class="text-sm sm:text-base font-bold text-slate-900 mb-2 flex items-start gap-2">
                    <span class="text-[#009639] font-black">Q:</span>
                    <span><?= htmlspecialchars($fItem['q'], ENT_QUOTES, 'UTF-8') ?></span>
                  </h3>
                  <p class="text-xs sm:text-sm text-slate-600 pl-5 leading-relaxed">
                    <?= htmlspecialchars($fItem['a'], ENT_QUOTES, 'UTF-8') ?>
                  </p>
                </div>
              <?php endforeach; ?>
            </div>
          </div>
        <?php endif; ?>

        <!-- Seção de Compartilhamento Social -->
        <div class="bg-white rounded-3xl p-6 sm:p-8 border border-slate-200/80 shadow-xs">
          <h2 class="text-lg font-black text-slate-900 mb-2">Ajude um amigo ou familiar a se qualificar</h2>
          <p class="text-xs sm:text-sm text-slate-600 mb-4">Compartilhe o link desta página de curso gratuito com quem precisa de oportunidade profissional:</p>
          
          <div class="flex flex-wrap items-center gap-2.5">
            <a href="<?= $whatsappShareUrl ?>" target="_blank" rel="noopener noreferrer" class="px-4 py-2.5 rounded-xl text-xs font-bold bg-[#25D366] hover:bg-emerald-600 text-white shadow-xs transition-colors flex items-center gap-2">
              <svg class="w-4 h-4 fill-current" viewBox="0 0 24 24"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z"/></svg>
              <span>WhatsApp</span>
            </a>
            <a href="<?= $telegramShareUrl ?>" target="_blank" rel="noopener noreferrer" class="px-4 py-2.5 rounded-xl text-xs font-bold bg-[#0088cc] hover:bg-sky-600 text-white shadow-xs transition-colors flex items-center gap-2">
              <i data-lucide="send" class="w-4 h-4"></i>
              <span>Telegram</span>
            </a>
            <button id="copy-course-link-btn" class="px-4 py-2.5 rounded-xl text-xs font-bold bg-slate-100 hover:bg-slate-200 text-slate-800 border border-slate-300 transition-colors flex items-center gap-2">
              <i data-lucide="link" class="w-4 h-4"></i>
              <span>Copiar Link da Página</span>
            </button>
          </div>
        </div>

      </div>

      <!-- Coluna Lateral Direita (Card de Acesso Oficial Fixo) -->
      <div class="lg:col-span-4">
        
        <!-- Card Fixo de Inscrição Oficial (O LINK ESTÁ DENTRO DA PÁGINA!) -->
        <div class="sticky top-24 z-20 bg-white rounded-xl p-6 border border-slate-200 shadow-xs">
          
          <div class="mb-4">
            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md text-xs font-semibold bg-emerald-50 text-[#00702a] border border-emerald-200 mb-2">
              <span class="w-2 h-2 rounded-full bg-[#008031]"></span>
              Inscrições abertas
            </span>
            <div class="flex items-baseline gap-2">
              <span class="text-2xl font-bold text-[#008031]">
                <?= htmlspecialchars($certMeta['sidebarHeadline'], ENT_QUOTES, 'UTF-8') ?>
              </span>
            </div>
            <p class="text-xs text-slate-600 font-medium mt-1">
              <?= htmlspecialchars($certMeta['sidebarDesc'], ENT_QUOTES, 'UTF-8') ?>
            </p>
          </div>

          <!-- BOTÃO DE ACESSO AO SITE DA INSTITUIÇÃO -->
          <a 
            href="<?= $courseUrl ?>" 
            target="_blank" 
            rel="noopener noreferrer" 
            data-track-event="course_outbound_click"
            data-track-label="<?= htmlspecialchars((string)$course['id'], ENT_QUOTES, 'UTF-8') ?>"
            class="touch-target w-full py-3.5 px-5 rounded-lg font-semibold text-sm text-center bg-[#008031] hover:bg-[#006827] text-white transition-colors flex items-center justify-center gap-2 mb-3 cursor-pointer"
          >
            <span><?= $isGenericInstitutionHome ? ('Página da instituição (' . $providerTag . ')') : 'Acessar no site da instituição' ?></span>
            <i data-lucide="external-link" class="w-4 h-4"></i>
          </a>

          <!-- Instruções de Acesso -->
          <div class="bg-slate-50 rounded-xl p-3 border border-slate-200 text-[11px] text-slate-600 mb-5 space-y-1">
            <p class="font-bold text-slate-800">Passo a Passo para Iniciar:</p>
            <?php if ($isGenericInstitutionHome): ?>
            <p>1. Clique no botão acima para abrir a página da instituição;</p>
            <p>2. Faça seu cadastro/login gratuito em <strong><?= $provider ?></strong> e busque este curso no catálogo da plataforma;</p>
            <p>3. Inicie suas aulas pelo celular ou computador.</p>
            <?php else: ?>
            <p>1. Clique no botão acima para abrir o site da instituição;</p>
            <p>2. Crie ou acesse seu cadastro gratuito em <strong><?= $provider ?></strong>;</p>
            <p>3. Inicie suas aulas pelo celular ou computador.</p>
            <?php endif; ?>
          </div>

          <!-- Itens Inclusos -->
          <div class="space-y-2.5 pt-4 border-t border-slate-100 text-xs text-slate-700">
            <div class="flex items-center gap-2">
              <i data-lucide="check-circle-2" class="w-4 h-4 text-[#009639] flex-shrink-0"></i>
              <span>Aulas 100% online em qualquer horário</span>
            </div>
            <div class="flex items-center gap-2">
              <i data-lucide="check-circle-2" class="w-4 h-4 text-[#009639] flex-shrink-0"></i>
              <span><?= $certStatus === 'free' ? 'Sem mensalidade ou taxa de matrícula' : 'Acesso gratuito às aulas, sem mensalidade' ?></span>
            </div>
            <div class="flex items-center gap-2">
              <i data-lucide="check-circle-2" class="w-4 h-4 text-[#009639] flex-shrink-0"></i>
              <span>Carga horária estimada: <?= $workload ?>h</span>
            </div>
            <?php if ($verifiedDateBr !== ''): ?>
            <div class="flex items-center gap-2">
              <i data-lucide="shield-check" class="w-4 h-4 text-[#009639] flex-shrink-0"></i>
              <span>Link e condições verificados em <strong><?= htmlspecialchars($verifiedDateBr, ENT_QUOTES, 'UTF-8') ?></strong></span>
            </div>
            <?php endif; ?>
            <?php if ($certStatus === 'free'): ?>
            <div class="flex items-center gap-2">
              <i data-lucide="check-circle-2" class="w-4 h-4 text-[#009639] flex-shrink-0"></i>
              <span>Pode contar para horas complementares (confirme com sua faculdade)</span>
            </div>
            <?php elseif ($certStatus === 'paid_optional'): ?>
            <div class="flex items-center gap-2">
              <i data-lucide="info" class="w-4 h-4 text-amber-600 flex-shrink-0"></i>
              <span>Certificado opcional pago diretamente na plataforma</span>
            </div>
            <?php else: ?>
            <div class="flex items-center gap-2">
              <i data-lucide="info" class="w-4 h-4 text-slate-500 flex-shrink-0"></i>
              <span>Modo ouvinte livre (sem emissão de certificado)</span>
            </div>
            <?php endif; ?>
          </div>
        </div>

      </div>

    </div>

    <!-- Cursos Relacionados da Mesma Categoria em Grade de Destaque -->
    <?php if (!empty($relatedCourses)): ?>
      <section class="mt-12 pt-10 border-t border-slate-200" aria-label="Cursos Relacionados Recomendados">
        <div class="flex items-center justify-between gap-4 mb-6 flex-wrap">
          <div>
            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-black uppercase tracking-wider bg-emerald-50 text-[#00702a] border border-emerald-200 mb-1.5">
              <i data-lucide="sparkles" class="w-3.5 h-3.5 text-[#009639]"></i>
              Outras Oportunidades no Catálogo
            </span>
            <h2 class="text-xl sm:text-2xl font-black text-slate-900">
              Cursos Relacionados Recomendados
            </h2>
          </div>
          <a href="/#catalog-view" class="text-xs sm:text-sm font-bold text-emerald-700 hover:text-emerald-800 flex items-center gap-1">
            <span>Ver todo o catálogo</span>
            <i data-lucide="arrow-right" class="w-4 h-4"></i>
          </a>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
          <?php foreach ($relatedCourses as $rc): 
            $rcTitle = htmlspecialchars((string)$rc['title'], ENT_QUOTES, 'UTF-8');
            $rcProvider = htmlspecialchars((string)$rc['provider'], ENT_QUOTES, 'UTF-8');
            $rcImg = htmlspecialchars((string)($rc['imageUrl'] ?? $defaultImage), ENT_QUOTES, 'UTF-8');
            $rcUrl = '/curso/' . htmlspecialchars((string)$rc['id'], ENT_QUOTES, 'UTF-8');
            $rcHours = (int)($rc['workloadHours'] ?? 20);
            $rcCertMeta = vptGetCourseCertMeta($rc);
          ?>
            <article class="bg-white rounded-2xl border border-slate-200 hover:border-[#009639] p-4 transition-[colors,box-shadow] hover:shadow-lg flex flex-col justify-between group">
              <div>
                <a href="<?= $rcUrl ?>" class="block relative w-full aspect-video rounded-xl overflow-hidden bg-slate-100 mb-3 border border-slate-200">
                  <img src="<?= $rcImg ?>" alt="<?= $rcTitle ?>" loading="lazy" decoding="async" class="w-full h-full object-cover group-hover:scale-105 transition-transform" onerror="this.onerror=null;this.src='https://images.unsplash.com/photo-1516321318423-f06f85e504b3?auto=format&fit=crop&w=400&q=80';">
                  <div class="absolute top-2 left-2">
                    <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-black bg-white/95 text-slate-800 border border-slate-200 shadow-xs">
                      <?= $rcProvider ?>
                    </span>
                  </div>
                  <div class="absolute bottom-2 right-2">
                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded text-[10px] font-bold bg-slate-900/80 text-white backdrop-blur-xs">
                      <i data-lucide="clock" class="w-3 h-3 text-emerald-400"></i> <?= $rcHours ?>h
                    </span>
                  </div>
                </a>
                <h3 class="font-bold text-sm text-slate-900 group-hover:text-[#009639] transition-colors line-clamp-2 leading-snug mb-2">
                  <a href="<?= $rcUrl ?>">
                    <?= $rcTitle ?>
                  </a>
                </h3>
              </div>
              <div class="pt-3 border-t border-slate-100 flex items-center justify-between gap-2 mt-2">
                <span class="text-xs font-black <?= $rcCertMeta['badgeTextClass'] ?>"><?= htmlspecialchars($rcCertMeta['cardCostLabel'], ENT_QUOTES, 'UTF-8') ?></span>
                <a href="<?= $rcUrl ?>" class="inline-flex items-center gap-1 text-xs font-black text-emerald-700 hover:text-emerald-900">
                  <span>Ver Curso</span>
                  <i data-lucide="arrow-right" class="w-3.5 h-3.5"></i>
                </a>
              </div>
            </article>
          <?php endforeach; ?>
        </div>
      </section>
    <?php endif; ?>

    </div>

  </main>

  <!-- Sticky Bottom Bar Especial para Dispositivos Móveis (O LINK ESTÁ DENTRO DA PÁGINA!) -->
  <div class="lg:hidden sticky bottom-0 z-40 bg-white border-t border-slate-200 p-3 shadow-xs flex items-center justify-between gap-3">
    <div class="min-w-0 flex-1">
      <span class="text-xs font-medium text-slate-500 block">Curso de <?= $providerTag ?></span>
      <strong class="text-xs font-bold text-slate-900 truncate block"><?= $title ?></strong>
    </div>
    <a 
      href="<?= $courseUrl ?>" 
      target="_blank" 
      rel="noopener noreferrer" 
      data-track-event="course_outbound_click"
      data-track-label="<?= htmlspecialchars((string)$course['id'], ENT_QUOTES, 'UTF-8') ?>"
      class="touch-target px-4 py-3 rounded-lg font-semibold text-xs bg-[#008031] hover:bg-[#006827] text-white flex items-center justify-center gap-1.5 flex-shrink-0 transition-colors"
    >
      <span><?= $isGenericInstitutionHome ? 'Página da instituição' : 'Acessar Curso' ?></span>
      <i data-lucide="external-link" class="w-3.5 h-3.5"></i>
    </a>
  </div>

  <?php include __DIR__ . '/includes/footer-publico.php'; ?>
  <script defer src="/src/shared-shell.js?v=5.63.0"></script>

  <!-- Script de Inicialização dos Ícones e Interações -->
  <script type="application/json" id="vpt-course-boot"><?= json_encode([
    'resumeText' => "• {$course['title']} — {$course['provider']} (Carga Horária: {$workload}h)",
    'courseId' => (string)($course['id'] ?? ''),
    'courseTitle' => (string)($course['title'] ?? ''),
    'courseProvider' => (string)($course['provider'] ?? ''),
    'courseCategory' => (string)($course['categoryName'] ?? $course['category'] ?? 'Geral'),
    'courseUrl' => (string)$courseUrl
  ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) ?></script>
  <script>
    document.addEventListener('DOMContentLoaded', function() {
      if (window.lucide) window.lucide.createIcons();

      // Botão de Copiar Link da Página
      var copyBtn = document.getElementById('copy-course-link-btn');
      if (copyBtn) {
        copyBtn.addEventListener('click', function() {
          var url = window.location.href;
          if (navigator.clipboard && navigator.clipboard.writeText) {
            navigator.clipboard.writeText(url).then(function() {
              copyBtn.innerHTML = '<i data-lucide="check" class="w-4 h-4 text-emerald-600"></i><span>Copiado!</span>';
              if (window.lucide) window.lucide.createIcons({ root: copyBtn });
              setTimeout(function() {
                copyBtn.innerHTML = '<i data-lucide="link" class="w-4 h-4"></i><span>Copiar Link da Página</span>';
                if (window.lucide) window.lucide.createIcons({ root: copyBtn });
              }, 2500);
            });
          }
        });
      }

      // Botão de Copiar Texto para Currículo
      var copyCvBtn = document.getElementById('copy-cv-text-btn');
      if (copyCvBtn) {
        copyCvBtn.addEventListener('click', function() {
          var bootEl = document.getElementById('vpt-course-boot');
          var bootData = bootEl ? JSON.parse(bootEl.textContent || '{}') : {};
          var textToCopy = bootData.resumeText || '';
          if (navigator.clipboard && navigator.clipboard.writeText) {
            navigator.clipboard.writeText(textToCopy).then(function() {
              copyCvBtn.textContent = 'Copiado!';
              copyCvBtn.classList.add('bg-emerald-200', 'text-emerald-900');
              setTimeout(function() {
                copyCvBtn.textContent = 'Copiar';
                copyCvBtn.classList.remove('bg-emerald-200', 'text-emerald-900');
              }, 2000);
            });
          }
        });
      }

      // Telemetria de Origem do Tráfego & Rastreamento de Cliques para a Administração
      function getOriginPayload() {
        try {
          var saved = sessionStorage.getItem('vpt_origin_data');
          if (saved) {
            var parsed = JSON.parse(saved);
            if (parsed && parsed.traffic_source) return parsed;
          }
        } catch (e) {}

        var utmSource = '';
        var utmCampaign = '';
        try {
          var urlParams = new URLSearchParams(window.location.search);
          utmSource = (urlParams.get('utm_source') || '').trim();
          utmCampaign = (urlParams.get('utm_campaign') || '').trim();
        } catch (e) {}

        var rawRef = (document.referrer || '').trim();
        var refHost = '';
        if (rawRef) {
          try {
            refHost = new URL(rawRef).hostname.replace(/^www\./i, '').toLowerCase();
          } catch (e) {}
        }
        var isInternal = refHost && (refHost.indexOf('vocepodetudo.com') !== -1 || refHost === window.location.hostname);
        var effectiveRef = isInternal ? '' : rawRef;

        var trafficSource = 'Acesso Direto';
        if (utmSource) {
          var u = utmSource.toLowerCase();
          if (u.indexOf('whatsapp') !== -1 || u === 'wa') trafficSource = 'WhatsApp';
          else if (u.indexOf('instagram') !== -1 || u === 'ig') trafficSource = 'Instagram';
          else if (u.indexOf('facebook') !== -1 || u === 'fb') trafficSource = 'Facebook';
          else if (u.indexOf('tiktok') !== -1) trafficSource = 'TikTok';
          else if (u.indexOf('google') !== -1) trafficSource = 'Google Ads / Busca';
          else if (u.indexOf('youtube') !== -1 || u === 'yt') trafficSource = 'YouTube';
          else if (u.indexOf('linkedin') !== -1) trafficSource = 'LinkedIn';
          else trafficSource = 'UTM: ' + utmSource;
        } else if (refHost && !isInternal) {
          if (refHost.indexOf('google.') !== -1) trafficSource = 'Google Orgânico';
          else if (refHost.indexOf('bing.com') !== -1 || refHost.indexOf('yahoo.') !== -1 || refHost.indexOf('duckduckgo.com') !== -1) trafficSource = 'Outros Buscadores (Bing/Yahoo)';
          else if (refHost.indexOf('chatgpt.com') !== -1 || refHost.indexOf('openai.com') !== -1 || refHost.indexOf('perplexity.ai') !== -1 || refHost.indexOf('claude.ai') !== -1 || refHost.indexOf('gemini.google.com') !== -1) trafficSource = 'Buscadores IA (ChatGPT/Perplexity/Gemini)';
          else if (refHost.indexOf('instagram.com') !== -1) trafficSource = 'Instagram';
          else if (refHost.indexOf('facebook.com') !== -1 || refHost.indexOf('fb.com') !== -1) trafficSource = 'Facebook';
          else if (refHost.indexOf('whatsapp.com') !== -1 || refHost.indexOf('wa.me') !== -1) trafficSource = 'WhatsApp';
          else if (refHost.indexOf('tiktok.com') !== -1) trafficSource = 'TikTok';
          else if (refHost.indexOf('youtube.com') !== -1 || refHost.indexOf('youtu.be') !== -1) trafficSource = 'YouTube';
          else if (refHost.indexOf('linkedin.com') !== -1 || refHost.indexOf('lnkd.in') !== -1) trafficSource = 'LinkedIn';
          else if (refHost.indexOf('t.co') !== -1 || refHost.indexOf('twitter.com') !== -1 || refHost.indexOf('x.com') !== -1) trafficSource = 'X (Twitter)';
          else trafficSource = 'Referência: ' + refHost;
        }

        var ua = navigator.userAgent || '';
        var device = 'Computador (Desktop)';
        if (/(ipad|tablet|playbook|silk)|(android(?!.*mobi))/i.test(ua)) device = 'Tablet';
        else if (/Mobile|Android|iPhone|iPod|BlackBerry|IEMobile|Opera Mini/i.test(ua)) device = 'Celular (Mobile)';

        var obj = {
          traffic_source: trafficSource,
          referrer: effectiveRef,
          utm_source: utmSource,
          utm_campaign: utmCampaign,
          device: device
        };
        try { sessionStorage.setItem('vpt_origin_data', JSON.stringify(obj)); } catch (e) {}
        return obj;
      }

      function sendCourseBeacon(eventType, clickPage) {
        var bootEl = document.getElementById('vpt-course-boot');
        var bootData = bootEl ? JSON.parse(bootEl.textContent || '{}') : {};
        var origin = getOriginPayload();
        var params = new URLSearchParams({
          action: 'track',
          event: eventType,
          course_id: bootData.courseId || '',
          course_title: bootData.courseTitle || '',
          course_provider: bootData.courseProvider || '',
          course_category: bootData.courseCategory || 'Geral',
          traffic_source: origin.traffic_source || '',
          referrer: origin.referrer || '',
          utm_source: origin.utm_source || '',
          utm_campaign: origin.utm_campaign || '',
          device: origin.device || '',
          click_page: clickPage || 'Página do Curso'
        });
        var url = '/api/analytics.php?' + params.toString();
        if (navigator.sendBeacon) {
          navigator.sendBeacon(url);
        } else {
          fetch(url, { method: 'GET', keepalive: true }).catch(function() {});
        }
      }

      // Registrar visualização da página individual do curso
      sendCourseBeacon('pageview_course', 'Página Interna do Curso');

      // Registrar clique nos botões oficiais de inscrição
      var bootDataMain = (function(){ try { return JSON.parse(document.getElementById('vpt-course-boot')?.textContent || '{}'); } catch (e) { return {}; } })();
      var officialBtns = bootDataMain.courseUrl ? document.querySelectorAll('a[href="' + bootDataMain.courseUrl.replace(/"/g, '\\"') + '"]') : [];
      officialBtns.forEach(function(btn) {
        btn.addEventListener('click', function() {
          sendCourseBeacon('course_click', 'Página do Curso (Botão Oficial)');
        });
      });
    });
  </script>
  <!-- VLibras Widget Oficial (Componente Único) -->
  <script defer src="/src/vlibras.js?v=5.63.0"></script>
</body>
</html>
