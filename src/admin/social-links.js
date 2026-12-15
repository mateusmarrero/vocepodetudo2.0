(function() {

  // =========================================================================
  // MÓDULO REDES SOCIAIS & AUTOPOST (LINKEDIN, INSTAGRAM, FACEBOOK)
  // =========================================================================
  const SOCIAL_API_BASE = window.location.protocol === 'file:'
    ? 'https://vocepodetudo.com/api'
    : './api';

  function socialEscapeHtml(str) {
    return String(str || '')
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#39;');
  }

  function socialNotify(msg, type = 'info') {
    if (typeof window.showToast === 'function') {
      window.showToast(msg, type);
      return;
    }
    const toast = document.getElementById('admin-toast');
    const toastMsg = document.getElementById('admin-toast-msg');
    if (toast && toastMsg) {
      toastMsg.textContent = msg;
      toast.classList.remove('hidden');
      setTimeout(() => toast.classList.add('hidden'), 4000);
    } else {
      console.log(`[Social ${type}]`, msg);
    }
  }

  function getSocialAdminToken() {
    try {
      return localStorage.getItem('vpt_admin_token')
        || sessionStorage.getItem('vpt_auth_token')
        || sessionStorage.getItem('vpt_admin_token')
        || '';
    } catch (e) {
      return '';
    }
  }

  function formatSocialStatusBadge(resObj) {
    if (!resObj || !resObj.status) return '<span class="text-slate-400">-</span>';
    if (resObj.status === 'ok') {
      return '<span class="px-2 py-0.5 rounded bg-emerald-100 text-emerald-800 text-[10px] font-black">Publicado</span>';
    }
    if (resObj.status === 'skipped') {
      return '<span class="px-2 py-0.5 rounded bg-slate-100 text-slate-500 text-[10px] font-bold">Inativo</span>';
    }
    return `<span class="px-2 py-0.5 rounded bg-rose-100 text-rose-800 text-[10px] font-black" title="${socialEscapeHtml(resObj.message || 'Erro')}">Erro: ${socialEscapeHtml(resObj.message || '')}</span>`;
  }

  async function fetchSocialAutopostConfig() {
    const token = getSocialAdminToken();
    try {
      const res = await fetch(`${SOCIAL_API_BASE}/social_autopost.php?action=get_config&t=${Date.now()}`, {
        headers: { 'Authorization': `Bearer ${token}` }
      });
      const data = await res.json();
      if (!data || !data.success) return;

      const c = data.config || {};
      const fb = c.facebook || {};
      const ig = c.instagram || {};
      const li = c.linkedin || {};

      const setVal = (id, val) => { const el = document.getElementById(id); if (el) el.value = val || ''; };
      const setChk = (id, val) => { const el = document.getElementById(id); if (el) el.checked = !!val; };
      const setTxt = (id, txt) => { const el = document.getElementById(id); if (el) el.textContent = txt || ''; };

      const formatExp = (n) => {
        if (!n.has_token) return null;
        if (n.days_remaining === null || n.days_remaining === undefined) return '';
        return ` • ${n.days_remaining}d restantes (até ${n.expires_at})`;
      };

      setChk('social-fb-enabled', fb.enabled);
      setVal('social-fb-page-id', fb.page_id);
      setVal('social-fb-token', '');
      setTxt('social-fb-token-status', fb.has_token ? `Token salvo: ${fb.token_masked}${formatExp(fb)}` : 'Nenhum token salvo');

      setChk('social-ig-enabled', ig.enabled);
      setVal('social-ig-user-id', ig.ig_user_id);
      setVal('social-ig-token', '');
      setTxt('social-ig-token-status', ig.has_token ? `Token salvo: ${ig.token_masked}${formatExp(ig)}` : 'Usará o token do Facebook se vazio');

      setChk('social-li-enabled', li.enabled);
      setVal('social-li-urn', li.author_urn);
      setVal('social-li-token', '');
      setTxt('social-li-token-status', li.has_token ? `Token salvo: ${li.token_masked}${formatExp(li)}` : 'Nenhum token salvo');

      // Alerta visual se alguma rede ativa estiver com token vencendo em <= 10 dias
      const expAlert = document.getElementById('social-token-expiry-alert');
      const expText = document.getElementById('social-token-expiry-text');
      const warnings = [];
      [['Facebook', fb], ['Instagram', ig], ['LinkedIn', li]].forEach(([name, obj]) => {
        if (obj.enabled && obj.has_token && typeof obj.days_remaining === 'number' && obj.days_remaining <= 10) {
          warnings.push(`${name}: ${obj.days_remaining} dia(s) restante(s) (vence em ${obj.expires_at})`);
        }
      });
      if (expAlert && expText) {
        if (warnings.length > 0) {
          expText.textContent = `⚠️ Atenção — Renove em breve seus tokens para evitar interrupções: ${warnings.join(' | ')}`;
          expAlert.classList.remove('hidden');
        } else {
          expAlert.classList.add('hidden');
        }
      }

      const tbody = document.getElementById('social-history-tbody');
      if (tbody) {
        const hist = Array.isArray(data.history) ? data.history : [];
        if (hist.length === 0) {
          tbody.innerHTML = '<tr><td colspan="6" class="py-4 text-center text-slate-400">Nenhuma postagem registrada ainda.</td></tr>';
        } else {
          tbody.innerHTML = hist.map(h => {
            let dt = '-';
            try {
              const d = new Date(h.timestamp);
              dt = d.toLocaleDateString('pt-BR', { day: '2-digit', month: '2-digit' }) + ' ' + d.toLocaleTimeString('pt-BR', { hour: '2-digit', minute: '2-digit' });
            } catch (e) {}
            const r = h.results || {};
            return `
              <tr class="hover:bg-slate-50">
                <td class="py-2 px-3 font-mono text-[11px] text-slate-500 whitespace-nowrap">${socialEscapeHtml(dt)}</td>
                <td class="py-2 px-3 uppercase text-[10px] font-black text-slate-600">${socialEscapeHtml(h.period || '-')}</td>
                <td class="py-2 px-3 text-slate-900 max-w-[240px] truncate" title="${socialEscapeHtml(h.course_title || '')}">${socialEscapeHtml(h.course_title || '-')}</td>
                <td class="py-2 px-3">${formatSocialStatusBadge(r.facebook)}</td>
                <td class="py-2 px-3">${formatSocialStatusBadge(r.instagram)}</td>
                <td class="py-2 px-3">${formatSocialStatusBadge(r.linkedin)}</td>
              </tr>
            `;
          }).join('');
        }
      }
    } catch (err) {
      console.warn('Erro ao carregar config de redes sociais:', err);
    }
  }
  window.fetchSocialAutopostConfig = fetchSocialAutopostConfig;

  const socialForm = document.getElementById('social-config-form');
  if (socialForm) {
    socialForm.addEventListener('submit', async (e) => {
      e.preventDefault();
      const token = getSocialAdminToken();
      const payload = {
        facebook: {
          enabled: document.getElementById('social-fb-enabled')?.checked || false,
          page_id: document.getElementById('social-fb-page-id')?.value.trim() || '',
          access_token: document.getElementById('social-fb-token')?.value.trim() || ''
        },
        instagram: {
          enabled: document.getElementById('social-ig-enabled')?.checked || false,
          ig_user_id: document.getElementById('social-ig-user-id')?.value.trim() || '',
          access_token: document.getElementById('social-ig-token')?.value.trim() || ''
        },
        linkedin: {
          enabled: document.getElementById('social-li-enabled')?.checked || false,
          author_urn: document.getElementById('social-li-urn')?.value.trim() || '',
          access_token: document.getElementById('social-li-token')?.value.trim() || ''
        }
      };

      try {
        const res = await fetch(`${SOCIAL_API_BASE}/social_autopost.php?action=save_config`, {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json',
            'Authorization': `Bearer ${token}`
          },
          body: JSON.stringify(payload)
        });
        const data = await res.json();
        if (data && data.success) {
          socialNotify('Credenciais salvas com segurança!', 'success');
          fetchSocialAutopostConfig();
        } else {
          socialNotify(data.error || 'Erro ao salvar.', 'error');
        }
      } catch (err) {
        socialNotify('Erro de conexão ao salvar.', 'error');
      }
    });
  }

  let lastSocialPreview = null;

  async function loadSocialPreviewAndRender() {
    const token = getSocialAdminToken();
    try {
      const res = await fetch(`${SOCIAL_API_BASE}/social_autopost.php?action=preview&t=${Date.now()}`, {
        headers: { 'Authorization': `Bearer ${token}` }
      });
      const data = await res.json();
      if (data && data.success && data.preview) {
        lastSocialPreview = { ...data.preview, reel_url: data.reel_url || '' };
        const box = document.getElementById('social-preview-box');
        const img = document.getElementById('social-preview-img');
        const cap = document.getElementById('social-preview-caption');
        const per = document.getElementById('social-preview-period');
        const waLink = document.getElementById('social-wa-share-link');
        const reelLink = document.getElementById('social-reel-download-link');
        const nativeBtn = document.getElementById('social-native-share-btn');

        if (img) img.src = data.preview.image_url;
        if (cap) cap.textContent = data.preview.caption;
        if (per) per.textContent = `Período: ${data.preview.period}${data.reel_url ? ' • Com Vídeo Reel' : ''}`;
        if (waLink) waLink.href = `https://wa.me/?text=${encodeURIComponent(data.preview.caption || '')}`;
        if (reelLink) {
          if (data.reel_url) {
            reelLink.href = data.reel_url;
            reelLink.classList.remove('hidden');
          } else {
            reelLink.classList.add('hidden');
          }
        }
        if (nativeBtn) {
          if (data.reel_url && typeof navigator !== 'undefined' && typeof navigator.share === 'function') {
            nativeBtn.classList.remove('hidden');
          } else {
            nativeBtn.classList.add('hidden');
          }
        }
        if (box) box.classList.remove('hidden');
        return lastSocialPreview;
      } else {
        socialNotify((data && data.error) || 'Não foi possível gerar prévia.', 'error');
      }
    } catch (err) {
      socialNotify('Erro ao gerar prévia.', 'error');
    }
    return null;
  }

  const socialPreviewBtn = document.getElementById('social-preview-btn');
  if (socialPreviewBtn) {
    socialPreviewBtn.addEventListener('click', loadSocialPreviewAndRender);
  }

  const socialWaQuickBtn = document.getElementById('social-whatsapp-quick-btn');
  if (socialWaQuickBtn) {
    socialWaQuickBtn.addEventListener('click', async () => {
      const preview = await loadSocialPreviewAndRender();
      const box = document.getElementById('social-preview-box');
      if (box) box.scrollIntoView({ behavior: 'smooth', block: 'center' });
      if (preview) {
        socialNotify('Post pronto! Copie a legenda, baixe o vídeo Reel ou envie direto pelo WhatsApp.', 'success');
      }
    });
  }

  const socialCopyCapBtn = document.getElementById('social-copy-caption-btn');
  if (socialCopyCapBtn) {
    socialCopyCapBtn.addEventListener('click', async () => {
      const text = lastSocialPreview?.caption || document.getElementById('social-preview-caption')?.textContent || '';
      if (!text) return;
      try {
        await navigator.clipboard.writeText(text);
        socialNotify('Legenda copiada! Agora cole no Status do WhatsApp.', 'success');
      } catch {
        socialNotify('Não foi possível copiar automaticamente. Selecione o texto da prévia.', 'info');
      }
    });
  }

  const socialNativeShareBtn = document.getElementById('social-native-share-btn');
  if (socialNativeShareBtn) {
    socialNativeShareBtn.addEventListener('click', async () => {
      if (!lastSocialPreview?.reel_url) return;
      socialNativeShareBtn.disabled = true;
      socialNativeShareBtn.textContent = 'Preparando vídeo...';
      try {
        const resp = await fetch(lastSocialPreview.reel_url);
        const blob = await resp.blob();
        const file = new File([blob], 'vocepodetudo-status.mp4', { type: 'video/mp4' });
        if (navigator.canShare && navigator.canShare({ files: [file] })) {
          await navigator.share({
            files: [file],
            title: 'Você Pode Tudo',
            text: lastSocialPreview.caption || ''
          });
        } else {
          window.open(`https://wa.me/?text=${encodeURIComponent(lastSocialPreview.caption || '')}`, '_blank', 'noopener');
        }
      } catch (err) {
        if (err && err.name !== 'AbortError') {
          socialNotify('Use "Baixar Vídeo Reel (MP4)" para publicar no Status.', 'info');
        }
      } finally {
        socialNativeShareBtn.disabled = false;
        socialNativeShareBtn.textContent = 'Enviar Vídeo p/ Status (Celular)';
      }
    });
  }

  const socialTestBtn = document.getElementById('social-test-post-btn');
  if (socialTestBtn) {
    socialTestBtn.addEventListener('click', async () => {
      const token = getSocialAdminToken();
      socialTestBtn.disabled = true;
      socialTestBtn.textContent = 'Publicando...';
      try {
        const res = await fetch(`${SOCIAL_API_BASE}/social_autopost.php?action=test_post&t=${Date.now()}`, {
          method: 'POST',
          headers: { 'Authorization': `Bearer ${token}` }
        });
        const data = await res.json();
        if (data && data.success) {
          const msg = data.published_any
            ? `Publicado com sucesso: ${data.course_title}`
            : `Execução concluída (verifique status no histórico): ${data.course_title}`;
          socialNotify(msg, data.published_any ? 'success' : 'info');
          fetchSocialAutopostConfig();
        } else {
          socialNotify((data && data.error) || 'Erro ao publicar.', 'error');
        }
      } catch (err) {
        socialNotify('Erro ao conectar ao publicador.', 'error');
      } finally {
        socialTestBtn.disabled = false;
        socialTestBtn.textContent = 'Publicar Agora (Teste)';
      }
    });
  }

  // =========================================================================
  // MÓDULO VERIFICADOR DE LINKS DOS CURSOS (LINK CHECKER)
  // =========================================================================
  function renderLinkCheckerReport(rep) {
    const sumEl = document.getElementById('link-checker-summary');
    const listWrap = document.getElementById('link-checker-broken-list');
    const tbody = document.getElementById('link-checker-broken-tbody');
    if (!sumEl) return;

    if (!rep) {
      sumEl.textContent = 'Nenhuma verificação executada ainda. Clique em "Verificar Links Agora".';
      if (listWrap) listWrap.classList.add('hidden');
      return;
    }

    let dt = rep.checked_at || '';
    try { dt = new Date(rep.checked_at).toLocaleString('pt-BR'); } catch (e) {}
    sumEl.innerHTML = `Última verificação: <strong>${socialEscapeHtml(dt)}</strong> • Total: <strong>${Number(rep.total_courses || 0)}</strong> cursos • <span class="text-emerald-700">${Number(rep.ok_courses || 0)} OK</span> • <span class="${rep.broken_count > 0 ? 'text-rose-600' : 'text-emerald-700'}">${Number(rep.broken_count || 0)} com erro</span>`;

    if (listWrap && tbody) {
      const broken = Array.isArray(rep.broken) ? rep.broken : [];
      if (broken.length === 0) {
        listWrap.classList.add('hidden');
      } else {
        tbody.innerHTML = broken.map(b => `
          <tr>
            <td class="py-2 px-3 font-bold text-slate-900">${socialEscapeHtml(b.title)}</td>
            <td class="py-2 px-3 text-slate-600">${socialEscapeHtml(b.provider)}</td>
            <td class="py-2 px-3 text-rose-600 font-black">${socialEscapeHtml(b.error)}</td>
            <td class="py-2 px-3 text-blue-700 truncate max-w-[200px]"><a href="${socialEscapeHtml(b.url)}" target="_blank" rel="noopener noreferrer" class="hover:underline">${socialEscapeHtml(b.url)}</a></td>
          </tr>
        `).join('');
        listWrap.classList.remove('hidden');
      }
    }
  }

  async function fetchLinkCheckerReport() {
    try {
      const res = await fetch(`${SOCIAL_API_BASE}/check_course_links.php?action=report&t=${Date.now()}`, {
        headers: { 'Authorization': `Bearer ${getSocialAdminToken()}` }
      });
      const data = await res.json();
      if (data && data.success) renderLinkCheckerReport(data.report);
    } catch (e) {}
  }
  window.fetchLinkCheckerReport = fetchLinkCheckerReport;

  const runLinkCheckerBtn = document.getElementById('run-link-checker-btn');
  if (runLinkCheckerBtn) {
    runLinkCheckerBtn.addEventListener('click', async () => {
      runLinkCheckerBtn.disabled = true;
      runLinkCheckerBtn.textContent = 'Verificando URLs...';
      try {
        const res = await fetch(`${SOCIAL_API_BASE}/check_course_links.php?action=run&t=${Date.now()}`, {
          headers: { 'Authorization': `Bearer ${getSocialAdminToken()}` }
        });
        const data = await res.json();
        if (data && data.success) {
          renderLinkCheckerReport(data.report);
          socialNotify(`Verificação concluída: ${data.report.broken_count} links com erro.`, data.report.broken_count > 0 ? 'warning' : 'success');
        }
      } catch (e) {
        socialNotify('Erro ao verificar links.', 'error');
      } finally {
        runLinkCheckerBtn.disabled = false;
        runLinkCheckerBtn.textContent = 'Verificar Links Agora';
      }
    });
  }

})();
