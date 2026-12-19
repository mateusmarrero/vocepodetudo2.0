import { escapeHtml } from './helpers';

export interface PageMeta {
  title: string;
  description: string;
  canonicalUrl: string;
  ogImage?: string;
  ogType?: 'website' | 'article';
  activeNav?: 'cursos' | 'blog' | 'curriculo' | 'vagas' | '';
  jsonLd?: Record<string, unknown>;
}

export function renderPublicPage(meta: PageMeta, bodyHtml: string): string {
  const ogImg = meta.ogImage || '/assets/og-banner.jpg';
  const nav = meta.activeNav || '';
  const navActive =
    'inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-bold text-[#009639] bg-emerald-50 border border-emerald-200 transition-all whitespace-nowrap';
  const navIdle =
    'inline-flex items-center px-3 py-1.5 rounded-lg text-xs font-bold text-slate-700 hover:text-[#009639] hover:bg-slate-100 transition-all whitespace-nowrap';

  const jsonLdScript = meta.jsonLd
    ? `<script type="application/ld+json">${JSON.stringify(meta.jsonLd).replace(/</g, '\\u003c')}</script>`
    : '';

  return `<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>${escapeHtml(meta.title)}</title>
  <meta name="description" content="${escapeHtml(meta.description)}">
  <link rel="canonical" href="${escapeHtml(meta.canonicalUrl)}">
  <meta property="og:type" content="${meta.ogType || 'website'}">
  <meta property="og:title" content="${escapeHtml(meta.title)}">
  <meta property="og:description" content="${escapeHtml(meta.description)}">
  <meta property="og:url" content="${escapeHtml(meta.canonicalUrl)}">
  <meta property="og:image" content="${escapeHtml(ogImg)}">
  <meta name="twitter:card" content="summary_large_image">
  <link rel="icon" href="/assets/logo-icon.png" type="image/png">
  <link rel="manifest" href="/manifest.json">
  <link rel="stylesheet" href="/src/tailwind.css">
  <link rel="stylesheet" href="/src/style.css">
  ${jsonLdScript}
</head>
<body class="bg-slate-50 text-slate-900 antialiased min-h-screen flex flex-col">
  <header class="sticky top-0 z-40 bg-white/95 backdrop-blur-md border-b border-slate-200/80 shadow-2xs w-full">
    <div class="max-w-7xl mx-auto px-3 sm:px-5 h-16 flex items-center justify-between gap-3">
      <a href="/" class="flex items-center gap-2 group flex-shrink-0" aria-label="Você Pode Tudo — Página Inicial">
        <img src="/assets/logo-icon.png" alt="Logo Você Pode Tudo" width="36" height="36" class="h-8 sm:h-9 w-auto object-contain">
        <div>
          <span class="text-base sm:text-lg font-bold tracking-tight text-[#002776] flex items-center gap-1 leading-tight">
            Você<span class="text-[#008031]">Pode</span><span class="text-[#b45309]">Tudo</span>
          </span>
          <span class="hidden sm:block text-xs text-slate-500 font-medium leading-tight">Cursos Gratuitos</span>
        </div>
      </a>
      <nav class="flex items-center gap-1 sm:gap-2" aria-label="Navegação Principal">
        <a href="/" class="${nav === 'cursos' ? navActive : navIdle}">Cursos</a>
        <a href="/blog" class="${nav === 'blog' ? navActive : navIdle}">Blog</a>
        <a href="/curriculo" class="${nav === 'curriculo' ? navActive : navIdle}">Currículo</a>
        <a href="/vagas" class="${nav === 'vagas' ? navActive : navIdle}">Vagas</a>
      </nav>
    </div>
  </header>

  <main class="flex-1 w-full max-w-5xl mx-auto px-4 sm:px-6 py-8">
    ${bodyHtml}
  </main>

  <footer class="bg-slate-900 text-slate-300 border-t border-slate-800 mt-12">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 py-8 flex flex-col sm:flex-row items-center justify-between gap-4 text-xs">
      <p>&copy; ${new Date().getFullYear()} Portal Você Pode Tudo — Educação e Empregabilidade Gratuita no Brasil.</p>
      <div class="flex flex-wrap items-center gap-4">
        <a href="/sobre" class="hover:text-white">Sobre</a>
        <a href="/politica-privacidade" class="hover:text-white">Privacidade</a>
        <a href="/termos-de-uso" class="hover:text-white">Termos de Uso</a>
        <a href="/contato" class="hover:text-white">Contato</a>
      </div>
    </div>
  </footer>
</body>
</html>`;
}
