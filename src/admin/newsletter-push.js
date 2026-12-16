(function() {
  const { API_BASE, state, escapeHTML, sanitizeUrl, showToast, downloadWithAuth } = window.VPTAdmin;
  const escapeHtml = escapeHTML;

  // ==========================================
  // GESTÃO DA BASE DE NEWSLETTER (ADMIN)
  // ==========================================
  async function fetchAdminNewsletterData() {
    const tbody = document.getElementById('newsletter-table-body');
    const badge = document.getElementById('badge-total-newsletter');
    const countBadge = document.getElementById('newsletter-count-badge');

    try {
      const token = state.token || localStorage.getItem('vpt_admin_token') || sessionStorage.getItem('vpt_auth_token');
      const res = await fetch(`${API_BASE}/newsletter.php`, {
        headers: {
          'Authorization': `Bearer ${token}`
        }
      });
      const data = await res.json();

      if (res.ok && data.success && Array.isArray(data.subscribers)) {
        const subs = data.subscribers;
        if (badge) badge.textContent = subs.length;
        if (countBadge) countBadge.textContent = `${subs.length} inscritos`;

        if (!tbody) return;

        if (subs.length === 0) {
          tbody.innerHTML = `
            <tr>
              <td colspan="6" class="text-center py-8 text-slate-400 font-medium">
                Nenhum inscrito registrado na newsletter até o momento.
              </td>
            </tr>`;
          return;
        }

        tbody.innerHTML = subs.map((s, idx) => `
          <tr class="hover:bg-slate-50 transition-colors">
            <td class="py-3 px-4 font-bold text-slate-400">${idx + 1}</td>
            <td class="py-3 px-4 font-black text-slate-900">${escapeHtml(s.email)}</td>
            <td class="py-3 px-4">
              <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-slate-100 text-slate-700">
                ${escapeHtml(s.source_page || 'home')}
              </span>
            </td>
            <td class="py-3 px-4">
              <span class="px-2 py-0.5 rounded-full text-[10px] font-black ${s.is_active ? 'bg-emerald-100 text-emerald-800' : 'bg-rose-100 text-rose-800'}">
                ${s.is_active ? 'Ativo' : 'Inativo'}
              </span>
            </td>
            <td class="py-3 px-4 text-slate-500">${s.created_at ? s.created_at.slice(0, 16) : '-'}</td>
            <td class="py-3 px-4 text-right">
              <button 
                type="button" 
                onclick="window.deleteNewsletterSubscriber(${s.id})" 
                class="p-1 rounded hover:bg-rose-50 text-slate-400 hover:text-rose-600 transition-colors cursor-pointer"
                title="Remover inscrito"
              >
                <i data-lucide="trash-2" class="w-4 h-4"></i>
              </button>
            </td>
          </tr>
        `).join('');

        if (window.lucide) window.lucide.createIcons();
      } else {
        if (tbody) {
          tbody.innerHTML = `
            <tr>
              <td colspan="6" class="text-center py-8 text-rose-500 font-bold">
                Falha ao carregar lista de inscritos. Verifique sua sessão administrativa.
              </td>
            </tr>`;
        }
      }
    } catch (err) {
      console.warn('Erro ao carregar newsletter:', err);
      if (tbody) {
        tbody.innerHTML = `
          <tr>
            <td colspan="6" class="text-center py-8 text-rose-500 font-bold">
              Erro de conexão com a API de newsletter.
            </td>
          </tr>`;
      }
    }
  }

  window.deleteNewsletterSubscriber = async function(id) {
    if (!(await window.vptConfirm('Tem certeza que deseja remover este e-mail da newsletter?', 'Remover inscrito', 'danger'))) return;
    try {
      const token = state.token || localStorage.getItem('vpt_admin_token') || sessionStorage.getItem('vpt_auth_token');
      const res = await fetch(`${API_BASE}/newsletter.php?id=${id}`, {
        method: 'DELETE',
        headers: { 'Authorization': `Bearer ${token}` }
      });
      const data = await res.json();
      if (res.ok && data.success) {
        showToast('Inscrito removido com sucesso!', 'success');
        fetchAdminNewsletterData();
      } else {
        showToast(data.error || 'Erro ao remover inscrito.', 'error');
      }
    } catch (e) {
      showToast('Erro ao conectar ao servidor.', 'error');
    }
  };

  // Event Listeners de Atualizar e Exportar CSV da Newsletter
  document.getElementById('refresh-newsletter-btn')?.addEventListener('click', () => {
    fetchAdminNewsletterData();
    showToast('Lista de newsletter atualizada.', 'info');
  });

  document.getElementById('broadcast-newsletter-btn')?.addEventListener('click', async () => {
    if (state.userRole !== 'admin') {
      showToast('Acesso negado: apenas administradores podem disparar newsletters.', 'error');
      return;
    }
    const count = state.newsletter ? state.newsletter.length : 0;
    const subject = await window.vptPrompt('Assunto da Edição Semanal da Newsletter:', 'Destaques da Semana: Novos Artigos, Cursos e Direitos no Você Pode Tudo', 'Edição Semanal da Newsletter');
    if (!subject) return;

    const summary = await window.vptPrompt('Resumo / Mensagem curta para os alunos:', 'Confira nossa seleção exclusiva dos melhores artigos e calculadoras trabalhistas desta semana!', 'Resumo da Newsletter');
    if (!summary) return;

    if (!(await window.vptConfirm(`Confirmar disparo da Edição Semanal para ${count} inscritos ativos?\n\nAssunto: "${subject}"`, 'Confirmar disparo'))) return;

    try {
      const token = state.token || localStorage.getItem('vpt_admin_token') || sessionStorage.getItem('vpt_auth_token');
      const res = await fetch(`${API_BASE}/newsletter.php?action=broadcast`, {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'Authorization': `Bearer ${token}`
        },
        body: JSON.stringify({
          subject: subject,
          summary: summary,
          link: 'https://vocepodetudo.com/blog.html'
        })
      });
      const data = await res.json();
      if (res.ok && data.success) {
        showToast(data.message || 'Edição semanal disparada com sucesso aos inscritos!', 'success');
        fetchAdminNewsletterData();
      } else {
        showToast(data.error || 'Erro ao disparar newsletter.', 'error');
      }
    } catch (err) {
      showToast('Erro de comunicação ao disparar newsletter.', 'error');
    }
  });

  document.getElementById('export-newsletter-btn')?.addEventListener('click', () => {
    const token = state.token || localStorage.getItem('vpt_admin_token') || sessionStorage.getItem('vpt_auth_token');
    downloadWithAuth(`${API_BASE}/newsletter.php?export=csv`, 'newsletter_inscritos.csv');
  });


  // ==========================================
  // CENTRAL DE NOTIFICAÇÕES WEB PUSH (ADMIN)
  // ==========================================
  async function fetchAdminPushData() {
    const badge = document.getElementById('badge-total-push');
    const badgeActive = document.getElementById('push-active-subscribers-badge');
    const container = document.getElementById('push-history-container');

    try {
      const token = state.token || localStorage.getItem('vpt_admin_token') || sessionStorage.getItem('vpt_auth_token');
      const res = await fetch(`${API_BASE}/push.php`, {
        headers: { 'Authorization': `Bearer ${token}` }
      });
      const data = await res.json();

      if (res.ok && data.success) {
        if (badge) badge.textContent = data.active_subscriptions || 0;
        if (badgeActive) badgeActive.textContent = `${data.active_subscriptions || 0} inscritos ativos`;

        if (!container) return;

        const history = data.history || [];
        if (history.length === 0) {
          container.innerHTML = '<p class="text-center text-xs text-slate-400 py-8">Nenhuma notificação foi disparada ainda.</p>';
          return;
        }

        container.innerHTML = history.map(item => `
          <div class="p-3 rounded-xl border border-slate-200 bg-slate-50/70 space-y-1 hover:bg-slate-50 transition-colors">
            <div class="flex items-center justify-between gap-2">
              <span class="text-xs font-black text-slate-900">${escapeHtml(item.title)}</span>
              <span class="text-[10px] text-slate-400 font-bold">${item.created_at ? item.created_at.slice(0, 16) : '-'}</span>
            </div>
            <p class="text-xs text-slate-600">${escapeHtml(item.body)}</p>
            <div class="flex items-center justify-between pt-1 text-[11px] text-slate-500 font-medium border-t border-slate-200/60">
              <span class="truncate max-w-[280px]">Destino: <a href="${escapeHtml(sanitizeUrl(item.url))}" target="_blank" rel="noopener noreferrer" class="text-blue-600 underline">${escapeHtml(item.url)}</a></span>
              <span class="font-bold text-emerald-700 bg-emerald-100 px-2 py-0.2 rounded-full text-[10px]">${item.sent_count || 0} entregues</span>
            </div>
          </div>
        `).join('');

        if (window.lucide) window.lucide.createIcons();
      }
    } catch (err) {
      console.warn('Erro ao carregar dados de push:', err);
    }
  }

  // Formulário de Disparo
  const pushForm = document.getElementById('admin-send-push-form');
  if (pushForm) {
    pushForm.addEventListener('submit', async (e) => {
      e.preventDefault();
      const title = document.getElementById('push-input-title')?.value || '';
      const body = document.getElementById('push-input-body')?.value || '';
      const url = document.getElementById('push-input-url')?.value || '';
      const feedback = document.getElementById('push-send-feedback');
      const submitBtn = document.getElementById('btn-submit-push-notification');

      if (!title || !body) return;

      if (submitBtn) {
        submitBtn.disabled = true;
        submitBtn.innerHTML = '<i data-lucide="loader-2" class="w-4 h-4 animate-spin text-slate-950"></i><span>Disparando...</span>';
        if (window.lucide) window.lucide.createIcons();
      }

      try {
        const token = state.token || localStorage.getItem('vpt_admin_token') || sessionStorage.getItem('vpt_auth_token');
        const res = await fetch(`${API_BASE}/push.php?action=send`, {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json',
            'Authorization': `Bearer ${token}`
          },
          body: JSON.stringify({ title, body, url })
        });
        const data = await res.json();

        if (feedback) {
          feedback.classList.remove('hidden');
          if (res.ok && data.success) {
            feedback.className = 'text-xs font-bold p-3 rounded-xl bg-emerald-50 text-emerald-800 border border-emerald-300 animate-fade-in';
            feedback.textContent = data.message || 'Notificação disparada com sucesso!';
            pushForm.reset();
            document.getElementById('push-input-url').value = 'https://vocepodetudo.com/vagas.html';
            fetchAdminPushData();
          } else {
            feedback.className = 'text-xs font-bold p-3 rounded-xl bg-rose-50 text-rose-800 border border-rose-300 animate-fade-in';
            feedback.textContent = data.error || 'Erro ao disparar notificação.';
          }
        }
      } catch (err) {
        if (feedback) {
          feedback.classList.remove('hidden');
          feedback.className = 'text-xs font-bold p-3 rounded-xl bg-rose-50 text-rose-800 border border-rose-300 animate-fade-in';
          feedback.textContent = 'Erro ao conectar ao servidor.';
        }
      } finally {
        if (submitBtn) {
          submitBtn.disabled = false;
          submitBtn.innerHTML = '<i data-lucide="radio" class="w-4 h-4 text-slate-950"></i><span>Disparar para Todos</span>';
          if (window.lucide) window.lucide.createIcons();
        }
      }
    });
  }

  document.getElementById('refresh-push-history-btn')?.addEventListener('click', () => {
    fetchAdminPushData();
    showToast('Histórico de notificações atualizado.', 'info');
  });


  window.VPTAdmin.fetchAdminNewsletterData = fetchAdminNewsletterData;
  window.VPTAdmin.fetchAdminPushData = fetchAdminPushData;
})();
