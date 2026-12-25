(function () {
  'use strict';

  let allConcursos = [];
  let statusFilter = 'ativos';
  let sphereFilter = 'all';
  let eduFilter = 'all';
  let searchFilter = '';

  const EDU_LABELS = {
    medio: 'Nível Médio',
    superior: 'Nível Superior',
    medio_superior: 'Médio e Superior'
  };

  const SPHERE_LABELS = {
    federal: 'Federal',
    estadual: 'Estadual',
    municipal: 'Municipal'
  };

  function escapeHTML(str) {
    return String(str || '')
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#39;');
  }

  function norm(str) {
    return String(str || '')
      .normalize('NFD')
      .replace(/[\u0300-\u036f]/g, '')
      .toLowerCase()
      .trim();
  }

  function formatBR(iso) {
    const m = String(iso || '').match(/^(\d{4})-(\d{2})-(\d{2})/);
    return m ? `${m[3]}/${m[2]}/${m[1]}` : '';
  }

  function resolveConcursoImage(item) {
    const raw = String((item && item.image_url) || '').trim();
    if (raw.startsWith('/assets/') || /^https?:\/\//i.test(raw)) {
      return raw;
    }
    const slug = String((item && item.slug) || '').toLowerCase().replace(/[^a-z0-9-]/g, '');
    return slug ? `/assets/concursos/${encodeURIComponent(slug)}.jpg` : '/assets/concursos/default.jpg';
  }

  function resolveEffective(item) {
    const copy = Object.assign({}, item);
    const today = new Date().toISOString().slice(0, 10);
    const regMatch = String(copy.registration_end || '').match(/^(\d{4}-\d{2}-\d{2})/);
    const regIso = regMatch ? regMatch[1] : null;
    let eff = copy.effective_status || copy.status || 'previsto';
    if (regIso && regIso < today) eff = 'encerrado';
    copy.effective_status = eff;
    return copy;
  }

  function initDarkMode() {
    const btn = document.getElementById('btn-dark-mode-toggle');
    const icon = document.getElementById('dark-mode-icon');
    const isDark = localStorage.getItem('vpt_theme') === 'dark';
    if (isDark) {
      document.documentElement.classList.add('dark');
      if (icon) icon.setAttribute('data-lucide', 'sun');
    }
    if (btn) {
      btn.addEventListener('click', () => {
        const darkNow = document.documentElement.classList.toggle('dark');
        localStorage.setItem('vpt_theme', darkNow ? 'dark' : 'light');
        if (icon) icon.setAttribute('data-lucide', darkNow ? 'sun' : 'moon');
        if (window.lucide) window.lucide.createIcons();
      });
    }
  }

  function renderConcursos() {
    const grid = document.getElementById('concursos-grid');
    const empty = document.getElementById('concursos-empty-state');
    const badge = document.getElementById('concursos-count-badge');
    if (!grid) return;

    const tokens = searchFilter ? norm(searchFilter).split(/\s+/).filter(Boolean) : [];

    const filtered = allConcursos.filter(item => {
      const eff = item.effective_status || 'previsto';
      if (statusFilter === 'ativos') {
        if (eff !== 'aberto' && eff !== 'previsto') return false;
      } else if (statusFilter !== 'all' && eff !== statusFilter) {
        return false;
      }
      if (sphereFilter !== 'all' && item.sphere !== sphereFilter) return false;
      if (eduFilter !== 'all' && item.education !== eduFilter) return false;
      if (tokens.length > 0) {
        const hay = norm(`${item.title} ${item.organ} ${item.board} ${item.uf} ${item.summary} ${(item.skills || []).join(' ')}`);
        if (!tokens.every(t => hay.includes(t))) return false;
      }
      return true;
    });

    if (badge) {
      badge.textContent = `${filtered.length} concurso${filtered.length === 1 ? '' : 's'}`;
    }

    if (filtered.length === 0) {
      grid.replaceChildren();
      if (empty) empty.classList.remove('hidden');
      return;
    }
    if (empty) empty.classList.add('hidden');

    grid.innerHTML = filtered.map(c => {
      const eff = c.effective_status;
      const isOpen = eff === 'aberto';
      const isClosed = eff === 'encerrado';
      const detailUrl = `/concurso/${encodeURIComponent(c.slug)}`;
      const regBR = formatBR(c.registration_end);
      const badgeCls = isOpen
        ? 'bg-emerald-50 text-[#00702a] border-emerald-200 dark:bg-emerald-950/50 dark:text-emerald-300 dark:border-emerald-800'
        : isClosed
        ? 'bg-slate-100 text-slate-600 border-slate-300 dark:bg-slate-700 dark:text-slate-300'
        : 'bg-amber-50 text-amber-800 border-amber-200 dark:bg-amber-950/50 dark:text-amber-300 dark:border-amber-800';
      const badgeLabel = isOpen ? 'Inscrições Abertas' : isClosed ? 'Encerrado' : 'Previsto';
      const imgUrl = resolveConcursoImage(c);
      const skillsHtml = (c.skills || []).slice(0, 3).map(s => `<span class="px-2 py-0.5 rounded-md text-[10px] font-bold bg-slate-100 dark:bg-slate-700 text-slate-700 dark:text-slate-200">${escapeHTML(s)}</span>`).join('');

      return `
        <article class="group bg-white dark:bg-slate-800 rounded-2xl overflow-hidden border border-slate-200/80 dark:border-slate-700 shadow-sm hover:shadow-xl transition-all flex flex-col justify-between">
          <div>
            <a href="${detailUrl}" class="block relative h-40 overflow-hidden bg-slate-100 dark:bg-slate-900">
              <img src="${escapeHTML(imgUrl)}" alt="${escapeHTML(c.title)}" width="640" height="360" loading="lazy" decoding="async" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300">
              <div class="absolute inset-0 bg-gradient-to-t from-slate-950/75 via-slate-950/20 to-transparent"></div>
              <div class="absolute top-3 left-3 right-3 flex items-center justify-between gap-2">
                <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold border shadow-xs ${badgeCls}">${badgeLabel}</span>
                <span class="px-2 py-0.5 rounded-md text-[10px] font-bold bg-slate-900/75 text-white backdrop-blur-xs">${escapeHTML(SPHERE_LABELS[c.sphere] || 'Nacional')} • ${escapeHTML(c.uf || 'Nacional')}</span>
              </div>
            </a>
            <div class="p-5 space-y-3">
              <div>
                <h3 class="text-base font-black text-slate-900 dark:text-white leading-snug mb-1">
                  <a href="${detailUrl}" class="hover:text-[#002776] dark:hover:text-blue-400 hover:underline">${escapeHTML(c.title)}</a>
                </h3>
                <p class="text-xs font-bold text-[#002776] dark:text-blue-300">${escapeHTML(c.organ)}</p>
              </div>
              <div class="text-xs text-slate-600 dark:text-slate-300 space-y-1">
                <div><strong>Banca:</strong> ${escapeHTML(c.board || 'A definir')} • <strong>Escolaridade:</strong> ${escapeHTML(EDU_LABELS[c.education] || 'Médio/Superior')}</div>
                <div><strong>Vagas:</strong> ${escapeHTML(c.vacancies || 'A definir')}</div>
                ${regBR ? `<div class="tabular-nums"><strong>Inscrições até:</strong> ${regBR}${isOpen && c.days_left !== null ? ` (${c.days_left}d)` : ''}</div>` : ''}
              </div>
              <p class="text-xs text-slate-600 dark:text-slate-300 line-clamp-2 leading-relaxed">${escapeHTML(c.summary)}</p>
              ${skillsHtml ? `<div class="flex flex-wrap gap-1.5">${skillsHtml}</div>` : ''}
            </div>
          </div>
          <div class="px-5 pb-5 pt-3 border-t border-slate-100 dark:border-slate-700 flex items-center gap-2">
            <a href="${detailUrl}" class="flex-1 py-2.5 px-4 rounded-xl bg-[#002776] hover:bg-[#001a4e] text-white text-xs font-black text-center inline-flex items-center justify-center gap-1.5">
              <span>Ver Detalhes e Cursos</span>
              <i data-lucide="arrow-right" class="w-3.5 h-3.5"></i>
            </a>
          </div>
        </article>
      `;
    }).join('');

    if (window.lucide) window.lucide.createIcons({ root: grid });
  }

  async function loadRelatedCourses() {
    const section = document.getElementById('concursos-related-courses-section');
    const grid = document.getElementById('concursos-related-courses-grid');
    if (!section || !grid) return;

    try {
      const res = await fetch('/api/courses.php?action=list');
      if (!res.ok) return;
      const raw = (await res.text()).replace(/^\uFEFF/, '');
      const parsed = JSON.parse(raw);
      const list = Array.isArray(parsed) ? parsed : (parsed && Array.isArray(parsed.courses) ? parsed.courses : []);
      const picked = list
        .filter(c => c && c.isActive && c.id && c.title && (c.category === 'concursos' || /concurso|direito|portugues|administracao/i.test(`${c.title} ${c.category}`)))
        .sort((a, b) => ((b.category === 'concursos' ? 1 : 0) - (a.category === 'concursos' ? 1 : 0)) || ((b.hasFreeCertificate ? 1 : 0) - (a.hasFreeCertificate ? 1 : 0)))
        .slice(0, 4);

      if (picked.length === 0) return;

      grid.innerHTML = picked.map(c => {
        const url = `/curso/${encodeURIComponent(c.id)}`;
        const isFree = c.certificateStatus === 'free' || Boolean(c.hasFreeCertificate);
        const hours = Number(c.workloadHours) || 0;
        const rawImg = String(c.imageUrl || '').trim();
        const imgUrl = (rawImg.startsWith('https://') || rawImg.startsWith('/assets/')) ? rawImg : '/assets/og-banner.jpg';
        return `
          <article class="group bg-white dark:bg-slate-800 rounded-2xl overflow-hidden border border-slate-200 dark:border-slate-700 shadow-xs hover:shadow-md transition-all flex flex-col justify-between">
            <div>
              <a href="${url}" data-track-event="related_course_click" data-track-label="${escapeHTML(c.id)}" class="block relative h-36 bg-slate-100 dark:bg-slate-900 overflow-hidden">
                <img src="${escapeHTML(imgUrl)}" alt="${escapeHTML(c.title)}" width="600" height="338" loading="lazy" decoding="async" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300">
              </a>
              <div class="p-5">
                <div class="flex items-center justify-between gap-2 mb-2">
                  <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold border ${isFree ? 'bg-emerald-50 text-[#00702a] border-emerald-200' : 'bg-slate-100 text-slate-700 border-slate-200'}">${isFree ? 'Certificado Grátis' : 'Aulas Grátis'}</span>
                  ${hours > 0 ? `<span class="text-[11px] font-semibold text-slate-500 tabular-nums">${hours}h</span>` : ''}
                </div>
                <h3 class="text-sm font-extrabold text-slate-900 dark:text-white line-clamp-2 mb-1">
                  <a href="${url}" data-track-event="related_course_click" data-track-label="${escapeHTML(c.id)}" class="hover:text-[#00702a] hover:underline">${escapeHTML(c.title)}</a>
                </h3>
                <p class="text-xs font-semibold text-slate-500">${escapeHTML(c.providerTag || c.provider || '')}</p>
              </div>
            </div>
            <a href="${url}" data-track-event="related_course_click" data-track-label="${escapeHTML(c.id)}" class="mx-5 mb-5 pt-2.5 border-t border-slate-100 dark:border-slate-700 text-xs font-bold text-[#00702a] hover:underline inline-flex items-center justify-between">
              <span>Ver curso grátis</span>
              <i data-lucide="arrow-right" class="w-3.5 h-3.5"></i>
            </a>
          </article>
        `;
      }).join('');
      section.classList.remove('hidden');
      if (window.lucide) window.lucide.createIcons({ root: section });
    } catch (e) {}
  }

  async function init() {
    initDarkMode();

    const searchInput = document.getElementById('concursos-search-input');
    const sphereSel = document.getElementById('concursos-filter-sphere');
    const eduSel = document.getElementById('concursos-filter-education');
    const resetBtn = document.getElementById('concursos-reset-btn');

    if (searchInput) {
      searchInput.addEventListener('input', () => {
        searchFilter = searchInput.value.trim();
        renderConcursos();
      });
    }
    if (sphereSel) {
      sphereSel.addEventListener('change', () => {
        sphereFilter = sphereSel.value;
        renderConcursos();
      });
    }
    if (eduSel) {
      eduSel.addEventListener('change', () => {
        eduFilter = eduSel.value;
        renderConcursos();
      });
    }
    document.querySelectorAll('.concurso-status-pill').forEach(pill => {
      pill.addEventListener('click', () => {
        document.querySelectorAll('.concurso-status-pill').forEach(p => {
          p.classList.remove('bg-[#002776]', 'text-white');
          p.classList.add('bg-white', 'text-slate-700', 'border', 'border-slate-200');
        });
        pill.classList.add('bg-[#002776]', 'text-white');
        pill.classList.remove('bg-white', 'text-slate-700');
        statusFilter = pill.dataset.status || 'ativos';
        renderConcursos();
      });
    });
    if (resetBtn) {
      resetBtn.addEventListener('click', () => {
        statusFilter = 'ativos';
        sphereFilter = 'all';
        eduFilter = 'all';
        searchFilter = '';
        if (searchInput) searchInput.value = '';
        if (sphereSel) sphereSel.value = 'all';
        if (eduSel) eduSel.value = 'all';
        renderConcursos();
      });
    }

    loadRelatedCourses();

    try {
      const res = await fetch('/api/concursos.php?action=list&status=all');
      if (res.ok) {
        const raw = (await res.text()).replace(/^\uFEFF/, '');
        const data = JSON.parse(raw);
        if (data && data.success && Array.isArray(data.concursos)) {
          allConcursos = data.concursos.map(resolveEffective);
          renderConcursos();
        }
      }
    } catch (e) {}
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', init);
  } else {
    init();
  }
})();
