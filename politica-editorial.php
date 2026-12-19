<?php
declare(strict_types=1);
require_once __DIR__ . '/api/config.php';
require_once __DIR__ . '/api/author_profiles.php';
$pdo = function_exists('tryGetDBConnection') ? tryGetDBConnection() : null;
$additionalTeam = vptGetPublicEditorialTeam($pdo);
?>
<!DOCTYPE html>
<html lang="pt-BR" class="scroll-smooth">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  
  <!-- SEO & Metadados E-E-A-T -->
  <title>Diretrizes Editoriais & Equipe de Especialistas — Você Pode Tudo</title>
  <meta name="description" content="Conheça nossos padrões editoriais rigorosos, metodologia de checagem de cursos gratuitos e a equipe de especialistas responsáveis pelo portal Você Pode Tudo.">
  <meta name="keywords" content="política editorial você pode tudo, curadoria cursos gratuitos, equipe editorial, e-e-a-t, checagem de vagas, diretrizes educacionais">
  <meta name="robots" content="index, follow">
  <link rel="canonical" href="https://vocepodetudo.com/politica-editorial">

  <!-- Open Graph -->
  <meta property="og:type" content="website">
  <meta property="og:url" content="https://vocepodetudo.com/politica-editorial">
  <meta property="og:title" content="Diretrizes Editoriais & Equipe de Especialistas — Você Pode Tudo">
  <meta property="og:description" content="Transparência, rigor metodológico e compromisso inegociável com a educação profissional gratuita no Brasil.">
  <meta property="og:image" content="https://vocepodetudo.com/assets/og-banner.jpg">
  <meta property="og:image:secure_url" content="https://vocepodetudo.com/assets/og-banner.jpg">
  <meta property="og:image:width" content="1200">
  <meta property="og:image:height" content="630">
  <meta property="og:image:type" content="image/jpeg">

  <!-- Favicon & PWA -->
  <link rel="icon" type="image/png" sizes="32x32" href="/assets/logo-icon.png">
  <link rel="manifest" href="./manifest.json">
  <meta name="theme-color" content="#009639">

  <!-- Tailwind CSS Pré-compilado (Performance Máxima) -->
  <link rel="stylesheet" href="/src/tailwind.css?v=5.42.0">

  <!-- Lucide Icons -->
  <script defer src="https://unpkg.com/lucide@0.344.0/dist/umd/lucide.min.js" integrity="sha384-tTkFttkBclaU1cloKwOi9xk3pbao3VZxTjLNBt8iFABWDBQibbAbWpVmO28zMuxq" crossorigin="anonymous" referrerpolicy="no-referrer"></script>
  <link rel="stylesheet" href="/src/style.css?v=5.42.0">
  <meta name="twitter:card" content="summary_large_image">
  <meta name="twitter:title" content="Diretrizes Editoriais & Equipe de Especialistas — Você Pode Tudo">
  <meta name="twitter:image" content="https://vocepodetudo.com/assets/og-banner.jpg">
  <!-- Dados Estruturados Schema.org -->
  <script type="application/ld+json">
{
  "@context": "https://schema.org",
  "@type": "WebPage",
  "name": "Diretrizes Editoriais & Equipe de Especialistas — Você Pode Tudo",
  "description": "Conheça nossos padrões editoriais rigorosos, metodologia de checagem de cursos gratuitos e a equipe de especialistas responsáveis pelo portal Você Pode Tudo.",
  "url": "https://vocepodetudo.com/politica-editorial",
  "inLanguage": "pt-BR",
  "isPartOf": {
    "@type": "WebSite",
    "name": "Você Pode Tudo",
    "url": "https://vocepodetudo.com/"
  }
}
  </script>
  <!-- Fonte Oficial Plus Jakarta Sans -->
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" media="print" onload="this.media='all'">
  <noscript><link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap"></noscript>
</head>
<body class="bg-slate-50 text-slate-800 antialiased min-h-screen flex flex-col font-sans transition-colors duration-200">

  <!-- Topo -->
  <aside class="bg-gradient-to-r from-[#005e24] via-[#008031] to-[#005e24] text-white border-b-2 border-[#ffcc29] text-xs py-1.5 px-3 select-none relative z-30">
    <div class="max-w-7xl mx-auto flex items-center justify-between gap-2 flex-wrap">
      <div class="flex items-center gap-2">
        <a href="/" class="inline-flex items-center gap-1 text-white hover:text-[#ffdf00] font-black transition-colors" title="Voltar ao portal principal">
          <i data-lucide="arrow-left" class="w-3.5 h-3.5"></i>
          <span>Voltar ao Portal</span>
        </a>
        <span class="text-white/40">•</span>
        <span class="font-bold flex items-center gap-1 text-[#ffdf00]">
          <i data-lucide="shield-check" class="w-3.5 h-3.5"></i>
          <span>Padrões Editoriais & E-E-A-T</span>
        </span>
      </div>
      <div class="flex items-center gap-3 font-semibold text-[11px]">
        <a href="sobre" class="text-emerald-100 hover:text-white transition-colors">Quem Somos</a>
        <span class="text-white/40">•</span>
        <a href="politica-privacidade" class="text-emerald-100 hover:text-white transition-colors">Privacidade</a>
        <span class="text-white/40">•</span>
        <a href="termos-de-uso" class="text-emerald-100 hover:text-white transition-colors">Termos de Uso</a>
      </div>
    </div>
  </aside>

  <!-- Header -->
    <!-- Cabeçalho Principal Padronizado -->
  <header class="sticky top-0 z-40 bg-white/95 dark:bg-slate-900/95 backdrop-blur-md border-b border-slate-200/80 dark:border-slate-800 shadow-2xs w-full max-w-full">
    <div class="max-w-7xl mx-auto px-3 sm:px-5 h-16 flex items-center justify-between gap-3 w-full min-w-0">

      <!-- Lado Esquerdo: Marca / Logo -->
      <a href="/" class="flex items-center gap-2 group flex-shrink-0" aria-label="Você Pode Tudo — Página Inicial">
        <img
          src="/assets/logo-icon.png"
          alt="Logo Você Pode Tudo"
          width="36"
          height="36"
          fetchpriority="high"
          decoding="async"
          class="h-8 sm:h-9 w-auto object-contain drop-shadow-xs group-hover:scale-105 transition-transform flex-shrink-0"
        >
        <div>
          <span class="text-base sm:text-lg font-bold tracking-tight text-[#002776] dark:text-white flex items-center gap-1 leading-tight">
            Você<span class="text-[#008031] dark:text-emerald-400">Pode</span><span class="text-[#b45309] dark:text-amber-400">Tudo</span>
          </span>
          <span class="hidden sm:block text-xs text-slate-500 dark:text-slate-400 font-medium leading-tight">
            Política Editorial
          </span>
        </div>
      </a>

      <!-- Navegação Principal Enxuta -->
      <nav class="hidden lg:flex items-center gap-1 flex-shrink-0" aria-label="Navegação Principal">
        <a href="/" class="inline-flex items-center px-3 py-1.5 rounded-lg text-xs font-bold text-slate-700 dark:text-slate-200 hover:text-[#009639] hover:bg-slate-100 dark:hover:bg-slate-800 transition-all whitespace-nowrap"><span>Cursos</span></a>
        <a href="/blog" class="inline-flex items-center px-3 py-1.5 rounded-lg text-xs font-bold text-slate-700 dark:text-slate-200 hover:text-[#009639] hover:bg-slate-100 dark:hover:bg-slate-800 transition-all whitespace-nowrap"><span>Blog</span></a>
        <a href="/curriculo" class="inline-flex items-center px-3 py-1.5 rounded-lg text-xs font-bold text-slate-700 dark:text-slate-200 hover:text-[#009639] hover:bg-slate-100 dark:hover:bg-slate-800 transition-all whitespace-nowrap"><span>Currículo</span></a>
        <a href="/vagas" class="inline-flex items-center px-3 py-1.5 rounded-lg text-xs font-bold text-slate-700 dark:text-slate-200 hover:text-[#009639] hover:bg-slate-100 dark:hover:bg-slate-800 transition-all whitespace-nowrap"><span>Vagas</span></a>

        <!-- Menu Secundário Recolhido -->
        <div class="nav-cascata">
          <button
            type="button"
            id="nav-dropdown-cursos-btn"
            class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg text-xs font-bold text-slate-600 dark:text-slate-300 hover:text-[#002776] dark:hover:text-white hover:bg-slate-100 dark:hover:bg-slate-800 transition-all cursor-pointer whitespace-nowrap"
            aria-expanded="false"
            aria-haspopup="true"
          >
            <span>Mais</span>
            <i data-lucide="chevron-down" class="w-3.5 h-3.5 text-slate-400 nav-cascata-arrow transition-transform"></i>
          </button>
          <div class="nav-cascata-menu w-64">
            <div class="bg-white dark:bg-slate-900 rounded-xl shadow-xl border border-slate-200 dark:border-slate-700 p-1.5 space-y-0.5 text-xs">
              <a href="/teste-vocacional" class="w-full text-left px-3 py-2 rounded-lg font-bold text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-800 hover:text-[#002776] flex items-center gap-2">
                <i data-lucide="target" class="w-3.5 h-3.5 text-[#009639]"></i>
                <span>Teste Vocacional</span>
              </a>
              <a href="/simulador-entrevista" class="w-full text-left px-3 py-2 rounded-lg font-bold text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-800 hover:text-[#002776] flex items-center gap-2">
                <i data-lucide="mic" class="w-3.5 h-3.5 text-blue-600"></i>
                <span>Simulador de Entrevista</span>
              </a>
              <a href="/calculadora-trabalhista" class="w-full text-left px-3 py-2 rounded-lg font-bold text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-800 hover:text-[#002776] flex items-center gap-2">
                <i data-lucide="calculator" class="w-3.5 h-3.5 text-slate-600 dark:text-slate-300"></i>
                <span>Calculadoras Trabalhistas</span>
              </a>
              <a href="/central-academica" class="w-full text-left px-3 py-2 rounded-lg font-bold text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-800 hover:text-[#002776] flex items-center gap-2">
                <i data-lucide="graduation-cap" class="w-3.5 h-3.5 text-[#002776] dark:text-blue-400"></i>
                <span>Central Acadêmica (ABNT &amp; Lattes)</span>
              </a>
              <a href="/downloads" class="w-full text-left px-3 py-2 rounded-lg font-bold text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-800 hover:text-[#002776] flex items-center gap-2">
                <i data-lucide="download" class="w-3.5 h-3.5 text-[#009639]"></i>
                <span>Downloads Gratuitos</span>
              </a>
              <a href="/ja-te-contaram-pcd" class="w-full text-left px-3 py-2 rounded-lg font-bold text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-800 hover:text-sky-700 flex items-center gap-2">
                <i data-lucide="handshake" class="w-3.5 h-3.5 text-sky-600"></i>
                <span>Já Te Contaram PcD?</span>
              </a>
            </div>
          </div>
        </div>
      </nav>

      <!-- Lado Direito Enxuto -->
      <div class="flex items-center gap-2 flex-shrink-0">
        <!-- Botão Modo Claro / Escuro -->
        <button
          type="button"
          id="btn-dark-mode-toggle"
          class="inline-flex items-center justify-center gap-1.5 w-10 h-10 rounded-lg text-xs font-bold text-slate-700 hover:text-amber-600 bg-slate-100 hover:bg-slate-200 border border-slate-200 dark:bg-slate-800 dark:text-amber-300 dark:border-slate-700 dark:hover:bg-slate-700 transition-all cursor-pointer shadow-2xs flex-shrink-0 whitespace-nowrap"
          title="Alternar Modo Claro / Escuro"
          aria-label="Alternar Modo Claro ou Escuro"
        >
          <i data-lucide="moon" id="dark-mode-icon" class="w-3.5 h-3.5 text-slate-700 dark:text-amber-300 flex-shrink-0"></i>
          <span id="dark-mode-label" class="sr-only">Escuro</span>
        </button>

        <a
          href="/"
          class="hidden sm:inline-flex items-center gap-1.5 px-3 h-10 rounded-lg text-xs font-bold text-white bg-[#009639] hover:bg-[#007a2f] transition-all shadow-2xs whitespace-nowrap"
        >
          <span>Explorar Cursos</span>
        </a>

        <!-- Botão Menu Mobile (Hambúrguer Compacto) -->
        <button
          id="mobile-nav-toggle-btn"
          type="button"
          class="lg:hidden inline-flex items-center justify-center w-10 h-10 rounded-lg text-slate-700 dark:text-slate-200 hover:text-[#009639] hover:bg-slate-100 dark:hover:bg-slate-800 border border-slate-200 dark:border-slate-700 transition-colors cursor-pointer"
          aria-label="Abrir Menu Principal"
          aria-expanded="false"
          aria-controls="mobile-nav-drawer"
        >
          <i data-lucide="menu" class="w-4 h-4"></i>
        </button>
      </div>

    </div>

    <!-- Menu Gaveta Mobile com Accordions Recolhíveis -->
    <div id="mobile-nav-drawer" class="hidden lg:hidden border-t border-slate-200 dark:border-slate-800 bg-white/95 dark:bg-slate-900/95 backdrop-blur-md px-3 py-2.5 shadow-lg animate-fade-in">
      <div class="space-y-1.5">

        <a
          href="/ja-te-contaram-pcd"
          class="w-full flex items-center justify-between p-3 rounded-lg bg-[#002776] hover:bg-[#001a4e] text-white font-semibold text-xs transition-colors cursor-pointer mb-2"
        >
          <div class="flex items-center gap-2">
            <i data-lucide="handshake" class="w-4 h-4 text-[#ffcc29]"></i>
            <span>Já Te Contaram PcD?</span>
          </div>
          <span class="text-xs font-medium bg-white/15 text-white px-2 py-0.5 rounded-md">Parceiro</span>
        </a>

        <a
          href="https://chat.whatsapp.com/FN9jb73jdKs1UYq0BbIC3j"
          target="_blank"
          rel="noopener noreferrer"
          class="w-full flex items-center justify-between p-3 rounded-lg bg-[#008031] hover:bg-[#006827] text-white font-semibold text-xs transition-colors cursor-pointer mb-2"
          title="Entrar no Grupo do WhatsApp"
        >
          <div class="flex items-center gap-2">
            <svg class="w-4 h-4 fill-current text-white flex-shrink-0" viewBox="0 0 24 24" aria-hidden="true"><path d="M.057 24l1.687-6.163c-1.041-1.804-1.588-3.849-1.587-5.946.003-6.556 5.338-11.891 11.893-11.891 3.181.001 6.167 1.24 8.413 3.488 2.245 2.248 3.481 5.236 3.48 8.414-.003 6.557-5.338 11.892-11.893 11.892-1.99-.001-3.951-.5-5.688-1.448l-6.305 1.654zm6.597-3.807c1.676.995 3.276 1.591 5.392 1.592 5.448 0 9.886-4.434 9.889-9.885.002-5.462-4.415-9.89-9.881-9.892-5.452 0-9.887 4.434-9.889 9.884-.001 2.225.651 3.891 1.746 5.634l-.999 3.648 3.742-.981zm11.387-5.464c-.074-.124-.272-.198-.57-.347-.297-.149-1.758-.868-2.031-.967-.272-.099-.47-.149-.669.149-.198.297-.768.967-.941 1.165-.173.198-.347.223-.644.074-.297-.149-1.255-.462-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.297-.347.446-.521.151-.172.2-.296.3-.495.099-.198.05-.372-.025-.521-.075-.148-.669-1.611-.916-2.206-.242-.579-.487-.501-.669-.51l-.57-.01c-.198 0-.52.074-.792.372s-1.04 1.016-1.04 2.479 1.065 2.876 1.213 3.074c.149.198 2.095 3.2 5.076 4.487.709.306 1.263.489 1.694.626.712.226 1.36.194 1.872.118.571-.085 1.758-.719 2.006-1.413.248-.695.248-1.29.173-1.414z"/></svg>
            <span>Grupo VIP WhatsApp</span>
          </div>
          <span class="text-xs font-medium bg-white/15 text-white px-2 py-0.5 rounded-md">Entrar</span>
        </a>

        <!-- Accordion Mobile 1: Cursos & Formação -->
        <div class="nav-mobile-accordion is-expanded border border-slate-200 dark:border-slate-700 rounded-xl overflow-hidden">
          <button type="button" class="nav-mobile-accordion-trigger w-full flex items-center justify-between p-2.5 bg-slate-50 dark:bg-slate-800 text-xs font-bold text-slate-800 dark:text-slate-100 cursor-pointer">
            <div class="flex items-center gap-2">
              <i data-lucide="book-open" class="w-4 h-4 text-[#009639]"></i>
              <span>Cursos &amp; Formação</span>
            </div>
            <i data-lucide="chevron-down" class="w-3.5 h-3.5 text-slate-400 nav-mobile-accordion-arrow"></i>
          </button>
          <div class="nav-mobile-accordion-content p-2 bg-white dark:bg-slate-900 space-y-1">
            <a href="/" class="w-full flex items-center justify-between p-2 rounded-lg text-xs font-bold text-left bg-emerald-50 dark:bg-emerald-950/40 text-[#009639] dark:text-emerald-300">
              <span>Catálogo Geral de Cursos</span>
              <span class="text-[9px] font-black bg-emerald-200 dark:bg-emerald-800 text-emerald-900 dark:text-emerald-100 px-1 py-0.5 rounded">538</span>
            </a>
            <a href="/teste-vocacional" class="w-full flex items-center justify-between p-2 rounded-lg text-xs font-bold text-left text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-800">
              <span>Teste Vocacional &amp; Perfil</span>
              <span class="text-[9px] font-black bg-amber-100 text-amber-900 px-1 py-0.5 rounded">Grátis</span>
            </a>
          </div>
        </div>

        <!-- Accordion Mobile 2: Carreira & Ferramentas -->
        <div class="nav-mobile-accordion border border-slate-200 dark:border-slate-700 rounded-xl overflow-hidden">
          <button type="button" class="nav-mobile-accordion-trigger w-full flex items-center justify-between p-2.5 bg-slate-50 dark:bg-slate-800 text-xs font-bold text-slate-800 dark:text-slate-100 cursor-pointer">
            <div class="flex items-center gap-2">
              <i data-lucide="briefcase" class="w-4 h-4 text-[#002776] dark:text-blue-400"></i>
              <span>Carreira &amp; Ferramentas</span>
            </div>
            <i data-lucide="chevron-down" class="w-3.5 h-3.5 text-slate-400 nav-mobile-accordion-arrow"></i>
          </button>
          <div class="nav-mobile-accordion-content p-2 bg-white dark:bg-slate-900 space-y-1">
            <a href="/curriculo" class="w-full flex items-center justify-between p-2 rounded-lg bg-emerald-50 dark:bg-emerald-950/40 text-xs font-bold text-[#00702a] dark:text-emerald-300">
              <span>Criador de Currículos em PDF</span>
              <span class="text-[9px] font-black bg-[#ffdf00] text-slate-950 px-1 py-0.5 rounded">12 Modelos</span>
            </a>
            <a href="/vagas" class="w-full flex items-center justify-between p-2 rounded-lg bg-blue-50 dark:bg-blue-950/40 text-xs font-bold text-[#002776] dark:text-blue-300">
              <span>Mural de Vagas &amp; Estágios</span>
            </a>
            <a href="/blog" class="w-full flex items-center justify-between p-2 rounded-lg hover:bg-slate-50 dark:hover:bg-slate-800 text-xs font-bold text-slate-700 dark:text-slate-200">
              <span>Blog &amp; Dicas de Entrevista</span>
            </a>
            <a href="/simulador-entrevista" class="w-full flex items-center justify-between p-2 rounded-lg hover:bg-slate-50 dark:hover:bg-slate-800 text-xs font-bold text-slate-700 dark:text-slate-200">
              <span>Simulador de Entrevista STAR</span>
            </a>
            <a href="/calculadora-trabalhista" class="w-full flex items-center justify-between p-2 rounded-lg hover:bg-slate-50 dark:hover:bg-slate-800 text-xs font-bold text-slate-700 dark:text-slate-200">
              <span>Calculadora Trabalhista CLT</span>
            </a>
            <a href="/downloads" class="w-full flex items-center justify-between p-2 rounded-lg hover:bg-slate-50 dark:hover:bg-slate-800 text-xs font-bold text-slate-700 dark:text-slate-200">
              <span>Downloads Gratuitos</span>
            </a>
          </div>
        </div>

        <!-- Accordion Mobile 3: Central Acadêmica -->
        <div class="nav-mobile-accordion border border-slate-200 dark:border-slate-700 rounded-xl overflow-hidden">
          <button type="button" class="nav-mobile-accordion-trigger w-full flex items-center justify-between p-2.5 bg-slate-50 dark:bg-slate-800 text-xs font-bold text-slate-800 dark:text-slate-100 cursor-pointer">
            <div class="flex items-center gap-2">
              <i data-lucide="graduation-cap" class="w-4 h-4 text-[#002776] dark:text-blue-400"></i>
              <span>Central Acadêmica</span>
            </div>
            <i data-lucide="chevron-down" class="w-3.5 h-3.5 text-slate-400 nav-mobile-accordion-arrow"></i>
          </button>
          <div class="nav-mobile-accordion-content p-2 bg-white dark:bg-slate-900 space-y-1">
            <a href="/central-academica" class="w-full flex items-center justify-between p-2 rounded-lg bg-blue-50 dark:bg-blue-950/40 text-xs font-bold text-[#002776] dark:text-blue-300">
              <span>Hub Central Acadêmica</span>
            </a>
            <a href="/gerador-referencias-abnt" class="w-full flex items-center justify-between p-2 rounded-lg hover:bg-slate-50 dark:hover:bg-slate-800 text-xs font-bold text-slate-700 dark:text-slate-200">
              <span>Gerador de Referências ABNT</span>
            </a>
            <a href="/assistente-curriculo-lattes" class="w-full flex items-center justify-between p-2 rounded-lg hover:bg-slate-50 dark:hover:bg-slate-800 text-xs font-bold text-slate-700 dark:text-slate-200">
              <span>Assistente Currículo Lattes</span>
            </a>
          </div>
        </div>

        <!-- Atalho Rápido Modo Claro / Escuro no Menu Mobile -->
        <button
          id="mobile-dark-mode-toggle"
          type="button"
          class="w-full flex items-center justify-between p-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 hover:bg-slate-100 dark:hover:bg-slate-700 text-xs font-bold text-slate-700 dark:text-slate-200 cursor-pointer transition-colors"
        >
          <div class="flex items-center gap-2">
            <span id="mobile-dark-mode-icon-wrap" class="inline-flex items-center justify-center"><i data-lucide="moon" id="mobile-dark-mode-icon" class="w-4 h-4 text-amber-500"></i></span>
            <span id="mobile-dark-mode-text">Mudar para Modo Escuro</span>
          </div>
          <span class="text-xs font-medium px-2 py-0.5 rounded-md bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 text-slate-600 dark:text-slate-300">Alternar</span>
        </button>

      </div>
    </div>
  </header>

  <!-- Conteúdo Principal -->
  <main class="flex-1 max-w-4xl w-full mx-auto px-4 py-10 space-y-8">
    
    <div class="bg-white rounded-3xl p-6 sm:p-10 shadow-xl border border-slate-200 space-y-8">
      
      <!-- Cabeçalho -->
      <div class="border-b border-slate-100 pb-5">
        <div class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-black bg-emerald-100 text-[#005e24] uppercase tracking-wider mb-2">
          <i data-lucide="badge-check" class="w-3.5 h-3.5"></i>
          <span>Compromisso com a Qualidade & E-E-A-T</span>
        </div>
        <h1 class="text-2xl sm:text-3xl font-black text-slate-900">
          Política Editorial, Apuração e Diretrizes Éticas
        </h1>
        <p class="text-xs text-slate-500 mt-1">
          Atualizado em novembro de 2026 • Documento público de governança editorial do portal Você Pode Tudo.
        </p>
      </div>

      <!-- 1. Missão e Princípios -->
      <section class="space-y-3 max-w-prose text-sm sm:text-base text-slate-700 leading-relaxed">
        <h2 class="text-base sm:text-lg font-black text-slate-900 flex items-center gap-2">
          <span class="w-6 h-6 rounded-lg bg-emerald-100 text-[#005e24] flex items-center justify-center text-xs font-black">1</span>
          <span>Missão e Independência Editorial</span>
        </h2>
        <p>
          O <strong>Você Pode Tudo</strong> tem como missão prioritária combater a desinformação no mercado educacional e profissional, democratizando o acesso a cursos gratuitos de alto nível, materiais práticos de carreira e vagas legítimas de emprego e estágio.
        </p>
        <p>
          Nossa equipe atua com <strong>independência editorial absoluta</strong>. Não aceitamos pagamentos para promover cursos de baixa qualidade, não vendemos diplomas e não promovemos plataformas pagas disfarçadas de opções gratuitas.
        </p>
      </section>

      <!-- 2. Metodologia de Checagem e Curadoria -->
      <section class="space-y-3 max-w-prose text-sm sm:text-base text-slate-700 leading-relaxed p-5 bg-slate-50 rounded-2xl border border-slate-200">
        <h2 class="text-base sm:text-lg font-black text-slate-900 flex items-center gap-2">
          <span class="w-6 h-6 rounded-lg bg-blue-100 text-blue-900 flex items-center justify-center text-xs font-black">2</span>
          <span>Metodologia dos 4 Passos de Verificação</span>
        </h2>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs pt-1">
          <div class="p-3 bg-white rounded-xl border border-slate-200 space-y-1">
            <strong class="text-slate-900 block font-black">1. Gratuidade 100% Real:</strong>
            <p class="text-slate-600">Testamos a matrícula. Rejeitamos imediatamente cursos que cobram taxas ocultas pela emissão do certificado.</p>
          </div>
          <div class="p-3 bg-white rounded-xl border border-slate-200 space-y-1">
            <strong class="text-slate-900 block font-black">2. Instituições Reconhecidas:</strong>
            <p class="text-slate-600">Priorizamos órgãos governamentais (Gov.br, Enap, MEC), Sistema S (Senai, Sesi, Senac) e gigantes da tecnologia (Microsoft, Cisco, Google).</p>
          </div>
          <div class="p-3 bg-white rounded-xl border border-slate-200 space-y-1">
            <strong class="text-slate-900 block font-black">3. Checagem Anti-Fraude:</strong>
            <p class="text-slate-600">Auditamos vagas de emprego e jovem aprendiz para assegurar que não exigem taxas de cadastro nem vendem cursos obrigatórios.</p>
          </div>
          <div class="p-3 bg-white rounded-xl border border-slate-200 space-y-1">
            <strong class="text-slate-900 block font-black">4. Revisão e Atualização:</strong>
            <p class="text-slate-600">Links, datas e regras da CLT são auditados periodicamente por nossos especialistas.</p>
          </div>
        </div>
      </section>

      <!-- 3. Equipe Editorial e Especialistas (E-E-A-T) -->
      <section class="space-y-4 max-w-prose text-sm sm:text-base text-slate-700 leading-relaxed">
        <h2 class="text-base sm:text-lg font-black text-slate-900 flex items-center gap-2">
          <span class="w-6 h-6 rounded-lg bg-emerald-100 text-[#005e24] flex items-center justify-center text-xs font-black">3</span>
          <span>Conselho Editorial & Autores Especialistas</span>
        </h2>
        <p>
          Nossos artigos, simuladores e guias práticos são redigidos, apurados e validados por profissionais com formação técnica, vivência corporativa real e compromisso ético com a democratização do conhecimento e da empregabilidade:
        </p>

        <!-- Card de Destaque: Fundador & Responsável Editorial -->
        <div class="p-5 bg-gradient-to-br from-slate-900 to-slate-950 text-white rounded-3xl border border-slate-800 shadow-xl flex flex-col sm:flex-row items-center sm:items-start gap-5">
          <img src="/assets/mateus-marrero.jpg" 
               alt="Mateus S. Marrero" 
               class="w-24 h-24 sm:w-28 sm:h-28 rounded-2xl object-cover border-3 border-emerald-400 shadow-lg flex-shrink-0">
          <div class="space-y-2 text-center sm:text-left flex-1">
            <div class="flex flex-wrap items-center justify-center sm:justify-start gap-2">
              <strong class="text-base sm:text-lg font-black text-white">Mateus S. Marrero</strong>
              <span class="inline-flex items-center gap-1 text-[10px] font-black uppercase tracking-wider px-2.5 py-0.5 rounded-full bg-emerald-500/20 text-emerald-300 border border-emerald-500/30">
                <i data-lucide="shield-check" class="w-3 h-3"></i>
                <span>Fundador & Responsável Editorial</span>
              </span>
            </div>
            <p class="text-xs font-bold text-emerald-400">
              Especialidades: Tecnologia da Informação, Segurança da Informação e Educação Digital
            </p>
            <p class="text-xs text-slate-300 leading-relaxed">
              Profissional de Tecnologia da Informação, formado em Gestão de TI e pós-graduado em Segurança da Informação. Entusiasta da educação, inovação e inclusão digital. Idealizador do Você Pode Tudo, projeto dedicado à democratização do conhecimento e ao acesso gratuito a oportunidades de desenvolvimento pessoal e profissional.
            </p>
            <div class="pt-1 flex flex-wrap items-center justify-center sm:justify-start gap-3 text-xs">
              <a href="https://www.linkedin.com/in/mateus-marrero-68466820/" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-[#0A66C2] hover:bg-[#004182] text-white font-bold text-xs transition-colors shadow-sm">
                <i data-lucide="linkedin" class="w-3.5 h-3.5"></i>
                <span>LinkedIn Oficial</span>
                <i data-lucide="external-link" class="w-3 h-3"></i>
              </a>
            </div>
          </div>
        </div>

        <!-- Card: Moises Souza - Currículo, LinkedIn, Entrevistas & CLT -->
        <div class="p-5 bg-white rounded-3xl border border-slate-200 shadow-md flex flex-col sm:flex-row items-center sm:items-start gap-5">
          <img src="/assets/moises-souza.jpg" 
               alt="Moises Souza" 
               class="w-24 h-24 sm:w-28 sm:h-28 rounded-2xl object-cover border-3 border-blue-600 shadow-md flex-shrink-0">
          <div class="space-y-2 text-center sm:text-left flex-1">
            <div class="flex flex-wrap items-center justify-center sm:justify-start gap-2">
              <strong class="text-base sm:text-lg font-black text-slate-900">Moises Souza</strong>
              <span class="inline-flex items-center gap-1 text-[10px] font-black uppercase tracking-wider px-2.5 py-0.5 rounded-full bg-blue-100 text-blue-800 border border-blue-200">
                <i data-lucide="check-circle-2" class="w-3 h-3"></i>
                <span>Editor de Currículo, Entrevistas & Direitos CLT</span>
              </span>
            </div>
            <p class="text-xs font-bold text-blue-700">
              CEO e Criador da Já Te Contaram PcD? • Especialista em Empregabilidade, Diversidade & Inclusão
            </p>
            <p class="text-xs text-slate-600 leading-relaxed">
              CEO e criador da Já Te Contaram PcD?, palestrante e consultor especializado em diversidade, inclusão e acessibilidade organizacional. Atua apoiando empresas de diferentes segmentos e portes na construção de culturas mais inclusivas, lideranças preparadas e processos mais justos e acessíveis, unindo visão estratégica, sensibilidade humana e foco em resultados práticos.
            </p>
            <div class="pt-1 flex flex-wrap items-center justify-center sm:justify-start gap-3 text-xs">
              <a href="https://www.linkedin.com/in/moises-inclus%C3%A3o-16781171/" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-[#0A66C2] hover:bg-[#004182] text-white font-bold text-xs transition-colors shadow-sm">
                <i data-lucide="linkedin" class="w-3.5 h-3.5"></i>
                <span>LinkedIn Oficial de Moises Souza</span>
                <i data-lucide="external-link" class="w-3 h-3"></i>
              </a>
            </div>
          </div>
        </div>

        <?php foreach ($additionalTeam as $member): ?>
        <!-- Card Dinâmico: <?= htmlspecialchars($member['name'], ENT_QUOTES, 'UTF-8') ?> -->
        <div class="p-5 bg-white rounded-3xl border border-slate-200 shadow-md flex flex-col sm:flex-row items-center sm:items-start gap-5">
          <img src="<?= htmlspecialchars($member['avatar'], ENT_QUOTES, 'UTF-8') ?>" 
               alt="<?= htmlspecialchars($member['name'], ENT_QUOTES, 'UTF-8') ?>" 
               loading="lazy"
               class="w-24 h-24 sm:w-28 sm:h-28 rounded-2xl object-cover border-3 border-emerald-600 shadow-md flex-shrink-0">
          <div class="space-y-2 text-center sm:text-left flex-1">
            <div class="flex flex-wrap items-center justify-center sm:justify-start gap-2">
              <strong class="text-base sm:text-lg font-black text-slate-900"><?= htmlspecialchars($member['name'], ENT_QUOTES, 'UTF-8') ?></strong>
              <?php if (!empty($member['badge'])): ?>
              <span class="inline-flex items-center gap-1 text-[10px] font-black uppercase tracking-wider px-2.5 py-0.5 rounded-full bg-emerald-100 text-[#005e24] border border-emerald-200">
                <i data-lucide="badge-check" class="w-3 h-3"></i>
                <span><?= htmlspecialchars($member['badge'], ENT_QUOTES, 'UTF-8') ?></span>
              </span>
              <?php endif; ?>
            </div>
            <?php if (!empty($member['role'])): ?>
            <p class="text-xs font-bold text-emerald-700">
              <?= htmlspecialchars($member['role'], ENT_QUOTES, 'UTF-8') ?>
            </p>
            <?php endif; ?>
            <?php if (!empty($member['bio'])): ?>
            <p class="text-xs text-slate-600 leading-relaxed">
              <?= htmlspecialchars($member['bio'], ENT_QUOTES, 'UTF-8') ?>
            </p>
            <?php endif; ?>
            <?php if (!empty($member['email'])): ?>
            <div class="pt-1 flex flex-wrap items-center justify-center sm:justify-start gap-3 text-xs">
              <a href="mailto:<?= htmlspecialchars($member['email'], ENT_QUOTES, 'UTF-8') ?>" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-emerald-50 hover:bg-emerald-100 text-[#005e24] border border-emerald-200 font-bold text-xs transition-colors shadow-xs">
                <i data-lucide="mail" class="w-3.5 h-3.5"></i>
                <span><?= htmlspecialchars($member['email'], ENT_QUOTES, 'UTF-8') ?></span>
              </a>
            </div>
            <?php endif; ?>
          </div>
        </div>
        <?php endforeach; ?>

      </section>

      <!-- 4. Política de Retificações e Transparência -->
      <section class="space-y-3 max-w-prose text-sm sm:text-base text-slate-700 leading-relaxed">
        <h2 class="text-base sm:text-lg font-black text-slate-900 flex items-center gap-2">
          <span class="w-6 h-6 rounded-lg bg-emerald-100 text-[#005e24] flex items-center justify-center text-xs font-black">4</span>
          <span>Transparência, Publicidade e Política de Correções</span>
        </h2>
        <p>
          O portal é mantido por publicidade programática (Google AdSense) e eventuais patrocínios institucionais. Conteúdos patrocinados ou publieditoriais são sempre identificados de forma ostensiva como <strong>Publicidade / Conteúdo Patrocinado</strong> com atributo <code>rel="sponsored"</code>, mantendo separação estrita entre decisões editoriais e interesses comerciais.
        </p>
        <p>
          Prezamos pela precisão máxima. Caso um curso tenha suas inscrições encerradas, um regulamento seja alterado ou qualquer inconsistência seja identificada, atualizamos o conteúdo imediatamente.
        </p>
        <p>
          Se você encontrar qualquer link quebrado ou informação que necessite de revisão, encorajamos que nos comunique diretamente pelo canal:
          <a href="mailto:contato@vocepodetudo.com" class="text-emerald-700 font-bold underline">contato@vocepodetudo.com</a>.
        </p>

        <div class="mt-4 p-4 bg-slate-50 rounded-2xl border border-slate-200 space-y-2">
          <h3 class="text-sm sm:text-base font-black text-slate-900">
            Transparência sobre Uso de Inteligência Artificial (IA)
          </h3>
          <p>
            As ferramentas interativas disponibilizadas ao usuário no portal (Criador de Currículos, Simulador de Entrevistas, Calculadoras Trabalhistas e Teste Vocacional) operam por lógica determinística local no navegador, sem enviar dados pessoais a modelos de linguagem (LLMs) externos. Eventuais apoios de IA em etapas de pesquisa ou ilustração editorial passam obrigatoriamente por curadoria, checagem factual e revisão humana antes da publicação.
          </p>
        </div>
      </section>

    </div>

  </main>

  <!-- Rodapé -->
    <footer class="bg-white dark:bg-slate-900 border-t-2 border-slate-200 dark:border-slate-800 pt-12 pb-8 mt-12 transition-colors">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
      <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-5 gap-8 pb-10 border-b border-slate-200 dark:border-slate-800">

        <!-- Coluna 1: Sobre o Projeto -->
        <div class="lg:col-span-2 space-y-3">
          <div class="flex items-center gap-3">
            <img src="/assets/logo-icon.png" alt="Você Pode Tudo" width="40" height="40" loading="lazy" decoding="async" class="w-10 h-auto object-contain drop-shadow-sm">
            <div>
              <span class="text-lg font-black text-[#002776] dark:text-white leading-tight block">Você Pode Tudo</span>
              <span class="text-[10px] uppercase font-bold text-slate-500 dark:text-slate-400 tracking-wider">Conhecimento ao seu alcance</span>
            </div>
          </div>
          <p class="text-xs text-slate-600 dark:text-slate-300 max-w-sm font-medium leading-relaxed">
            Iniciativa aberta de utilidade pública que reúne <span data-stat="total-courses">538</span> cursos com aulas gratuitas (<span data-stat="free-certs">527</span> com certificado gratuito, <span data-stat="paid-certs">6</span> com certificado pago e <span data-stat="audit-courses">5</span> sem certificado) de <span data-stat="total-institutions">55</span> instituições, além de mural de vagas e ferramentas de carreira.
          </p>
          <div class="flex items-center gap-2 pt-1 flex-wrap">
            <a href="https://chat.whatsapp.com/FN9jb73jdKs1UYq0BbIC3j" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-[#15803d] hover:bg-[#166534] text-white font-black text-xs shadow-xs transition-all" title="Entrar no Grupo do WhatsApp">
              <svg class="w-3.5 h-3.5 fill-current text-white flex-shrink-0" viewBox="0 0 24 24" aria-hidden="true"><path d="M.057 24l1.687-6.163c-1.041-1.804-1.588-3.849-1.587-5.946.003-6.556 5.338-11.891 11.893-11.891 3.181.001 6.167 1.24 8.413 3.488 2.245 2.248 3.481 5.236 3.48 8.414-.003 6.557-5.338 11.892-11.893 11.892-1.99-.001-3.951-.5-5.688-1.448l-6.305 1.654zm6.597-3.807c1.676.995 3.276 1.591 5.392 1.592 5.448 0 9.886-4.434 9.889-9.885.002-5.462-4.415-9.89-9.881-9.892-5.452 0-9.887 4.434-9.889 9.884-.001 2.225.651 3.891 1.746 5.634l-.999 3.648 3.742-.981zm11.387-5.464c-.074-.124-.272-.198-.57-.347-.297-.149-1.758-.868-2.031-.967-.272-.099-.47-.149-.669.149-.198.297-.768.967-.941 1.165-.173.198-.347.223-.644.074-.297-.149-1.255-.462-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.297-.347.446-.521.151-.172.2-.296.3-.495.099-.198.05-.372-.025-.521-.075-.148-.669-1.611-.916-2.206-.242-.579-.487-.501-.669-.51l-.57-.01c-.198 0-.52.074-.792.372s-1.04 1.016-1.04 2.479 1.065 2.876 1.213 3.074c.149.198 2.095 3.2 5.076 4.487.709.306 1.263.489 1.694.626.712.226 1.36.194 1.872.118.571-.085 1.758-.719 2.006-1.413.248-.695.248-1.29.173-1.414z"/></svg>
              <span>Grupo VIP WhatsApp</span>
            </a>
          </div>
        </div>

        <!-- Coluna 2: Institucional & Produto -->
        <div>
          <h3 class="text-xs font-black uppercase tracking-wider text-slate-900 dark:text-white mb-3.5">Institucional</h3>
          <ul class="space-y-2.5 text-xs font-semibold text-slate-600 dark:text-slate-300">
            <li><a href="/sobre" class="hover:text-[#002776] dark:hover:text-white transition-colors">Quem Somos</a></li>
            <li><a href="/politica-editorial" class="hover:text-[#002776] dark:hover:text-white transition-colors">Política Editorial &amp; Equipe</a></li>
            <li><a href="/contato" class="hover:text-[#002776] dark:hover:text-white transition-colors">Fale Conosco</a></li>
            <li><a href="/parcerias" class="hover:text-[#002776] dark:hover:text-white transition-colors">Parcerias</a></li>
            <li><a href="/midia-kit" class="hover:text-[#002776] dark:hover:text-white transition-colors">Mídia Kit</a></li>
            <li><a href="/ja-te-contaram-pcd" class="hover:text-sky-700 font-bold text-sky-800 dark:text-sky-400 transition-colors flex items-center gap-1.5"><span class="w-1.5 h-1.5 rounded-full bg-sky-500"></span>Já Te Contaram PcD?</a></li>
          </ul>
        </div>

        <!-- Coluna 3: Ferramentas & Conteúdo -->
        <div>
          <h3 class="text-xs font-black uppercase tracking-wider text-slate-900 dark:text-white mb-3.5">Ferramentas &amp; Conteúdo</h3>
          <ul class="space-y-2.5 text-xs font-semibold text-slate-600 dark:text-slate-300">
            <li><a href="/curriculo" class="hover:text-[#002776] dark:hover:text-white transition-colors">Criador de Currículo ATS</a></li>
            <li><a href="/simulador-entrevista" class="hover:text-[#002776] dark:hover:text-white transition-colors">Simulador de Entrevista STAR</a></li>
            <li><a href="/calculadora-trabalhista" class="hover:text-[#002776] dark:hover:text-white transition-colors">Calculadora Trabalhista CLT</a></li>
            <li><a href="/central-academica" class="hover:text-[#002776] font-bold text-[#002776] dark:text-blue-400 transition-colors">Central Acadêmica (ABNT &amp; Lattes)</a></li>
            <li><a href="/blog" class="hover:text-[#002776] dark:hover:text-white transition-colors">Blog de Carreira</a></li>
            <li><a href="/downloads" class="hover:text-[#002776] dark:hover:text-white transition-colors">Downloads Gratuitos</a></li>
          </ul>
        </div>

        <!-- Coluna 4: Legal & Privacidade -->
        <div>
          <h3 class="text-xs font-black uppercase tracking-wider text-slate-900 dark:text-white mb-3.5">Legal &amp; Privacidade</h3>
          <ul class="space-y-2.5 text-xs font-semibold text-slate-600 dark:text-slate-300">
            <li><a href="/politica-privacidade" class="hover:text-[#002776] dark:hover:text-white transition-colors">Política de Privacidade</a></li>
            <li><a href="/politica-de-cookies" class="hover:text-[#002776] dark:hover:text-white transition-colors">Política de Cookies</a></li>
            <li><a href="/termos-de-uso" class="hover:text-[#002776] dark:hover:text-white transition-colors">Termos de Uso</a></li>
            <li><a href="/lgpd" class="hover:text-[#002776] dark:hover:text-white transition-colors">Conformidade LGPD</a></li>
            <li><a href="/exclusao-de-dados" class="hover:text-[#002776] dark:hover:text-white transition-colors">Exclusão de Dados</a></li>
          </ul>
        </div>

      </div>

      <!-- Declaração de Independência Institucional e Curadoria -->
      <div class="my-6 p-4 rounded-2xl bg-slate-50 dark:bg-slate-800/70 border border-slate-200 dark:border-slate-700 text-[11px] text-slate-600 dark:text-slate-300 leading-relaxed">
        <p class="font-bold text-slate-800 dark:text-slate-100 mb-1 flex items-center gap-1.5">
          <i data-lucide="shield-alert" class="w-4 h-4 text-[#009639]"></i>
          <span>Aviso de Independência Institucional &amp; Isenção de Vínculos</span>
        </p>
        <p>
          O <strong>Você Pode Tudo (vocepodetudo.com)</strong> é um portal brasileiro de utilidade pública e curadoria independente de oportunidades educacionais e profissionais. <strong>Não somos uma instituição de ensino, não comercializamos vagas e não emitimos certificados em nosso nome.</strong> Todas as marcas, logotipos e nomes de instituições mencionadas (como Fundação Bradesco, Sebrae, MEC / Aprenda Mais, Escola Virtual Gov, Microsoft, Cisco, SENAI, FGV, etc.) pertencem exclusivamente aos seus respectivos titulares de direitos. A menção a tais entidades tem caráter estritamente informativo e de utilidade pública, não implicando parceria comercial, patrocínio societário ou endosso recíproco. O acesso à página da instituição, matrícula e eventual emissão de certificado ocorrem unicamente dentro das plataformas externas de cada instituição responsável.
        </p>
      </div>

      <!-- Barra Inferior -->
      <div class="pt-6 flex flex-col sm:flex-row items-center justify-between gap-4 text-xs text-slate-500 dark:text-slate-400 font-medium text-center sm:text-left">
        <div>
          © 2026 Você Pode Tudo (vocepodetudo.com) — Em conformidade com a LGPD (Lei nº 13.709/2018).
        </div>
        <div class="flex items-center gap-3 text-xs font-bold text-slate-600 dark:text-slate-300 flex-wrap justify-center sm:justify-end">
          <a href="/como-funciona" class="hover:underline hover:text-[#002776] dark:hover:text-white">Como Funciona</a>
          <span>•</span>
          <a href="/central-de-ajuda" class="hover:underline hover:text-[#002776] dark:hover:text-white">Central de Ajuda</a>
          <span>•</span>
          <a href="/contato" class="hover:underline hover:text-[#002776] dark:hover:text-white">Fale Conosco</a>
          <span>•</span>
          <a href="/politica-editorial" class="hover:underline flex items-center gap-1 hover:text-[#002776] dark:hover:text-white">
            <i data-lucide="book-open-check" class="w-3.5 h-3.5 text-slate-400"></i>
            <span>Diretrizes Editoriais</span>
          </a>
        </div>
      </div>
    </div>
  </footer>

  <!-- VLibras Widget Oficial (Componente Único) -->
  <script defer src="/src/vlibras.js?v=5.50.0"></script>
  <script>
    document.addEventListener('DOMContentLoaded', function() {
      if (window.lucide) window.lucide.createIcons();
    });
  </script>
  <script defer src="/src/shared-shell.js?v=5.41.0"></script>
</body>
</html>
