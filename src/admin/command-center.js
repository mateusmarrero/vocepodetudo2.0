/**
 * Centro de Comando Administrativo — Você Pode Tudo
 * Paleta de Comandos (Ctrl+K), Ações Rápidas, Sincronização 1-Clique,
 * Monitor de Saúde do Sistema, Tema Escuro e Persistência de Aba.
 */
(function initAdminCommandCenter() {
  'use strict';

  const THEME_STORAGE_KEY = 'vpt_admin_dark_mode';
  const LAST_TAB_KEY = 'vpt_admin_last_tab';

  function getVPT() {
    return window.VPTAdmin || {};
  }

  function toast(msg, type = 'info') {
    const vpt = getVPT();
    if (typeof vpt.showToast === 'function') {
      vpt.showToast(msg, type);
    } else if (typeof window.showToast === 'function') {
      window.showToast(msg, type);
    }
  }

  function getToken() {
    const vpt = getVPT();
    return (vpt.state && vpt.state.token) || localStorage.getItem('vpt_admin_token') || sessionStorage.getItem('vpt_admin_token') || '';
  }

  function getApiBase() {
    const vpt = getVPT();
    return vpt.API_BASE || './api';
  }

  function esc(str) {
    const vpt = getVPT();
    if (typeof vpt.escapeHTML === 'function') return vpt.escapeHTML(str);
    return String(str || '')
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;');
  }

  // =========================================================================
  // 1. TEMA ESCURO / CLARO DO PAINEL ADMIN
  // =========================================================================
  function applyAdminTheme(isDark) {
    const body = document.body;
    if (!body) return;
    body.classList.toggle('admin-dark', isDark);
    const btn = document.getElementById('admin-theme-toggle-btn');
    if (btn) {
      btn.setAttribute('aria-pressed', isDark ? 'true' : 'false');
      btn.title = isDark ? 'Mudar para Tema Claro' : 'Mudar para Tema Escuro';
      btn.innerHTML = isDark
        ? '<i data-lucide="sun" class="w-3.5 h-3.5 text-amber-400"></i><span class="hidden sm:inline">Claro</span>'
        : '<i data-lucide="moon" class="w-3.5 h-3.5 text-slate-600"></i><span class="hidden sm:inline">Escuro</span>';
      if (window.lucide && window.lucide.createIcons) {
        window.lucide.createIcons({ root: btn });
      }
    }
  }

  function setupAdminThemeToggle() {
    let savedDark = false;
    try {
      savedDark = localStorage.getItem(THEME_STORAGE_KEY) === '1';
    } catch (_) {}
    applyAdminTheme(savedDark);

    const btn = document.getElementById('admin-theme-toggle-btn');
    if (btn) {
      btn.addEventListener('click', () => {
        const nextDark = !document.body.classList.contains('admin-dark');
        applyAdminTheme(nextDark);
        try {
          localStorage.setItem(THEME_STORAGE_KEY, nextDark ? '1' : '0');
        } catch (_) {}
      });
    }
  }

  // =========================================================================
  // 2. PERSISTÊNCIA DA ÚLTIMA ABA ACESSADA
  // =========================================================================
  function setupTabPersistence() {
    if (typeof window.switchAdminTab === 'function' && !window.__vptWrappedSwitchTab) {
      const origSwitch = window.switchAdminTab;
      window.switchAdminTab = function wrappedSwitchAdminTab(tabBtnId, sectionId) {
        const res = origSwitch.apply(this, arguments);
        if (tabBtnId && sectionId) {
          try {
            sessionStorage.setItem(LAST_TAB_KEY, JSON.stringify({ tabBtnId, sectionId }));
          } catch (_) {}
        }
        return res;
      };
      window.__vptWrappedSwitchTab = true;
    }

    document.addEventListener('click', (e) => {
      const btn = e.target && e.target.closest ? e.target.closest('.tab-nav-btn') : null;
      if (!btn || !btn.id) return;
      const sectionId = btn.id.replace('tab-btn-', 'section-');
      if (document.getElementById(sectionId)) {
        try {
          sessionStorage.setItem(LAST_TAB_KEY, JSON.stringify({ tabBtnId: btn.id, sectionId }));
        } catch (_) {}
      }
    });

    // Restaura última aba se o painel já estiver visível após login
    try {
      const raw = sessionStorage.getItem(LAST_TAB_KEY);
      if (raw) {
        const parsed = JSON.parse(raw);
        if (parsed && parsed.tabBtnId && parsed.sectionId && parsed.tabBtnId !== 'tab-btn-overview') {
          const btn = document.getElementById(parsed.tabBtnId);
          const sec = document.getElementById(parsed.sectionId);
          if (btn && sec && !btn.classList.contains('hidden')) {
            setTimeout(() => {
              if (typeof window.switchAdminTab === 'function') {
                window.switchAdminTab(parsed.tabBtnId, parsed.sectionId);
              }
            }, 120);
          }
        }
      }
    } catch (_) {}
  }

  // =========================================================================
  // 3. SINCRONIZAÇÃO 1-CLIQUE & MONITOR DE SAÚDE DO SISTEMA
  // =========================================================================
  async function runLiveSync(type, btn) {
    const token = getToken();
    if (!token) {
      toast('Faça login como administrador para sincronizar.', 'warning');
      return;
    }
    const endpoint = type === 'courses' ? `${getApiBase()}/courses_sync.php` : `${getApiBase()}/jobs_sync.php`;
    const label = type === 'courses' ? 'Cursos' : 'Vagas';
    const origHtml = btn ? btn.innerHTML : '';

    if (btn) {
      btn.disabled = true;
      btn.innerHTML = `<i data-lucide="loader-2" class="w-3.5 h-3.5 animate-spin"></i><span>Sincronizando ${label}...</span>`;
      if (window.lucide) window.lucide.createIcons({ root: btn });
    }

    try {
      const res = await fetch(endpoint, {
        method: 'POST',
        headers: {
          'Authorization': `Bearer ${token}`,
          'Content-Type': 'application/json'
        }
      });
      const data = await res.json().catch(() => ({}));
      if (!res.ok || data.error) {
        throw new Error(data.error || `HTTP ${res.status}`);
      }

      if (type === 'courses') {
        const staged = data.staged_for_review ?? 0;
        const dup = data.already_known_or_duplicate ?? 0;
        toast(`Cursos sincronizados: ${staged} novos na curadoria (${dup} já catalogados).`, 'success');
      } else {
        const imp = data.imported_count ?? 0;
        const tot = data.total_jobs ?? 0;
        toast(`Vagas sincronizadas: +${imp} importadas (total ativo: ${tot}).`, 'success');
      }
    } catch (err) {
      toast(`Erro ao sincronizar ${label}: ${err.message}`, 'error');
    } finally {
      if (btn) {
        btn.disabled = false;
        btn.innerHTML = origHtml;
        if (window.lucide) window.lucide.createIcons({ root: btn });
      }
    }
  }

  async function runSystemHealthCheck() {
    const drawer = document.getElementById('admin-health-results');
    const grid = document.getElementById('admin-health-grid');
    const btn = document.getElementById('quick-action-health');
    if (!drawer || !grid) return;

    drawer.classList.remove('hidden');
    grid.innerHTML = '<div class="col-span-full text-xs text-slate-500 font-semibold py-2 flex items-center gap-2"><i data-lucide="loader-2" class="w-4 h-4 animate-spin text-[#002776]"></i>Verificando endpoints e arquivos críticos ao vivo...</div>';
    if (window.lucide) window.lucide.createIcons({ root: drawer });
    if (btn) btn.disabled = true;

    const targets = [
      { label: 'API Cursos', url: './api/courses.php' },
      { label: 'API Vagas', url: './api/jobs.php' },
      { label: 'API Blog', url: './api/blog.php' },
      { label: 'Analytics', url: './api/analytics.php?action=summary' },
      { label: 'Robots.txt', url: './robots.txt', method: 'HEAD' },
      { label: 'Sitemap.xml', url: './sitemap.xml', method: 'HEAD' },
      { label: 'Favicon.ico', url: './favicon.ico', method: 'HEAD' },
      { label: 'Service Worker', url: './sw.js', method: 'HEAD' }
    ];

    const results = await Promise.all(targets.map(async (t) => {
      const start = performance.now();
      try {
        const res = await fetch(t.url, { method: t.method || 'GET', cache: 'no-store' });
        const ms = Math.round(performance.now() - start);
        return { label: t.label, ok: res.ok, status: res.status, ms };
      } catch (e) {
        const ms = Math.round(performance.now() - start);
        return { label: t.label, ok: false, status: 'ERR', ms };
      }
    }));

    grid.innerHTML = results.map(r => {
      const badgeCls = r.ok
        ? 'bg-emerald-50 border-emerald-200 text-emerald-800'
        : 'bg-rose-50 border-rose-200 text-rose-800';
      const dotCls = r.ok ? 'bg-emerald-500' : 'bg-rose-500';
      return `
        <div class="flex items-center justify-between px-3 py-2 rounded-xl border ${badgeCls} text-xs">
          <div class="flex items-center gap-2 font-bold">
            <span class="w-2 h-2 rounded-full ${dotCls}"></span>
            <span>${esc(r.label)}</span>
          </div>
          <div class="font-mono text-[11px] font-black">${esc(String(r.status))} · ${r.ms}ms</div>
        </div>
      `;
    }).join('');

    const okCount = results.filter(r => r.ok).length;
    toast(`Diagnóstico concluído: ${okCount}/${results.length} serviços online.`, okCount === results.length ? 'success' : 'warning');
    if (btn) btn.disabled = false;
  }

  function injectQuickControlBar() {
    const overviewSection = document.getElementById('section-overview');
    if (!overviewSection || document.getElementById('admin-quick-control-bar')) return;

    const bar = document.createElement('div');
    bar.id = 'admin-quick-control-bar';
    bar.className = 'bg-white border border-slate-200 rounded-2xl p-4 shadow-sm space-y-3';
    bar.innerHTML = `
      <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-3">
        <div class="flex items-center gap-2.5">
          <div class="w-9 h-9 rounded-xl bg-[#002776]/10 text-[#002776] flex items-center justify-center flex-shrink-0">
            <i data-lucide="zap" class="w-4 h-4"></i>
          </div>
          <div>
            <h3 class="text-xs font-black uppercase tracking-wider text-slate-800">Central de Ações Rápidas & Controles</h3>
            <p class="text-[11px] text-slate-500 font-medium">Atalhos operacionais de 1 clique e diagnóstico em tempo real · Pressione <kbd class="px-1.5 py-0.5 bg-slate-100 border border-slate-300 rounded text-[10px] font-black">Ctrl+K</kbd> para navegar</p>
          </div>
        </div>
        <div class="flex flex-wrap items-center gap-2">
          <button type="button" id="quick-action-new-course" class="viewer-hide inline-flex items-center gap-1.5 px-3 py-2 rounded-xl text-xs font-bold bg-[#009639] hover:bg-[#007a2e] text-white shadow-xs transition-all cursor-pointer">
            <i data-lucide="plus-circle" class="w-3.5 h-3.5"></i>
            <span>Novo Curso</span>
          </button>
          <button type="button" id="quick-action-new-blog" class="viewer-hide inline-flex items-center gap-1.5 px-3 py-2 rounded-xl text-xs font-bold bg-[#002776] hover:bg-[#001a4e] text-white shadow-xs transition-all cursor-pointer">
            <i data-lucide="pen-square" class="w-3.5 h-3.5"></i>
            <span>Novo Artigo</span>
          </button>
          <button type="button" id="quick-action-sync-courses" class="viewer-hide inline-flex items-center gap-1.5 px-3 py-2 rounded-xl text-xs font-bold bg-amber-50 hover:bg-amber-100 text-amber-900 border border-amber-300 transition-all cursor-pointer">
            <i data-lucide="sparkles" class="w-3.5 h-3.5 text-amber-600"></i>
            <span>Sincronizar Cursos</span>
          </button>
          <button type="button" id="quick-action-sync-jobs" class="viewer-hide inline-flex items-center gap-1.5 px-3 py-2 rounded-xl text-xs font-bold bg-blue-50 hover:bg-blue-100 text-blue-900 border border-blue-200 transition-all cursor-pointer">
            <i data-lucide="briefcase" class="w-3.5 h-3.5 text-blue-600"></i>
            <span>Sincronizar Vagas</span>
          </button>
          <button type="button" id="quick-action-health" class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl text-xs font-bold bg-slate-100 hover:bg-slate-200 text-slate-700 border border-slate-300 transition-all cursor-pointer">
            <i data-lucide="heart-pulse" class="w-3.5 h-3.5 text-emerald-600"></i>
            <span>Verificar Saúde</span>
          </button>
        </div>
      </div>
      <div id="admin-health-results" class="hidden pt-3 border-t border-slate-100">
        <div class="flex items-center justify-between mb-2">
          <span class="text-[11px] font-black uppercase tracking-wider text-slate-500">Status Ao Vivo dos Serviços & SEO</span>
          <button type="button" id="admin-health-close" class="text-[11px] font-bold text-slate-400 hover:text-slate-700 cursor-pointer">Ocultar</button>
        </div>
        <div id="admin-health-grid" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-2"></div>
      </div>
    `;

    const firstChild = overviewSection.firstElementChild;
    if (firstChild && firstChild.nextSibling) {
      overviewSection.insertBefore(bar, firstChild.nextSibling);
    } else {
      overviewSection.prepend(bar);
    }

    if (window.lucide && window.lucide.createIcons) {
      window.lucide.createIcons({ root: bar });
    }

    document.getElementById('quick-action-new-course')?.addEventListener('click', () => {
      document.getElementById('tab-btn-courses')?.click();
      setTimeout(() => document.getElementById('open-add-course-btn')?.click(), 80);
    });

    document.getElementById('quick-action-new-blog')?.addEventListener('click', () => {
      document.getElementById('tab-btn-blog')?.click();
      setTimeout(() => document.getElementById('open-add-blog-btn')?.click(), 80);
    });

    const syncCoursesBtn = document.getElementById('quick-action-sync-courses');
    syncCoursesBtn?.addEventListener('click', () => runLiveSync('courses', syncCoursesBtn));

    const syncJobsBtn = document.getElementById('quick-action-sync-jobs');
    syncJobsBtn?.addEventListener('click', () => runLiveSync('jobs', syncJobsBtn));

    document.getElementById('quick-action-health')?.addEventListener('click', runSystemHealthCheck);
    document.getElementById('admin-health-close')?.addEventListener('click', () => {
      document.getElementById('admin-health-results')?.classList.add('hidden');
    });
  }

  // =========================================================================
  // 4. PALETA DE COMANDOS GLOBAL (Ctrl+K)
  // =========================================================================
  function collectCommandItems() {
    const items = [];
    document.querySelectorAll('.tab-nav-btn').forEach(btn => {
      if (btn.classList.contains('hidden')) return;
      const labelEl = btn.querySelector('span');
      const label = labelEl ? labelEl.textContent.trim() : btn.textContent.trim();
      const desc = btn.getAttribute('title') || 'Abrir módulo administrativo';
      items.push({
        id: btn.id,
        label,
        desc,
        category: 'Aba',
        run: () => btn.click()
      });
    });

    items.push(
      {
        id: 'cmd-new-course',
        label: 'Cadastrar Novo Curso',
        desc: 'Abrir formulário de criação de curso oficial',
        category: 'Ação',
        run: () => document.getElementById('quick-action-new-course')?.click()
      },
      {
        id: 'cmd-sync-courses',
        label: 'Sincronizar Robô de Cursos',
        desc: 'Executar busca automática de novos cursos agora',
        category: 'Ação',
        run: () => document.getElementById('quick-action-sync-courses')?.click()
      },
      {
        id: 'cmd-sync-jobs',
        label: 'Sincronizar Robô de Vagas',
        desc: 'Importar novas vagas de emprego para o mural',
        category: 'Ação',
        run: () => document.getElementById('quick-action-sync-jobs')?.click()
      },
      {
        id: 'cmd-health',
        label: 'Verificar Saúde do Sistema',
        desc: 'Testar APIs, sitemap.xml, robots.txt e favicon.ico ao vivo',
        category: 'Diagnóstico',
        run: () => {
          document.getElementById('tab-btn-overview')?.click();
          runSystemHealthCheck();
        }
      },
      {
        id: 'cmd-theme',
        label: 'Alternar Tema Claro / Escuro',
        desc: 'Mudar aparência do painel administrativo',
        category: 'Preferência',
        run: () => document.getElementById('admin-theme-toggle-btn')?.click()
      }
    );
    return items;
  }

  function setupCommandPalette() {
    if (document.getElementById('admin-command-palette-modal')) return;

    const modal = document.createElement('div');
    modal.id = 'admin-command-palette-modal';
    modal.className = 'hidden fixed inset-0 z-[100] bg-slate-950/60 backdrop-blur-xs flex items-start justify-center pt-[12vh] px-4';
    modal.innerHTML = `
      <div class="bg-white w-full max-w-xl rounded-2xl shadow-2xl border border-slate-200 overflow-hidden">
        <div class="flex items-center gap-2.5 px-4 py-3 border-b border-slate-200">
          <i data-lucide="search" class="w-4 h-4 text-[#002776]"></i>
          <input id="admin-cmd-input" type="text" placeholder="Buscar aba, ferramenta ou ação (ex: cursos, vagas, seo, backup)..." class="w-full text-sm font-medium text-slate-900 placeholder:text-slate-400 focus:outline-none bg-transparent" autocomplete="off">
          <kbd class="px-1.5 py-0.5 text-[10px] font-black bg-slate-100 text-slate-500 border border-slate-300 rounded">ESC</kbd>
        </div>
        <div id="admin-cmd-list" class="max-h-80 overflow-y-auto p-2 space-y-1"></div>
      </div>
    `;
    document.body.appendChild(modal);
    if (window.lucide && window.lucide.createIcons) {
      window.lucide.createIcons({ root: modal });
    }

    const input = document.getElementById('admin-cmd-input');
    const listEl = document.getElementById('admin-cmd-list');
    let filtered = [];
    let activeIdx = 0;

    function renderList(query = '') {
      const q = query.trim().toLowerCase();
      const all = collectCommandItems();
      filtered = q
        ? all.filter(it => it.label.toLowerCase().includes(q) || it.desc.toLowerCase().includes(q) || it.category.toLowerCase().includes(q))
        : all;
      activeIdx = 0;

      if (filtered.length === 0) {
        listEl.innerHTML = '<div class="px-3 py-6 text-center text-xs text-slate-400 font-semibold">Nenhum módulo ou ação encontrado.</div>';
        return;
      }

      listEl.innerHTML = filtered.map((it, idx) => `
        <button type="button" data-cmd-idx="${idx}" class="w-full flex items-center justify-between gap-3 px-3 py-2.5 rounded-xl text-left transition-colors cursor-pointer ${idx === activeIdx ? 'bg-[#002776] text-white' : 'hover:bg-slate-100 text-slate-800'}">
          <div class="min-w-0">
            <div class="text-xs font-black truncate">${esc(it.label)}</div>
            <div class="text-[11px] truncate ${idx === activeIdx ? 'text-blue-100' : 'text-slate-500'}">${esc(it.desc)}</div>
          </div>
          <span class="px-2 py-0.5 rounded-full text-[9px] font-black uppercase flex-shrink-0 ${idx === activeIdx ? 'bg-white/20 text-white' : 'bg-slate-200 text-slate-700'}">${esc(it.category)}</span>
        </button>
      `).join('');

      listEl.querySelectorAll('button[data-cmd-idx]').forEach(btn => {
        btn.addEventListener('click', () => {
          const i = Number(btn.getAttribute('data-cmd-idx'));
          closePalette();
          if (filtered[i]) filtered[i].run();
        });
      });
    }

    function openPalette() {
      modal.classList.remove('hidden');
      input.value = '';
      renderList('');
      setTimeout(() => input.focus(), 20);
    }

    function closePalette() {
      modal.classList.add('hidden');
    }

    input.addEventListener('input', () => renderList(input.value));
    input.addEventListener('keydown', (e) => {
      if (e.key === 'ArrowDown') {
        e.preventDefault();
        if (filtered.length) activeIdx = (activeIdx + 1) % filtered.length;
        updateActiveHighlight();
      } else if (e.key === 'ArrowUp') {
        e.preventDefault();
        if (filtered.length) activeIdx = (activeIdx - 1 + filtered.length) % filtered.length;
        updateActiveHighlight();
      } else if (e.key === 'Enter') {
        e.preventDefault();
        if (filtered[activeIdx]) {
          closePalette();
          filtered[activeIdx].run();
        }
      } else if (e.key === 'Escape') {
        closePalette();
      }
    });

    function updateActiveHighlight() {
      listEl.querySelectorAll('button[data-cmd-idx]').forEach((btn, idx) => {
        const isAct = idx === activeIdx;
        btn.className = `w-full flex items-center justify-between gap-3 px-3 py-2.5 rounded-xl text-left transition-colors cursor-pointer ${isAct ? 'bg-[#002776] text-white' : 'hover:bg-slate-100 text-slate-800'}`;
        if (isAct) btn.scrollIntoView({ block: 'nearest' });
      });
    }

    modal.addEventListener('click', (e) => {
      if (e.target === modal) closePalette();
    });

    document.getElementById('admin-cmd-open-btn')?.addEventListener('click', openPalette);

    document.addEventListener('keydown', (e) => {
      if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k') {
        e.preventDefault();
        if (modal.classList.contains('hidden')) openPalette();
        else closePalette();
      } else if (e.key === 'Escape' && !modal.classList.contains('hidden')) {
        closePalette();
      }
    });
  }

  // =========================================================================
  // 5. NAVEGAÇÃO INFERIOR & FAB ESTILO APP ANDROID (MATERIAL 3)
  // =========================================================================
  function syncAndroidBottomNav(tabBtnId) {
    document.querySelectorAll('#admin-android-bottom-nav .android-nav-item[data-android-nav]').forEach(el => {
      const match = el.getAttribute('data-android-nav') === tabBtnId;
      el.classList.toggle('active', match);
    });
  }

  function setupAndroidAppShell() {
    const bottomNav = document.getElementById('admin-android-bottom-nav');
    if (bottomNav) {
      bottomNav.querySelectorAll('.android-nav-item[data-android-nav]').forEach(btn => {
        btn.addEventListener('click', () => {
          const tabId = btn.getAttribute('data-android-nav');
          const secId = btn.getAttribute('data-android-sec');
          if (typeof window.switchAdminTab === 'function') {
            window.switchAdminTab(tabId, secId);
          } else {
            document.getElementById(tabId)?.click();
          }
          syncAndroidBottomNav(tabId);
        });
      });

      document.getElementById('admin-android-more-btn')?.addEventListener('click', (e) => {
        if (typeof window.toggleAdminMobileMenu === 'function') {
          window.toggleAdminMobileMenu(e);
        } else {
          document.getElementById('admin-mobile-menu-toggle-btn')?.click();
        }
      });

      // Sincroniza quando qualquer aba é trocada
      if (typeof window.switchAdminTab === 'function' && !window.__vptAndroidSyncedSwitch) {
        const prev = window.switchAdminTab;
        window.switchAdminTab = function syncedSwitch(tabBtnId, sectionId) {
          const res = prev.apply(this, arguments);
          syncAndroidBottomNav(tabBtnId);
          return res;
        };
        window.__vptAndroidSyncedSwitch = true;
      }
    }

    const fab = document.getElementById('admin-android-fab');
    const fabMenu = document.getElementById('admin-android-fab-menu');
    const fabIcon = document.getElementById('admin-android-fab-icon');
    if (fab && fabMenu) {
      function closeFab() {
        fabMenu.classList.add('hidden');
        fabMenu.classList.remove('flex');
        fab.setAttribute('aria-expanded', 'false');
        if (fabIcon) fabIcon.style.transform = 'rotate(0deg)';
      }

      fab.addEventListener('click', (e) => {
        e.stopPropagation();
        const isHidden = fabMenu.classList.contains('hidden');
        if (isHidden) {
          fabMenu.classList.remove('hidden');
          fabMenu.classList.add('flex');
          fab.setAttribute('aria-expanded', 'true');
          if (fabIcon) fabIcon.style.transform = 'rotate(45deg)';
        } else {
          closeFab();
        }
      });

      document.getElementById('fab-action-course')?.addEventListener('click', () => {
        closeFab();
        document.getElementById('quick-action-new-course')?.click();
      });

      document.getElementById('fab-action-blog')?.addEventListener('click', () => {
        closeFab();
        document.getElementById('quick-action-new-blog')?.click();
      });

      document.getElementById('fab-action-search')?.addEventListener('click', () => {
        closeFab();
        document.getElementById('admin-cmd-open-btn')?.click();
      });

      document.addEventListener('click', (e) => {
        if (!e.target.closest || !e.target.closest('#admin-android-fab-wrap')) {
          closeFab();
        }
      });
    }
  }

  function init() {
    setupAdminThemeToggle();
    injectQuickControlBar();
    setupCommandPalette();
    setupTabPersistence();
    setupAndroidAppShell();
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', init);
  } else {
    init();
  }
})();
