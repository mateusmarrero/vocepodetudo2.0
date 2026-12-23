/**
 * src/home-blog-carousel.js - Carrossel de Artigos Recentes do Blog na Home
 * Consome /api/blog.php?action=list&limit=8&page=1 (somente artigos publicados).
 */
(function () {
  'use strict';

  const API_URL = '/api/blog.php?action=list&limit=8&page=1';

  const CATEGORY_LABELS = {
    primeiro_emprego: 'Primeiro Emprego',
    curriculo_linkedin: 'Currículo & LinkedIn',
    entrevistas: 'Entrevistas de Emprego',
    tecnologia: 'Carreira em TI',
    carreira: 'Desenvolvimento Profissional',
    estudos: 'Estudos & Certificações',
    estudos_e_ferramentas: 'Estudos & Ferramentas',
    direitos: 'Direitos Trabalhistas',
    cidadania_digital: 'Cidadania Digital',
    produtividade: 'Produtividade',
    acessibilidade: 'Acessibilidade & Inclusão',
    empreendedorismo: 'Empreendedorismo',
    academico: 'Vida Acadêmica & Lattes',
    dicas: 'Dicas Práticas'
  };

  function escapeHTML(str) {
    if (str === null || str === undefined) return '';
    return String(str)
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#39;');
  }

  function sanitizeImageUrl(url) {
    if (!url || typeof url !== 'string') return '';
    const trimmed = url.trim();
    if (!trimmed) return '';
    if (trimmed.startsWith('/')) return trimmed;
    try {
      const parsed = new URL(trimmed);
      return (parsed.protocol === 'https:' || parsed.protocol === 'http:') ? parsed.href : '';
    } catch {
      return '';
    }
  }

  function formatDateBR(dateStr) {
    if (!dateStr) return '';
    const parsed = new Date(String(dateStr).replace(' ', 'T'));
    if (Number.isNaN(parsed.getTime())) return '';
    return parsed.toLocaleDateString('pt-BR', { day: '2-digit', month: 'short', year: 'numeric' });
  }

  function getArticleUrl(post) {
    if (post && post.slug) {
      return '/artigo/' + encodeURIComponent(String(post.slug));
    }
    if (post && post.id) {
      return '/blog?artigo=' + encodeURIComponent(String(post.id));
    }
    return '/blog';
  }

  function getVisibleCount() {
    if (window.innerWidth >= 1024) return 3;
    if (window.innerWidth >= 640) return 2;
    return 1;
  }

  function filterAndSortPosts(rawPosts) {
    if (!Array.isArray(rawPosts)) return [];
    const nowMs = Date.now();
    return rawPosts
      .filter((p) => {
        if (!p || typeof p !== 'object') return false;
        const pub = p.is_published;
        if (pub === 0 || pub === '0' || pub === false) return false;
        if (p.status && String(p.status).toLowerCase() !== 'published') return false;
        const dt = p.published_at || p.created_at;
        if (dt) {
          const ts = Date.parse(String(dt).replace(' ', 'T'));
          if (!Number.isNaN(ts) && ts > nowMs) return false;
        }
        return true;
      })
      .sort((a, b) => {
        const ta = Date.parse(String(a.published_at || a.created_at || '').replace(' ', 'T')) || 0;
        const tb = Date.parse(String(b.published_at || b.created_at || '').replace(' ', 'T')) || 0;
        if (tb !== ta) return tb - ta;
        return (Number(b.id) || 0) - (Number(a.id) || 0);
      })
      .slice(0, 8);
  }

  function buildSkeletonHTML(count = 3) {
    let html = '';
    for (let i = 0; i < count; i++) {
      html += `
        <div class="vpt-blog-slide bg-white dark:bg-slate-900 rounded-xl border border-stone-200 dark:border-slate-700 overflow-hidden animate-pulse" aria-hidden="true">
          <div class="w-full h-44 bg-stone-200 dark:bg-slate-800"></div>
          <div class="p-4 sm:p-5 space-y-3">
            <div class="h-4 w-24 bg-stone-200 dark:bg-slate-800 rounded"></div>
            <div class="h-5 w-11/12 bg-stone-200 dark:bg-slate-800 rounded"></div>
            <div class="h-4 w-full bg-stone-100 dark:bg-slate-800/70 rounded"></div>
            <div class="h-4 w-2/3 bg-stone-100 dark:bg-slate-800/70 rounded"></div>
            <div class="pt-3 border-t border-stone-100 dark:border-slate-800 flex justify-between">
              <div class="h-3.5 w-20 bg-stone-200 dark:bg-slate-800 rounded"></div>
              <div class="h-3.5 w-20 bg-stone-200 dark:bg-slate-800 rounded"></div>
            </div>
          </div>
        </div>
      `;
    }
    return html;
  }

  function buildArticleCardHTML(post) {
    const href = getArticleUrl(post);
    const title = escapeHTML(post.title || 'Artigo do Blog');
    const excerpt = escapeHTML(post.excerpt || '');
    const catKey = String(post.category || '').trim();
    const catLabel = escapeHTML(CATEGORY_LABELS[catKey] || catKey);
    const rawDate = post.published_at || post.created_at || '';
    const dateLabel = formatDateBR(rawDate);
    const isoDate = rawDate ? escapeHTML(String(rawDate).slice(0, 10)) : '';
    const imgUrl = sanitizeImageUrl(post.cover_image);

    const mediaBlock = imgUrl
      ? `<a href="${href}" tabindex="-1" aria-hidden="true" class="block relative w-full h-44 bg-stone-100 dark:bg-slate-800 overflow-hidden">
           <img
             src="${escapeHTML(imgUrl)}"
             alt="${title}"
             width="640"
             height="360"
             loading="lazy"
             decoding="async"
             class="w-full h-full object-cover group-hover:scale-[1.04] transition-transform duration-500"
             onerror="this.parentElement.innerHTML='<div class=\\'w-full h-full flex items-center justify-center bg-[#f4efe4] dark:bg-slate-800 text-[#002776] dark:text-blue-300\\'><svg class=\\'w-10 h-10 opacity-40\\' viewBox=\\'0 0 24 24\\' fill=\\'none\\' stroke=\\'currentColor\\' stroke-width=\\'2\\'><path d=\\'M2 3h6a4 4 0 0 1 4 4v14a3 3 0 0 0-3-3H2z\\'/><path d=\\'M22 3h-6a4 4 0 0 0-4 4v14a3 3 0 0 1 3-3h7z\\'/></svg></div>'"
           >
           <div class="absolute inset-x-0 bottom-0 h-16 bg-gradient-to-t from-slate-950/60 via-slate-950/15 to-transparent pointer-events-none"></div>
           ${catLabel ? `<span class="absolute left-3 bottom-2.5 inline-block text-[10px] font-extrabold uppercase tracking-wider px-2.5 py-0.5 rounded-md bg-white/95 dark:bg-slate-900/95 text-[#006827] dark:text-emerald-300 border border-stone-200/90 dark:border-slate-700 shadow-sm">${catLabel}</span>` : ''}
         </a>`
      : `<a href="${href}" tabindex="-1" aria-hidden="true" class="block relative w-full h-44 bg-[#f4efe4] dark:bg-slate-800 flex items-center justify-center text-[#002776] dark:text-blue-300">
           <i data-lucide="book-open" class="w-10 h-10 opacity-40" aria-hidden="true"></i>
           ${catLabel ? `<span class="absolute left-3 bottom-2.5 inline-block text-[10px] font-extrabold uppercase tracking-wider px-2.5 py-0.5 rounded-md bg-white/95 dark:bg-slate-900/95 text-[#006827] dark:text-emerald-300 border border-stone-200/90 dark:border-slate-700 shadow-sm">${catLabel}</span>` : ''}
         </a>`;

    return `
      <article class="vpt-blog-slide bg-white dark:bg-slate-900 rounded-xl border border-stone-200/90 dark:border-slate-700 border-b-2 border-b-stone-300/90 dark:border-b-slate-600 hover:border-[#008031] dark:hover:border-emerald-500 overflow-hidden flex flex-col justify-between group">
        <div>
          ${mediaBlock}
          <div class="p-4 sm:p-5 space-y-2">
            <h3 class="font-editorial text-base sm:text-lg font-bold text-slate-900 dark:text-white leading-snug line-clamp-2">
              <a href="${href}" class="hover:text-[#008031] dark:hover:text-emerald-400 transition-colors focus:outline-none focus:underline">${title}</a>
            </h3>
            ${excerpt ? `<p class="text-xs text-slate-600 dark:text-slate-300 leading-relaxed line-clamp-2">${excerpt}</p>` : ''}
          </div>
        </div>
        <div class="px-4 sm:p-5 sm:py-3.5 py-3 bg-stone-50/60 dark:bg-slate-800/30 border-t border-stone-100 dark:border-slate-800 flex items-center justify-between gap-2 text-xs">
          ${dateLabel ? `<time datetime="${isoDate}" class="text-slate-500 dark:text-slate-400 font-medium tabular-nums">${escapeHTML(dateLabel)}</time>` : '<span></span>'}
          <a href="${href}" class="inline-flex items-center gap-1 font-extrabold text-[#002776] dark:text-blue-400 hover:text-[#008031] dark:hover:text-emerald-400 group-hover:underline">
            <span>Ler artigo</span>
            <i data-lucide="arrow-right" class="w-3.5 h-3.5 group-hover:translate-x-0.5 transition-transform" aria-hidden="true"></i>
          </a>
        </div>
      </article>
    `;
  }

  function initHomeBlogCarousel() {
    const section = document.getElementById('home-blog-carousel-section');
    const track = document.getElementById('home-blog-carousel-track');
    const statusBox = document.getElementById('home-blog-carousel-status');
    const pauseBtn = document.getElementById('home-blog-pause-btn');
    const prevBtn = document.getElementById('home-blog-prev-btn');
    const nextBtn = document.getElementById('home-blog-next-btn');
    const dotsWrap = document.getElementById('home-blog-carousel-dots');
    const counterEl = document.getElementById('home-blog-carousel-counter');
    const controlsWrap = document.getElementById('home-blog-carousel-controls');

    if (!section || !track) return;

    let posts = [];
    let currentPage = 0;
    let autoplayTimer = null;
    let animFrameId = null;
    let isPaused = false;
    let userPaused = false;

    const AUTOPLAY_INTERVAL_MS = 4200;
    const SLIDE_DURATION_MS = 850;
    const prefersReducedMotion = () => Boolean(window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches);

    function updatePauseBtnUI() {
      if (!pauseBtn) return;
      const effectivelyPaused = userPaused || prefersReducedMotion();
      pauseBtn.setAttribute('aria-pressed', String(effectivelyPaused));
      pauseBtn.setAttribute('aria-label', effectivelyPaused ? 'Retomar rotação automática dos artigos' : 'Pausar rotação automática dos artigos');
      pauseBtn.setAttribute('title', effectivelyPaused ? 'Retomar rotação automática' : 'Pausar rotação automática');
      pauseBtn.innerHTML = `<i data-lucide="${effectivelyPaused ? 'play' : 'pause'}" class="w-4 h-4" aria-hidden="true"></i>`;
      if (window.lucide && typeof window.lucide.createIcons === 'function') {
        window.lucide.createIcons({ root: pauseBtn });
      }
    }

    function easeInOutCubic(t) {
      return t < 0.5 ? 4 * t * t * t : 1 - Math.pow(-2 * t + 2, 3) / 2;
    }

    function smoothScrollTo(targetLeft, durationMs) {
      if (animFrameId) {
        cancelAnimationFrame(animFrameId);
        animFrameId = null;
      }

      if (durationMs <= 0 || prefersReducedMotion()) {
        track.scrollLeft = targetLeft;
        return;
      }

      const startLeft = track.scrollLeft;
      const distance = targetLeft - startLeft;
      if (Math.abs(distance) < 1) {
        track.scrollLeft = targetLeft;
        return;
      }

      const prevSnap = track.style.scrollSnapType;
      const prevBehavior = track.style.scrollBehavior;
      track.style.scrollSnapType = 'none';
      track.style.scrollBehavior = 'auto';

      let startTime = null;
      function step(now) {
        if (startTime === null) startTime = now;
        const elapsed = now - startTime;
        const progress = Math.min(1, elapsed / durationMs);
        track.scrollLeft = startLeft + distance * easeInOutCubic(progress);

        if (progress < 1) {
          animFrameId = requestAnimationFrame(step);
        } else {
          animFrameId = null;
          track.style.scrollSnapType = prevSnap;
          track.style.scrollBehavior = prevBehavior;
        }
      }

      animFrameId = requestAnimationFrame(step);
    }

    function stopAutoplay() {
      if (autoplayTimer) {
        clearInterval(autoplayTimer);
        autoplayTimer = null;
      }
    }

    function startAutoplay() {
      stopAutoplay();
      updatePauseBtnUI();
      if (userPaused || prefersReducedMotion() || posts.length <= getVisibleCount()) return;
      autoplayTimer = setInterval(() => {
        if (isPaused || userPaused || prefersReducedMotion() || document.hidden) return;
        const totalPages = getTotalPages();
        if (totalPages <= 1) return;
        const next = (currentPage + 1) % totalPages;
        goToPage(next, true);
      }, AUTOPLAY_INTERVAL_MS);
    }

    function getTotalPages() {
      const visible = getVisibleCount();
      return Math.max(1, Math.ceil(posts.length / visible));
    }

    function updateControlsUI() {
      if (!posts.length) {
        if (controlsWrap) controlsWrap.classList.add('hidden');
        if (dotsWrap) dotsWrap.innerHTML = '';
        if (counterEl) counterEl.textContent = '';
        return;
      }

      const visible = getVisibleCount();
      const totalPages = getTotalPages();
      if (currentPage >= totalPages) currentPage = totalPages - 1;

      if (controlsWrap) {
        controlsWrap.classList.toggle('hidden', totalPages <= 1);
      }

      if (prevBtn) {
        prevBtn.disabled = currentPage <= 0;
        prevBtn.setAttribute('aria-disabled', String(currentPage <= 0));
      }
      if (nextBtn) {
        nextBtn.disabled = currentPage >= totalPages - 1;
        nextBtn.setAttribute('aria-disabled', String(currentPage >= totalPages - 1));
      }

      if (counterEl) {
        const startItem = currentPage * visible + 1;
        const endItem = Math.min(posts.length, (currentPage + 1) * visible);
        counterEl.textContent = `${startItem}–${endItem} de ${posts.length}`;
      }

      if (dotsWrap) {
        if (totalPages <= 1) {
          dotsWrap.innerHTML = '';
          return;
        }
        let dotsHtml = '';
        for (let i = 0; i < totalPages; i++) {
          const isActive = i === currentPage;
          dotsHtml += `<button type="button" data-carousel-page="${i}" aria-label="Ir para página ${i + 1} de ${totalPages}" aria-selected="${isActive ? 'true' : 'false'}" tabindex="${isActive ? '0' : '-1'}" role="tab" class="w-7 h-7 inline-flex items-center justify-center rounded-full cursor-pointer focus-visible:outline-none"><span aria-hidden="true" class="block h-2 rounded-full transition-[width,background-color] duration-200 ${isActive ? 'w-6 bg-[#008031] dark:bg-emerald-400' : 'w-2 bg-stone-400 dark:bg-slate-500 hover:bg-stone-500'}"></span></button>`;
        }
        dotsWrap.innerHTML = dotsHtml;
      }
    }

    function goToPage(pageIndex, fromAutoplay = false) {
      const totalPages = getTotalPages();
      const target = Math.max(0, Math.min(totalPages - 1, pageIndex));
      currentPage = target;

      const slides = track.querySelectorAll('.vpt-blog-slide');
      const visible = getVisibleCount();
      const targetSlide = slides[target * visible];
      if (targetSlide) {
        smoothScrollTo(targetSlide.offsetLeft - track.offsetLeft, SLIDE_DURATION_MS);
      }
      updateControlsUI();
      if (!fromAutoplay) startAutoplay();
    }

    function syncPageFromScroll() {
      const slides = track.querySelectorAll('.vpt-blog-slide');
      if (!slides.length) return;
      const visible = getVisibleCount();
      const slideWidth = slides[0].getBoundingClientRect().width + 16;
      if (slideWidth <= 0) return;
      const approxIndex = Math.round(track.scrollLeft / slideWidth);
      const newPage = Math.max(0, Math.min(getTotalPages() - 1, Math.floor((approxIndex + 0.4) / visible)));
      if (newPage !== currentPage) {
        currentPage = newPage;
        updateControlsUI();
      }
    }

    function showErrorState() {
      track.classList.add('hidden');
      if (controlsWrap) controlsWrap.classList.add('hidden');
      if (dotsWrap) dotsWrap.innerHTML = '';
      if (statusBox) {
        statusBox.classList.remove('hidden');
        statusBox.innerHTML = `
          <div class="p-6 rounded-xl bg-white dark:bg-slate-900 border border-stone-200 dark:border-slate-700 text-center space-y-2.5">
            <p class="text-sm font-semibold text-slate-700 dark:text-slate-200">Não foi possível carregar os artigos mais recentes agora.</p>
            <div class="flex flex-wrap items-center justify-center gap-3">
              <button type="button" id="home-blog-retry-btn" class="px-4 py-2 rounded-lg bg-[#008031] hover:bg-[#006827] text-white text-xs font-bold transition-colors cursor-pointer">Tentar novamente</button>
              <a href="/blog" class="text-xs font-bold text-[#002776] dark:text-blue-400 hover:underline">Acessar o Blog completo</a>
            </div>
          </div>
        `;
        document.getElementById('home-blog-retry-btn')?.addEventListener('click', loadPosts);
      }
    }

    function showEmptyState() {
      track.classList.add('hidden');
      if (controlsWrap) controlsWrap.classList.add('hidden');
      if (dotsWrap) dotsWrap.innerHTML = '';
      if (statusBox) {
        statusBox.classList.remove('hidden');
        statusBox.innerHTML = `
          <div class="p-6 rounded-xl bg-white dark:bg-slate-900 border border-stone-200 dark:border-slate-700 text-center space-y-2">
            <p class="text-sm font-semibold text-slate-700 dark:text-slate-200">Nenhum artigo publicado disponível no momento.</p>
            <a href="/blog" class="inline-block text-xs font-bold text-[#002776] dark:text-blue-400 hover:underline">Ir para o Blog de Carreira &rarr;</a>
          </div>
        `;
      }
    }

    async function loadPosts() {
      if (statusBox) {
        statusBox.classList.add('hidden');
        statusBox.innerHTML = '';
      }
      track.classList.remove('hidden');
      track.innerHTML = buildSkeletonHTML(getVisibleCount());

      try {
        const res = await fetch(API_URL, { headers: { Accept: 'application/json' } });
        if (!res.ok) throw new Error('HTTP ' + res.status);
        const data = await res.json();
        const raw = Array.isArray(data) ? data : (data && Array.isArray(data.posts) ? data.posts : []);
        posts = filterAndSortPosts(raw);

        if (!posts.length) {
          showEmptyState();
          return;
        }

        currentPage = 0;
        track.innerHTML = posts.map(buildArticleCardHTML).join('');
        if (window.lucide && typeof window.lucide.createIcons === 'function') {
          window.lucide.createIcons({ root: track });
        }
        updateControlsUI();
        startAutoplay();
      } catch (_err) {
        stopAutoplay();
        showErrorState();
      }
    }

    pauseBtn?.addEventListener('click', () => {
      userPaused = !userPaused;
      if (userPaused) {
        stopAutoplay();
        updatePauseBtnUI();
      } else {
        startAutoplay();
      }
    });

    prevBtn?.addEventListener('click', () => goToPage(currentPage - 1));
    nextBtn?.addEventListener('click', () => goToPage(currentPage + 1));

    dotsWrap?.addEventListener('click', (e) => {
      const btn = e.target.closest('[data-carousel-page]');
      if (!btn) return;
      const idx = Number(btn.getAttribute('data-carousel-page'));
      if (!Number.isNaN(idx)) goToPage(idx);
    });

    dotsWrap?.addEventListener('keydown', (e) => {
      const totalPages = getTotalPages();
      if (totalPages <= 1) return;
      let targetIdx = null;
      if (e.key === 'ArrowRight') targetIdx = (currentPage + 1) % totalPages;
      else if (e.key === 'ArrowLeft') targetIdx = (currentPage - 1 + totalPages) % totalPages;
      else if (e.key === 'Home') targetIdx = 0;
      else if (e.key === 'End') targetIdx = totalPages - 1;
      if (targetIdx !== null) {
        e.preventDefault();
        e.stopPropagation();
        goToPage(targetIdx);
        const targetDot = dotsWrap.querySelector(`[data-carousel-page="${targetIdx}"]`);
        if (targetDot) targetDot.focus();
      }
    });

    section.addEventListener('keydown', (e) => {
      if (e.key === 'ArrowLeft') {
        e.preventDefault();
        goToPage(currentPage - 1);
      } else if (e.key === 'ArrowRight') {
        e.preventDefault();
        goToPage(currentPage + 1);
      } else if (e.key === 'Home') {
        e.preventDefault();
        goToPage(0);
      } else if (e.key === 'End') {
        e.preventDefault();
        goToPage(getTotalPages() - 1);
      }
    });

    let scrollTimer = null;
    track.addEventListener('scroll', () => {
      if (animFrameId) return;
      if (scrollTimer) clearTimeout(scrollTimer);
      scrollTimer = setTimeout(syncPageFromScroll, 80);
    }, { passive: true });

    section.addEventListener('mouseenter', () => { isPaused = true; });
    section.addEventListener('mouseleave', () => { isPaused = false; });
    section.addEventListener('focusin', () => { isPaused = true; });
    section.addEventListener('focusout', (e) => {
      if (!section.contains(e.relatedTarget)) isPaused = false;
    });
    track.addEventListener('pointerdown', () => {
      if (animFrameId) {
        cancelAnimationFrame(animFrameId);
        animFrameId = null;
        track.style.scrollSnapType = '';
        track.style.scrollBehavior = '';
      }
      isPaused = true;
    }, { passive: true });
    track.addEventListener('pointerup', () => { isPaused = false; startAutoplay(); }, { passive: true });
    track.addEventListener('pointercancel', () => { isPaused = false; }, { passive: true });

    document.addEventListener('visibilitychange', () => {
      if (document.hidden) stopAutoplay();
      else startAutoplay();
    });

    let resizeTimer = null;
    window.addEventListener('resize', () => {
      if (resizeTimer) clearTimeout(resizeTimer);
      resizeTimer = setTimeout(() => {
        updateControlsUI();
        startAutoplay();
      }, 120);
    });

    loadPosts();
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initHomeBlogCarousel);
  } else {
    initHomeBlogCarousel();
  }
})();
