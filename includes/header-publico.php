<?php
/**
 * includes/header-publico.php
 * Cabeçalho público padronizado do Portal Você Pode Tudo (espelhado de index.html).
 * Variáveis opcionais antes do include:
 *   $vptActiveNav ('cursos'|'blog'|'curriculo'|'vagas'|'')
 *   $vptHeaderSublabel (string, padrão 'Cursos Gratuitos')
 */
$vptActiveNav = $vptActiveNav ?? '';
$vptHeaderSublabel = $vptHeaderSublabel ?? 'Cursos Gratuitos';

$vptNavActiveClass = 'inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-bold text-[#009639] bg-emerald-50 dark:bg-emerald-950/50 border border-emerald-200 dark:border-emerald-800 transition-all whitespace-nowrap';
$vptNavIdleClass   = 'inline-flex items-center px-3 py-1.5 rounded-lg text-xs font-bold text-slate-700 dark:text-slate-200 hover:text-[#009639] hover:bg-slate-100 dark:hover:bg-slate-800 transition-all whitespace-nowrap';
?>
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
            <?= htmlspecialchars($vptHeaderSublabel, ENT_QUOTES, 'UTF-8') ?>
          </span>
        </div>
      </a>

      <!-- Navegação Principal Enxuta -->
      <nav class="hidden lg:flex items-center gap-1 flex-shrink-0" aria-label="Navegação Principal">
        <a
          href="/"
          class="<?= $vptActiveNav === 'cursos' ? $vptNavActiveClass : $vptNavIdleClass ?>"
          <?= $vptActiveNav === 'cursos' ? 'aria-current="page"' : '' ?>
        >
          <span>Cursos</span>
        </a>
        <a
          href="/blog"
          class="<?= $vptActiveNav === 'blog' ? $vptNavActiveClass : $vptNavIdleClass ?>"
          <?= $vptActiveNav === 'blog' ? 'aria-current="page"' : '' ?>
        >
          <span>Blog</span>
        </a>
        <a
          href="/curriculo"
          class="<?= $vptActiveNav === 'curriculo' ? $vptNavActiveClass : $vptNavIdleClass ?>"
          <?= $vptActiveNav === 'curriculo' ? 'aria-current="page"' : '' ?>
        >
          <span>Currículo</span>
        </a>
        <a
          href="/vagas"
          class="<?= $vptActiveNav === 'vagas' ? $vptNavActiveClass : $vptNavIdleClass ?>"
          <?= $vptActiveNav === 'vagas' ? 'aria-current="page"' : '' ?>
        >
          <span>Vagas</span>
        </a>

        <!-- Menu Secundário Recolhido -->
        <div class="nav-cascata">
          <button
            type="button"
            id="nav-dropdown-cursos-btn"
            class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg text-xs font-bold text-slate-600 dark:text-slate-300 hover:text-[#002776] dark:hover:text-white hover:bg-slate-100 dark:hover:bg-slate-800 transition-colors cursor-pointer whitespace-nowrap"
            aria-expanded="false"
            aria-haspopup="true"
          >
            <span>Mais</span>
            <i data-lucide="chevron-down" class="w-3.5 h-3.5 text-slate-400 nav-cascata-arrow transition-transform"></i>
          </button>
          <div class="nav-cascata-menu w-64">
            <div class="bg-white dark:bg-slate-900 rounded-xl shadow-xl border border-slate-200 dark:border-slate-700 p-1.5 space-y-0.5 text-xs">
              <a href="/trilhas" class="w-full text-left px-3 py-2 rounded-lg font-bold text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-800 hover:text-[#002776] flex items-center gap-2">
                <i data-lucide="compass" class="w-3.5 h-3.5 text-[#008031]"></i>
                <span>Trilhas Guiadas</span>
              </a>
              <a href="/concursos" class="w-full text-left px-3 py-2 rounded-lg font-bold text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-800 hover:text-[#002776] flex items-center gap-2">
                <i data-lucide="landmark" class="w-3.5 h-3.5 text-[#002776] dark:text-blue-400"></i>
                <span>Concursos Públicos</span>
              </a>
              <a href="/como-estudar-para-concursos" class="w-full text-left px-3 py-2 rounded-lg font-bold text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-800 hover:text-[#002776] flex items-center gap-2">
                <i data-lucide="book-open" class="w-3.5 h-3.5 text-[#009639]"></i>
                <span>Como Estudar (Concursos)</span>
              </a>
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
          class="inline-flex items-center justify-center gap-1.5 w-10 h-10 rounded-lg text-xs font-bold text-slate-700 hover:text-amber-600 bg-slate-100 hover:bg-slate-200 border border-slate-200 dark:bg-slate-800 dark:text-amber-300 dark:border-slate-700 dark:hover:bg-slate-700 transition-colors cursor-pointer shadow-2xs flex-shrink-0 whitespace-nowrap"
          title="Alternar Modo Claro / Escuro"
          aria-label="Alternar Modo Claro ou Escuro"
        >
          <i data-lucide="moon" id="dark-mode-icon" class="w-3.5 h-3.5 text-slate-700 dark:text-amber-300 flex-shrink-0"></i>
          <span id="dark-mode-label" class="sr-only">Escuro</span>
        </button>

        <a
          href="/"
          class="hidden sm:inline-flex items-center gap-1.5 px-3 h-10 rounded-lg text-xs font-bold text-white bg-[#009639] hover:bg-[#007a2f] transition-colors shadow-2xs whitespace-nowrap"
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
          <button
            type="button"
            class="nav-mobile-accordion-trigger w-full flex items-center justify-between p-2.5 bg-slate-50 dark:bg-slate-800 text-xs font-bold text-slate-800 dark:text-slate-100 cursor-pointer"
          >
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
            <a href="/trilhas" class="w-full flex items-center justify-between p-2 rounded-lg text-xs font-bold text-left text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-800">
              <span>Trilhas Guiadas por Objetivo</span>
              <span class="text-[9px] font-black bg-emerald-100 text-emerald-900 px-1 py-0.5 rounded">6</span>
            </a>
            <a href="/teste-vocacional" class="w-full flex items-center justify-between p-2 rounded-lg text-xs font-bold text-left text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-800">
              <span>Teste Vocacional &amp; Perfil</span>
              <span class="text-[9px] font-black bg-amber-100 text-amber-900 px-1 py-0.5 rounded">Grátis</span>
            </a>
          </div>
        </div>

        <!-- Accordion Mobile 2: Carreira & Ferramentas -->
        <div class="nav-mobile-accordion border border-slate-200 dark:border-slate-700 rounded-xl overflow-hidden">
          <button
            type="button"
            class="nav-mobile-accordion-trigger w-full flex items-center justify-between p-2.5 bg-slate-50 dark:bg-slate-800 text-xs font-bold text-slate-800 dark:text-slate-100 cursor-pointer"
          >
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
          <button
            type="button"
            class="nav-mobile-accordion-trigger w-full flex items-center justify-between p-2.5 bg-slate-50 dark:bg-slate-800 text-xs font-bold text-slate-800 dark:text-slate-100 cursor-pointer"
          >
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
