/**
 * Módulo de Administração de Usuários & Permissões Granulares
 * Portal Você Pode Tudo — Painel Administrativo
 */
(function () {
  'use strict';

  const usersState = {
    list: [],
    catalog: {},
    presets: {},
    currentUserId: 0,
    loaded: false
  };

  function getCtx() {
    return window.VptAdmin || {};
  }

  function esc(val) {
    const ctx = getCtx();
    if (typeof ctx.escapeHtml === 'function') return ctx.escapeHtml(val);
    return String(val ?? '').replace(/[&<>"']/g, (m) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[m]));
  }

  function toast(msg, type = 'info') {
    const ctx = getCtx();
    if (typeof ctx.showToast === 'function') ctx.showToast(msg, type);
  }

  function authHeaders(isJson = true) {
    const token = getCtx().state?.token || localStorage.getItem('vpt_admin_token') || sessionStorage.getItem('vpt_auth_token') || '';
    const h = { 'Authorization': `Bearer ${token}` };
    if (isJson) h['Content-Type'] = 'application/json';
    return h;
  }

  function canManage(action) {
    const ctx = getCtx();
    if (typeof ctx.hasPermission === 'function') {
      return ctx.hasPermission('users', action);
    }
    return ctx.state?.userRole === 'admin' || ctx.state?.userRole === 'super_admin';
  }

  const ROLE_LABELS = {
    super_admin: { label: 'Super Admin', cls: 'bg-emerald-100 text-emerald-900 border-emerald-300' },
    admin: { label: 'Administrador', cls: 'bg-blue-100 text-[#002776] border-blue-300' },
    editor: { label: 'Editor', cls: 'bg-indigo-100 text-indigo-900 border-indigo-300' },
    moderator: { label: 'Moderador', cls: 'bg-cyan-100 text-cyan-900 border-cyan-300' },
    viewer: { label: 'Visualizador', cls: 'bg-amber-100 text-amber-900 border-amber-300' },
    custom: { label: 'Personalizado', cls: 'bg-slate-100 text-slate-800 border-slate-300' }
  };

  function summarizePermissions(perms) {
    if (!perms || typeof perms !== 'object') return 'Sem permissões';
    let modulesView = 0;
    let totalModules = Object.keys(usersState.catalog).length || Object.keys(perms).length;
    let writeActions = 0;
    Object.values(perms).forEach((actions) => {
      if (!actions || typeof actions !== 'object') return;
      if (actions.view) modulesView++;
      Object.entries(actions).forEach(([k, v]) => {
        if (k !== 'view' && v) writeActions++;
      });
    });
    if (modulesView === totalModules && writeActions > 0) {
      return `Acesso amplo (${modulesView}/${totalModules} módulos)`;
    }
    if (writeActions === 0) {
      return `Somente leitura (${modulesView}/${totalModules} módulos)`;
    }
    return `${modulesView}/${totalModules} módulos • ${writeActions} ações de gestão`;
  }

  function formatDateTime(val) {
    if (!val) return '—';
    const d = new Date(String(val).replace(' ', 'T'));
    if (Number.isNaN(d.getTime())) return esc(val);
    return d.toLocaleString('pt-BR', { dateStyle: 'short', timeStyle: 'short' });
  }

  async function fetchAdminUsersData() {
    const tbody = document.getElementById('admin-users-table-body');
    if (!canManage('view')) {
      if (tbody) tbody.innerHTML = '<tr><td colspan="5" class="p-8 text-center text-slate-400">Sem permissão para visualizar usuários.</td></tr>';
      return;
    }

    const apiBase = getCtx().API_BASE || './api';
    try {
      const res = await fetch(`${apiBase}/admin_users.php?action=list&t=${Date.now()}`, {
        headers: authHeaders(false)
      });
      const data = await res.json();
      if (!res.ok || !data.success) {
        throw new Error(data.message || 'Erro ao carregar usuários.');
      }

      usersState.list = data.users || [];
      usersState.catalog = data.catalog || {};
      usersState.presets = data.presets || {};
      usersState.currentUserId = Number(data.current_user_id || 0);
      usersState.loaded = true;

      updateUsersKPIs();
      renderUsersTable();
    } catch (err) {
      if (tbody) {
        tbody.innerHTML = `<tr><td colspan="5" class="p-8 text-center text-rose-600 font-bold">${esc(err.message)}</td></tr>`;
      }
    }
  }

  function updateUsersKPIs() {
    const list = usersState.list;
    const total = list.length;
    const active = list.filter((u) => u.is_active && !u.is_expired).length;
    const inactive = total - active;
    const with2fa = list.filter((u) => u.totp_enabled).length;

    const setTxt = (id, val) => {
      const el = document.getElementById(id);
      if (el) el.textContent = String(val);
    };
    setTxt('users-kpi-total', total);
    setTxt('users-kpi-active', active);
    setTxt('users-kpi-inactive', inactive);
    setTxt('users-kpi-2fa', with2fa);
    setTxt('badge-total-users', total);
    setTxt('badge-total-users-mobile', total);
  }

  function renderUsersTable() {
    const tbody = document.getElementById('admin-users-table-body');
    if (!tbody) return;

    const search = (document.getElementById('input-search-users')?.value || '').trim().toLowerCase();
    const statusFilter = document.getElementById('filter-users-status')?.value || 'all';
    const canEdit = canManage('create_edit');
    const canDelete = canManage('delete');

    const filtered = usersState.list.filter((u) => {
      const isEffectivelyActive = u.is_active && !u.is_expired;
      if (statusFilter === 'active' && !isEffectivelyActive) return false;
      if (statusFilter === 'inactive' && isEffectivelyActive) return false;
      if (search) {
        const hay = `${u.username} ${u.full_name} ${u.email} ${u.role}`.toLowerCase();
        if (!hay.includes(search)) return false;
      }
      return true;
    });

    if (filtered.length === 0) {
      tbody.innerHTML = '<tr><td colspan="5" class="p-8 text-center text-slate-400 font-medium">Nenhum usuário encontrado com os filtros atuais.</td></tr>';
      return;
    }

    tbody.innerHTML = filtered.map((u) => {
      const roleMeta = ROLE_LABELS[u.role] || ROLE_LABELS.custom;
      const isSelf = u.id === usersState.currentUserId;

      let statusBadge = '<span class="px-2 py-0.5 rounded-full text-[10px] font-black bg-emerald-100 text-emerald-800 border border-emerald-200">Ativo</span>';
      if (!u.is_active) {
        statusBadge = '<span class="px-2 py-0.5 rounded-full text-[10px] font-black bg-rose-100 text-rose-800 border border-rose-200">Suspenso</span>';
      } else if (u.is_expired) {
        statusBadge = '<span class="px-2 py-0.5 rounded-full text-[10px] font-black bg-amber-100 text-amber-900 border border-amber-300">Expirado</span>';
      }

      const expInfo = u.expires_at ? `<div class="text-[10px] text-slate-500 mt-1">Expira: ${formatDateTime(u.expires_at)}</div>` : '<div class="text-[10px] text-slate-400 mt-1">Sem expiração</div>';
      const twoFaBadge = u.totp_enabled
        ? '<span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">2FA Ativo</span>'
        : '<span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold bg-slate-100 text-slate-500">Sem 2FA</span>';

      const avatarHtml = u.avatar_url
        ? `<img src="${esc(u.avatar_url)}" alt="${esc(u.full_name || u.username)}" class="w-8 h-8 rounded-xl object-cover border border-slate-200 flex-shrink-0">`
        : `<div class="w-8 h-8 rounded-xl bg-[#002776]/10 text-[#002776] font-black flex items-center justify-center uppercase text-xs flex-shrink-0">${esc((u.first_name || u.full_name || u.username || '?').slice(0, 2))}</div>`;
      const roleSubtitle = [u.job_title, u.department].filter(Boolean).join(' • ');

      return `
        <tr class="hover:bg-slate-50/80 transition-colors">
          <td class="p-3.5">
            <div class="flex items-center gap-2">
              ${avatarHtml}
              <div class="min-w-0">
                <div class="font-black text-slate-900 flex items-center gap-1.5 flex-wrap">
                  <span>${esc(u.username)}</span>
                  ${u.is_protected ? '<span class="px-1.5 py-0.2 rounded-md text-[9px] font-black bg-slate-900 text-white">OFICIAL</span>' : ''}
                  ${isSelf ? '<span class="px-1.5 py-0.2 rounded-md text-[9px] font-black bg-blue-100 text-[#002776]">VOCÊ</span>' : ''}
                </div>
                <div class="text-[11px] text-slate-600 truncate">${esc(u.full_name || u.username)}${u.email ? ` • ${esc(u.email)}` : ''}</div>
                ${roleSubtitle ? `<div class="text-[10px] font-semibold text-slate-400 truncate">${esc(roleSubtitle)}</div>` : ''}
              </div>
            </div>
          </td>
          <td class="p-3.5">
            <span class="inline-block px-2 py-0.5 rounded-lg text-[10px] font-black border ${roleMeta.cls}">${esc(roleMeta.label)}</span>
            <div class="text-[11px] text-slate-500 mt-1">${esc(summarizePermissions(u.permissions))}</div>
          </td>
          <td class="p-3.5">
            ${statusBadge}
            ${expInfo}
          </td>
          <td class="p-3.5">
            <div class="flex items-center gap-1.5 flex-wrap">
              ${twoFaBadge}
              ${u.must_change_password ? '<span class="px-1.5 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 text-amber-900">Trocar senha</span>' : ''}
            </div>
            <div class="text-[10px] text-slate-500 mt-1">Último login: ${formatDateTime(u.last_login_at)}${u.last_login_ip ? ` (${esc(u.last_login_ip)})` : ''}</div>
          </td>
          <td class="p-3.5 text-right">
            <div class="inline-flex items-center justify-end gap-1.5 flex-wrap">
              ${isSelf ? `<button type="button" data-user-action="my_profile" data-user-id="${u.id}" title="Alterar minhas próprias informações" class="px-2.5 py-1.5 rounded-xl bg-emerald-50 hover:bg-emerald-100 text-emerald-800 border border-emerald-200 text-[11px] font-bold cursor-pointer">Meu Perfil</button>` : ''}
              ${canEdit ? `
                <button type="button" data-user-action="edit" data-user-id="${u.id}" title="Editar usuário e permissões" class="px-2.5 py-1.5 rounded-xl bg-blue-50 hover:bg-blue-100 text-[#002776] border border-blue-200 text-[11px] font-bold cursor-pointer">Editar</button>
                ${!u.is_protected && !isSelf ? `
                  <button type="button" data-user-action="toggle" data-user-id="${u.id}" title="${u.is_active ? 'Suspender acesso' : 'Reativar acesso'}" class="px-2.5 py-1.5 rounded-xl ${u.is_active ? 'bg-amber-50 hover:bg-amber-100 text-amber-800 border-amber-200' : 'bg-emerald-50 hover:bg-emerald-100 text-emerald-800 border-emerald-200'} border text-[11px] font-bold cursor-pointer">${u.is_active ? 'Suspender' : 'Ativar'}</button>
                ` : ''}
                <button type="button" data-user-action="revoke" data-user-id="${u.id}" title="Encerrar todas as sessões ativas" class="px-2.5 py-1.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 border border-slate-200 text-[11px] font-bold cursor-pointer">Derrubar Sessão</button>
                ${u.totp_enabled ? `<button type="button" data-user-action="reset2fa" data-user-id="${u.id}" title="Resetar 2FA" class="px-2.5 py-1.5 rounded-xl bg-orange-50 hover:bg-orange-100 text-orange-800 border border-orange-200 text-[11px] font-bold cursor-pointer">Reset 2FA</button>` : ''}
              ` : ''}
              ${canDelete && !u.is_protected && !isSelf ? `
                <button type="button" data-user-action="delete" data-user-id="${u.id}" title="Excluir usuário" class="px-2.5 py-1.5 rounded-xl bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 text-[11px] font-bold cursor-pointer">Excluir</button>
              ` : ''}
            </div>
          </td>
        </tr>
      `;
    }).join('');
  }

  function renderPermissionsMatrix(matrix, lockedAll = false) {
    const container = document.getElementById('user-permissions-matrix-container');
    if (!container) return;

    const groups = {};
    Object.entries(usersState.catalog).forEach(([modKey, meta]) => {
      const grp = meta.group || 'Geral';
      if (!groups[grp]) groups[grp] = [];
      groups[grp].push({ key: modKey, ...meta });
    });

    container.innerHTML = Object.entries(groups).map(([groupName, mods]) => `
      <div class="border border-slate-200 rounded-xl overflow-hidden">
        <div class="bg-slate-100 px-3 py-1.5 text-[10px] font-black uppercase tracking-wider text-slate-600">${esc(groupName)}</div>
        <div class="divide-y divide-slate-100">
          ${mods.map((mod) => {
            const modPerms = (matrix && matrix[mod.key]) || {};
            return `
              <div class="p-2.5 flex flex-col sm:flex-row sm:items-center justify-between gap-2 hover:bg-slate-50/70">
                <div class="text-xs font-bold text-slate-800">${esc(mod.label)}</div>
                <div class="flex flex-wrap items-center gap-3">
                  ${Object.entries(mod.actions || {}).map(([actKey, actLabel]) => {
                    const checked = lockedAll ? true : !!modPerms[actKey];
                    return `
                      <label class="inline-flex items-center gap-1.5 text-[11px] font-semibold text-slate-700 cursor-pointer">
                        <input
                          type="checkbox"
                          class="perm-matrix-cb w-3.5 h-3.5 rounded text-[#002776]"
                          data-module="${esc(mod.key)}"
                          data-action="${esc(actKey)}"
                          ${checked ? 'checked' : ''}
                          ${lockedAll ? 'disabled' : ''}
                        >
                        <span>${esc(actLabel)}</span>
                      </label>
                    `;
                  }).join('')}
                </div>
              </div>
            `;
          }).join('')}
        </div>
      </div>
    `).join('');
  }

  function collectPermissionsFromMatrix() {
    const matrix = {};
    Object.keys(usersState.catalog).forEach((m) => { matrix[m] = {}; });
    document.querySelectorAll('#user-permissions-matrix-container .perm-matrix-cb').forEach((cb) => {
      const mod = cb.getAttribute('data-module');
      const act = cb.getAttribute('data-action');
      if (mod && act) {
        if (!matrix[mod]) matrix[mod] = {};
        matrix[mod][act] = cb.checked;
      }
    });
    return matrix;
  }

  function splitFullName(fullName, username) {
    const raw = String(fullName || '').trim();
    if (!raw || raw === username) return { first: '', last: '' };
    const idx = raw.indexOf(' ');
    if (idx === -1) return { first: raw, last: '' };
    return { first: raw.slice(0, idx).trim(), last: raw.slice(idx + 1).trim() };
  }

  function openUserModal(user = null) {
    const modal = document.getElementById('admin-user-modal');
    if (!modal) return;

    const isEdit = Boolean(user);
    const isProtected = Boolean(user && user.is_protected);

    document.getElementById('admin-user-modal-title').innerHTML = `
      <i data-lucide="user-cog" class="w-5 h-5 text-[#002776]"></i>
      <span>${isEdit ? `Editar Usuário: ${esc(user.username)}` : 'Novo Usuário Administrativo'}</span>
    `;

    document.getElementById('user-form-id').value = isEdit ? String(user.id) : '';
    const usernameEl = document.getElementById('user-form-username');
    usernameEl.value = isEdit ? user.username : '';
    usernameEl.readOnly = isProtected;

    const derived = isEdit ? splitFullName(user.full_name, user.username) : { first: '', last: '' };
    document.getElementById('user-form-firstname').value = isEdit ? (user.first_name || derived.first) : '';
    document.getElementById('user-form-lastname').value = isEdit ? (user.last_name || derived.last) : '';
    document.getElementById('user-form-email').value = isEdit ? (user.email || '') : '';
    document.getElementById('user-form-jobtitle').value = isEdit ? (user.job_title || '') : '';
    document.getElementById('user-form-department').value = isEdit ? (user.department || '') : '';
    document.getElementById('user-form-phone').value = isEdit ? (user.phone || '') : '';
    document.getElementById('user-form-linkedin').value = isEdit ? (user.linkedin_url || '') : '';
    document.getElementById('user-form-avatar').value = isEdit ? (user.avatar_url || '') : '';
    document.getElementById('user-form-bio').value = isEdit ? (user.bio || '') : '';

    const passEl = document.getElementById('user-form-password');
    const passLabel = document.getElementById('user-form-password-label');
    passEl.value = '';
    passEl.required = !isEdit;
    passLabel.textContent = isEdit ? 'Nova Senha (deixe em branco para manter)' : 'Senha Inicial (mín. 8 caracteres) *';

    const expEl = document.getElementById('user-form-expires');
    expEl.value = (isEdit && user.expires_at) ? String(user.expires_at).replace(' ', 'T').slice(0, 16) : '';
    expEl.disabled = isProtected;

    const roleEl = document.getElementById('user-form-role');
    roleEl.value = isEdit ? (user.role || 'custom') : 'editor';
    roleEl.disabled = isProtected;

    const activeEl = document.getElementById('user-form-active');
    activeEl.checked = isEdit ? Boolean(user.is_active) : true;
    activeEl.disabled = isProtected;

    document.getElementById('user-form-must-change').checked = isEdit ? Boolean(user.must_change_password) : false;
    document.getElementById('user-form-notes').value = isEdit ? (user.notes || '') : '';

    const invWrap = document.getElementById('user-form-invalidate-wrap');
    const invEl = document.getElementById('user-form-invalidate');
    if (invWrap && invEl) {
      invEl.checked = false;
      invWrap.classList.toggle('hidden', !isEdit);
    }

    const errEl = document.getElementById('user-form-error');
    if (errEl) {
      errEl.textContent = '';
      errEl.classList.add('hidden');
    }

    const initialMatrix = isEdit
      ? user.permissions
      : (usersState.presets[roleEl.value]?.permissions || {});
    renderPermissionsMatrix(initialMatrix, isProtected || roleEl.value === 'super_admin');

    modal.classList.remove('hidden');
    if (window.lucide) window.lucide.createIcons();
  }

  function closeUserModal() {
    const modal = document.getElementById('admin-user-modal');
    if (modal) modal.classList.add('hidden');
  }

  function updateMyProfileAvatarPreview() {
    const preview = document.getElementById('my-profile-avatar-preview');
    if (!preview) return;
    const avatarUrl = (document.getElementById('my-profile-avatar')?.value || '').trim();
    const first = (document.getElementById('my-profile-firstname')?.value || '').trim();
    const last = (document.getElementById('my-profile-lastname')?.value || '').trim();
    const username = getCtx().state?.username || 'VP';
    const initials = ((first[0] || '') + (last[0] || '') || username.slice(0, 2)).toUpperCase();

    if (avatarUrl && (/^https?:\/\//i.test(avatarUrl) || /^(\/|\.\/)?[a-zA-Z0-9._/\-]+$/.test(avatarUrl))) {
      preview.innerHTML = `<img src="${esc(avatarUrl)}" alt="Avatar" class="w-full h-full object-cover" onerror="this.parentElement.textContent='${esc(initials)}'">`;
    } else {
      preview.textContent = initials;
    }
  }

  function updateBioCounter() {
    const bioEl = document.getElementById('my-profile-bio');
    const countEl = document.getElementById('my-profile-bio-count');
    if (bioEl && countEl) {
      countEl.textContent = `${bioEl.value.length}/1000`;
    }
  }

  function fillMyProfileForm(profile) {
    if (!profile) return;
    const derived = splitFullName(profile.full_name, profile.username);
    document.getElementById('my-profile-firstname').value = profile.first_name || derived.first;
    document.getElementById('my-profile-lastname').value = profile.last_name || derived.last;
    document.getElementById('my-profile-jobtitle').value = profile.job_title || '';
    document.getElementById('my-profile-department').value = profile.department || '';
    document.getElementById('my-profile-email').value = profile.email || '';
    document.getElementById('my-profile-phone').value = profile.phone || '';
    document.getElementById('my-profile-linkedin').value = profile.linkedin_url || '';
    document.getElementById('my-profile-avatar').value = profile.avatar_url || '';
    document.getElementById('my-profile-bio').value = profile.bio || '';

    const roleMeta = ROLE_LABELS[profile.role] || ROLE_LABELS.custom;
    const roleBadge = document.getElementById('my-profile-role-badge');
    if (roleBadge) {
      roleBadge.className = `px-2 py-0.5 rounded-lg text-[10px] font-black border ${roleMeta.cls}`;
      roleBadge.textContent = roleMeta.label;
    }

    const metaEl = document.getElementById('my-profile-account-meta');
    if (metaEl) {
      const parts = [`@${profile.username || getCtx().state?.username || 'admin'}`];
      if (profile.last_login_at) parts.push(`Último login: ${formatDateTime(profile.last_login_at)}`);
      metaEl.textContent = parts.join(' • ');
    }

    updateMyProfileAvatarPreview();
    updateBioCounter();
  }

  async function openMyProfileModal() {
    const modal = document.getElementById('admin-my-profile-modal');
    if (!modal) return;

    const errEl = document.getElementById('my-profile-error');
    if (errEl) {
      errEl.textContent = '';
      errEl.classList.add('hidden');
    }

    const cached = getCtx().state?.userProfile;
    if (cached) fillMyProfileForm(cached);

    modal.classList.remove('hidden');
    if (window.lucide) window.lucide.createIcons();

    const apiBase = getCtx().API_BASE || './api';
    try {
      const res = await fetch(`${apiBase}/admin_users.php?action=my_profile&t=${Date.now()}`, {
        headers: authHeaders(false)
      });
      const data = await res.json();
      if (res.ok && data.success && data.profile) {
        fillMyProfileForm(data.profile);
        if (typeof getCtx().syncUserProfileState === 'function') {
          getCtx().syncUserProfileState(data.profile);
        }
      }
    } catch (err) {
      // Mantém dados em memória caso offline
    }
  }

  function closeMyProfileModal() {
    const modal = document.getElementById('admin-my-profile-modal');
    if (modal) modal.classList.add('hidden');
  }

  async function postUserAction(action, payload) {
    const apiBase = getCtx().API_BASE || './api';
    const res = await fetch(`${apiBase}/admin_users.php?action=${encodeURIComponent(action)}`, {
      method: 'POST',
      headers: authHeaders(true),
      body: JSON.stringify(payload)
    });
    const data = await res.json();
    if (!res.ok || !data.success) {
      throw new Error(data.message || 'Falha ao executar ação.');
    }
    return data;
  }

  function bindEvents() {
    document.getElementById('btn-refresh-users')?.addEventListener('click', fetchAdminUsersData);
    document.getElementById('btn-open-my-profile')?.addEventListener('click', openMyProfileModal);
    document.getElementById('btn-close-my-profile')?.addEventListener('click', closeMyProfileModal);
    document.getElementById('btn-cancel-my-profile')?.addEventListener('click', closeMyProfileModal);
    document.getElementById('btn-my-profile-security')?.addEventListener('click', () => {
      closeMyProfileModal();
      document.getElementById('tab-btn-system')?.click();
    });
    document.getElementById('my-profile-avatar')?.addEventListener('input', updateMyProfileAvatarPreview);
    document.getElementById('my-profile-firstname')?.addEventListener('input', updateMyProfileAvatarPreview);
    document.getElementById('my-profile-lastname')?.addEventListener('input', updateMyProfileAvatarPreview);
    document.getElementById('my-profile-bio')?.addEventListener('input', updateBioCounter);

    document.getElementById('admin-my-profile-form')?.addEventListener('submit', async (e) => {
      e.preventDefault();
      const errEl = document.getElementById('my-profile-error');
      const saveBtn = document.getElementById('btn-save-my-profile');
      if (errEl) errEl.classList.add('hidden');

      const firstName = document.getElementById('my-profile-firstname').value.trim();
      const lastName = document.getElementById('my-profile-lastname').value.trim();
      const payload = {
        first_name: firstName,
        last_name: lastName,
        full_name: [firstName, lastName].filter(Boolean).join(' '),
        job_title: document.getElementById('my-profile-jobtitle').value.trim(),
        department: document.getElementById('my-profile-department').value.trim(),
        email: document.getElementById('my-profile-email').value.trim(),
        phone: document.getElementById('my-profile-phone').value.trim(),
        linkedin_url: document.getElementById('my-profile-linkedin').value.trim(),
        avatar_url: document.getElementById('my-profile-avatar').value.trim(),
        bio: document.getElementById('my-profile-bio').value.trim()
      };

      try {
        if (saveBtn) saveBtn.disabled = true;
        const res = await postUserAction('my_profile', payload);
        if (res.profile && typeof getCtx().syncUserProfileState === 'function') {
          getCtx().syncUserProfileState(res.profile);
        }
        toast(res.message || 'Perfil atualizado com sucesso!', 'success');
        closeMyProfileModal();
        if (usersState.loaded && canManage('view')) {
          await fetchAdminUsersData();
        }
      } catch (err) {
        if (errEl) {
          errEl.textContent = err.message;
          errEl.classList.remove('hidden');
        }
      } finally {
        if (saveBtn) saveBtn.disabled = false;
      }
    });

    document.getElementById('btn-open-create-user')?.addEventListener('click', () => openUserModal(null));
    document.getElementById('btn-close-user-modal')?.addEventListener('click', closeUserModal);
    document.getElementById('btn-cancel-user-modal')?.addEventListener('click', closeUserModal);
    document.getElementById('input-search-users')?.addEventListener('input', renderUsersTable);
    document.getElementById('filter-users-status')?.addEventListener('change', renderUsersTable);

    document.getElementById('user-form-role')?.addEventListener('change', (e) => {
      const val = e.target.value;
      if (val !== 'custom' && usersState.presets[val]) {
        renderPermissionsMatrix(usersState.presets[val].permissions, val === 'super_admin');
      } else if (val === 'custom') {
        renderPermissionsMatrix(collectPermissionsFromMatrix(), false);
      }
    });

    document.getElementById('btn-perm-all')?.addEventListener('click', () => {
      const all = {};
      Object.entries(usersState.catalog).forEach(([m, meta]) => {
        all[m] = {};
        Object.keys(meta.actions || {}).forEach((a) => { all[m][a] = true; });
      });
      document.getElementById('user-form-role').value = 'custom';
      renderPermissionsMatrix(all, false);
    });

    document.getElementById('btn-perm-readonly')?.addEventListener('click', () => {
      const ro = {};
      Object.entries(usersState.catalog).forEach(([m, meta]) => {
        ro[m] = {};
        Object.keys(meta.actions || {}).forEach((a) => { ro[m][a] = (a === 'view' && m !== 'users'); });
      });
      document.getElementById('user-form-role').value = 'viewer';
      renderPermissionsMatrix(ro, false);
    });

    document.getElementById('btn-perm-none')?.addEventListener('click', () => {
      document.getElementById('user-form-role').value = 'custom';
      renderPermissionsMatrix({}, false);
    });

    document.getElementById('user-permissions-matrix-container')?.addEventListener('change', (e) => {
      const cb = e.target.closest('.perm-matrix-cb');
      if (!cb) return;
      const mod = cb.getAttribute('data-module');
      const act = cb.getAttribute('data-action');
      const roleEl = document.getElementById('user-form-role');
      if (roleEl && roleEl.value !== 'custom') {
        roleEl.value = 'custom';
      }
      if (act !== 'view' && cb.checked) {
        const viewCb = document.querySelector(`#user-permissions-matrix-container .perm-matrix-cb[data-module="${mod}"][data-action="view"]`);
        if (viewCb) viewCb.checked = true;
      } else if (act === 'view' && !cb.checked) {
        document.querySelectorAll(`#user-permissions-matrix-container .perm-matrix-cb[data-module="${mod}"]`).forEach((other) => {
          if (other !== cb) other.checked = false;
        });
      }
    });

    document.getElementById('admin-user-form')?.addEventListener('submit', async (e) => {
      e.preventDefault();
      const errEl = document.getElementById('user-form-error');
      const saveBtn = document.getElementById('btn-save-user-modal');
      if (errEl) errEl.classList.add('hidden');

      const id = Number(document.getElementById('user-form-id').value || 0);
      const isEdit = id > 0;
      const firstName = document.getElementById('user-form-firstname').value.trim();
      const lastName = document.getElementById('user-form-lastname').value.trim();
      const payload = {
        id,
        username: document.getElementById('user-form-username').value.trim(),
        first_name: firstName,
        last_name: lastName,
        full_name: [firstName, lastName].filter(Boolean).join(' '),
        email: document.getElementById('user-form-email').value.trim(),
        job_title: document.getElementById('user-form-jobtitle').value.trim(),
        department: document.getElementById('user-form-department').value.trim(),
        phone: document.getElementById('user-form-phone').value.trim(),
        linkedin_url: document.getElementById('user-form-linkedin').value.trim(),
        avatar_url: document.getElementById('user-form-avatar').value.trim(),
        bio: document.getElementById('user-form-bio').value.trim(),
        password: document.getElementById('user-form-password').value,
        expires_at: document.getElementById('user-form-expires').value || null,
        role: document.getElementById('user-form-role').value,
        is_active: document.getElementById('user-form-active').checked,
        must_change_password: document.getElementById('user-form-must-change').checked,
        invalidate_sessions: document.getElementById('user-form-invalidate')?.checked || false,
        notes: document.getElementById('user-form-notes').value.trim(),
        permissions: collectPermissionsFromMatrix()
      };

      try {
        if (saveBtn) saveBtn.disabled = true;
        const res = await postUserAction(isEdit ? 'update' : 'create', payload);
        toast(res.message || 'Usuário salvo com sucesso!', 'success');
        closeUserModal();
        await fetchAdminUsersData();
      } catch (err) {
        if (errEl) {
          errEl.textContent = err.message;
          errEl.classList.remove('hidden');
        }
      } finally {
        if (saveBtn) saveBtn.disabled = false;
      }
    });

    document.getElementById('admin-users-table-body')?.addEventListener('click', async (e) => {
      const btn = e.target.closest('button[data-user-action]');
      if (!btn) return;
      const action = btn.getAttribute('data-user-action');
      const userId = Number(btn.getAttribute('data-user-id') || 0);
      const user = usersState.list.find((u) => u.id === userId);
      if (!user) return;

      if (action === 'my_profile') {
        openMyProfileModal();
        return;
      }

      if (action === 'edit') {
        openUserModal(user);
        return;
      }

      try {
        if (action === 'toggle') {
          const res = await postUserAction('toggle_status', { id: userId });
          toast(res.message, 'success');
        } else if (action === 'revoke') {
          if (!(await window.vptConfirm(`Encerrar todas as sessões ativas de "${user.username}"?`, 'Encerrar sessões', 'danger'))) return;
          const res = await postUserAction('revoke_sessions', { id: userId });
          toast(res.message, 'info');
        } else if (action === 'reset2fa') {
          if (!(await window.vptConfirm(`Remover a autenticação em duas etapas (2FA) de "${user.username}"?`, 'Remover 2FA', 'danger'))) return;
          const res = await postUserAction('reset_2fa', { id: userId });
          toast(res.message, 'info');
        } else if (action === 'delete') {
          if (!(await window.vptConfirm(`Excluir permanentemente o usuário "${user.username}"? Esta ação não pode ser desfeita.`, 'Excluir usuário', 'danger'))) return;
          const res = await postUserAction('delete', { id: userId });
          toast(res.message, 'success');
        }
        await fetchAdminUsersData();
      } catch (err) {
        toast(err.message, 'error');
      }
    });
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', bindEvents);
  } else {
    bindEvents();
  }

  window.fetchAdminUsersData = fetchAdminUsersData;
  window.openMyProfileModal = openMyProfileModal;
})();
