/**
 * Painel de Controle Administrativo Completo — Você Pode Tudo Oficial
 * Suporte a Popup Independente, Gestão Total de Cursos, Base de Alunos,
 * Métricas Auditadas em Tempo Real e Dossiê Mídia Kit para Anunciantes.
 */

(function() {
  'use strict';

  const API_BASE = window.location.protocol === 'file:' 
    ? 'https://vocepodetudo.com/api' 
    : './api';

  const SECURITY = {
    MAX_ATTEMPTS: 5,
    LOCKOUT_TIME_SECONDS: 300 // 5 minutos de bloqueio temporário
  };

  // Estado Geral do Painel Administrativo
  const state = {
    isAuthenticated: false,
    token: localStorage.getItem('vpt_admin_token') || sessionStorage.getItem('vpt_auth_token') || '',
    userRole: sessionStorage.getItem('vpt_admin_role') || 'admin',
    username: sessionStorage.getItem('vpt_admin_username') || '',
    userPermissions: (() => {
      try { return JSON.parse(sessionStorage.getItem('vpt_admin_permissions') || '{}'); } catch (e) { return {}; }
    })(),
    activeTab: 'overview',
    stats: null,
    courses: [],
    filteredCourses: [],
    students: [],
    filteredStudents: [],
    jobs: [],
    filteredJobs: [],
    blog: [],
    filteredBlog: [],
    editingCourseId: null,
    curationCourses: [],
    curationStats: null,
    loadedTabs: {}
  };

  // ==========================================
  // 1. UTILITÁRIOS CRIPTOGRÁFICOS & SEGURANÇA
  // ==========================================
  // Prevenção rigorosa de XSS (Cross-Site Scripting)
  function escapeHTML(str) {
    if (str === null || str === undefined) return '';
    return String(str)
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#39;');
  }
  const escapeHtml = escapeHTML;

  // Download seguro sem expor tokens na URL do navegador
  async function downloadWithAuth(url, defaultFilename) {
    try {
      showToast('Preparando download seguro...', 'info');
      const res = await fetch(url, {
        headers: {
          'Authorization': `Bearer ${state.token}`
        }
      });
      if (!res.ok) throw new Error('Falha no download autorizado');
      const blob = await res.blob();
      const blobUrl = URL.createObjectURL(blob);
      const a = document.createElement('a');
      a.href = blobUrl;
      a.download = defaultFilename || 'export.csv';
      document.body.appendChild(a);
      a.click();
      document.body.removeChild(a);
      setTimeout(() => URL.revokeObjectURL(blobUrl), 1000);
      showToast('Download concluído com sucesso!', 'success');
    } catch (err) {
      console.error('Erro no download:', err);
      showToast('Erro ao realizar download.', 'error');
    }
  }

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

  function getLockoutRemainingSeconds() {
    const lockoutUntil = parseInt(localStorage.getItem('vpt_admin_lockout_until') || '0', 10);
    const now = Math.floor(Date.now() / 1000);
    return Math.max(0, lockoutUntil - now);
  }

  function registerFailedAttempt() {
    const remaining = getLockoutRemainingSeconds();
    if (remaining > 0) return remaining;

    let attempts = parseInt(localStorage.getItem('vpt_admin_failed_attempts') || '0', 10) + 1;
    localStorage.setItem('vpt_admin_failed_attempts', attempts);

    if (attempts >= SECURITY.MAX_ATTEMPTS) {
      const lockoutUntil = Math.floor(Date.now() / 1000) + SECURITY.LOCKOUT_TIME_SECONDS;
      localStorage.setItem('vpt_admin_lockout_until', lockoutUntil);
      localStorage.removeItem('vpt_admin_failed_attempts');
      return SECURITY.LOCKOUT_TIME_SECONDS;
    }
    return 0;
  }

  function clearFailedAttempts() {
    localStorage.removeItem('vpt_admin_failed_attempts');
    localStorage.removeItem('vpt_admin_lockout_until');
  }

  function showToast(message, type = 'info') {
    const toast = document.getElementById('admin-toast');
    if (!toast) return;

    toast.textContent = message;
    toast.className = 'fixed bottom-6 right-6 z-50 transform transition-all duration-300 pointer-events-none flex items-center gap-2 px-5 py-3 rounded-2xl shadow-2xl text-xs font-black text-white';
    
    if (type === 'success') toast.classList.add('bg-[#009639]');
    else if (type === 'error') toast.classList.add('bg-rose-600');
    else toast.classList.add('bg-[#002776]');

    toast.classList.remove('translate-y-24', 'opacity-0');

    setTimeout(() => {
      toast.classList.add('translate-y-24', 'opacity-0');
    }, 3800);
  }

  function openAccessibleDialog(options = {}) {
    const {
      mode = 'alert',
      title = mode === 'confirm' ? 'Confirmar ação' : (mode === 'prompt' ? 'Informar dados' : 'Aviso'),
      message = '',
      defaultValue = '',
      placeholder = '',
      confirmText = mode === 'confirm' ? 'Confirmar' : 'OK',
      cancelText = 'Cancelar',
      tone = 'primary'
    } = options;

    return new Promise((resolve) => {
      const previousActive = document.activeElement;
      const existing = document.getElementById('vpt-accessible-dialog-overlay');
      if (existing) existing.remove();

      const overlay = document.createElement('div');
      overlay.id = 'vpt-accessible-dialog-overlay';
      overlay.className = 'fixed inset-0 z-[100] bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4';

      const dialog = document.createElement('div');
      dialog.setAttribute('role', 'dialog');
      dialog.setAttribute('aria-modal', 'true');
      dialog.setAttribute('aria-labelledby', 'vpt-dialog-title');
      dialog.setAttribute('aria-describedby', 'vpt-dialog-message');
      dialog.className = 'bg-white rounded-3xl shadow-2xl border border-slate-200 max-w-md w-full p-6 space-y-4 animate-fade-in';

      const titleEl = document.createElement('h3');
      titleEl.id = 'vpt-dialog-title';
      titleEl.className = 'text-base font-black text-slate-900';
      titleEl.textContent = title;

      const msgEl = document.createElement('p');
      msgEl.id = 'vpt-dialog-message';
      msgEl.className = 'text-xs font-medium text-slate-600 whitespace-pre-line leading-relaxed';
      msgEl.textContent = message;

      dialog.appendChild(titleEl);
      dialog.appendChild(msgEl);

      let inputEl = null;
      if (mode === 'prompt') {
        inputEl = document.createElement('input');
        inputEl.type = 'text';
        inputEl.value = defaultValue || '';
        inputEl.placeholder = placeholder || '';
        inputEl.setAttribute('aria-label', title);
        inputEl.className = 'w-full px-3.5 py-2.5 rounded-xl text-xs bg-slate-50 border-2 border-slate-200 focus:outline-none focus:border-[#002776] focus:bg-white text-slate-900 font-bold';
        dialog.appendChild(inputEl);
      }

      const actions = document.createElement('div');
      actions.className = 'flex items-center justify-end gap-2 pt-2';

      let cancelBtn = null;
      if (mode !== 'alert') {
        cancelBtn = document.createElement('button');
        cancelBtn.type = 'button';
        cancelBtn.className = 'px-4 py-2 rounded-xl text-xs font-bold text-slate-700 bg-slate-100 hover:bg-slate-200 transition-colors cursor-pointer';
        cancelBtn.textContent = cancelText;
        actions.appendChild(cancelBtn);
      }

      const confirmBtn = document.createElement('button');
      confirmBtn.type = 'button';
      const btnTone = tone === 'danger'
        ? 'bg-rose-600 hover:bg-rose-700 text-white'
        : 'bg-[#002776] hover:bg-blue-900 text-white';
      confirmBtn.className = `px-4 py-2 rounded-xl text-xs font-black ${btnTone} transition-colors cursor-pointer`;
      confirmBtn.textContent = confirmText;
      actions.appendChild(confirmBtn);

      dialog.appendChild(actions);
      overlay.appendChild(dialog);
      document.body.appendChild(overlay);

      const cleanup = (result) => {
        document.removeEventListener('keydown', onKeyDown, true);
        overlay.remove();
        if (previousActive && typeof previousActive.focus === 'function') {
          try { previousActive.focus(); } catch (_) {}
        }
        resolve(result);
      };

      const onConfirm = () => {
        if (mode === 'prompt') cleanup(inputEl ? inputEl.value : '');
        else if (mode === 'confirm') cleanup(true);
        else cleanup();
      };

      const onCancel = () => {
        if (mode === 'prompt') cleanup(null);
        else if (mode === 'confirm') cleanup(false);
        else cleanup();
      };

      const onKeyDown = (e) => {
        if (e.key === 'Escape') {
          e.preventDefault();
          e.stopPropagation();
          onCancel();
          return;
        }
        if (e.key === 'Tab') {
          const focusables = [inputEl, cancelBtn, confirmBtn].filter(Boolean);
          if (focusables.length === 0) return;
          const idx = focusables.indexOf(document.activeElement);
          if (e.shiftKey) {
            if (idx <= 0) {
              e.preventDefault();
              focusables[focusables.length - 1].focus();
            }
          } else if (idx === -1 || idx >= focusables.length - 1) {
            e.preventDefault();
            focusables[0].focus();
          }
        }
      };

      document.addEventListener('keydown', onKeyDown, true);
      overlay.addEventListener('click', (e) => {
        if (e.target === overlay) onCancel();
      });
      if (cancelBtn) cancelBtn.addEventListener('click', onCancel);
      confirmBtn.addEventListener('click', onConfirm);
      if (inputEl) {
        inputEl.addEventListener('keydown', (e) => {
          if (e.key === 'Enter') {
            e.preventDefault();
            onConfirm();
          }
        });
      }

      setTimeout(() => {
        if (inputEl) {
          inputEl.focus();
          inputEl.select();
        } else {
          confirmBtn.focus();
        }
      }, 10);
    });
  }

  const vptAlert = (message, title = 'Aviso') => openAccessibleDialog({ mode: 'alert', title, message });
  const vptConfirm = (message, title = 'Confirmar ação', tone = 'primary') => openAccessibleDialog({ mode: 'confirm', title, message, tone });
  const vptPrompt = (message, defaultValue = '', title = 'Informar dados') => openAccessibleDialog({ mode: 'prompt', title, message, defaultValue });

  // Namespace compartilhado para os módulos em src/admin/
  window.showToast = showToast;
  window.vptAlert = vptAlert;
  window.vptConfirm = vptConfirm;
  window.vptPrompt = vptPrompt;
  function syncUserProfileState(data = {}) {
    state.userProfile = {
      id: Number(data.user_id || data.id || state.userProfile?.id || 0),
      username: data.username || state.username || '',
      full_name: data.full_name || state.userProfile?.full_name || '',
      first_name: data.first_name ?? state.userProfile?.first_name ?? '',
      last_name: data.last_name ?? state.userProfile?.last_name ?? '',
      email: data.email ?? state.userProfile?.email ?? '',
      job_title: data.job_title ?? state.userProfile?.job_title ?? '',
      department: data.department ?? state.userProfile?.department ?? '',
      bio: data.bio ?? state.userProfile?.bio ?? '',
      phone: data.phone ?? state.userProfile?.phone ?? '',
      linkedin_url: data.linkedin_url ?? state.userProfile?.linkedin_url ?? '',
      avatar_url: data.avatar_url ?? state.userProfile?.avatar_url ?? '',
      role: data.role || state.userRole || 'viewer'
    };
    const labelEl = document.getElementById('panel-my-profile-label');
    if (labelEl) {
      const displayName = (state.userProfile.first_name || state.userProfile.full_name || state.username || '').trim();
      labelEl.textContent = displayName && displayName !== 'admin' ? displayName : 'Meu Perfil';
    }
  }

  window.VPTAdmin = {
    API_BASE,
    SECURITY,
    state,
    escapeHTML,
    escapeHtml: escapeHTML,
    showToast,
    openAccessibleDialog,
    vptAlert,
    vptConfirm,
    vptPrompt,
    downloadWithAuth,
    sanitizeUrl,
    openBlogViewsModal,
    hasPermission,
    syncUserProfileState
  };
  window.VptAdmin = window.VPTAdmin;

  function hasPermission(module, action = 'view') {
    if (state.username === 'admin' || state.userRole === 'super_admin') return true;
    const perms = state.userPermissions;
    if (perms && typeof perms === 'object' && Object.keys(perms).length > 0) {
      return !!(perms[module] && perms[module][action]);
    }
    if (state.userRole === 'viewer') return action === 'view' && module !== 'users';
    return state.userRole === 'admin';
  }

  // ==========================================
  // 2. INICIALIZAÇÃO & VERIFICAÇÃO DE SESSÃO
  // ==========================================
  async function checkAuthSession() {
    const savedToken = localStorage.getItem('vpt_admin_token') || sessionStorage.getItem('vpt_auth_token');

    if (savedToken) {
      try {
        const res = await fetch(`${API_BASE}/auth.php?action=verify`, {
          headers: { 'Authorization': `Bearer ${savedToken}` }
        });
        if (res.ok) {
          const data = await res.json();
          if (data.success && data.valid) {
            state.token = savedToken;
            state.isAuthenticated = true;
            state.userRole = data.role || sessionStorage.getItem('vpt_admin_role') || 'admin';
            state.username = data.username || sessionStorage.getItem('vpt_admin_username') || '';
            state.userPermissions = data.permissions || state.userPermissions || {};
            sessionStorage.setItem('vpt_admin_role', state.userRole);
            sessionStorage.setItem('vpt_admin_username', state.username);
            sessionStorage.setItem('vpt_admin_permissions', JSON.stringify(state.userPermissions));
            syncUserProfileState(data);
            if (!document.getElementById('admin-panel')) {
              if (!sessionStorage.getItem('vpt_admin_ssr_reload')) {
                sessionStorage.setItem('vpt_admin_ssr_reload', '1');
                window.location.reload();
                return;
              }
              sessionStorage.removeItem('vpt_admin_ssr_reload');
              showAuthScreen();
              return;
            }
            sessionStorage.removeItem('vpt_admin_ssr_reload');
            showPanelScreen();
            applyRolePermissions();
            loadAllDashboardData();
            if (data.must_change_password) {
              showToast('Atenção: o administrador solicitou que você altere sua senha na aba Segurança.', 'warning');
            }
            return;
          }
        }
      } catch (err) {
        // Falha de conexão
      }
    }

    state.token = '';
    state.isAuthenticated = false;
    localStorage.removeItem('vpt_admin_token');
    sessionStorage.removeItem('vpt_auth_token');
    sessionStorage.removeItem('vpt_is_admin');
    sessionStorage.removeItem('vpt_admin_role');
    showAuthScreen();
  }

  function showAuthScreen() {
    const authScreen = document.getElementById('auth-screen');
    const adminPanel = document.getElementById('admin-panel');
    if (authScreen) authScreen.classList.remove('hidden');
    if (adminPanel) adminPanel.classList.add('hidden');
    updateLockoutUI();
    if (window.lucide && typeof window.lucide.createIcons === 'function') {
      window.lucide.createIcons();
    }
  }

  
  // Controle de Interface Baseado em Papéis & Matriz Granular (RBAC Frontend)
  function applyRolePermissions() {
    const isViewer = state.userRole === 'viewer';
    const roleBadgeContainer = document.getElementById('admin-role-badge-container');

    const tabModuleMap = {
      'tab-btn-overview': 'overview',
      'tab-btn-mediakit': 'mediakit',
      'tab-btn-seo': 'seo',
      'tab-btn-banners': 'banners',
      'tab-btn-courses': 'courses',
      'tab-btn-curation': 'curation',
      'tab-btn-blog': 'blog',
      'tab-btn-quiz': 'quiz',
      'tab-btn-students': 'students',
      'tab-btn-jobs': 'jobs',
      'tab-btn-resumes': 'resumes',
      'tab-btn-announcement': 'announcement',
      'tab-btn-newsletter': 'newsletter',
      'tab-btn-push': 'push',
      'tab-btn-social': 'social',
      'tab-btn-messages': 'messages',
      'tab-btn-ratings': 'ratings',
      'tab-btn-audit': 'audit',
      'tab-btn-system': 'system',
      'tab-btn-users': 'users'
    };

    Object.entries(tabModuleMap).forEach(([tabId, mod]) => {
      const allowed = hasPermission(mod, 'view');
      const desktopBtn = document.getElementById(tabId);
      if (desktopBtn) desktopBtn.classList.toggle('hidden', !allowed);
      document.querySelectorAll(`.admin-mobile-tab-item[data-target-tab="${tabId}"]`).forEach((mBtn) => {
        mBtn.classList.toggle('hidden', !allowed);
      });
    });

    document.querySelectorAll('[data-perm-action]').forEach((el) => {
      const spec = el.getAttribute('data-perm-action') || '';
      const [mod, act] = spec.split(':');
      if (mod && act) {
        el.classList.toggle('hidden', !hasPermission(mod, act));
      }
    });

    // Bloqueio visual dos botões de exportação do blog quando sem permissão de exportação
    const canExportBlog = hasPermission('blog', 'export');
    const blogExportContainer = document.getElementById('admin-blog-export-container');
    const blogQuickExportBtn = document.getElementById('btn-quick-export-blog-csv');
    if (blogExportContainer) blogExportContainer.classList.toggle('hidden', !canExportBlog);
    if (blogQuickExportBtn) blogQuickExportBtn.classList.toggle('hidden', !canExportBlog);

    const roleMetaMap = {
      super_admin: { label: 'Super Admin', cls: 'bg-emerald-100 text-emerald-900 border-emerald-300', icon: 'shield-check' },
      admin: { label: 'Administrador Pleno', cls: 'bg-emerald-100 text-emerald-900 border-emerald-300', icon: 'shield-check' },
      editor: { label: 'Editor de Conteúdo', cls: 'bg-indigo-100 text-indigo-900 border-indigo-300', icon: 'pen-tool' },
      moderator: { label: 'Moderador / Suporte', cls: 'bg-cyan-100 text-cyan-900 border-cyan-300', icon: 'users' },
      viewer: { label: 'Visualizador (Somente Leitura)', cls: 'bg-amber-100 text-amber-900 border-amber-300', icon: 'eye' },
      custom: { label: 'Acesso Personalizado', cls: 'bg-slate-100 text-slate-800 border-slate-300', icon: 'sliders' }
    };
    const meta = roleMetaMap[state.userRole] || roleMetaMap.custom;

    if (isViewer) {
      document.body.classList.add('is-viewer-mode');
    } else {
      document.body.classList.remove('is-viewer-mode');
    }
    if (roleBadgeContainer) {
      roleBadgeContainer.innerHTML = `
        <span class="px-2.5 py-1 rounded-xl text-xs font-black ${meta.cls} border flex items-center gap-1.5 shadow-2xs">
          <i data-lucide="${meta.icon}" class="w-3.5 h-3.5"></i>
          <span>${escapeHtml(meta.label)}</span>
        </span>
      `;
    }

    // Se a aba overview estiver bloqueada, seleciona automaticamente a primeira aba permitida
    if (!hasPermission('overview', 'view')) {
      const firstAllowed = Object.entries(tabModuleMap).find(([, mod]) => hasPermission(mod, 'view'));
      if (firstAllowed && typeof window.switchAdminTab === 'function') {
        const sectionId = firstAllowed[0].replace('tab-btn-', 'section-');
        window.switchAdminTab(firstAllowed[0], sectionId);
      }
    }

    if (window.lucide) window.lucide.createIcons();
  }

  function showPanelScreen() {
    const authScreen = document.getElementById('auth-screen');
    const adminPanel = document.getElementById('admin-panel');
    if (!adminPanel) {
      if (authScreen) authScreen.classList.remove('hidden');
      return;
    }
    if (authScreen) authScreen.classList.add('hidden');
    adminPanel.classList.remove('hidden');
    adminPanel.classList.add('flex');
    if (window.lucide) window.lucide.createIcons();
  }

  function updateLockoutUI() {
    const banner = document.getElementById('auth-lockout-banner');
    const text = document.getElementById('auth-lockout-text');
    const submitBtn = document.getElementById('auth-submit-btn');
    const remaining = getLockoutRemainingSeconds();

    if (remaining > 0) {
      if (banner) banner.classList.remove('hidden');
      if (text) {
        const m = Math.floor(remaining / 60);
        const s = remaining % 60;
        text.textContent = `Acesso temporariamente bloqueado por excesso de tentativas (${m}m ${s}s restantes).`;
      }
      if (submitBtn) {
        submitBtn.disabled = true;
        submitBtn.classList.add('opacity-50', 'cursor-not-allowed');
      }
    } else {
      if (banner) banner.classList.add('hidden');
      if (submitBtn) {
        submitBtn.disabled = false;
        submitBtn.classList.remove('opacity-50', 'cursor-not-allowed');
      }
    }
  }

  setInterval(updateLockoutUI, 1000);

  // ==========================================
  // 3. FLUXO DE LOGIN & LOGOUT
  // ==========================================
  function setupAuthHandlers() {
    const form = document.getElementById('auth-form');
    const togglePassBtn = document.getElementById('toggle-pass-visibility-btn');
    const passField = document.getElementById('admin-pass-field');
    const userField = document.getElementById('admin-user-field');
    const errorMsg = document.getElementById('auth-error-msg');
    const captchaQuestionEl = document.getElementById('admin-captcha-question');
    const captchaTokenEl = document.getElementById('admin-captcha-token');
    const captchaAnswerEl = document.getElementById('admin-captcha-answer');
    const refreshCaptchaBtn = document.getElementById('btn-refresh-admin-captcha');

    async function loadAdminCaptchaChallenge() {
      if (!captchaQuestionEl || !captchaTokenEl) return;
      try {
        const res = await fetch(`${API_BASE}/auth.php?action=challenge`, { cache: 'no-store' });
        const data = await res.json();
        if (data && data.success && data.challenge_token) {
          captchaQuestionEl.textContent = `Verificação: ${data.question}`;
          captchaTokenEl.value = data.challenge_token;
          if (captchaAnswerEl) captchaAnswerEl.value = '';
        }
      } catch (e) {
        captchaQuestionEl.textContent = 'Verificação indisponível — clique em Trocar';
      }
    }

    if (form && captchaQuestionEl) {
      loadAdminCaptchaChallenge();
      if (refreshCaptchaBtn) {
        refreshCaptchaBtn.addEventListener('click', loadAdminCaptchaChallenge);
      }
    }

    if (togglePassBtn && passField) {
      const setPassVisibility = (visible) => {
        passField.type = visible ? 'text' : 'password';
        togglePassBtn.setAttribute('aria-pressed', String(visible));
        togglePassBtn.setAttribute('aria-label', visible ? 'Ocultar senha' : 'Mostrar senha');
        togglePassBtn.title = visible ? 'Ocultar senha' : 'Mostrar senha';
        togglePassBtn.classList.toggle('text-[#002776]', visible);
        togglePassBtn.classList.toggle('text-slate-600', !visible);
        const iconWrap = document.getElementById('toggle-pass-icon-wrap');
        if (iconWrap) {
          iconWrap.innerHTML = visible
            ? '<i data-lucide="eye-off" class="w-4 h-4"></i>'
            : '<i data-lucide="eye" class="w-4 h-4"></i>';
          if (window.lucide && typeof window.lucide.createIcons === 'function') {
            window.lucide.createIcons();
          }
        }
      };

      togglePassBtn.addEventListener('click', () => {
        setPassVisibility(passField.type === 'password');
      });

      if (form) {
        form.addEventListener('submit', () => setPassVisibility(false));
      }
    }

    if (form) {
      form.addEventListener('submit', async (e) => {
        e.preventDefault();

        const username = userField ? userField.value.trim() : '';
        const password = passField ? passField.value.trim() : '';

        if (!password) {
          if (errorMsg) {
            errorMsg.textContent = 'Informe a senha de acesso.';
            errorMsg.classList.remove('hidden');
          }
          return;
        }

        const remaining = getLockoutRemainingSeconds();
        if (remaining > 0) {
          showToast(`Acesso temporariamente bloqueado (${remaining}s restantes).`, 'error');
          return;
        }

        const totpField = document.getElementById('admin-2fa-field');
        const totpCode = totpField ? totpField.value.trim() : '';
        const captchaToken = captchaTokenEl ? captchaTokenEl.value.trim() : '';
        const captchaAnswer = captchaAnswerEl ? captchaAnswerEl.value.trim() : '';

        const payload = {
          username: username || 'admin',
          password,
          captcha_token: captchaToken,
          captcha_answer: captchaAnswer
        };
        if (totpCode) {
          payload.totp_code = totpCode;
        }

        let serverSuccess = false;
        try {
          const res = await fetch(`${API_BASE}/auth.php?action=login`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(payload)
          });
          const data = await res.json();

          if (data.requires_2fa) {
            const container2fa = document.getElementById('admin-2fa-container');
            if (container2fa) {
              container2fa.classList.remove('hidden');
              if (window.lucide) window.lucide.createIcons();
              if (totpField) totpField.focus();
            }
            if (errorMsg) {
              errorMsg.textContent = 'Autenticação em 2 etapas ativada: Digite o código de 6 dígitos gerado no app do seu celular.';
              errorMsg.className = 'text-xs font-bold text-emerald-800 bg-emerald-50 p-3 rounded-xl border border-emerald-300';
              errorMsg.classList.remove('hidden');
            }
            return;
          }

          if (res.ok && data.success && data.token) {
            state.token = data.token;
            state.isAuthenticated = true;
            localStorage.setItem('vpt_admin_token', data.token);
            sessionStorage.setItem('vpt_auth_token', data.token);
            sessionStorage.setItem('vpt_is_admin', 'true');
            state.userRole = data.role || 'admin';
            state.username = data.username || '';
            state.userPermissions = data.permissions || {};
            sessionStorage.setItem('vpt_admin_role', state.userRole);
            sessionStorage.setItem('vpt_admin_username', state.username);
            sessionStorage.setItem('vpt_admin_permissions', JSON.stringify(state.userPermissions));
            syncUserProfileState(data);
            if (data.must_change_password) {
              setTimeout(() => showToast('Atenção: altere sua senha na aba Segurança.', 'warning'), 600);
            }
            clearFailedAttempts();
            serverSuccess = true;
          } else {
            if (errorMsg) {
              errorMsg.className = 'text-xs font-bold text-rose-600 bg-rose-50 p-3 rounded-xl border border-rose-200';
              errorMsg.textContent = data.message || 'Usuário ou senha incorretos.';
              errorMsg.classList.remove('hidden');
            }
          }
        } catch (err) {
          if (errorMsg) {
            errorMsg.className = 'text-xs font-bold text-rose-600 bg-rose-50 p-3 rounded-xl border border-rose-200';
            errorMsg.textContent = 'Erro ao conectar ao servidor de autenticação.';
            errorMsg.classList.remove('hidden');
          }
        }

        if (serverSuccess) {
          if (errorMsg) errorMsg.classList.add('hidden');
          const container2fa = document.getElementById('admin-2fa-container');
          if (container2fa) container2fa.classList.add('hidden');
          form.reset();
          if (!document.getElementById('admin-panel')) {
            showToast('Autenticado! Carregando painel...', 'success');
            window.location.reload();
            return;
          }
          showPanelScreen();
          showToast('Bem-vindo ao Painel de Administração Oficial!', 'success');
          loadAllDashboardData();
        } else {
          loadAdminCaptchaChallenge();
          const lockedSecs = registerFailedAttempt();
          updateLockoutUI();
          if (lockedSecs > 0) {
            showToast(`Bloqueio de segurança ativado por ${lockedSecs / 60} minutos.`, 'error');
          }
        }
      });
    }

    // Logout do Painel
    const logoutBtn = document.getElementById('panel-logout-btn');
    if (logoutBtn) {
      logoutBtn.addEventListener('click', async () => {
        try {
          await fetch(`${API_BASE}/auth.php?action=logout`, { method: 'POST', credentials: 'same-origin' });
        } catch (e) {}
        state.isAuthenticated = false;
        state.token = '';
        state.userPermissions = {};
        state.username = '';
        localStorage.removeItem('vpt_admin_token');
        sessionStorage.removeItem('vpt_auth_token');
        sessionStorage.removeItem('vpt_is_admin');
        sessionStorage.removeItem('vpt_admin_role');
        sessionStorage.removeItem('vpt_admin_username');
        sessionStorage.removeItem('vpt_admin_permissions');
        window.location.reload();
      });
    }
  }

  // ==========================================
  // 4. NAVEGAÇÃO ENTRE ABAS DO PAINEL
  // ==========================================
  function setupTabNavigation() {
    const tabs = [
      { id: 'tab-btn-overview', section: 'section-overview' },
      { id: 'tab-btn-seo', section: 'section-seo' },
      { id: 'tab-btn-courses', section: 'section-courses' },
      { id: 'tab-btn-curation', section: 'section-curation' },
      { id: 'tab-btn-resumes', section: 'section-resumes' },
      { id: 'tab-btn-students', section: 'section-students' },
      { id: 'tab-btn-jobs', section: 'section-jobs' },
      { id: 'tab-btn-blog', section: 'section-blog' },
      { id: 'tab-btn-newsletter', section: 'section-newsletter' },
      { id: 'tab-btn-quiz', section: 'section-quiz' },
      { id: 'tab-btn-mediakit', section: 'section-mediakit' },
      { id: 'tab-btn-announcement', section: 'section-announcement' },
      { id: 'tab-btn-push', section: 'section-push' },
      { id: 'tab-btn-social', section: 'section-social' },
      { id: 'tab-btn-system', section: 'section-system' },
      { id: 'tab-btn-messages', section: 'section-messages' },
      { id: 'tab-btn-ratings', section: 'section-ratings' },
      { id: 'tab-btn-banners', section: 'section-banners' },
      { id: 'tab-btn-audit', section: 'section-audit' },
      { id: 'tab-btn-users', section: 'section-users' }
    ];

    const mobileMenuBtn = document.getElementById('admin-mobile-menu-toggle-btn');
    const mobileDrawer = document.getElementById('admin-mobile-nav-drawer');
    const mobileChevron = document.getElementById('admin-mobile-chevron');
    const mobileMenuIcon = document.getElementById('admin-mobile-menu-icon');
    const mobileLogoutBtn = document.getElementById('admin-mobile-logout-btn');

    function syncMobileBadges() {
      const badgePairs = [
        ['badge-total-courses', 'badge-total-courses-mobile'],
        ['badge-pending-curation', 'badge-pending-curation-mobile'],
        ['badge-total-resumes', 'badge-total-resumes-mobile'],
        ['badge-total-students', 'badge-total-students-mobile'],
        ['badge-total-jobs', 'badge-total-jobs-mobile'],
        ['badge-total-newsletter', 'badge-total-newsletter-mobile'],
        ['badge-total-blog', 'badge-total-blog-mobile'],
        ['badge-total-tests', 'badge-total-tests-mobile'],
        ['badge-announcement-status', 'badge-announcement-status-mobile'],
        ['badge-total-push', 'badge-total-push-mobile'],
        ['badge-total-users', 'badge-total-users-mobile']
      ];

      badgePairs.forEach(([dId, mId]) => {
        const dEl = document.getElementById(dId);
        const mEl = document.getElementById(mId);
        if (dEl && mEl) {
          mEl.textContent = dEl.textContent;
          if (dEl.className.includes('bg-emerald')) {
            mEl.className = 'px-2 py-0.5 rounded-full text-[10px] font-black bg-emerald-100 text-emerald-800';
          } else if (dEl.className.includes('bg-amber')) {
            mEl.className = 'px-2 py-0.5 rounded-full text-[10px] font-black bg-amber-100 text-amber-900';
          } else if (dEl.className.includes('bg-purple')) {
            mEl.className = 'px-2 py-0.5 rounded-full text-[10px] font-black bg-blue-100 text-[#002776]';
          } else if (dEl.className.includes('bg-blue')) {
            mEl.className = 'px-2 py-0.5 rounded-full text-[10px] font-black bg-blue-100 text-blue-800';
          }
        }
      });

      const msgDesk = document.getElementById('badge-unread-messages');
      const msgMob = document.getElementById('badge-unread-messages-mobile');
      if (msgDesk && msgMob) {
        msgMob.textContent = msgDesk.textContent;
        msgMob.classList.toggle('hidden', msgDesk.classList.contains('hidden'));
      }
    }

    window.syncAdminMobileBadges = syncMobileBadges;

    window.switchAdminTab = function(tabId, sectionId) {
      const btn = document.getElementById(tabId);
      const sectionEl = document.getElementById(sectionId);
      if (!btn && !sectionEl) return;

      // Remover classe ativa de todos no Desktop
      document.querySelectorAll('.tab-nav-btn').forEach(b => {
        b.classList.remove('bg-[#002776]', 'text-white', 'shadow-sm');
        b.classList.add('text-slate-700', 'hover:text-[#002776]', 'hover:bg-white');
      });

      // Adicionar classe ativa ao botão clicado no Desktop (se existir)
      if (btn) {
        btn.classList.add('bg-[#002776]', 'text-white', 'shadow-sm');
        btn.classList.remove('text-slate-700', 'hover:text-[#002776]', 'hover:bg-white');
      }

      // Atualizar Módulo Selecionado no botão do Hambúrguer Mobile
      const mobileItem = document.querySelector(`.admin-mobile-tab-item[data-target-tab="${tabId}"]`);
      const tabName = btn?.querySelector('span')?.textContent || mobileItem?.querySelector('span')?.textContent || 'Módulo';
      const mobileCurrentNameEl = document.getElementById('admin-mobile-current-tab-name');
      if (mobileCurrentNameEl) {
        mobileCurrentNameEl.textContent = tabName;
      }

      // Atualizar destaque na lista do Menu Hambúrguer Mobile
      document.querySelectorAll('.admin-mobile-tab-item').forEach(item => {
        const isMatch = item.getAttribute('data-target-tab') === tabId;
        const checkIcon = item.querySelector('.mobile-tab-check');
        if (isMatch) {
          item.className = 'admin-mobile-tab-item w-full flex items-center justify-between p-2.5 rounded-xl text-xs font-bold transition-all bg-[#002776] text-white shadow-xs cursor-pointer';
          if (checkIcon) checkIcon.classList.remove('hidden');
        } else {
          item.className = 'admin-mobile-tab-item w-full flex items-center justify-between p-2.5 rounded-xl text-xs font-bold transition-all text-slate-700 hover:bg-slate-50 cursor-pointer';
          if (checkIcon) checkIcon.classList.add('hidden');
        }
      });

      // Fechar Drawer Mobile
      if (mobileDrawer && !mobileDrawer.classList.contains('hidden')) {
        mobileDrawer.classList.add('hidden');
        if (mobileMenuBtn) mobileMenuBtn.setAttribute('aria-expanded', 'false');
        if (mobileChevron) mobileChevron.style.transform = 'rotate(0deg)';
        replaceAdminLucideIcon(mobileMenuIcon, 'menu');
      }

      // Sincronizar Badges Mobile
      syncMobileBadges();

      // Alternar seções principais
      document.querySelectorAll('.admin-tab-section').forEach(s => s.classList.add('hidden'));
      const targetSection = document.getElementById(sectionId);
      if (targetSection) targetSection.classList.remove('hidden');

      const shouldLoadTab = (id, ttlMs = 45000) => {
        const last = state.loadedTabs[id] || 0;
        if (Date.now() - last < ttlMs) return false;
        state.loadedTabs[id] = Date.now();
        return true;
      };

      if (tabId === 'tab-btn-overview' && shouldLoadTab(tabId)) {
        fetchAnalyticsData();
      } else if (tabId === 'tab-btn-courses' && shouldLoadTab(tabId)) {
        fetchCoursesData();
      } else if (tabId === 'tab-btn-seo') {
        initAdminSeoPanel();
      } else if (tabId === 'tab-btn-resumes' && shouldLoadTab(tabId)) {
        fetchResumesData();
      } else if (tabId === 'tab-btn-curation' && shouldLoadTab(tabId)) {
        fetchCurationData();
      } else if (tabId === 'tab-btn-students' && shouldLoadTab(tabId)) {
        fetchStudentsData();
      } else if (tabId === 'tab-btn-jobs' && shouldLoadTab(tabId)) {
        fetchAdminJobsData();
      } else if (tabId === 'tab-btn-blog' && shouldLoadTab(tabId)) {
        fetchAdminBlogData();
        fetchAdminNewsletterData();
      } else if (tabId === 'tab-btn-newsletter' && shouldLoadTab(tabId)) {
        fetchAdminNewsletterData();
      } else if (tabId === 'tab-btn-push' && shouldLoadTab(tabId)) {
        fetchAdminPushData();
      } else if (tabId === 'tab-btn-social' && shouldLoadTab(tabId)) {
        if (typeof fetchSocialAutopostConfig === 'function') fetchSocialAutopostConfig();
      } else if (tabId === 'tab-btn-messages' && shouldLoadTab(tabId)) {
        const loadMessages = window.fetchMessagesData || window.VPTAdmin?.fetchMessagesData;
        if (typeof loadMessages === 'function') loadMessages();
      } else if (tabId === 'tab-btn-ratings' && shouldLoadTab(tabId)) {
        if (typeof fetchRatingsData === 'function') fetchRatingsData();
      } else if (tabId === 'tab-btn-banners' && shouldLoadTab(tabId)) {
        if (typeof fetchBannersData === 'function') fetchBannersData();
      } else if (tabId === 'tab-btn-audit' && shouldLoadTab(tabId)) {
        if (typeof fetchAuditLogsData === 'function') fetchAuditLogsData();
      } else if ((tabId === 'tab-btn-announcement' || tabId === 'tab-btn-system') && shouldLoadTab(tabId)) {
        loadAnnouncementData();
        if (tabId === 'tab-btn-system') {
          if (typeof fetchSystemHealthData === 'function') fetchSystemHealthData();
          if (typeof fetchLinkCheckerReport === 'function') fetchLinkCheckerReport();
        }
      } else if (tabId === 'tab-btn-users' && shouldLoadTab(tabId) && typeof window.fetchAdminUsersData === 'function') {
        window.fetchAdminUsersData();
      }

      if (window.lucide && targetSection && targetSection.querySelector('[data-lucide]')) {
        window.lucide.createIcons({ root: targetSection });
      }
    };

    // Listeners do Desktop
    tabs.forEach(({ id, section }) => {
      const btn = document.getElementById(id);
      if (!btn) return;

      btn.addEventListener('click', (e) => {
        e.preventDefault();
        window.switchAdminTab(id, section);
      });
    });

    function replaceAdminLucideIcon(el, iconName) {
      if (!el || !el.parentNode) return;
      const fresh = document.createElement('i');
      if (el.id) fresh.id = el.id;
      const cls = (el.getAttribute('class') || '')
        .split(/\s+/)
        .filter((c) => c && !c.startsWith('lucide'))
        .join(' ');
      if (cls) fresh.className = cls;
      fresh.setAttribute('data-lucide', iconName);
      el.parentNode.replaceChild(fresh, el);
    }

    // Função Global Única para Abrir/Fechar Menu Hambúrguer Mobile
    window.toggleAdminMobileMenu = function(e, forceClose) {
      if (e && typeof e.stopPropagation === 'function') {
        e.stopPropagation();
      }
      const drawer = document.getElementById('admin-mobile-nav-drawer');
      const chevron = document.getElementById('admin-mobile-chevron');
      const menuIcon = document.getElementById('admin-mobile-menu-icon');
      const btn = document.getElementById('admin-mobile-menu-toggle-btn');
      if (!drawer) return;

      const shouldClose = (forceClose === true) || !drawer.classList.contains('hidden');

      if (shouldClose) {
        drawer.classList.add('hidden');
        if (btn) btn.setAttribute('aria-expanded', 'false');
        if (chevron) chevron.style.transform = 'rotate(0deg)';
        replaceAdminLucideIcon(menuIcon, 'menu');
      } else {
        drawer.classList.remove('hidden');
        if (btn) btn.setAttribute('aria-expanded', 'true');
        if (chevron) chevron.style.transform = 'rotate(180deg)';
        replaceAdminLucideIcon(menuIcon, 'x');
      }

      if (typeof window.syncAdminMobileBadges === 'function') {
        window.syncAdminMobileBadges();
      }
      if (window.lucide && typeof window.lucide.createIcons === 'function') {
        window.lucide.createIcons();
      }
    };

    // Fechar gaveta ao clicar fora (sem conflito com o botão)
    document.addEventListener('click', (e) => {
      if (e.target.closest('#admin-mobile-menu-toggle-btn') || e.target.closest('#admin-mobile-nav-drawer')) {
        return;
      }
      const drawer = document.getElementById('admin-mobile-nav-drawer');
      if (drawer && !drawer.classList.contains('hidden')) {
        window.toggleAdminMobileMenu(null, true);
      }
    });

    // Clique nos itens do menu mobile
    document.querySelectorAll('.admin-mobile-tab-item').forEach(item => {
      item.addEventListener('click', (e) => {
        e.preventDefault();
        const targetTab = item.getAttribute('data-target-tab');
        const targetSection = item.getAttribute('data-target-section');
        if (targetTab && targetSection) {
          window.switchAdminTab(targetTab, targetSection);
          window.toggleAdminMobileMenu(null, true);
        }
      });
    });

    // Botão de Logout Mobile
    if (mobileLogoutBtn) {
      mobileLogoutBtn.addEventListener('click', () => {
        document.getElementById('panel-logout-btn')?.click();
      });
    }
  }

  // ==========================================
  // 5. CARREGAMENTO DE DADOS DO DASHBOARD (PRIORIDADE + FILA LEVE)
  // ==========================================
  function runIfTabIdle(tabId, fn) {
    if (typeof fn !== 'function') return Promise.resolve();
    if (state.loadedTabs[tabId]) return Promise.resolve();
    state.loadedTabs[tabId] = Date.now();
    return Promise.resolve().then(() => fn());
  }

  async function loadAllDashboardData() {
    state.loadedTabs['tab-btn-overview'] = Date.now();
    await Promise.allSettled([
      fetchAnalyticsData()
    ]);
    if (window.lucide) {
      const overviewEl = document.getElementById('section-overview');
      window.lucide.createIcons(overviewEl ? { root: overviewEl } : undefined);
    }

    // Preenche badges e contadores do menu em ondas leves sem travar a renderização inicial
    setTimeout(() => {
      Promise.allSettled([
        runIfTabIdle('tab-btn-courses', fetchCoursesData),
        runIfTabIdle('tab-btn-blog', fetchAdminBlogData),
        runIfTabIdle('tab-btn-jobs', fetchAdminJobsData),
        runIfTabIdle('tab-btn-resumes', typeof fetchResumesData === 'function' ? fetchResumesData : null)
      ]);
    }, 300);

    setTimeout(() => {
      Promise.allSettled([
        runIfTabIdle('tab-btn-curation', fetchCurationData),
        runIfTabIdle('tab-btn-newsletter', typeof fetchAdminNewsletterData === 'function' ? fetchAdminNewsletterData : null),
        runIfTabIdle('tab-btn-push', typeof fetchAdminPushData === 'function' ? fetchAdminPushData : null),
        runIfTabIdle('tab-btn-announcement', loadAnnouncementData),
        (hasPermission('messages', 'view') && typeof (window.fetchMessagesData || window.VPTAdmin?.fetchMessagesData) === 'function')
          ? runIfTabIdle('tab-btn-messages', window.fetchMessagesData || window.VPTAdmin.fetchMessagesData)
          : Promise.resolve(),
        (hasPermission('users', 'view') && typeof window.fetchAdminUsersData === 'function')
          ? runIfTabIdle('tab-btn-users', window.fetchAdminUsersData)
          : Promise.resolve()
      ]);
    }, 800);
  }

  // 5.1 Métricas & Analytics
  async function fetchAnalyticsData() {
    try {
      const res = await fetch(`${API_BASE}/analytics.php?action=stats&t=${Date.now()}`);
      if (!res.ok) throw new Error('Falha ao carregar métricas');
      const data = await res.json();

      if (data && data.success) {
        state.stats = data;
        renderAnalyticsUI(data);
      }
    } catch (err) {
      console.warn('Erro ao obter analytics:', err);
      // Fallback honesto sem dados inventados
      renderAnalyticsUI({
        summary: {
          home_views: 0,
          unique_visitors_total: 0,
          unique_visitors_today: 0,
          tracks_views: 0,
          course_clicks: 0,
          unique_clicks_total: 0,
          unique_clicks_today: 0,
          career_tests_count: 0,
          total_favorites: 0,
          total_students: 0
        },
        locations_brazil_states: [],
        locations_brazil_cities: [],
        locations_world: [],
        top_courses: [],
        device_summary: null,
        peak_hours: null,
        traffic_series: null
      });
    }
  }

  function renderAnalyticsUI(data) {
    const summary = data.summary || {};
    
    // Atualizar KPIs
    const elHome = document.getElementById('kpi-home-views');
    const elUniqueVisitors = document.getElementById('kpi-unique-visitors');
    const elUniqueVisitorsToday = document.getElementById('kpi-unique-visitors-today');
    const elTracks = document.getElementById('kpi-tracks-views');
    const elClicks = document.getElementById('kpi-courses-clicks');
    const elUniqueClicksSub = document.getElementById('kpi-unique-clicks-sub');
    const elTests = document.getElementById('kpi-tests-count');
    const elFavs = document.getElementById('kpi-favorites-count');
    const elStudents = document.getElementById('kpi-students-count');

    const courseClicks = Number(summary.course_clicks ?? summary.courses_clicked) || 0;
    const uniqueVisitorsTotal = Number(summary.unique_visitors_total) || 0;
    const uniqueVisitorsToday = Number(summary.unique_visitors_today) || 0;
    const uniqueClicksTotal = Number(summary.unique_clicks_total) || 0;
    const uniqueClicksToday = Number(summary.unique_clicks_today) || 0;
    const totalFavorites = Number(summary.total_favorites ?? summary.favorites_count) || 0;

    if (elHome) elHome.textContent = (summary.home_views || 0).toLocaleString('pt-BR');
    if (elUniqueVisitors) elUniqueVisitors.textContent = uniqueVisitorsTotal.toLocaleString('pt-BR');
    if (elUniqueVisitorsToday) elUniqueVisitorsToday.textContent = `Hoje: ${uniqueVisitorsToday.toLocaleString('pt-BR')} • Sem bots`;
    if (elTracks) elTracks.textContent = (summary.tracks_views || 0).toLocaleString('pt-BR');
    if (elClicks) elClicks.textContent = courseClicks.toLocaleString('pt-BR');
    if (elUniqueClicksSub) elUniqueClicksSub.textContent = `Únicos: ${uniqueClicksTotal.toLocaleString('pt-BR')} • Hoje: ${uniqueClicksToday.toLocaleString('pt-BR')}`;
    if (elTests) elTests.textContent = (summary.career_tests_count || 0).toLocaleString('pt-BR');
    if (elFavs) elFavs.textContent = totalFavorites.toLocaleString('pt-BR');
    if (elStudents) elStudents.textContent = (summary.total_students || 0).toLocaleString('pt-BR');

    // Badges do Header
    const bTests = document.getElementById('badge-total-tests');
    const bStudents = document.getElementById('badge-total-students');
    if (bTests) bTests.textContent = summary.career_tests_count || 0;
    if (bStudents) bStudents.textContent = summary.total_students || 0;

    // Atualizar Timestamp
    const lastUpdate = document.getElementById('overview-last-update');
    if (lastUpdate) {
      const now = new Date();
      lastUpdate.textContent = `Atualizado às ${now.toLocaleTimeString('pt-BR')}`;
    }

    // Renderizar Estados Brasileiros
    const statesContainer = document.getElementById('geo-states-container');
    if (statesContainer && Array.isArray(data.locations_brazil_states)) {
      if (data.locations_brazil_states.length === 0) {
        statesContainer.innerHTML = '<div class="text-xs text-slate-400 py-4 text-center">Nenhum dado geográfico registrado ainda.</div>';
      } else {
        statesContainer.innerHTML = data.locations_brazil_states.map((st, i) => `
          <div class="flex items-center justify-between text-xs font-bold gap-3">
            <span class="w-28 truncate text-slate-800 flex items-center gap-1.5">
              <span class="text-[10px] text-slate-400 font-mono w-4">${i+1}º</span>
              <span class="px-1.5 py-0.2 bg-slate-100 rounded text-[10px] font-black">${escapeHTML(st.uf)}</span>
              ${escapeHTML(st.name)}
            </span>
            <div class="flex-1 bg-slate-100 rounded-full h-2.5 overflow-hidden">
              <div class="bg-[#009639] h-2.5 rounded-full transition-all duration-500" style="width: ${Number(st.percent) || 0}%"></div>
            </div>
            <span class="text-slate-900 font-black w-20 text-right">${Number(st.count || 0).toLocaleString('pt-BR')} (${Number(st.percent) || 0}%)</span>
          </div>
        `).join('');
      }
    }

    // Renderizar Cidades Brasileiras
    const citiesContainer = document.getElementById('geo-cities-container');
    if (citiesContainer && Array.isArray(data.locations_brazil_cities)) {
      citiesContainer.innerHTML = data.locations_brazil_cities.map((ct, i) => `
        <div class="flex items-center justify-between font-bold py-1 border-b border-slate-50">
          <span class="text-slate-700 truncate">${i+1}. ${escapeHTML(ct.city)}</span>
          <span class="text-[#002776] font-black">${Number(ct.count || 0).toLocaleString('pt-BR')} visitas</span>
        </div>
      `).join('');
    }

    // Renderizar Países
    const countriesContainer = document.getElementById('geo-countries-container');
    if (countriesContainer && Array.isArray(data.locations_world)) {
      countriesContainer.innerHTML = data.locations_world.map(ct => `
        <div class="flex items-center justify-between font-bold py-1">
          <span class="text-slate-700">${escapeHTML(ct.country)}</span>
          <span class="text-emerald-700 font-black">${Number(ct.count || 0)} (${Number(ct.percent) || 0}%)</span>
        </div>
      `).join('');
    }

    // Renderizar Top Cursos
    const topTbody = document.getElementById('top-courses-tbody');
    if (topTbody && Array.isArray(data.top_courses)) {
      topTbody.innerHTML = data.top_courses.map(c => `
        <tr class="hover:bg-slate-50 transition-colors">
          <td class="py-2.5 px-3 font-black text-slate-400">#${Number(c.rank) || 0}</td>
          <td class="py-2.5 px-3 font-black text-slate-900">${escapeHTML(c.title)}</td>
          <td class="py-2.5 px-3 text-slate-600">${escapeHTML(c.provider)}</td>
          <td class="py-2.5 px-3">
            <span class="px-2 py-0.5 rounded-md text-[10px] font-black uppercase bg-blue-50 text-blue-700">
              ${escapeHTML(c.category)}
            </span>
          </td>
          <td class="py-2.5 px-3 text-right font-black text-[#009639]">${Number(c.clicks || 0).toLocaleString('pt-BR')}</td>
        </tr>
      `).join('');
    }

    // Renderizar Canais de Origem dos Cliques
    const clickSourcesEl = document.getElementById('click-traffic-sources-container');
    if (clickSourcesEl) {
      const sources = Array.isArray(data.click_traffic_sources) && data.click_traffic_sources.length > 0
        ? data.click_traffic_sources
        : (Array.isArray(data.traffic_sources) ? data.traffic_sources : []);
      if (sources.length === 0) {
        clickSourcesEl.innerHTML = '<div class="text-xs text-slate-400 py-6 text-center">Nenhum clique com origem registrada ainda. Os próximos cliques aparecerão aqui automaticamente.</div>';
      } else {
        clickSourcesEl.innerHTML = sources.map((item, i) => `
          <div class="flex items-center justify-between text-xs font-bold gap-3">
            <span class="w-44 truncate text-slate-800 flex items-center gap-1.5" title="${escapeHTML(item.source)}">
              <span class="text-[10px] text-slate-400 font-mono w-4">${i+1}º</span>
              <span class="truncate">${escapeHTML(item.source)}</span>
            </span>
            <div class="flex-1 bg-slate-100 rounded-full h-2.5 overflow-hidden">
              <div class="bg-[#002776] h-2.5 rounded-full transition-all duration-500" style="width: ${Number(item.percent) || 0}%"></div>
            </div>
            <span class="text-slate-900 font-black w-24 text-right">${Number(item.count || 0).toLocaleString('pt-BR')} (${Number(item.percent) || 0}%)</span>
          </div>
        `).join('');
      }
    }

    // Renderizar Páginas onde o Clique Aconteceu
    const clickPagesEl = document.getElementById('click-origin-pages-container');
    if (clickPagesEl) {
      const pages = Array.isArray(data.click_origins_pages) ? data.click_origins_pages : [];
      if (pages.length === 0) {
        clickPagesEl.innerHTML = '<div class="text-xs text-slate-400 py-4 text-center">Nenhum clique registrado ainda.</div>';
      } else {
        clickPagesEl.innerHTML = pages.map(p => `
          <div class="flex items-center justify-between font-bold py-1.5 border-b border-slate-50 gap-2">
            <span class="text-slate-700 truncate" title="${escapeHTML(p.page)}">${escapeHTML(p.page)}</span>
            <span class="text-[#002776] font-black whitespace-nowrap">${Number(p.count || 0).toLocaleString('pt-BR')} (${Number(p.percent) || 0}%)</span>
          </div>
        `).join('');
      }
    }

    // Renderizar Dispositivos
    const devicesEl = document.getElementById('click-devices-container');
    if (devicesEl) {
      const devices = Array.isArray(data.device_types) ? data.device_types : [];
      if (devices.length === 0) {
        devicesEl.innerHTML = '<div class="text-xs text-slate-400 py-4 text-center">Nenhum dispositivo registrado ainda.</div>';
      } else {
        devicesEl.innerHTML = devices.map(d => `
          <div class="flex items-center justify-between font-bold py-1.5 border-b border-slate-50 gap-2">
            <span class="text-slate-700 truncate">${escapeHTML(d.device)}</span>
            <span class="text-emerald-700 font-black whitespace-nowrap">${Number(d.count || 0).toLocaleString('pt-BR')} (${Number(d.percent) || 0}%)</span>
          </div>
        `).join('');
      }
    }

    // Renderizar Histórico Recente de Cliques com Origem
    const recentClicksTbody = document.getElementById('recent-clicks-tbody');
    if (recentClicksTbody) {
      const recent = Array.isArray(data.recent_clicks) ? data.recent_clicks : [];
      if (recent.length === 0) {
        recentClicksTbody.innerHTML = '<tr><td colspan="6" class="py-6 text-center text-slate-400">Nenhum clique detalhado registrado ainda após esta atualização.</td></tr>';
      } else {
        recentClicksTbody.innerHTML = recent.map(rc => {
          let dtStr = '-';
          try {
            if (rc.timestamp) {
              const d = new Date(rc.timestamp);
              dtStr = d.toLocaleDateString('pt-BR', { day: '2-digit', month: '2-digit' }) + ' ' + d.toLocaleTimeString('pt-BR', { hour: '2-digit', minute: '2-digit' });
            }
          } catch (e) {}
          const localStr = [rc.city, rc.region].filter(Boolean).join('/') || 'Brasil';
          const srcLabel = rc.traffic_source || 'Acesso Direto';
          const utmNote = rc.utm_campaign ? ` (${escapeHTML(rc.utm_campaign)})` : '';
          return `
            <tr class="hover:bg-slate-50 transition-colors">
              <td class="py-2.5 px-3 text-slate-500 whitespace-nowrap font-mono text-[11px]">${escapeHTML(dtStr)}</td>
              <td class="py-2.5 px-3 font-black text-slate-900 max-w-[220px] truncate" title="${escapeHTML(rc.course_title || '')}">${escapeHTML(rc.course_title || 'Curso')}</td>
              <td class="py-2.5 px-3">
                <span class="px-2 py-0.5 rounded-md text-[10px] font-black bg-emerald-50 text-[#00702a] border border-emerald-200 whitespace-nowrap">
                  ${escapeHTML(srcLabel)}${utmNote}
                </span>
              </td>
              <td class="py-2.5 px-3 text-slate-600 text-[11px]">${escapeHTML(rc.click_page || '-')}</td>
              <td class="py-2.5 px-3 text-slate-600 text-[11px] whitespace-nowrap">${escapeHTML(rc.device || '-')}</td>
              <td class="py-2.5 px-3 text-slate-600 text-[11px] whitespace-nowrap">${escapeHTML(localStr)}</td>
            </tr>
          `;
        }).join('');
      }
    }

    // Renderizar Gráfico de Tráfego & Audiência em Tempo Real
    renderTrafficRealtimeChart(data);

    // Atualizar Mídia Kit Visual
    renderMediaKitUI(summary, data);
    renderQuizAnalyticsUI(data);
  }


  // =========================================================================
  // GRÁFICO DE TRÁFEGO & AUDIÊNCIA EM TEMPO REAL (CHART.JS)
  // =========================================================================
  let trafficChartInstance = null;
  let currentTrafficPeriod = '24h';
  let currentTrafficType = 'line';
  let cachedAnalyticsData = null;

  window.switchTrafficPeriod = function (period) {
    currentTrafficPeriod = period;
    ['24h', '7d', '30d'].forEach(p => {
      const btn = document.getElementById('chart-period-' + p);
      if (btn) {
        if (p === period) {
          btn.className = 'px-3 py-1.5 rounded-xl bg-[#002776] text-white shadow-xs transition-all cursor-pointer font-black';
        } else {
          btn.className = 'px-3 py-1.5 rounded-xl text-slate-600 hover:text-slate-900 transition-all cursor-pointer font-bold';
        }
      }
    });
    if (cachedAnalyticsData) {
      renderTrafficRealtimeChart(cachedAnalyticsData);
    }
  };

  window.switchTrafficType = function (type) {
    currentTrafficType = type;
    const btnLine = document.getElementById('chart-type-line');
    const btnBar = document.getElementById('chart-type-bar');
    if (btnLine && btnBar) {
      if (type === 'line') {
        btnLine.className = 'p-1.5 rounded-xl bg-white text-[#002776] shadow-xs transition-all cursor-pointer';
        btnBar.className = 'p-1.5 rounded-xl text-slate-500 hover:text-slate-800 transition-all cursor-pointer';
      } else {
        btnLine.className = 'p-1.5 rounded-xl text-slate-500 hover:text-slate-800 transition-all cursor-pointer';
        btnBar.className = 'p-1.5 rounded-xl bg-white text-[#002776] shadow-xs transition-all cursor-pointer';
      }
    }
    if (cachedAnalyticsData) {
      renderTrafficRealtimeChart(cachedAnalyticsData);
    }
  };

  function renderTrafficRealtimeChart(data) {
    if (!data) return;
    cachedAnalyticsData = data;

    const canvas = document.getElementById('traffic-realtime-chart');
    if (!canvas) return;
    if (typeof Chart === 'undefined') {
      console.warn('[Chart.js] Biblioteca ainda não carregada.');
      return;
    }

    const summary = data.summary || {};
    const totalViews = Number(summary.home_views) || 0;
    const totalClicks = Number(summary.course_clicks ?? summary.courses_clicked) || 0;
    const ctr = totalViews > 0 ? ((totalClicks / totalViews) * 100).toFixed(1) : null;

    // Atualiza indicadores de apoio
    const ctrEl = document.getElementById('chart-stat-ctr');
    if (ctrEl) ctrEl.textContent = ctr !== null ? (ctr.replace('.', ',') + '%') : 'Sem dados suficientes';

    const peakHoursEl = document.getElementById('chart-stat-peak-hours');
    const peakHoursSubEl = document.getElementById('chart-stat-peak-hours-sub');
    if (peakHoursEl) {
      if (data.peak_hours && data.peak_hours.label) {
        peakHoursEl.textContent = data.peak_hours.label;
        if (peakHoursSubEl) peakHoursSubEl.textContent = `${Number(data.peak_hours.views || 0).toLocaleString('pt-BR')} acessos na janela`;
      } else {
        peakHoursEl.textContent = 'Sem dados suficientes';
        if (peakHoursSubEl) peakHoursSubEl.textContent = 'Aguardando eventos reais';
      }
    }

    const devicesStatEl = document.getElementById('chart-stat-devices');
    const devicesStatSubEl = document.getElementById('chart-stat-devices-sub');
    if (devicesStatEl) {
      if (data.device_summary && data.device_summary.total > 0) {
        devicesStatEl.textContent = `${data.device_summary.smartphone_percent}% Smartphones`;
        if (devicesStatSubEl) devicesStatSubEl.textContent = `${data.device_summary.desktop_percent}% Desktop / Notebooks`;
      } else {
        devicesStatEl.textContent = 'Sem dados suficientes';
        if (devicesStatSubEl) devicesStatSubEl.textContent = 'Aguardando telemetria';
      }
    }

    const seriesMap = data.traffic_series || {};
    const activeSeries = seriesMap[currentTrafficPeriod];
    let labels = [];
    let viewsData = [];
    let clicksData = [];

    if (activeSeries && Array.isArray(activeSeries.labels)) {
      labels = activeSeries.labels;
      viewsData = (activeSeries.views || []).map(v => Number(v) || 0);
      clicksData = (activeSeries.clicks || []).map(c => Number(c) || 0);
    } else if (currentTrafficPeriod === '24h') {
      labels = ['00h', '02h', '04h', '06h', '08h', '10h', '12h', '14h', '16h', '18h', '20h', '22h'];
      viewsData = labels.map(() => 0);
      clicksData = labels.map(() => 0);
    } else if (currentTrafficPeriod === '7d') {
      labels = ['Segunda', 'Terça', 'Quarta', 'Quinta', 'Sexta', 'Sábado', 'Domingo'];
      viewsData = labels.map(() => 0);
      clicksData = labels.map(() => 0);
    } else {
      labels = ['Semana 1', 'Semana 2', 'Semana 3', 'Semana 4 (Atual)'];
      viewsData = labels.map(() => 0);
      clicksData = labels.map(() => 0);
    }

    const hasSeriesData = viewsData.some(v => v > 0) || clicksData.some(c => c > 0);
    const peakValue = viewsData.length ? Math.max(...viewsData) : 0;

    const peakEl = document.getElementById('chart-stat-peak');
    if (peakEl) {
      if (!hasSeriesData) {
        peakEl.textContent = 'Sem dados suficientes';
      } else {
        const suffix = currentTrafficPeriod === '24h' ? 'acessos/2h' : (currentTrafficPeriod === '7d' ? 'acessos/dia' : 'acessos/sem');
        peakEl.textContent = peakValue.toLocaleString('pt-BR') + ' ' + suffix;
      }
    }

    const ctx = canvas.getContext('2d');
    let bgViews = 'rgba(0, 39, 118, 0.10)';
    let bgClicks = 'rgba(0, 150, 57, 0.15)';

    if (currentTrafficType === 'line') {
      const gradViews = ctx.createLinearGradient(0, 0, 0, 280);
      gradViews.addColorStop(0, 'rgba(0, 39, 118, 0.28)');
      gradViews.addColorStop(1, 'rgba(0, 39, 118, 0.00)');
      bgViews = gradViews;

      const gradClicks = ctx.createLinearGradient(0, 0, 0, 280);
      gradClicks.addColorStop(0, 'rgba(0, 150, 57, 0.38)');
      gradClicks.addColorStop(1, 'rgba(0, 150, 57, 0.00)');
      bgClicks = gradClicks;
    }

    if (trafficChartInstance) {
      try { trafficChartInstance.destroy(); } catch (_) {}
      trafficChartInstance = null;
    }

    trafficChartInstance = new Chart(ctx, {
      type: currentTrafficType,
      data: {
        labels: labels,
        datasets: [
          {
            label: 'Visualizações do Catálogo (Pageviews)',
            data: viewsData,
            borderColor: '#002776',
            backgroundColor: bgViews,
            borderWidth: currentTrafficType === 'line' ? 2.5 : 1.5,
            borderRadius: currentTrafficType === 'bar' ? 8 : 0,
            fill: currentTrafficType === 'line',
            tension: 0.38,
            pointBackgroundColor: '#002776',
            pointBorderColor: '#ffffff',
            pointBorderWidth: 2,
            pointRadius: currentTrafficType === 'line' ? 3.5 : 0,
            pointHoverRadius: 6,
            order: 2
          },
          {
            label: 'Cliques em Cursos Oficiais (Leads)',
            data: clicksData,
            borderColor: '#009639',
            backgroundColor: bgClicks,
            borderWidth: currentTrafficType === 'line' ? 2.5 : 1.5,
            borderRadius: currentTrafficType === 'bar' ? 8 : 0,
            fill: currentTrafficType === 'line',
            tension: 0.38,
            pointBackgroundColor: '#009639',
            pointBorderColor: '#ffffff',
            pointBorderWidth: 2,
            pointRadius: currentTrafficType === 'line' ? 3.5 : 0,
            pointHoverRadius: 6,
            order: 1
          }
        ]
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        animation: {
          duration: 600,
          easing: 'easeOutQuart'
        },
        interaction: {
          mode: 'index',
          intersect: false
        },
        plugins: {
          legend: {
            display: false
          },
          tooltip: {
            backgroundColor: 'rgba(15, 23, 42, 0.94)',
            titleColor: '#ffffff',
            bodyColor: '#e2e8f0',
            borderColor: '#334155',
            borderWidth: 1,
            padding: 10,
            cornerRadius: 12,
            displayColors: true,
            boxPadding: 4,
            callbacks: {
              label: function (context) {
                return ' ' + context.dataset.label + ': ' + context.raw.toLocaleString('pt-BR') + ' registros';
              }
            }
          }
        },
        scales: {
          x: {
            grid: {
              display: false
            },
            ticks: {
              font: {
                size: 11,
                weight: 'bold'
              },
              color: '#64748b'
            }
          },
          y: {
            beginAtZero: true,
            grid: {
              color: 'rgba(226, 232, 240, 0.7)',
              borderDash: [4, 4]
            },
            ticks: {
              font: {
                size: 11
              },
              color: '#64748b',
              callback: function (val) {
                return val >= 1000 ? (val / 1000).toFixed(1) + 'k' : val;
              }
            }
          }
        }
      }
    });
  }

  // 5.2 Mídia Kit para Anunciantes
  function renderMediaKitUI(summary, data) {
    const elAuditDate = document.getElementById('mediakit-audit-date');
    if (elAuditDate) {
      const now = new Date();
      elAuditDate.textContent = `Data de Emissão: ${now.toLocaleDateString('pt-BR')} ${now.toLocaleTimeString('pt-BR')} BRT`;
    }

    const mkViews = document.getElementById('mk-views-total');
    const mkClicks = document.getElementById('mk-clicks-total');
    const mkTests = document.getElementById('mk-tests-total');
    const mkStudents = document.getElementById('mk-students-total');

    if (mkViews) mkViews.textContent = (summary.home_views || 0).toLocaleString('pt-BR');
    if (mkClicks) mkClicks.textContent = (Number(summary.course_clicks ?? summary.courses_clicked) || 0).toLocaleString('pt-BR');
    if (mkTests) mkTests.textContent = (summary.career_tests_count || 0).toLocaleString('pt-BR');
    if (mkStudents) mkStudents.textContent = (summary.total_students || 0).toLocaleString('pt-BR');

    const mkMobile = document.getElementById('mediakit-device-mobile');
    const mkDesktop = document.getElementById('mediakit-device-desktop');
    const devSummary = data?.device_summary;
    if (mkMobile) {
      if (devSummary && devSummary.total > 0) {
        mkMobile.textContent = `${devSummary.mobile_percent}% Mobile`;
        if (mkDesktop) mkDesktop.textContent = `${devSummary.desktop_percent}% Desktop`;
      } else {
        mkMobile.textContent = 'Sem dados suficientes';
        if (mkDesktop) mkDesktop.textContent = 'Aguardando telemetria';
      }
    }
  }

  // 5.3 Testes Vocacionais com Ranking em Ordem Ascendente
  function renderQuizAnalyticsUI(data) {
    const container = document.getElementById('quiz-areas-bars-container');
    if (!container) return;

    // As 8 áreas profissionais e suas cores representativas
    const areaColors = {
      tecnologia: { bar: 'bg-[#002776]', text: 'text-[#002776]' },
      administracao: { bar: 'bg-[#009639]', text: 'text-[#009639]' },
      atendimento: { bar: 'bg-emerald-600', text: 'text-emerald-700' },
      design: { bar: 'bg-amber-500', text: 'text-amber-600' },
      empreendedorismo: { bar: 'bg-[#002776]', text: 'text-[#002776]' },
      tecnicos: { bar: 'bg-blue-600', text: 'text-blue-700' },
      gestao: { bar: 'bg-indigo-600', text: 'text-indigo-700' },
      educacao: { bar: 'bg-rose-500', text: 'text-rose-600' }
    };

    let areasList = data.career_test_areas_ascending;

    // Fallback honesto caso ainda não haja dados no banco
    if (!areasList || areasList.length === 0) {
      container.innerHTML = '<div class="text-xs text-slate-400 py-6 text-center">Sem dados suficientes — nenhum teste vocacional concluído registrado ainda.</div>';
      return;
    }

    container.innerHTML = areasList.map(a => {
      const safeKey = escapeHTML(a.key);
      const colors = areaColors[safeKey] || { bar: 'bg-[#009639]', text: 'text-slate-900' };
      return `
        <div class="space-y-1.5">
          <div class="flex items-center justify-between text-xs font-black">
            <span class="flex items-center gap-2 ${colors.text}">
              <span class="px-1.5 py-0.5 rounded text-[10px] font-black bg-slate-100 text-slate-700">#${Number(a.order) || 1}</span>
              ${escapeHTML(a.title)}
            </span>
            <span class="text-slate-900">${Number(a.count) || 0} testes (${Number(a.percent) || 0}%)</span>
          </div>
          <div class="w-full bg-slate-100 rounded-full h-3 overflow-hidden shadow-inner">
            <div class="${colors.bar} h-3 rounded-full transition-all duration-700" style="width: ${Math.max(5, Number(a.percent) || 0)}%"></div>
          </div>
        </div>
      `;
    }).join('');
  }

  // ==========================================
  // 6. GERENCIAMENTO DE CURSOS (CATÁLOGO)
  // ==========================================
  async function fetchCoursesData() {
    try {
      const res = await fetch(`${API_BASE}/courses.php?action=list&admin=1&t=${Date.now()}`);
      if (!res.ok) throw new Error('Falha ao carregar cursos');
      const data = await res.json();

      if (data && data.success && Array.isArray(data.courses) && data.courses.length > 0) {
        state.courses = data.courses;
        state.filteredCourses = [...data.courses];
        renderCoursesTable();
        return;
      }
    } catch (err) {
      console.warn('Utilizando catálogo oficial integrado de cursos:', err);
    }

    // Fallback de contingência com os cursos oficiais catalogados (carregamento sob demanda)
    let localCourses = (window.PORTAL_DATA && window.PORTAL_DATA.courses) || 
                       (window.opener && window.opener.PORTAL_DATA && window.opener.PORTAL_DATA.courses) || [];
    if (localCourses.length === 0) {
      await new Promise((resolve) => {
        const s = document.createElement('script');
        s.src = './src/data/courses.js?v=5.19.0';
        s.onload = resolve;
        s.onerror = resolve;
        document.body.appendChild(s);
      });
      localCourses = (window.PORTAL_DATA && window.PORTAL_DATA.courses) || [];
    }
    if (localCourses.length > 0) {
      state.courses = localCourses;
      state.filteredCourses = [...localCourses];
      renderCoursesTable();
    }
  }

  function renderCoursesTable() {
    const tbody = document.getElementById('courses-admin-tbody');
    const countInfo = document.getElementById('courses-count-info');
    const badgeTotal = document.getElementById('badge-total-courses');

    if (badgeTotal) badgeTotal.textContent = state.courses.length;
    if (countInfo) countInfo.textContent = `Exibindo ${state.filteredCourses.length} de ${state.courses.length} cursos cadastrados`;

    if (!tbody) return;

    if (state.filteredCourses.length === 0) {
      tbody.innerHTML = '<tr><td colspan="7" class="py-12 text-center text-xs font-bold text-slate-400">Nenhum curso encontrado com os filtros atuais.</td></tr>';
      return;
    }

    tbody.innerHTML = state.filteredCourses.map(c => `
      <tr class="hover:bg-slate-50 transition-colors border-b border-slate-100">
        <!-- Status -->
        <td class="py-3 px-4">
          <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[10px] font-black uppercase ${c.isActive ? 'bg-emerald-50 text-emerald-800 border border-emerald-200' : 'bg-slate-100 text-slate-500 border border-slate-200'}">
            <span class="w-1.5 h-1.5 rounded-full ${c.isActive ? 'bg-[#009639]' : 'bg-slate-400'}"></span>
            ${c.isActive ? 'Ativo' : 'Pausado'}
          </span>
          ${c.featured ? '<span class="block mt-1 text-[9px] font-black text-amber-600 uppercase">★ Destaque</span>' : ''}
        </td>

        <!-- Curso & Detalhes -->
        <td class="py-3 px-4 max-w-xs">
          <a href="${sanitizeUrl(c.url)}" target="_blank" rel="noopener noreferrer" class="font-black text-slate-900 hover:text-[#002776] hover:underline flex items-center gap-1 leading-snug">
            <span>${escapeHTML(c.title)}</span>
            <i data-lucide="external-link" class="w-3 h-3 text-slate-400 flex-shrink-0"></i>
          </a>
          <div class="flex items-center gap-2 mt-0.5">
            <span class="text-[11px] text-slate-500 line-clamp-1">${escapeHTML(c.description || 'Sem descrição cadastrada.')}</span>
            <span id="link-status-${escapeHTML(c.id)}" class="link-health-badge hidden flex-shrink-0"></span>
          </div>
        </td>

        <!-- Instituição -->
        <td class="py-3 px-4 font-bold text-slate-700 whitespace-nowrap">
          ${escapeHTML(c.provider)}
        </td>

        <!-- Categoria -->
        <td class="py-3 px-4 whitespace-nowrap">
          <span class="px-2 py-0.5 rounded-md text-[10px] font-black uppercase bg-blue-50 text-[#002776]">
            ${escapeHTML(c.categoryName || c.category)}
          </span>
        </td>

        <!-- Carga Horária & Nível -->
        <td class="py-3 px-4 font-bold text-slate-700 whitespace-nowrap">
          ${Number(c.workloadHours) || 0}h • <span class="text-slate-500 text-[11px]">${escapeHTML(c.level || 'Iniciante')}</span>
        </td>

        <!-- Certificado -->
        <td class="py-3 px-4 whitespace-nowrap">
          ${(() => {
            const certMeta = (window.VPTCourseCert && window.VPTCourseCert.getCourseCertMeta(c)) || { badgeClasses: 'bg-slate-100 text-slate-600', badgeLabel: c.hasFreeCertificate ? 'Certificado Gratuito' : 'Modo Ouvinte' };
            return `<span class="px-2 py-0.5 rounded-md text-[10px] font-black uppercase ${certMeta.badgeClasses}">${escapeHTML(certMeta.badgeLabel)}</span>`;
          })()}
        </td>

        <!-- Ações -->
        <td class="py-3 px-4 text-right whitespace-nowrap">
          <div class="inline-flex items-center gap-1.5">
            <button 
              type="button" 
              class="edit-course-btn p-1.5 rounded-lg bg-blue-50 text-[#002776] hover:bg-blue-100 transition-colors" 
              data-id="${escapeHTML(c.id)}" 
              title="Editar Curso"
            >
              <i data-lucide="edit-3" class="w-3.5 h-3.5"></i>
            </button>

            <button 
              type="button" 
              class="toggle-course-btn p-1.5 rounded-lg ${c.isActive ? 'bg-amber-50 text-amber-700 hover:bg-amber-100' : 'bg-emerald-50 text-[#009639] hover:bg-emerald-100'} transition-colors" 
              data-id="${escapeHTML(c.id)}" 
              title="${c.isActive ? 'Pausar Curso' : 'Ativar Curso'}"
            >
              <i data-lucide="${c.isActive ? 'pause' : 'play'}" class="w-3.5 h-3.5"></i>
            </button>

            <button 
              type="button" 
              class="delete-course-btn p-1.5 rounded-lg bg-rose-50 text-rose-600 hover:bg-rose-100 transition-colors" 
              data-id="${escapeHTML(c.id)}" 
              title="Excluir Curso"
            >
              <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
            </button>
          </div>
        </td>
      </tr>
    `).join('');

    if (window.lucide) window.lucide.createIcons();
    bindCourseRowActions();
  }

  function filterCourses() {
    const searchVal = (document.getElementById('courses-search-input')?.value || '').toLowerCase().trim();
    const categoryVal = document.getElementById('courses-filter-category')?.value || 'all';
    const statusVal = document.getElementById('courses-filter-status')?.value || 'all';

    state.filteredCourses = state.courses.filter(c => {
      const matchSearch = !searchVal || 
        c.title.toLowerCase().includes(searchVal) || 
        c.provider.toLowerCase().includes(searchVal) ||
        (c.description && c.description.toLowerCase().includes(searchVal));

      const matchCategory = categoryVal === 'all' || c.category === categoryVal;

      const matchStatus = statusVal === 'all' || 
        (statusVal === 'active' && c.isActive) || 
        (statusVal === 'inactive' && !c.isActive);

      return matchSearch && matchCategory && matchStatus;
    });

    renderCoursesTable();
  }

  function bindCourseRowActions() {
    // Editar
    document.querySelectorAll('.edit-course-btn').forEach(btn => {
      btn.addEventListener('click', () => {
        const id = btn.getAttribute('data-id');
        const course = state.courses.find(c => c.id === id);
        if (course) openCourseModal(course);
      });
    });

    // Toggle Ativo/Inativo
    document.querySelectorAll('.toggle-course-btn').forEach(btn => {
      btn.addEventListener('click', async () => {
        const id = btn.getAttribute('data-id');
        try {
          const res = await fetch(`${API_BASE}/courses.php?action=toggle`, {
            method: 'POST',
            headers: {
              'Content-Type': 'application/json',
              'Authorization': `Bearer ${state.token}`
            },
            body: JSON.stringify({ id })
          });
          const data = await res.json();
          if (data && data.success) {
            showToast(data.message, 'success');
            await fetchCoursesData();
          } else {
            showToast(data.message || 'Erro ao alterar status', 'error');
          }
        } catch (err) {
          showToast('Erro de conexão ao alterar status do curso', 'error');
        }
      });
    });

    // Excluir
    document.querySelectorAll('.delete-course-btn').forEach(btn => {
      btn.addEventListener('click', async () => {
        const id = btn.getAttribute('data-id');
        const course = state.courses.find(c => c.id === id);
        if (!(await vptConfirm(`Tem certeza de que deseja desativar o curso "${course?.title || id}" do catálogo?`, 'Desativar curso', 'danger'))) {
          return;
        }

        try {
          const res = await fetch(`${API_BASE}/courses.php?action=delete`, {
            method: 'POST',
            headers: {
              'Content-Type': 'application/json',
              'Authorization': `Bearer ${state.token}`
            },
            body: JSON.stringify({ id })
          });
          const data = await res.json();
          if (data && data.success) {
            showToast('Curso removido com sucesso!', 'success');
            await fetchCoursesData();
          } else {
            showToast(data.message || 'Erro ao excluir curso', 'error');
          }
        } catch (err) {
          showToast('Erro ao remover curso', 'error');
        }
      });
    });
  }

  function openCourseModal(course = null) {
    const modal = document.getElementById('course-edit-modal');
    const titleEl = document.getElementById('course-modal-title');
    const idInput = document.getElementById('modal-course-id');
    const titleInput = document.getElementById('modal-course-title');
    const providerInput = document.getElementById('modal-course-provider');
    const categorySelect = document.getElementById('modal-course-category');
    const urlInput = document.getElementById('modal-course-url');
    const workloadInput = document.getElementById('modal-course-workload');
    const levelSelect = document.getElementById('modal-course-level');
    const certSelect = document.getElementById('modal-course-cert');
    const descInput = document.getElementById('modal-course-desc');
    const featCheckbox = document.getElementById('modal-course-featured');
    const feedback = document.getElementById('modal-course-feedback');

    if (feedback) feedback.classList.add('hidden');

    if (course) {
      state.editingCourseId = course.id;
      if (titleEl) titleEl.textContent = 'Editar Curso Oficial';
      if (idInput) idInput.value = course.id;
      if (titleInput) titleInput.value = course.title || '';
      if (providerInput) providerInput.value = course.provider || '';
      if (categorySelect) categorySelect.value = course.category || 'tecnologia';
      if (urlInput) urlInput.value = course.url || '';
      if (workloadInput) workloadInput.value = course.workloadHours || 20;
      if (levelSelect) levelSelect.value = course.level || 'Iniciante';
      if (certSelect) certSelect.value = course.hasFreeCertificate ? '1' : '0';
      if (descInput) descInput.value = course.description || '';
      if (featCheckbox) featCheckbox.checked = !!course.featured;
    } else {
      state.editingCourseId = null;
      if (titleEl) titleEl.textContent = 'Cadastrar Novo Curso Oficial';
      document.getElementById('course-modal-form')?.reset();
      if (idInput) idInput.value = '';
      if (workloadInput) workloadInput.value = 20;
    }

    if (modal) modal.classList.remove('hidden');
    if (window.lucide) window.lucide.createIcons();
  }

  function openBlogViewsModal(id, currentViews, title) {
    const viewsModal = document.getElementById('admin-blog-views-modal');
    const viewsInput = document.getElementById('admin-blog-views-input');
    const viewsMsg = document.getElementById('admin-blog-views-msg');
    if (!viewsModal) return;

    document.getElementById('admin-blog-views-id').value = id;
    document.getElementById('admin-blog-views-title').textContent = title || 'Artigo';
    if (viewsInput) viewsInput.value = Number(currentViews || 0);
    if (viewsMsg) {
      viewsMsg.textContent = '';
      viewsMsg.className = 'hidden';
    }
    viewsModal.classList.remove('hidden');
    if (window.lucide) window.lucide.createIcons();
    if (viewsInput) viewsInput.focus();
  }

  function setupCourseModalHandlers() {
    const modal = document.getElementById('course-edit-modal');
    const openBtn = document.getElementById('open-create-course-modal-btn');
    const closeBtn = document.getElementById('close-course-modal-btn');
    const cancelBtn = document.getElementById('cancel-course-modal-btn');
    const form = document.getElementById('course-modal-form');

    if (openBtn) openBtn.addEventListener('click', () => openCourseModal(null));

    const closeModal = () => {
      if (modal) modal.classList.add('hidden');
      state.editingCourseId = null;
    };

    if (closeBtn) closeBtn.addEventListener('click', closeModal);
    if (cancelBtn) cancelBtn.addEventListener('click', closeModal);

    // Salvar Curso (Criar ou Atualizar)
    if (form) {
      form.addEventListener('submit', async (e) => {
        e.preventDefault();

        const id = document.getElementById('modal-course-id')?.value;
        const title = document.getElementById('modal-course-title')?.value.trim();
        const provider = document.getElementById('modal-course-provider')?.value.trim();
        const category = document.getElementById('modal-course-category')?.value;
        const url = document.getElementById('modal-course-url')?.value.trim();
        const workloadHours = parseInt(document.getElementById('modal-course-workload')?.value || '20', 10);
        const level = document.getElementById('modal-course-level')?.value;
        const hasFreeCertificate = document.getElementById('modal-course-cert')?.value === '1';
        const description = document.getElementById('modal-course-desc')?.value.trim();
        const featured = document.getElementById('modal-course-featured')?.checked ? 1 : 0;

        const isEdit = !!state.editingCourseId;
        const action = isEdit ? 'update' : 'create';

        try {
          const res = await fetch(`${API_BASE}/courses.php?action=${action}`, {
            method: 'POST',
            headers: {
              'Content-Type': 'application/json',
              'Authorization': `Bearer ${state.token}`
            },
            body: JSON.stringify({
              id: id || '',
              title,
              provider,
              category,
              url,
              workloadHours,
              level,
              hasFreeCertificate,
              description,
              featured
            })
          });
          const data = await res.json();

          if (res.ok && data.success) {
            showToast(data.message || 'Curso gravado com sucesso!', 'success');
            closeModal();
            await fetchCoursesData();
          } else {
            showToast(data.message || 'Erro ao gravar curso', 'error');
          }
        } catch (err) {
          showToast('Erro de comunicação ao salvar curso', 'error');
        }
      });
    }

    // Filtros e Busca em Tempo Real
    document.getElementById('courses-search-input')?.addEventListener('input', filterCourses);
    document.getElementById('courses-filter-category')?.addEventListener('change', filterCourses);
    document.getElementById('courses-filter-status')?.addEventListener('change', filterCourses);
  }

  // ==========================================
  // MONITOR DE SAÚDE DOS LINKS DOS CURSOS
  // ==========================================
  function setupCourseLinksMonitor() {
    const btnCheck = document.getElementById('btn-check-course-links');
    const bar = document.getElementById('course-links-monitor-bar');
    const statusText = document.getElementById('course-links-monitor-status');
    const okCountEl = document.getElementById('course-links-ok-count');
    const redirectCountEl = document.getElementById('course-links-redirect-count');
    const brokenCountEl = document.getElementById('course-links-broken-count');
    const closeBtn = document.getElementById('course-links-close-btn');

    if (closeBtn && bar) {
      closeBtn.addEventListener('click', () => bar.classList.add('hidden'));
    }

    if (btnCheck) {
      btnCheck.addEventListener('click', async () => {
        const courses = state.filteredCourses;
        if (!courses || courses.length === 0) {
          showToast('Nenhum curso na lista atual para testar.', 'warning');
          return;
        }

        if (!(await vptConfirm(`Deseja testar a conectividade dos links dos ${courses.length} cursos exibidos? O teste será feito em segundo plano.`, 'Testar conectividade'))) {
          return;
        }

        if (bar) bar.classList.remove('hidden');
        btnCheck.disabled = true;
        btnCheck.classList.add('opacity-50', 'pointer-events-none');

        let okCount = 0;
        let redirectCount = 0;
        let brokenCount = 0;
        let processed = 0;

        if (okCountEl) okCountEl.textContent = '0';
        if (redirectCountEl) redirectCountEl.textContent = '0';
        if (brokenCountEl) brokenCountEl.textContent = '0';

        for (const course of courses) {
          processed++;
          if (statusText) {
            statusText.textContent = `Testando link ${processed} de ${courses.length}: ${course.title.substring(0, 30)}...`;
          }

          const badgeEl = document.getElementById(`link-status-${course.id}`);

          try {
            const res = await fetch(`${API_BASE}/courses.php?action=check_url`, {
              method: 'POST',
              headers: {
                'Content-Type': 'application/json',
                'Authorization': `Bearer ${state.token}`
              },
              body: JSON.stringify({ url: course.url })
            });

            const data = await res.json();
            if (badgeEl) {
              badgeEl.classList.remove('hidden');
              if (data.status === 'ok') {
                okCount++;
                badgeEl.className = 'link-health-badge px-1.5 py-0.5 rounded text-[9px] font-black bg-emerald-100 text-emerald-800 border border-emerald-300';
                badgeEl.textContent = `Online (${data.httpCode})`;
              } else if (data.status === 'redirect') {
                redirectCount++;
                badgeEl.className = 'link-health-badge px-1.5 py-0.5 rounded text-[9px] font-black bg-amber-100 text-amber-800 border border-amber-300';
                badgeEl.textContent = `Redireciona (${data.httpCode})`;
              } else {
                brokenCount++;
                badgeEl.className = 'link-health-badge px-1.5 py-0.5 rounded text-[9px] font-black bg-rose-100 text-rose-800 border border-rose-300';
                badgeEl.textContent = `Inacessível (${data.httpCode || 'Erro'})`;
              }
            } else {
              if (data.status === 'ok') okCount++;
              else if (data.status === 'redirect') redirectCount++;
              else brokenCount++;
            }
          } catch (e) {
            brokenCount++;
            if (badgeEl) {
              badgeEl.classList.remove('hidden');
              badgeEl.className = 'link-health-badge px-1.5 py-0.5 rounded text-[9px] font-black bg-rose-100 text-rose-800 border border-rose-300';
              badgeEl.textContent = 'Falha Conexão';
            }
          }

          if (okCountEl) okCountEl.textContent = okCount;
          if (redirectCountEl) redirectCountEl.textContent = redirectCount;
          if (brokenCountEl) brokenCountEl.textContent = brokenCount;
        }

        if (statusText) {
          statusText.textContent = `Auditoria de links concluída: ${courses.length} testados.`;
        }
        btnCheck.disabled = false;
        btnCheck.classList.remove('opacity-50', 'pointer-events-none');
        showToast('Auditoria de links concluída com sucesso!', 'success');
      });
    }
  }

  // ==========================================
  // 7. GESTÃO DA BASE DE ALUNOS
  // ==========================================
  async function fetchStudentsData() {
    try {
      const res = await fetch(`${API_BASE}/student.php?action=list_all`, {
        headers: {
          'Authorization': `Bearer ${state.token}`
        }
      });
      if (!res.ok) throw new Error('Falha ao carregar alunos');
      const data = await res.json();

      if (data && data.success && Array.isArray(data.students)) {
        state.students = data.students;
        state.filteredStudents = [...data.students];
        renderStudentsTable();
      }
    } catch (err) {
      console.warn('Erro ao obter alunos:', err);
      renderStudentsTable();
    }
  }

  function renderStudentsTable() {
    const tbody = document.getElementById('students-admin-tbody');
    if (!tbody) return;

    if (state.filteredStudents.length === 0) {
      tbody.innerHTML = '<tr><td colspan="8" class="py-12 text-center text-xs font-bold text-slate-400">Nenhum aluno registrado encontrado.</td></tr>';
      return;
    }

    tbody.innerHTML = state.filteredStudents.map(st => {
      const safeName = escapeHTML(st.name || 'Aluno');
      const initial = escapeHTML((st.name || 'A').charAt(0).toUpperCase());
      const color = /^#[0-9a-fA-F]{3,8}$/.test(st.avatar_color) ? st.avatar_color : '#002776';
      const createdDate = st.created_at ? new Date(st.created_at).toLocaleDateString('pt-BR') : 'Recente';
      const safeEmail = escapeHTML(st.email || '');
      const safePhone = escapeHTML(st.phone || '');
      const safeGoal = escapeHTML(st.goal || 'Geral');
      const safeProfile = escapeHTML(st.latest_career_profile || 'Não realizado');

      return `
        <tr class="hover:bg-slate-50 transition-colors border-b border-slate-100">
          <td class="py-3 px-4 flex items-center gap-2.5">
            <span class="w-7 h-7 rounded-lg text-white flex items-center justify-center text-xs font-black flex-shrink-0" style="background-color: ${color}">
              ${initial}
            </span>
            <span class="font-black text-slate-900">${safeName}</span>
          </td>
          <td class="py-3 px-4">
            <div class="font-bold text-slate-800">${safeEmail}</div>
            ${st.phone ? `<div class="text-[11px] font-semibold text-emerald-700 flex items-center gap-1 mt-0.5"><i data-lucide="phone" class="w-3 h-3 text-emerald-600"></i><span>${safePhone}</span></div>` : '<span class="text-[10px] text-slate-400">Sem telefone</span>'}
          </td>
          <td class="py-3 px-4">
            <span class="px-2 py-0.5 rounded-md text-[10px] font-black uppercase bg-blue-50 text-[#002776]">
              ${safeGoal}
            </span>
          </td>
          <td class="py-3 px-4 font-bold text-amber-700">
            ${safeProfile}
          </td>
          <td class="py-3 px-4 text-center font-black text-slate-800">${Number(st.enrolled_count) || 0}</td>
          <td class="py-3 px-4 text-center font-black text-[#009639]">${Number(st.completed_count) || 0}</td>
          <td class="py-3 px-4 text-center font-black text-[#002776]">${Number(st.completed_hours) || 0}h</td>
          <td class="py-3 px-4 text-slate-500 font-bold">${escapeHTML(createdDate)}</td>
        </tr>
      `;
    }).join('');

    if (window.lucide) window.lucide.createIcons();
  }

  function setupStudentHandlers() {
    const searchInput = document.getElementById('students-search-input');
    if (searchInput) {
      searchInput.addEventListener('input', () => {
        const val = searchInput.value.toLowerCase().trim();
        state.filteredStudents = state.students.filter(st => 
          st.name.toLowerCase().includes(val) || 
          st.email.toLowerCase().includes(val) ||
          (st.phone && st.phone.includes(val)) ||
          (st.goal && st.goal.toLowerCase().includes(val))
        );
        renderStudentsTable();
      });
    }

    // Exportar Alunos para CSV
    const exportBtn = document.getElementById('export-students-csv-btn');
    if (exportBtn) {
      exportBtn.addEventListener('click', () => {
        if (state.token) {
          downloadWithAuth(`${API_BASE}/admin_students.php?action=export_csv`, 'alunos_vocepodetudo.csv');
          return;
        }

        if (state.students.length === 0) {
          showToast('Nenhum aluno para exportar.', 'info');
          return;
        }

        const headers = ['ID', 'Nome', 'Email', 'Telefone', 'Objetivo', 'Ultimo_Perfil_Vocacional', 'Cursos_Inscritos', 'Cursos_Concluidos', 'Horas_Estudadas', 'Data_Cadastro'];
        const rows = state.students.map(st => [
          st.id,
          `"${(st.name || '').replace(/"/g, '""')}"`,
          `"${(st.email || '').replace(/"/g, '""')}"`,
          `"${(st.phone || '').replace(/"/g, '""')}"`,
          `"${(st.goal || '').replace(/"/g, '""')}"`,
          `"${(st.latest_career_profile || '').replace(/"/g, '""')}"`,
          st.enrolled_count || 0,
          st.completed_count || 0,
          st.completed_hours || 0,
          `"${st.created_at || ''}"`
        ]);

        const csvContent = '\uFEFF' + [headers.join(','), ...rows.map(r => r.join(','))].join('\r\n');
        const blob = new Blob([csvContent], { type: 'text/csv;charset=utf-8;' });
        const url = URL.createObjectURL(blob);
        const link = document.createElement('a');
        link.href = url;
        link.download = `alunos_vocepodetudo_${new Date().toISOString().slice(0, 10)}.csv`;
        document.body.appendChild(link);
        link.click();
        document.body.removeChild(link);
        URL.revokeObjectURL(url);
        showToast('Planilha de alunos exportada com sucesso!', 'success');
      });
    }
  }

  // ==========================================
  // 7.8. GESTÃO DO MURAL DE VAGAS
  // ==========================================
  async function fetchAdminJobsData() {
    try {
      const res = await fetch(`${API_BASE}/jobs.php?status=all&limit=100&t=${Date.now()}`);
      if (!res.ok) throw new Error('Falha ao obter vagas');
      const data = await res.json();
      if (data && data.success && Array.isArray(data.jobs)) {
        state.jobs = data.jobs;
        state.filteredJobs = [...data.jobs];
        const badge = document.getElementById('badge-total-jobs');
        if (badge) badge.textContent = data.jobs.length;
        renderAdminJobsTable();
      }
    } catch (err) {
      console.warn('Erro ao carregar vagas no admin:', err);
      renderAdminJobsTable();
    }
  }

  function extractJobIsoDate(raw) {
    const str = String(raw || '').trim();
    const match = str.match(/^(\d{4})-(\d{2})-(\d{2})/);
    if (!match) return '';
    const y = Number(match[1]);
    const m = Number(match[2]);
    const d = Number(match[3]);
    const dt = new Date(Date.UTC(y, m - 1, d));
    if (dt.getUTCFullYear() !== y || dt.getUTCMonth() + 1 !== m || dt.getUTCDate() !== d) return '';
    return `${match[1]}-${match[2]}-${match[3]}`;
  }

  function formatJobDateBr(raw) {
    const iso = extractJobIsoDate(raw);
    if (!iso) return '';
    const [y, m, d] = iso.split('-');
    return `${d}/${m}/${y}`;
  }

  function renderAdminJobsTable() {
    const tbody = document.getElementById('admin-jobs-tbody');
    if (!tbody) return;

    if (!state.filteredJobs || state.filteredJobs.length === 0) {
      tbody.innerHTML = '<tr><td colspan="8" class="py-12 text-center text-xs font-bold text-slate-400">Nenhuma oportunidade de trabalho cadastrada ou encontrada.</td></tr>';
      return;
    }

    const now = new Date();
    const todayIso = `${now.getFullYear()}-${String(now.getMonth() + 1).padStart(2, '0')}-${String(now.getDate()).padStart(2, '0')}`;

    tbody.innerHTML = state.filteredJobs.map(job => {
      const isActive = Number(job.is_active) === 1;
      const typeLabel = (job.type === 'estagio') ? 'Estágio' :
                        (job.type === 'jovem_aprendiz') ? 'Jovem Aprendiz' :
                        (job.type === 'junior') ? 'Júnior' :
                        (job.type === 'trainee') ? 'Trainee' : 'Outro';
      
      const typeClass = (job.type === 'estagio') ? 'bg-emerald-50 text-emerald-800 border-emerald-200' :
                        (job.type === 'jovem_aprendiz') ? 'bg-blue-50 text-[#002776] border-blue-200' :
                        (job.type === 'junior') ? 'bg-blue-50 text-blue-800 border-blue-200' :
                        'bg-amber-50 text-amber-800 border-amber-200';

      const modalityLabel = (job.modality === 'remoto') ? 'Remoto' : (job.modality === 'hibrido') ? 'Híbrido' : 'Presencial';
      const loc = job.city ? `${job.city} (${job.state})` : (job.state === 'BR' ? 'Brasil' : job.state);
      const salary = job.salary ? escapeHTML(job.salary) : 'A combinar';
      const createdBr = formatJobDateBr(job.created_at || job.date) || '—';
      const validIso = extractJobIsoDate(job.valid_until);
      const validBr = validIso ? formatJobDateBr(validIso) : '';
      const isExpired = Boolean(validIso && validIso < todayIso);
      const validityText = validBr || escapeHTML(job.deadline || 'Inscrições Abertas');

      return `
        <tr class="hover:bg-slate-50 transition-colors border-b border-slate-100">
          <td class="py-3 px-4">
            <div class="font-black text-slate-900 leading-snug">${escapeHTML(job.title)}</div>
            <a href="${escapeHTML(job.apply_url)}" target="_blank" rel="noopener noreferrer" class="text-[11px] text-blue-600 hover:underline flex items-center gap-1 mt-0.5">
              <span>Link de Inscrição</span>
              <i data-lucide="external-link" class="w-2.5 h-2.5"></i>
            </a>
          </td>
          <td class="py-3 px-4">
            <div class="font-bold text-slate-800">${escapeHTML(job.company)}</div>
            <div class="text-[11px] text-slate-500 font-semibold flex items-center gap-1 mt-0.5">
              <i data-lucide="map-pin" class="w-3 h-3 text-slate-400"></i>
              <span>${escapeHTML(loc)}</span>
            </div>
          </td>
          <td class="py-3 px-4">
            <span class="px-2 py-0.5 rounded-md text-[10px] font-black uppercase border ${typeClass}">
              ${typeLabel}
            </span>
            <div class="text-[11px] text-slate-600 font-medium mt-1">${modalityLabel}</div>
          </td>
          <td class="py-3 px-4 font-bold text-amber-900">${salary}</td>
          <td class="py-3 px-4 whitespace-nowrap">
            <div class="text-[11px] font-bold text-slate-700 tabular-nums">Incl.: ${createdBr}</div>
            <div class="text-[11px] font-semibold ${isExpired ? 'text-rose-700' : (validBr ? 'text-amber-800' : 'text-slate-500')} tabular-nums mt-0.5 flex items-center gap-1">
              <span>Val.: ${validityText}</span>
              ${isExpired ? '<span class="px-1.5 py-0.5 rounded bg-rose-100 text-rose-700 border border-rose-200 text-[9px] font-black uppercase">Expirada</span>' : ''}
            </div>
          </td>
          <td class="py-3 px-4 text-center font-black text-[#002776]">${Number(job.clicks_count) || 0}</td>
          <td class="py-3 px-4 text-center">
            ${isActive 
              ? `<span class="px-2 py-0.5 rounded-md text-[10px] font-black bg-emerald-100 text-emerald-800 border border-emerald-300">Ativa</span>`
              : `<span class="px-2 py-0.5 rounded-md text-[10px] font-black bg-slate-100 text-slate-600 border border-slate-300">Pausada</span>`
            }
          </td>
          <td class="py-3 px-4 text-right">
            <div class="flex items-center justify-end gap-1.5">
              <button 
                type="button" 
                class="edit-admin-job-btn p-1.5 rounded-xl bg-blue-50 hover:bg-blue-100 text-[#002776] border border-blue-200 cursor-pointer transition-all"
                data-id="${job.id}"
                title="Editar Vaga"
              >
                <i data-lucide="pencil" class="w-3.5 h-3.5"></i>
              </button>
              <button 
                type="button" 
                class="viewer-hide toggle-admin-job-btn p-1.5 rounded-xl ${isActive ? 'bg-amber-50 hover:bg-amber-100 text-amber-700 border-amber-200' : 'bg-emerald-50 hover:bg-emerald-100 text-emerald-700 border-emerald-200'} border cursor-pointer transition-all"
                data-id="${job.id}"
                data-active="${isActive ? '1' : '0'}"
                title="${isActive ? 'Pausar Vaga' : 'Ativar Vaga'}"
              >
                <i data-lucide="${isActive ? 'pause' : 'play'}" class="w-3.5 h-3.5"></i>
              </button>
              <button 
                type="button" 
                class="viewer-hide delete-admin-job-btn p-1.5 rounded-xl bg-rose-50 hover:bg-rose-100 text-rose-600 border border-rose-200 cursor-pointer transition-all"
                data-id="${job.id}"
                data-title="${escapeHTML(job.title)}"
                title="Excluir Vaga"
              >
                <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
              </button>
            </div>
          </td>
        </tr>
      `;
    }).join('');

    tbody.querySelectorAll('.edit-admin-job-btn').forEach(btn => {
      btn.addEventListener('click', (e) => {
        const id = Number(e.currentTarget.dataset.id);
        const job = state.jobs.find(j => Number(j.id) === id);
        if (job) openAdminJobModal(job);
      });
    });

    tbody.querySelectorAll('.toggle-admin-job-btn').forEach(btn => {
      btn.addEventListener('click', async (e) => {
        if (state.userRole === 'viewer') {
          showToast('Visualizadores não possuem permissão para alterar o status de vagas.', 'error');
          return;
        }
        const id = Number(e.currentTarget.dataset.id);
        const currentActive = e.currentTarget.dataset.active === '1';
        const newActive = currentActive ? 0 : 1;

        try {
          const res = await fetch(`${API_BASE}/jobs.php?action=toggle`, {
            method: 'POST',
            headers: {
              'Content-Type': 'application/json',
              'Authorization': `Bearer ${state.token}`
            },
            body: JSON.stringify({ id, is_active: newActive })
          });
          const data = await res.json();
          if (res.ok && data.success) {
            showToast(`Vaga ${newActive ? 'ativada' : 'pausada'} com sucesso!`, 'success');
            fetchAdminJobsData();
          } else {
            showToast(data.error || 'Erro ao alterar status da vaga.', 'error');
          }
        } catch (err) {
          showToast('Erro de conexão ao alterar status.', 'error');
        }
      });
    });

    tbody.querySelectorAll('.delete-admin-job-btn').forEach(btn => {
      btn.addEventListener('click', async (e) => {
        if (state.userRole === 'viewer') {
          showToast('Visualizadores não possuem permissão para excluir vagas.', 'error');
          return;
        }
        const id = Number(e.currentTarget.dataset.id);
        const title = e.currentTarget.dataset.title || 'esta vaga';
        if (!(await vptConfirm(`Tem certeza de que deseja excluir a oportunidade "${title}"?`, 'Excluir vaga', 'danger'))) return;

        try {
          const res = await fetch(`${API_BASE}/jobs.php?action=delete`, {
            method: 'POST',
            headers: {
              'Content-Type': 'application/json',
              'Authorization': `Bearer ${state.token}`
            },
            body: JSON.stringify({ id })
          });
          const data = await res.json();
          if (res.ok && data.success) {
            showToast('Oportunidade excluída com sucesso.', 'info');
            fetchAdminJobsData();
          } else {
            showToast(data.error || 'Erro ao excluir vaga.', 'error');
          }
        } catch (err) {
          showToast('Erro de conexão ao excluir vaga.', 'error');
        }
      });
    });

    if (window.lucide) window.lucide.createIcons();
  }

  function openAdminJobModal(job = null) {
    const modal = document.getElementById('admin-job-modal');
    const form = document.getElementById('admin-job-form');
    const titleEl = document.getElementById('admin-job-modal-title');
    const msgBox = document.getElementById('admin-job-form-msg');
    if (!modal || !form) return;

    form.reset();
    if (msgBox) msgBox.classList.add('hidden');

    if (job) {
      if (titleEl) titleEl.textContent = 'Editar Oportunidade';
      document.getElementById('admin-job-id').value = job.id;
      document.getElementById('admin-job-title').value = job.title || '';
      document.getElementById('admin-job-company').value = job.company || '';
      document.getElementById('admin-job-type').value = job.type || 'estagio';
      document.getElementById('admin-job-modality').value = job.modality || 'remoto';
      document.getElementById('admin-job-state').value = job.state || 'BR';
      document.getElementById('admin-job-salary').value = job.salary || '';
      document.getElementById('admin-job-source').value = job.source_name || 'Oficial';
      document.getElementById('admin-job-apply-url').value = job.apply_url || '';
      document.getElementById('admin-job-created-at').value = extractJobIsoDate(job.created_at || job.date);
      document.getElementById('admin-job-valid-until').value = extractJobIsoDate(job.valid_until);
      document.getElementById('admin-job-deadline').value = job.deadline || '';
      document.getElementById('admin-job-description').value = job.description || '';
      document.getElementById('admin-job-requirements').value = job.requirements || '';
      document.getElementById('admin-job-benefits').value = job.benefits || '';
      document.getElementById('admin-job-active').checked = Number(job.is_active) === 1;
    } else {
      const now = new Date();
      const todayIso = `${now.getFullYear()}-${String(now.getMonth() + 1).padStart(2, '0')}-${String(now.getDate()).padStart(2, '0')}`;
      if (titleEl) titleEl.textContent = 'Nova Oportunidade de Trabalho';
      document.getElementById('admin-job-id').value = '';
      document.getElementById('admin-job-state').value = 'BR';
      document.getElementById('admin-job-source').value = 'Oficial';
      document.getElementById('admin-job-created-at').value = todayIso;
      document.getElementById('admin-job-valid-until').value = '';
      document.getElementById('admin-job-deadline').value = 'Inscrições Abertas';
      document.getElementById('admin-job-active').checked = true;
    }

    modal.classList.remove('hidden');
    if (window.lucide) window.lucide.createIcons();
  }

  function setupJobsAdminHandlers() {
    const btnCreate = document.getElementById('btn-create-admin-job');
    const btnRefresh = document.getElementById('btn-refresh-admin-jobs');
    const btnSync = document.getElementById('btn-sync-admin-jobs');
    const btnSyncText = document.getElementById('btn-sync-admin-jobs-text');
    const modal = document.getElementById('admin-job-modal');
    const closeBtn = document.getElementById('close-admin-job-modal-btn');
    const cancelBtn = document.getElementById('btn-cancel-admin-job');
    const form = document.getElementById('admin-job-form');
    const msgBox = document.getElementById('admin-job-form-msg');

    const searchInput = document.getElementById('admin-jobs-search-input');
    const filterType = document.getElementById('admin-jobs-filter-type');
    const filterStatus = document.getElementById('admin-jobs-filter-status');

    function closeJobModal() {
      if (modal) modal.classList.add('hidden');
    }

    if (btnCreate) btnCreate.addEventListener('click', () => openAdminJobModal(null));
    if (btnRefresh) btnRefresh.addEventListener('click', () => fetchAdminJobsData());
    if (closeBtn) closeBtn.addEventListener('click', closeJobModal);
    if (cancelBtn) cancelBtn.addEventListener('click', closeJobModal);
    if (modal) {
      modal.addEventListener('click', (e) => {
        if (e.target === modal) closeJobModal();
      });
    }

    // Robô de busca automática de vagas
    if (btnSync) {
      btnSync.addEventListener('click', async () => {
        if (state.userRole === 'viewer') {
          showToast('Visualizadores possuem apenas permissão de leitura.', 'error');
          return;
        }

        btnSync.disabled = true;
        btnSync.classList.add('opacity-75');
        const iconEl = btnSync.querySelector('i, svg');
        if (iconEl) iconEl.outerHTML = '<i data-lucide="loader-2" class="w-4 h-4 animate-spin"></i>';
        if (btnSyncText) btnSyncText.textContent = 'Buscando vagas na web...';
        if (window.lucide && window.lucide.createIcons) window.lucide.createIcons();

        try {
          const res = await fetch('api/jobs_sync.php', {
            method: 'POST',
            headers: {
              'Content-Type': 'application/json',
              'Authorization': `Bearer ${state.token}`
            }
          });
          const json = await res.json();
          if (!res.ok || !json.success) {
            throw new Error(json.error || 'Erro na sincronização de vagas.');
          }

          showToast(json.message || 'Sincronização concluída!', 'success');
          await fetchAdminJobsData();
        } catch (err) {
          console.error('[JobsSync] Erro:', err);
          showToast(err.message || 'Falha ao buscar vagas.', 'error');
        } finally {
          btnSync.disabled = false;
          btnSync.classList.remove('opacity-75');
          const currentIcon = btnSync.querySelector('i, svg');
          if (currentIcon) currentIcon.outerHTML = '<i data-lucide="sparkles" class="w-4 h-4"></i>';
          if (btnSyncText) btnSyncText.textContent = 'Buscar Vagas Automaticamente';
          if (window.lucide && window.lucide.createIcons) window.lucide.createIcons();
        }
      });
    }

    function filterAdminJobs() {
      const q = (searchInput?.value || '').toLowerCase().trim();
      const t = filterType?.value || 'all';
      const s = filterStatus?.value || 'all';

      state.filteredJobs = state.jobs.filter(j => {
        if (t !== 'all' && j.type !== t) return false;
        if (s === 'active' && Number(j.is_active) !== 1) return false;
        if (s === 'paused' && Number(j.is_active) === 1) return false;
        if (q) {
          const hay = `${j.title} ${j.company} ${j.description} ${j.requirements}`.toLowerCase();
          if (!hay.includes(q)) return false;
        }
        return true;
      });
      renderAdminJobsTable();
    }

    if (searchInput) searchInput.addEventListener('input', filterAdminJobs);
    if (filterType) filterType.addEventListener('change', filterAdminJobs);
    if (filterStatus) filterStatus.addEventListener('change', filterAdminJobs);

    // Form Submission
    if (form) {
      form.addEventListener('submit', async (e) => {
        e.preventDefault();

        if (state.userRole === 'viewer') {
          showToast('Visualizadores possuem apenas permissão de leitura.', 'error');
          return;
        }

        const id = document.getElementById('admin-job-id')?.value;
        const payload = {
          id: id ? Number(id) : 0,
          title: document.getElementById('admin-job-title')?.value.trim(),
          company: document.getElementById('admin-job-company')?.value.trim(),
          type: document.getElementById('admin-job-type')?.value,
          modality: document.getElementById('admin-job-modality')?.value,
          state: document.getElementById('admin-job-state')?.value.trim() || 'BR',
          salary: document.getElementById('admin-job-salary')?.value.trim(),
          source_name: document.getElementById('admin-job-source')?.value.trim() || 'Oficial',
          apply_url: document.getElementById('admin-job-apply-url')?.value.trim(),
          created_at: document.getElementById('admin-job-created-at')?.value.trim() || '',
          valid_until: document.getElementById('admin-job-valid-until')?.value.trim() || '',
          deadline: document.getElementById('admin-job-deadline')?.value.trim() || '',
          description: document.getElementById('admin-job-description')?.value.trim(),
          requirements: document.getElementById('admin-job-requirements')?.value.trim(),
          benefits: document.getElementById('admin-job-benefits')?.value.trim(),
          is_active: document.getElementById('admin-job-active')?.checked ? 1 : 0
        };

        const submitBtn = document.getElementById('btn-save-admin-job');
        const origText = submitBtn ? submitBtn.innerHTML : '';
        if (submitBtn) {
          submitBtn.disabled = true;
          submitBtn.innerHTML = `<i data-lucide="loader" class="w-3.5 h-3.5 animate-spin"></i><span>Salvando...</span>`;
          if (window.lucide) window.lucide.createIcons();
        }

        try {
          const res = await fetch(`${API_BASE}/jobs.php?action=save`, {
            method: 'POST',
            headers: {
              'Content-Type': 'application/json',
              'Authorization': `Bearer ${state.token}`
            },
            body: JSON.stringify(payload)
          });
          const data = await res.json();
          if (res.ok && data.success) {
            showToast(data.message || 'Oportunidade salva com sucesso!', 'success');
            closeJobModal();
            fetchAdminJobsData();
          } else {
            if (msgBox) {
              msgBox.textContent = data.error || 'Erro ao salvar oportunidade.';
              msgBox.className = 'text-xs font-bold p-3 rounded-xl bg-rose-50 border border-rose-200 text-rose-700 block';
            }
          }
        } catch (err) {
          if (msgBox) {
            msgBox.textContent = 'Erro de comunicação com o servidor de vagas.';
            msgBox.className = 'text-xs font-bold p-3 rounded-xl bg-rose-50 border border-rose-200 text-rose-700 block';
          }
        } finally {
          if (submitBtn) {
            submitBtn.disabled = false;
            submitBtn.innerHTML = origText;
            if (window.lucide) window.lucide.createIcons();
          }
        }
      });
    }
  }

  function fetchAdminBlogData(...args) { return window.VPTAdmin?.fetchAdminBlogData?.(...args); }
  function setupBlogAdminHandlers(...args) { return window.VPTAdmin?.setupBlogAdminHandlers?.(...args); }
  // ==========================================
  // 8. SEGURANÇA & ALTERAÇÃO DE SENHA
  // ==========================================
  function setupSecurityHandlers() {
    const pwForm = document.getElementById('system-change-pw-form');
    const pwMsg = document.getElementById('sys-pw-msg');
    const resetLockoutBtn = document.getElementById('reset-security-attempts-btn');

    if (pwForm) {
      pwForm.addEventListener('submit', async (e) => {
        e.preventDefault();

        const curPass = document.getElementById('sys-current-pw')?.value.trim();
        const newPass = document.getElementById('sys-new-pw')?.value.trim();
        const confirmPass = document.getElementById('sys-confirm-pw')?.value.trim();

        if (newPass !== confirmPass) {
          if (pwMsg) {
            pwMsg.textContent = 'A nova senha e a confirmação não conferem.';
            pwMsg.className = 'text-xs font-bold p-3 rounded-xl bg-rose-50 border border-rose-200 text-rose-700 block';
          }
          return;
        }

        if (newPass.length < 6) {
          if (pwMsg) {
            pwMsg.textContent = 'A nova senha deve possuir pelo menos 6 caracteres.';
            pwMsg.className = 'text-xs font-bold p-3 rounded-xl bg-rose-50 border border-rose-200 text-rose-700 block';
          }
          return;
        }

        let updated = false;

        // 1. Enviar alteração para o servidor MySQL
        try {
          const res = await fetch(`${API_BASE}/auth.php?action=change_password`, {
            method: 'POST',
            headers: {
              'Content-Type': 'application/json',
              'Authorization': `Bearer ${state.token}`
            },
            body: JSON.stringify({
              current_password: curPass,
              new_password: newPass
            })
          });
          const data = await res.json();
          if (res.ok && data.success) {
            updated = true;
          } else {
            if (pwMsg) {
              pwMsg.textContent = data.message || 'A senha atual informada está incorreta.';
              pwMsg.className = 'text-xs font-bold p-3 rounded-xl bg-rose-50 border border-rose-200 text-rose-700 block';
            }
          }
        } catch (err) {
          if (pwMsg) {
            pwMsg.textContent = 'Erro ao comunicar com o servidor de alteração de senha.';
            pwMsg.className = 'text-xs font-bold p-3 rounded-xl bg-rose-50 border border-rose-200 text-rose-700 block';
          }
        }

        if (updated) {
          pwForm.reset();
          if (pwMsg) {
            pwMsg.textContent = 'Senha administrativa alterada com sucesso no banco de dados!';
            pwMsg.className = 'text-xs font-bold p-3 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 block';
          }
          showToast('Senha administrativa alterada com sucesso!', 'success');
        }
      });
    }

    if (resetLockoutBtn) {
      resetLockoutBtn.addEventListener('click', () => {
        clearFailedAttempts();
        updateLockoutUI();
        showToast('Histórico de bloqueios e tentativas zerado.', 'info');
      });
    }

    // ==========================================
    // GERENCIAMENTO DE AUTENTICAÇÃO 2FA (TOTP)
    // ==========================================
    const statusBadge = document.getElementById('2fa-status-badge');
    const disabledView = document.getElementById('2fa-disabled-view');
    const enabledView = document.getElementById('2fa-enabled-view');
    const setupBox = document.getElementById('2fa-setup-box');
    const btnStart2fa = document.getElementById('btn-start-2fa');
    const btnConfirm2fa = document.getElementById('btn-confirm-2fa');
    const btnToggleDisable = document.getElementById('btn-toggle-disable-2fa-form');
    const disableBox = document.getElementById('2fa-disable-form-box');
    const btnConfirmDisable = document.getElementById('btn-confirm-disable-2fa');
    const copySecretBtn = document.getElementById('btn-copy-2fa-secret');

    async function load2faStatus() {
      if (!state.token) return;
      try {
        const res = await fetch(`${API_BASE}/auth.php?action=get_2fa_status`, {
          headers: { 'Authorization': `Bearer ${state.token}` }
        });
        const data = await res.json();
        if (data.success) {
          if (data.enabled) {
            if (statusBadge) {
              statusBadge.textContent = 'Ativado (Protegido)';
              statusBadge.className = 'px-3 py-1 rounded-full text-xs font-black bg-emerald-100 text-[#00702a] border border-emerald-300';
            }
            if (enabledView) enabledView.classList.remove('hidden');
            if (disabledView) disabledView.classList.add('hidden');
            if (setupBox) setupBox.classList.add('hidden');
          } else {
            if (statusBadge) {
              statusBadge.textContent = 'Desativado';
              statusBadge.className = 'px-3 py-1 rounded-full text-xs font-black bg-amber-100 text-amber-900 border border-amber-300';
            }
            if (disabledView) disabledView.classList.remove('hidden');
            if (enabledView) enabledView.classList.add('hidden');
            if (disableBox) disableBox.classList.add('hidden');
          }
          if (window.lucide) window.lucide.createIcons();
        }
      } catch (e) {
        console.error('Erro ao verificar status 2FA:', e);
      }
    }

    if (btnStart2fa) {
      btnStart2fa.addEventListener('click', async () => {
        try {
          btnStart2fa.disabled = true;
          btnStart2fa.textContent = 'Gerando chaves...';
          const res = await fetch(`${API_BASE}/auth.php?action=setup_2fa`, {
            headers: { 'Authorization': `Bearer ${state.token}` }
          });
          const data = await res.json();
          btnStart2fa.disabled = false;
          btnStart2fa.innerHTML = `<i data-lucide="smartphone" class="w-4 h-4"></i><span>Configurar 2FA Agora</span>`;

          if (data.success && data.secret) {
            const secretEl = document.getElementById('2fa-secret-text');
            const qrImg = document.getElementById('2fa-qr-image');
            if (secretEl) secretEl.textContent = data.secret;
            if (qrImg) {
              qrImg.src = `https://api.qrserver.com/v1/create-qr-code/?data=${encodeURIComponent(data.otpauth_url)}&size=200x200&margin=4`;
            }
            if (setupBox) setupBox.classList.remove('hidden');
            if (window.lucide) window.lucide.createIcons();
            document.getElementById('2fa-confirm-code-input')?.focus();
          } else {
            showToast(data.message || 'Erro ao gerar chaves 2FA.', 'error');
          }
        } catch (err) {
          btnStart2fa.disabled = false;
          btnStart2fa.innerHTML = `<i data-lucide="smartphone" class="w-4 h-4"></i><span>Configurar 2FA Agora</span>`;
          showToast('Erro de comunicação ao iniciar setup 2FA.', 'error');
        }
      });
    }

    if (copySecretBtn) {
      copySecretBtn.addEventListener('click', () => {
        const secret = document.getElementById('2fa-secret-text')?.textContent.trim();
        if (secret) {
          navigator.clipboard.writeText(secret).then(() => {
            showToast('Chave secreta copiada com sucesso!', 'success');
          }).catch(() => {
            vptAlert('Chave: ' + secret, 'Chave Secreta 2FA');
          });
        }
      });
    }

    if (btnConfirm2fa) {
      btnConfirm2fa.addEventListener('click', async () => {
        const code = document.getElementById('2fa-confirm-code-input')?.value.trim();
        const secret = document.getElementById('2fa-secret-text')?.textContent.trim();
        const msg = document.getElementById('2fa-confirm-msg');

        if (!code || code.length !== 6) {
          if (msg) {
            msg.textContent = 'Digite o código de 6 dígitos gerado no aplicativo.';
            msg.className = 'text-xs font-bold p-3 rounded-xl bg-rose-50 border border-rose-200 text-rose-700 block';
          }
          return;
        }

        try {
          btnConfirm2fa.disabled = true;
          btnConfirm2fa.textContent = 'Validando...';
          const res = await fetch(`${API_BASE}/auth.php?action=enable_2fa`, {
            method: 'POST',
            headers: {
              'Content-Type': 'application/json',
              'Authorization': `Bearer ${state.token}`
            },
            body: JSON.stringify({ secret, code })
          });
          const data = await res.json();
          btnConfirm2fa.disabled = false;
          btnConfirm2fa.innerHTML = `<i data-lucide="check-circle" class="w-4 h-4"></i><span>Confirmar e Ativar 2FA</span>`;

          if (res.ok && data.success) {
            showToast('Autenticação em duas etapas (2FA) ativada com sucesso!', 'success');
            load2faStatus();
          } else {
            if (msg) {
              msg.textContent = data.message || 'Código 2FA inválido. Verifique o relógio do seu celular.';
              msg.className = 'text-xs font-bold p-3 rounded-xl bg-rose-50 border border-rose-200 text-rose-700 block';
            }
          }
        } catch (err) {
          btnConfirm2fa.disabled = false;
          btnConfirm2fa.innerHTML = `<i data-lucide="check-circle" class="w-4 h-4"></i><span>Confirmar e Ativar 2FA</span>`;
          if (msg) {
            msg.textContent = 'Erro ao confirmar ativação do 2FA.';
            msg.className = 'text-xs font-bold p-3 rounded-xl bg-rose-50 border border-rose-200 text-rose-700 block';
          }
        }
      });
    }

    if (btnToggleDisable) {
      btnToggleDisable.addEventListener('click', () => {
        if (disableBox) disableBox.classList.toggle('hidden');
      });
    }

    if (btnConfirmDisable) {
      btnConfirmDisable.addEventListener('click', async () => {
        const pw = document.getElementById('2fa-disable-password-input')?.value.trim();
        const msg = document.getElementById('2fa-disable-msg');
        if (!pw) {
          if (msg) {
            msg.textContent = 'Informe sua senha de administrador para desativar.';
            msg.className = 'text-xs font-bold p-3 rounded-xl bg-rose-50 border border-rose-200 text-rose-700 block';
          }
          return;
        }

        try {
          const res = await fetch(`${API_BASE}/auth.php?action=disable_2fa`, {
            method: 'POST',
            headers: {
              'Content-Type': 'application/json',
              'Authorization': `Bearer ${state.token}`
            },
            body: JSON.stringify({ password: pw })
          });
          const data = await res.json();
          if (res.ok && data.success) {
            showToast('Autenticação em duas etapas desativada.', 'info');
            document.getElementById('2fa-disable-password-input').value = '';
            load2faStatus();
          } else {
            if (msg) {
              msg.textContent = data.message || 'Senha incorreta.';
              msg.className = 'text-xs font-bold p-3 rounded-xl bg-rose-50 border border-rose-200 text-rose-700 block';
            }
          }
        } catch (err) {
          if (msg) {
            msg.textContent = 'Erro ao processar desativação do 2FA.';
            msg.className = 'text-xs font-bold p-3 rounded-xl bg-rose-50 border border-rose-200 text-rose-700 block';
          }
        }
      });
    }

    // Carregar status do 2FA ao entrar na aba
    document.getElementById('tab-btn-system')?.addEventListener('click', () => {
      load2faStatus();
    });

    // Botão de atalho do topo para Meu Perfil
    const topMyProfileBtn = document.getElementById('panel-my-profile-btn');
    if (topMyProfileBtn) {
      topMyProfileBtn.addEventListener('click', () => {
        if (typeof window.openMyProfileModal === 'function') {
          window.openMyProfileModal();
        }
      });
    }

    // Botão de atalho do topo para trocar senha
    const topChangePwBtn = document.getElementById('panel-change-pw-btn');
    if (topChangePwBtn) {
      topChangePwBtn.addEventListener('click', () => {
        document.getElementById('tab-btn-system')?.click();
      });
    }

    // Botão de impressão do Mídia Kit
    const printBtn = document.getElementById('print-mediakit-btn');
    if (printBtn) {
      printBtn.addEventListener('click', () => {
        window.print();
      });
    }

    // Botão de atualizar métricas na Home
    const refreshBtn = document.getElementById('refresh-overview-btn');
    if (refreshBtn) {
      refreshBtn.addEventListener('click', () => {
        fetchAnalyticsData();
        showToast('Métricas atualizadas em tempo real.', 'info');
      });
    }
  }

  // ==========================================
  // 8.5. COMUNICADOS GLOBAIS & AVISO DO TOPO DO PORTAL
  // ==========================================
  let currentAnnouncementState = {
    active: false,
    message: '',
    type: 'warning',
    link: '',
    linkText: ''
  };

  function updateAnnouncementLivePreview() {
    const previewEl = document.getElementById('announcement-live-preview');
    const msgEl = document.getElementById('announcement-preview-message');
    const linkEl = document.getElementById('announcement-preview-link');
    const linkTextEl = document.getElementById('announcement-preview-link-text');
    const msgInput = document.getElementById('announcement-message-input');
    const typeSelect = document.getElementById('announcement-type-select');
    const linkInput = document.getElementById('announcement-link-input');
    const linkTextInput = document.getElementById('announcement-linktext-input');
    const toggle = document.getElementById('announcement-active-toggle');
    const toggleDesc = document.getElementById('announcement-toggle-desc');
    const charCounter = document.getElementById('announcement-char-counter');

    const msg = msgInput ? msgInput.value.trim() : '';
    const type = typeSelect ? typeSelect.value : 'warning';
    const link = linkInput ? linkInput.value.trim() : '';
    const linkText = linkTextInput ? linkTextInput.value.trim() : '';
    const isActive = toggle ? toggle.checked : false;

    // Contador de caracteres
    if (charCounter) {
      charCounter.textContent = `${msg.length} caracteres`;
    }

    // Descrição do toggle
    if (toggleDesc) {
      toggleDesc.textContent = isActive 
        ? 'O aviso está ATIVO e visível para todos os visitantes do site.' 
        : 'O aviso está DESATIVADO. O topo do portal permanece limpo sem faixas.';
      toggleDesc.className = isActive 
        ? 'text-emerald-700 font-bold text-xs' 
        : 'text-slate-500 font-semibold text-xs';
    }

    if (!previewEl || !msgEl) return;

    const trackEl = previewEl.querySelector('.announcement-marquee-track');
    if (trackEl) {
      const fullLen = (msg.length + linkText.length);
      const dur = Math.max(14, Math.min(32, Math.round(fullLen * 0.16)));
      trackEl.style.animationDuration = `${dur}s`;
    }

    // Mensagem
    msgEl.textContent = msg || 'Bem-vindo ao portal oficial Você Pode Tudo!';

    // Tipo / Estilo visual
    const basePreviewClass = 'px-3 py-2 text-xs font-black border-b-2 shadow-xs flex items-center justify-between gap-3 transition-all ';
    if (type === 'danger') {
      previewEl.className = basePreviewClass + 'bg-gradient-to-r from-rose-600 via-rose-500 to-rose-600 text-white border-rose-700';
      if (linkEl) linkEl.className = 'underline text-white hover:text-amber-200 font-extrabold flex-shrink-0 flex items-center gap-0.5';
    } else if (type === 'info') {
      previewEl.className = basePreviewClass + 'bg-gradient-to-r from-blue-600 via-sky-500 to-blue-600 text-white border-blue-700';
      if (linkEl) linkEl.className = 'underline text-white hover:text-amber-200 font-extrabold flex-shrink-0 flex items-center gap-0.5';
    } else {
      previewEl.className = basePreviewClass + 'bg-gradient-to-r from-amber-500 via-[#ffcc29] to-amber-500 text-slate-950 border-amber-600';
      if (linkEl) linkEl.className = 'underline text-slate-950 hover:text-blue-900 font-extrabold flex-shrink-0 flex items-center gap-0.5';
    }

    // Link opcional
    if (linkEl && linkTextEl) {
      if (link && link !== '#') {
        linkEl.classList.remove('hidden');
        linkTextEl.textContent = linkText || 'Ver Cursos';
      } else {
        linkEl.classList.add('hidden');
      }
    }

    // Opacidade indicando status se desativado no preview
    if (!isActive) {
      previewEl.style.opacity = '0.5';
      previewEl.title = 'Aviso atualmente desativado (não exibido no portal)';
    } else {
      previewEl.style.opacity = '1';
      previewEl.title = 'Aviso atualmente no ar';
    }

    if (window.lucide) window.lucide.createIcons({ root: previewEl });
  }

  function updateAnnouncementStatusBadges(active, message) {
    // 1. Badge do menu de navegação
    const navBadge = document.getElementById('badge-announcement-status');
    if (navBadge) {
      if (active) {
        navBadge.textContent = '🟢 No Ar';
        navBadge.className = 'px-1.5 py-0.2 rounded-full text-[10px] font-black bg-emerald-100 text-emerald-800 pointer-events-none';
      } else {
        navBadge.textContent = '⚪ Oculto';
        navBadge.className = 'px-1.5 py-0.2 rounded-full text-[10px] font-black bg-slate-200 text-slate-600 pointer-events-none';
      }
    }

    // 2. Badge do cabeçalho da seção
    const headerBadge = document.getElementById('announcement-header-status-badge');
    const headerText = document.getElementById('announcement-header-status-text');
    if (headerBadge) {
      if (active) {
        headerBadge.className = 'px-3 py-1.5 rounded-xl bg-emerald-50 text-emerald-800 text-xs font-black border border-emerald-300 flex items-center gap-1.5 shadow-xs';
        if (headerText) headerText.textContent = '🟢 Aviso Ativo no Topo do Site';
      } else {
        headerBadge.className = 'px-3 py-1.5 rounded-xl bg-slate-100 text-slate-600 text-xs font-black border border-slate-200 flex items-center gap-1.5';
        if (headerText) headerText.textContent = '⚪ Aviso Oculto / Desativado';
      }
    }

    // 3. Card compacto de acesso rápido na Visão Geral
    const overviewBadge = document.getElementById('overview-announcement-badge');
    const overviewPreview = document.getElementById('overview-announcement-preview');
    const overviewToggleText = document.getElementById('overview-quick-toggle-text');
    const overviewCard = document.getElementById('overview-announcement-card');

    if (overviewBadge) {
      if (active) {
        overviewBadge.textContent = '🟢 No Ar';
        overviewBadge.className = 'px-2 py-0.5 rounded-full text-[10px] font-black bg-emerald-100 text-emerald-800';
      } else {
        overviewBadge.textContent = '⚪ Oculto';
        overviewBadge.className = 'px-2 py-0.5 rounded-full text-[10px] font-black bg-slate-200 text-slate-600';
      }
    }

    if (overviewPreview) {
      overviewPreview.textContent = active 
        ? (message || 'Aviso ativo sem mensagem') 
        : 'O aviso está desativado no momento. Nenhum banner é exibido no topo do portal.';
      overviewPreview.className = active 
        ? 'text-xs font-bold text-slate-800 truncate max-w-xl' 
        : 'text-xs font-medium text-slate-400 italic truncate max-w-xl';
    }

    if (overviewToggleText) {
      overviewToggleText.textContent = active ? 'Desativar Aviso' : 'Ativar Aviso';
    }

    if (overviewCard) {
      if (active) {
        overviewCard.className = 'bg-gradient-to-r from-amber-50 via-white to-amber-50 border-2 border-amber-300 rounded-2xl p-4 shadow-sm flex flex-col md:flex-row items-start md:items-center justify-between gap-4';
      } else {
        overviewCard.className = 'bg-white border-2 border-slate-200 rounded-2xl p-4 shadow-sm flex flex-col md:flex-row items-start md:items-center justify-between gap-4 opacity-90';
      }
    }
  }

  async function loadAnnouncementData() {
    try {
      const res = await fetch(`${API_BASE}/announcement.php?t=${Date.now()}`);
      if (!res.ok) return;
      const data = await res.json();
      if (data && data.success && data.announcement) {
        const ann = data.announcement;
        currentAnnouncementState = ann;

        const toggle = document.getElementById('announcement-active-toggle');
        const msg = document.getElementById('announcement-message-input');
        const type = document.getElementById('announcement-type-select');
        const link = document.getElementById('announcement-link-input');
        const linkText = document.getElementById('announcement-linktext-input');

        if (toggle) toggle.checked = !!ann.active;
        if (msg) msg.value = ann.message || '';
        if (type) type.value = ann.type || 'warning';
        if (link) link.value = ann.link || '';
        if (linkText) linkText.value = ann.linkText || '';

        updateAnnouncementStatusBadges(!!ann.active, ann.message);
        updateAnnouncementLivePreview();
      }
    } catch (err) {
      console.warn('Erro ao obter comunicado global:', err);
    }
  }

  function setupAnnouncementAdmin() {
    loadAnnouncementData();

    const form = document.getElementById('announcement-admin-form');
    const msgBox = document.getElementById('announcement-admin-msg');
    const toggle = document.getElementById('announcement-active-toggle');
    const msgInput = document.getElementById('announcement-message-input');
    const typeSelect = document.getElementById('announcement-type-select');
    const linkInput = document.getElementById('announcement-link-input');
    const linkTextInput = document.getElementById('announcement-linktext-input');
    const quickDisableBtn = document.getElementById('announcement-quick-disable-btn');
    const overviewToggleBtn = document.getElementById('overview-quick-toggle-announcement-btn');

    // Eventos em tempo real para o Live Preview
    if (msgInput) {
      msgInput.addEventListener('input', updateAnnouncementLivePreview);
    }
    if (typeSelect) {
      typeSelect.addEventListener('change', updateAnnouncementLivePreview);
    }
    if (linkInput) {
      linkInput.addEventListener('input', updateAnnouncementLivePreview);
    }
    if (linkTextInput) {
      linkTextInput.addEventListener('input', updateAnnouncementLivePreview);
    }
    if (toggle) {
      toggle.addEventListener('change', updateAnnouncementLivePreview);
    }

    // Botões de modelos rápidos (presets)
    document.querySelectorAll('.announcement-preset-btn').forEach(btn => {
      btn.addEventListener('click', () => {
        const pMsg = btn.getAttribute('data-msg') || '';
        const pType = btn.getAttribute('data-type') || 'warning';
        const pLink = btn.getAttribute('data-link') || '';
        const pLinkText = btn.getAttribute('data-linktext') || '';

        if (msgInput) msgInput.value = pMsg;
        if (typeSelect) typeSelect.value = pType;
        if (linkInput) linkInput.value = pLink;
        if (linkTextInput) linkTextInput.value = pLinkText;
        if (toggle && pMsg) toggle.checked = true;

        updateAnnouncementLivePreview();
        showToast('Modelo aplicado! Clique em salvar para publicar.', 'info');
      });
    });

    // Função de envio / salvamento
    async function saveAnnouncementSettings(customActive = null) {
      if (state.userRole === 'viewer') {
        showToast('Seu perfil de Visualizador possui permissão apenas de leitura. A edição de avisos é exclusiva de Administradores.', 'error');
        return false;
      }

      const active = customActive !== null 
        ? customActive 
        : (document.getElementById('announcement-active-toggle')?.checked || false);
      const message = document.getElementById('announcement-message-input')?.value.trim() || '';
      const type = document.getElementById('announcement-type-select')?.value || 'warning';
      const link = document.getElementById('announcement-link-input')?.value.trim() || '';
      const linkText = document.getElementById('announcement-linktext-input')?.value.trim() || '';

      const submitBtn = form?.querySelector('button[type="submit"]');
      const originalBtnHTML = submitBtn ? submitBtn.innerHTML : '';
      if (submitBtn) {
        submitBtn.disabled = true;
        submitBtn.innerHTML = `<i data-lucide="loader" class="w-4 h-4 animate-spin"></i><span>Salvando...</span>`;
        if (window.lucide) window.lucide.createIcons();
      }

      try {
        const res = await fetch(`${API_BASE}/announcement.php`, {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json',
            'Authorization': `Bearer ${state.token}`
          },
          body: JSON.stringify({ active, message, type, link, linkText })
        });

        const data = await res.json();
        if (res.ok && data.success) {
          currentAnnouncementState = data.announcement || { active, message, type, link, linkText };
          if (toggle) toggle.checked = !!active;

          updateAnnouncementStatusBadges(!!active, message);
          updateAnnouncementLivePreview();

          if (msgBox) {
            msgBox.textContent = active 
              ? 'Aviso publicado e ativo no topo do portal com sucesso!' 
              : 'Aviso desativado com sucesso! Nenhuma faixa está visível no topo.';
            msgBox.className = 'text-xs font-bold p-3 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 block';
            setTimeout(() => { msgBox.classList.add('hidden'); }, 5000);
          }

          showToast(active ? 'Aviso atualizado e no ar!' : 'Aviso desativado com sucesso!', 'success');
          return true;
        } else {
          if (msgBox) {
            msgBox.textContent = data.error || 'Erro ao salvar aviso.';
            msgBox.className = 'text-xs font-bold p-3 rounded-xl bg-rose-50 border border-rose-200 text-rose-700 block';
          }
          showToast(data.error || 'Erro ao salvar comunicado.', 'error');
          return false;
        }
      } catch (err) {
        if (msgBox) {
          msgBox.textContent = 'Erro de comunicação com o servidor de avisos.';
          msgBox.className = 'text-xs font-bold p-3 rounded-xl bg-rose-50 border border-rose-200 text-rose-700 block';
        }
        showToast('Erro de conexão ao salvar aviso.', 'error');
        return false;
      } finally {
        if (submitBtn) {
          submitBtn.disabled = false;
          submitBtn.innerHTML = originalBtnHTML;
          if (window.lucide) window.lucide.createIcons();
        }
      }
    }

    if (form) {
      form.addEventListener('submit', async (e) => {
        e.preventDefault();
        await saveAnnouncementSettings();
      });
    }

    // Botão rápido de desativação na aba de Aviso
    if (quickDisableBtn) {
      quickDisableBtn.addEventListener('click', async () => {
        if (await vptConfirm('Deseja realmente desativar e ocultar o aviso do topo no portal?', 'Desativar aviso', 'danger')) {
          if (toggle) toggle.checked = false;
          await saveAnnouncementSettings(false);
        }
      });
    }

    // Botão de Toggle Rápido na Visão Geral
    if (overviewToggleBtn) {
      overviewToggleBtn.addEventListener('click', async () => {
        const nextState = !currentAnnouncementState.active;
        const actionMsg = nextState 
          ? 'Deseja ativar o aviso no topo do portal com a mensagem atual?' 
          : 'Deseja desativar o aviso do topo agora?';
        if (await vptConfirm(actionMsg, 'Alterar aviso do topo')) {
          if (toggle) toggle.checked = nextState;
          await saveAnnouncementSettings(nextState);
        }
      });
    }
  }

  function setupBackupAdmin() {
    const btnDownloadSql = document.getElementById('btn-download-sql-backup');
    if (btnDownloadSql) {
      btnDownloadSql.addEventListener('click', () => {
        if (!state.token) {
          showToast('Você precisa estar autenticado como administrador.', 'error');
          return;
        }
        showToast('Iniciando geração do backup MySQL (.sql)...', 'info');
        downloadWithAuth(`${API_BASE}/backup.php?action=dump_mysql`, `backup_mysql_${Date.now()}.sql`);
      });
    }
  }

  // ==========================================
  // 7.5. FILA DE CURADORIA DE CURSOS (HUMAN-IN-THE-LOOP)
  // ==========================================
  async function fetchCurationData() {
    try {
      const res = await fetch(`${API_BASE}/curation.php?action=pending&t=${Date.now()}`, {
        headers: {
          'Authorization': `Bearer ${state.token}`
        }
      });
      if (!res.ok) throw new Error('Falha ao carregar fila de curadoria');
      const data = await res.json();
      if (data && data.success) {
        state.curationCourses = data.courses || [];
        state.curationStats = data.stats || {};
        renderCurationUI(state.curationCourses, state.curationStats);
      }
    } catch (err) {
      console.warn('Erro ao obter curadoria:', err);
    }
  }
  window.fetchCurationData = fetchCurationData;

  function renderCurationUI(courses, stats) {
    const totalCount = (stats && stats.totalPending !== undefined) ? stats.totalPending : courses.length;
    const badge = document.getElementById('badge-pending-curation');
    if (badge) {
      badge.textContent = totalCount;
      badge.className = totalCount > 0 
        ? 'px-1.5 py-0.2 rounded-full text-[10px] font-black bg-amber-500 text-white'
        : 'px-1.5 py-0.2 rounded-full text-[10px] font-black bg-slate-200 text-slate-800';
    }

    const statTotal = document.getElementById('curation-stat-total');
    if (statTotal) statTotal.textContent = totalCount;
    const statFree = document.getElementById('curation-stat-free');
    if (statFree) statFree.textContent = (stats && stats.confirmedFree) || 0;
    const statCert = document.getElementById('curation-stat-cert');
    if (statCert) statCert.textContent = (stats && stats.confirmedCert) || 0;

    const tbody = document.getElementById('curation-admin-tbody');
    if (!tbody) return;

    if (!courses || courses.length === 0) {
      tbody.innerHTML = `
        <tr>
          <td colspan="7" class="py-12 text-center text-slate-400 font-bold">
            <div class="inline-flex items-center justify-center w-12 h-12 rounded-2xl bg-emerald-50 text-[#009639] mb-2">
              <i data-lucide="check-check" class="w-6 h-6"></i>
            </div>
            <p class="text-sm font-black text-slate-700">Fila de curadoria limpa e em dia!</p>
            <p class="text-xs text-slate-400 font-medium mt-0.5">Todos os cursos descobertos foram revisados ou não há novas sugestões pendentes.</p>
          </td>
        </tr>
      `;
      if (window.lucide) window.lucide.createIcons();
      return;
    }

    tbody.innerHTML = courses.map(c => {
      const isFreeConfirmed = c.pricingStatus === 'GRATUITO_CONFIRMADO';
      const isCertConfirmed = c.hasFreeCertificate || c.certificateStatus === 'CERTIFICADO_GRATUITO_CONFIRMADO';
      const cleanUrl = sanitizeUrl(c.url);

      const pricingBadge = isFreeConfirmed
        ? `<span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-black bg-emerald-100 text-emerald-800 border border-emerald-300"><i data-lucide="check" class="w-3 h-3"></i> 100% Gratuito</span>`
        : `<span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-black bg-amber-100 text-amber-800 border border-amber-300"><i data-lucide="alert-circle" class="w-3 h-3"></i> Revisar Preço</span>`;

      const certBadge = isCertConfirmed
        ? `<span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-black bg-blue-100 text-blue-800 border border-blue-300"><i data-lucide="award" class="w-3 h-3"></i> Certificado Grátis</span>`
        : `<span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-black bg-slate-100 text-slate-700 border border-slate-300">Modo Ouvinte</span>`;

      return `
        <tr id="curation-row-${escapeHTML(c.id)}" class="hover:bg-slate-50 transition-all duration-300">
          <td class="py-3 px-4 font-black">
            <span class="inline-block px-2.5 py-1 rounded-xl text-[11px] border ${escapeHTML(c.providerColor || 'bg-slate-100 text-slate-800 border-slate-300 font-bold')}">
              ${escapeHTML(c.provider)}
            </span>
          </td>
          <td class="py-3 px-4">
            <div class="font-black text-slate-900 text-xs">${escapeHTML(c.title)}</div>
            <div class="text-[10px] text-slate-400 font-mono mt-0.5">ID: ${escapeHTML(c.id)}</div>
            <p class="text-[11px] text-slate-500 font-medium line-clamp-1 mt-0.5">${escapeHTML(c.description || '')}</p>
          </td>
          <td class="py-3 px-4">
            <span class="font-bold text-slate-700 uppercase tracking-wider text-[10px]">${escapeHTML(c.category)}</span>
            <div class="text-[10px] text-slate-400 font-semibold">${escapeHTML(String(c.workloadHours || 0))} horas</div>
          </td>
          <td class="py-3 px-4">
            ${pricingBadge}
          </td>
          <td class="py-3 px-4">
            ${certBadge}
          </td>
          <td class="py-3 px-4">
            <a href="${cleanUrl}" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-1 text-[#002776] hover:underline font-bold text-[11px]">
              <i data-lucide="external-link" class="w-3.5 h-3.5"></i>
              <span>Ver Fonte</span>
            </a>
          </td>
          <td class="py-3 px-4 text-right">
            <div class="inline-flex items-center gap-1.5">
              <span class="viewer-only-alert hidden px-2 py-0.5 rounded-lg bg-slate-100 text-slate-500 font-bold text-[10px] items-center gap-1">
                <i data-lucide="lock" class="w-3 h-3 text-slate-400"></i> Somente Leitura
              </span>
              <button 
                type="button" 
                class="viewer-hide approve-curation-btn px-2.5 py-1.5 rounded-xl bg-[#009639] hover:bg-[#00702a] text-white text-[11px] font-black shadow-sm flex items-center gap-1 cursor-pointer transition-all"
                data-id="${escapeHTML(c.id)}"
                title="Aprovar e publicar imediatamente no catálogo"
              >
                <i data-lucide="check" class="w-3.5 h-3.5"></i>
                <span>Aprovar</span>
              </button>

              <button 
                type="button" 
                class="viewer-hide edit-curation-btn p-1.5 rounded-xl bg-amber-50 hover:bg-amber-100 text-amber-700 border border-amber-200 cursor-pointer transition-all"
                data-id="${escapeHTML(c.id)}"
                title="Revisar e editar dados"
              >
                <i data-lucide="edit-3" class="w-3.5 h-3.5"></i>
              </button>

              <button 
                type="button" 
                class="viewer-hide reject-curation-btn p-1.5 rounded-xl bg-rose-50 hover:bg-rose-100 text-rose-600 border border-rose-200 cursor-pointer transition-all"
                data-id="${escapeHTML(c.id)}"
                title="Rejeitar sugestão"
              >
                <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
              </button>
            </div>
          </td>
        </tr>
      `;
    }).join('');

    if (window.lucide) window.lucide.createIcons();
  }

  function setupCurationHandlers() {
    // Botão de atualizar fila
    const refreshBtn = document.getElementById('refresh-curation-btn');
    if (refreshBtn) {
      refreshBtn.addEventListener('click', () => {
        fetchCurationData();
        showToast('Fila de curadoria atualizada.', 'info');
      });
    }

    // Delegação de eventos para a tabela de curadoria
    const tbody = document.getElementById('curation-admin-tbody');
    if (tbody) {
      tbody.addEventListener('click', async (e) => {
        const approveBtn = e.target.closest('.approve-curation-btn');
        const editBtn = e.target.closest('.edit-curation-btn');
        const rejectBtn = e.target.closest('.reject-curation-btn');

        if (approveBtn) {
          const id = approveBtn.getAttribute('data-id');
          if (!id) return;
          if (await vptConfirm('Deseja realmente aprovar e publicar este curso no catálogo oficial?', 'Aprovar curso')) {
            await handleApproveCuration(id);
          }
        } else if (editBtn) {
          const id = editBtn.getAttribute('data-id');
          if (id) openEditCurationModal(id);
        } else if (rejectBtn) {
          const id = rejectBtn.getAttribute('data-id');
          if (id) openRejectCurationModal(id);
        }
      });
    }

    // Handler do formulário de rejeição
    const rejectForm = document.getElementById('reject-curation-form');
    if (rejectForm) {
      rejectForm.addEventListener('submit', async (e) => {
        e.preventDefault();
        const id = document.getElementById('reject-course-id')?.value;
        const reason = document.getElementById('reject-course-reason')?.value;
        const notes = document.getElementById('reject-course-notes')?.value;

        if (!id || !reason) {
          showToast('Preencha o motivo da rejeição.', 'warning');
          return;
        }

        try {
          const res = await fetch(`${API_BASE}/curation.php?action=reject`, {
            method: 'POST',
            headers: {
              'Content-Type': 'application/json',
              'Authorization': `Bearer ${state.token}`
            },
            body: JSON.stringify({ id, reason: notes ? `${reason} (${notes})` : reason })
          });
          const data = await res.json();
          if (data && data.success) {
            document.getElementById('modal-reject-curation')?.classList.add('hidden');
            showToast('Curso rejeitado e registrado para auditoria.', 'info');

            const row = document.getElementById(`curation-row-${id}`);
            if (row) {
              row.style.transition = 'all 0.35s ease-out';
              row.style.opacity = '0';
              row.style.transform = 'translateX(-40px)';
            }

            setTimeout(() => {
              state.curationCourses = state.curationCourses.filter(c => c.id !== id);
              if (state.curationStats && state.curationStats.totalPending > 0) {
                state.curationStats.totalPending = Math.max(0, state.curationStats.totalPending - 1);
              }
              renderCurationUI(state.curationCourses, state.curationStats);
            }, 300);

            fetchCurationData();
          } else {
            showToast(data.message || 'Erro ao rejeitar curso.', 'error');
          }
        } catch (err) {
          showToast('Erro de comunicação com o servidor.', 'error');
        }
      });

      document.getElementById('close-reject-modal-btn')?.addEventListener('click', () => {
        document.getElementById('modal-reject-curation')?.classList.add('hidden');
      });
      document.getElementById('cancel-reject-modal-btn')?.addEventListener('click', () => {
        document.getElementById('modal-reject-curation')?.classList.add('hidden');
      });
    }

    // Handler do formulário de edição de rascunho
    const editForm = document.getElementById('edit-curation-form');
    if (editForm) {
      editForm.addEventListener('submit', async (e) => {
        e.preventDefault();
        const id = document.getElementById('edit-curation-id')?.value;
        if (!id) return;

        const payload = {
          id,
          title: document.getElementById('edit-curation-title')?.value.trim(),
          provider: document.getElementById('edit-curation-provider')?.value.trim(),
          category: document.getElementById('edit-curation-category')?.value,
          workloadHours: parseInt(document.getElementById('edit-curation-workload')?.value, 10) || 10,
          hasFreeCertificate: document.getElementById('edit-curation-cert')?.value === '1',
          url: document.getElementById('edit-curation-url')?.value.trim(),
          description: document.getElementById('edit-curation-desc')?.value.trim()
        };

        try {
          const res = await fetch(`${API_BASE}/curation.php?action=update_draft`, {
            method: 'POST',
            headers: {
              'Content-Type': 'application/json',
              'Authorization': `Bearer ${state.token}`
            },
            body: JSON.stringify(payload)
          });
          const data = await res.json();
          if (data && data.success) {
            document.getElementById('modal-edit-curation')?.classList.add('hidden');
            showToast('Rascunho de curadoria retificado.', 'success');
            fetchCurationData();
          } else {
            showToast(data.message || 'Erro ao salvar rascunho.', 'error');
          }
        } catch (err) {
          showToast('Erro de comunicação ao salvar rascunho.', 'error');
        }
      });

      document.getElementById('close-edit-curation-modal-btn')?.addEventListener('click', () => {
        document.getElementById('modal-edit-curation')?.classList.add('hidden');
      });
      document.getElementById('cancel-edit-curation-modal-btn')?.addEventListener('click', () => {
        document.getElementById('modal-edit-curation')?.classList.add('hidden');
      });
    }
  }

  async function handleApproveCuration(id) {
    const row = document.getElementById(`curation-row-${id}`);
    const approveBtn = row?.querySelector('.approve-curation-btn');
    if (approveBtn) {
      approveBtn.disabled = true;
      approveBtn.classList.add('opacity-50', 'cursor-not-allowed');
      approveBtn.innerHTML = '<span class="inline-block animate-spin mr-1">⌛</span><span>Aprovando...</span>';
    }

    try {
      const res = await fetch(`${API_BASE}/curation.php?action=approve`, {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'Authorization': `Bearer ${state.token}`
        },
        body: JSON.stringify({ id })
      });
      const data = await res.json();
      if (data && data.success) {
        showToast('Curso aprovado e publicado com sucesso no catálogo!', 'success');

        // Animação de remoção imediata da linha
        if (row) {
          row.style.transition = 'all 0.35s ease-out';
          row.style.opacity = '0';
          row.style.transform = 'translateX(40px)';
        }

        setTimeout(() => {
          state.curationCourses = state.curationCourses.filter(c => c.id !== id);
          if (state.curationStats && state.curationStats.totalPending > 0) {
            state.curationStats.totalPending = Math.max(0, state.curationStats.totalPending - 1);
          }
          renderCurationUI(state.curationCourses, state.curationStats);
        }, 300);

        fetchCurationData();
        fetchCoursesData();
      } else {
        if (approveBtn) {
          approveBtn.disabled = false;
          approveBtn.classList.remove('opacity-50', 'cursor-not-allowed');
          approveBtn.innerHTML = '<i data-lucide="check" class="w-3.5 h-3.5"></i><span>Aprovar</span>';
          if (window.lucide) window.lucide.createIcons();
        }
        showToast(data.message || 'Erro ao aprovar curso.', 'error');
      }
    } catch (err) {
      if (approveBtn) {
        approveBtn.disabled = false;
        approveBtn.classList.remove('opacity-50', 'cursor-not-allowed');
        approveBtn.innerHTML = '<i data-lucide="check" class="w-3.5 h-3.5"></i><span>Aprovar</span>';
        if (window.lucide) window.lucide.createIcons();
      }
      showToast('Erro de conexão ao aprovar curso.', 'error');
    }
  }

  function openRejectCurationModal(id) {
    const course = state.curationCourses.find(c => c.id === id);
    if (!course) return;

    document.getElementById('reject-course-id').value = course.id;
    document.getElementById('reject-course-title').textContent = course.title;
    document.getElementById('reject-course-reason').value = '';
    document.getElementById('reject-course-notes').value = '';

    document.getElementById('modal-reject-curation')?.classList.remove('hidden');
  }

  function openEditCurationModal(id) {
    const course = state.curationCourses.find(c => c.id === id);
    if (!course) return;

    document.getElementById('edit-curation-id').value = course.id;
    document.getElementById('edit-curation-title').value = course.title || '';
    document.getElementById('edit-curation-provider').value = course.provider || '';
    document.getElementById('edit-curation-category').value = course.category || 'tecnologia';
    document.getElementById('edit-curation-workload').value = course.workloadHours || 10;
    document.getElementById('edit-curation-cert').value = course.hasFreeCertificate ? '1' : '0';
    document.getElementById('edit-curation-url').value = course.url || '';
    document.getElementById('edit-curation-desc').value = course.description || '';

    document.getElementById('modal-edit-curation')?.classList.remove('hidden');
  }

  // ==========================================
  // 7.8. RELAÇÃO DE INSTITUIÇÕES COM CURSOS GRATUITOS
  // ==========================================
  function setupInstitutionsReportHandlers() {
    const modal = document.getElementById('modal-institutions-report');
    const openBtn = document.getElementById('open-institutions-modal-btn');
    const closeBtn = document.getElementById('close-institutions-modal-btn');
    const searchInput = document.getElementById('institutions-search-input');
    const exportCsvBtn = document.getElementById('export-institutions-csv-btn');
    const printBtn = document.getElementById('print-institutions-btn');
    const tbody = document.getElementById('institutions-table-tbody');

    let aggregatedInstitutions = [];
    let filteredInstitutions = [];

    function buildInstitutionsData() {
      const coursesList = (state.courses && state.courses.length > 0) 
        ? state.courses 
        : (typeof localCourses !== 'undefined' ? localCourses : []);

      const map = {};
      coursesList.forEach(c => {
        if (c.isActive === false) return; // apenas cursos ativos
        const prov = (c.provider || 'Não informado').trim();
        if (!map[prov]) {
          map[prov] = {
            name: prov,
            providerTag: c.providerTag || prov.slice(0, 15),
            providerColor: c.providerColor || 'bg-slate-100 text-slate-800 border-slate-300',
            totalCourses: 0,
            freeCertificates: 0,
            totalHours: 0,
            categories: new Set()
          };
        }
        map[prov].totalCourses++;
        if (c.hasFreeCertificate) map[prov].freeCertificates++;
        map[prov].totalHours += parseInt(c.workloadHours, 10) || 0;
        const cat = c.categoryName || c.category;
        if (cat) map[prov].categories.add(cat);
      });

      aggregatedInstitutions = Object.values(map).map(inst => ({
        ...inst,
        categories: Array.from(inst.categories)
      })).sort((a, b) => b.totalCourses - a.totalCourses || a.name.localeCompare(b.name));

      filteredInstitutions = [...aggregatedInstitutions];
    }

    function renderInstitutionsTable() {
      if (!tbody) return;

      // Atualiza KPIs
      const totalInstitutions = aggregatedInstitutions.length;
      const totalCourses = aggregatedInstitutions.reduce((acc, i) => acc + i.totalCourses, 0);
      const totalCerts = aggregatedInstitutions.reduce((acc, i) => acc + i.freeCertificates, 0);
      const totalHours = aggregatedInstitutions.reduce((acc, i) => acc + i.totalHours, 0);

      const kpiTotal = document.getElementById('inst-kpi-total');
      if (kpiTotal) kpiTotal.textContent = totalInstitutions;
      const kpiCourses = document.getElementById('inst-kpi-courses');
      if (kpiCourses) kpiCourses.textContent = totalCourses;
      const kpiCerts = document.getElementById('inst-kpi-certs');
      if (kpiCerts) kpiCerts.textContent = totalCerts;
      const kpiHours = document.getElementById('inst-kpi-hours');
      if (kpiHours) kpiHours.textContent = `${totalHours.toLocaleString('pt-BR')}h`;

      if (filteredInstitutions.length === 0) {
        tbody.innerHTML = `
          <tr>
            <td colspan="6" class="py-8 text-center text-xs font-bold text-slate-400">
              Nenhuma instituição encontrada para o termo pesquisado.
            </td>
          </tr>
        `;
        return;
      }

      tbody.innerHTML = filteredInstitutions.map(inst => {
        const safeName = escapeHTML(inst.name);
        const safeTag = escapeHTML(inst.providerTag);
        const certPercent = inst.totalCourses > 0 ? Math.round((inst.freeCertificates / inst.totalCourses) * 100) : 0;
        const categoriesBadges = inst.categories.slice(0, 3).map(cat => 
          `<span class="inline-block px-1.5 py-0.5 rounded text-[10px] font-bold bg-slate-100 text-slate-700 mr-1 mb-0.5">${escapeHTML(cat)}</span>`
        ).join('') + (inst.categories.length > 3 ? `<span class="text-[10px] text-slate-400 font-bold">+${inst.categories.length - 3}</span>` : '');

        return `
          <tr class="hover:bg-slate-50 transition-colors">
            <td class="py-3 px-3">
              <div class="font-black text-slate-900">${safeName}</div>
              <div class="text-[10px] text-slate-400 font-bold mt-0.5">${safeTag}</div>
            </td>
            <td class="py-3 px-3 text-center">
              <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-black bg-blue-50 text-[#002776] border border-blue-200">
                ${inst.totalCourses}
              </span>
            </td>
            <td class="py-3 px-3 text-center">
              <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-black bg-emerald-50 text-[#009639] border border-emerald-200" title="${certPercent}% com certificado gratuito">
                ${inst.freeCertificates}
              </span>
            </td>
            <td class="py-3 px-3 text-center font-bold text-slate-700">
              ${inst.totalHours}h
            </td>
            <td class="py-3 px-3">
              ${categoriesBadges}
            </td>
            <td class="py-3 px-3 text-right">
              <button 
                type="button" 
                class="view-inst-courses-btn px-2.5 py-1 rounded-xl bg-slate-100 hover:bg-[#002776] hover:text-white text-slate-700 text-xs font-bold transition-all cursor-pointer inline-flex items-center gap-1"
                data-institution="${safeName}"
              >
                <i data-lucide="search" class="w-3 h-3 pointer-events-none"></i>
                <span class="pointer-events-none">Ver Cursos</span>
              </button>
            </td>
          </tr>
        `;
      }).join('');

      if (window.lucide) window.lucide.createIcons();
    }

    function openModal() {
      buildInstitutionsData();
      if (searchInput) searchInput.value = '';
      renderInstitutionsTable();
      if (modal) modal.classList.remove('hidden');
      if (window.lucide) window.lucide.createIcons();
    }

    function closeModal() {
      if (modal) modal.classList.add('hidden');
    }

    if (openBtn) openBtn.addEventListener('click', openModal);
    if (closeBtn) closeBtn.addEventListener('click', closeModal);

    // Fechar ao clicar fora
    if (modal) {
      modal.addEventListener('click', (e) => {
        if (e.target === modal) closeModal();
      });
    }

    // Busca / Filtro em tempo real
    if (searchInput) {
      searchInput.addEventListener('input', (e) => {
        const query = e.target.value.toLowerCase().trim();
        if (!query) {
          filteredInstitutions = [...aggregatedInstitutions];
        } else {
          filteredInstitutions = aggregatedInstitutions.filter(inst => 
            inst.name.toLowerCase().includes(query) ||
            inst.categories.some(c => c.toLowerCase().includes(query)) ||
            inst.providerTag.toLowerCase().includes(query)
          );
        }
        renderInstitutionsTable();
      });
    }

    // Delegação de clique no botão "Ver Cursos"
    if (tbody) {
      tbody.addEventListener('click', (e) => {
        const btn = e.target.closest('.view-inst-courses-btn');
        if (!btn) return;
        const instName = btn.dataset.institution;
        if (!instName) return;

        closeModal();

        // Mudar para a aba de cursos se não estiver nela
        if (window.switchAdminTab) {
          window.switchAdminTab('tab-btn-courses', 'section-courses');
        }

        // Preencher campo de busca de cursos e disparar filtro
        const coursesSearchInput = document.getElementById('courses-search-input');
        if (coursesSearchInput) {
          coursesSearchInput.value = instName;
          coursesSearchInput.dispatchEvent(new Event('input', { bubbles: true }));
          showToast(`Filtrando catálogo por: ${instName}`, 'info');
        }
      });
    }

    // Exportação para CSV
    if (exportCsvBtn) {
      exportCsvBtn.addEventListener('click', () => {
        if (!aggregatedInstitutions.length) buildInstitutionsData();
        if (!aggregatedInstitutions.length) {
          showToast('Nenhuma instituição disponível para exportar.', 'warning');
          return;
        }

        let csvContent = '\uFEFF"Instituição / Provedor","Cursos Ativos","Certificados Gratuitos","% Certificado Gratuito","Carga Horária Total (h)","Áreas / Categorias"\n';
        aggregatedInstitutions.forEach(inst => {
          const certPct = inst.totalCourses > 0 ? Math.round((inst.freeCertificates / inst.totalCourses) * 100) : 0;
          const cleanName = inst.name.replace(/"/g, '""');
          const cleanCats = inst.categories.join(', ').replace(/"/g, '""');
          csvContent += `"${cleanName}",${inst.totalCourses},${inst.freeCertificates},"${certPct}%",${inst.totalHours},"${cleanCats}"\n`;
        });

        const blob = new Blob([csvContent], { type: 'text/csv;charset=utf-8;' });
        const url = URL.createObjectURL(blob);
        const a = document.createElement('a');
        a.href = url;
        a.download = `relacao_instituicoes_cursos_gratis_${new Date().toISOString().slice(0, 10)}.csv`;
        document.body.appendChild(a);
        a.click();
        document.body.removeChild(a);
        URL.revokeObjectURL(url);

        showToast('Planilha de instituições exportada com sucesso!', 'success');
      });
    }

    // Impressão
    if (printBtn) {
      printBtn.addEventListener('click', () => {
        window.print();
      });
    }

    window.openInstitutionsModal = openModal;
  }

  // ==========================================
  
  // ==========================================
  // MÓDULO: BANCO DE CURRÍCULOS GERADOS
  // ==========================================
  state.resumes = [];
  state.filteredResumes = [];
  state.resumesPage = 1;
  state.resumesLimit = 20;
  state.resumesTotal = 0;
  state.resumesTotalPages = 1;
  state.activeViewingResume = null;

  const TEMPLATE_NAMES_MAP = {
    '1': 'Clássico Profissional',
    '2': 'Moderno Executivo',
    '3': 'Primeiro Emprego',
    '4': 'Tecnologia e TI',
    '5': 'Administração e Finanças',
    '6': 'Comercial e Vendas',
    '7': 'Acadêmico e Estágio',
    '8': 'Criativo e Design',
    '9': 'Operacional e Industrial',
    '10': 'Atendimento e Serviços',
    '11': 'Profissional Experiente',
    '12': 'Acessível e Inclusivo',
    'moderno': 'Moderno Executivo',
    'classico': 'Clássico Profissional'
  };

  function getTemplateDisplayName(id) {
    return TEMPLATE_NAMES_MAP[String(id)] || `Modelo ${id}`;
  }

  async function fetchResumesData(page = 1) {
    if (!state.token) return;
    try {
      const searchInput = document.getElementById('search-resumes-input');
      const filterTpl = document.getElementById('filter-resumes-template');
      const filterPhoto = document.getElementById('filter-resumes-photo');

      const search = searchInput ? encodeURIComponent(searchInput.value.trim()) : '';
      const template = filterTpl ? encodeURIComponent(filterTpl.value) : 'all';
      const photo = filterPhoto ? encodeURIComponent(filterPhoto.value) : 'all';

      state.resumesPage = page;

      const url = `${API_BASE}/resumes.php?action=list&page=${page}&limit=${state.resumesLimit}&search=${search}&template=${template}&has_photo=${photo}&t=${Date.now()}`;

      const res = await fetch(url, {
        headers: { 'Authorization': `Bearer ${state.token}` }
      });
      if (!res.ok) throw new Error('Falha ao obter lista de currículos');
      const data = await res.json();

      if (data && data.success && Array.isArray(data.resumes)) {
        state.resumes = data.resumes;
        state.filteredResumes = data.resumes;
        state.resumesTotal = data.total || 0;
        state.resumesTotalPages = data.total_pages || 1;

        renderResumesTable();
        updateResumesPagination();
        updateResumesBadges(data.total || 0);
      }

      // Buscar estatísticas gerais de currículos
      fetchResumesStats();

    } catch (err) {
      console.warn('Erro ao obter currículos gerados:', err);
      renderResumesTable();
    }
  }

  async function fetchResumesStats() {
    if (!state.token) return;
    try {
      const res = await fetch(`${API_BASE}/resumes.php?action=stats&t=${Date.now()}`, {
        headers: { 'Authorization': `Bearer ${state.token}` }
      });
      if (res.ok) {
        const data = await res.json();
        if (data && data.success && data.stats) {
          const s = data.stats;
          const statTotal = document.getElementById('stat-resumes-total');
          const statPhoto = document.getElementById('stat-resumes-photo');
          const statDownloads = document.getElementById('stat-resumes-downloads');
          const statTopTpl = document.getElementById('stat-resumes-top-template');
          const kpiResumes = document.getElementById('kpi-resumes-count');

          if (statTotal) statTotal.textContent = (s.total_resumes || 0).toLocaleString('pt-BR');
          if (statPhoto) statPhoto.textContent = (s.with_photo_count || 0).toLocaleString('pt-BR');
          if (statDownloads) statDownloads.textContent = (s.total_downloads || 0).toLocaleString('pt-BR');
          if (statTopTpl) statTopTpl.textContent = getTemplateDisplayName(s.top_template || '1');
          if (kpiResumes) kpiResumes.textContent = (s.total_resumes || 0).toLocaleString('pt-BR');

          updateResumesBadges(s.total_resumes || 0);
        }
      }
    } catch (e) {
      console.warn('Erro ao obter estatísticas de currículos:', e);
    }
  }

  function updateResumesBadges(total) {
    const badge = document.getElementById('badge-total-resumes');
    if (badge) {
      badge.textContent = total.toLocaleString('pt-BR');
    }
  }

  function renderResumesTable() {
    const tbody = document.getElementById('resumes-admin-tbody');
    if (!tbody) return;

    if (state.filteredResumes.length === 0) {
      tbody.innerHTML = `
        <tr>
          <td colspan="6" class="py-12 text-center text-xs font-bold text-slate-400">
            <div class="flex flex-col items-center justify-center gap-2">
              <i data-lucide="file-question" class="w-8 h-8 text-slate-300"></i>
              <span>Nenhum currículo gerado encontrado com os filtros atuais.</span>
            </div>
          </td>
        </tr>
      `;
      if (window.lucide) window.lucide.createIcons();
      return;
    }

    tbody.innerHTML = state.filteredResumes.map(r => {
      const safeName = escapeHTML(r.candidate_name || 'Candidato');
      const safeRole = escapeHTML(r.target_role || 'Não especificado');
      const safeCity = escapeHTML([r.candidate_city, r.candidate_state].filter(Boolean).join(' - ') || 'Brasil');
      const safeEmail = escapeHTML(r.candidate_email || 'Não informado');
      const safePhone = escapeHTML(r.candidate_phone || 'Não informado');
      const tplName = escapeHTML(getTemplateDisplayName(r.template_id));
      const hasPhoto = !!r.has_photo;
      const downloads = parseInt(r.downloads_count, 10) || 1;
      const createdDate = r.created_at ? new Date(r.created_at).toLocaleDateString('pt-BR', { day: '2-digit', month: '2-digit', year: 'numeric', hour: '2-digit', minute: '2-digit' }) : 'Recente';
      const initial = escapeHTML((r.candidate_name || 'C').charAt(0).toUpperCase());

      // Avatar ou Indicador de Foto
      const photoBadge = hasPhoto
        ? `<span class="w-7 h-7 rounded-full bg-blue-100 text-[#002776] border border-blue-300 flex items-center justify-center text-[10px] font-black" title="Currículo possui foto anexada"><i data-lucide="camera" class="w-3.5 h-3.5"></i></span>`
        : `<span class="w-7 h-7 rounded-full bg-slate-100 text-slate-700 border border-slate-300 flex items-center justify-center text-[11px] font-black">${initial}</span>`;

      // Links diretos para contato
      const emailLink = r.candidate_email 
        ? `<a href="mailto:${encodeURIComponent(r.candidate_email)}" class="text-[#002776] hover:underline flex items-center gap-1 font-semibold"><i data-lucide="mail" class="w-3 h-3 text-slate-400"></i>${safeEmail}</a>`
        : `<span class="text-slate-400">${safeEmail}</span>`;

      const cleanPhoneDigits = (r.candidate_phone || '').replace(/\D/g, '');
      const phoneLink = cleanPhoneDigits.length >= 10
        ? `<a href="https://wa.me/55${cleanPhoneDigits}" target="_blank" rel="noopener noreferrer" class="text-emerald-700 hover:underline flex items-center gap-1 font-semibold" title="Abrir WhatsApp"><i data-lucide="phone" class="w-3 h-3 text-emerald-600"></i>${safePhone}</a>`
        : `<span class="text-slate-600 flex items-center gap-1"><i data-lucide="phone" class="w-3 h-3 text-slate-400"></i>${safePhone}</span>`;

      return `
        <tr class="hover:bg-slate-50/75 transition-colors">
          <td class="py-3 px-4">
            <div class="flex items-center gap-2.5">
              ${photoBadge}
              <div>
                <span class="font-bold text-slate-900 block leading-snug">${safeName}</span>
                <span class="text-[10px] text-slate-500 font-medium flex items-center gap-0.5">
                  <i data-lucide="map-pin" class="w-2.5 h-2.5"></i>${safeCity}
                </span>
              </div>
            </div>
          </td>
          <td class="py-3 px-4">
            <span class="font-bold text-slate-800 block">${safeRole}</span>
          </td>
          <td class="py-3 px-4 space-y-0.5 text-[11px]">
            <div>${emailLink}</div>
            <div>${phoneLink}</div>
          </td>
          <td class="py-3 px-4">
            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-slate-100 text-slate-700 border border-slate-200 block w-fit mb-0.5">
              ${tplName}
            </span>
            <span class="text-[10px] text-slate-400 font-medium block">${createdDate}</span>
          </td>
          <td class="py-3 px-4 text-center">
            <span class="px-2 py-0.5 rounded-full text-[10px] font-black bg-emerald-100 text-emerald-900">
              ${downloads}x
            </span>
          </td>
          <td class="py-3 px-4 text-right">
            <div class="flex items-center justify-end gap-1.5">
              <button 
                class="btn-view-resume p-1.5 rounded-lg bg-blue-50 hover:bg-blue-100 text-[#002776] transition-colors cursor-pointer"
                data-id="${r.id}"
                title="Visualizar currículo completo"
              >
                <i data-lucide="eye" class="w-3.5 h-3.5 pointer-events-none"></i>
              </button>
              <button 
                class="btn-print-resume-row p-1.5 rounded-lg bg-emerald-50 hover:bg-emerald-100 text-[#009639] transition-colors cursor-pointer"
                data-id="${r.id}"
                title="Imprimir / Baixar PDF"
              >
                <i data-lucide="printer" class="w-3.5 h-3.5 pointer-events-none"></i>
              </button>
              <button 
                class="viewer-hide btn-delete-resume-row p-1.5 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-600 transition-colors cursor-pointer"
                data-id="${r.id}"
                data-name="${safeName}"
                title="Excluir currículo"
              >
                <i data-lucide="trash-2" class="w-3.5 h-3.5 pointer-events-none"></i>
              </button>
            </div>
          </td>
        </tr>
      `;
    }).join('');

    if (window.lucide) window.lucide.createIcons();
    attachResumesTableListeners();
  }

  function updateResumesPagination() {
    const info = document.getElementById('resumes-pagination-info');
    const pageDisplay = document.getElementById('resumes-current-page');
    const prevBtn = document.getElementById('btn-prev-resumes-page');
    const nextBtn = document.getElementById('btn-next-resumes-page');

    if (info) {
      const start = state.resumesTotal === 0 ? 0 : (state.resumesPage - 1) * state.resumesLimit + 1;
      const end = Math.min(state.resumesTotal, state.resumesPage * state.resumesLimit);
      info.textContent = `Exibindo ${start} a ${end} de ${state.resumesTotal.toLocaleString('pt-BR')} currículos gerados`;
    }

    if (pageDisplay) pageDisplay.textContent = state.resumesPage;
    if (prevBtn) prevBtn.disabled = state.resumesPage <= 1;
    if (nextBtn) nextBtn.disabled = state.resumesPage >= state.resumesTotalPages;
  }

  function attachResumesTableListeners() {
    document.querySelectorAll('.btn-view-resume').forEach(btn => {
      btn.addEventListener('click', () => {
        const id = btn.getAttribute('data-id');
        if (id) viewResumeDetails(id);
      });
    });

    document.querySelectorAll('.btn-print-resume-row').forEach(btn => {
      btn.addEventListener('click', () => {
        const id = btn.getAttribute('data-id');
        if (id) printResumeById(id);
      });
    });

    document.querySelectorAll('.btn-delete-resume-row').forEach(btn => {
      btn.addEventListener('click', () => {
        const id = btn.getAttribute('data-id');
        const name = btn.getAttribute('data-name');
        if (id) deleteResumePrompt(id, name);
      });
    });
  }

  async function viewResumeDetails(id) {
    if (!state.token) return;
    try {
      const res = await fetch(`${API_BASE}/resumes.php?action=get&id=${id}`, {
        headers: { 'Authorization': `Bearer ${state.token}` }
      });
      if (!res.ok) throw new Error('Não foi possível carregar os detalhes do currículo.');
      const data = await res.json();
      if (data && data.success && data.resume) {
        state.activeViewingResume = data.resume;
        renderResumeModal(data.resume);
      }
    } catch (err) {
      showToast(err.message || 'Erro ao abrir visualização.', 'error');
    }
  }

  function renderResumeModal(resume) {
    const modal = document.getElementById('admin-resume-modal');
    if (!modal) return;

    const payload = resume.resume_data || {};
    const d = payload.curriculo || payload || {};

    const nameEl = document.getElementById('modal-resume-candidate-name');
    const roleEl = document.getElementById('modal-resume-target-role');
    const tplBadge = document.getElementById('modal-resume-tpl-badge');
    const photoContainer = document.getElementById('modal-resume-photo-container');
    const bodyContent = document.getElementById('modal-resume-body-content');

    if (nameEl) nameEl.textContent = d.nome || resume.candidate_name || 'Candidato';
    if (roleEl) roleEl.textContent = (d.cargoDesejado || d.areaProfissional || resume.target_role || 'Profissional');
    if (tplBadge) tplBadge.textContent = getTemplateDisplayName(resume.template_id);

    // Foto do candidato (validação estrita contra XSS via SVG ou URI maliciosa)
    if (photoContainer) {
      const safeFoto = (typeof d.foto === 'string' && /^data:image\/(jpeg|jpg|png|webp);base64,[A-Za-z0-9+/=\s]+$/i.test(d.foto)) ? d.foto : '';
      if (safeFoto) {
        photoContainer.innerHTML = `<img src="${escapeHTML(safeFoto)}" alt="Foto" class="w-full h-full object-cover rounded-2xl" />`;
      } else {
        const initial = (d.nome || resume.candidate_name || 'C').charAt(0).toUpperCase();
        photoContainer.innerHTML = `<span class="text-emerald-900 font-black">${escapeHTML(initial)}</span>`;
      }
    }

    // Montar corpo completo formatado
    if (bodyContent) {
      let html = '';

      // Contato & Localidade
      const contatos = [
        d.email ? `<span class="inline-flex items-center gap-1 font-semibold"><i data-lucide="mail" class="w-3.5 h-3.5 text-slate-400"></i>${escapeHTML(d.email)}</span>` : '',
        d.telefone ? `<span class="inline-flex items-center gap-1 font-semibold text-emerald-800"><i data-lucide="phone" class="w-3.5 h-3.5 text-emerald-600"></i>${escapeHTML(d.telefone)}</span>` : '',
        d.cidade ? `<span class="inline-flex items-center gap-1"><i data-lucide="map-pin" class="w-3.5 h-3.5 text-slate-400"></i>${escapeHTML([d.cidade, d.estado].filter(Boolean).join(' - '))}</span>` : '',
        d.linkedin ? `<a href="${escapeHTML(sanitizeUrl(d.linkedin))}" target="_blank" rel="noopener noreferrer" class="text-blue-600 hover:underline inline-flex items-center gap-1"><i data-lucide="linkedin" class="w-3.5 h-3.5"></i>LinkedIn</a>` : '',
        d.portfolio ? `<a href="${escapeHTML(sanitizeUrl(d.portfolio))}" target="_blank" rel="noopener noreferrer" class="text-blue-700 hover:underline inline-flex items-center gap-1"><i data-lucide="globe" class="w-3.5 h-3.5"></i>Portfólio</a>` : ''
      ].filter(Boolean).join(' • ');

      html += `
        <div class="p-3.5 rounded-2xl bg-slate-50 border border-slate-200 text-xs">
          <div class="font-bold text-slate-700 mb-1">Informações de Contato:</div>
          <div class="text-slate-600">${contatos || 'Sem dados de contato adicionais'}</div>
        </div>
      `;

      // Resumo Profissional / Objetivo
      if (d.resumoProfissional || d.objetivoProfissional) {
        html += `
          <div class="space-y-1">
            <h4 class="font-black text-slate-900 uppercase text-[11px] tracking-wide flex items-center gap-1.5 text-[#002776]">
              <i data-lucide="user-check" class="w-3.5 h-3.5"></i>
              Resumo & Objetivo Profissional
            </h4>
            <div class="p-3 rounded-xl bg-blue-50/50 border border-blue-100 text-slate-700 leading-relaxed text-xs">
              ${d.resumoProfissional ? `<p class="mb-1.5">${escapeHTML(d.resumoProfissional)}</p>` : ''}
              ${d.objetivoProfissional ? `<p class="text-slate-600 italic font-medium">Objetivo: ${escapeHTML(d.objetivoProfissional)}</p>` : ''}
            </div>
          </div>
        `;
      }

      // Experiências Profissionais
      if (Array.isArray(d.experiencias) && d.experiencias.length > 0) {
        html += `
          <div class="space-y-2">
            <h4 class="font-black text-slate-900 uppercase text-[11px] tracking-wide flex items-center gap-1.5 text-[#002776]">
              <i data-lucide="briefcase" class="w-3.5 h-3.5"></i>
              Experiências Profissionais (${d.experiencias.length})
            </h4>
            <div class="space-y-2">
              ${d.experiencias.map(exp => `
                <div class="p-3 rounded-xl bg-slate-50 border border-slate-200">
                  <div class="flex items-center justify-between flex-wrap gap-1">
                    <span class="font-black text-slate-900">${escapeHTML(exp.cargo || 'Cargo')}</span>
                    <span class="text-[10px] font-bold text-slate-500">${escapeHTML([exp.dataInicio, exp.atual ? 'Atual' : exp.dataTermino].filter(Boolean).join(' - '))}</span>
                  </div>
                  <div class="text-[11px] font-bold text-[#002776] mb-1">${escapeHTML(exp.empresa || 'Empresa')} ${exp.localidade ? `• ${escapeHTML(exp.localidade)}` : ''}</div>
                  ${exp.descricao ? `<p class="text-slate-600 text-[11px] leading-relaxed">${escapeHTML(exp.descricao)}</p>` : ''}
                </div>
              `).join('')}
            </div>
          </div>
        `;
      }

      // Formação Acadêmica
      if (Array.isArray(d.formacoes) && d.formacoes.length > 0) {
        html += `
          <div class="space-y-2">
            <h4 class="font-black text-slate-900 uppercase text-[11px] tracking-wide flex items-center gap-1.5 text-[#002776]">
              <i data-lucide="graduation-cap" class="w-3.5 h-3.5"></i>
              Formação Acadêmica (${d.formacoes.length})
            </h4>
            <div class="space-y-1.5">
              ${d.formacoes.map(f => `
                <div class="p-2.5 rounded-xl bg-slate-50 border border-slate-200 flex items-center justify-between flex-wrap gap-1">
                  <div>
                    <span class="font-bold text-slate-900 block">${escapeHTML(f.curso || 'Curso')}</span>
                    <span class="text-[11px] text-slate-500 font-medium">${escapeHTML(f.instituicao || 'Instituição')} • ${escapeHTML(f.grau || '')}</span>
                  </div>
                  <span class="text-[10px] font-bold text-slate-600 bg-white px-2 py-0.5 rounded-lg border border-slate-200">${escapeHTML(f.status || f.dataConclusao || '')}</span>
                </div>
              `).join('')}
            </div>
          </div>
        `;
      }

      // Cursos Complementares
      if (Array.isArray(d.cursos) && d.cursos.length > 0) {
        html += `
          <div class="space-y-2">
            <h4 class="font-black text-slate-900 uppercase text-[11px] tracking-wide flex items-center gap-1.5 text-[#002776]">
              <i data-lucide="award" class="w-3.5 h-3.5"></i>
              Cursos e Certificações (${d.cursos.length})
            </h4>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
              ${d.cursos.map(c => `
                <div class="p-2 rounded-xl bg-emerald-50/60 border border-emerald-200/80 text-[11px]">
                  <span class="font-black text-emerald-950 block">${escapeHTML(c.nome || 'Curso')}</span>
                  <span class="text-emerald-800 text-[10px] font-medium">${escapeHTML(c.instituicao || 'Plataforma')} ${c.cargaHoraria ? `• ${c.cargaHoraria}h` : ''}</span>
                </div>
              `).join('')}
            </div>
          </div>
        `;
      }

      // Habilidades em tags
      if (Array.isArray(d.habilidades) && d.habilidades.length > 0) {
        html += `
          <div class="space-y-1.5">
            <h4 class="font-black text-slate-900 uppercase text-[11px] tracking-wide flex items-center gap-1.5 text-[#002776]">
              <i data-lucide="check-circle-2" class="w-3.5 h-3.5"></i>
              Habilidades e Competências
            </h4>
            <div class="flex flex-wrap gap-1.5">
              ${d.habilidades.map(h => `
                <span class="px-2.5 py-1 rounded-lg bg-slate-100 text-slate-800 border border-slate-200 text-[11px] font-bold">
                  ${escapeHTML(h.nome || h)}
                </span>
              `).join('')}
            </div>
          </div>
        `;
      }

      bodyContent.innerHTML = html;
    }

    modal.classList.remove('hidden');
    if (window.lucide) window.lucide.createIcons();
  }

  function printResumeById(id) {
    viewResumeDetails(id).then(() => {
      setTimeout(() => {
        window.print();
      }, 300);
    });
  }

  async function deleteResumePrompt(id, name) {
    if (!state.token) return;
    if (state.userRole === 'viewer') {
      showToast('Seu perfil de Visualizador possui permissão apenas de leitura. Operações de exclusão não são permitidas.', 'error');
      return;
    }
    if (!(await vptConfirm(`Tem certeza de que deseja excluir o currículo de "${name}"? Esta ação removerá o registro permanentemente.`, 'Excluir currículo', 'danger'))) {
      return;
    }

    try {
      const res = await fetch(`${API_BASE}/resumes.php?action=delete&id=${id}`, {
        method: 'POST',
        headers: { 'Authorization': `Bearer ${state.token}` }
      });
      if (!res.ok) throw new Error('Falha ao excluir o currículo.');
      const data = await res.json();
      if (data && data.success) {
        showToast('Currículo excluído com sucesso.', 'success');
        const modal = document.getElementById('admin-resume-modal');
        if (modal && !modal.classList.contains('hidden')) {
          modal.classList.add('hidden');
        }
        fetchResumesData(state.resumesPage);
      }
    } catch (err) {
      showToast(err.message || 'Erro ao excluir currículo.', 'error');
    }
  }

  function setupResumesHandlers() {
    const refreshBtn = document.getElementById('btn-refresh-resumes');
    const exportCsvBtn = document.getElementById('btn-export-resumes-csv');
    const searchInput = document.getElementById('search-resumes-input');
    const filterTpl = document.getElementById('filter-resumes-template');
    const filterPhoto = document.getElementById('filter-resumes-photo');
    const clearFiltersBtn = document.getElementById('btn-clear-resumes-filters');

    const prevPageBtn = document.getElementById('btn-prev-resumes-page');
    const nextPageBtn = document.getElementById('btn-next-resumes-page');

    const modal = document.getElementById('admin-resume-modal');
    const closeModalBtn = document.getElementById('close-admin-resume-modal-btn');
    const modalCloseBtn = document.getElementById('btn-modal-close-resume');
    const modalPrintBtn = document.getElementById('btn-modal-print-resume');
    const modalDeleteBtn = document.getElementById('btn-modal-delete-resume');

    if (refreshBtn) {
      refreshBtn.addEventListener('click', () => {
        fetchResumesData(state.resumesPage);
      });
    }

    if (exportCsvBtn) {
      exportCsvBtn.addEventListener('click', () => {
        if (!state.token) return;
        downloadWithAuth(`${API_BASE}/resumes.php?action=export_csv`, 'curriculos_cadastrados.csv');
      });
    }

    let searchTimer = null;
    if (searchInput) {
      searchInput.addEventListener('input', () => {
        clearTimeout(searchTimer);
        searchTimer = setTimeout(() => {
          fetchResumesData(1);
        }, 350);
      });
    }

    if (filterTpl) {
      filterTpl.addEventListener('change', () => fetchResumesData(1));
    }

    if (filterPhoto) {
      filterPhoto.addEventListener('change', () => fetchResumesData(1));
    }

    if (clearFiltersBtn) {
      clearFiltersBtn.addEventListener('click', () => {
        if (searchInput) searchInput.value = '';
        if (filterTpl) filterTpl.value = 'all';
        if (filterPhoto) filterPhoto.value = 'all';
        fetchResumesData(1);
      });
    }

    if (prevPageBtn) {
      prevPageBtn.addEventListener('click', () => {
        if (state.resumesPage > 1) {
          fetchResumesData(state.resumesPage - 1);
        }
      });
    }

    if (nextPageBtn) {
      nextPageBtn.addEventListener('click', () => {
        if (state.resumesPage < state.resumesTotalPages) {
          fetchResumesData(state.resumesPage + 1);
        }
      });
    }

    // Modal Handlers
    function closeModal() {
      if (modal) modal.classList.add('hidden');
      state.activeViewingResume = null;
    }

    if (closeModalBtn) closeModalBtn.addEventListener('click', closeModal);
    if (modalCloseBtn) modalCloseBtn.addEventListener('click', closeModal);
    if (modal) {
      modal.addEventListener('click', (e) => {
        if (e.target === modal) closeModal();
      });
    }

    if (modalPrintBtn) {
      modalPrintBtn.addEventListener('click', () => {
        window.print();
      });
    }

    if (modalDeleteBtn) {
      modalDeleteBtn.addEventListener('click', () => {
        if (state.activeViewingResume && state.activeViewingResume.id) {
          deleteResumePrompt(state.activeViewingResume.id, state.activeViewingResume.candidate_name);
        }
      });
    }
  }

  // 9. INICIALIZADOR GERAL
  // ==========================================
  document.addEventListener('DOMContentLoaded', () => {
    setupAuthHandlers();
    setupTabNavigation();
    setupCourseModalHandlers();
    setupCourseLinksMonitor();
    setupStudentHandlers();
    window.fetchResumesData = fetchResumesData;
    setupResumesHandlers();
    setupCurationHandlers();
    setupInstitutionsReportHandlers();
    setupSecurityHandlers();
    setupAnnouncementAdmin();
    setupBackupAdmin();
    setupJobsAdminHandlers();
    setupBlogAdminHandlers();
    checkAuthSession();
    if (window.lucide && typeof window.lucide.createIcons === 'function') {
      window.lucide.createIcons();
    }
  });


  function fetchAdminNewsletterData(...args) { return window.VPTAdmin?.fetchAdminNewsletterData?.(...args); }
  function fetchAdminPushData(...args) { return window.VPTAdmin?.fetchAdminPushData?.(...args); }
})();

