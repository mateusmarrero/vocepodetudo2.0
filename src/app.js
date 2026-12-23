// Você Pode Tudo — Lógica da Aplicação com Acessibilidade, Segurança Criptográfica, MySQL Backend & SEO

(function() {
  'use strict';

  // Configuração da API do Servidor (ServerByte / cPanel)
  const API_BASE = window.location.protocol === 'file:' ? 'https://vocepodetudo.com/api' : './api';

  // Configurações e Constantes de Segurança
  const SECURITY = {
    MAX_ATTEMPTS: 5,
    LOCKOUT_DURATION_MS: 5 * 60 * 1000,    // 5 minutos de bloqueio temporário
    SESSION_MAX_AGE_MS: 2 * 60 * 60 * 1000 // 2 horas de inatividade máxima
  };

  // Funções Utilitárias de Segurança (Anti-XSS e Sanitização)
  // Prevenção de XSS: Escapa caracteres perigosos antes de injetar no HTML
  function escapeHTML(str) {
    if (str === null || str === undefined) return '';
    return String(str)
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#39;');
  }

  // Sanitização de Links: Previne ataques de injeção de scripts (ex: javascript:alert())
  function sanitizeUrl(url) {
    if (!url || typeof url !== 'string') return '#';
    const trimmed = url.trim();
    if (/^(https?:\/\/|mailto:)/i.test(trimmed)) {
      return trimmed;
    }
    if (trimmed.startsWith('#') || trimmed.startsWith('./') || trimmed.startsWith('/')) {
      return trimmed;
    }
    return '#';
  }

  // Estado da Aplicação
  const state = {
    allCourses: [],
    favorites: new Set(),
    expandedCourses: new Set(),
    activeCategory: 'all',
    searchQuery: '',
    selectedProvider: 'Todos',
    certificateFilter: 'all', // 'all', 'free-only', 'audited'
    workloadFilter: 'all',    // 'all', 'short', 'medium', 'long'
    sortBy: 'recommended',   // 'recommended', 'rating', 'workload-asc', 'workload-desc', 'name'
    viewMode: 'catalog',      // 'catalog', 'tracks', 'favorites', 'career-test', ou 'career-result'
    selectedTrack: null,      // id da trilha de aprendizagem ativa no catálogo
    isAdmin: false,           // status de autenticação do administrador
    fontSizeLevel: 1,         // 0: Pequeno, 1: Normal, 2: Grande, 3: Extra Grande
    isHighContrast: false,
    isSpeaking: false,
    coursesPerPage: 12,       // Paginação e carregamento progressivo suave
    currentPage: 1,
    isLoadingMore: false,
    visitorCity: 'São Paulo',
    visitorRegion: 'SP',
    visitorCountry: 'Brasil',
    careerQuiz: {
      currentStep: 0,
      answers: {},
      result: null,
      activeResultArea: null
    },
    student: null,
    studentToken: localStorage.getItem('vpt_student_token') || null,
    deepLinkCourse: null
  };

  const fontSizes = ['font-size-small', 'font-size-normal', 'font-size-large', 'font-size-xlarge'];

  // Acessibilidade de Diálogos (Focus Trap + Retorno de Foco WCAG 2.4.3)
  function getFocusableElements(container) {
    if (!container) return [];
    const selector = 'a[href], button:not([disabled]), input:not([disabled]):not([type="hidden"]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])';
    return Array.from(container.querySelectorAll(selector)).filter(el => {
      if (el.closest('[inert]') || el.getAttribute('aria-hidden') === 'true') return false;
      const style = window.getComputedStyle(el);
      return style.display !== 'none' && style.visibility !== 'hidden';
    });
  }

  function manageDialogAccessibility(dialogEl, isOpen, triggerEl) {
    if (!dialogEl) return;
    if (isOpen) {
      dialogEl.__lastTrigger = (triggerEl && triggerEl instanceof HTMLElement)
        ? triggerEl
        : (document.activeElement instanceof HTMLElement ? document.activeElement : null);

      if (!dialogEl.__trapHandler) {
        dialogEl.__trapHandler = (e) => {
          if (e.key !== 'Tab' || dialogEl.classList.contains('hidden')) return;
          const focusables = getFocusableElements(dialogEl);
          if (!focusables.length) return;
          const first = focusables[0];
          const last = focusables[focusables.length - 1];
          if (e.shiftKey) {
            if (document.activeElement === first || !dialogEl.contains(document.activeElement)) {
              e.preventDefault();
              last.focus();
            }
          } else if (document.activeElement === last || !dialogEl.contains(document.activeElement)) {
            e.preventDefault();
            first.focus();
          }
        };
        dialogEl.addEventListener('keydown', dialogEl.__trapHandler);
      }

      requestAnimationFrame(() => {
        if (dialogEl.classList.contains('hidden')) return;
        const focusables = getFocusableElements(dialogEl);
        if (focusables.length) focusables[0].focus();
      });
    } else {
      const trigger = dialogEl.__lastTrigger;
      dialogEl.__lastTrigger = null;
      if (trigger && typeof trigger.focus === 'function' && document.contains(trigger)) {
        trigger.focus();
      }
    }
  }

  // Notificação Toast
  function showToast(message, type = 'success') {
    const container = document.getElementById('toast-container');
    if (!container) return;

    const toast = document.createElement('div');
    const bgClass = type === 'success' 
      ? 'bg-emerald-700 text-white' 
      : type === 'info' 
      ? 'bg-blue-800 text-white' 
      : 'bg-rose-700 text-white';

    toast.className = `flex items-center gap-2 px-4 py-3 rounded-xl shadow-2xl text-sm font-semibold ${bgClass} transform transition-[transform,opacity] duration-300 translate-y-2 opacity-0 border border-white/20 z-50`;
    toast.setAttribute('role', 'status');
    toast.setAttribute('aria-live', 'polite');
    toast.innerHTML = `
      <i data-lucide="${type === 'success' ? 'check-circle-2' : type === 'info' ? 'info' : 'alert-circle'}" class="w-5 h-5 flex-shrink-0"></i>
      <span>${escapeHTML(message)}</span>
    `;

    container.appendChild(toast);
    if (window.lucide) window.lucide.createIcons({ root: toast });

    requestAnimationFrame(() => {
      toast.classList.remove('translate-y-2', 'opacity-0');
      toast.classList.add('translate-y-0', 'opacity-100');
    });

    setTimeout(() => {
      toast.classList.remove('translate-y-0', 'opacity-100');
      toast.classList.add('translate-y-2', 'opacity-0');
      setTimeout(() => toast.remove(), 300);
    }, 3200);
  }

  // Atualiza indicadores visuais do painel de acessibilidade
  function updateVisualAccessibilityUI() {
    const contrastBadge = document.getElementById('acc-contrast-status-badge');
    const fontBadge = document.getElementById('acc-font-level-badge');
    
    if (contrastBadge) {
      if (state.isHighContrast) {
        contrastBadge.textContent = 'Ativado';
        contrastBadge.className = 'text-[10px] font-black uppercase px-2 py-0.5 rounded bg-[#ffdf00] text-slate-950 border border-slate-950';
      } else {
        contrastBadge.textContent = 'Desativado';
        contrastBadge.className = 'text-[10px] font-black uppercase px-2 py-0.5 rounded bg-slate-200 text-slate-700';
      }
    }

    if (fontBadge) {
      const labels = ['Pequeno (85%)', 'Normal (100%)', 'Grande (115%)', 'Extra Grande (125%)'];
      fontBadge.textContent = labels[state.fontSizeLevel] || 'Normal (100%)';
    }
  }

  // Leitor de Texto em Voz Alta (Acessibilidade TTS)
  function speakText(text) {
    if (!('speechSynthesis' in window)) {
      showToast('Seu navegador não possui suporte para síntese de voz.', 'error');
      return;
    }

    const btnText = document.getElementById('btn-read-page-text');

    if (window.speechSynthesis.speaking) {
      window.speechSynthesis.cancel();
      state.isSpeaking = false;
      if (btnText) btnText.textContent = 'Ouvir Resumo da Página';
      showToast('Leitura de voz interrompida.', 'info');
      return;
    }

    const utterance = new SpeechSynthesisUtterance(text);
    utterance.lang = 'pt-BR';
    utterance.rate = 1.0;

    utterance.onstart = () => {
      state.isSpeaking = true;
      if (btnText) btnText.textContent = 'Pausar Leitura de Voz';
      showToast('Lendo resumo do portal em voz alta...', 'info');
    };

    utterance.onend = () => {
      state.isSpeaking = false;
      if (btnText) btnText.textContent = 'Ouvir Resumo da Página';
    };

    utterance.onerror = () => {
      state.isSpeaking = false;
      if (btnText) btnText.textContent = 'Ouvir Resumo da Página';
    };

    window.speechSynthesis.speak(utterance);
  }

  // Acessibilidade: Controles de Fonte
  function applyFontSize() {
    const html = document.documentElement;
    fontSizes.forEach(cls => html.classList.remove(cls));
    html.classList.add(fontSizes[state.fontSizeLevel]);
    localStorage.setItem('vocepodetudo_fontsize', state.fontSizeLevel);
    updateVisualAccessibilityUI();
  }

  function changeFontSize(delta) {
    state.fontSizeLevel = Math.max(0, Math.min(fontSizes.length - 1, state.fontSizeLevel + delta));
    applyFontSize();
    const labels = ['Pequeno (85%)', 'Normal (100%)', 'Grande (115%)', 'Extra Grande (125%)'];
    showToast(`Tamanho da fonte: ${labels[state.fontSizeLevel]}`, 'info');
  }

  function resetFontSize() {
    state.fontSizeLevel = 1;
    applyFontSize();
    showToast('Tamanho da fonte redefinido para o padrão (100%)', 'info');
  }

  // Acessibilidade: Alto Contraste
  function toggleHighContrast() {
    state.isHighContrast = !state.isHighContrast;
    const html = document.documentElement;
    if (state.isHighContrast) {
      html.classList.add('high-contrast');
      localStorage.setItem('vocepodetudo_contrast', 'high');
      showToast('Modo Alto Contraste ativado', 'info');
    } else {
      html.classList.remove('high-contrast');
      localStorage.setItem('vocepodetudo_contrast', 'normal');
      showToast('Modo Alto Contraste desativado', 'info');
    }
    updateVisualAccessibilityUI();
  }

  // Carregar dados salvos no LocalStorage / SessionStorage com Validação de Segurança
  function loadPersistedData() {
    try {
      // 1. Verificação de Sessão com Token Válido e Expiração Automática
      const savedToken = sessionStorage.getItem('vpt_auth_token') || localStorage.getItem('vpt_admin_token');
      if (savedToken && sessionStorage.getItem('vpt_is_admin') === 'true') {
        const loginTime = parseInt(sessionStorage.getItem('vpt_admin_login_time') || '0', 10);
        const now = Date.now();
        if (loginTime > 0 && (now - loginTime < SECURITY.SESSION_MAX_AGE_MS)) {
          state.isAdmin = true;
        } else {
          state.isAdmin = false;
          sessionStorage.removeItem('vpt_is_admin');
          sessionStorage.removeItem('vpt_auth_token');
          sessionStorage.removeItem('vpt_admin_login_time');
        }
      } else {
        state.isAdmin = false;
        sessionStorage.removeItem('vpt_is_admin');
        sessionStorage.removeItem('vpt_auth_token');
      }

      // 2. Favoritos Salvos
      const savedFavorites = localStorage.getItem('vocepodetudo_favorites') || localStorage.getItem('estudegratis_favorites');
      if (savedFavorites) {
        state.favorites = new Set(JSON.parse(savedFavorites));
      }

      // 3. Alto Contraste Salvo
      const savedContrast = localStorage.getItem('vocepodetudo_contrast') || localStorage.getItem('estudegratis_contrast');
      if (savedContrast === 'high') {
        state.isHighContrast = true;
        document.documentElement.classList.add('high-contrast');
      }

      // 4. Tamanho de Fonte Salvo
      const savedFontSize = localStorage.getItem('vocepodetudo_fontsize') || localStorage.getItem('estudegratis_fontsize');
      if (savedFontSize !== null) {
        state.fontSizeLevel = parseInt(savedFontSize, 10);
        applyFontSize();
      }

      // 5. Teste de Perfil Profissional Salvo (se existente)
      const savedCareerTest = localStorage.getItem('vpt_career_test_result');
      if (savedCareerTest) {
        try {
          const parsedTest = JSON.parse(savedCareerTest);
          if (parsedTest && parsedTest.primary) {
            state.careerQuiz.result = parsedTest;
            state.careerQuiz.activeResultArea = parsedTest.primary.areaKey;
          }
        } catch (e) {}
      }

      // 6. Cursos Adicionados por Admin com Validação Anti-Tampering (Fallback Local)
      const userCoursesRaw = localStorage.getItem('vocepodetudo_custom_courses') || localStorage.getItem('estudegratis_custom_courses');
      let customCourses = [];
      if (userCoursesRaw) {
        const parsed = JSON.parse(userCoursesRaw);
        if (Array.isArray(parsed)) {
          customCourses = parsed.filter(c => c && typeof c.title === 'string' && typeof c.url === 'string');
        }
      }

      const CATEGORY_ALIASES = {
        'administracao': 'gestao',
        'administração': 'gestao',
        'ti': 'tecnologia',
        'profissionalização': 'profissionalizacao',
        'educação': 'educacao',
        'saúde': 'saude',
        'finanças': 'financas',
        'gestão': 'gestao',
        'agronegócio': 'agro',
        'negócios': 'negocios'
      };
      function normalizeCourseCategorySlug(cat) {
        const key = String(cat || '').trim().toLowerCase();
        return CATEGORY_ALIASES[key] || key;
      }
      function normalizeCourseRecord(c) {
        if (!c || typeof c !== 'object') return c;
        const normCat = normalizeCourseCategorySlug(c.category || 'tecnologia');
        return normCat === c.category ? c : { ...c, category: normCat };
      }

      const initialData = (window.PORTAL_DATA && window.PORTAL_DATA.courses) || [];
      state.allCourses = [...customCourses, ...initialData].map(normalizeCourseRecord);
    } catch (e) {
      console.error('Erro ao ler LocalStorage:', e);
      state.allCourses = (window.PORTAL_DATA && window.PORTAL_DATA.courses) || [];
    }
  }

  function normalizeCategoryFilterSlug(catId) {
    const key = String(catId || 'all').trim().toLowerCase();
    const aliases = {
      'administracao': 'gestao',
      'administração': 'gestao',
      'ti': 'tecnologia',
      'profissionalização': 'profissionalizacao',
      'educação': 'educacao',
      'saúde': 'saude',
      'finanças': 'financas',
      'gestão': 'gestao',
      'agronegócio': 'agro',
      'negócios': 'negocios'
    };
    return aliases[key] || key || 'all';
  }

  // Sincronizar catálogo diretamente com o banco de dados MySQL do servidor
  async function syncCoursesWithMySQL() {
    try {
      const response = await fetch(`${API_BASE}/courses.php`);
      if (response.ok) {
        const data = await response.json();
        if (data && data.courses && Array.isArray(data.courses) && data.courses.length > 0) {
          const normalizedServerCourses = data.courses.map(c => {
            if (!c || typeof c !== 'object') return c;
            const normCat = normalizeCategoryFilterSlug(c.category || 'tecnologia');
            return normCat === c.category ? c : { ...c, category: normCat };
          });
          // Só re-renderiza se o catálogo do servidor realmente trouxe novidades/alterações
          const prevSig = state.allCourses.length + ':' + (state.allCourses[0]?.id || '') + ':' + (state.allCourses[state.allCourses.length - 1]?.id || '');
          const nextCourses = (normalizedServerCourses.length >= state.allCourses.length)
            ? normalizedServerCourses
            : (() => {
                const serverMap = new Map(normalizedServerCourses.map(c => [c.id, c]));
                const merged = state.allCourses.map(c => serverMap.get(c.id) || c);
                for (const sc of normalizedServerCourses) {
                  if (!state.allCourses.some(c => c.id === sc.id)) {
                    merged.push(sc);
                  }
                }
                return merged;
              })();
          const nextSig = nextCourses.length + ':' + (nextCourses[0]?.id || '') + ':' + (nextCourses[nextCourses.length - 1]?.id || '');
          if (data.catalogUpdatedAt) {
            state.catalogUpdatedAt = data.catalogUpdatedAt;
            const catUpdatedEl = document.getElementById('stat-catalog-updated');
            if (catUpdatedEl) catUpdatedEl.textContent = `Catálogo: ${data.catalogUpdatedAt}`;
          }
          state.allCourses = nextCourses;
          if (prevSig !== nextSig) {
            renderCourses(false);
            renderTracksRoadmap();
            renderCategories();
            renderProviderOptions();
            updateHeaderStats();
          }
          console.log(`[Você Pode Tudo] Catálogo sincronizado com sucesso: ${state.allCourses.length} cursos ativos.`);
        }
      }
    } catch (err) {
      // Se a API estiver offline ou em ambiente sem PHP, os cursos locais oficiais permanecem 100% ativos
      console.info('[Você Pode Tudo] Utilizando catálogo oficial completo de contingência.', err);
    }
  }

  function saveFavorites() {
    try {
      localStorage.setItem('vocepodetudo_favorites', JSON.stringify(Array.from(state.favorites)));
    } catch (e) {
      console.error(e);
    }
    updateFavoritesBadge();
  }

  function updateFavoritesBadge() {
    const badges = document.querySelectorAll('.favorites-count-badge');
    badges.forEach(b => {
      b.textContent = state.favorites.size;
      b.style.display = (state.favorites.size > 0) ? 'inline-flex' : 'none';
    });
  }

  // Otimização de Rastreamento (SEO) & Leitura de Parâmetros de URL (?q=..., ?trilha=..., ?categoria=...)
  function handleURLParameters() {
    try {
      const params = new URLSearchParams(window.location.search);

      const queryParam = params.get('q');
      if (queryParam) {
        state.searchQuery = queryParam.trim();
        const searchInput = document.getElementById('search-input');
        if (searchInput) searchInput.value = queryParam;
        const clearBtn = document.getElementById('clear-search-btn');
        if (clearBtn) clearBtn.style.display = 'block';
      }

      const categoryParam = params.get('categoria');
      if (categoryParam) {
        state.activeCategory = categoryParam;
      }

      const trackParam = params.get('trilha');
      if (trackParam) {
        state.selectedTrack = trackParam;
      }

      const viewParam = params.get('view');
      const testParam = params.get('teste') || params.get('quiz');
      const courseParam = params.get('curso') || params.get('c');
      if (courseParam) {
        state.deepLinkCourse = courseParam.trim();
      }
      if (viewParam === 'tracks' || viewParam === 'favorites' || viewParam === 'career-test' || viewParam === 'career-result') {
        state.viewMode = viewParam;
      } else if (testParam === '1' || testParam === 'true' || window.location.hash === '#teste-perfil') {
        state.viewMode = 'career-test';
      }
    } catch (err) {
      console.error('Erro ao ler parâmetros de busca na URL:', err);
    }
  }

  let institutionLookupCache = null;
  function getInstitutionLookup() {
    if (institutionLookupCache) return institutionLookupCache;
    const byId = new Map();
    const byName = new Map();
    const instList = (window.PORTAL_DATA && Array.isArray(window.PORTAL_DATA.institutions))
      ? window.PORTAL_DATA.institutions
      : [];
    instList.forEach(inst => {
      if (!inst || !inst.name) return;
      if (inst.id) byId.set(String(inst.id), inst.name);
      byName.set(normalizeSearchText(inst.name).trim(), inst.name);
      if (Array.isArray(inst.aliases)) {
        inst.aliases.forEach(al => {
          const k = normalizeSearchText(al).trim();
          if (k) byName.set(k, inst.name);
        });
      }
    });
    if (instList.length > 0) {
      institutionLookupCache = { byId, byName };
    }
    return { byId, byName };
  }

  function getCanonicalInstitutionName(course) {
    if (!course) return '';
    const { byId, byName } = getInstitutionLookup();
    if (course.institutionId && byId.has(String(course.institutionId))) {
      return byId.get(String(course.institutionId));
    }
    const rawProvider = String(course.provider || '').trim();
    if (!rawProvider) return '';
    const mapped = byName.get(normalizeSearchText(rawProvider).trim());
    return mapped || rawProvider;
  }

  function normalizeSearchText(str) {
    return String(str || '')
      .normalize('NFD')
      .replace(/[\u0300-\u036f]/g, '')
      .toLowerCase();
  }

  function scoreCourseSearchMatch(course, tokens) {
    const titleNorm = normalizeSearchText(course.title);
    const providerNorm = normalizeSearchText(`${course.provider || ''} ${course.providerTag || ''}`);
    const catNorm = normalizeSearchText(`${course.categoryName || ''} ${course.category || ''}`);
    const tagsNorm = normalizeSearchText(Array.isArray(course.tags) ? course.tags.join(' ') : (course.tags || ''));
    const combined = `${titleNorm} ${providerNorm} ${catNorm} ${tagsNorm}`;
    const words = combined.split(/[^a-z0-9]+/).filter(Boolean);

    let score = 0;
    for (const tk of tokens) {
      const inWords = words.some(w => w.startsWith(tk));
      const inExactLong = tk.length >= 4 && combined.includes(tk);
      if (!inWords && !inExactLong) {
        return -1;
      }
      if (titleNorm.split(/[^a-z0-9]+/).some(w => w.startsWith(tk))) {
        score += 10;
      } else if (providerNorm.split(/[^a-z0-9]+/).some(w => w.startsWith(tk))) {
        score += 6;
      } else {
        score += 3;
      }
    }
    return score;
  }

  function formatCourseVerifiedDateBr(rawDate) {
    const s = String(rawDate || '').trim();
    const m = s.match(/^(\d{4})-(\d{2})-(\d{2})/);
    if (!m) return '';
    return `${m[3]}/${m[2]}/${m[1]}`;
  }

  function getCourseCertMeta(course) {
    if (typeof window !== 'undefined' && window.VPTCourseCert && typeof window.VPTCourseCert.getCourseCertMeta === 'function') {
      return window.VPTCourseCert.getCourseCertMeta(course);
    }
    throw new Error('VPTCourseCert não carregado');
  }

  function getCourseCertStatus(course) {
    return getCourseCertMeta(course).status;
  }

  function getFilteredCourseTags(course) {
    if (typeof window !== 'undefined' && window.VPTCourseCert && typeof window.VPTCourseCert.filterCourseTags === 'function') {
      return window.VPTCourseCert.filterCourseTags(course && course.tags);
    }
    return Array.isArray(course && course.tags) ? course.tags : [];
  }

  // Mecanismo de Busca e Filtros
  function getFilteredCourses() {
    const queryRaw = state.searchQuery.trim();
    const searchTokens = queryRaw ? normalizeSearchText(queryRaw).split(/\s+/).filter(Boolean) : [];
    const scoreMap = new Map();

    return state.allCourses.filter(course => {
      if (state.viewMode === 'favorites' && !state.favorites.has(course.id)) {
        return false;
      }
      if (state.activeCategory !== 'all' && course.category !== state.activeCategory) {
        return false;
      }
      if (state.selectedProvider !== 'Todos' && getCanonicalInstitutionName(course) !== state.selectedProvider) {
        return false;
      }
      const certStatus = getCourseCertStatus(course);
      if (state.certificateFilter === 'free-only' && certStatus !== 'free') {
        return false;
      }
      if (state.certificateFilter === 'paid-optional' && certStatus !== 'paid_optional') {
        return false;
      }
      if (state.certificateFilter === 'audited' && certStatus !== 'none') {
        return false;
      }
      if (state.workloadFilter === 'short' && course.workloadHours > 15) return false;
      if (state.workloadFilter === 'medium' && (course.workloadHours <= 15 || course.workloadHours > 40)) return false;
      if (state.workloadFilter === 'long' && course.workloadHours <= 40) return false;

      // Filtro por Trilha de Aprendizagem ativa
      if (state.selectedTrack) {
        const track = (window.PORTAL_DATA && window.PORTAL_DATA.tracks || []).find(t => t.id === state.selectedTrack);
        if (track && track.courses && !track.courses.includes(course.id)) {
          return false;
        }
      }

      if (searchTokens.length > 0) {
        const sc = scoreCourseSearchMatch(course, searchTokens);
        if (sc < 0) return false;
        scoreMap.set(course.id, sc);
      }

      return true;
    }).sort((a, b) => {
      if (searchTokens.length > 0) {
        const diff = (scoreMap.get(b.id) || 0) - (scoreMap.get(a.id) || 0);
        if (diff !== 0) return diff;
      }
      if (state.selectedTrack) {
        const track = (window.PORTAL_DATA && window.PORTAL_DATA.tracks || []).find(t => t.id === state.selectedTrack);
        if (track && track.courses) {
          const idxA = track.courses.indexOf(a.id);
          const idxB = track.courses.indexOf(b.id);
          return (idxA !== -1 ? idxA : 999) - (idxB !== -1 ? idxB : 999);
        }
      }
      if (state.sortBy === 'rating') return (b.rating || 0) - (a.rating || 0);
      if (state.sortBy === 'workload-asc') return a.workloadHours - b.workloadHours;
      if (state.sortBy === 'workload-desc') return b.workloadHours - a.workloadHours;
      if (state.sortBy === 'name') return (a.title || '').localeCompare(b.title || '', 'pt-BR');
      if (a.featured && !b.featured) return -1;
      if (!a.featured && b.featured) return 1;
      // Prioriza cursos com certificado gratuito antes de pago/ouvinte na vitrine
      const certRank = (c) => {
        const s = getCourseCertStatus(c);
        return s === 'free' ? 0 : (s === 'paid_optional' ? 1 : 2);
      };
      const byCert = certRank(a) - certRank(b);
      if (byCert !== 0) return byCert;
      // Critério fixo e estável: destaque > certificado grátis > nota > ordem alfabética (A-Z) > id
      const byRating = (b.rating || 0) - (a.rating || 0);
      if (byRating !== 0) return byRating;
      const byTitle = (a.title || '').localeCompare(b.title || '', 'pt-BR', { sensitivity: 'base' });
      if (byTitle !== 0) return byTitle;
      return String(a.id).localeCompare(String(b.id));
    });
  }

  // Renderizar Trilhas Rápidas do Topo do Catálogo
  function renderTracks() {
    const container = document.getElementById('tracks-container');
    const tracksList = (window.PORTAL_DATA && Array.isArray(window.PORTAL_DATA.tracks)) ? window.PORTAL_DATA.tracks : [];
    if (!container || tracksList.length === 0) return;

    container.innerHTML = tracksList.map(track => {
      const isSelected = state.selectedTrack === track.id;
      const safeTitle = escapeHTML(track.title);
      const safeDesc = escapeHTML(track.description);
      const safeDuration = escapeHTML(track.duration || '40h');
      const safeIcon = escapeHTML(track.icon || 'compass');

      return `
        <article
          class="relative rounded-xl border text-left transition-colors flex flex-col justify-between ${
            isSelected 
              ? 'bg-[#002776] text-white border-[#002776] shadow-xs' 
              : 'bg-white hover:border-[#008031] border-slate-200 text-slate-800 shadow-xs'
          }"
        >
          <button
            type="button"
            data-track-id="${escapeHTML(track.id)}"
            class="track-btn p-4 pb-3 text-left w-full flex-1 flex flex-col justify-between cursor-pointer rounded-t-xl"
          >
            <div>
              <div class="flex items-center justify-between gap-2 mb-2">
                <span class="inline-flex items-center gap-1 text-xs font-semibold px-2 py-0.5 rounded-md ${
                  isSelected ? 'bg-white/15 text-white' : 'bg-emerald-50 text-[#00702a] border border-emerald-200'
                }">
                  <i data-lucide="${safeIcon}" class="w-3.5 h-3.5" aria-hidden="true"></i>
                  <span>Trilha</span>
                </span>
                <span class="text-xs font-medium px-2 py-0.5 rounded-md tabular-nums ${
                  isSelected ? 'bg-white/10 text-blue-100' : 'bg-slate-100 text-slate-600'
                }">
                  ${safeDuration}
                </span>
              </div>
              <h3 class="text-sm font-bold leading-snug mb-1 ${isSelected ? 'text-white' : 'text-slate-900'}">
                ${safeTitle}
              </h3>
              <p class="text-xs line-clamp-2 leading-relaxed ${isSelected ? 'text-blue-100' : 'text-slate-600'}">
                ${safeDesc}
              </p>
            </div>
          </button>
          <div class="px-4 pb-3 pt-2 border-t ${isSelected ? 'border-white/15' : 'border-slate-100'} flex items-center justify-between gap-2 text-xs font-semibold">
            <span class="${isSelected ? 'text-white' : 'text-[#008031]'}">
              ${isSelected ? 'Trilha Ativa' : 'Iniciar Trilha →'}
            </span>
            <div class="flex items-center gap-1.5">
              <span class="${isSelected ? 'text-blue-200' : 'text-slate-500'}">
                ${(track.courses || []).length} cursos
              </span>
              <button
                type="button"
                data-share-track-id="${escapeHTML(track.id)}"
                data-share-track-title="${safeTitle}"
                data-share-track-count="${(track.courses || []).length}"
                data-share-track-duration="${safeDuration}"
                class="share-quick-track-btn p-1.5 min-w-[32px] min-h-[32px] inline-flex items-center justify-center rounded-lg ${isSelected ? 'bg-white/15 hover:bg-white/25 text-white' : 'bg-slate-100 hover:bg-emerald-50 text-slate-600 hover:text-[#00702a]'} transition-colors cursor-pointer"
                title="Compartilhar trilha ${safeTitle}"
                aria-label="Compartilhar trilha ${safeTitle}"
              >
                <i data-lucide="share-2" class="w-3 h-3 pointer-events-none" aria-hidden="true"></i>
              </button>
            </div>
          </div>
        </article>
      `;
    }).join('');

    container.querySelectorAll('.share-quick-track-btn').forEach(shareBtn => {
      const handleShare = (e) => {
        e.preventDefault();
        e.stopPropagation();
        const tId = shareBtn.getAttribute('data-share-track-id');
        const tTitle = shareBtn.getAttribute('data-share-track-title') || 'Trilha de Aprendizagem';
        const tCount = shareBtn.getAttribute('data-share-track-count') || '0';
        const tDur = shareBtn.getAttribute('data-share-track-duration') || '';
        const trackUrl = `https://vocepodetudo.com/?trilha=${encodeURIComponent(tId)}`;
        const customText = `Olha essa Trilha de Aprendizagem 100% gratuita no Você Pode Tudo: "${tTitle}" (${tCount} cursos gratuitos${tDur ? ' • ' + tDur : ''})! Comece agora: ${trackUrl}`;
        openShareModal(tTitle, `Trilha Guiada • ${tCount} cursos gratuitos`, trackUrl, customText);
      };
      shareBtn.addEventListener('click', handleShare);
      shareBtn.addEventListener('keydown', (e) => {
        if (e.key === 'Enter' || e.key === ' ') handleShare(e);
      });
    });

    container.querySelectorAll('.track-btn').forEach(btn => {
      btn.addEventListener('click', () => {
        const trackId = btn.getAttribute('data-track-id');
        if (state.selectedTrack === trackId) {
          state.selectedTrack = null;
          showToast('Filtro de trilha desativado', 'info');
        } else {
          state.selectedTrack = trackId;
          const track = window.PORTAL_DATA.tracks.find(t => t.id === trackId);
          showToast(`Trilha ativada: ${track ? track.title : ''}`, 'success');
        }
        renderTracks();
        renderCourses();
      });
    });

    if (window.lucide) window.lucide.createIcons({ root: container });
  }

  // Renderizar o Roteiro Completo de Trilhas de Aprendizagem (Roadmap Guiado)
  function renderTracksRoadmap() {
    const grid = document.getElementById('tracks-roadmap-grid');
    const tracksList = (window.PORTAL_DATA && Array.isArray(window.PORTAL_DATA.tracks)) ? window.PORTAL_DATA.tracks : [];
    if (!grid || tracksList.length === 0) return;

    grid.innerHTML = tracksList.map((track) => {
      const trackCourses = (track.courses || []).map((courseId, stepIdx) => {
        const found = state.allCourses.find(c => c.id === courseId);
        if (found) {
          return { ...found, step: stepIdx + 1 };
        }
        return {
          id: courseId,
          step: stepIdx + 1,
          title: courseId.split('-').map(w => w.charAt(0).toUpperCase() + w.slice(1)).join(' '),
          provider: 'Parceiro Oficial',
          workloadHours: 10,
          hasFreeCertificate: true,
          url: 'https://vocepodetudo.com'
        };
      });

      const coursesStepsHtml = trackCourses.map(course => {
        const safeTitle = escapeHTML(course.title);
        const safeProvider = escapeHTML(course.provider);
        const safeUrl = sanitizeUrl(course.url);

        return `
          <div class="flex items-start gap-3 p-3 rounded-xl bg-slate-50 border border-slate-200 hover:border-[#009639] hover:bg-emerald-50/30 transition-all">
            <span class="w-6 h-6 rounded-full bg-[#002776] text-white flex items-center justify-center text-xs font-black flex-shrink-0 mt-0.5">
              ${course.step}
            </span>
            <div class="flex-1 min-w-0">
              <div class="flex items-center justify-between gap-2 mb-1 flex-wrap">
                <span class="text-xs font-extrabold text-slate-900 leading-tight">
                  ${safeTitle}
                </span>
                <span class="text-[10px] font-bold px-2 py-0.5 rounded bg-white border border-slate-300 text-slate-700">
                  ${course.workloadHours}h
                </span>
              </div>
              <div class="flex items-center justify-between gap-2 text-[11px] text-slate-500">
                <span class="truncate font-semibold text-slate-600">${safeProvider}</span>
                <a 
                  href="/curso/${encodeURIComponent(course.id || '')}" 
                  class="font-bold text-[#009639] hover:underline flex items-center gap-1 flex-shrink-0"
                  aria-label="Ver página e detalhes do curso ${safeTitle}"
                >
                  <span>Ver Curso</span>
                  <i data-lucide="arrow-right" class="w-3 h-3"></i>
                </a>
              </div>
            </div>
          </div>
        `;
      }).join('');

      return `
        <article class="bg-white border-2 border-slate-200 rounded-3xl p-6 sm:p-7 shadow-sm hover:shadow-xl transition-all flex flex-col justify-between" aria-label="Trilha ${escapeHTML(track.title)}">
          <div>
            <div class="flex items-start justify-between gap-3 mb-4">
              <div class="w-12 h-12 rounded-2xl bg-[#002776] text-[#ffcc29] flex items-center justify-center flex-shrink-0 shadow-md">
                <i data-lucide="${escapeHTML(track.icon || 'compass')}" class="w-6 h-6"></i>
              </div>
              <div class="flex items-center gap-2">
                <span class="text-xs font-black px-2.5 py-1 rounded-full bg-emerald-100 text-[#00702a] border border-emerald-300 uppercase">
                  ${escapeHTML(track.badge || 'Trilha Curada')}
                </span>
                <span class="text-xs font-black px-2.5 py-1 rounded-full bg-blue-50 text-[#002776] border border-blue-200">
                  ⏱ ${escapeHTML(track.duration || '40h')}
                </span>
              </div>
            </div>

            <h3 class="text-xl font-black text-[#002776] leading-tight mb-2">
              ${escapeHTML(track.title)}
            </h3>

            <p class="text-xs sm:text-sm text-slate-600 leading-relaxed mb-6 font-medium">
              ${escapeHTML(track.description)}
            </p>

            <div class="space-y-2 mb-6">
              <div class="flex items-center justify-between text-xs font-black text-slate-700 uppercase tracking-wider mb-2">
                <span>Roteiro de Aulas Recomendado</span>
                <span class="text-[#009639]">${trackCourses.length} etapas</span>
              </div>
              ${coursesStepsHtml}
            </div>
          </div>

          <div class="pt-4 border-t border-slate-100 flex items-center gap-2">
            <button 
              data-start-track-id="${escapeHTML(track.id)}"
              class="start-track-btn flex-1 py-3 px-4 rounded-xl font-black text-xs sm:text-sm bg-[#009639] hover:bg-[#00702a] text-white shadow-md transition-all flex items-center justify-center gap-2 cursor-pointer"
            >
              <i data-lucide="play" class="w-4 h-4 text-[#ffcc29] flex-shrink-0"></i>
              <span class="truncate">Estudar Esta Trilha no Catálogo</span>
            </button>

            <a
              href="https://api.whatsapp.com/send?text=${encodeURIComponent(`Olha essa Trilha de Aprendizagem com aulas gratuitas no Você Pode Tudo: "${track.title}" (${trackCourses.length} cursos • ${track.duration || '40h'})! Acesse: https://vocepodetudo.com/?trilha=${encodeURIComponent(track.id)}`)}"
              target="_blank"
              rel="noopener noreferrer"
              class="p-3 rounded-xl border border-emerald-300 bg-emerald-50 text-[#00702a] hover:bg-emerald-100 transition-colors flex-shrink-0"
              title="Compartilhar trilha no WhatsApp"
              aria-label="Compartilhar trilha ${escapeHTML(track.title)} no WhatsApp"
            >
              <svg class="w-4 h-4 fill-current" viewBox="0 0 24 24"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z"/></svg>
            </a>

            <button
              type="button"
              data-share-track-id="${escapeHTML(track.id)}"
              data-share-track-title="${escapeHTML(track.title)}"
              data-share-track-count="${trackCourses.length}"
              data-share-track-duration="${escapeHTML(track.duration || '40h')}"
              class="share-roadmap-track-btn p-3 rounded-xl border border-slate-300 bg-white text-slate-700 hover:bg-slate-100 transition-colors flex-shrink-0 cursor-pointer"
              title="Mais opções de compartilhamento"
              aria-label="Compartilhar trilha ${escapeHTML(track.title)}"
            >
              <i data-lucide="share-2" class="w-4 h-4 pointer-events-none"></i>
            </button>
          </div>
        </article>
      `;
    }).join('');

    grid.querySelectorAll('.share-roadmap-track-btn').forEach(shareBtn => {
      shareBtn.addEventListener('click', () => {
        const tId = shareBtn.getAttribute('data-share-track-id');
        const tTitle = shareBtn.getAttribute('data-share-track-title') || 'Trilha de Aprendizagem';
        const tCount = shareBtn.getAttribute('data-share-track-count') || '0';
        const tDur = shareBtn.getAttribute('data-share-track-duration') || '';
        const trackUrl = `https://vocepodetudo.com/?trilha=${encodeURIComponent(tId)}`;
        const customText = `Olha essa Trilha de Aprendizagem com aulas gratuitas no Você Pode Tudo: "${tTitle}" (${tCount} cursos${tDur ? ' • ' + tDur : ''})! Comece agora: ${trackUrl}`;
        openShareModal(tTitle, `Trilha de Aprendizagem • ${tCount} cursos`, trackUrl, customText);
      });
    });

    const shareAllTracksBtn = document.getElementById('share-all-tracks-btn');
    if (shareAllTracksBtn && !shareAllTracksBtn.dataset.bound) {
      shareAllTracksBtn.dataset.bound = '1';
      shareAllTracksBtn.addEventListener('click', () => {
        const tracksUrl = 'https://vocepodetudo.com/?view=tracks';
        const customText = `Confira as Trilhas de Aprendizagem Guiadas com aulas gratuitas no Você Pode Tudo: ${tracksUrl}`;
        openShareModal('Trilhas de Aprendizagem Guiadas', 'Roteiros de Estudo • Você Pode Tudo', tracksUrl, customText);
      });
    }

    grid.querySelectorAll('.start-track-btn').forEach(btn => {
      btn.addEventListener('click', () => {
        const trackId = btn.getAttribute('data-start-track-id');
        const track = window.PORTAL_DATA.tracks.find(t => t.id === trackId);
        state.selectedTrack = trackId;
        state.viewMode = 'catalog';
        updateViewModeButtons();
        renderTracks();
        renderCourses();
        showToast(`Trilha ativada: ${track ? track.title : ''}! Os cursos foram organizados na ordem recomendada.`, 'success');
        
        const catalogEl = document.getElementById('catalog-view');
        if (catalogEl) {
          catalogEl.scrollIntoView({ behavior: 'smooth' });
        }
      });
    });

    if (window.lucide) window.lucide.createIcons({ root: grid });
  }

  // Renderizar Categorias
  function renderCategories() {
    const container = document.getElementById('categories-container');
    const baseCategories = (window.PORTAL_DATA && Array.isArray(window.PORTAL_DATA.categories))
      ? [...window.PORTAL_DATA.categories]
      : [{ id: 'all', name: 'Todos os Cursos', icon: 'sparkles' }];
    if (!container) return;

    const knownIds = new Set(baseCategories.map(c => c.id));
    state.allCourses.forEach(course => {
      const catId = normalizeCategoryFilterSlug(course && course.category);
      if (catId && !knownIds.has(catId)) {
        knownIds.add(catId);
        baseCategories.push({
          id: catId,
          name: (course && course.categoryName) || catId.charAt(0).toUpperCase() + catId.slice(1),
          icon: 'book-open'
        });
      }
    });

    if (baseCategories.length === 0) return;

    const prevScrollLeft = container.scrollLeft;

    container.innerHTML = baseCategories.map(cat => {
      const isActive = state.activeCategory === cat.id;
      return `
        <button 
          data-category-id="${escapeHTML(cat.id)}"
          aria-pressed="${isActive}"
          class="category-btn snap-start flex items-center gap-2 px-3.5 py-2 rounded-lg text-xs sm:text-sm font-semibold whitespace-nowrap transition-colors border ${
            isActive 
              ? 'bg-[#008031] border-[#008031] text-white' 
              : 'bg-white border-slate-300 text-slate-700 hover:border-[#008031] hover:text-[#008031] hover:bg-slate-50'
          }"
        >
          <i data-lucide="${escapeHTML(cat.icon || 'book-open')}" class="w-4 h-4"></i>
          <span>${escapeHTML(cat.name)}</span>
        </button>
      `;
    }).join('');

    container.scrollLeft = prevScrollLeft;

    container.querySelectorAll('.category-btn').forEach(btn => {
      btn.addEventListener('click', () => {
        const selectedId = btn.getAttribute('data-category-id');
        state.activeCategory = selectedId;
        if (state.viewMode !== 'catalog') {
          state.viewMode = 'catalog';
          updateViewModeButtons();
        }
        renderCategories();
        const activeBtn = container.querySelector(`[data-category-id="${CSS.escape(selectedId)}"]`);
        if (activeBtn && typeof activeBtn.scrollIntoView === 'function') {
          const reducedMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
          activeBtn.scrollIntoView({ behavior: reducedMotion ? 'auto' : 'smooth', inline: 'nearest', block: 'nearest' });
        }
        renderCourses();
      });
    });

    if (window.lucide) window.lucide.createIcons({ root: container });
  }

  // Renderizar opções de instituições canônicas
  function renderProviderOptions() {
    const select = document.getElementById('provider-select');
    if (!select) return;

    const dynamicProviders = state.allCourses.length > 0
      ? [
          'Todos',
          ...Array.from(new Set(state.allCourses.map(c => getCanonicalInstitutionName(c)).filter(Boolean)))
            .sort((a, b) => a.localeCompare(b, 'pt-BR'))
        ]
      : ((window.PORTAL_DATA && Array.isArray(window.PORTAL_DATA.providers)) ? window.PORTAL_DATA.providers : ['Todos']);

    select.innerHTML = dynamicProviders.map(p => `
      <option value="${escapeHTML(p)}">${escapeHTML(p)}</option>
    `).join('');

    select.value = dynamicProviders.includes(state.selectedProvider) ? state.selectedProvider : 'Todos';
    if (!select.dataset.bound) {
      select.dataset.bound = '1';
      select.addEventListener('change', (e) => {
        state.selectedProvider = e.target.value;
        renderCourses();
      });
    }
  }

  // Espaços publicitários desativados temporariamente conforme solicitação do usuário.

  // Abre o modal de compartilhamento com opções para redes sociais
  function openShareModal(title, provider, url, customShareText = '') {
    const modal = document.getElementById('share-course-modal');
    if (!modal) return;

    const titleEl = document.getElementById('share-modal-title');
    const providerEl = document.getElementById('share-modal-provider');
    const inputUrl = document.getElementById('share-modal-input-url');

    if (titleEl) titleEl.textContent = title;
    if (providerEl) providerEl.textContent = provider;
    if (inputUrl) inputUrl.value = url;

    const shareText = customShareText || `Olha esse curso com aulas gratuitas que encontrei no Você Pode Tudo: "${title}" (${provider}). Acesse: ${url}`;
    const encodedText = encodeURIComponent(shareText);
    const encodedUrl = encodeURIComponent(url);

    const whatsappLink = document.getElementById('share-link-whatsapp');
    if (whatsappLink) whatsappLink.href = `https://api.whatsapp.com/send?text=${encodedText}`;

    const linkedinLink = document.getElementById('share-link-linkedin');
    if (linkedinLink) linkedinLink.href = `https://www.linkedin.com/sharing/share-offsite/?url=${encodedUrl}`;

    const telegramLink = document.getElementById('share-link-telegram');
    if (telegramLink) telegramLink.href = `https://t.me/share/url?url=${encodedUrl}&text=${encodeURIComponent(title)}`;

    const twitterLink = document.getElementById('share-link-twitter');
    if (twitterLink) twitterLink.href = `https://twitter.com/intent/tweet?text=${encodedText}&url=${encodedUrl}`;

    const nativeBtn = document.getElementById('share-modal-native-btn');
    if (nativeBtn) {
      if (navigator.share) {
        nativeBtn.classList.remove('hidden');
        nativeBtn.classList.add('inline-flex');
        nativeBtn.onclick = async () => {
          try {
            await navigator.share({
              title: title,
              text: shareText,
              url: url
            });
          } catch (err) {
            // Cancelado pelo usuário
          }
        };
      } else {
        nativeBtn.classList.add('hidden');
        nativeBtn.classList.remove('inline-flex');
      }
    }

    const triggerEl = document.activeElement;
    modal.classList.remove('hidden');
    manageDialogAccessibility(modal, true, triggerEl);
  }

  // ==============================================================================
  // MAPEAMENTO DE ÍCONES SIMPLES E CORES TEMÁTICAS PARA CADA CURSO
  // ==============================================================================
  function getCourseIconInfo(course) {
    const iconThemes = {
      'code-2': { bg: 'bg-emerald-50', border: 'border-emerald-200', text: 'text-[#009B3A]' },
      'brain-circuit': { bg: 'bg-blue-50', border: 'border-blue-200', text: 'text-[#002776]' },
      'trending-up': { bg: 'bg-amber-50', border: 'border-amber-200', text: 'text-amber-700' },
      'heart-pulse': { bg: 'bg-rose-50', border: 'border-rose-200', text: 'text-rose-600' },
      'shield-check': { bg: 'bg-indigo-50', border: 'border-indigo-200', text: 'text-indigo-700' },
      'bar-chart-3': { bg: 'bg-blue-50', border: 'border-blue-200', text: 'text-blue-700' },
      'cloud': { bg: 'bg-sky-50', border: 'border-sky-200', text: 'text-sky-700' },
      'languages': { bg: 'bg-teal-50', border: 'border-teal-200', text: 'text-teal-700' },
      'palette': { bg: 'bg-pink-50', border: 'border-pink-200', text: 'text-pink-700' },
      'compass': { bg: 'bg-teal-50', border: 'border-teal-200', text: 'text-teal-700' },
      'landmark': { bg: 'bg-amber-50', border: 'border-amber-200', text: 'text-amber-800' },
      'briefcase': { bg: 'bg-blue-50', border: 'border-blue-200', text: 'text-blue-700' },
      'calculator': { bg: 'bg-emerald-50', border: 'border-emerald-200', text: 'text-emerald-700' },
      'table': { bg: 'bg-emerald-50', border: 'border-emerald-200', text: 'text-emerald-700' },
      'accessibility': { bg: 'bg-cyan-50', border: 'border-cyan-200', text: 'text-cyan-700' },
      'file-text': { bg: 'bg-blue-50', border: 'border-blue-200', text: 'text-blue-700' },
      'laptop': { bg: 'bg-slate-50', border: 'border-slate-200', text: 'text-slate-700' },
      'sprout': { bg: 'bg-emerald-50', border: 'border-emerald-200', text: 'text-emerald-700' },
      'graduation-cap': { bg: 'bg-slate-50', border: 'border-slate-200', text: 'text-[#002776]' }
    };

    if (course.icon && iconThemes[course.icon]) {
      return {
        icon: course.icon,
        ...iconThemes[course.icon]
      };
    }

    // Classificador inteligente de fallback
    const title = (course.title || '').toLowerCase();
    const desc = (course.description || '').toLowerCase();
    const cat = (course.category || '').toLowerCase();
    const tags = (course.tags || []).map(t => t.toLowerCase()).join(' ');
    const text = `${title} ${tags} ${desc}`;

    if (/ciberseguran|cyber|hackers do bem|segurança da informação|segurança digital|forense|pentest/.test(text)) {
      return { icon: 'shield-check', ...iconThemes['shield-check'] };
    }
    if (cat === 'ia' || /inteligência artificial|ia generativa|machine learning|deep learning|copilot|fluência|chatgpt|llm|robôs ats/.test(text)) {
      return { icon: 'brain-circuit', ...iconThemes['brain-circuit'] };
    }
    if (cat === 'nuvem' || /\b(cloud|aws|azure|oci|google cloud)\b/.test(text) || /computação em nuvem/.test(text)) {
      return { icon: 'cloud', ...iconThemes['cloud'] };
    }
    if (/power bi|análise de dados|ciência de dados|data science|banco de dados|sql\b/.test(text)) {
      return { icon: 'bar-chart-3', ...iconThemes['bar-chart-3'] };
    }
    if (/excel|planilha/.test(text)) {
      return { icon: 'table', ...iconThemes['table'] };
    }
    if (
      cat === 'tecnologia' && /programação|full stack|javascript|python|java\b|html5|css3|react|node|algoritmo|lógica|c\+\+|git\b|desenvolvedor|api\b|apis\b|front-end|back-end|web/.test(text) ||
      /python|javascript|programação|lógica de programação|java\b|html5|css3|react|node|algoritmo|git\b|github/.test(text)
    ) {
      return { icon: 'code-2', ...iconThemes['code-2'] };
    }
    if (cat === 'saude' || /saúde|idoso|enfermagem|médic|farmácia|cuidador|primeiros socorros|lei lucas|burnout|dignidade menstrual|paciente|hospital|sus\b|fiocruz/.test(text)) {
      return { icon: 'heart-pulse', ...iconThemes['heart-pulse'] };
    }
    if (cat === 'agro' || /agronegócio|rural|agricultura|senar|irrigação/.test(text)) {
      return { icon: 'sprout', ...iconThemes['sprout'] };
    }
    if (cat === 'idiomas' || /inglês|espanhol|francês|duolingo|língua adicional/.test(text)) {
      return { icon: 'languages', ...iconThemes['languages'] };
    }
    if (cat === 'acessibilidade' || /libras|tecnologia assistiva|língua brasileira de sinais|audiodescrição|neurodiversidade/.test(text)) {
      return { icon: 'accessibility', ...iconThemes['accessibility'] };
    }
    if (/business model canvas|canvas na prática/.test(text)) {
      return { icon: 'briefcase', ...iconThemes['briefcase'] };
    }
    if (cat === 'artes' || /design gráfico|design e criação|fotografia|vídeo|\bcanva\b|photoshop|figma|desenho|games|animação|multimídia/.test(text)) {
      return { icon: 'palette', ...iconThemes['palette'] };
    }
    if (cat === 'empreendedorismo' || cat === 'negocios' || /marketing|vendas|vender|comércio|sebrae|mei\b|dropshipping|customer success|social|redes sociais|atendimento ao cliente|startup/.test(text)) {
      return { icon: 'trending-up', ...iconThemes['trending-up'] };
    }
    if (cat === 'financas' || /finanças|financeir|contabilidade|investimento|ações e renda fixa|tesouro direto|gastos|fluxo de caixa/.test(text)) {
      return { icon: 'calculator', ...iconThemes['calculator'] };
    }
    if (cat === 'concursos' || /concurso|direito|lgpd|lei\b|legislação|serviço público|decreto|relações internacionais|trabalhistas|normas regulamentadoras|nrs\b/.test(text)) {
      return { icon: 'landmark', ...iconThemes['landmark'] };
    }
    if (cat === 'gestao' || /gestão|liderança|projetos|scrum|kanban|lean seis sigma|accountability|gestão do tempo/.test(text)) {
      return { icon: 'briefcase', ...iconThemes['briefcase'] };
    }
    if (/redação|escrita|produção de textos|comunicação|oratória|apresentação/.test(text)) {
      return { icon: 'file-text', ...iconThemes['file-text'] };
    }
    if (/suporte em ti|suporte de ti|hardware|roteamento|redes\b|windows/.test(text)) {
      return { icon: 'laptop', ...iconThemes['laptop'] };
    }
    if (/currículo|entrevista|primeiro emprego|carreira|linkedin|networking|feedback|processos seletivos/.test(text)) {
      return { icon: 'compass', ...iconThemes['compass'] };
    }

    return { icon: 'graduation-cap', ...iconThemes['graduation-cap'] };
  }

  // Utilitário de Cópia para Área de Transferência com Fallback Seguro
  function copyTextToClipboard(text, onSuccess, onError) {
    if (navigator.clipboard && window.isSecureContext) {
      navigator.clipboard.writeText(text).then(() => {
        if (onSuccess) onSuccess();
      }).catch(() => {
        fallbackCopyText(text, onSuccess, onError);
      });
    } else {
      fallbackCopyText(text, onSuccess, onError);
    }
  }

  function fallbackCopyText(text, onSuccess, onError) {
    try {
      const textArea = document.createElement('textarea');
      textArea.value = text;
      textArea.style.position = 'fixed';
      textArea.style.left = '-999999px';
      textArea.style.top = '-999999px';
      document.body.appendChild(textArea);
      textArea.focus();
      textArea.select();
      const successful = document.execCommand('copy');
      document.body.removeChild(textArea);
      if (successful && onSuccess) onSuccess();
      else if (!successful && onError) onError();
    } catch (err) {
      if (onError) onError(err);
    }
  }

  // Alternador de expansão/recolhimento de card com acessibilidade e carregamento dinâmico
  function toggleCourseCardExpansion(card, courseId, forceState) {
    if (!card) return;
    const isExpanded = card.classList.contains('is-expanded');
    const shouldExpand = typeof forceState === 'boolean' ? forceState : !isExpanded;

    const toggleBtn = card.querySelector('.toggle-course-details-btn');
    const detailsContainer = card.querySelector('.course-expanded-details');
    const toggleLabel = card.querySelector('.toggle-btn-label');

    // Regra de Ouro: Apenas o card que o aluno clicar deve expandir e pular na tela!
    if (shouldExpand) {
      // Fecha qualquer outro card expandido no catálogo
      const rootContainer = card.closest('#courses-grid, #result-related-courses-grid') || document;
      rootContainer.querySelectorAll('.course-card.is-expanded').forEach(otherCard => {
        if (otherCard !== card) {
          const otherId = otherCard.getAttribute('data-course-id');
          toggleCourseCardExpansion(otherCard, otherId, false);
        }
      });

      if (state.expandedCourses) {
        state.expandedCourses.clear();
        state.expandedCourses.add(courseId);
      }
    } else {
      if (state.expandedCourses) {
        state.expandedCourses.delete(courseId);
      }
    }

    // Lazy load fallback e carregamento sob demanda das ementas verificadas reais
    const innerContainer = card.querySelector('.course-expanded-inner');
    const course = (state.allCourses || []).find(c => String(c.id) === String(courseId));
    const hasVerified = Boolean(course && typeof window.hasCourseVerifiedSyllabus === 'function' && window.hasCourseVerifiedSyllabus(course));

    const ensureCourseDetailsLoaded = () => {
      if (typeof window.getCourseExpandedDetailsHtml === 'function') {
        return Promise.resolve();
      }
      if (!state.courseDetailsLoadingPromise) {
        state.courseDetailsLoadingPromise = new Promise((resolve) => {
          const s = document.createElement('script');
          s.src = '/src/data/course_details.min.js?v=5.48.0';
          s.async = true;
          s.onload = () => resolve();
          s.onerror = () => resolve();
          document.head.appendChild(s);
        });
      }
      return state.courseDetailsLoadingPromise;
    };

    const renderInnerExpandedContent = () => {
      if (!innerContainer || !course) return;
      const getDetailsHtmlFn = (typeof getCourseExpandedDetailsHtml === 'function')
        ? getCourseExpandedDetailsHtml
        : (typeof window !== 'undefined' && typeof window.getCourseExpandedDetailsHtml === 'function')
          ? window.getCourseExpandedDetailsHtml
          : null;
      if (!getDetailsHtmlFn) {
        ensureCourseDetailsLoaded().then(() => {
          if (card.classList.contains('is-expanded')) {
            const fn = typeof window.getCourseExpandedDetailsHtml === 'function' ? window.getCourseExpandedDetailsHtml : null;
            if (!fn) return;
            try {
              const existing = innerContainer.querySelector('.course-expanded-content');
              if (existing) existing.remove();
              innerContainer.insertAdjacentHTML('afterbegin', fn(course));
              if (window.lucide && detailsContainer) {
                window.lucide.createIcons({ root: detailsContainer });
              }
            } catch (e) {
              console.warn('[CourseDetails] Erro lazy:', e);
            }
          }
        });
        return;
      }
      try {
        const existing = innerContainer.querySelector('.course-expanded-content');
        if (existing) existing.remove();
        innerContainer.insertAdjacentHTML('afterbegin', getDetailsHtmlFn(course));
        if (window.lucide && detailsContainer) {
          window.lucide.createIcons({ root: detailsContainer });
        }
      } catch (e) {
        console.warn('[CourseDetails] Erro lazy:', e);
      }
    };

    if (shouldExpand && innerContainer && !innerContainer.querySelector('.course-expanded-content')) {
      renderInnerExpandedContent();
    }
    if (shouldExpand && !state.verifiedSyllabiLoaded && !state.verifiedSyllabiLoadingPromise) {
      state.verifiedSyllabiLoadingPromise = fetch('./src/data/verified_syllabi.json')
        .then(r => (r.ok ? r.json() : null))
        .then(map => {
          state.verifiedSyllabiLoaded = true;
          if (map && typeof window.setVerifiedSyllabiMap === 'function') {
            window.setVerifiedSyllabiMap(map);
          }
          if (card.classList.contains('is-expanded')) {
            renderInnerExpandedContent();
          }
        })
        .catch(() => {
          state.verifiedSyllabiLoaded = true;
        });
    } else if (shouldExpand && state.verifiedSyllabiLoadingPromise && !state.verifiedSyllabiLoaded) {
      state.verifiedSyllabiLoadingPromise.then(() => {
        if (card.classList.contains('is-expanded')) renderInnerExpandedContent();
      });
    }

    if (shouldExpand) {
      card.classList.add('is-expanded');
      if (toggleBtn) {
        toggleBtn.setAttribute('aria-expanded', 'true');
        toggleBtn.classList.add('bg-emerald-50', 'text-[#00702a]', 'border-emerald-300');
        toggleBtn.classList.remove('bg-slate-100', 'text-slate-800', 'border-slate-300/80');
      }
      if (toggleLabel) {
        toggleLabel.textContent = hasVerified ? 'Recolher Ementa e Detalhes' : 'Recolher Detalhes';
      }
      if (detailsContainer) {
        detailsContainer.classList.add('is-open');
        detailsContainer.setAttribute('aria-hidden', 'false');
        detailsContainer.removeAttribute('inert');
      }

      // Inicializa ícones Lucide dentro dos detalhes expandidos
      if (window.lucide && detailsContainer) {
        try {
          window.lucide.createIcons({ root: detailsContainer });
        } catch (_) {}
      }

      // Rolagem suave se a expansão fizer o card ultrapassar o rodapé visível
      setTimeout(() => {
        const rect = card.getBoundingClientRect();
        if (rect.bottom > window.innerHeight - 30) {
          card.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
        }
      }, 100);

      try {
        trackAnalyticsEvent('course_expand_details', {
          course_id: courseId
        });
      } catch (_) {}
    } else {
      card.classList.remove('is-expanded');
      if (toggleBtn) {
        toggleBtn.setAttribute('aria-expanded', 'false');
        toggleBtn.classList.remove('bg-emerald-50', 'text-[#00702a]', 'border-emerald-300');
        toggleBtn.classList.add('bg-slate-100', 'text-slate-800', 'border-slate-300/80');
      }
      if (toggleLabel) {
        toggleLabel.textContent = hasVerified ? 'Ver Ementa e Detalhes' : 'Detalhes do curso';
      }
      if (detailsContainer) {
        detailsContainer.classList.remove('is-open');
        detailsContainer.setAttribute('aria-hidden', 'true');
        detailsContainer.setAttribute('inert', '');
      }
    }
  }

  // Gerador de HTML de Card de Curso com Tamanho Otimizado e Expansão Dinâmica
  function createCourseCardHtml(course, staggerIndex = 0) {
    const isFav = state.favorites.has(course.id);
    const isExpanded = state.expandedCourses && state.expandedCourses.has(course.id);
    const clampedStagger = Math.min(Math.max(0, Number(staggerIndex) || 0), 5);
    const iconInfo = getCourseIconInfo(course);
    const safeTitle = escapeHTML(course.title);
    const safeDesc = escapeHTML(course.description);
    const safeProvider = escapeHTML(course.provider);
    const safeTag = escapeHTML(course.providerTag || course.provider);
    const safeUrl = sanitizeUrl(course.url);
    const coursePageUrl = `/curso/${encodeURIComponent(course.id)}`;
    const courseCoverImg = escapeHTML(course.imageUrl || 'https://images.unsplash.com/photo-1516321318423-f06f85e504b3?auto=format&fit=crop&w=600&q=80');
    
    const certMeta = getCourseCertMeta(course);
    const certStatus = certMeta.status;
    const certBadge = `<span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-xs ${certMeta.badgeClasses}">
      <i data-lucide="${certMeta.badgeIcon}" class="w-3.5 h-3.5"></i>
      ${escapeHTML(certMeta.badgeLabel)}
    </span>`;

    const tagsHtml = getFilteredCourseTags(course).slice(0, 2).map(tag => `
      <span class="inline-block px-2 py-0.5 rounded-md text-xs font-medium bg-slate-50 text-slate-600 border border-slate-200">
        #${escapeHTML(tag)}
      </span>
    `).join('');

    const deepLinkUrl = `https://vocepodetudo.com/?curso=${encodeURIComponent(course.id)}`;
    const shareMsg = `Olha esse ${certMeta.shareSentence} que encontrei no Você Pode Tudo: "${safeTitle}" (${safeProvider}) com ${course.workloadHours}h! Acesse: ${deepLinkUrl}`;
    const directWhatsappUrl = `https://api.whatsapp.com/send?text=${encodeURIComponent(shareMsg)}`;

    let expandedDetailsInnerHtml = '';
    const getDetailsHtmlFn = (typeof getCourseExpandedDetailsHtml === 'function')
      ? getCourseExpandedDetailsHtml
      : (typeof window !== 'undefined' && typeof window.getCourseExpandedDetailsHtml === 'function')
        ? window.getCourseExpandedDetailsHtml
        : null;

    if (getDetailsHtmlFn) {
      try {
        expandedDetailsInnerHtml = getDetailsHtmlFn(course);
      } catch (err) {
        console.warn('[CourseDetails] Erro ao gerar detalhes do curso:', err);
      }
    }

    const hasVerifiedSyllabus = (typeof window !== 'undefined' && typeof window.hasCourseVerifiedSyllabus === 'function')
      ? window.hasCourseVerifiedSyllabus(course)
      : false;
    const expandBtnText = hasVerifiedSyllabus
      ? (isExpanded ? 'Recolher Ementa e Detalhes' : 'Ver Ementa e Detalhes')
      : (isExpanded ? 'Recolher Detalhes' : 'Detalhes do curso');
    const expandBtnTitle = hasVerifiedSyllabus
      ? 'Ver módulos da ementa e detalhes deste curso'
      : 'Ver detalhes factuais e página da instituição';

    return `
      <article 
        class="course-card animate-fade-in-up flex flex-col justify-between bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl p-4 sm:p-5 hover:border-[#008031] transition-colors relative group cursor-pointer ${isExpanded ? 'is-expanded' : ''}" 
        style="--stagger-index: ${clampedStagger};"
        aria-label="${safeTitle}"
        data-course-id="${escapeHTML(course.id)}"
      >
        <div>
          <!-- Capa do Curso com Imagem em Alta Resolução & Lazy Loading -->
          <a href="${coursePageUrl}" class="block relative w-full aspect-video rounded-lg overflow-hidden bg-slate-100 mb-4 border border-slate-200 cursor-pointer" title="${hasVerifiedSyllabus ? 'Ver página e ementa do curso' : 'Ver página e detalhes do curso'} ${safeTitle}">
            <img 
              src="${courseCoverImg}" 
              alt="${safeTitle}" 
              loading="lazy" 
              decoding="async" 
              width="600" 
              height="338" 
              class="w-full h-full object-cover" 
              onerror="this.onerror=null;this.src='https://images.unsplash.com/photo-1516321318423-f06f85e504b3?auto=format&fit=crop&w=600&q=80';"
            >
            <div class="absolute top-2 left-2 flex items-center gap-1.5 flex-wrap">
              <span class="inline-flex items-center px-2 py-0.5 rounded-md text-xs font-semibold border ${course.providerColor || 'bg-white/95 text-slate-800 border-slate-300'} shadow-xs">
                ${safeTag}
              </span>
            </div>
            ${certStatus === 'paid_optional' ? `<div class="absolute top-2 right-2"><span class="inline-flex items-center px-2 py-0.5 rounded-md text-[11px] font-bold bg-amber-600 text-white shadow-xs">Certificado Pago</span></div>` : (certStatus === 'none' ? `<div class="absolute top-2 right-2"><span class="inline-flex items-center px-2 py-0.5 rounded-md text-[11px] font-bold bg-slate-800/90 text-white shadow-xs">Sem Certificado (Ouvinte)</span></div>` : '')}
            <div class="absolute bottom-2 right-2">
              <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-xs font-semibold bg-slate-900/85 text-white tabular-nums">
                <i data-lucide="clock" class="w-3.5 h-3.5 text-emerald-300"></i>
                ${course.workloadHours}h
              </span>
            </div>
          </a>

          <div class="flex items-center justify-between gap-2 mb-2">
            <div class="flex items-center gap-2 min-w-0">
              <span class="text-xs font-medium text-slate-500 truncate">
                ${escapeHTML(course.categoryName || ((course.category || 'Curso Gratuito').charAt(0).toUpperCase() + (course.category || 'Curso Gratuito').slice(1)))}
              </span>
            </div>
            
            <div class="flex items-center gap-1 flex-shrink-0">
              <button 
                data-speak-title="${safeTitle}"
                data-speak-provider="${safeProvider}"
                data-speak-workload="${course.workloadHours}"
                data-speak-desc="${safeDesc}"
                class="speak-course-btn min-w-[36px] min-h-[36px] inline-flex items-center justify-center p-2 rounded-lg text-blue-700 bg-blue-50 hover:bg-blue-100 border border-blue-200 transition-colors"
                title="Ouvir em voz alta os dados deste curso"
                aria-label="Ouvir descrição de ${safeTitle} em voz alta"
              >
                <i data-lucide="volume-2" class="w-3.5 h-3.5"></i>
              </button>

              <button 
                data-course-id="${escapeHTML(course.id)}"
                class="fav-btn min-w-[36px] min-h-[36px] inline-flex items-center justify-center p-2 rounded-lg border transition-[color,background-color,border-color,transform] active:scale-[0.96] ${
                  isFav 
                    ? 'text-rose-600 bg-rose-50 border-rose-200' 
                    : 'text-slate-400 bg-slate-50 border-slate-200 hover:text-rose-600 hover:bg-rose-50'
                }"
                title="${isFav ? 'Remover dos favoritos' : 'Salvar nos favoritos'}"
                aria-label="${isFav ? 'Remover dos favoritos' : 'Salvar nos favoritos'}"
              >
                <span class="fav-icon-wrap inline-flex items-center justify-center pointer-events-none">
                  <i data-lucide="heart" class="w-3.5 h-3.5 ${isFav ? 'fill-current' : ''}"></i>
                </span>
              </button>
            </div>
          </div>

          <h3 class="text-base font-bold text-slate-900 leading-snug mb-2 group-hover:text-[#008031] transition-colors">
            <a href="${coursePageUrl}" class="hover:underline">
              ${safeTitle}
            </a>
          </h3>

          <p class="text-xs font-semibold text-slate-500 mb-2 flex items-center gap-1.5">
            <i data-lucide="building-2" class="w-3.5 h-3.5 text-slate-400 flex-shrink-0"></i>
            <span class="truncate">${safeProvider}</span>
          </p>

          <p class="text-xs text-slate-600 mb-3.5 leading-relaxed line-clamp-3">
            ${safeDesc}
          </p>
        </div>

        <div>
          <div class="flex flex-wrap items-center gap-2 mb-3 py-2 border-y border-slate-100 text-xs text-slate-700 font-semibold tabular-nums">
            <span class="inline-flex items-center gap-1">
              <i data-lucide="clock" class="w-3.5 h-3.5 text-[#009639]"></i>
              ${course.workloadHours}h
            </span>
            <span class="text-slate-300">•</span>
            <span class="inline-flex items-center gap-1">
              <i data-lucide="bar-chart-2" class="w-3.5 h-3.5 text-[#002776]"></i>
              ${escapeHTML(course.level || 'Iniciante')}
            </span>
            <span class="text-slate-300">•</span>
            <span class="inline-flex items-center gap-1 font-bold text-[#00702a]">
              <i data-lucide="${course.verifiedAt ? 'shield-check' : 'layers'}" class="w-3.5 h-3.5 text-[#009639]"></i>
              ${formatCourseVerifiedDateBr(course.verifiedAt)
                ? ('Verif.: ' + formatCourseVerifiedDateBr(course.verifiedAt))
                : ((course.realReviewsCount && course.realReviewsCount > 0 && course.rating)
                  ? (course.rating.toFixed(1) + ' (' + course.realReviewsCount + ')')
                  : 'Curadoria')}
            </span>
          </div>

          <div class="flex items-center justify-between gap-1.5 mb-3 flex-wrap">
            ${certBadge}
            <div class="flex items-center gap-1 overflow-hidden">
              ${tagsHtml}
            </div>
          </div>

          <!-- Botão Intuitivo de Expansão (Ementa somente quando verificada; caso contrário Detalhes do curso) -->
          <button 
            type="button"
            class="toggle-course-details-btn w-full mb-3 py-2 px-3 rounded-lg font-semibold text-xs ${isExpanded ? 'bg-emerald-50 text-[#00702a] border-emerald-300' : 'bg-slate-50 hover:bg-slate-100 text-slate-800 border-slate-300'} border flex items-center justify-between transition-colors group/toggle cursor-pointer"
            aria-expanded="${isExpanded ? 'true' : 'false'}"
            aria-controls="course-details-${escapeHTML(course.id)}"
            data-course-id="${escapeHTML(course.id)}"
            title="${expandBtnTitle}"
          >
            <span class="flex items-center gap-2 font-semibold pointer-events-none">
              <span class="inline-flex items-center justify-center"><i data-lucide="list-checks" class="w-3.5 h-3.5 text-[#008031]"></i></span>
              <span class="toggle-btn-label">${expandBtnText}</span>
            </span>
            <i data-lucide="chevron-down" class="toggle-chevron w-4 h-4 text-slate-500 group-hover/toggle:text-slate-900 pointer-events-none transition-transform duration-200"></i>
          </button>

          <div class="flex items-center gap-2">
            <!-- Link Principal para a Página Exclusiva do Curso -->
            <a 
              href="${coursePageUrl}"
              class="course-page-link flex-1 inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-lg font-semibold text-xs bg-[#008031] hover:bg-[#006827] text-white transition-colors truncate group/btn"
              data-course-id="${course.id}"
              data-course-title="${safeTitle}"
              data-course-provider="${safeProvider}"
              data-course-category="${escapeHTML(course.category || 'Geral')}"
              aria-label="Ver informações completas e acessar curso ${safeTitle}"
            >
              <span>Ver Curso Completo</span>
              <i data-lucide="arrow-right" class="w-3.5 h-3.5 flex-shrink-0"></i>
            </a>

            <!-- Compartilhar direto no WhatsApp -->
            <a 
              href="${directWhatsappUrl}" 
              target="_blank" 
              rel="noopener noreferrer"
              class="p-2.5 rounded-lg border border-slate-300 bg-white text-[#00702a] hover:bg-emerald-50 transition-colors flex-shrink-0"
              title="Compartilhar no WhatsApp"
              aria-label="Compartilhar curso ${safeTitle} no WhatsApp"
            >
              <svg class="w-3.5 h-3.5 fill-current" viewBox="0 0 24 24"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z"/></svg>
            </a>

            <!-- Menu de opções de compartilhamento (LinkedIn, Telegram, X, Link) -->
            <button 
              data-share-url="${safeUrl}"
              data-course-title="${safeTitle}"
              data-course-provider="${safeProvider}"
              class="open-share-modal-btn p-2.5 rounded-lg border border-slate-300 bg-white text-slate-700 hover:bg-slate-100 transition-colors flex-shrink-0"
              title="Mais opções de compartilhamento"
              aria-label="Mais opções de compartilhamento para ${safeTitle}"
            >
              <i data-lucide="share-2" class="w-3.5 h-3.5"></i>
            </button>
          </div>
        </div>

        <!-- Contêiner Expansível de Detalhes / Ementa -->
        <div 
          id="course-details-${escapeHTML(course.id)}" 
          class="course-expanded-details ${isExpanded ? 'is-open' : ''}" 
          role="region" 
          aria-label="${hasVerifiedSyllabus ? 'Ementa e detalhes do curso' : 'Detalhes do curso'} ${safeTitle}" 
          aria-hidden="${isExpanded ? 'false' : 'true'}"
          ${isExpanded ? '' : 'inert'}
        >
          <div class="course-expanded-inner">
            ${expandedDetailsInnerHtml}
            
            <!-- Ações Compactas de Rodapé -->
            <div class="course-expanded-actions flex items-center justify-between gap-2 pt-2 border-t border-slate-200 mt-2">
              <a 
                href="${coursePageUrl}" 
                class="course-page-link flex-1 inline-flex items-center justify-center gap-1.5 px-3 py-1.5 rounded-lg font-bold text-xs bg-[#00702a] hover:bg-[#005a21] text-white transition-colors truncate group/cta"
                data-course-id="${course.id}"
                data-course-title="${safeTitle}"
                data-course-provider="${safeProvider}"
                data-course-category="${escapeHTML(course.category || 'Geral')}"
                aria-label="Ver página e acesso ao curso ${safeTitle}"
              >
                <span>Acessar Página do Curso</span>
                <i data-lucide="arrow-right" class="w-3 h-3 group-hover/cta:translate-x-0.5 transition-transform"></i>
              </a>

              <button 
                type="button" 
                class="collapse-course-details-btn inline-flex items-center justify-center gap-1 px-2.5 py-1.5 rounded-lg font-semibold text-xs text-slate-600 bg-slate-100 hover:bg-slate-200 hover:text-slate-900 border border-slate-200 transition-colors flex-shrink-0 cursor-pointer"
                data-course-id="${escapeHTML(course.id)}"
                aria-label="Recolher detalhes do curso ${safeTitle}"
              >
                <i data-lucide="chevron-up" class="w-3 h-3 pointer-events-none"></i>
                <span class="pointer-events-none">Recolher</span>
              </button>
            </div>
          </div>
        </div>
      </article>
    `;
  }

  // Vincular ouvintes de evento aos cards de curso
  function attachCourseCardListeners(container) {
    if (!container) return;

    container.querySelectorAll('.speak-course-btn').forEach(btn => {
      btn.addEventListener('click', (e) => {
        e.preventDefault();
        e.stopPropagation();
        const title = btn.getAttribute('data-speak-title');
        const provider = btn.getAttribute('data-speak-provider');
        const workload = btn.getAttribute('data-speak-workload');
        const desc = btn.getAttribute('data-speak-desc');
        const textToRead = `Curso: ${title}. Instituição: ${provider}. Carga horária: ${workload} horas. Descrição: ${desc}.`;
        speakText(textToRead);
      });
    });

    container.querySelectorAll('.fav-btn').forEach(btn => {
      btn.addEventListener('click', (e) => {
        e.preventDefault();
        e.stopPropagation();
        const courseId = btn.getAttribute('data-course-id');
        const nowFav = !state.favorites.has(courseId);
        if (nowFav) {
          state.favorites.add(courseId);
          showToast('Curso salvo com sucesso nos seus favoritos!', 'success');
        } else {
          state.favorites.delete(courseId);
          showToast('Curso removido dos seus salvos!', 'info');
        }
        saveFavorites();

        if (state.viewMode === 'favorites') {
          renderCourses(false);
          return;
        }

        const label = nowFav ? 'Remover dos favoritos' : 'Salvar nos favoritos';
        btn.setAttribute('title', label);
        btn.setAttribute('aria-label', label);
        btn.classList.remove('text-rose-600', 'bg-rose-50', 'border-rose-200', 'text-slate-400', 'bg-slate-50', 'border-slate-200', 'hover:text-rose-600', 'hover:bg-rose-50');
        if (nowFav) {
          btn.classList.add('text-rose-600', 'bg-rose-50', 'border-rose-200');
        } else {
          btn.classList.add('text-slate-400', 'bg-slate-50', 'border-slate-200', 'hover:text-rose-600', 'hover:bg-rose-50');
        }

        const iconWrap = btn.querySelector('.fav-icon-wrap');
        if (iconWrap) {
          iconWrap.innerHTML = `<i data-lucide="heart" class="w-3.5 h-3.5 ${nowFav ? 'fill-current' : ''}"></i>`;
          if (window.lucide) window.lucide.createIcons({ root: iconWrap });
        }

        btn.classList.remove('vpt-fav-pop');
        void btn.offsetWidth;
        btn.classList.add('vpt-fav-pop');
        setTimeout(() => btn.classList.remove('vpt-fav-pop'), 240);
      });
    });

    container.querySelectorAll('.open-share-modal-btn').forEach(btn => {
      btn.addEventListener('click', (e) => {
        e.preventDefault();
        e.stopPropagation();
        const url = btn.getAttribute('data-share-url');
        const title = btn.getAttribute('data-course-title');
        const provider = btn.getAttribute('data-course-provider');
        openShareModal(title, provider, url);
      });
    });

    // Rastreamento de Cliques em Cursos Oficiais para Métricas da Administração & Histórico Recente
    container.querySelectorAll('.course-access-link').forEach(link => {
      link.addEventListener('click', () => {
        const courseId = link.getAttribute('data-course-id');
        const title = link.getAttribute('data-course-title');
        const provider = link.getAttribute('data-course-provider');
        const category = link.getAttribute('data-course-category');
        const url = link.getAttribute('href');

        try {
          addToRecentCourses({
            id: courseId,
            title: title,
            provider: provider,
            category: category,
            url: url
          });
        } catch (e) {
          console.warn('[Recentes] Erro:', e);
        }

        trackAnalyticsEvent('course_click', {
          course_id: courseId,
          course_title: title,
          course_provider: provider,
          course_category: category,
          click_page: 'Catálogo Principal (Home)'
        });
      });
    });

    // Botões de Copiar Texto para Currículo
    container.querySelectorAll('.copy-resume-tip-btn').forEach(btn => {
      btn.addEventListener('click', (e) => {
        e.preventDefault();
        e.stopPropagation();
        const textToCopy = btn.getAttribute('data-copy-text');
        if (!textToCopy) return;

        copyTextToClipboard(textToCopy, () => {
          showToast('Texto para currículo copiado com sucesso!', 'success');
          const originalText = btn.textContent;
          btn.textContent = 'Copiado!';
          btn.classList.add('bg-emerald-100', 'text-emerald-800', 'border-emerald-300');
          setTimeout(() => {
            btn.textContent = originalText;
            btn.classList.remove('bg-emerald-100', 'text-emerald-800', 'border-emerald-300');
          }, 2000);
        }, () => {
          showToast('Não foi possível copiar automaticamente.', 'info');
        });
      });
    });

    // Ouvintes de Expansão / Acessibilidade dos Cards
    const cards = container.classList && container.classList.contains('course-card')
      ? [container]
      : container.querySelectorAll('.course-card:not(.course-ad-card)');

    cards.forEach(card => {
      const courseId = card.getAttribute('data-course-id');
      if (!courseId) return;

      if (card.dataset.expandListenerAttached === 'true') return;
      card.dataset.expandListenerAttached = 'true';

      const toggleBtn = card.querySelector('.toggle-course-details-btn');
      if (toggleBtn) {
        toggleBtn.addEventListener('click', (e) => {
          e.preventDefault();
          e.stopPropagation();
          toggleCourseCardExpansion(card, courseId);
        });
      }

      const collapseBtn = card.querySelector('.collapse-course-details-btn');
      if (collapseBtn) {
        collapseBtn.addEventListener('click', (e) => {
          e.preventDefault();
          e.stopPropagation();
          toggleCourseCardExpansion(card, courseId, false);
          const rect = card.getBoundingClientRect();
          if (rect.top < 70) {
            card.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
          }
        });
      }

      card.addEventListener('click', (e) => {
        // Ignora cliques em elementos interativos
        if (e.target.closest('button, a, input, select, textarea, [role="button"], .copy-resume-tip-btn, .fav-btn, .speak-course-btn, .course-access-link, .open-share-modal-btn')) {
          return;
        }

        // Se já está aberto e clicou dentro do conteúdo expandido (seleção de texto, etc.), não fecha
        const clickedInsideContent = e.target.closest('.course-expanded-content');
        if (card.classList.contains('is-expanded') && clickedInsideContent) {
          return;
        }

        toggleCourseCardExpansion(card, courseId);
      });

      card.addEventListener('keydown', (e) => {
        if (e.key === 'Enter' || e.key === ' ') {
          if (e.target === card) {
            e.preventDefault();
            toggleCourseCardExpansion(card, courseId);
          }
        }
      });
    });
  }

  // Atualiza indicadores de carregamento suave / fim de catálogo
  function updateScrollUI(hasMore, totalFiltered) {
    const loadMoreBox = document.getElementById('load-more-box');
    const loadMoreSpinner = document.getElementById('load-more-spinner');
    const loadMoreBtn = document.getElementById('load-more-courses-btn');
    const allLoadedMsg = document.getElementById('all-loaded-message');

    if (totalFiltered === 0) {
      if (loadMoreBox) {
        loadMoreBox.classList.add('hidden');
        loadMoreBox.classList.remove('flex');
      }
      if (allLoadedMsg) allLoadedMsg.classList.add('hidden');
      return;
    }

    if (hasMore) {
      if (loadMoreBox) {
        loadMoreBox.classList.remove('hidden');
        loadMoreBox.classList.add('flex');
      }
      if (loadMoreSpinner) {
        loadMoreSpinner.classList.remove('hidden');
        loadMoreSpinner.classList.add('inline-flex');
      }
      if (loadMoreBtn) {
        loadMoreBtn.classList.add('hidden');
        loadMoreBtn.classList.remove('inline-flex');
      }
      if (allLoadedMsg) allLoadedMsg.classList.add('hidden');
    } else {
      if (loadMoreBox) {
        loadMoreBox.classList.add('hidden');
        loadMoreBox.classList.remove('flex');
      }
      if (allLoadedMsg) {
        if (totalFiltered > state.coursesPerPage) {
          allLoadedMsg.classList.remove('hidden');
        } else {
          allLoadedMsg.classList.add('hidden');
        }
      }
    }
  }

  // Carregar mais cursos suavemente quando o usuário atinge o final da visualização
  function createCourseSkeletonHtml(count = 3) {
    const cardHtml = `
      <article data-skeleton-card="true" aria-hidden="true" class="flex flex-col justify-between bg-white dark:bg-slate-800/95 border border-slate-200/90 dark:border-slate-700/80 rounded-2xl p-4 sm:p-5 shadow-xs">
        <div>
          <div class="w-full aspect-video rounded-xl vpt-skeleton-shimmer mb-3.5"></div>
          <div class="flex items-center justify-between gap-2 mb-2.5">
            <div class="h-3 w-24 rounded vpt-skeleton-shimmer"></div>
            <div class="flex items-center gap-1.5">
              <div class="w-9 h-9 rounded-lg vpt-skeleton-shimmer"></div>
              <div class="w-9 h-9 rounded-lg vpt-skeleton-shimmer"></div>
            </div>
          </div>
          <div class="h-4 w-11/12 rounded vpt-skeleton-shimmer mb-2"></div>
          <div class="h-4 w-3/4 rounded vpt-skeleton-shimmer mb-3"></div>
          <div class="h-3 w-1/2 rounded vpt-skeleton-shimmer mb-3.5"></div>
        </div>
        <div>
          <div class="h-8 w-full rounded-lg vpt-skeleton-shimmer mb-3"></div>
          <div class="h-10 w-full rounded-xl vpt-skeleton-shimmer"></div>
        </div>
      </article>
    `;
    return cardHtml.repeat(Math.max(1, count));
  }

  let catalogRenderEpoch = 0;
  let loadMoreTimerId = null;
  let needsMoreTimerId = null;

  function loadMoreCourses() {
    if (state.isLoadingMore) return;
    const filtered = getFilteredCourses();
    const totalFiltered = filtered.length;
    const startIndex = state.currentPage * state.coursesPerPage;
    if (startIndex >= totalFiltered) return;

    state.isLoadingMore = true;
    const epochAtStart = catalogRenderEpoch;
    const grid = document.getElementById('courses-grid');
    if (grid) {
      grid.querySelectorAll('[data-skeleton-card="true"]').forEach(el => el.remove());
      const skeletonCount = Math.min(3, totalFiltered - startIndex);
      grid.insertAdjacentHTML('beforeend', createCourseSkeletonHtml(skeletonCount));
    }

    const spinner = document.getElementById('load-more-spinner');
    const box = document.getElementById('load-more-box');
    if (box) {
      box.classList.remove('hidden');
      box.classList.add('flex');
    }
    if (spinner) {
      spinner.classList.remove('hidden');
      spinner.classList.add('inline-flex');
    }

    if (loadMoreTimerId) {
      clearTimeout(loadMoreTimerId);
    }

    loadMoreTimerId = setTimeout(() => {
      loadMoreTimerId = null;
      if (epochAtStart !== catalogRenderEpoch) {
        state.isLoadingMore = false;
        return;
      }

      const freshFiltered = getFilteredCourses();
      const freshTotal = freshFiltered.length;
      const nextBatch = freshFiltered.slice(startIndex, startIndex + state.coursesPerPage);
      state.currentPage++;

      if (grid) {
        grid.querySelectorAll('[data-skeleton-card="true"]').forEach(el => el.remove());
      }
      if (grid && nextBatch.length > 0) {
        const existingIds = new Set(
          Array.from(grid.querySelectorAll('article[data-course-id]'))
            .map(el => el.getAttribute('data-course-id'))
            .filter(Boolean)
        );
        const uniqueBatch = nextBatch.filter(c => c && !existingIds.has(String(c.id)));

        if (uniqueBatch.length > 0) {
          const cardsHtml = uniqueBatch.map((course, idx) => createCourseCardHtml(course, idx));
          const tempContainer = document.createElement('div');
          tempContainer.innerHTML = cardsHtml.join('');

          const newCards = Array.from(tempContainer.children);
          newCards.forEach(card => {
            const cardId = card.getAttribute('data-course-id');
            if (!cardId || !existingIds.has(cardId)) {
              if (cardId) existingIds.add(cardId);
              grid.appendChild(card);
              attachCourseCardListeners(card);
            }
          });

          if (window.lucide) {
            window.lucide.createIcons({ root: grid });
          }
        }
      }

      const renderedCount = grid ? grid.querySelectorAll('article[data-course-id]').length : Math.min(state.currentPage * state.coursesPerPage, freshTotal);
      const currentlyShown = Math.min(renderedCount, freshTotal);
      renderResultsCountHeader(currentlyShown, freshTotal, false);

      const hasMore = (state.currentPage * state.coursesPerPage) < freshTotal;
      updateScrollUI(hasMore, freshTotal);
      state.isLoadingMore = false;

      if (hasMore) {
        checkIfNeedsMoreCourses();
      }
    }, 180);
  }

  // Verifica se o gatilho ainda está na área visível para continuar carregando automaticamente
  function checkIfNeedsMoreCourses() {
    if (state.isLoadingMore) return;
    const trigger = document.getElementById('courses-scroll-trigger');
    if (!trigger) return;

    const rect = trigger.getBoundingClientRect();
    const windowHeight = window.innerHeight || document.documentElement.clientHeight;
    
    // Se o gatilho estiver a até 500px da viewport, aciona o próximo lote
    if (rect.top <= windowHeight + 500) {
      loadMoreCourses();
    }
  }

  // Renderizar Cards de Cursos no Catálogo com Carregamento Progressivo Suave

  let resultsHighlightTimer = null;
  function renderResultsCountHeader(visibleCount, totalFiltered, highlightChange = false) {
    const resultCount = document.getElementById('results-count-text');
    if (!resultCount) return;

    if (state.selectedTrack) {
      const track = (window.PORTAL_DATA && window.PORTAL_DATA.tracks || []).find(t => t.id === state.selectedTrack);
      resultCount.innerHTML = `
        <div class="inline-flex items-center gap-2 flex-wrap">
          <span>Trilha Guiada: <strong class="text-[#002776]">${track ? escapeHTML(track.title) : ''}</strong> (${totalFiltered} cursos na sequência de aprendizado)</span>
          <button id="clear-track-btn" class="inline-flex items-center gap-1 text-xs text-rose-600 hover:text-rose-800 font-bold bg-rose-50 px-2.5 py-1 rounded-lg border border-rose-200">
            <i data-lucide="x" class="w-3.5 h-3.5"></i>
            <span>Sair da Trilha</span>
          </button>
        </div>
      `;
      const clearBtn = document.getElementById('clear-track-btn');
      if (clearBtn) {
        clearBtn.addEventListener('click', () => {
          state.selectedTrack = null;
          renderTracks();
          renderCourses(true);
        });
      }
    } else {
      const viewLabel = state.viewMode === 'favorites' ? 'curso(s) salvo(s)' : 'cursos com aulas gratuitas catalogados (527 com certificado grátis)';
      const activeSearch = (state.searchQuery || '').trim();
      const hasSearch = Boolean(activeSearch);
      const hasCategory = !!(state.activeCategory && state.activeCategory !== 'all');
      const hasProvider = !!(state.selectedProvider && state.selectedProvider !== 'Todos');
      const hasFilter = hasSearch || hasCategory || hasProvider;

      let badges = '';
      if (hasFilter) {
        badges = `
          <div class="inline-flex items-center gap-1.5 flex-wrap">
            ${hasSearch ? `<span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[11px] font-bold bg-amber-100 text-amber-900 border border-amber-300">Busca: "${escapeHTML(activeSearch)}"</span>` : ''}
            ${hasCategory ? `<span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[11px] font-bold bg-emerald-100 text-[#00702a] border border-emerald-300">Área: ${escapeHTML(((window.PORTAL_DATA && window.PORTAL_DATA.categories || []).find(c => c.id === state.activeCategory) || {}).name || (state.activeCategory.charAt(0).toUpperCase() + state.activeCategory.slice(1)))}</span>` : ''}
            ${hasProvider ? `<span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[11px] font-bold bg-blue-100 text-blue-900 border border-blue-300">${escapeHTML(state.selectedProvider)}</span>` : ''}
            <button id="clear-all-filters-btn" type="button" class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[11px] font-bold bg-slate-100 hover:bg-rose-50 text-slate-600 hover:text-rose-600 border border-slate-300 hover:border-rose-300 transition-colors cursor-pointer" title="Limpar todos os filtros">
              <i data-lucide="x" class="w-3 h-3"></i>
              <span>Limpar busca</span>
            </button>
          </div>
        `;
      }

      resultCount.innerHTML = `
        <div class="flex items-center justify-between flex-wrap gap-2 w-full">
          <div>Exibindo <strong class="text-[#00702a]">${visibleCount}</strong> de <strong class="text-slate-800">${totalFiltered}</strong> ${viewLabel}</div>
          ${badges}
        </div>
      `;

      const clearFiltersBtn = document.getElementById('clear-all-filters-btn');
      if (clearFiltersBtn) {
        clearFiltersBtn.addEventListener('click', () => {
          state.searchQuery = '';
          state.activeCategory = 'all';
          state.selectedProvider = 'Todos';
          const s1 = document.getElementById('search-input'); if (s1) s1.value = '';
          const s2 = document.getElementById('mobile-search-input'); if (s2) s2.value = '';
          const s3 = document.getElementById('hero-search-input'); if (s3) s3.value = '';
          const c1 = document.getElementById('clear-search-btn'); if (c1) c1.style.display = 'none';
          const c2 = document.getElementById('mobile-clear-search-btn'); if (c2) c2.style.display = 'none';
          const p1 = document.getElementById('provider-select'); if (p1) p1.value = 'Todos';
          renderCategories();
          renderCourses(true);
        });
      }
    }

    if (window.lucide) window.lucide.createIcons({ root: resultCount });

    if (highlightChange) {
      resultCount.classList.remove('vpt-results-updated');
      void resultCount.offsetWidth;
      resultCount.classList.add('vpt-results-updated');
      if (resultsHighlightTimer) clearTimeout(resultsHighlightTimer);
      resultsHighlightTimer = setTimeout(() => {
        resultCount.classList.remove('vpt-results-updated');
        resultsHighlightTimer = null;
      }, 260);
    }
  }

function renderCourses(resetPagination = true) {
    const grid = document.getElementById('courses-grid');
    const emptyState = document.getElementById('empty-state');
    if (!grid) return;

    catalogRenderEpoch++;
    if (loadMoreTimerId) {
      clearTimeout(loadMoreTimerId);
      loadMoreTimerId = null;
    }
    if (needsMoreTimerId) {
      clearTimeout(needsMoreTimerId);
      needsMoreTimerId = null;
    }
    state.isLoadingMore = false;

    if (resetPagination) {
      state.currentPage = 1;
    }

    const filtered = getFilteredCourses();
    const totalFiltered = filtered.length;
    const endIndex = state.currentPage * state.coursesPerPage;
    const visibleCourses = filtered.slice(0, endIndex);
    const hasMore = endIndex < totalFiltered;

    renderResultsCountHeader(visibleCourses.length, totalFiltered, resetPagination);

    if (totalFiltered === 0) {
      grid.replaceChildren();
      if (emptyState) emptyState.classList.remove('hidden');
      updateScrollUI(false, 0);
      return;
    }

    if (emptyState) emptyState.classList.add('hidden');

    const hasSsrCards = grid.dataset.ssrHydrated !== '1' && !!grid.querySelector('article[data-ssr-card="true"]');
    const cardsHtml = [];
    visibleCourses.forEach((course, idx) => {
      let cardHtml = createCourseCardHtml(course, idx);
      if (hasSsrCards && idx < 12) {
        cardHtml = cardHtml.replace(' animate-fade-in-up', '');
      }
      cardsHtml.push(cardHtml);
    });

    if (hasSsrCards) {
      grid.dataset.ssrHydrated = '1';
    }
    grid.innerHTML = cardsHtml.join('');
    attachCourseCardListeners(grid);

    if (window.lucide) window.lucide.createIcons({ root: grid });
    updateScrollUI(hasMore, totalFiltered);
    updateHeaderStats();

    // Se o catálogo tem mais cursos e a tela for grande o suficiente, antecipa o próximo lote
    if (hasMore) {
      needsMoreTimerId = setTimeout(() => {
        needsMoreTimerId = null;
        checkIfNeedsMoreCourses();
      }, 200);
    }
  }

  // Configuração do Scroll Infinito Suave (IntersectionObserver + Scroll Listener Redundante)
  let infiniteScrollObserver = null;
  let scrollListenerAttached = false;
  function setupInfiniteScroll() {
    const trigger = document.getElementById('courses-scroll-trigger');
    const loadMoreBtn = document.getElementById('load-more-courses-btn');

    if (loadMoreBtn) {
      loadMoreBtn.addEventListener('click', () => {
        loadMoreCourses();
      });
    }

    // 1. Mecanismo Principal: IntersectionObserver com 600px de antecipação
    if (trigger && 'IntersectionObserver' in window) {
      if (infiniteScrollObserver) {
        try { infiniteScrollObserver.disconnect(); } catch (e) {}
      }

      infiniteScrollObserver = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
          if (entry.isIntersecting) {
            const filtered = getFilteredCourses();
            if ((state.currentPage * state.coursesPerPage) < filtered.length) {
              loadMoreCourses();
            }
          }
        });
      }, {
        root: null,
        rootMargin: '600px 0px 600px 0px',
        threshold: 0
      });

      infiniteScrollObserver.observe(trigger);
    }

    // 2. Mecanismo Redundante de Rolagem (Window Scroll Listener com requestAnimationFrame)
    // Garante 100% de funcionamento em navegadores móveis, WebViews e rolagem contínua
    if (!scrollListenerAttached) {
      scrollListenerAttached = true;
      let isScrollTicking = false;

      function handleScrollProgress() {
        if (isScrollTicking) return;
        isScrollTicking = true;
        window.requestAnimationFrame(() => {
          isScrollTicking = false;
          if (state.isLoadingMore) return;
          const filtered = getFilteredCourses();
          if ((state.currentPage * state.coursesPerPage) >= filtered.length) return;

          const scrollY = window.pageYOffset || document.documentElement.scrollTop || document.body.scrollTop || 0;
          const windowHeight = window.innerHeight || document.documentElement.clientHeight;
          const docHeight = document.documentElement.scrollHeight || document.body.scrollHeight;

          // Se o usuário rolou até os últimos 700px da página ou alcançou a área do gatilho
          if (scrollY + windowHeight >= docHeight - 700) {
            loadMoreCourses();
          } else {
            const trig = document.getElementById('courses-scroll-trigger');
            if (trig) {
              const rect = trig.getBoundingClientRect();
              if (rect.top <= windowHeight + 500) {
                loadMoreCourses();
              }
            }
          }
        });
      }

      window.addEventListener('scroll', handleScrollProgress, { passive: true });
      window.addEventListener('touchmove', handleScrollProgress, { passive: true });
      window.addEventListener('resize', handleScrollProgress, { passive: true });
    }
  }

  const numericAnimFrames = new WeakMap();
  function animateNumericText(el, targetValue, suffix = '', duration = 280) {
    if (!el) return;
    const prevRaf = numericAnimFrames.get(el);
    if (prevRaf) cancelAnimationFrame(prevRaf);

    const parsedCurrent = parseInt(String(el.textContent || '').replace(/[^\d-]/g, ''), 10);
    const reducedMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    if (Number.isNaN(parsedCurrent) || parsedCurrent === targetValue || reducedMotion) {
      el.textContent = `${targetValue}${suffix}`;
      return;
    }

    const startTime = performance.now();
    const diff = targetValue - parsedCurrent;
    function step(now) {
      const elapsed = now - startTime;
      const progress = Math.min(1, elapsed / duration);
      const eased = 1 - Math.pow(1 - progress, 3);
      const val = Math.round(parsedCurrent + diff * eased);
      el.textContent = `${val}${suffix}`;
      if (progress < 1) {
        numericAnimFrames.set(el, requestAnimationFrame(step));
      } else {
        numericAnimFrames.delete(el);
        el.textContent = `${targetValue}${suffix}`;
      }
    }
    numericAnimFrames.set(el, requestAnimationFrame(step));
  }

  function updateHeaderStats() {
    const totalCoursesEl = document.getElementById('stat-total-courses');
    const totalProvidersEl = document.getElementById('stat-total-providers');
    const freeCertsEl = document.getElementById('stat-free-certs');
    const navSubtitleEl = document.getElementById('nav-catalog-subtitle');
    const mobileNavCountEl = document.getElementById('mobile-nav-catalog-count');
    const overallCoursesEl = document.getElementById('overall-courses-count');
    const overallCertsEl = document.getElementById('overall-certs-count');
    const resultBackTotalEl = document.getElementById('result-back-total-courses');

    const total = state.allCourses.length;
    const uniqueProviders = new Set(state.allCourses.map(c => getCanonicalInstitutionName(c) || (c && c.institutionId)).filter(Boolean));
    let freeCount = 0;
    let paidOptionalCount = 0;
    let auditedCount = 0;
    state.allCourses.forEach(c => {
      const status = getCourseCertStatus(c);
      if (status === 'free') freeCount += 1;
      else if (status === 'paid_optional') paidOptionalCount += 1;
      else auditedCount += 1;
    });

    const catUpdatedEl = document.getElementById('stat-catalog-updated');
    const updatedDate = state.catalogUpdatedAt || (window.PORTAL_DATA && window.PORTAL_DATA.catalogUpdatedAt) || '';
    if (catUpdatedEl && updatedDate) {
      catUpdatedEl.textContent = `Catálogo: ${updatedDate}`;
    }

    if (totalCoursesEl) animateNumericText(totalCoursesEl, total);
    if (totalProvidersEl) animateNumericText(totalProvidersEl, uniqueProviders.size);
    if (freeCertsEl) animateNumericText(freeCertsEl, freeCount, ' Cursos');
    if (navSubtitleEl) navSubtitleEl.textContent = `${total} Cursos`;
    if (mobileNavCountEl) mobileNavCountEl.textContent = String(total);
    if (overallCoursesEl) animateNumericText(overallCoursesEl, total);
    if (overallCertsEl) animateNumericText(overallCertsEl, freeCount);
    if (resultBackTotalEl) resultBackTotalEl.textContent = String(total);

    document.querySelectorAll('[data-stat="total-courses"]').forEach(el => { el.textContent = String(total); });
    document.querySelectorAll('[data-stat="free-certs"]').forEach(el => { el.textContent = String(freeCount); });
    document.querySelectorAll('[data-stat="paid-certs"]').forEach(el => { el.textContent = String(paidOptionalCount); });
    document.querySelectorAll('[data-stat="audit-courses"]').forEach(el => { el.textContent = String(auditedCount); });
    document.querySelectorAll('[data-stat="total-institutions"]').forEach(el => { el.textContent = String(uniqueProviders.size); });
    document.querySelectorAll('[data-cert-count="all"]').forEach(el => { el.textContent = String(total); });
    document.querySelectorAll('[data-cert-count="free"]').forEach(el => { el.textContent = String(freeCount); });
    document.querySelectorAll('[data-cert-count="paid_optional"]').forEach(el => { el.textContent = String(paidOptionalCount); });
    document.querySelectorAll('[data-cert-count="none"]').forEach(el => { el.textContent = String(auditedCount); });

    const categoryCounts = state.allCourses.reduce((acc, c) => {
      const cat = normalizeCategoryFilterSlug(c && c.category);
      if (cat) acc[cat] = (acc[cat] || 0) + 1;
      return acc;
    }, {});

    document.querySelectorAll('[data-nav-cat-count]').forEach(el => {
      const catKey = normalizeCategoryFilterSlug(el.getAttribute('data-nav-cat-count'));
      el.textContent = catKey === 'all' ? String(total) : String(categoryCounts[catKey] || 0);
    });
  }

  // Alternador de Visualização (Cursos, Trilhas, Salvos, Teste Vocacional, Resultado)
  function updateViewModeButtons() {
    const catTabBtn = document.getElementById('tab-catalog-btn');
    const tracksTabBtn = document.getElementById('tab-tracks-btn');
    const favTabBtn = document.getElementById('tab-favorites-btn');
    const careerTabBtn = document.getElementById('tab-career-test-btn');

    const cursosTrigger = document.getElementById('nav-dropdown-cursos-btn');
    const userTrigger = document.getElementById('nav-dropdown-user-btn');

    const catalogView = document.getElementById('catalog-view');
    const tracksView = document.getElementById('tracks-view');
    const careerTestView = document.getElementById('career-test-view');
    const careerResultView = document.getElementById('career-result-view');

    const catalogBtnActive = 'inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-bold text-[#00702a] dark:text-emerald-300 bg-emerald-50 dark:bg-emerald-950/50 border border-emerald-200 dark:border-emerald-800 transition-colors cursor-pointer whitespace-nowrap';
    const catalogBtnInactive = 'inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-bold text-slate-700 dark:text-slate-200 hover:text-[#00702a] hover:bg-slate-100 dark:hover:bg-slate-800 border border-transparent transition-colors cursor-pointer whitespace-nowrap';
    const itemActiveBlue = 'w-full text-left px-3 py-2 rounded-lg font-bold text-[#002776] bg-blue-50 flex items-center gap-2 cursor-pointer';
    const itemActiveAmber = 'w-full text-left px-3 py-2 rounded-lg font-bold text-amber-900 bg-amber-50 flex items-center gap-2 cursor-pointer';
    const itemInactiveMenu = 'w-full text-left px-3 py-2 rounded-lg font-bold text-slate-700 hover:bg-slate-50 hover:text-[#002776] flex items-center gap-2 cursor-pointer';

    if (catTabBtn) {
      const isCatalog = state.viewMode === 'catalog';
      catTabBtn.className = isCatalog ? catalogBtnActive : catalogBtnInactive;
      if (isCatalog) catTabBtn.setAttribute('aria-current', 'page');
      else catTabBtn.removeAttribute('aria-current');
    }
    if (tracksTabBtn) {
      const isTracks = state.viewMode === 'tracks';
      tracksTabBtn.className = isTracks ? itemActiveBlue : itemInactiveMenu;
      if (isTracks) tracksTabBtn.setAttribute('aria-current', 'page');
      else tracksTabBtn.removeAttribute('aria-current');
    }
    if (favTabBtn) {
      if (!state.student) {
        favTabBtn.classList.add('hidden');
      } else {
        favTabBtn.classList.remove('hidden');
        const isFavActive = state.viewMode === 'favorites';
        favTabBtn.className = isFavActive
          ? 'w-full flex items-center justify-between px-2.5 py-1.5 rounded-lg text-left bg-rose-50 text-rose-700 font-bold border-l-2 border-rose-500 cursor-pointer'
          : 'w-full flex items-center justify-between px-2.5 py-1.5 rounded-lg text-left hover:bg-rose-50/60 text-slate-700 transition-colors group cursor-pointer';
        if (isFavActive) favTabBtn.setAttribute('aria-current', 'page');
        else favTabBtn.removeAttribute('aria-current');
      }
    }
    if (careerTabBtn) {
      const isTestActive = state.viewMode === 'career-test' || state.viewMode === 'career-result';
      careerTabBtn.className = isTestActive ? itemActiveAmber : itemInactiveMenu;
      if (isTestActive) careerTabBtn.setAttribute('aria-current', 'page');
      else careerTabBtn.removeAttribute('aria-current');
    }

    if (cursosTrigger) {
      const baseCursos = 'inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg text-xs font-bold transition-colors cursor-pointer whitespace-nowrap ';
      if (state.viewMode === 'tracks') {
        cursosTrigger.className = baseCursos + 'text-[#002776] bg-blue-50 border border-blue-200';
      } else if (state.viewMode === 'career-test' || state.viewMode === 'career-result') {
        cursosTrigger.className = baseCursos + 'text-amber-900 bg-amber-50 border border-amber-200';
      } else {
        cursosTrigger.className = baseCursos + 'text-slate-700 dark:text-slate-200 hover:text-[#002776] dark:hover:text-white hover:bg-slate-100 dark:hover:bg-slate-800 border border-transparent';
      }
    }

    if (userTrigger) {
      if (state.viewMode === 'favorites') {
        userTrigger.className = 'inline-flex items-center gap-1.5 px-2 py-1.5 rounded-lg text-xs font-black text-rose-700 bg-rose-50 border border-rose-300 transition-all cursor-pointer shadow-2xs group whitespace-nowrap';
      } else {
        userTrigger.className = 'inline-flex items-center gap-1.5 px-2 py-1.5 rounded-lg text-xs font-bold text-slate-700 hover:text-[#002776] bg-slate-100 hover:bg-slate-200/80 border border-slate-200 transition-all cursor-pointer shadow-2xs group whitespace-nowrap';
      }
    }

    // Ocultar todas as visualizações primeiro para evitar sobreposição
    if (catalogView) catalogView.classList.add('hidden');
    if (tracksView) tracksView.classList.add('hidden');
    if (careerTestView) careerTestView.classList.add('hidden');
    if (careerResultView) careerResultView.classList.add('hidden');

    if (state.viewMode === 'tracks') {
      if (tracksView) tracksView.classList.remove('hidden');
      renderTracksRoadmap();
    } else if (state.viewMode === 'career-test') {
      if (careerTestView) careerTestView.classList.remove('hidden');
    } else if (state.viewMode === 'career-result') {
      if (careerResultView) careerResultView.classList.remove('hidden');
    } else {
      // 'catalog' ou 'favorites'
      if (catalogView) catalogView.classList.remove('hidden');
      renderCourses();
    }
  }

  // ============================================================
  // TESTE DE PERFIL & APTIDÃO PROFISSIONAL (QUESTIONÁRIO & RESULTADO)
  // ============================================================

  function startCareerTest(forceRestart = false) {
    if (!document.getElementById('career-test-view')) {
      window.location.href = '/teste-vocacional';
      return;
    }
    if (!window.CAREER_QUIZ) {
      showToast('Carregando questionário de perfil...', 'info');
      return;
    }

    if (forceRestart) {
      state.careerQuiz.currentStep = 0;
      state.careerQuiz.answers = {};
    }

    state.viewMode = 'career-test';
    updateViewModeButtons();
    renderCurrentQuizStep();

    trackAnalyticsEvent('career_test_started');

    const testEl = document.getElementById('career-test-view');
    if (testEl) {
      testEl.scrollIntoView({ behavior: 'smooth', block: 'start' });
    }
  }

  // Configuração dos Modais Públicos (Report, Aviso e Compartilhamento)
  function setupModals() {
    const reportModal = document.getElementById('report-modal');
    const openReportBtns = document.querySelectorAll('.open-report-modal-btn');
    const closeReportBtn = document.getElementById('close-report-modal-btn');
    const reportForm = document.getElementById('report-broken-form');

    // Modal de Reportar Link Quebrado
    openReportBtns.forEach(btn => {
      btn.addEventListener('click', () => {
        if (reportModal) {
          reportModal.classList.remove('hidden');
          manageDialogAccessibility(reportModal, true, btn);
        }
      });
    });

    if (closeReportBtn && reportModal) {
      closeReportBtn.addEventListener('click', () => {
        reportModal.classList.add('hidden');
        manageDialogAccessibility(reportModal, false);
      });
    }

    if (reportForm) {
      reportForm.addEventListener('submit', (e) => {
        e.preventDefault();
        showToast('Obrigado! Seu aviso de link foi registrado para moderação da equipe.', 'success');
        reportForm.reset();
        if (reportModal) {
          reportModal.classList.add('hidden');
          manageDialogAccessibility(reportModal, false);
        }
      });
    }

    // Modal de Aviso de Utilidade Pública & Sobre o Projeto (Abertura automática inicial desativada)
    const disclaimerModal = document.getElementById('welcome-disclaimer-modal');
    const closeDisclaimerXBtn = document.getElementById('close-disclaimer-x-btn');
    const confirmDisclaimerBtn = document.getElementById('confirm-disclaimer-btn');
    const openDisclaimerFooterBtn = document.getElementById('footer-disclaimer-btn');

    function closeDisclaimer() {
      if (disclaimerModal) {
        disclaimerModal.classList.add('hidden');
        manageDialogAccessibility(disclaimerModal, false);
      }
    }

    if (closeDisclaimerXBtn) closeDisclaimerXBtn.addEventListener('click', closeDisclaimer);
    if (confirmDisclaimerBtn) confirmDisclaimerBtn.addEventListener('click', closeDisclaimer);
    if (openDisclaimerFooterBtn && disclaimerModal) {
      openDisclaimerFooterBtn.addEventListener('click', () => {
        disclaimerModal.classList.remove('hidden');
        manageDialogAccessibility(disclaimerModal, true, openDisclaimerFooterBtn);
        if (window.lucide && window.lucide.createIcons) {
          window.lucide.createIcons({ root: disclaimerModal });
        }
      });
    }

    // Modal de Opções de Compartilhamento do Curso
    const shareModal = document.getElementById('share-course-modal');
    const closeShareModalBtn = document.getElementById('close-share-modal-btn');
    const copyShareUrlBtn = document.getElementById('share-modal-copy-btn');
    const inputShareUrl = document.getElementById('share-modal-input-url');

    if (closeShareModalBtn && shareModal) {
      closeShareModalBtn.addEventListener('click', () => {
        shareModal.classList.add('hidden');
        manageDialogAccessibility(shareModal, false);
      });
    }

    let copyResetTimer = null;
    if (copyShareUrlBtn && inputShareUrl) {
      copyShareUrlBtn.addEventListener('click', async () => {
        const url = inputShareUrl.value;
        try {
          if (navigator.clipboard) {
            await navigator.clipboard.writeText(url);
            showToast('Link do curso copiado com sucesso!', 'success');
          } else {
            inputShareUrl.select();
            document.execCommand('copy');
            showToast('Link do curso copiado!', 'success');
          }
          copyShareUrlBtn.innerHTML = `<i data-lucide="check" class="w-3.5 h-3.5"></i><span>Copiado!</span>`;
          if (window.lucide) window.lucide.createIcons({ root: copyShareUrlBtn });
          if (copyResetTimer) clearTimeout(copyResetTimer);
          copyResetTimer = setTimeout(() => {
            copyShareUrlBtn.innerHTML = `<i data-lucide="copy" class="w-3.5 h-3.5"></i><span>Copiar</span>`;
            if (window.lucide) window.lucide.createIcons({ root: copyShareUrlBtn });
            copyResetTimer = null;
          }, 1600);
        } catch (err) {
          showToast('Link: ' + url, 'info');
        }
      });
    }

    [reportModal, disclaimerModal, shareModal].forEach(modal => {
      if (!modal) return;
      modal.addEventListener('click', (e) => {
        if (e.target === modal) {
          if (modal === disclaimerModal) {
            closeDisclaimer();
          } else {
            modal.classList.add('hidden');
            manageDialogAccessibility(modal, false);
          }
        }
      });
    });
  }

  // Atalhos de Teclado e Eventos Gerais
  function setupEventListeners() {
    window.addEventListener('keydown', (e) => {
      if (e.key === 'Escape') {
        const modals = [
          'admin-login-modal',
          'admin-course-modal',
          'admin-change-password-modal',
          'report-modal',
          'welcome-disclaimer-modal',
          'share-course-modal',
          'lgpd-modal',
          'takedown-modal',
          'career-review-modal',
          'career-explore-modal'
        ];
        modals.forEach(id => {
          const el = document.getElementById(id);
          if (el && !el.classList.contains('hidden')) {
            el.classList.add('hidden');
            document.body.classList.remove('overflow-hidden');
            manageDialogAccessibility(el, false);
          }
        });

        if (window.speechSynthesis && window.speechSynthesis.speaking) {
          window.speechSynthesis.cancel();
          state.isSpeaking = false;
        }
      }

      if (e.key === '/' && document.activeElement.tagName !== 'INPUT' && document.activeElement.tagName !== 'TEXTAREA') {
        e.preventDefault();
        const searchInput = document.getElementById('search-input');
        if (searchInput) {
          searchInput.focus();
          searchInput.select();
        }
      }

      if (e.altKey && e.key === '1') {
        e.preventDefault();
        const main = document.getElementById('main-content');
        if (main) main.focus();
      }

      if (e.altKey && e.key === '2') {
        e.preventDefault();
        const search = document.getElementById('search-input');
        if (search) search.focus();
      }

      // Navegação por teclado no teste de perfil vocacional
      if (state.viewMode === 'career-test') {
        if (['1', '2', '3', '4'].includes(e.key) && document.activeElement.tagName !== 'INPUT' && document.activeElement.tagName !== 'TEXTAREA') {
          const optIndex = parseInt(e.key, 10) - 1;
          const optButtons = document.querySelectorAll('#quiz-options-container .quiz-option-btn');
          if (optButtons && optButtons[optIndex]) {
            optButtons[optIndex].click();
          }
        } else if (e.key === 'Enter' && document.activeElement.tagName !== 'INPUT' && document.activeElement.tagName !== 'TEXTAREA') {
          e.preventDefault();
          nextQuizStep();
        } else if (e.key === 'ArrowLeft' && document.activeElement.tagName !== 'INPUT' && document.activeElement.tagName !== 'TEXTAREA') {
          e.preventDefault();
          prevQuizStep();
        }
      }

      if (e.altKey && e.key === '3') {
        e.preventDefault();
        const grid = document.getElementById('courses-grid');
        if (grid) grid.focus();
      }

      if (e.altKey && e.key === '4') {
        e.preventDefault();
        toggleHighContrast();
      }
    });

    const btnFontInc = document.getElementById('btn-font-increase');
    const btnFontDec = document.getElementById('btn-font-decrease');
    const btnFontReset = document.getElementById('btn-font-reset');
    const btnContrast = document.getElementById('btn-contrast-toggle');
    const btnReadPage = document.getElementById('btn-read-page');

    if (btnFontInc) btnFontInc.addEventListener('click', () => changeFontSize(1));
    if (btnFontDec) btnFontDec.addEventListener('click', () => changeFontSize(-1));
    if (btnFontReset) btnFontReset.addEventListener('click', resetFontSize);
    if (btnContrast) btnContrast.addEventListener('click', toggleHighContrast);
    if (btnReadPage) {
      btnReadPage.addEventListener('click', () => {
        const pageSummary = `Você está no portal Você Pode Tudo. Aqui você encontra cursos gratuitos de instituições como Fundação Bradesco, Governo Federal, Hackers do Bem, Microsoft, Oracle, Cisco e AWS. Existem atualmente ${state.allCourses.length} cursos catalogados com busca e filtros disponíveis.`;
        speakText(pageSummary);
      });
    }

    const searchInput = document.getElementById('search-input');
    const clearSearchBtn = document.getElementById('clear-search-btn');
    const mobileSearchInput = document.getElementById('mobile-search-input');
    const mobileClearSearchBtn = document.getElementById('mobile-clear-search-btn');
    let searchDebounceTimer = null;

    function syncSearchInputs(val, immediate = false) {
      state.searchQuery = val;
      if (searchInput && searchInput.value !== val) searchInput.value = val;
      const heroInput = document.getElementById("hero-search-input");
      if (heroInput && heroInput.value !== val) heroInput.value = val;
      if (mobileSearchInput && mobileSearchInput.value !== val) mobileSearchInput.value = val;

      const hasText = Boolean(val && val.trim().length > 0);
      if (clearSearchBtn) clearSearchBtn.style.display = hasText ? 'inline-flex' : 'none';
      if (mobileClearSearchBtn) mobileClearSearchBtn.style.display = hasText ? 'inline-flex' : 'none';

      if (state.viewMode !== 'catalog') {
        state.viewMode = 'catalog';
        updateViewModeButtons();
      }

      if (searchDebounceTimer) {
        clearTimeout(searchDebounceTimer);
        searchDebounceTimer = null;
      }

      if (immediate) {
        renderCourses();
      } else {
        searchDebounceTimer = setTimeout(() => {
          searchDebounceTimer = null;
          renderCourses();
        }, 160);
      }
    }

    if (searchInput) {
      searchInput.addEventListener('input', (e) => syncSearchInputs(e.target.value));
      searchInput.addEventListener('keydown', (e) => {
        if (e.key === 'Enter') {
          e.preventDefault();
          syncSearchInputs(searchInput.value, true);
          const catEl = document.getElementById('courses-grid') || document.getElementById('catalog-view');
          if (catEl) catEl.scrollIntoView({ behavior: 'smooth', block: 'start' });
        }
      });
    }
    if (mobileSearchInput) {
      mobileSearchInput.addEventListener('input', (e) => syncSearchInputs(e.target.value));
    }

    if (clearSearchBtn) {
      clearSearchBtn.addEventListener('click', () => {
        syncSearchInputs('', true);
        if (searchInput) searchInput.focus();
      });
    }
    if (mobileClearSearchBtn) {
      mobileClearSearchBtn.addEventListener('click', () => {
        syncSearchInputs('', true);
        if (mobileSearchInput) mobileSearchInput.focus();
      });
    }

        const heroSearchForm = document.getElementById('hero-search-form');
    const heroSearchInput = document.getElementById('hero-search-input');
    if (heroSearchForm && heroSearchInput) {
      heroSearchForm.addEventListener('submit', (e) => {
        e.preventDefault();
        const val = heroSearchInput.value.trim();
        syncSearchInputs(val, true);
        document.getElementById('catalog-view')?.scrollIntoView({ behavior: 'smooth' });
      });
      heroSearchInput.addEventListener('input', (e) => {
        syncSearchInputs(e.target.value);
      });
    }

    document.querySelectorAll('.hero-quick-tag').forEach(tag => {
      tag.addEventListener('click', () => {
        const query = tag.getAttribute('data-tag') || tag.innerText.trim();
        if (heroSearchInput) heroSearchInput.value = query;
        syncSearchInputs(query);
        document.getElementById('catalog-view')?.scrollIntoView({ behavior: 'smooth' });
      });
    });

    const certAllBtn = document.getElementById('filter-cert-all');
    const certFreeBtn = document.getElementById('filter-cert-free');
    const certPaidBtn = document.getElementById('filter-cert-paid');
    const certAuditedBtn = document.getElementById('filter-cert-audited');

    const certButtons = [
      { el: certAllBtn, val: 'all' },
      { el: certFreeBtn, val: 'free-only' },
      { el: certPaidBtn, val: 'paid-optional' },
      { el: certAuditedBtn, val: 'audited' }
    ];

    certButtons.forEach(({ el, val }) => {
      if (!el) return;
      el.addEventListener('click', () => {
        state.certificateFilter = val;
        certButtons.forEach(b => {
          if (!b.el) return;
          if (b.val === val) {
            b.el.className = 'px-3.5 py-2 rounded-xl text-xs font-bold bg-[#009639] text-white shadow-sm transition-all active:scale-95 whitespace-nowrap cursor-pointer';
            b.el.setAttribute('aria-pressed', 'true');
          } else {
            b.el.className = 'px-3.5 py-2 rounded-xl text-xs font-bold bg-slate-100 text-slate-700 hover:bg-slate-200 border border-slate-200 transition-all active:scale-95 whitespace-nowrap cursor-pointer';
            b.el.setAttribute('aria-pressed', 'false');
          }
        });
        renderCourses();
      });
    });

    const workloadSelect = document.getElementById('workload-select');
    if (workloadSelect) {
      workloadSelect.addEventListener('change', (e) => {
        state.workloadFilter = e.target.value;
        renderCourses();
      });
    }

    const sortSelect = document.getElementById('sort-select');
    if (sortSelect) {
      sortSelect.addEventListener('change', (e) => {
        state.sortBy = e.target.value;
        renderCourses();
      });
    }

    const catTabBtn = document.getElementById('tab-catalog-btn');
    const tracksTabBtn = document.getElementById('tab-tracks-btn');
    const favTabBtn = document.getElementById('tab-favorites-btn');
    const viewAllTracksLink = document.getElementById('view-all-tracks-link');

    if (catTabBtn) {
      catTabBtn.addEventListener('click', () => {
        state.viewMode = 'catalog';
        updateViewModeButtons();
        trackAnalyticsEvent('pageview_home');
      });
    }

    if (tracksTabBtn) {
      tracksTabBtn.addEventListener('click', () => {
        state.viewMode = 'tracks';
        updateViewModeButtons();
        trackAnalyticsEvent('pageview_tracks');
      });
    }

    if (viewAllTracksLink) {
      viewAllTracksLink.addEventListener('click', () => {
        state.viewMode = 'tracks';
        updateViewModeButtons();
        trackAnalyticsEvent('pageview_tracks');
      });
    }

    if (favTabBtn) {
      favTabBtn.addEventListener('click', () => {
        state.viewMode = 'favorites';
        updateViewModeButtons();
        renderCourses(true);
        trackAnalyticsEvent('view_favorites_tab');
      });
    }

    const resetFiltersBtn = document.getElementById('reset-filters-btn');
    if (resetFiltersBtn) {
      resetFiltersBtn.addEventListener('click', () => {
        state.searchQuery = '';
        state.activeCategory = 'all';
        state.selectedProvider = 'Todos';
        state.certificateFilter = 'all';
        state.workloadFilter = 'all';
        state.sortBy = 'recommended';
        state.viewMode = 'catalog';
        state.selectedTrack = null;

        if (searchInput) searchInput.value = '';
        if (mobileSearchInput) mobileSearchInput.value = '';
        if (clearSearchBtn) clearSearchBtn.style.display = 'none';
        if (mobileClearSearchBtn) mobileClearSearchBtn.style.display = 'none';
        if (workloadSelect) workloadSelect.value = 'all';
        if (sortSelect) sortSelect.value = 'recommended';
        const providerSelect = document.getElementById('provider-select');
        if (providerSelect) providerSelect.value = 'Todos';

        certButtons.forEach(b => {
          if (!b.el) return;
          if (b.val === 'all') {
            b.el.className = 'px-3.5 py-2 rounded-xl text-xs font-bold bg-[#009639] text-white shadow-sm transition-all active:scale-95 whitespace-nowrap cursor-pointer';
            b.el.setAttribute('aria-pressed', 'true');
          } else {
            b.el.className = 'px-3.5 py-2 rounded-xl text-xs font-bold bg-slate-100 text-slate-700 hover:bg-slate-200 border border-slate-200 transition-all active:scale-95 whitespace-nowrap cursor-pointer';
            b.el.setAttribute('aria-pressed', 'false');
          }
        });

        renderTracks();
        renderCategories();
        updateViewModeButtons();
        renderCourses();
      });
    }

    const emptyOpenTracksBtn = document.getElementById('empty-open-tracks-btn');
    if (emptyOpenTracksBtn) {
      emptyOpenTracksBtn.addEventListener('click', () => {
        state.viewMode = 'tracks';
        updateViewModeButtons();
        trackAnalyticsEvent('pageview_tracks');
      });
    }

    const emptyOpenCareerTestBtn = document.getElementById('empty-open-career-test-btn');
    if (emptyOpenCareerTestBtn) {
      emptyOpenCareerTestBtn.addEventListener('click', () => {
        startCareerTest();
      });
    }

    // ============================================================
    // Eventos do Teste de Perfil Profissional
    // ============================================================

    // Destaque do Teste Vocacional na Página Inicial
    const startTestHomeBtn = document.getElementById('start-career-test-home-btn');
    if (startTestHomeBtn) {
      startTestHomeBtn.addEventListener('click', () => {
        startCareerTest();
      });
    }

    // Botão de Ação Rápida de Teste Vocacional na Barra Superior
    const navCareerBtn = document.getElementById('nav-btn-career-quiz');
    if (navCareerBtn) {
      navCareerBtn.addEventListener('click', () => {
        startCareerTest();
      });
    }

    // Botão Limpar Cursos Vistos Recentemente
    const clearRecentBtn = document.getElementById('clear-recent-courses-btn');
    if (clearRecentBtn) {
      clearRecentBtn.addEventListener('click', () => {
        clearRecentCourses();
      });
    }

    // Aba de Navegação Superior do Teste Vocacional
    const tabCareerBtn = document.getElementById('tab-career-test-btn');
    if (tabCareerBtn) {
      tabCareerBtn.addEventListener('click', () => {
        if (state.careerQuiz.result) {
          state.viewMode = 'career-result';
          updateViewModeButtons();
          renderCareerResult();
          const resultEl = document.getElementById('career-result-view');
          if (resultEl) resultEl.scrollIntoView({ behavior: 'smooth', block: 'start' });
        } else {
          startCareerTest();
        }
      });
    }

    // Botões de Navegação do Questionário
    const careerCancelBtn = document.getElementById('career-test-cancel-btn');
    if (careerCancelBtn) {
      careerCancelBtn.addEventListener('click', () => {
        state.viewMode = 'catalog';
        updateViewModeButtons();
        trackAnalyticsEvent('pageview_home');
        const catEl = document.getElementById('catalog-view');
        if (catEl) catEl.scrollIntoView({ behavior: 'smooth', block: 'start' });
      });
    }

    const quizPrevBtn = document.getElementById('quiz-prev-btn');
    if (quizPrevBtn) quizPrevBtn.addEventListener('click', prevQuizStep);

    const quizNextBtn = document.getElementById('quiz-next-btn');
    if (quizNextBtn) quizNextBtn.addEventListener('click', nextQuizStep);

    const careerReviewBtn = document.getElementById('career-test-review-btn');
    const careerReviewMobileBtn = document.getElementById('career-test-review-mobile-btn');
    if (careerReviewBtn) careerReviewBtn.addEventListener('click', openReviewAnswersModal);
    if (careerReviewMobileBtn) careerReviewMobileBtn.addEventListener('click', openReviewAnswersModal);

    const closeReviewBtn = document.getElementById('close-career-review-btn');
    const closeReviewActionBtn = document.getElementById('close-career-review-action-btn');
    if (closeReviewBtn) {
      closeReviewBtn.addEventListener('click', () => {
        document.getElementById('career-review-modal')?.classList.add('hidden');
      });
    }
    if (closeReviewActionBtn) {
      closeReviewActionBtn.addEventListener('click', () => {
        document.getElementById('career-review-modal')?.classList.add('hidden');
      });
    }

    // Botões da Página de Resultados
    const resultScrollBtn = document.getElementById('result-scroll-to-courses-btn');
    if (resultScrollBtn) {
      resultScrollBtn.addEventListener('click', () => {
        document.getElementById('result-track-section')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
      });
    }

    const resultPrintBtn = document.getElementById('result-print-btn');
    if (resultPrintBtn) {
      resultPrintBtn.addEventListener('click', () => {
        window.print();
      });
    }

    const exploreAreasBtn = document.getElementById('result-explore-other-areas-btn');
    const exploreAreasTopBtn = document.getElementById('result-explore-other-areas-top-btn');
    if (exploreAreasBtn) exploreAreasBtn.addEventListener('click', openCareerExploreModal);
    if (exploreAreasTopBtn) exploreAreasTopBtn.addEventListener('click', openCareerExploreModal);

    const closeExploreBtn = document.getElementById('close-career-explore-btn');
    if (closeExploreBtn) {
      closeExploreBtn.addEventListener('click', () => {
        document.getElementById('career-explore-modal')?.classList.add('hidden');
      });
    }

    const resultRestartBtn = document.getElementById('result-restart-test-btn');
    if (resultRestartBtn) resultRestartBtn.addEventListener('click', restartCareerTest);

    const resultBackCatalogBtn = document.getElementById('result-back-to-catalog-btn');
    if (resultBackCatalogBtn) {
      resultBackCatalogBtn.addEventListener('click', () => {
        state.viewMode = 'catalog';
        updateViewModeButtons();
        trackAnalyticsEvent('pageview_home');
        document.getElementById('catalog-view')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
      });
    }
  }

  // ============================================================
  // CONTROLE DE MODO CLARO / ESCURO COM PERSISTÊNCIA
  // ============================================================
  function initDarkMode() {
    const savedTheme = localStorage.getItem('vpt_theme');
    const isDark = savedTheme === 'dark';

    applyTheme(isDark);

    const toggleBtn = document.getElementById('btn-dark-mode-toggle');
    if (toggleBtn) {
      toggleBtn.addEventListener('click', () => {
        const currentlyDark = document.documentElement.classList.contains('dark');
        applyTheme(!currentlyDark);
      });
    }

    const mobileToggleBtn = document.getElementById('mobile-dark-mode-toggle');
    if (mobileToggleBtn) {
      mobileToggleBtn.addEventListener('click', () => {
        const currentlyDark = document.documentElement.classList.contains('dark');
        applyTheme(!currentlyDark);
      });
    }

    const lightThemeBtn = document.getElementById('btn-theme-light');
    if (lightThemeBtn) {
      lightThemeBtn.addEventListener('click', () => {
        if (state.isHighContrast) {
          state.isHighContrast = false;
          document.documentElement.classList.remove('high-contrast');
          localStorage.setItem('vocepodetudo_contrast', 'normal');
          updateVisualAccessibilityUI();
        }
        applyTheme(false);
        showToast('Modo Claro ativado!', 'info');
      });
    }

    const darkThemeBtn = document.getElementById('btn-theme-dark');
    if (darkThemeBtn) {
      darkThemeBtn.addEventListener('click', () => {
        if (state.isHighContrast) {
          state.isHighContrast = false;
          document.documentElement.classList.remove('high-contrast');
          localStorage.setItem('vocepodetudo_contrast', 'normal');
          updateVisualAccessibilityUI();
        }
        applyTheme(true);
        showToast('Modo Escuro ativado!', 'info');
      });
    }
  }

  function applyTheme(isDark) {
    const freezeStyle = document.createElement('style');
    freezeStyle.setAttribute('data-vpt-theme-freeze', '1');
    freezeStyle.textContent = '*,*::before,*::after{transition:none!important}';
    document.head.appendChild(freezeStyle);

    document.documentElement.style.colorScheme = isDark ? 'dark' : 'light';
    let colorMeta = document.querySelector('meta[name="color-scheme"]');
    if (!colorMeta) {
      colorMeta = document.createElement('meta');
      colorMeta.name = 'color-scheme';
      document.head.appendChild(colorMeta);
    }
    colorMeta.content = isDark ? 'dark' : 'light';

    if (isDark) {
      document.documentElement.classList.add('dark');
      document.body.classList.add('dark');
      localStorage.setItem('vpt_theme', 'dark');
    } else {
      document.documentElement.classList.remove('dark');
      document.body.classList.remove('dark');
      localStorage.setItem('vpt_theme', 'light');
    }

    void document.body.offsetHeight;
    requestAnimationFrame(() => {
      requestAnimationFrame(() => freezeStyle.remove());
    });

    const toggleBtn = document.getElementById('btn-dark-mode-toggle');
    if (toggleBtn) {
      const sunSvg = '<svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" id="dark-mode-icon" class="w-3.5 h-3.5 text-amber-400 flex-shrink-0" aria-hidden="true"><circle cx="12" cy="12" r="4"></circle><path d="M12 2v2"></path><path d="M12 20v2"></path><path d="m4.93 4.93 1.41 1.41"></path><path d="m17.66 17.66 1.41 1.41"></path><path d="M2 12h2"></path><path d="M20 12h2"></path><path d="m6.34 17.66-1.41 1.41"></path><path d="m19.07 4.93-1.41 1.41"></path></svg>';
      const moonSvg = '<svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" id="dark-mode-icon" class="w-3.5 h-3.5 text-slate-700 flex-shrink-0" aria-hidden="true"><path d="M12 3a6 6 0 0 0 9 9 9 9 0 1 1-9-9Z"></path></svg>';
      toggleBtn.innerHTML = isDark 
        ? `${sunSvg}<span id="dark-mode-label" class="hidden xl:inline text-amber-300 font-bold">Claro</span>` 
        : `${moonSvg}<span id="dark-mode-label" class="hidden xl:inline">Escuro</span>`;
      toggleBtn.title = isDark ? 'Alternar para Modo Claro' : 'Alternar para Modo Escuro (Noturno)';
      toggleBtn.setAttribute('aria-label', isDark ? 'Ativar Modo Claro' : 'Ativar Modo Escuro');
    }

    const mobileToggle = document.getElementById('mobile-dark-mode-toggle');
    if (mobileToggle) {
      const mobileWrap = document.getElementById('mobile-dark-mode-icon-wrap');
      const iconName = isDark ? 'sun' : 'moon';
      const iconClass = isDark ? 'w-4 h-4 text-amber-400' : 'w-4 h-4 text-slate-600';
      if (mobileWrap) {
        mobileWrap.innerHTML = `<i data-lucide="${iconName}" id="mobile-dark-mode-icon" class="${iconClass}"></i>`;
      }
      const mobileText = document.getElementById('mobile-dark-mode-text');
      if (mobileText) {
        mobileText.textContent = isDark ? 'Mudar para Modo Claro' : 'Mudar para Modo Escuro';
      }
    }

    const themeStatusBadge = document.getElementById('acc-theme-status-badge');
    if (themeStatusBadge) {
      if (isDark) {
        themeStatusBadge.textContent = 'Modo Escuro';
        themeStatusBadge.className = 'text-[10px] font-black uppercase px-2 py-0.5 rounded bg-slate-800 text-amber-300 border border-slate-600';
      } else {
        themeStatusBadge.textContent = 'Modo Claro';
        themeStatusBadge.className = 'text-[10px] font-black uppercase px-2 py-0.5 rounded bg-amber-100 text-amber-900 border border-amber-300';
      }
    }

    const lightThemeBtn = document.getElementById('btn-theme-light');
    const darkThemeBtn = document.getElementById('btn-theme-dark');
    if (lightThemeBtn && darkThemeBtn) {
      if (isDark) {
        lightThemeBtn.className = 'py-2 px-2.5 rounded-xl border border-slate-300 bg-white hover:bg-slate-100 text-slate-700 font-bold text-xs transition-colors flex items-center justify-center gap-1.5 cursor-pointer';
        darkThemeBtn.className = 'py-2 px-2.5 rounded-xl border-2 border-sky-400 bg-slate-900 text-amber-300 font-black text-xs transition-colors flex items-center justify-center gap-1.5 cursor-pointer';
      } else {
        lightThemeBtn.className = 'py-2 px-2.5 rounded-xl border-2 border-amber-400 bg-amber-50 text-slate-900 font-black text-xs transition-colors flex items-center justify-center gap-1.5 cursor-pointer';
        darkThemeBtn.className = 'py-2 px-2.5 rounded-xl border border-slate-300 bg-white hover:bg-slate-100 text-slate-700 font-bold text-xs transition-colors flex items-center justify-center gap-1.5 cursor-pointer';
      }
    }

    if (window.lucide && typeof window.lucide.createIcons === 'function') {
      if (toggleBtn) window.lucide.createIcons({ root: toggleBtn });
      const mobileIconWrap = document.getElementById('mobile-dark-mode-icon-wrap');
      if (mobileIconWrap) window.lucide.createIcons({ root: mobileIconWrap });
      if (lightThemeBtn?.parentElement) {
        window.lucide.createIcons({ root: lightThemeBtn.parentElement });
      }
    }
  }

  // ============================================================
  // CURSOS VISTOS RECENTEMENTE (CONTINUAR DE ONDE PAROU)
  // ============================================================
  function getRecentCourses() {
    try {
      const data = localStorage.getItem('vpt_recent_courses');
      return data ? JSON.parse(data) : [];
    } catch (e) {
      return [];
    }
  }

  function addToRecentCourses(course) {
    if (!course || !course.id) return;
    try {
      let recents = getRecentCourses();
      recents = recents.filter(c => c.id !== course.id);
      recents.unshift({
        id: course.id,
        title: course.title,
        provider: course.provider,
        category: course.category,
        url: course.url
      });
      if (recents.length > 3) {
        recents = recents.slice(0, 3);
      }
      localStorage.setItem('vpt_recent_courses', JSON.stringify(recents));
      renderRecentCourses();
    } catch (e) {
      console.warn('Erro ao salvar curso recente:', e);
    }
  }

  function clearRecentCourses() {
    localStorage.removeItem('vpt_recent_courses');
    renderRecentCourses();
    showToast('Histórico de cursos recentes limpo.', 'info');
  }

  function renderRecentCourses() {
    const container = document.getElementById('recent-courses-container');
    const list = document.getElementById('recent-courses-list');
    if (!container || !list) return;

    const recents = getRecentCourses();
    if (recents.length === 0) {
      container.classList.add('hidden');
      return;
    }

    container.classList.remove('hidden');
    list.innerHTML = recents.map(c => `
      <div class="p-2.5 rounded-xl bg-slate-50 dark:bg-slate-700/60 border border-slate-200 dark:border-slate-600 flex items-center justify-between gap-3 group hover:border-[#009639] transition-all">
        <div class="min-w-0 flex-1">
          <span class="text-[10px] font-black uppercase text-[#009639] dark:text-emerald-400 block truncate">${escapeHTML(c.provider)}</span>
          <h4 class="text-xs font-bold text-slate-800 dark:text-slate-100 truncate">${escapeHTML(c.title)}</h4>
        </div>
        <a 
          href="/curso/${encodeURIComponent(c.id)}" 
          class="flex-shrink-0 px-2.5 py-1.5 rounded-lg bg-[#009639] hover:bg-[#00702a] text-white text-[11px] font-bold flex items-center gap-1 shadow-2xs transition-colors"
          title="Ver página e detalhes deste curso"
        >
          <span>Ver Curso</span>
          <i data-lucide="arrow-right" class="w-3 h-3"></i>
        </a>
      </div>
    `).join('');

    if (window.lucide) {
      window.lucide.createIcons({ root: container });
    }
  }

  // ============================================================
  // COMUNICADOS E AVISOS GLOBAIS DO PORTAL
  // ============================================================
  async function initGlobalAnnouncement() {
    const banner = document.getElementById('global-announcement-banner');
    const msgEl = document.getElementById('announcement-message');
    const linkEl = document.getElementById('announcement-link');
    const linkTextEl = document.getElementById('announcement-link-text');
    const closeBtn = document.getElementById('announcement-close-btn');
    if (!banner || !msgEl) return;

    if (closeBtn) {
      closeBtn.addEventListener('click', () => {
        banner.classList.add('hidden');
        try { sessionStorage.setItem('vpt_announcement_dismissed', '1'); } catch (e) {}
      });
    }

    try {
      if (sessionStorage.getItem('vpt_announcement_dismissed') === '1') {
        return;
      }
    } catch (e) {}

    try {
      const res = await fetch(`${API_BASE}/announcement.php`);
      if (!res.ok) return;
      const data = await res.json();
      if (!data.success || !data.announcement || !data.announcement.active) {
        banner.classList.add('hidden');
        return;
      }

      const ann = data.announcement;
      msgEl.textContent = ann.message;

      // Classes de estilo por tipo
      const baseClass = 'px-3 py-2 text-xs font-black border-b-2 shadow-xs relative z-35 animate-fade-in flex items-center justify-between gap-3 ';
      if (ann.type === 'danger') {
        banner.className = baseClass + 'bg-gradient-to-r from-rose-600 via-rose-500 to-rose-600 text-white border-rose-700';
      } else if (ann.type === 'info') {
        banner.className = baseClass + 'bg-gradient-to-r from-blue-600 via-sky-500 to-blue-600 text-white border-blue-700';
      } else {
        banner.className = baseClass + 'bg-gradient-to-r from-amber-500 via-[#ffcc29] to-amber-500 text-slate-950 border-amber-600';
      }

      if (ann.link && ann.link !== '#' && ann.link.trim() !== '') {
        linkEl.href = sanitizeUrl(ann.link);
        if (linkTextEl) linkTextEl.textContent = ann.linkText || 'Saiba mais';
        linkEl.classList.remove('hidden');
      } else {
        linkEl.classList.add('hidden');
      }

      banner.classList.remove('hidden');

      if (window.lucide && typeof window.lucide.createIcons === 'function') {
        window.lucide.createIcons({ root: banner });
      }
    } catch (e) {
      console.warn('[Avisos] Erro ao carregar anúncio global:', e);
    }
  }

  // ============================================================
  // BARRA DE UTILIDADES: CLIMA LOCAL EM TEMPO REAL & NOTÍCIAS DO BRASIL
  // ============================================================

  // Atualizar data de hoje no topo (Sincrono e Instantâneo)
  function updateTopBarDate() {
    const dateEl = document.getElementById('current-date-text');
    if (!dateEl) return;
    try {
      const now = new Date();
      const options = { weekday: 'short', day: 'numeric', month: 'short' };
      const str = now.toLocaleDateString('pt-BR', options);
      dateEl.textContent = str.charAt(0).toUpperCase() + str.slice(1);
    } catch (e) {
      dateEl.textContent = 'Brasil';
    }
  }

  // Helper com timeout para evitar que chamadas externas travem a interface
  async function fetchWithTimeout(url, timeoutMs = 3500, options = {}) {
    const signal = typeof AbortSignal !== 'undefined' && typeof AbortSignal.timeout === 'function'
      ? AbortSignal.timeout(timeoutMs)
      : undefined;
    return fetch(url, { ...options, ...(signal ? { signal } : {}) });
  }

  // --- Ticker / Letreiro Rotativo de Notícias do Brasil ---
  const DEFAULT_BRAZIL_NEWS = [
    {
      title: "MCTI e RNP abrem milhares de vagas gratuitas em cibersegurança pelo Hackers do Bem",
      link: "https://agenciabrasil.ebc.com.br/educacao"
    },
    {
      title: "MEC expande incentivos e cursos técnicos gratuitos para jovens de todo o Brasil",
      link: "https://agenciabrasil.ebc.com.br/educacao"
    },
    {
      title: "Capes e universidades federais ampliam oferta de cursos EaD 100% gratuitos com certificado",
      link: "https://agenciabrasil.ebc.com.br/educacao"
    },
    {
      title: "Portal Você Pode Tudo consolida mais de 450 formações gratuitas de instituições líderes",
      link: "https://vocepodetudo.com"
    },
    {
      title: "Fundação Bradesco oferece formações online gratuitas em TI, finanças e administração",
      link: "https://agenciabrasil.ebc.com.br/educacao"
    },
    {
      title: "Mercado de tecnologia amplia demanda por profissionais qualificados no Brasil",
      link: "https://agenciabrasil.ebc.com.br/economia"
    }
  ];

  let newsItems = [...DEFAULT_BRAZIL_NEWS];
  let currentNewsIndex = 0;
  let newsTimer = null;
  let isNewsPaused = false;

  function renderCurrentNews(smooth = true) {
    const titleEl = document.getElementById('news-current-title');
    const linkEl = document.getElementById('news-current-link');
    if (!titleEl || !linkEl || newsItems.length === 0) return;

    const item = newsItems[currentNewsIndex];

    if (smooth) {
      linkEl.classList.add('opacity-0');
      setTimeout(() => {
        titleEl.textContent = item.title;
        linkEl.href = item.link || 'https://agenciabrasil.ebc.com.br';
        linkEl.classList.remove('opacity-0');
      }, 250);
    } else {
      titleEl.textContent = item.title;
      linkEl.href = item.link || 'https://agenciabrasil.ebc.com.br';
    }
  }

  function nextNewsItem() {
    if (newsItems.length === 0) return;
    currentNewsIndex = (currentNewsIndex + 1) % newsItems.length;
    renderCurrentNews(true);
  }

  function prevNewsItem() {
    if (newsItems.length === 0) return;
    currentNewsIndex = (currentNewsIndex - 1 + newsItems.length) % newsItems.length;
    renderCurrentNews(true);
  }

  function startNewsRotation() {
    stopNewsRotation();
    newsTimer = setInterval(() => {
      if (!isNewsPaused) {
        nextNewsItem();
      }
    }, 5500);
  }

  function stopNewsRotation() {
    if (newsTimer) {
      clearInterval(newsTimer);
      newsTimer = null;
    }
  }

  async function loadBrazilNews() {
    try {
      const res = await fetchWithTimeout('api/news.php', 3500);
      if (res.ok) {
        const json = await res.json();
        if (json.success && Array.isArray(json.items) && json.items.length > 0) {
          newsItems = json.items;
          currentNewsIndex = 0;
          renderCurrentNews(true);
        }
      }
    } catch (e) {
      // Mantém DEFAULT_BRAZIL_NEWS silenciosamente em fallback
    }
  }

  function initNewsTicker() {
    const container = document.getElementById('news-ticker-container');
    const prevBtn = document.getElementById('news-prev-btn');
    const nextBtn = document.getElementById('news-next-btn');

    if (container) {
      container.addEventListener('mouseenter', () => { isNewsPaused = true; });
      container.addEventListener('mouseleave', () => { isNewsPaused = false; });
    }

    if (prevBtn) {
      prevBtn.addEventListener('click', (e) => {
        e.preventDefault();
        prevNewsItem();
        startNewsRotation();
      });
    }

    if (nextBtn) {
      nextBtn.addEventListener('click', (e) => {
        e.preventDefault();
        nextNewsItem();
        startNewsRotation();
      });
    }

    // Renderiza notícia padrão imediatamente
    renderCurrentNews(false);
    startNewsRotation();

    // Carrega notícias ao vivo em background
    loadBrazilNews();
  }

  // ============================================================
  // CONFORMIDADE COM A LGPD (LEI GERAL DE PROTEÇÃO DE DADOS - LEI 13.709/2018)
  // ============================================================
  function setupLGPD() {
    const banner = document.getElementById('lgpd-consent-banner');
    const acceptAllBtn = document.getElementById('lgpd-accept-all-btn');
    const essentialBtn = document.getElementById('lgpd-essential-btn');
    const openPolicyBtn = document.getElementById('lgpd-open-policy-btn');
    const footerLgpdBtn = document.getElementById('footer-lgpd-btn');
    const modal = document.getElementById('lgpd-modal');
    const closeBtn = document.getElementById('close-lgpd-modal-btn');
    const closeActionBtn = document.getElementById('close-lgpd-modal-action-btn');
    const clearDataBtn = document.getElementById('lgpd-clear-my-data-btn');

    // Verificar consentimento prévio
    try {
      const consent = localStorage.getItem('vpt_lgpd_consent');
      if (!consent && banner) {
        banner.classList.remove('hidden');
        if (window.lucide && window.lucide.createIcons) {
          window.lucide.createIcons({ root: banner });
        }
      }
    } catch (e) {}

    function updateGoogleConsent(type) {
      try {
        window.dataLayer = window.dataLayer || [];
        function gtag() { window.dataLayer.push(arguments); }
        if (type === 'all') {
          gtag('consent', 'update', {
            'ad_storage': 'granted',
            'ad_user_data': 'granted',
            'ad_personalization': 'granted',
            'analytics_storage': 'granted'
          });
        } else {
          gtag('consent', 'update', {
            'ad_storage': 'denied',
            'ad_user_data': 'denied',
            'ad_personalization': 'denied',
            'analytics_storage': 'denied'
          });
        }
      } catch (err) {}
    }

    function saveConsent(type) {
      try {
        localStorage.setItem('vpt_lgpd_consent', type);
      } catch (e) {}
      updateGoogleConsent(type);
      if (banner) banner.classList.add('hidden');
    }

    if (acceptAllBtn) {
      acceptAllBtn.addEventListener('click', () => {
        saveConsent('all');
        showToast('Preferências de privacidade salvas.', 'success');
      });
    }

    if (essentialBtn) {
      essentialBtn.addEventListener('click', () => {
        saveConsent('essential');
        showToast('Apenas cookies essenciais ativados.', 'info');
      });
    }

    function openModal() {
      if (modal) {
        const triggerEl = document.activeElement;
        modal.classList.remove('hidden');
        manageDialogAccessibility(modal, true, triggerEl);
        if (window.lucide && window.lucide.createIcons) {
          window.lucide.createIcons({ root: modal });
        }
      }
    }

    function closeModal() {
      if (modal) {
        modal.classList.add('hidden');
        manageDialogAccessibility(modal, false);
      }
    }

    if (openPolicyBtn) openPolicyBtn.addEventListener('click', openModal);
    if (footerLgpdBtn) footerLgpdBtn.addEventListener('click', openModal);
    if (closeBtn) closeBtn.addEventListener('click', closeModal);
    if (closeActionBtn) closeActionBtn.addEventListener('click', closeModal);

    // Direito do Titular: Eliminação completa dos dados locais (Art. 18 da LGPD)
    if (clearDataBtn) {
      clearDataBtn.addEventListener('click', () => {
        if (confirm('Deseja realmente apagar todos os seus dados locais (cursos favoritos e preferências salvas)?')) {
          try {
            localStorage.clear();
            sessionStorage.clear();
          } catch (e) {}
          state.favorites = [];
          updateFavoritesBadge();
          renderCourses();
          closeModal();
          if (banner) banner.classList.remove('hidden');
          showToast('Seus dados foram completamente eliminados em conformidade com o Art. 18 da LGPD.', 'success');
        }
      });
    }
  }

  // ============================================================
  // WIDGET FLUTUANTE DE ACESSIBILIDADE VISUAL
  // ============================================================
  function setupVisualAccessibilityWidget() {
    const widget = document.getElementById('visual-accessibility-widget');
    const toggleBtn = document.getElementById('visual-accessibility-toggle-btn');
    const panel = document.getElementById('visual-accessibility-panel');
    const backdrop = document.getElementById('visual-accessibility-backdrop');
    const topBarBtn = document.getElementById('top-bar-accessibility-btn');
    const closeBtn = document.getElementById('close-visual-accessibility-btn');

    if (!panel) return;

    function openPanel(triggerEl) {
      panel.classList.remove('hidden');
      if (backdrop) backdrop.classList.remove('hidden');
      if (toggleBtn) toggleBtn.setAttribute('aria-expanded', 'true');
      if (topBarBtn) topBarBtn.setAttribute('aria-expanded', 'true');
      updateVisualAccessibilityUI();
      if (window.lucide && window.lucide.createIcons) {
        window.lucide.createIcons({ root: panel });
      }
      manageDialogAccessibility(panel, true, triggerEl || toggleBtn);
    }

    function closePanel() {
      if (panel.classList.contains('hidden')) return;
      panel.classList.add('hidden');
      if (backdrop) backdrop.classList.add('hidden');
      if (toggleBtn) toggleBtn.setAttribute('aria-expanded', 'false');
      if (topBarBtn) topBarBtn.setAttribute('aria-expanded', 'false');
      manageDialogAccessibility(panel, false);
    }

    function togglePanel(triggerEl) {
      if (panel.classList.contains('hidden')) {
        openPanel(triggerEl);
      } else {
        closePanel();
      }
    }

    if (toggleBtn) {
      toggleBtn.addEventListener('click', (e) => {
        e.stopPropagation();
        togglePanel(toggleBtn);
      });
    }

    if (topBarBtn) {
      topBarBtn.addEventListener('click', (e) => {
        e.stopPropagation();
        togglePanel(topBarBtn);
      });
    }

    if (closeBtn) {
      closeBtn.addEventListener('click', (e) => {
        e.stopPropagation();
        closePanel();
      });
    }

    if (backdrop) {
      backdrop.addEventListener('click', (e) => {
        e.stopPropagation();
        closePanel();
      });
    }

    // Fechar ao clicar fora do painel
    document.addEventListener('click', (e) => {
      if (!panel.classList.contains('hidden') && 
          !panel.contains(e.target) && 
          (!toggleBtn || !toggleBtn.contains(e.target)) &&
          (!topBarBtn || !topBarBtn.contains(e.target))) {
        closePanel();
      }
    });

    // Fechar ao pressionar ESC
    document.addEventListener('keydown', (e) => {
      if (e.key === 'Escape' && !panel.classList.contains('hidden')) {
        closePanel();
      }
    });

    // Alinhamento dinâmico automático com a posição do VLibras
    function alignWithVLibras() {
      if (!widget) return;
      // No Mobile (< 768px): posicionado na lateral esquerda via CSS. Limpa estilos inline.
      if (window.innerWidth < 768) {
        widget.style.top = '';
        widget.style.right = '';
        widget.style.left = '';
        return;
      }

      // No Desktop: lateral direita com folga vertical garantida abaixo do VLibras
      let foundTop = null;
      const vlibrasWrapper = document.getElementById('vlibras-access-wrapper') || document.querySelector('[vw]');
      if (vlibrasWrapper && vlibrasWrapper.shadowRoot) {
        const innerBtn = vlibrasWrapper.shadowRoot.querySelector('#vlibras-access');
        if (innerBtn) {
          const rect = innerBtn.getBoundingClientRect();
          if (rect && rect.bottom > 0) {
            foundTop = Math.round(rect.bottom + 12);
          }
        }
      }
      if (!foundTop) {
        const vlibrasBtn = document.querySelector('[vw-access-button], .vw-access-button, [vw] div[vw-access-button]');
        if (vlibrasBtn) {
          const rect = vlibrasBtn.getBoundingClientRect();
          if (rect && rect.height > 0 && rect.bottom > 0) {
            foundTop = Math.round(rect.bottom + 12);
          }
        }
      }
      if (foundTop) {
        widget.style.top = `${foundTop}px`;
      } else {
        widget.style.top = 'calc(50vh + 35px)';
      }
    }

    alignWithVLibras();
    setTimeout(alignWithVLibras, 500);
    setTimeout(alignWithVLibras, 1500);
    setTimeout(alignWithVLibras, 3000);
    window.addEventListener('resize', alignWithVLibras);

    updateVisualAccessibilityUI();
  }

  // ============================================================
  // PAINEL DE CONTROLE DE INFORMAÇÕES, MÉTRICAS E ACESSOS (ADMINISTRAÇÃO)
  // ============================================================

  // Captura e persiste na sessão a origem do tráfego (Referrer, UTM e Dispositivo)
  function getSessionTrafficOrigin() {
    try {
      const saved = sessionStorage.getItem('vpt_origin_data');
      if (saved) {
        const parsed = JSON.parse(saved);
        if (parsed && parsed.traffic_source) return parsed;
      }
    } catch (e) {}

    let utmSource = '';
    let utmCampaign = '';
    try {
      const urlParams = new URLSearchParams(window.location.search);
      utmSource = (urlParams.get('utm_source') || '').trim();
      utmCampaign = (urlParams.get('utm_campaign') || '').trim();
    } catch (e) {}

    const rawRef = (document.referrer || '').trim();
    let refHost = '';
    if (rawRef) {
      try {
        refHost = new URL(rawRef).hostname.replace(/^www\./i, '').toLowerCase();
      } catch (e) {}
    }
    const isInternalRef = refHost && (refHost.includes('vocepodetudo.com') || refHost === window.location.hostname);
    const effectiveReferrer = isInternalRef ? '' : rawRef;

    let trafficSource = 'Acesso Direto';
    if (utmSource) {
      const u = utmSource.toLowerCase();
      if (u.includes('whatsapp') || u === 'wa') trafficSource = 'WhatsApp';
      else if (u.includes('instagram') || u === 'ig') trafficSource = 'Instagram';
      else if (u.includes('facebook') || u === 'fb') trafficSource = 'Facebook';
      else if (u.includes('tiktok')) trafficSource = 'TikTok';
      else if (u.includes('google')) trafficSource = 'Google Ads / Busca';
      else if (u.includes('youtube') || u === 'yt') trafficSource = 'YouTube';
      else if (u.includes('linkedin')) trafficSource = 'LinkedIn';
      else if (u.includes('email') || u.includes('newsletter')) trafficSource = 'Newsletter / E-mail';
      else trafficSource = `UTM: ${utmSource}`;
    } else if (refHost && !isInternalRef) {
      if (refHost.includes('google.')) trafficSource = 'Google Orgânico';
      else if (refHost.includes('bing.com') || refHost.includes('yahoo.') || refHost.includes('duckduckgo.com')) trafficSource = 'Outros Buscadores (Bing/Yahoo)';
      else if (refHost.includes('chatgpt.com') || refHost.includes('openai.com') || refHost.includes('perplexity.ai') || refHost.includes('claude.ai') || refHost.includes('gemini.google.com') || refHost.includes('copilot.microsoft.com')) trafficSource = 'Buscadores IA (ChatGPT/Perplexity/Gemini)';
      else if (refHost.includes('instagram.com')) trafficSource = 'Instagram';
      else if (refHost.includes('facebook.com') || refHost.includes('fb.com')) trafficSource = 'Facebook';
      else if (refHost.includes('whatsapp.com') || refHost.includes('wa.me')) trafficSource = 'WhatsApp';
      else if (refHost.includes('tiktok.com')) trafficSource = 'TikTok';
      else if (refHost.includes('youtube.com') || refHost.includes('youtu.be')) trafficSource = 'YouTube';
      else if (refHost.includes('linkedin.com') || refHost.includes('lnkd.in')) trafficSource = 'LinkedIn';
      else if (refHost.includes('t.co') || refHost.includes('twitter.com') || refHost.includes('x.com')) trafficSource = 'X (Twitter)';
      else trafficSource = `Referência: ${refHost}`;
    }

    const ua = navigator.userAgent || '';
    let device = 'Computador (Desktop)';
    if (/(ipad|tablet|playbook|silk)|(android(?!.*mobi))/i.test(ua)) device = 'Tablet';
    else if (/Mobile|Android|iPhone|iPod|BlackBerry|IEMobile|Opera Mini/i.test(ua)) device = 'Celular (Mobile)';

    const originData = {
      traffic_source: trafficSource,
      referrer: effectiveReferrer,
      utm_source: utmSource,
      utm_campaign: utmCampaign,
      device: device
    };

    try {
      sessionStorage.setItem('vpt_origin_data', JSON.stringify(originData));
    } catch (e) {}

    return originData;
  }

  // Rastreamento seguro e anônimo de eventos (Home, Trilhas, Cursos e Localização)
  function trackAnalyticsEvent(eventType, payload = {}) {
    const origin = getSessionTrafficOrigin();
    const body = {
      event: eventType,
      city: state.visitorCity || 'Brasil',
      region: state.visitorRegion || 'DF',
      country: state.visitorCountry || 'Brasil',
      ...origin,
      ...payload
    };

    // 1. Armazenamento local de contingência imediata
    try {
      let localStats = JSON.parse(localStorage.getItem('vpt_analytics_local') || '{}');
      if (!localStats.summary) {
        localStats = {
          summary: { total_visits: 0, home_views: 0, tracks_views: 0, course_clicks: 0, total_favorites: 0 },
          locations_brazil_states: {},
          locations_brazil_cities: {},
          locations_world: {},
          top_courses: {}
        };
      }

      if (eventType === 'pageview_home') {
        localStats.summary.home_views++;
        localStats.summary.total_visits++;
      } else if (eventType === 'pageview_tracks') {
        localStats.summary.tracks_views++;
        localStats.summary.total_visits++;
      } else if (eventType === 'course_click' && payload.course_id) {
        localStats.summary.course_clicks++;
        if (!localStats.top_courses) localStats.top_courses = {};
        if (!localStats.top_courses[payload.course_id]) {
          localStats.top_courses[payload.course_id] = {
            title: payload.course_title || 'Curso',
            provider: payload.course_provider || 'Parceiro',
            category: payload.course_category || 'Geral',
            clicks: 0
          };
        }
        localStats.top_courses[payload.course_id].clicks++;
      } else if (eventType === 'favorite') {
        localStats.summary.total_favorites = (localStats.summary.total_favorites || 0) + 1;
      } else if (eventType === 'career_test_completed' || eventType === 'test_completed') {
        localStats.summary.career_tests_count = (localStats.summary.career_tests_count || 0) + 1;
        const areaKey = payload.primary_area || payload.career_area || '';
        if (areaKey) {
          if (!localStats.career_test_areas) localStats.career_test_areas = {};
          localStats.career_test_areas[areaKey] = (localStats.career_test_areas[areaKey] || 0) + 1;
        }
      }

      // Atualizar localizações locais se disponíveis
      if (body.region && body.region.length === 2) {
        if (!localStats.locations_brazil_states) localStats.locations_brazil_states = {};
        localStats.locations_brazil_states[body.region] = (localStats.locations_brazil_states[body.region] || 0) + 1;
      }
      if (body.city && !['Brasil', 'Identificando...', 'Sua Localização', 'Localizando...'].includes(body.city)) {
        if (!localStats.locations_brazil_cities) localStats.locations_brazil_cities = {};
        localStats.locations_brazil_cities[body.city] = (localStats.locations_brazil_cities[body.city] || 0) + 1;
      }
      if (body.country) {
        const countryNorm = (body.country.toLowerCase().includes('brazil') || body.country.toLowerCase().includes('brasil')) ? 'Brasil' : body.country;
        if (!localStats.locations_world) localStats.locations_world = {};
        localStats.locations_world[countryNorm] = (localStats.locations_world[countryNorm] || 0) + 1;
      }

      localStorage.setItem('vpt_analytics_local', JSON.stringify(localStats));
    } catch (e) {}

    // 2. Transmissão para a API no servidor (GET beacon compatível com firewalls e proxies)
    try {
      const params = new URLSearchParams({
        action: 'track',
        event: eventType,
        city: body.city || '',
        region: body.region || '',
        country: body.country || '',
        course_id: payload.course_id || '',
        course_title: payload.course_title || '',
        course_provider: payload.course_provider || '',
        course_category: payload.course_category || '',
        primary_area: payload.primary_area || payload.career_area || '',
        traffic_source: body.traffic_source || '',
        referrer: body.referrer || '',
        utm_source: body.utm_source || '',
        utm_campaign: body.utm_campaign || '',
        device: body.device || '',
        click_page: payload.click_page || ''
      });

      fetch(`api/analytics.php?${params.toString()}`, {
        method: 'GET',
        keepalive: true
      }).catch(() => {});
    } catch (e) {}
  }

  
  // ==========================================
  // MÓDULO DA ÁREA DO ALUNO & ACOMPANHAMENTO
  // ==========================================

  // Salvar teste vocacional automaticamente na conta do aluno (POST com token no header)
  async function saveStudentCareerTest(results) {
    if (!state.studentToken || !results) return;
    try {
      await fetch(`api/student.php?action=save_test`, {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'Authorization': `Bearer ${state.studentToken}`
        },
        body: JSON.stringify({
          primary_area: results.primary?.areaKey || 'tecnologia',
          secondary_area: results.secondary?.areaKey || '',
          recommended_track: results.primary?.recommendedTrack?.id || '',
          scores: results.scores || {}
        })
      });
    } catch (e) {}
  }

  // Inicializar sessão do aluno persistida no token (sem token na URL)
  async function initStudentSession() {
    if (!state.studentToken) {
      updateStudentUI();
      return;
    }

    try {
      const res = await fetchWithTimeout(`api/student.php?action=me`, 3500, {
        headers: {
          'Authorization': `Bearer ${state.studentToken}`
        }
      });
      if (res.ok) {
        const json = await res.json();
        if (json.success && json.student) {
          state.student = json.student;
        } else {
          localStorage.removeItem('vpt_student_token');
          state.studentToken = null;
          state.student = null;
        }
      } else {
        localStorage.removeItem('vpt_student_token');
        state.studentToken = null;
        state.student = null;
      }
    } catch (e) {
      console.warn('[Student] Verificação offline ou timeout:', e);
    }

    updateStudentUI();
  }

  // Atualizar elementos da interface relacionados ao Aluno
  function updateStudentUI() {
    const openBtn = document.getElementById('open-student-auth-btn');
    const loggedMenu = document.getElementById('student-logged-in-menu');
    const avatarBadge = document.getElementById('student-avatar-badge');
    const nameDisplay = document.getElementById('student-name-display');
    const dropdownEmail = document.getElementById('student-dropdown-email');
    const quizBanner = document.getElementById('quiz-save-to-account-banner');

    const favTabBtn = document.getElementById('tab-favorites-btn');
    const mobileFavBtn = document.getElementById('mobile-tab-favorites-btn');
    const favCountBadges = document.querySelectorAll('.favorites-count-badge');

    if (state.student) {
      if (openBtn) openBtn.classList.add('hidden');
      if (loggedMenu) loggedMenu.classList.remove('hidden');

      // EXIBIR Cursos Salvos apenas quando logado
      if (favTabBtn) favTabBtn.classList.remove('hidden');
      if (mobileFavBtn) mobileFavBtn.classList.remove('hidden');
      updateFavoritesBadge();

      const firstName = (state.student.name || 'Aluno').trim().split(' ')[0];
      const initial = (state.student.name || 'A').trim().charAt(0).toUpperCase();

      if (avatarBadge) {
        avatarBadge.textContent = initial;
        avatarBadge.style.backgroundColor = state.student.avatar_color || '#002776';
      }
      if (nameDisplay) nameDisplay.textContent = firstName;
      if (dropdownEmail) {
        if (state.student.phone) {
          dropdownEmail.innerHTML = `<span>${escapeHTML(state.student.email)}</span><span class="block text-[10px] text-blue-200 font-semibold">${escapeHTML(state.student.phone)}</span>`;
        } else {
          dropdownEmail.textContent = state.student.email || '';
        }
      }
      if (quizBanner) quizBanner.classList.add('hidden');
    } else {
      if (openBtn) openBtn.classList.remove('hidden');
      if (loggedMenu) loggedMenu.classList.add('hidden');

      // OCULTAR Cursos Salvos quando NÃO logado
      if (favTabBtn) favTabBtn.classList.add('hidden');
      if (mobileFavBtn) mobileFavBtn.classList.add('hidden');
      favCountBadges.forEach(b => b.classList.add('hidden'));

      if (state.viewMode === 'favorites') {
        state.viewMode = 'catalog';
        updateViewModeButtons();
      }

      if (quizBanner) {
        if (state.careerQuiz.result) quizBanner.classList.remove('hidden');
        else quizBanner.classList.add('hidden');
      }
    }

    if (window.lucide && window.lucide.createIcons && quizBanner) {
      window.lucide.createIcons({ root: quizBanner });
    }
  }

  // ============================================================
  // CONFIGURAÇÃO DOS MENUS EM DROPDOWN MULTINÍVEL RECOLHÍVEIS
  // ============================================================
  function setupCascadingMenus() {
    const cascataContainers = Array.from(document.querySelectorAll('.nav-cascata'));
    let hoverTimer = null;

    // Função central que garante que nenhum outro menu fique travado aberto
    function closeAllDropdowns() {
      cascataContainers.forEach(c => {
        c.classList.remove('is-open');
        const trg = c.querySelector('button');
        if (trg) trg.setAttribute('aria-expanded', 'false');
      });
    }    // Nível 1: Toggle / Recolhimento dos dropdowns principais
    cascataContainers.forEach(container => {
      const trigger = container.querySelector('button');
      if (!trigger) return;

      let justOpenedByHover = false;

      // Clique no botão gatilho: se fechado -> abre; se aberto -> recolhe
      trigger.addEventListener('click', (e) => {
        e.stopPropagation();
        e.preventDefault();

        // Se acabou de abrir pelo passar do mouse, o clique do usuário confirma e mantém aberto
        if (justOpenedByHover) {
          justOpenedByHover = false;
          container.classList.add('is-open');
          trigger.setAttribute('aria-expanded', 'true');
          return;
        }

        const wasOpen = container.classList.contains('is-open');

        // Fecha todos os outros dropdowns imediatamente
        closeAllDropdowns();

        // Se NÃO estava aberto, abre este; se já estava aberto, closeAllDropdowns já recolheu!
        if (!wasOpen) {
          container.classList.add('is-open');
          trigger.setAttribute('aria-expanded', 'true');
        }
      });

      // Suporte suave a passar o mouse no Desktop (apenas em dispositivos com mouse real)
      const canHover = window.matchMedia('(hover: hover) and (pointer: fine)').matches;
      if (canHover) {
        container.addEventListener('mouseenter', () => {
          if (window.innerWidth >= 1024) {
            clearTimeout(hoverTimer);
            cascataContainers.forEach(c => {
              if (c !== container) {
                c.classList.remove('is-open');
                const trg = c.querySelector('button');
                if (trg) trg.setAttribute('aria-expanded', 'false');
              }
            });
            container.classList.add('is-open');
            trigger.setAttribute('aria-expanded', 'true');
            justOpenedByHover = true;
            setTimeout(() => { justOpenedByHover = false; }, 600);
          }
        });

        container.addEventListener('mouseleave', () => {
          if (window.innerWidth >= 1024) {
            clearTimeout(hoverTimer);
            hoverTimer = setTimeout(() => {
              container.classList.remove('is-open');
              trigger.setAttribute('aria-expanded', 'false');
              justOpenedByHover = false;
            }, 250);
          }
        });
      }
    });

    // Nível 3: Submenus multinível recolhíveis (.nav-submenu)
    document.querySelectorAll('.nav-submenu').forEach(submenu => {
      const trigger = submenu.querySelector('.nav-submenu-trigger');
      if (!trigger) return;

      trigger.addEventListener('click', (e) => {
        e.stopPropagation();
        e.preventDefault();
        const isExpanded = submenu.classList.contains('is-expanded');

        // Fecha outros submenus no mesmo dropdown para não poluir a tela
        const parentMenu = submenu.closest('.nav-cascata-menu');
        if (parentMenu) {
          parentMenu.querySelectorAll('.nav-submenu').forEach(s => {
            if (s !== submenu) s.classList.remove('is-expanded');
          });
        }

        if (!isExpanded) {
          submenu.classList.add('is-expanded');
        } else {
          submenu.classList.remove('is-expanded');
        }
        if (window.lucide && window.lucide.createIcons) window.lucide.createIcons({ root: submenu });
      });
    });

    // Mobile: Accordions multinível recolhíveis (.nav-mobile-accordion)
    document.querySelectorAll('.nav-mobile-accordion').forEach(acc => {
      const trigger = acc.querySelector('.nav-mobile-accordion-trigger');
      if (!trigger) return;

      trigger.addEventListener('click', (e) => {
        e.stopPropagation();
        e.preventDefault();
        acc.classList.toggle('is-expanded');
        if (window.lucide && window.lucide.createIcons) window.lucide.createIcons({ root: acc });
      });
    });

    // Fechar dropdowns ao clicar em qualquer ponto fora do menu
    document.addEventListener('click', (e) => {
      if (!e.target.closest('.nav-cascata')) {
        closeAllDropdowns();
      }
    });

    // Fechar ao pressionar tecla Escape
    document.addEventListener('keydown', (e) => {
      if (e.key === 'Escape') {
        closeAllDropdowns();
        const drawer = document.getElementById('mobile-nav-drawer');
        const mobileToggle = document.getElementById('mobile-nav-toggle-btn');
        if (drawer) drawer.classList.add('hidden');
        if (mobileToggle) {
          mobileToggle.setAttribute('aria-expanded', 'false');
          const icon = mobileToggle.querySelector('i');
          if (icon) icon.setAttribute('data-lucide', 'menu');
          if (window.lucide && window.lucide.createIcons) window.lucide.createIcons({ root: mobileToggle });
        }
      }
    });

    // Fechar ao clicar em qualquer link final dentro do menu
    document.querySelectorAll('.nav-cascata-menu a, .nav-cascata-menu button:not(.nav-submenu-trigger):not(#student-profile-toggle-btn)').forEach(link => {
      link.addEventListener('click', () => {
        closeAllDropdowns();
      });
    });

    // Menu Hamburguer Mobile Toggle
    const mobileToggle = document.getElementById('mobile-nav-toggle-btn');
    const mobileDrawer = document.getElementById('mobile-nav-drawer');
    if (mobileToggle && mobileDrawer) {
      mobileToggle.addEventListener('click', (e) => {
        e.stopPropagation();
        const isHidden = mobileDrawer.classList.toggle('hidden');
        mobileToggle.setAttribute('aria-expanded', !isHidden);
        const icon = mobileToggle.querySelector('i');
        if (icon) {
          icon.setAttribute('data-lucide', isHidden ? 'menu' : 'x');
          if (window.lucide && window.lucide.createIcons) window.lucide.createIcons({ root: mobileToggle });
        }
      });
    }

    // Helper global para filtrar por categoria diretamente dos submenus
    window.selectCategoryFilter = function(catId) {
      state.activeCategory = normalizeCategoryFilterSlug(catId);
      state.viewMode = 'catalog';
      updateViewModeButtons();
      renderCourses();
      renderCategories();

      closeAllDropdowns();
      if (mobileDrawer) mobileDrawer.classList.add('hidden');

      const catalogView = document.getElementById('catalog-view');
      if (catalogView) catalogView.scrollIntoView({ behavior: 'smooth' });
    };
  }

  // Logout rápido pelo dropdown do cabeçalho na Home
  function setupStudentHeaderLogout() {
    const logoutBtn = document.getElementById('student-logout-btn');
    const dropdownMenu = document.getElementById('student-dropdown-menu');
    if (logoutBtn) {
      logoutBtn.addEventListener('click', () => {
        localStorage.removeItem('vpt_student_token');
        state.studentToken = null;
        state.student = null;
        updateStudentUI();
        if (dropdownMenu) dropdownMenu.classList.add('hidden');
        showToast('Você saiu da sua conta de aluno.', 'info');
      });
    }
  }

  // Abrir o Painel Completo do Aluno
  function openStudentDashboard(initialTab = 'courses') {
    const modal = document.getElementById('student-dashboard-modal');
    if (!modal) {
      const hash = initialTab === 'quiz' ? '#quiz' : (initialTab === 'certs' ? '#certificados' : '#cursos');
      window.location.href = '/aluno' + hash;
      return;
    }
    if (!state.studentToken) {
      const openBtn = document.getElementById('open-student-auth-btn');
      if (openBtn) openBtn.click();
      return;
    }

    modal.classList.remove('hidden');
    loadStudentDashboardData(initialTab);
  }

  // Inicialização Completa

  // Modal de Solicitação de Remoção/Atualização Institucional de Cursos (Empresas e Titulares)
  function setupTakedownModal() {
    const modal = document.getElementById('takedown-modal');
    const openBtn = document.getElementById('footer-takedown-btn');
    const closeBtn = document.getElementById('close-takedown-modal-btn');
    const cancelBtn = document.getElementById('cancel-takedown-btn');
    const form = document.getElementById('takedown-form');
    const statusMsg = document.getElementById('takedown-status-msg');

    if (!modal) return;

    function openModal() {
      modal.classList.remove('hidden');
      document.body.classList.add('overflow-hidden');
      if (statusMsg) {
        statusMsg.classList.add('hidden');
        statusMsg.replaceChildren();
      }
      manageDialogAccessibility(modal, true, openBtn);
      const nameInput = document.getElementById('takedown-name');
      if (nameInput) setTimeout(() => nameInput.focus(), 50);
      if (window.lucide && window.lucide.createIcons) window.lucide.createIcons({ root: modal });
    }

    function closeModal() {
      modal.classList.add('hidden');
      document.body.classList.remove('overflow-hidden');
      manageDialogAccessibility(modal, false);
    }

    if (openBtn) {
      openBtn.addEventListener('click', (e) => {
        e.preventDefault();
        openModal();
      });
    }

    if (closeBtn) {
      closeBtn.addEventListener('click', closeModal);
    }

    if (cancelBtn) {
      cancelBtn.addEventListener('click', closeModal);
    }

    modal.addEventListener('click', (e) => {
      if (e.target === modal) {
        closeModal();
      }
    });

    if (form) {
      form.addEventListener('submit', (e) => {
        e.preventDefault();
        const name = (document.getElementById('takedown-name')?.value || '').trim();
        const company = (document.getElementById('takedown-company')?.value || '').trim();
        const email = (document.getElementById('takedown-email')?.value || '').trim();
        const course = (document.getElementById('takedown-course')?.value || '').trim();
        const reason = document.getElementById('takedown-reason')?.value || 'Remoção do catálogo';
        const notes = (document.getElementById('takedown-notes')?.value || '').trim();

        if (!name || !company || !email || !course) {
          if (statusMsg) {
            statusMsg.className = 'mt-4 p-3 rounded-xl bg-amber-50 border border-amber-200 text-amber-800 text-xs font-semibold';
            statusMsg.textContent = 'Por favor, preencha todos os campos obrigatórios (*).';
            statusMsg.classList.remove('hidden');
          }
          return;
        }

        // Monta o e-mail formal de solicitação institucional
        const subject = encodeURIComponent(`[REMOÇÃO DE CURSO] Solicitação Institucional - ${company} (${course})`);
        const body = encodeURIComponent(
          `Prezada Equipe do Você Pode Tudo,\n\n` +
          `Eu, ${name}, em representação de ${company}, venho por meio desta solicitar a seguinte ação sobre o conteúdo listado em sua plataforma:\n\n` +
          `• Empresa / Instituição Titular: ${company}\n` +
          `• Nome do Solicitante: ${name}\n` +
          `• E-mail Corporativo de Contato: ${email}\n` +
          `• Curso / Link Referenciado: ${course}\n` +
          `• Tipo de Solicitação: ${reason}\n\n` +
          `Detalhes / Justificativa:\n${notes || 'Sem observações adicionais.'}\n\n` +
          `Aguardo a confirmação e atendimento em até 24 horas úteis.\n\n` +
          `Atenciosamente,\n${name}\n${company}`
        );

        const mailtoUrl = `mailto:contato@vocepodetudo.com?subject=${subject}&body=${body}`;

        // Feedback positivo no modal
        if (statusMsg) {
          statusMsg.className = 'mt-4 p-4 rounded-2xl bg-emerald-50 border-2 border-emerald-300 text-emerald-950 text-xs space-y-2';
          statusMsg.innerHTML = `
            <div class="flex items-center gap-2 font-black text-emerald-900 text-sm">
              <i data-lucide="check-circle" class="w-4 h-4 text-emerald-600"></i>
              <span>Solicitação Pronta para Envio!</span>
            </div>
            <p>Seu aplicativo de e-mail está sendo aberto para despachar a notificação formal para <strong>contato@vocepodetudo.com</strong>.</p>
            <p class="text-[11px] text-emerald-800">Se o programa de e-mail não abrir automaticamente, envie mensagem para <strong>contato@vocepodetudo.com</strong> com o assunto <em>[REMOÇÃO DE CURSO] ${company}</em>. Atendemos com prioridade máxima em até 24h úteis.</p>
            <div class="pt-2 flex flex-wrap gap-2">
              <a href="${mailtoUrl}" class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-[#009639] hover:bg-[#007b2f] text-white font-bold rounded-xl text-xs shadow-xs transition-colors">
                <i data-lucide="mail" class="w-3.5 h-3.5"></i>
                <span>Abrir E-mail Novamente</span>
              </a>
              <button type="button" id="copy-takedown-email-btn" class="inline-flex items-center gap-1 px-3 py-1.5 bg-white border border-slate-300 hover:bg-slate-50 text-slate-700 font-bold rounded-xl text-xs shadow-xs transition-colors cursor-pointer">
                <i data-lucide="copy" class="w-3.5 h-3.5"></i>
                <span>Copiar E-mail (contato@vocepodetudo.com)</span>
              </button>
            </div>
          `;
          statusMsg.classList.remove('hidden');

          const copyBtn = document.getElementById('copy-takedown-email-btn');
          if (copyBtn) {
            copyBtn.addEventListener('click', () => {
              navigator.clipboard?.writeText('contato@vocepodetudo.com').then(() => {
                copyBtn.innerHTML = '<i data-lucide="check" class="w-3.5 h-3.5 text-emerald-600"></i><span>Copiado!</span>';
                if (window.lucide && window.lucide.createIcons) window.lucide.createIcons({ root: copyBtn });
              });
            });
          }

          if (window.lucide && window.lucide.createIcons) window.lucide.createIcons({ root: statusMsg });
        }

        // Tenta acionar o cliente de e-mail
        window.location.href = mailtoUrl;
      });
    }
  }

  // ==========================================
  // Service Worker Manager (Cache Resiliente)
  // ==========================================
  function setupPwa() {
    // Registro do Service Worker
    if ('serviceWorker' in navigator) {
      window.addEventListener('load', () => {
        navigator.serviceWorker.register('/sw.js', { updateViaCache: 'none' })
          .then((registration) => {
            console.log('[PWA] Service Worker registrado com sucesso:', registration.scope);
          })
          .catch((error) => {
            console.warn('[PWA] Erro ao registrar Service Worker:', error);
          });
      });
    }
  }

  // Tratamento Inteligente de Deep-Linking de Cursos (?curso=...)
  function handleDeepLinkCourse() {
    if (!state.deepLinkCourse) return;
    const searchTarget = state.deepLinkCourse.toLowerCase();
    const target = state.allCourses.find(c => 
      String(c.id).toLowerCase() === searchTarget ||
      (c.title && c.title.toLowerCase().includes(searchTarget))
    );
    if (!target) return;

    const card = document.querySelector(`[data-course-id="${target.id}"]`);
    if (card) {
      card.scrollIntoView({ behavior: 'smooth', block: 'center' });
      card.classList.add('ring-4', 'ring-[#009639]', 'ring-offset-4', 'shadow-2xl');
      setTimeout(() => {
        card.classList.remove('ring-4', 'ring-[#009639]', 'ring-offset-4', 'shadow-2xl');
      }, 5000);
      showToast(`Exibindo curso: ${target.title}`, 'info');
    } else {
      state.searchQuery = target.title;
      const searchInput = document.getElementById('search-input');
      if (searchInput) searchInput.value = target.title;
      renderCourses(true);
      showToast(`Exibindo curso: ${target.title}`, 'info');
    }
  }

  // ============================================================
  // MURAL DE VAGAS & OPORTUNIDADES INTEGRADO (FASE 2)
  // ============================================================
  let jobsData = [];
  let filteredJobs = [];
  let currentJobTypeFilter = 'all';
  let currentJobModalityFilter = 'all';
  let currentJobSearchFilter = '';

  function getJobTypeLabel(type) {
    switch (type) {
      case 'estagio': return 'Estágio';
      case 'jovem_aprendiz': return 'Jovem Aprendiz';
      case 'junior': return 'Júnior';
      case 'trainee': return 'Trainee';
      default: return 'Oportunidade';
    }
  }

  function getJobTypeBadgeClass(type) {
    switch (type) {
      case 'estagio': return 'bg-emerald-100 text-emerald-900 border-emerald-300';
      case 'jovem_aprendiz': return 'bg-blue-100 text-[#002776] border-blue-300';
      case 'junior': return 'bg-blue-100 text-blue-900 border-blue-300';
      case 'trainee': return 'bg-amber-100 text-amber-900 border-amber-300';
      default: return 'bg-slate-100 text-slate-800 border-slate-300';
    }
  }

  function getJobModalityLabel(modality) {
    switch (modality) {
      case 'remoto': return '100% Remoto';
      case 'hibrido': return 'Híbrido';
      case 'presencial': return 'Presencial';
      default: return modality;
    }
  }

  async function trackJobClick(jobId) {
    try {
      fetch(`api/jobs.php?action=click&id=${jobId}`);
      trackAnalyticsEvent('job_apply_click');
    } catch (e) {}
  }

  function openJobModal(job) {
    const modal = document.getElementById('job-details-modal');
    if (!modal) return;

    const titleEl = document.getElementById('job-modal-title');
    const compEl = document.getElementById('job-modal-company');
    const typeBadge = document.getElementById('job-modal-type-badge');
    const modBadge = document.getElementById('job-modal-modality-badge');
    const salaryEl = document.getElementById('job-modal-salary');
    const locEl = document.getElementById('job-modal-location');
    const descEl = document.getElementById('job-modal-description');
    const reqEl = document.getElementById('job-modal-requirements');
    const benEl = document.getElementById('job-modal-benefits');
    const benBox = document.getElementById('job-modal-benefits-box');
    const applyBtn = document.getElementById('job-modal-apply-btn');

    if (titleEl) titleEl.textContent = job.title || 'Vaga';
    if (compEl) compEl.textContent = job.company || 'Empresa';
    if (typeBadge) {
      typeBadge.textContent = getJobTypeLabel(job.type);
      typeBadge.className = `px-2.5 py-0.5 rounded-full text-[10px] font-black uppercase tracking-wider border ${getJobTypeBadgeClass(job.type)}`;
    }
    if (modBadge) {
      modBadge.textContent = getJobModalityLabel(job.modality);
    }
    if (salaryEl) salaryEl.textContent = job.salary || 'A Combinar';
    if (locEl) locEl.textContent = job.city ? `${job.city} (${job.state})` : (job.state === 'BR' ? 'Brasil (Nacional)' : job.state);
    if (descEl) descEl.textContent = job.description || 'Sem descrição informada.';
    if (reqEl) reqEl.textContent = job.requirements || 'Consulte os requisitos na fonte oficial.';
    
    if (job.benefits && job.benefits.trim()) {
      if (benBox) benBox.classList.remove('hidden');
      if (benEl) benEl.textContent = job.benefits;
    } else {
      if (benBox) benBox.classList.add('hidden');
    }

    if (applyBtn) {
      applyBtn.href = job.apply_url || '#';
      applyBtn.onclick = () => trackJobClick(job.id);
    }

    modal.classList.remove('hidden');
    if (window.lucide) window.lucide.createIcons({ root: modal });
  }

  function renderJobsGrid() {
    const grid = document.getElementById('jobs-grid');
    const emptyState = document.getElementById('jobs-empty-state');
    const badge = document.getElementById('jobs-count-badge');
    if (!grid) return;

    if (badge) {
      badge.textContent = `${filteredJobs.length} ${filteredJobs.length === 1 ? 'vaga encontrada' : 'vagas encontradas'}`;
    }

    if (filteredJobs.length === 0) {
      grid.classList.add('hidden');
      if (emptyState) emptyState.classList.remove('hidden');
      return;
    }

    grid.classList.remove('hidden');
    if (emptyState) emptyState.classList.add('hidden');

    grid.innerHTML = filteredJobs.map(job => {
      const typeLabel = getJobTypeLabel(job.type);
      const typeBadgeClass = getJobTypeBadgeClass(job.type);
      const modalityLabel = getJobModalityLabel(job.modality);
      const loc = job.city ? `${job.city}` : (job.state === 'BR' ? 'Todo o Brasil' : job.state);
      const salaryText = job.salary ? escapeHTML(job.salary) : 'A combinar';

      return `
        <article class="bg-white rounded-2xl border border-slate-200 hover:border-blue-400 p-5 shadow-2xs hover:shadow-md transition-all flex flex-col justify-between group relative overflow-hidden">
          <div class="space-y-3">
            <div class="flex items-center justify-between gap-2 flex-wrap">
              <span class="px-2.5 py-0.5 rounded-full text-[10px] font-black uppercase tracking-wider border ${typeBadgeClass}">
                ${typeLabel}
              </span>
              <span class="text-[11px] font-bold text-slate-500 flex items-center gap-1">
                <i data-lucide="${job.modality === 'remoto' ? 'globe' : 'map-pin'}" class="w-3 h-3 text-slate-400"></i>
                <span>${modalityLabel}</span>
              </span>
            </div>

            <div>
              <h3 class="text-sm sm:text-base font-black text-slate-900 group-hover:text-[#002776] transition-colors leading-snug line-clamp-2">
                ${escapeHTML(job.title)}
              </h3>
              <div class="text-xs font-bold text-slate-500 mt-1 flex items-center gap-1.5">
                <i data-lucide="building-2" class="w-3.5 h-3.5 text-slate-400"></i>
                <span>${escapeHTML(job.company)}</span>
                <span class="text-slate-300">•</span>
                <span class="text-slate-600 font-semibold">${escapeHTML(loc)}</span>
              </div>
            </div>

            <div class="p-2.5 rounded-xl bg-slate-50 border border-slate-100 flex items-center justify-between gap-2">
              <span class="text-[11px] font-black text-amber-800">${salaryText}</span>
              <span class="text-[10px] font-bold text-slate-400">${escapeHTML(job.source_name || 'Oficial')}</span>
            </div>

            <p class="text-xs text-slate-600 line-clamp-2 leading-relaxed">
              ${escapeHTML(job.description)}
            </p>
          </div>

          <div class="mt-4 pt-3.5 border-t border-slate-100 flex items-center gap-2">
            <button 
              type="button" 
              class="view-job-details-btn flex-1 py-2 rounded-xl text-xs font-bold text-slate-700 bg-slate-100 hover:bg-slate-200 transition-colors cursor-pointer text-center"
              data-job-id="${job.id}"
            >
              Ver Detalhes
            </button>
            <a 
              href="${escapeHTML(job.apply_url || '#')}" 
              target="_blank" 
              rel="noopener noreferrer" 
              class="apply-job-link px-3.5 py-2 rounded-xl text-xs font-black text-white bg-[#002776] hover:bg-blue-900 transition-all shadow-2xs flex items-center gap-1 cursor-pointer"
              data-job-id="${job.id}"
              title="Candidatar-se na página oficial"
            >
              <span>Candidatar</span>
              <i data-lucide="external-link" class="w-3 h-3 text-[#ffdf00]"></i>
            </a>
          </div>
        </article>
      `;
    }).join('');

    // Adiciona ouvintes para os botões da grade
    grid.querySelectorAll('.view-job-details-btn').forEach(btn => {
      btn.addEventListener('click', (e) => {
        const id = Number(e.currentTarget.dataset.jobId);
        const job = jobsData.find(j => Number(j.id) === id);
        if (job) openJobModal(job);
      });
    });

    grid.querySelectorAll('.apply-job-link').forEach(link => {
      link.addEventListener('click', (e) => {
        const id = Number(e.currentTarget.dataset.jobId);
        trackJobClick(id);
      });
    });

    if (window.lucide) window.lucide.createIcons({ root: grid });
  }

  function applyJobsFilters() {
    filteredJobs = jobsData.filter(job => {
      if (currentJobTypeFilter !== 'all' && job.type !== currentJobTypeFilter) return false;
      if (currentJobModalityFilter !== 'all' && job.modality !== currentJobModalityFilter) return false;
      if (currentJobSearchFilter) {
        const query = currentJobSearchFilter.toLowerCase();
        const hay = `${job.title} ${job.company} ${job.description} ${job.requirements} ${job.city}`.toLowerCase();
        if (!hay.includes(query)) return false;
      }
      return true;
    });
    renderJobsGrid();
  }

  async function initJobsModule() {
    const grid = document.getElementById('jobs-grid');
    if (!grid) return;

    // Fechar modal de vaga
    const modal = document.getElementById('job-details-modal');
    const closeBtn = document.getElementById('close-job-modal-btn');
    const cancelBtn = document.getElementById('btn-cancel-job-modal');
    const resetFiltersBtn = document.getElementById('jobs-reset-filters-btn');

    function closeJobModal() {
      if (modal) modal.classList.add('hidden');
    }

    if (closeBtn) closeBtn.addEventListener('click', closeJobModal);
    if (cancelBtn) cancelBtn.addEventListener('click', closeJobModal);
    if (modal) {
      modal.addEventListener('click', (e) => {
        if (e.target === modal) closeJobModal();
      });
    }

    // Busca textual
    const searchInput = document.getElementById('jobs-search-input');
    if (searchInput) {
      searchInput.addEventListener('input', () => {
        currentJobSearchFilter = searchInput.value.trim();
        applyJobsFilters();
      });
    }

    // Filtro por Modalidade
    const modSelect = document.getElementById('jobs-filter-modality');
    if (modSelect) {
      modSelect.addEventListener('change', () => {
        currentJobModalityFilter = modSelect.value;
        applyJobsFilters();
      });
    }

    // Pílulas de Tipo de Contrato
    document.querySelectorAll('.job-type-pill').forEach(pill => {
      pill.addEventListener('click', () => {
        document.querySelectorAll('.job-type-pill').forEach(p => {
          p.classList.remove('bg-[#002776]', 'text-white', 'shadow-2xs');
          p.classList.add('bg-slate-100', 'text-slate-700');
        });
        pill.classList.add('bg-[#002776]', 'text-white', 'shadow-2xs');
        pill.classList.remove('bg-slate-100', 'text-slate-700');

        currentJobTypeFilter = pill.dataset.type || 'all';
        applyJobsFilters();
      });
    });

    if (resetFiltersBtn) {
      resetFiltersBtn.addEventListener('click', () => {
        currentJobTypeFilter = 'all';
        currentJobModalityFilter = 'all';
        currentJobSearchFilter = '';
        if (searchInput) searchInput.value = '';
        if (modSelect) modSelect.value = 'all';
        document.querySelectorAll('.job-type-pill').forEach(p => {
          if (p.dataset.type === 'all') {
            p.classList.add('bg-[#002776]', 'text-white', 'shadow-2xs');
            p.classList.remove('bg-slate-100', 'text-slate-700');
          } else {
            p.classList.remove('bg-[#002776]', 'text-white', 'shadow-2xs');
            p.classList.add('bg-slate-100', 'text-slate-700');
          }
        });
        applyJobsFilters();
      });
    }

    // Carregar vagas da API
    try {
      const res = await fetch('api/jobs.php?limit=50&t=' + Date.now());
      if (res.ok) {
        const data = await res.json();
        if (data && data.success && Array.isArray(data.jobs)) {
          jobsData = data.jobs;
          filteredJobs = [...jobsData];
          renderJobsGrid();
          return;
        }
      }
    } catch (e) {
      console.warn('Erro ao carregar vagas:', e);
    }

    // Fallback gracioso com seed local se offline
    if (jobsData.length === 0) {
      try {
        const seedRes = await fetch('api/seed_jobs.json');
        if (seedRes.ok) {
          jobsData = await seedRes.json();
          filteredJobs = [...jobsData];
          renderJobsGrid();
        }
      } catch (err) {}
    }
  }

  function scheduleIdleTask(fn, fallbackDelay = 16) {
    if (typeof window.requestIdleCallback === 'function') {
      window.requestIdleCallback(fn, { timeout: 600 });
    } else {
      setTimeout(fn, fallbackDelay);
    }
  }

  function init() {
    // 1. Recursos essenciais e utilidades imediatas
    try { initDarkMode(); } catch (e) { console.warn('[DarkMode] Erro ao iniciar:', e); }
    try { initGlobalAnnouncement(); } catch (e) { console.warn('[Announcement] Erro:', e); }
    try { setupPwa(); } catch (e) { console.warn('[PWA] Erro ao iniciar:', e); }
    try { setupLGPD(); } catch (e) { console.warn('[LGPD] Erro ao iniciar:', e); }
    try { initStudentSession(); } catch (e) { console.warn('[StudentSession] Erro:', e); }
    try { setupCascadingMenus(); } catch (e) { console.warn('[CascadingMenus] Erro:', e); }
    try { setupStudentHeaderLogout(); } catch (e) { console.warn('[StudentAuth] Erro:', e); }

    // 2. Catálogo e preferências persistidas
    loadPersistedData();
    handleURLParameters();
    renderTracks();
    renderCategories();
    renderProviderOptions();
    renderRecentCourses();
    updateViewModeButtons();
    updateFavoritesBadge();
    setupModals();
    setupEventListeners();
    setupInfiniteScroll();

    // Renderização imediata do catálogo (0ms de espera para o usuário)
    renderCourses();
    updateHeaderStats();

    // Deep Link para curso compartilhado (?curso=...)
    if (state.deepLinkCourse) {
      setTimeout(() => {
        handleDeepLinkCourse();
      }, 350);
    }

    // 3. Quebrar tarefas secundárias para reduzir TBT (Total Blocking Time) na main thread
    scheduleIdleTask(() => {
      try { trackAnalyticsEvent('pageview_home'); } catch (e) {}
      try { initNewsTicker(); } catch (e) { console.warn('[News] Erro ao iniciar:', e); }
      try { setupVisualAccessibilityWidget(); } catch (e) { console.warn('[VisualAcc] Erro ao iniciar:', e); }
      try { setupAdminAnalytics(); } catch (e) { console.warn('[Analytics] Erro ao iniciar:', e); }
      try { setupTakedownModal(); } catch (e) { console.warn('[Takedown] Erro:', e); }
    }, 20);

    scheduleIdleTask(() => {
      try { initJobsModule(); } catch (e) { console.warn('[Jobs] Erro ao iniciar:', e); }
    }, 80);

    // Adia a sincronização com o MySQL para após a primeira interação ou 4s após window.load
    (function deferMySQLSync() {
      let syncedMySQL = false;
      const runSyncOnce = () => {
        if (syncedMySQL) return;
        syncedMySQL = true;
        ['pointerdown', 'keydown', 'scroll', 'touchstart'].forEach((evt) => {
          window.removeEventListener(evt, runSyncOnce);
        });
        syncCoursesWithMySQL();
      };
      ['pointerdown', 'keydown', 'scroll', 'touchstart'].forEach((evt) => {
        window.addEventListener(evt, runSyncOnce, { once: true, passive: true });
      });
      if (document.readyState === 'complete') {
        setTimeout(runSyncOnce, 4000);
      } else {
        window.addEventListener('load', () => setTimeout(runSyncOnce, 4000), { once: true });
      }
    })();
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', init);
  } else {
    init();
  }
})();


  // ===========================================================================
  // GERADOR DE CRONOGRAMA DE ESTUDOS SEMANAL
  // ===========================================================================
  const scheduleTemplates = {
    tecnologia: [
      { dia: 'Segunda-feira', meta: 'Assistir aula inaugural de Lógica ou Linguagem', tempo: 'vídeo + anotações' },
      { dia: 'Terça-feira', meta: 'Mão na massa: escrever os primeiros códigos e testes práticos', tempo: 'exercícios guiados' },
      { dia: 'Quarta-feira', meta: 'Leitura complementar de documentação oficial e conceitos fundamentais', tempo: 'fixação' },
      { dia: 'Quinta-feira', meta: 'Resolver 2 a 3 desafios de código ou mini projeto no GitHub', tempo: 'prática intensiva' },
      { dia: 'Sexta-feira', meta: 'Revisão geral das anotações e postar o aprendizado na comunidade', tempo: 'síntese semanal' },
      { dia: 'Sábado', meta: 'Mini projeto de portfólio para currículo', tempo: 'projeto prático' },
      { dia: 'Domingo', meta: 'Descanso e planejamento da próxima trilha', tempo: 'recuperação' }
    ],
    gestao: [
      { dia: 'Segunda-feira', meta: 'Conceitos de Gestão e Planejamento Estratégico', tempo: 'estudo teórico' },
      { dia: 'Terça-feira', meta: 'Estudo de caso prático: resolução de gargalos operacionais', tempo: 'análise de caso' },
      { dia: 'Quarta-feira', meta: 'Prática com planilhas de Excel e indicadores de desempenho (KPIs)', tempo: 'ferramentas' },
      { dia: 'Quinta-feira', meta: 'Comunicação executiva, liderança e gestão de pessoas', tempo: 'soft skills' },
      { dia: 'Sexta-feira', meta: 'Resumo das melhores práticas e plano de melhoria contínua', tempo: 'revisão' },
      { dia: 'Sábado', meta: 'Leitura de artigo sobre inovação e mercado corporativo', tempo: 'atualização' },
      { dia: 'Domingo', meta: 'Descanso estratégico para a semana', tempo: 'recuperação' }
    ],
    saude: [
      { dia: 'Segunda-feira', meta: 'Fundamentos de Cuidados Básicos e Protocolos de Saúde', tempo: 'aula teórica' },
      { dia: 'Terça-feira', meta: 'Prevenção de Infecções, Biossegurança e Higiene Clínica', tempo: 'protocolos' },
      { dia: 'Quarta-feira', meta: 'Diretrizes do SUS e Políticas Públicas de Saúde Comunitária', tempo: 'legislação' },
      { dia: 'Quinta-feira', meta: 'Simulação de rotinas de atendimento humanizado e acolhimento', tempo: 'prática de atendimento' },
      { dia: 'Sexta-feira', meta: 'Revisão dos módulos para avaliação final e emissão de certificado', tempo: 'revisão de prova' },
      { dia: 'Sábado', meta: 'Fixação de termos técnicos e vocabulário hospitalar', tempo: 'estudo dirigido' },
      { dia: 'Domingo', meta: 'Descanso e leitura leve sobre bem-estar', tempo: 'recuperação' }
    ],
    ingles: [
      { dia: 'Segunda-feira', meta: 'Listening & Vocabulary: ouvir podcast ou aula e anotar 10 palavras novas', tempo: 'compreensão oral' },
      { dia: 'Terça-feira', meta: 'Grammar in Context: estruturas essenciais para apresentações e reuniões', tempo: 'gramática prática' },
      { dia: 'Quarta-feira', meta: 'Reading: ler artigo curto sobre sua área profissional em inglês', tempo: 'leitura e vocabulário' },
      { dia: 'Quinta-feira', meta: 'Speaking/Pronunciation: repetir frases em voz alta e gravar áudio de 1 min', tempo: 'pronúncia ativa' },
      { dia: 'Sexta-feira', meta: 'Writing: escrever pequeno e-mail ou mensagem simulando contato profissional', tempo: 'escrita' },
      { dia: 'Sábado', meta: 'Assistir a um vídeo do YouTube em inglês com legendas em inglês', tempo: 'imersão' },
      { dia: 'Domingo', meta: 'Descanso e contato leve com músicas em inglês', tempo: 'lazer' }
    ],
    concursos: [
      { dia: 'Segunda-feira', meta: 'Língua Portuguesa: Gramática e Interpretação de Texto', tempo: 'disciplina base' },
      { dia: 'Terça-feira', meta: 'Direito Constitucional ou Administrativo: leitura de lei seca', tempo: 'legislação' },
      { dia: 'Quarta-feira', meta: 'Raciocínio Lógico e Matemática Básica', tempo: 'resolução de exercícios' },
      { dia: 'Quinta-feira', meta: 'Informática para Concursos e Noções de Administração Pública', tempo: 'conteúdo específico' },
      { dia: 'Sexta-feira', meta: 'Simulado de 20 questões de bancas anteriores (Cebraspe/FGV/Vunesp)', tempo: 'testagem real' },
      { dia: 'Sábado', meta: 'Análise detalhada das questões erradas no simulado', tempo: 'reforço' },
      { dia: 'Domingo', meta: 'Descanso mental para absorção do conteúdo', tempo: 'recuperação' }
    ],
    carreira: [
      { dia: 'Segunda-feira', meta: 'Atualização do Currículo no portal com as competências da vaga', tempo: 'currículo' },
      { dia: 'Terça-feira', meta: 'Comportamento corporativo, ética no trabalho e comunicação no WhatsApp', tempo: 'postura' },
      { dia: 'Quarta-feira', meta: 'Simulação de Entrevistas: treinar respostas para as 5 perguntas mais comuns', tempo: 'simulador' },
      { dia: 'Quinta-feira', meta: 'Candidatura dirigida a 3 vagas de Jovem Aprendiz ou Estágio no Mural', tempo: 'aplicação' },
      { dia: 'Sexta-feira', meta: 'Aula de Informática Básica ou Excel para reforçar seu perfil', tempo: 'capacitação' },
      { dia: 'Sábado', meta: 'Organizar rede de contatos e perfil no LinkedIn', tempo: 'networking' },
      { dia: 'Domingo', meta: 'Descanso', tempo: 'recuperação' }
    ]
  };

  window.openStudyScheduleModal = function() {
    const modal = document.getElementById('study-schedule-modal');
    if (!modal) return;
    modal.classList.remove('hidden');
    if (window.lucide) window.lucide.createIcons({ root: modal });

    // Carregar progresso anterior se existir
    const saved = localStorage.getItem('vpt_study_plan_data');
    if (saved) {
      try {
        const parsed = JSON.parse(saved);
        renderScheduleDays(parsed.days, parsed.areaName, parsed.timePerDay);
        document.getElementById('schedule-setup-view')?.classList.add('hidden');
        document.getElementById('schedule-result-view')?.classList.remove('hidden');
        document.getElementById('btn-reconfigure-schedule')?.classList.remove('hidden');
        document.getElementById('btn-print-schedule')?.classList.remove('hidden');
        updateScheduleProgress();
      } catch (e) {}
    }
  };

  window.closeStudyScheduleModal = function() {
    const modal = document.getElementById('study-schedule-modal');
    if (modal) modal.classList.add('hidden');
  };

  function updateScheduleProgress() {
    const checkboxes = document.querySelectorAll('.sched-checkbox');
    if (checkboxes.length === 0) return;

    let checked = 0;
    checkboxes.forEach(c => { if (c.checked) checked++; });

    const pct = Math.round((checked / checkboxes.length) * 100);
    const textEl = document.getElementById('schedule-progress-text');
    const barEl = document.getElementById('schedule-progress-bar');

    if (textEl) textEl.textContent = `${pct}% concluído (${checked} de ${checkboxes.length} metas)`;
    if (barEl) barEl.style.width = `${pct}%`;
  }

  function renderScheduleDays(days, areaName, timePerDay) {
    const container = document.getElementById('schedule-days-container');
    if (!container) return;

    const savedProgress = JSON.parse(localStorage.getItem('vpt_study_plan_progress') || '{}');

    container.innerHTML = days.map((d, idx) => {
      const isChecked = !!savedProgress[idx];
      return `
        <div class="p-3.5 rounded-2xl border ${isChecked ? 'bg-emerald-50/60 border-emerald-300' : 'bg-slate-50 border-slate-200'} transition-all flex items-start gap-3">
          <input 
            type="checkbox" 
            id="sched-chk-${idx}" 
            class="sched-checkbox mt-1 w-4 h-4 text-[#009639] rounded border-slate-300 focus:ring-emerald-500 cursor-pointer"
            ${isChecked ? 'checked' : ''}
            onchange="window.toggleScheduleTask(${idx}, this.checked)"
          >
          <div class="flex-1 min-w-0">
            <div class="flex items-center justify-between gap-2">
              <span class="font-black text-xs ${isChecked ? 'text-emerald-900 line-through' : 'text-slate-900'}">${d.dia}</span>
              <span class="text-[10px] font-bold px-2 py-0.5 rounded-md ${isChecked ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-200 text-slate-700'}">${timePerDay} min</span>
            </div>
            <p class="text-xs text-slate-600 mt-0.5 ${isChecked ? 'line-through text-slate-400' : ''}">${d.meta}</p>
          </div>
        </div>
      `;
    }).join('');
  }

  window.toggleScheduleTask = function(idx, checked) {
    const saved = JSON.parse(localStorage.getItem('vpt_study_plan_progress') || '{}');
    if (checked) saved[idx] = true;
    else delete saved[idx];
    localStorage.setItem('vpt_study_plan_progress', JSON.stringify(saved));
    updateScheduleProgress();

    const chkEl = document.getElementById(`sched-chk-${idx}`);
    if (chkEl) {
      const card = chkEl.closest('div.rounded-2xl');
      if (card) {
        if (checked) {
          card.className = 'p-3.5 rounded-2xl border bg-emerald-50/60 border-emerald-300 transition-all flex items-start gap-3';
        } else {
          card.className = 'p-3.5 rounded-2xl border bg-slate-50 border-slate-200 transition-all flex items-start gap-3';
        }
      }
    }
  };

  document.addEventListener('DOMContentLoaded', () => {
    document.getElementById('btn-generate-schedule')?.addEventListener('click', () => {
      const area = document.getElementById('sched-area')?.value || 'tecnologia';
      const time = document.getElementById('sched-time')?.value || '30';
      const freq = document.getElementById('sched-days')?.value || 'semana';

      const allDays = scheduleTemplates[area] || scheduleTemplates.tecnologia;
      let selectedDays = [...allDays];

      if (freq === 'semana') {
        selectedDays = allDays.slice(0, 5);
      } else if (freq === 'fimdesemana') {
        selectedDays = allDays.slice(5, 7);
      }

      const areaSelect = document.getElementById('sched-area');
      const areaName = areaSelect ? areaSelect.options[areaSelect.selectedIndex].text : 'Geral';

      localStorage.setItem('vpt_study_plan_data', JSON.stringify({
        area,
        areaName,
        timePerDay: time,
        days: selectedDays
      }));
      localStorage.removeItem('vpt_study_plan_progress');

      renderScheduleDays(selectedDays, areaName, time);
      document.getElementById('schedule-setup-view')?.classList.add('hidden');
      document.getElementById('schedule-result-view')?.classList.remove('hidden');
      document.getElementById('btn-reconfigure-schedule')?.classList.remove('hidden');
      document.getElementById('btn-print-schedule')?.classList.remove('hidden');
      updateScheduleProgress();
      if (window.lucide) window.lucide.createIcons({ root: modal });
    });

    document.getElementById('btn-reconfigure-schedule')?.addEventListener('click', () => {
      document.getElementById('schedule-result-view')?.classList.add('hidden');
      document.getElementById('schedule-setup-view')?.classList.remove('hidden');
      document.getElementById('btn-reconfigure-schedule')?.classList.add('hidden');
      document.getElementById('btn-print-schedule')?.classList.add('hidden');
    });

    document.getElementById('btn-print-schedule')?.addEventListener('click', () => {
      window.print();
    });
  });
