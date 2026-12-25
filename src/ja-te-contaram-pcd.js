    (function () {
      'use strict';

      const announcer = document.getElementById('a11y-status-announcer');
      function announce(msg) {
        if (announcer) {
          announcer.textContent = '';
          window.setTimeout(() => { announcer.textContent = msg; }, 30);
        }
      }

      document.addEventListener('DOMContentLoaded', function () {
        if (window.lucide && typeof window.lucide.createIcons === 'function') {
          window.lucide.createIcons();
        }
      });

      // 1. Controle de Fonte (WCAG 1.4.4 / compatível com rem)
      let currentFontSizeLevel = parseInt(localStorage.getItem('vpt_font_scale') || '0', 10);
      if (Number.isNaN(currentFontSizeLevel)) currentFontSizeLevel = 0;

      function applyFontSize(shouldAnnounce) {
        const root = document.documentElement;
        let pct = 100;
        if (currentFontSizeLevel > 0) pct = 100 + currentFontSizeLevel * 10;
        else if (currentFontSizeLevel < 0) pct = 100 + currentFontSizeLevel * 8;
        root.style.fontSize = pct + '%';
        localStorage.setItem('vpt_font_scale', String(currentFontSizeLevel));
        if (shouldAnnounce) announce('Tamanho da fonte ajustado para ' + pct + '%.');
      }

      const btnFontInc = document.getElementById('btn-font-increase');
      const btnFontDec = document.getElementById('btn-font-decrease');
      const btnFontReset = document.getElementById('btn-font-reset');
      if (btnFontInc) btnFontInc.addEventListener('click', () => { if (currentFontSizeLevel < 4) { currentFontSizeLevel++; applyFontSize(true); } });
      if (btnFontDec) btnFontDec.addEventListener('click', () => { if (currentFontSizeLevel > -2) { currentFontSizeLevel--; applyFontSize(true); } });
      if (btnFontReset) btnFontReset.addEventListener('click', () => { currentFontSizeLevel = 0; applyFontSize(true); });
      applyFontSize(false);

      // 2. Alto Contraste (sincronizado em html + body)
      const btnHighContrast = document.getElementById('btn-high-contrast');
      let isHighContrast = localStorage.getItem('vpt_high_contrast') === 'true';

      function applyHighContrast(shouldAnnounce) {
        document.documentElement.classList.toggle('high-contrast', isHighContrast);
        document.body.classList.toggle('high-contrast', isHighContrast);
        if (btnHighContrast) btnHighContrast.setAttribute('aria-pressed', String(isHighContrast));
        localStorage.setItem('vpt_high_contrast', String(isHighContrast));
        if (shouldAnnounce) announce(isHighContrast ? 'Modo de alto contraste ativado.' : 'Modo de alto contraste desativado.');
      }

      if (btnHighContrast) {
        btnHighContrast.addEventListener('click', () => {
          isHighContrast = !isHighContrast;
          applyHighContrast(true);
        });
      }
      applyHighContrast(false);

      // 3. Tema Claro / Escuro (sincronizado com vpt_theme)
      const btnTheme = document.getElementById('btn-theme-toggle');
      function syncThemeState(isDark, shouldAnnounce) {
        document.documentElement.classList.toggle('dark', isDark);
        if (btnTheme) btnTheme.setAttribute('aria-pressed', String(isDark));
        if (shouldAnnounce) announce(isDark ? 'Modo escuro ativado.' : 'Modo claro ativado.');
      }

      const savedTheme = localStorage.getItem('vpt_theme') || localStorage.getItem('theme');
      syncThemeState(savedTheme === 'dark', false);

      if (btnTheme) {
        btnTheme.addEventListener('click', () => {
          const nextDark = !document.documentElement.classList.contains('dark');
          localStorage.setItem('vpt_theme', nextDark ? 'dark' : 'light');
          localStorage.setItem('theme', nextDark ? 'dark' : 'light');
          if (!nextDark && isHighContrast) {
            isHighContrast = false;
            applyHighContrast(false);
          }
          syncThemeState(nextDark, true);
        });
      }

      // 4. Menu Mobile Acessível
      const mobileMenuBtn = document.getElementById('btn-pcd-mobile-menu');
      const mobileDrawer = document.getElementById('pcd-mobile-drawer');
      if (mobileMenuBtn && mobileDrawer) {
        mobileMenuBtn.addEventListener('click', () => {
          const isOpen = !mobileDrawer.classList.contains('hidden');
          mobileDrawer.classList.toggle('hidden', isOpen);
          mobileMenuBtn.setAttribute('aria-expanded', String(!isOpen));
        });
        mobileDrawer.querySelectorAll('a').forEach((link) => {
          link.addEventListener('click', () => {
            mobileDrawer.classList.add('hidden');
            mobileMenuBtn.setAttribute('aria-expanded', 'false');
          });
        });
      }

      // 5. Filtro de Conteúdos em Destaque + Carregamento Dinâmico de Artigos Marcados para PcD
      const filterBtns = document.querySelectorAll('.article-filter-btn');
      filterBtns.forEach((btn) => {
        btn.addEventListener('click', () => {
          const topic = btn.getAttribute('data-article-filter') || 'todos';
          filterBtns.forEach((b) => {
            const active = b === btn;
            b.setAttribute('aria-pressed', String(active));
            b.className = active
              ? 'article-filter-btn min-h-[40px] px-4 py-2 rounded-xl text-xs font-bold bg-sky-700 text-white transition-colors cursor-pointer'
              : 'article-filter-btn min-h-[40px] px-4 py-2 rounded-xl text-xs font-bold bg-slate-100 dark:bg-slate-800 text-slate-800 dark:text-slate-200 hover:bg-sky-50 dark:hover:bg-slate-700 border border-slate-200 dark:border-slate-700 transition-colors cursor-pointer';
          });
          let shown = 0;
          document.querySelectorAll('#artigos-container article[data-topic]').forEach((card) => {
            const match = topic === 'todos' || card.getAttribute('data-topic') === topic;
            card.classList.toggle('hidden', !match);
            if (match) shown++;
          });
          announce(shown + ' artigos exibidos na seção de destaques.');
        });
      });

      function escapePcdHtml(val) {
        return String(val ?? '').replace(/[&<>"']/g, (m) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[m]));
      }
      function sanitizePcdImg(url) {
        const u = String(url || '').trim();
        if (/^https?:\/\//i.test(u) || u.startsWith('/')) return u;
        return '/assets/og-banner.jpg';
      }
      function mapPcdTopic(cat) {
        if (cat === 'direitos') return 'direitos';
        if (cat === 'concursos' || cat === 'tecnologia') return 'concursos';
        return 'carreira';
      }
      (async function loadDynamicPcdBlogPosts() {
        const container = document.getElementById('artigos-container');
        if (!container) return;
        try {
          const res = await fetch('/api/blog.php?action=list&pcd=1&limit=12');
          if (!res.ok) return;
          const data = await res.json();
          if (!data || !data.success || !Array.isArray(data.posts) || data.posts.length === 0) return;

          const existingHrefs = new Set(
            Array.from(container.querySelectorAll('a[href*="/artigo/"]')).map((a) => new URL(a.href, window.location.origin).pathname)
          );

          const fragment = document.createDocumentFragment();
          let added = 0;
          data.posts.forEach((p) => {
            if (!p.slug) return;
            const path = '/artigo/' + encodeURIComponent(p.slug);
            if (existingHrefs.has(path)) return;
            existingHrefs.add(path);

            const dtRaw = String(p.created_at || '').slice(0, 10);
            const dtBr = dtRaw && dtRaw.includes('-') ? dtRaw.split('-').reverse().join('/') : 'Recente';
            const readTime = Math.max(1, Number(p.read_time_minutes || 5));
            const author = escapePcdHtml(p.author || 'Equipe Você Pode Tudo');
            const title = escapePcdHtml(p.title || 'Artigo');
            const excerpt = escapePcdHtml(p.excerpt || '');
            const img = escapePcdHtml(sanitizePcdImg(p.cover_image));
            const topic = mapPcdTopic(p.category);

            const art = document.createElement('article');
            art.setAttribute('data-topic', topic);
            art.className = 'pcd-card flex flex-col bg-slate-50 dark:bg-slate-800/60 rounded-3xl border border-slate-200 dark:border-slate-800 overflow-hidden shadow-xs hover:shadow-md transition-shadow';
            art.innerHTML = `
              <div class="relative aspect-[16/10] overflow-hidden bg-slate-200 dark:bg-slate-800">
                <img src="${img}" alt="${title}" class="w-full h-full object-cover" loading="lazy" decoding="async">
                <span class="absolute top-3 left-3 px-3 py-1 rounded-full text-[11px] font-extrabold bg-sky-700 text-white shadow-sm">
                  Já Te Contaram PcD?
                </span>
              </div>
              <div class="p-6 flex-1 flex flex-col justify-between space-y-4">
                <div class="space-y-2.5">
                  <div class="flex items-center gap-2 text-xs font-semibold text-slate-600 dark:text-slate-400">
                    <time datetime="${escapePcdHtml(dtRaw)}">${escapePcdHtml(dtBr)}</time>
                    <span aria-hidden="true">•</span>
                    <span>${readTime} min de leitura</span>
                  </div>
                  <h3 class="text-base sm:text-lg font-black text-slate-900 dark:text-white leading-snug">
                    <a href="${path}" class="hover:text-sky-700 dark:hover:text-sky-400 transition-colors">${title}</a>
                  </h3>
                  <p class="text-xs sm:text-sm text-slate-600 dark:text-slate-300 leading-relaxed line-clamp-3">${excerpt}</p>
                </div>
                <div class="pt-4 border-t border-slate-200 dark:border-slate-700 flex items-center justify-between gap-3">
                  <span class="text-xs font-bold text-slate-700 dark:text-slate-300 truncate">${author}</span>
                  <a href="${path}" class="inline-flex items-center gap-1 text-xs font-black text-sky-700 dark:text-sky-400 hover:underline flex-shrink-0 py-1">
                    <span>Ler artigo</span>
                    <i data-lucide="chevron-right" class="w-4 h-4" aria-hidden="true"></i>
                  </a>
                </div>
              </div>
            `;
            fragment.appendChild(art);
            added++;
          });

          if (added > 0) {
            container.prepend(fragment);
            const totalCount = container.querySelectorAll('article[data-topic]').length;
            const allBtn = document.querySelector('.article-filter-btn[data-article-filter="todos"]');
            if (allBtn) allBtn.textContent = `Todos (${totalCount})`;
            if (window.lucide) window.lucide.createIcons();
          }
        } catch (e) {}
      })();

      // 6. Compartilhar / Copiar link da página
      const shareBtn = document.getElementById('btn-share-pcd-page');
      const shareLabel = document.getElementById('share-btn-label');
      if (shareBtn) {
        shareBtn.addEventListener('click', async () => {
          const pageUrl = 'https://vocepodetudo.com/ja-te-contaram-pcd';
          try {
            if (navigator.clipboard && navigator.clipboard.writeText) {
              await navigator.clipboard.writeText(pageUrl);
              if (shareLabel) shareLabel.textContent = 'Link copiado!';
              announce('Link oficial copiado para a área de transferência.');
              window.setTimeout(() => { if (shareLabel) shareLabel.textContent = 'Copiar link desta página'; }, 2500);
            }
          } catch (e) {}
        });
      }

      // 7. Atalhos de teclado (Alt + 1..5)
      window.addEventListener('keydown', (e) => {
        if (!e.altKey || e.ctrlKey || e.shiftKey) return;
        const targets = {
          '1': 'main-content',
          '2': 'categorias',
          '3': 'artigos',
          '4': 'direitos-beneficios',
          '5': 'educacao-oportunidades'
        };
        const targetId = targets[e.key];
        if (targetId) {
          const el = document.getElementById(targetId);
          if (el) {
            if (targetId === 'main-content') el.focus();
            el.scrollIntoView({ behavior: 'smooth' });
            e.preventDefault();
          }
        }
      });
    })();
