(function() {
  const { API_BASE, state, escapeHTML, showToast, openBlogViewsModal } = window.VPTAdmin;

  // ==========================================
  // 7.9. GESTÃO DO BLOG & ARTIGOS DE CARREIRA
  // ==========================================
  // ==========================================
  // 7.9. GESTÃO DO BLOG & CONTROLE DE AGENDAMENTOS
  // ==========================================
  state.blogViewMode = 'table'; // 'table' ou 'timeline'
  state.selectedBlogIds = new Set();

  function updateBulkActionBar() {
    const bulkBar = document.getElementById('admin-blog-bulk-bar');
    const bulkCountEl = document.getElementById('admin-blog-bulk-count');
    const checkAll = document.getElementById('admin-blog-check-all');
    const count = state.selectedBlogIds.size;

    if (bulkCountEl) bulkCountEl.textContent = count;
    if (bulkBar) {
      if (count > 0) {
        bulkBar.classList.remove('hidden');
      } else {
        bulkBar.classList.add('hidden');
      }
    }

    if (checkAll) {
      const visibleIds = (state.filteredBlog || []).map(p => Number(p.id));
      const allSelected = visibleIds.length > 0 && visibleIds.every(id => state.selectedBlogIds.has(id));
      checkAll.checked = allSelected;
      checkAll.indeterminate = !allSelected && visibleIds.some(id => state.selectedBlogIds.has(id));
    }
  }

  async function fetchAdminBlogData() {
    try {
      const res = await fetch(`${API_BASE}/blog.php?action=list&include_drafts=1&limit=500&t=${Date.now()}`, {
        headers: {
          'Authorization': `Bearer ${state.token}`
        }
      });
      if (!res.ok) throw new Error('Falha ao obter artigos do blog');
      const data = await res.json();
      if (data && data.success && Array.isArray(data.posts)) {
        state.blog = data.posts;
        state.filteredBlog = [...data.posts];

        const now = new Date();
        const total = data.posts.length;
        let published = 0;
        let scheduled = 0;
        let drafts = 0;

        data.posts.forEach(p => {
          const isPub = Number(p.is_published) === 1;
          const postDate = p.created_at ? new Date(p.created_at.replace(/-/g, '/')) : null;
          if (!isPub) {
            drafts++;
          } else if (postDate && postDate > now) {
            scheduled++;
          } else {
            published++;
          }
        });

        // Atualizar métricas nos cards
        const statTotal = document.getElementById('admin-blog-stat-total');
        const statPublished = document.getElementById('admin-blog-stat-published');
        const statScheduled = document.getElementById('admin-blog-stat-scheduled');
        const statDrafts = document.getElementById('admin-blog-stat-drafts');
        const badge = document.getElementById('badge-total-blog');
        const badgeMobile = document.getElementById('badge-total-blog-mobile');

        if (statTotal) statTotal.textContent = total;
        if (statPublished) statPublished.textContent = published;
        if (statScheduled) statScheduled.textContent = scheduled;
        if (statDrafts) statDrafts.textContent = drafts;
        const totalViews = data.posts.reduce((sum, p) => sum + Number(p.views_count || p.views || 0), 0);
        const statViews = document.getElementById("admin-blog-stat-views");
        if (statViews) statViews.textContent = totalViews.toLocaleString("pt-BR");
        if (badge) badge.textContent = total;
        if (badgeMobile) badgeMobile.textContent = total;

        renderAdminBlogView();
      }
    } catch (e) {
      console.warn('Erro ao buscar artigos do blog para o admin:', e);
    }
  }

  const BLOG_CATEGORY_BADGES = {
    'primeiro_emprego': { class: 'bg-emerald-100 text-emerald-800', name: 'Primeiro Emprego' },
    'curriculo_linkedin': { class: 'bg-blue-100 text-blue-800', name: 'Currículo & LinkedIn' },
    'entrevistas': { class: 'bg-blue-100 text-[#002776]', name: 'Entrevistas' },
    'tecnologia': { class: 'bg-amber-100 text-amber-900', name: 'Carreira em TI' },
    'carreira': { class: 'bg-indigo-100 text-indigo-800', name: 'Desenvolvimento' },
    'estudos': { class: 'bg-teal-100 text-teal-800', name: 'Estudos & Cursos' },
    'direitos': { class: 'bg-rose-100 text-rose-800', name: 'Direitos CLT' },
    'cidadania_digital': { class: 'bg-cyan-100 text-cyan-800', name: 'Cidadania Digital' },
    'produtividade': { class: 'bg-violet-100 text-violet-800', name: 'Produtividade' },
    'acessibilidade': { class: 'bg-fuchsia-100 text-fuchsia-800', name: 'Acessibilidade' },
    'empreendedorismo': { class: 'bg-orange-100 text-orange-900', name: 'Empreendedorismo' }
  };

  function renderAdminBlogView() {
    if (state.blogViewMode === 'timeline') {
      renderAdminBlogTimeline();
    } else {
      renderAdminBlogTable();
    }
  }

  function renderAdminBlogTable() {
    const tbody = document.getElementById('admin-blog-tbody');
    if (!tbody) return;

    if (state.filteredBlog.length === 0) {
      tbody.innerHTML = `
        <tr>
          <td colspan="8" class="py-12 text-center text-slate-400 font-bold">
            <i data-lucide="book-open" class="w-8 h-8 text-slate-300 mx-auto mb-2"></i>
            Nenhum artigo encontrado com os filtros selecionados.
          </td>
        </tr>
      `;
      if (window.lucide) window.lucide.createIcons();
      updateBulkActionBar();
      return;
    }

    const now = new Date();

    tbody.innerHTML = state.filteredBlog.map(post => {
      const isPub = Number(post.is_published) === 1;
      const catInfo = BLOG_CATEGORY_BADGES[post.category] || { class: 'bg-slate-100 text-slate-800', name: post.category };
      const readTime = post.read_time_minutes ? `${post.read_time_minutes} min` : '5 min';

      const postDate = post.created_at ? new Date(post.created_at.replace(/-/g, '/')) : null;
      const isScheduled = isPub && postDate && postDate > now;

      let statusBadgeHtml = '';
      let dateFormatted = '--';

      if (postDate) {
        const dStr = String(postDate.getDate()).padStart(2, '0');
        const mStr = String(postDate.getMonth() + 1).padStart(2, '0');
        const yStr = postDate.getFullYear();
        const hStr = String(postDate.getHours()).padStart(2, '0');
        const minStr = String(postDate.getMinutes()).padStart(2, '0');
        dateFormatted = `${dStr}/${mStr}/${yStr} ${hStr}:${minStr}`;
      }

      if (isScheduled) {
        statusBadgeHtml = `
          <button 
            type="button" 
            class="open-reschedule-btn inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[10px] font-black cursor-pointer transition-all bg-blue-100 text-blue-900 hover:bg-blue-200"
            data-id="${post.id}"
            title="Clique para reagendar ou antecipar publicação"
          >
            <i data-lucide="calendar" class="w-3 h-3 text-blue-700"></i>
            <span>Agendado</span>
          </button>
        `;
      } else if (isPub) {
        statusBadgeHtml = `
          <button 
            type="button" 
            class="toggle-admin-blog-btn inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[10px] font-black cursor-pointer transition-all bg-emerald-100 text-emerald-800 hover:bg-rose-100 hover:text-rose-800"
            data-id="${post.id}"
            title="No ar no portal. Clique para pausar (mover para rascunho)."
          >
            <i data-lucide="check-circle-2" class="w-3 h-3"></i>
            <span>No Ar</span>
          </button>
        `;
      } else {
        statusBadgeHtml = `
          <button 
            type="button" 
            class="toggle-admin-blog-btn inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[10px] font-black cursor-pointer transition-all bg-slate-200 text-slate-600 hover:bg-emerald-100 hover:text-emerald-800"
            data-id="${post.id}"
            title="Pausado. Clique para ativar/publicar."
          >
            <i data-lucide="circle-pause" class="w-3 h-3"></i>
            <span>Rascunho</span>
          </button>
        `;
      }

      const quickPublishBtn = isScheduled ? `
        <button 
          type="button" 
          class="quick-publish-action-btn p-1.5 rounded-lg text-emerald-700 hover:bg-emerald-100 transition-colors cursor-pointer"
          data-id="${post.id}"
          title="Publicar Imediatamente Agora"
        >
          <i data-lucide="rocket" class="w-3.5 h-3.5"></i>
        </button>
      ` : '';

      const isSelected = state.selectedBlogIds && state.selectedBlogIds.has(Number(post.id));

      return `
        <tr class="hover:bg-slate-50 transition-colors ${isSelected ? 'bg-emerald-50/50' : ''}">
          <td class="py-3 px-3 text-center">
            <input 
              type="checkbox" 
              class="admin-blog-row-check rounded border-slate-300 text-emerald-600 focus:ring-emerald-500 cursor-pointer"
              data-id="${post.id}"
              ${isSelected ? 'checked' : ''}
            >
          </td>
          <td class="py-3 px-4">
            <div class="font-bold text-slate-900 leading-tight">${escapeHTML(post.title)}</div>
            <div class="text-[11px] text-slate-400 line-clamp-1 mt-0.5">${escapeHTML(post.excerpt || '')}</div>
            <div class="flex items-center gap-1.5 mt-1">
              <span class="inline-flex items-center gap-1 text-[10px] font-bold text-slate-500 bg-slate-100 px-2 py-0.5 rounded-md">
                <i data-lucide="user" class="w-3 h-3 text-slate-400"></i>
                ${escapeHTML(post.author || 'Equipe Você Pode Tudo')}
              </span>
            </div>
          </td>
          <td class="py-3 px-3">
            <span class="px-2 py-0.5 rounded-full text-[10px] font-black uppercase tracking-wider ${catInfo.class}">
              ${escapeHTML(catInfo.name)}
            </span>
          </td>
          <td class="py-3 px-3 font-mono font-bold text-slate-600 text-[11px]">
            ${dateFormatted}
          </td>
          <td class="py-3 px-3 text-center text-slate-500 font-bold">
            ${readTime}
          </td>
          <td class="py-3 px-3 text-center">
            <button 
              type="button" 
              class="edit-views-admin-blog-btn inline-flex items-center gap-1.5 px-2.5 py-1 rounded-xl bg-blue-50 hover:bg-blue-100 text-[#002776] border border-blue-200 font-black text-xs transition-colors cursor-pointer"
              data-id="${post.id}"
              data-views="${Number(post.views_count || post.views || 0)}"
              data-title="${escapeHTML(post.title)}"
              title="Clique para editar manualmente a contagem de cliques"
            >
              <i data-lucide="mouse-pointer-click" class="w-3.5 h-3.5 text-blue-700"></i>
              <span>${Number(post.views_count || post.views || 0).toLocaleString("pt-BR")}</span>
            </button>
          </td>
          <td class="py-3 px-3 text-center">
            ${statusBadgeHtml}
          </td>
          <td class="py-3 px-4 text-right">
            <div class="flex items-center justify-end gap-1">
              ${quickPublishBtn}
              <button 
                type="button" 
                class="send-push-admin-blog-btn p-1.5 rounded-lg text-blue-700 hover:bg-blue-50 transition-colors cursor-pointer"
                data-id="${post.id}"
                title="Disparar Notificação Push aos Inscritos"
              >
                <i data-lucide="bell" class="w-3.5 h-3.5"></i>
              </button>
              <button 
                type="button" 
                class="open-reschedule-btn p-1.5 rounded-lg text-blue-600 hover:bg-blue-50 transition-colors cursor-pointer"
                data-id="${post.id}"
                title="Reagendar Data/Hora"
              >
                <i data-lucide="calendar-clock" class="w-3.5 h-3.5"></i>
              </button>
              <button 
                type="button" 
                class="preview-admin-blog-btn p-1.5 rounded-lg text-slate-600 hover:text-emerald-700 hover:bg-slate-100 transition-colors cursor-pointer"
                data-id="${post.id}"
                title="Pré-Visualizar Artigo"
              >
                <i data-lucide="eye" class="w-3.5 h-3.5"></i>
              </button>
              <button 
                type="button" 
                class="edit-admin-blog-btn p-1.5 rounded-lg text-slate-500 hover:text-emerald-600 hover:bg-emerald-50 transition-colors cursor-pointer"
                data-id="${post.id}"
                title="Editar Artigo Completo"
              >
                <i data-lucide="edit-3" class="w-3.5 h-3.5"></i>
              </button>
              <button 
                type="button" 
                class="delete-admin-blog-btn p-1.5 rounded-lg text-slate-400 hover:text-rose-600 hover:bg-rose-50 transition-colors cursor-pointer"
                data-id="${post.id}"
                data-title="${escapeHTML(post.title)}"
                title="Excluir Artigo"
              >
                <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
              </button>
            </div>
          </td>
        </tr>
      `;
    }).join('');

    bindAdminBlogActionEvents(tbody);
    updateBulkActionBar();
    if (window.lucide) window.lucide.createIcons();
  }

  function renderAdminBlogTimeline() {
    const container = document.getElementById('admin-blog-timeline-container');
    if (!container) return;

    if (state.filteredBlog.length === 0) {
      container.innerHTML = `
        <div class="p-12 text-center text-slate-400 font-bold bg-white rounded-2xl border border-slate-200">
          <i data-lucide="calendar-x" class="w-8 h-8 text-slate-300 mx-auto mb-2"></i>
          Nenhum artigo agendado encontrado para o filtro selecionado.
        </div>
      `;
      if (window.lucide) window.lucide.createIcons();
      return;
    }

    const monthNames = {
      '2026-10': 'Outubro / 2026 (Artigos Base)',
      '2026-11': 'Novembro / 2026 (Rotina Diária)',
      '2026-12': 'Dezembro / 2026 (Série Especial)',
      '2027-01': 'Janeiro / 2027 (Carreira & Direitos)',
      '2027-02': 'Fevereiro / 2027 (Cidadania & Inclusão)',
      '2027-03': 'Março / 2027 (Empreendedorismo)'
    };

    const daysOfWeek = ['Domingo', 'Segunda', 'Terça', 'Quarta', 'Quinta', 'Sexta', 'Sábado'];
    const now = new Date();

    // Agrupar posts por YYYY-MM
    const groups = {};
    state.filteredBlog.forEach(p => {
      const monthKey = p.created_at ? p.created_at.substring(0, 7) : 'Sem data';
      if (!groups[monthKey]) groups[monthKey] = [];
      groups[monthKey].push(p);
    });

    const monthKeys = Object.keys(groups).sort();

    container.innerHTML = monthKeys.map(mKey => {
      const postsInMonth = groups[mKey];
      const mLabel = monthNames[mKey] || mKey;

      const postsHtml = postsInMonth.map(post => {
        const isPub = Number(post.is_published) === 1;
        const catInfo = BLOG_CATEGORY_BADGES[post.category] || { class: 'bg-slate-100 text-slate-800', name: post.category };
        const postDate = post.created_at ? new Date(post.created_at.replace(/-/g, '/')) : null;
        const isScheduled = isPub && postDate && postDate > now;

        const dayNum = postDate ? String(postDate.getDate()).padStart(2, '0') : '--';
        const dayWeek = postDate ? daysOfWeek[postDate.getDay()] : '';
        const timeStr = postDate ? `${String(postDate.getHours()).padStart(2, '0')}:${String(postDate.getMinutes()).padStart(2, '0')}` : '08:00';

        let statusPill = '';
        if (isScheduled) {
          statusPill = `<span class="px-2 py-0.5 rounded-full text-[10px] font-black bg-blue-100 text-blue-800 flex items-center gap-1"><i data-lucide="clock" class="w-3 h-3"></i>Agendado</span>`;
        } else if (isPub) {
          statusPill = `<span class="px-2 py-0.5 rounded-full text-[10px] font-black bg-emerald-100 text-emerald-800 flex items-center gap-1"><i data-lucide="check" class="w-3 h-3"></i>No Ar</span>`;
        } else {
          statusPill = `<span class="px-2 py-0.5 rounded-full text-[10px] font-black bg-slate-200 text-slate-600">Rascunho</span>`;
        }

        return `
          <div class="bg-white p-3.5 rounded-2xl border border-slate-200 hover:border-slate-300 shadow-2xs transition-all flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div class="flex items-start gap-3">
              <!-- Caixa da Data -->
              <div class="w-12 h-12 rounded-xl bg-slate-100 flex-shrink-0 flex flex-col items-center justify-center text-slate-800 font-black border border-slate-200">
                <span class="text-xs uppercase tracking-tighter text-slate-400 font-bold -mb-1">${dayWeek.substring(0, 3)}</span>
                <span class="text-base">${dayNum}</span>
              </div>

              <div>
                <div class="flex items-center gap-2 flex-wrap mb-1">
                  <span class="px-2 py-0.5 rounded-full text-[10px] font-black uppercase tracking-wider ${catInfo.class}">
                    ${escapeHTML(catInfo.name)}
                  </span>
                  ${statusPill}
                  <span class="text-[11px] font-bold text-slate-400 flex items-center gap-1">
                    <i data-lucide="clock" class="w-3 h-3"></i> ${timeStr}
                  </span>
                </div>
                <h4 class="font-bold text-slate-900 text-xs sm:text-sm leading-snug">${escapeHTML(post.title)}</h4>
                <p class="text-[11px] text-slate-500 line-clamp-1 mt-0.5">${escapeHTML(post.excerpt || '')}</p>
              </div>
            </div>

            <!-- Ações Rápidas na Timeline -->
            <div class="flex items-center gap-1.5 self-end sm:self-center flex-shrink-0">
              ${isScheduled ? `
                <button 
                  type="button" 
                  class="quick-publish-action-btn px-2.5 py-1 rounded-xl bg-emerald-50 hover:bg-emerald-100 text-emerald-800 border border-emerald-200 font-black text-[11px] transition-all cursor-pointer flex items-center gap-1"
                  data-id="${post.id}"
                  title="Publicar agora no portal"
                >
                  <i data-lucide="rocket" class="w-3 h-3"></i>
                  <span>Publicar Agora</span>
                </button>
              ` : ''}

              <button 
                type="button" 
                class="open-reschedule-btn p-1.5 rounded-xl text-blue-600 hover:bg-blue-50 border border-slate-200 transition-colors cursor-pointer"
                data-id="${post.id}"
                title="Reagendar Data/Hora"
              >
                <i data-lucide="calendar-clock" class="w-4 h-4"></i>
              </button>

              <button 
                type="button" 
                class="edit-views-admin-blog-btn px-2.5 py-1 rounded-xl bg-blue-50 hover:bg-blue-100 text-[#002776] border border-blue-200 font-black text-[11px] transition-colors cursor-pointer flex items-center gap-1"
                data-id="${post.id}"
                data-views="${Number(post.views_count || post.views || 0)}"
                data-title="${escapeHTML(post.title)}"
                title="Ajustar cliques deste artigo"
              >
                <i data-lucide="mouse-pointer-click" class="w-3 h-3 text-blue-700"></i>
                <span>${Number(post.views_count || post.views || 0).toLocaleString("pt-BR")}</span>
              </button>

              <button 
                type="button" 
                class="preview-admin-blog-btn p-1.5 rounded-xl text-slate-600 hover:bg-slate-100 border border-slate-200 transition-colors cursor-pointer"
                data-id="${post.id}"
                title="Pré-Visualizar"
              >
                <i data-lucide="eye" class="w-4 h-4"></i>
              </button>

              <button 
                type="button" 
                class="edit-admin-blog-btn p-1.5 rounded-xl text-slate-600 hover:bg-slate-100 border border-slate-200 transition-colors cursor-pointer"
                data-id="${post.id}"
                title="Editar"
              >
                <i data-lucide="edit-3" class="w-4 h-4"></i>
              </button>
            </div>
          </div>
        `;
      }).join('');

      return `
        <div class="space-y-3">
          <div class="flex items-center justify-between pb-1 border-b border-slate-200">
            <h3 class="font-black text-sm text-slate-900 flex items-center gap-2">
              <i data-lucide="calendar" class="w-4 h-4 text-emerald-600"></i>
              ${mLabel}
            </h3>
            <span class="px-2.5 py-0.5 rounded-full text-xs font-black bg-slate-100 text-slate-700">
              ${postsInMonth.length} artigos
            </span>
          </div>

          <div class="space-y-2">
            ${postsHtml}
          </div>
        </div>
      `;
    }).join('');

    bindAdminBlogActionEvents(container);
    if (window.lucide) window.lucide.createIcons();
  }

  function bindAdminBlogActionEvents(scopeEl) {
    if (!scopeEl) return;

    // 0. Seleção de Linhas (Checkboxes individuais)
    scopeEl.querySelectorAll('.admin-blog-row-check').forEach(chk => {
      chk.addEventListener('change', (e) => {
        const id = Number(e.currentTarget.dataset.id);
        if (!state.selectedBlogIds) state.selectedBlogIds = new Set();
        if (e.currentTarget.checked) {
          state.selectedBlogIds.add(id);
        } else {
          state.selectedBlogIds.delete(id);
        }
        updateBulkActionBar();
        const tr = e.currentTarget.closest('tr');
        if (tr) {
          if (e.currentTarget.checked) {
            tr.classList.add('bg-emerald-50/50');
          } else {
            tr.classList.remove('bg-emerald-50/50');
          }
        }
      });
    });

    // 1. Abrir Modal de Reagendamento
    scopeEl.querySelectorAll('.edit-views-admin-blog-btn').forEach(btn => {
      btn.addEventListener('click', (e) => {
        const id = Number(e.currentTarget.dataset.id);
        const views = Number(e.currentTarget.dataset.views || 0);
        const title = e.currentTarget.dataset.title || '';
        openBlogViewsModal(id, views, title);
      });
    });

    scopeEl.querySelectorAll('.open-reschedule-btn').forEach(btn => {
      btn.addEventListener('click', (e) => {
        const id = Number(e.currentTarget.dataset.id);
        const post = state.blog.find(p => Number(p.id) === id);
        if (post) openAdminBlogRescheduleModal(post);
      });
    });

    // 2. Publicar Imediatamente (1 clique)
    scopeEl.querySelectorAll('.quick-publish-action-btn').forEach(btn => {
      btn.addEventListener('click', async (e) => {
        if (state.userRole === 'viewer') {
          showToast('Visualizadores não possuem permissão para alterar artigos.', 'error');
          return;
        }
        const id = Number(e.currentTarget.dataset.id);
        const post = state.blog.find(p => Number(p.id) === id);
        if (!(await window.vptConfirm(`Deseja publicar o artigo "${post ? post.title : 'selecionado'}" IMEDIATAMENTE no portal?`, 'Publicar artigo'))) return;

        try {
          const res = await fetch(`${API_BASE}/blog.php?action=quick_schedule`, {
            method: 'POST',
            headers: {
              'Content-Type': 'application/json',
              'Authorization': `Bearer ${state.token}`
            },
            body: JSON.stringify({ id, publish_now: true })
          });
          const data = await res.json();
          if (res.ok && data.success) {
            showToast(data.message || 'Artigo publicado no portal!', 'success');
            fetchAdminBlogData();
          } else {
            showToast(data.error || 'Erro ao publicar artigo.', 'error');
          }
        } catch (err) {
          showToast('Erro de conexão ao publicar.', 'error');
        }
      });
    });

    // 3. Pré-Visualização
    scopeEl.querySelectorAll('.preview-admin-blog-btn').forEach(btn => {
      btn.addEventListener('click', (e) => {
        const id = Number(e.currentTarget.dataset.id);
        const post = state.blog.find(p => Number(p.id) === id);
        if (post) openAdminBlogPreviewModal(post);
      });
    });

    // 4. Edição Completa
    scopeEl.querySelectorAll('.edit-admin-blog-btn').forEach(btn => {
      btn.addEventListener('click', (e) => {
        const id = Number(e.currentTarget.dataset.id);
        const post = state.blog.find(p => Number(p.id) === id);
        if (post) openAdminBlogModal(post);
      });
    });

    // 5. Alternância Rápida de Status (Pausar/Ativar)
    scopeEl.querySelectorAll('.toggle-admin-blog-btn').forEach(btn => {
      btn.addEventListener('click', async (e) => {
        if (state.userRole === 'viewer') {
          showToast('Visualizadores não possuem permissão para alterar artigos.', 'error');
          return;
        }
        const id = Number(e.currentTarget.dataset.id);
        try {
          const res = await fetch(`${API_BASE}/blog.php?action=toggle`, {
            method: 'POST',
            headers: {
              'Content-Type': 'application/json',
              'Authorization': `Bearer ${state.token}`
            },
            body: JSON.stringify({ id })
          });
          const data = await res.json();
          if (res.ok && data.success) {
            showToast(data.message || 'Status alterado com sucesso!', 'success');
            fetchAdminBlogData();
          } else {
            showToast(data.error || 'Erro ao alterar status.', 'error');
          }
        } catch (err) {
          showToast('Erro de conexão ao alterar status.', 'error');
        }
      });
    });

    // 6. Exclusão
    scopeEl.querySelectorAll('.delete-admin-blog-btn').forEach(btn => {
      btn.addEventListener('click', async (e) => {
        if (state.userRole === 'viewer') {
          showToast('Visualizadores não possuem permissão para excluir artigos.', 'error');
          return;
        }
        const id = Number(e.currentTarget.dataset.id);
        const title = e.currentTarget.dataset.title;
        if (!(await window.vptConfirm(`Tem certeza de que deseja excluir o artigo "${title}" permanentemente?`, 'Excluir artigo', 'danger'))) return;

        try {
          const res = await fetch(`${API_BASE}/blog.php?action=delete`, {
            method: 'POST',
            headers: {
              'Content-Type': 'application/json',
              'Authorization': `Bearer ${state.token}`
            },
            body: JSON.stringify({ id })
          });
          const data = await res.json();
          if (res.ok && data.success) {
            showToast('Artigo excluído com sucesso.', 'info');
            fetchAdminBlogData();
          } else {
            showToast(data.error || 'Erro ao excluir artigo.', 'error');
          }
        } catch (err) {
          showToast('Erro de conexão ao excluir artigo.', 'error');
        }
      });
    });

    // 7. Disparar Notificação Web Push para o Artigo
    scopeEl.querySelectorAll('.send-push-admin-blog-btn').forEach(btn => {
      btn.addEventListener('click', async (e) => {
        if (state.userRole !== 'admin') {
          showToast('Apenas administradores podem disparar notificações push.', 'error');
          return;
        }
        const id = Number(e.currentTarget.dataset.id);
        const post = state.blog.find(p => Number(p.id) === id);
        if (!post) return;

        const articleUrl = `https://vocepodetudo.com/artigo/${encodeURIComponent(post.slug || post.id)}`;
        const confirmMsg = `Deseja enviar uma Notificação Push para todos os inscritos do Você Pode Tudo sobre este artigo?\n\nTítulo: "${post.title}"\nLink: ${articleUrl}`;
        if (!(await window.vptConfirm(confirmMsg, 'Enviar notificação push'))) return;

        try {
          const token = state.token || localStorage.getItem('vpt_admin_token') || sessionStorage.getItem('vpt_auth_token');
          const res = await fetch(`${API_BASE}/push.php?action=send`, {
            method: 'POST',
            headers: {
              'Content-Type': 'application/json',
              'Authorization': `Bearer ${token}`
            },
            body: JSON.stringify({
              title: `Novo Artigo: ${post.title}`,
              body: post.excerpt || 'Confira novo artigo prático e orientações no Blog Você Pode Tudo!',
              url: articleUrl
            })
          });
          const data = await res.json();
          if (res.ok && data.success) {
            showToast(data.message || 'Notificação Push disparada com sucesso aos inscritos!', 'success');
          } else {
            showToast(data.error || 'Erro ao disparar notificação push.', 'error');
          }
        } catch (err) {
          showToast('Erro de conexão ao enviar notificação.', 'error');
        }
      });
    });
  }

  function openAdminBlogRescheduleModal(post) {
    const modal = document.getElementById('admin-blog-reschedule-modal');
    const titleEl = document.getElementById('admin-blog-reschedule-title');
    const dateEl = document.getElementById('admin-blog-reschedule-current-date');
    const inputDate = document.getElementById('admin-blog-reschedule-new-date');
    const idInput = document.getElementById('admin-blog-reschedule-id');
    const msgBox = document.getElementById('admin-blog-reschedule-msg');
    if (!modal) return;

    if (msgBox) {
      msgBox.className = 'hidden';
      msgBox.textContent = '';
    }

    idInput.value = post.id;
    titleEl.textContent = post.title;
    dateEl.textContent = post.created_at || 'Não informada';

    if (post.created_at) {
      inputDate.value = post.created_at.replace(' ', 'T').substring(0, 16);
    } else {
      inputDate.value = '';
    }

    modal.classList.remove('hidden');
    if (window.lucide) window.lucide.createIcons();
  }

  async function openAdminBlogPreviewModal(post) {
    const modal = document.getElementById('admin-blog-preview-modal');
    if (!modal) return;

    document.getElementById('admin-blog-preview-title').textContent = post.title || 'Sem título';
    document.getElementById('admin-blog-preview-excerpt').textContent = post.excerpt || '';

    const catInfo = BLOG_CATEGORY_BADGES[post.category] || { class: 'bg-slate-100 text-slate-800', name: post.category };
    const catBadge = document.getElementById('admin-blog-preview-category');
    catBadge.className = `px-2.5 py-0.5 rounded-full text-[10px] font-black uppercase tracking-wider ${catInfo.class}`;
    catBadge.textContent = catInfo.name;

    const dateSpan = document.querySelector('#admin-blog-preview-date span');
    if (dateSpan) dateSpan.textContent = post.created_at ? post.created_at.substring(0, 16) : '--';

    const readSpan = document.querySelector('#admin-blog-preview-readtime span');
    if (readSpan) readSpan.textContent = `${post.read_time_minutes || 5} min de leitura`;

    const coverContainer = document.getElementById('admin-blog-preview-cover-container');
    const coverImg = document.getElementById('admin-blog-preview-cover');
    if (post.cover_image) {
      coverImg.src = post.cover_image;
      coverContainer.classList.remove('hidden');
    } else {
      coverContainer.classList.add('hidden');
    }

    const contentBox = document.getElementById('admin-blog-preview-content');
    contentBox.innerHTML = '<div class="py-4 text-center text-slate-400 font-bold">Carregando conteúdo...</div>';

    modal.classList.remove('hidden');
    if (window.lucide) window.lucide.createIcons();

    if (post.content) {
      contentBox.innerHTML = post.content;
    } else {
      try {
        const res = await fetch(`${API_BASE}/blog.php?action=get&id=${post.id}`);
        if (res.ok) {
          const data = await res.json();
          if (data.success && data.post) {
            contentBox.innerHTML = data.post.content || '<p class="text-slate-400 italic">Sem conteúdo.</p>';
          }
        }
      } catch (e) {
        contentBox.innerHTML = '<p class="text-rose-600 font-bold">Erro ao carregar conteúdo do artigo.</p>';
      }
    }
  }

  function generateClientSlug(text) {
    return String(text || '')
      .toLowerCase()
      .normalize('NFD')
      .replace(/[\u0300-\u036f]/g, '')
      .replace(/[^a-z0-9]+/g, '-')
      .replace(/^-+|-+$/g, '')
      .slice(0, 180);
  }

  let slugManuallyEdited = false;

  function validateAdminSlugCoherence() {
    const titleVal = document.getElementById('admin-blog-title')?.value.trim() || '';
    const slugEl = document.getElementById('admin-blog-slug');
    const hintEl = document.getElementById('admin-blog-slug-hint');
    if (!slugEl || !hintEl) return;

    const slugVal = generateClientSlug(slugEl.value);
    if (!slugVal) {
      hintEl.textContent = 'Será gerado automaticamente a partir do título ao salvar.';
      hintEl.className = 'text-[10px] text-slate-500 mt-1';
      return;
    }

    const stop = new Set(['para','como','com','sem','dos','das','nos','nas','que','por','uma','uns','mais','nao','em','de','do','da','2026','guia','completo']);
    const titleWords = new Set(generateClientSlug(titleVal).split('-').filter(w => w.length >= 3 && !stop.has(w)));
    const slugWords = slugVal.split('-').filter(w => w.length >= 3 && !stop.has(w));
    const matched = slugWords.filter(w => titleWords.has(w)).length;

    if (slugWords.length >= 2 && titleWords.size > 0 && matched === 0) {
      hintEl.textContent = '⚠️ Atenção: este slug não compartilha palavras-chave com o título! Clique em "Gerar do Título" para corrigir.';
      hintEl.className = 'text-[10px] font-bold text-rose-600 mt-1';
    } else {
      hintEl.textContent = 'Alterar o slug de um artigo publicado cria redirecionamento 301 automático da URL antiga.';
      hintEl.className = 'text-[10px] text-slate-500 mt-1';
    }
  }

  let currentBlogEditorMode = 'visual';

  // ==========================================
  // SCORE DE SEO ON-PAGE EM TEMPO REAL
  // ==========================================
  function updateBlogSeoScore() {
    const title = (document.getElementById('admin-blog-title')?.value || '').trim();
    const excerpt = (document.getElementById('admin-blog-excerpt')?.value || '').trim();
    const content = (document.getElementById('admin-blog-content')?.value || '').trim();
    const tags = (document.getElementById('admin-blog-tags')?.value || '').trim();

    const titleLen = title.length;
    const excerptLen = excerpt.length;
    const textOnly = content.replace(/<[^>]*>/g, ' ').replace(/\s+/g, ' ').trim();
    const wordsCount = textOnly ? textOnly.split(/\s+/).length : 0;
    const tagsCount = tags ? tags.split(',').map(t => t.trim()).filter(Boolean).length : 0;

    let score = 0;

    const titleCheck = document.getElementById('seo-check-title');
    const titleLenEl = document.getElementById('seo-title-len');
    if (titleLenEl) titleLenEl.textContent = titleLen;
    if (titleLen >= 35 && titleLen <= 75) {
      score += 25;
      if (titleCheck) titleCheck.className = 'flex items-center gap-1 text-emerald-600';
    } else {
      score += titleLen > 0 ? 10 : 0;
      if (titleCheck) titleCheck.className = 'flex items-center gap-1 text-amber-600';
    }

    const excerptCheck = document.getElementById('seo-check-excerpt');
    const excerptLenEl = document.getElementById('seo-excerpt-len');
    if (excerptLenEl) excerptLenEl.textContent = excerptLen;
    if (excerptLen >= 90 && excerptLen <= 180) {
      score += 25;
      if (excerptCheck) excerptCheck.className = 'flex items-center gap-1 text-emerald-600';
    } else {
      score += excerptLen > 0 ? 10 : 0;
      if (excerptCheck) excerptCheck.className = 'flex items-center gap-1 text-amber-600';
    }

    const wordsCheck = document.getElementById('seo-check-words');
    const wordsCountEl = document.getElementById('seo-words-count');
    if (wordsCountEl) wordsCountEl.textContent = wordsCount;
    if (wordsCount >= 350) {
      score += 30;
      if (wordsCheck) wordsCheck.className = 'flex items-center gap-1 text-emerald-600';
    } else if (wordsCount >= 150) {
      score += 15;
      if (wordsCheck) wordsCheck.className = 'flex items-center gap-1 text-amber-600';
    } else {
      score += wordsCount > 0 ? 5 : 0;
      if (wordsCheck) wordsCheck.className = 'flex items-center gap-1 text-rose-500';
    }

    const tagsCheck = document.getElementById('seo-check-tags');
    const tagsCountEl = document.getElementById('seo-tags-count');
    if (tagsCountEl) tagsCountEl.textContent = tagsCount;
    if (tagsCount >= 3) {
      score += 20;
      if (tagsCheck) tagsCheck.className = 'flex items-center gap-1 text-emerald-600';
    } else if (tagsCount >= 1) {
      score += 10;
      if (tagsCheck) tagsCheck.className = 'flex items-center gap-1 text-amber-600';
    } else {
      if (tagsCheck) tagsCheck.className = 'flex items-center gap-1 text-rose-500';
    }

    const scoreBadge = document.getElementById('blog-seo-score-badge');
    const scoreBar = document.getElementById('blog-seo-score-bar');

    if (scoreBar) {
      scoreBar.style.width = `${score}%`;
      scoreBar.className = `h-full transition-all duration-300 ${score >= 80 ? 'bg-emerald-500' : score >= 50 ? 'bg-amber-500' : 'bg-rose-500'}`;
    }

    if (scoreBadge) {
      if (score >= 85) {
        scoreBadge.textContent = `Score: ${score}/100 (Excelente)`;
        scoreBadge.className = 'px-2 py-0.5 rounded-full text-[10px] font-black bg-emerald-100 text-emerald-800';
      } else if (score >= 60) {
        scoreBadge.textContent = `Score: ${score}/100 (Bom)`;
        scoreBadge.className = 'px-2 py-0.5 rounded-full text-[10px] font-black bg-amber-100 text-amber-800';
      } else {
        scoreBadge.textContent = `Score: ${score}/100 (Melhorar)`;
        scoreBadge.className = 'px-2 py-0.5 rounded-full text-[10px] font-black bg-rose-100 text-rose-800';
      }
    }
  }
  if (window.VPTAdmin) window.VPTAdmin.updateBlogSeoScore = updateBlogSeoScore;

  async function openAdminBlogModal(post = null) {
    const modal = document.getElementById('admin-blog-modal');
    const form = document.getElementById('form-admin-blog');
    const titleEl = document.getElementById('admin-blog-modal-title');
    const msgBox = document.getElementById('admin-blog-form-msg');
    if (!modal || !form) return;

    form.reset();
    if (msgBox) {
      msgBox.textContent = '';
      msgBox.className = 'hidden';
    }

    const slugInput = document.getElementById('admin-blog-slug');
    if (post) {
      slugManuallyEdited = true;
      if (titleEl) titleEl.textContent = 'Editar Artigo do Blog';
      document.getElementById('admin-blog-id').value = post.id || '';
      document.getElementById('admin-blog-title').value = post.title || '';
      if (slugInput) slugInput.value = post.slug || '';
      document.getElementById('admin-blog-category').value = post.category || 'carreira';
      document.getElementById('admin-blog-author').value = post.author || 'Equipe Você Pode Tudo';
      document.getElementById('admin-blog-read-time').value = post.read_time_minutes || 5;
      document.getElementById('admin-blog-cover-image').value = post.cover_image || '';
      document.getElementById('admin-blog-tags').value = post.tags || '';
      document.getElementById('admin-blog-excerpt').value = post.excerpt || '';
      document.getElementById('admin-blog-published').checked = Number(post.is_published) === 1;
      const showPcdEl = document.getElementById('admin-blog-show-pcd');
      if (showPcdEl) showPcdEl.checked = Number(post.show_in_pcd || 0) === 1;
      updateBlogCoverPreview(post.cover_image || '');
      const viewsInputEl = document.getElementById("admin-blog-views");
      if (viewsInputEl) viewsInputEl.value = Number(post.views_count || post.views || 0);

      if (post.created_at) {
        document.getElementById('admin-blog-created-at').value = post.created_at.replace(' ', 'T').substring(0, 16);
      } else {
        document.getElementById('admin-blog-created-at').value = '';
      }

      if (post.content) {
        setBlogEditorContent(post.content);
      } else {
        setBlogEditorContent('');
        try {
          const res = await fetch(`${API_BASE}/blog.php?action=get&id=${post.id}`);
          if (res.ok) {
            const data = await res.json();
            if (data.success && data.post) {
              setBlogEditorContent(data.post.content || '');
            }
          }
        } catch (e) {}
      }
    } else {
      slugManuallyEdited = false;
      if (titleEl) titleEl.textContent = 'Novo Artigo do Blog';
      document.getElementById('admin-blog-id').value = '';
      if (slugInput) slugInput.value = '';
      document.getElementById('admin-blog-author').value = 'Equipe Você Pode Tudo';
      document.getElementById('admin-blog-read-time').value = 5;
      document.getElementById('admin-blog-published').checked = true;
      const showPcdElNew = document.getElementById('admin-blog-show-pcd');
      if (showPcdElNew) showPcdElNew.checked = false;
      updateBlogCoverPreview('');
      setBlogEditorContent('');
      document.getElementById('admin-blog-created-at').value = new Date().toISOString().substring(0, 16);
      const viewsInputElNew = document.getElementById("admin-blog-views");
      if (viewsInputElNew) viewsInputElNew.value = 0;
    }

    setBlogEditorMode('visual');
    validateAdminSlugCoherence();
    updateBlogSeoScore();
    modal.classList.remove('hidden');
    if (window.lucide) window.lucide.createIcons();
  }

  function updateBlogCoverPreview(url) {
    const box = document.getElementById('admin-blog-cover-preview');
    const img = document.getElementById('admin-blog-cover-preview-img');
    if (!box || !img) return;
    const val = String(url || '').trim();
    if (val && (/^https?:\/\//i.test(val) || val.startsWith('/'))) {
      img.src = val;
      box.classList.remove('hidden');
    } else {
      img.removeAttribute('src');
      box.classList.add('hidden');
    }
  }

  async function uploadBlogImageFile(file, btnEl) {
    if (!file) return null;
    if (!['image/jpeg', 'image/png', 'image/webp'].includes(file.type)) {
      showToast('Formato inválido. Envie apenas JPG, PNG ou WebP.', 'error');
      return null;
    }
    if (file.size > 5 * 1024 * 1024) {
      showToast('A imagem deve ter no máximo 5 MB.', 'error');
      return null;
    }

    const origHtml = btnEl ? btnEl.innerHTML : '';
    if (btnEl) {
      btnEl.disabled = true;
      btnEl.innerHTML = `<i data-lucide="loader" class="w-3.5 h-3.5 animate-spin"></i><span>Enviando...</span>`;
      if (window.lucide) window.lucide.createIcons();
    }

    try {
      const fd = new FormData();
      fd.append('image', file);
      const res = await fetch(`${API_BASE}/blog.php?action=upload_image`, {
        method: 'POST',
        headers: { 'Authorization': `Bearer ${state.token}` },
        body: fd
      });
      const data = await res.json();
      if (!res.ok || !data.success || !data.url) {
        throw new Error(data.message || data.error || 'Falha ao enviar imagem.');
      }
      showToast('Imagem enviada com sucesso!', 'success');
      return data.url;
    } catch (err) {
      showToast(err.message || 'Erro ao enviar imagem.', 'error');
      return null;
    } finally {
      if (btnEl) {
        btnEl.disabled = false;
        btnEl.innerHTML = origHtml;
        if (window.lucide) window.lucide.createIcons();
      }
    }
  }

  function insertTextAtCursor(textarea, snippet) {
    if (!textarea) return;
    const start = textarea.selectionStart ?? textarea.value.length;
    const end = textarea.selectionEnd ?? textarea.value.length;
    const before = textarea.value.slice(0, start);
    const after = textarea.value.slice(end);
    textarea.value = before + snippet + after;
    const nextPos = start + snippet.length;
    textarea.focus();
    textarea.setSelectionRange(nextPos, nextPos);
    textarea.dispatchEvent(new Event('input', { bubbles: true }));
  }

  function sanitizeBlogEditorHtml(rawHtml) {
    const tmp = document.createElement('div');
    tmp.innerHTML = String(rawHtml || '');
    tmp.querySelectorAll('script, iframe, object, embed').forEach((el) => el.remove());
    tmp.querySelectorAll('*').forEach((el) => {
      Array.from(el.attributes).forEach((attr) => {
        const name = attr.name.toLowerCase();
        const val = attr.value.trim().toLowerCase();
        if (name.startsWith('on') || ((name === 'href' || name === 'src') && val.startsWith('javascript:'))) {
          el.removeAttribute(attr.name);
        }
      });
    });
    return tmp.innerHTML;
  }

  function syncVisualToTextarea() {
    const visualEl = document.getElementById('admin-blog-visual-editor');
    const textarea = document.getElementById('admin-blog-content');
    if (!visualEl || !textarea) return;
    textarea.value = visualEl.innerHTML.trim();
    if (typeof window.VPTAdmin?.updateBlogSeoScore === 'function') {
      window.VPTAdmin.updateBlogSeoScore();
    }
  }

  function syncTextareaToVisual() {
    const visualEl = document.getElementById('admin-blog-visual-editor');
    const textarea = document.getElementById('admin-blog-content');
    if (!visualEl || !textarea) return;
    const raw = textarea.value.trim();
    const html = raw && !/<[a-z][\s\S]*>/i.test(raw)
      ? raw.split(/\n{2,}/).map((p) => `<p>${escapeHTML(p).replace(/\n/g, '<br>')}</p>`).join('')
      : raw;
    visualEl.innerHTML = sanitizeBlogEditorHtml(html);
  }

  function setBlogEditorContent(html) {
    const textarea = document.getElementById('admin-blog-content');
    if (textarea) textarea.value = String(html || '');
    syncTextareaToVisual();
  }

  function setBlogEditorMode(mode) {
    const visualEl = document.getElementById('admin-blog-visual-editor');
    const toolbar = document.getElementById('admin-blog-wp-toolbar');
    const textarea = document.getElementById('admin-blog-content');
    const btnVisual = document.getElementById('btn-blog-mode-visual');
    const btnHtml = document.getElementById('btn-blog-mode-html');
    if (!visualEl || !textarea) return;

    if (mode === 'html') {
      if (currentBlogEditorMode === 'visual') syncVisualToTextarea();
      currentBlogEditorMode = 'html';
      visualEl.classList.add('hidden');
      if (toolbar) toolbar.classList.add('hidden');
      textarea.classList.remove('hidden');
      if (btnHtml) btnHtml.className = 'px-2.5 py-1 rounded-md bg-white text-[#002776] shadow-2xs cursor-pointer transition-all';
      if (btnVisual) btnVisual.className = 'px-2.5 py-1 rounded-md text-slate-600 hover:text-slate-900 cursor-pointer transition-all';
      textarea.focus();
    } else {
      syncTextareaToVisual();
      currentBlogEditorMode = 'visual';
      textarea.classList.add('hidden');
      visualEl.classList.remove('hidden');
      if (toolbar) toolbar.classList.remove('hidden');
      if (btnVisual) btnVisual.className = 'px-2.5 py-1 rounded-md bg-white text-[#002776] shadow-2xs cursor-pointer transition-all';
      if (btnHtml) btnHtml.className = 'px-2.5 py-1 rounded-md text-slate-600 hover:text-slate-900 cursor-pointer transition-all';
    }
  }

  function refreshWpToolbarState() {
    const visualEl = document.getElementById('admin-blog-visual-editor');
    if (!visualEl || currentBlogEditorMode !== 'visual') return;
    document.querySelectorAll('#admin-blog-wp-toolbar [data-wp-cmd]').forEach((btn) => {
      const cmd = btn.getAttribute('data-wp-cmd');
      try {
        const active = document.queryCommandState(cmd);
        btn.classList.toggle('is-active', !!active);
      } catch (e) {}
    });
  }

  function initWordPressEditor() {
    const visualEl = document.getElementById('admin-blog-visual-editor');
    const textarea = document.getElementById('admin-blog-content');
    const btnVisual = document.getElementById('btn-blog-mode-visual');
    const btnHtml = document.getElementById('btn-blog-mode-html');
    const formatSel = document.getElementById('wp-format-block');
    const colorInput = document.getElementById('wp-text-color');
    const btnQuote = document.getElementById('wp-btn-blockquote');
    const btnLink = document.getElementById('wp-btn-link');

    if (btnVisual) btnVisual.addEventListener('click', () => setBlogEditorMode('visual'));
    if (btnHtml) btnHtml.addEventListener('click', () => setBlogEditorMode('html'));

    if (visualEl) {
      visualEl.addEventListener('input', syncVisualToTextarea);
      visualEl.addEventListener('keyup', refreshWpToolbarState);
      visualEl.addEventListener('mouseup', refreshWpToolbarState);
    }
    if (textarea) {
      textarea.addEventListener('input', () => {
        if (typeof window.VPTAdmin?.updateBlogSeoScore === 'function') {
          window.VPTAdmin.updateBlogSeoScore();
        }
      });
    }

    document.querySelectorAll('#admin-blog-wp-toolbar [data-wp-cmd]').forEach((btn) => {
      btn.addEventListener('mousedown', (e) => e.preventDefault());
      btn.addEventListener('click', () => {
        const cmd = btn.getAttribute('data-wp-cmd');
        if (!visualEl || !cmd) return;
        visualEl.focus();
        document.execCommand(cmd, false, null);
        syncVisualToTextarea();
        refreshWpToolbarState();
      });
    });

    if (formatSel) {
      formatSel.addEventListener('change', () => {
        if (!visualEl) return;
        visualEl.focus();
        document.execCommand('formatBlock', false, `<${formatSel.value}>`);
        syncVisualToTextarea();
      });
    }

    if (btnQuote) {
      btnQuote.addEventListener('mousedown', (e) => e.preventDefault());
      btnQuote.addEventListener('click', () => {
        if (!visualEl) return;
        visualEl.focus();
        document.execCommand('formatBlock', false, '<BLOCKQUOTE>');
        syncVisualToTextarea();
      });
    }

    if (colorInput) {
      colorInput.addEventListener('input', () => {
        if (!visualEl) return;
        visualEl.focus();
        document.execCommand('foreColor', false, colorInput.value);
        syncVisualToTextarea();
      });
    }

    if (btnLink) {
      btnLink.addEventListener('mousedown', (e) => e.preventDefault());
      btnLink.addEventListener('click', async () => {
        if (!visualEl) return;
        const url = await window.vptPrompt('Informe a URL do link (https://... ou /caminho):', 'https://', 'Inserir link');
        if (!url) return;
        const cleanUrl = url.trim();
        if (!/^https?:\/\//i.test(cleanUrl) && !cleanUrl.startsWith('/')) {
          showToast('Link inválido: utilize https://, http:// ou /caminho.', 'error');
          return;
        }
        visualEl.focus();
        document.execCommand('createLink', false, cleanUrl);
        syncVisualToTextarea();
      });
    }
  }

  function setupBlogAdminHandlers() {
    initWordPressEditor();
    const coverInput = document.getElementById('admin-blog-cover-image');
    const coverFileInput = document.getElementById('admin-blog-cover-file');
    const btnUploadCover = document.getElementById('btn-upload-blog-cover');
    const contentImageFileInput = document.getElementById('admin-blog-content-image-file');
    const btnUploadContentImage = document.getElementById('btn-upload-blog-content-image');

    if (coverInput) {
      coverInput.addEventListener('input', () => updateBlogCoverPreview(coverInput.value));
    }
    if (btnUploadCover && coverFileInput) {
      btnUploadCover.addEventListener('click', () => coverFileInput.click());
      coverFileInput.addEventListener('change', async () => {
        const file = coverFileInput.files && coverFileInput.files[0];
        if (!file) return;
        const uploadedUrl = await uploadBlogImageFile(file, btnUploadCover);
        if (uploadedUrl && coverInput) {
          coverInput.value = uploadedUrl;
          updateBlogCoverPreview(uploadedUrl);
        }
        coverFileInput.value = '';
      });
    }
    if (btnUploadContentImage && contentImageFileInput) {
      btnUploadContentImage.addEventListener('click', () => contentImageFileInput.click());
      contentImageFileInput.addEventListener('change', async () => {
        const file = contentImageFileInput.files && contentImageFileInput.files[0];
        if (!file) return;
        const uploadedUrl = await uploadBlogImageFile(file, btnUploadContentImage);
        if (uploadedUrl) {
          const titleVal = (document.getElementById('admin-blog-title')?.value || 'Imagem ilustrativa do artigo').trim();
          const safeAlt = escapeHTML(titleVal);
          const snippet = `\n<figure class="my-6">\n  <img src="${uploadedUrl}" alt="${safeAlt}" class="w-full rounded-2xl shadow-sm" loading="lazy">\n</figure>\n`;
          if (currentBlogEditorMode === 'visual') {
            const visualEl = document.getElementById('admin-blog-visual-editor');
            if (visualEl) {
              visualEl.focus();
              document.execCommand('insertHTML', false, snippet);
              syncVisualToTextarea();
            }
          } else {
            insertTextAtCursor(document.getElementById('admin-blog-content'), snippet);
          }
        }
        contentImageFileInput.value = '';
      });
    }
    const btnCreate = document.getElementById('btn-create-admin-blog');
    const btnRefresh = document.getElementById('btn-refresh-admin-blog');
    const modal = document.getElementById('admin-blog-modal');
    const closeBtn = document.getElementById('close-admin-blog-modal-btn');
    const cancelBtn = document.getElementById('btn-cancel-admin-blog');
    const form = document.getElementById('form-admin-blog');
    const msgBox = document.getElementById('admin-blog-form-msg');

    const searchInput = document.getElementById('admin-blog-search-input');
    const filterCat = document.getElementById('admin-blog-filter-category');
    const filterStatus = document.getElementById('admin-blog-filter-status');
    const filterMonth = document.getElementById('admin-blog-filter-month');
    const filterOrder = document.getElementById('admin-blog-filter-order');

    // Botões de alternância de visualização
    const btnViewTable = document.getElementById('btn-admin-blog-view-table');
    const btnViewTimeline = document.getElementById('btn-admin-blog-view-timeline');
    const tableView = document.getElementById('admin-blog-table-view');
    const timelineView = document.getElementById('admin-blog-timeline-view');

    if (btnViewTable && btnViewTimeline) {
      btnViewTable.addEventListener('click', () => {
        state.blogViewMode = 'table';
        tableView.classList.remove('hidden');
        timelineView.classList.add('hidden');
        btnViewTable.className = 'px-3 py-1.5 rounded-lg bg-white shadow-2xs text-slate-900 flex items-center gap-1 cursor-pointer transition-all';
        btnViewTimeline.className = 'px-3 py-1.5 rounded-lg text-slate-600 hover:text-slate-900 flex items-center gap-1 cursor-pointer transition-all';
        renderAdminBlogTable();
      });

      btnViewTimeline.addEventListener('click', () => {
        state.blogViewMode = 'timeline';
        timelineView.classList.remove('hidden');
        tableView.classList.add('hidden');
        btnViewTimeline.className = 'px-3 py-1.5 rounded-lg bg-white shadow-2xs text-slate-900 flex items-center gap-1 cursor-pointer transition-all';
        btnViewTable.className = 'px-3 py-1.5 rounded-lg text-slate-600 hover:text-slate-900 flex items-center gap-1 cursor-pointer transition-all';
        renderAdminBlogTimeline();
      });
    }

    // Modal de Reagendamento
    const rescheduleModal = document.getElementById('admin-blog-reschedule-modal');
    const closeRescheduleBtn = document.getElementById('close-admin-blog-reschedule-modal-btn');
    const cancelRescheduleBtn = document.getElementById('btn-cancel-admin-blog-reschedule');
    const saveRescheduleBtn = document.getElementById('btn-save-admin-blog-reschedule');
    const publishNowBtn = document.getElementById('btn-admin-blog-publish-now');
    const rescheduleMsg = document.getElementById('admin-blog-reschedule-msg');

    function closeRescheduleModal() {
      if (rescheduleModal) rescheduleModal.classList.add('hidden');
    }

    if (closeRescheduleBtn) closeRescheduleBtn.addEventListener('click', closeRescheduleModal);
    if (cancelRescheduleBtn) cancelRescheduleBtn.addEventListener('click', closeRescheduleModal);
    if (rescheduleModal) {
      rescheduleModal.addEventListener('click', (e) => {
        if (e.target === rescheduleModal) closeRescheduleModal();
      });
    }

    // Ação: Publicar Agora pelo Modal de Reagendamento
    if (publishNowBtn) {
      publishNowBtn.addEventListener('click', async () => {
        const id = Number(document.getElementById('admin-blog-reschedule-id')?.value);
        if (!id) return;
        try {
          const res = await fetch(`${API_BASE}/blog.php?action=quick_schedule`, {
            method: 'POST',
            headers: {
              'Content-Type': 'application/json',
              'Authorization': `Bearer ${state.token}`
            },
            body: JSON.stringify({ id, publish_now: true })
          });
          const data = await res.json();
          if (res.ok && data.success) {
            showToast(data.message || 'Artigo publicado imediatamente!', 'success');
            closeRescheduleModal();
            fetchAdminBlogData();
          } else {
            if (rescheduleMsg) {
              rescheduleMsg.textContent = data.error || 'Erro ao publicar artigo.';
              rescheduleMsg.className = 'text-xs font-bold p-2.5 rounded-xl bg-rose-50 text-rose-700 block border border-rose-200';
            }
          }
        } catch (err) {
          if (rescheduleMsg) {
            rescheduleMsg.textContent = 'Erro de comunicação ao publicar.';
            rescheduleMsg.className = 'text-xs font-bold p-2.5 rounded-xl bg-rose-50 text-rose-700 block border border-rose-200';
          }
        }
      });
    }

    // Ação: Salvar Nova Data
    if (saveRescheduleBtn) {
      saveRescheduleBtn.addEventListener('click', async () => {
        const id = Number(document.getElementById('admin-blog-reschedule-id')?.value);
        const newDate = document.getElementById('admin-blog-reschedule-new-date')?.value;
        if (!id || !newDate) {
          showToast('Por favor, selecione uma nova data e hora.', 'error');
          return;
        }

        try {
          const res = await fetch(`${API_BASE}/blog.php?action=quick_schedule`, {
            method: 'POST',
            headers: {
              'Content-Type': 'application/json',
              'Authorization': `Bearer ${state.token}`
            },
            body: JSON.stringify({ id, created_at: newDate.replace('T', ' ') + ':00' })
          });
          const data = await res.json();
          if (res.ok && data.success) {
            showToast(data.message || 'Data alterada com sucesso!', 'success');
            closeRescheduleModal();
            fetchAdminBlogData();
          } else {
            if (rescheduleMsg) {
              rescheduleMsg.textContent = data.error || 'Erro ao reagendar artigo.';
              rescheduleMsg.className = 'text-xs font-bold p-2.5 rounded-xl bg-rose-50 text-rose-700 block border border-rose-200';
            }
          }
        } catch (err) {
          if (rescheduleMsg) {
            rescheduleMsg.textContent = 'Erro de comunicação ao reagendar.';
            rescheduleMsg.className = 'text-xs font-bold p-2.5 rounded-xl bg-rose-50 text-rose-700 block border border-rose-200';
          }
        }
      });
    }

    // Modal de Pré-Visualização
    const previewModal = document.getElementById('admin-blog-preview-modal');
    const closePreviewBtn = document.getElementById('close-admin-blog-preview-modal-btn');
    const closePreviewBtn2 = document.getElementById('btn-close-admin-blog-preview');

    function closePreviewModal() {
      if (previewModal) previewModal.classList.add('hidden');
    }
    if (closePreviewBtn) closePreviewBtn.addEventListener('click', closePreviewModal);
    if (closePreviewBtn2) closePreviewBtn2.addEventListener('click', closePreviewModal);
    if (previewModal) {
      previewModal.addEventListener('click', (e) => {
        if (e.target === previewModal) closePreviewModal();
      });
    }

        // Modal de Controle de Cliques / Views
    const viewsModal = document.getElementById('admin-blog-views-modal');
    const closeViewsModalBtn = document.getElementById('close-blog-views-modal-btn');
    const cancelViewsModalBtn = document.getElementById('btn-cancel-blog-views');
    const formViews = document.getElementById('form-admin-blog-views');
    const viewsInput = document.getElementById('admin-blog-views-input');
    const viewsMsg = document.getElementById('admin-blog-views-msg');

    function closeBlogViewsModal() {
      if (viewsModal) viewsModal.classList.add('hidden');
    }

    if (closeViewsModalBtn) closeViewsModalBtn.addEventListener('click', closeBlogViewsModal);
    if (cancelViewsModalBtn) cancelViewsModalBtn.addEventListener('click', closeBlogViewsModal);
    if (viewsModal) {
      viewsModal.addEventListener('click', (e) => {
        if (e.target === viewsModal) closeBlogViewsModal();
      });
    }

    document.querySelectorAll('.btn-quick-views-preset').forEach(btn => {
      btn.addEventListener('click', () => {
        if (!viewsInput) return;
        if (btn.dataset.val !== undefined) {
          viewsInput.value = Number(btn.dataset.val);
        } else if (btn.dataset.add !== undefined) {
          const current = Math.max(0, Number(viewsInput.value || 0));
          viewsInput.value = current + Number(btn.dataset.add);
        }
      });
    });

    if (formViews) {
      formViews.addEventListener('submit', async (e) => {
        e.preventDefault();
        const id = Number(document.getElementById('admin-blog-views-id')?.value);
        const newViews = Math.max(0, Number(viewsInput?.value || 0));
        if (!id) return;

        const saveBtn = document.getElementById('btn-save-blog-views');
        const origHtml = saveBtn ? saveBtn.innerHTML : '';
        if (saveBtn) {
          saveBtn.disabled = true;
          saveBtn.innerHTML = `<i data-lucide="loader" class="w-3.5 h-3.5 animate-spin"></i><span>Salvando...</span>`;
          if (window.lucide) window.lucide.createIcons();
        }

        try {
          const res = await fetch(`${API_BASE}/blog.php?action=update_views`, {
            method: 'POST',
            headers: {
              'Content-Type': 'application/json',
              'Authorization': `Bearer ${state.token}`
            },
            body: JSON.stringify({ id, views_count: newViews })
          });
          const data = await res.json();
          if (res.ok && data.success) {
            showToast(data.message || 'Cliques atualizados com sucesso!', 'success');
            const targetPost = (state.blog || []).find(p => Number(p.id) === id);
            if (targetPost) {
              targetPost.views_count = newViews;
              targetPost.views = newViews;
            }
            const targetFiltered = (state.filteredBlog || []).find(p => Number(p.id) === id);
            if (targetFiltered) {
              targetFiltered.views_count = newViews;
              targetFiltered.views = newViews;
            }
            closeBlogViewsModal();
            const totalViews = (state.blog || []).reduce((acc, p) => acc + Number(p.views_count || p.views || 0), 0);
            const statViewsEl = document.getElementById('admin-blog-stat-views');
            if (statViewsEl) statViewsEl.textContent = totalViews.toLocaleString('pt-BR');
            renderAdminBlogView();
          } else {
            if (viewsMsg) {
              viewsMsg.textContent = data.error || 'Erro ao atualizar cliques.';
              viewsMsg.className = 'text-xs font-bold p-2.5 rounded-xl bg-rose-50 text-rose-700 block border border-rose-200';
            }
          }
        } catch (err) {
          if (viewsMsg) {
            viewsMsg.textContent = 'Erro de comunicação ao salvar cliques.';
            viewsMsg.className = 'text-xs font-bold p-2.5 rounded-xl bg-rose-50 text-rose-700 block border border-rose-200';
          }
        } finally {
          if (saveBtn) {
            saveBtn.disabled = false;
            saveBtn.innerHTML = origHtml;
            if (window.lucide) window.lucide.createIcons();
          }
        }
      });
    }

    function closeBlogModal() {
      if (modal) modal.classList.add('hidden');
    }

    if (btnCreate) btnCreate.addEventListener('click', () => openAdminBlogModal(null));
    if (btnRefresh) btnRefresh.addEventListener('click', () => fetchAdminBlogData());
    if (closeBtn) closeBtn.addEventListener('click', closeBlogModal);
    if (cancelBtn) cancelBtn.addEventListener('click', closeBlogModal);
    if (modal) {
      modal.addEventListener('click', (e) => {
        if (e.target === modal) closeBlogModal();
      });
    }

    function filterAdminBlog() {
      const q = (searchInput?.value || '').toLowerCase().trim();
      const c = filterCat?.value || 'all';
      const s = filterStatus?.value || 'all';
      const m = filterMonth?.value || 'all';
      const now = new Date();

      state.filteredBlog = state.blog.filter(p => {
        if (c !== 'all' && p.category !== c) return false;
        if (m !== 'all' && (!p.created_at || !p.created_at.startsWith(m))) return false;

        const postDate = p.created_at ? new Date(p.created_at.replace(/-/g, '/')) : null;
        const isScheduled = Number(p.is_published) === 1 && postDate && postDate > now;

        if (s === 'published' && (Number(p.is_published) !== 1 || isScheduled)) return false;
        if (s === 'scheduled' && !isScheduled) return false;
        if (s === 'draft' && Number(p.is_published) === 1) return false;

        if (q) {
          const hay = `${p.title} ${p.excerpt} ${p.author} ${p.tags || ''}`.toLowerCase();
          if (!hay.includes(q)) return false;
        }
        return true;
      });
      const order = filterOrder?.value || 'date-desc';
      state.filteredBlog.sort((a, b) => {
        const viewsA = Number(a.views_count || a.views || 0);
        const viewsB = Number(b.views_count || b.views || 0);
        const timeA = a.created_at ? new Date(a.created_at.replace(/-/g, '/')).getTime() : 0;
        const timeB = b.created_at ? new Date(b.created_at.replace(/-/g, '/')).getTime() : 0;
        if (order === 'views-desc') {
          return viewsB - viewsA || timeB - timeA;
        } else if (order === 'views-asc') {
          return viewsA - viewsB || timeB - timeA;
        } else if (order === 'date-asc') {
          return timeA - timeB;
        } else if (order === 'title-asc') {
          return (a.title || '').localeCompare(b.title || '', 'pt-BR');
        } else {
          return timeB - timeA;
        }
      });

      renderAdminBlogView();
      updateExportFilteredCount();
    }

    // Função auxiliar para escapar células CSV compatíveis com RFC 4180 e Excel
    function escapeCSVCell(val) {
      if (val === null || val === undefined) return '""';
      let clean = String(val).replace(/\r\n/g, ' ').replace(/\n/g, ' ').replace(/\r/g, ' ').replace(/"/g, '""');
      // Anti-CSV / Formula Injection Mitigation
      if (/^[=\+\-@\t\r]/.test(clean)) {
        clean = "'" + clean;
      }
      return `"${clean}"`;
    }

    // Exportar Artigos para CSV de Controle Interno (Delimitador ; e BOM UTF-8)
    function exportAdminBlogCSV(onlyFiltered = false) {
      const list = onlyFiltered ? (state.filteredBlog || []) : (state.blog || []);
      if (!list || list.length === 0) {
        showToast('Nenhum artigo disponível para exportação.', 'warning');
        return;
      }

      const now = new Date();
      const delimiter = ';';
      const headers = [
        'ID',
        'Número',
        'Título',
        'Slug',
        'Categoria',
        'Status Editorial',
        'Data / Agendamento',
        'Tempo de Leitura (min)',
        'Visualizações',
        'Autor',
        'Tags / Palavras-chave',
        'Resumo da Pauta',
        'URL Oficial'
      ];

      let counter = 1;
      const rows = list.map(p => {
        const isPub = Number(p.is_published) === 1;
        const postDate = p.created_at ? new Date(p.created_at.replace(/-/g, '/')) : null;
        let statusStr = 'Rascunho / Pausado';
        if (isPub) {
          if (postDate && postDate > now) {
            statusStr = 'Agendado Futuro';
          } else {
            statusStr = 'No Ar (Publicado)';
          }
        }

        const catBadge = BLOG_CATEGORY_BADGES[p.category];
        const catName = catBadge ? catBadge.name : (p.category || 'Geral');
        const readTime = p.read_time_minutes || p.read_time || 5;
        const views = p.views_count || p.views || 0;
        const fullUrl = `https://vocepodetudo.com/artigo/${encodeURIComponent(p.slug || p.id || '')}`;

        return [
          escapeCSVCell(p.id),
          escapeCSVCell(counter++),
          escapeCSVCell(p.title),
          escapeCSVCell(p.slug),
          escapeCSVCell(catName),
          escapeCSVCell(statusStr),
          escapeCSVCell(p.created_at || ''),
          escapeCSVCell(readTime),
          escapeCSVCell(views),
          escapeCSVCell(p.author || 'Equipe Você Pode Tudo'),
          escapeCSVCell(p.tags || ''),
          escapeCSVCell(p.excerpt || ''),
          escapeCSVCell(fullUrl)
        ].join(delimiter);
      });

      const csvContent = '\uFEFF' + [headers.map(escapeCSVCell).join(delimiter), ...rows].join('\r\n');
      const blob = new Blob([csvContent], { type: 'text/csv;charset=utf-8;' });
      const url = URL.createObjectURL(blob);
      const link = document.createElement('a');
      link.href = url;
      const dateStr = new Date().toISOString().slice(0, 10);
      const suffix = onlyFiltered ? 'filtrados' : 'controle_interno';
      link.download = `vocepodetudo_artigos_blog_${suffix}_${dateStr}.csv`;
      document.body.appendChild(link);
      link.click();
      document.body.removeChild(link);
      setTimeout(() => URL.revokeObjectURL(url), 1000);

      showToast(`Planilha CSV baixada com sucesso (${list.length} artigos para controle interno)!`, 'success');
    }

    // Exportar Lista em Documento de Texto (.TXT) para Controle Interno Offline
    function exportAdminBlogTXT(onlyFiltered = false) {
      const list = onlyFiltered ? (state.filteredBlog || []) : (state.blog || []);
      if (!list || list.length === 0) {
        showToast('Nenhum artigo disponível para exportação.', 'warning');
        return;
      }

      const now = new Date();
      const dateHeaderStr = now.toLocaleDateString('pt-BR') + ' às ' + now.toLocaleTimeString('pt-BR', { hour: '2-digit', minute: '2-digit' });
      const sep = '='.repeat(80);
      const subSep = '-'.repeat(80);

      let txt = '';
      txt += sep + '\r\n';
      txt += 'PORTAL VOCÊ PODE TUDO (vocepodetudo.com)\r\n';
      txt += 'CONTROLE INTERNO EDITORIAL — LISTA COMPLETA DE ARTIGOS DO BLOG\r\n';
      txt += sep + '\r\n';
      txt += `Data de Emissão: ${dateHeaderStr}\r\n`;
      txt += `Total de Artigos Listados: ${list.length} item(ns)\r\n`;
      txt += `Filtro Aplicado: ${onlyFiltered ? 'Seleção Atual da Tabela' : 'Acervo Completo (Todos os Artigos)'}\r\n`;
      txt += 'Finalidade: Gestão editorial, planejamento de pautas, agendamentos e arquivo offline.\r\n';
      txt += sep + '\r\n\r\n';

      list.forEach((p, index) => {
        const numStr = String(index + 1).padStart(3, '0');
        const isPub = Number(p.is_published) === 1;
        const postDate = p.created_at ? new Date(p.created_at.replace(/-/g, '/')) : null;
        let statusStr = 'Rascunho / Pausado';
        if (isPub) {
          if (postDate && postDate > now) {
            statusStr = 'Agendado Futuro';
          } else {
            statusStr = 'No Ar (Publicado)';
          }
        }

        const catBadge = BLOG_CATEGORY_BADGES[p.category];
        const catName = catBadge ? catBadge.name : (p.category || 'Geral');
        const readTime = p.read_time_minutes || p.read_time || 5;
        const views = p.views_count || p.views || 0;
        const fullUrl = `https://vocepodetudo.com/artigo/${encodeURIComponent(p.slug || p.id || '')}`;
        const dateFormatted = p.created_at ? p.created_at.replace('T', ' ').substring(0, 16) : '--';

        txt += `[${numStr}] ${p.title || 'Sem Título'}\r\n`;
        txt += subSep + '\r\n';
        txt += `• ID do Sistema: ${p.id}\r\n`;
        txt += `• Categoria: ${catName} (${p.category || 'geral'})\r\n`;
        txt += `• Status Editorial: ${statusStr}\r\n`;
        txt += `• Data / Agendamento: ${dateFormatted}\r\n`;
        txt += `• Tempo de Leitura: ${readTime} min | Leituras Auditadas: ${views}\r\n`;
        txt += `• Autor: ${p.author || 'Equipe Editorial Você Pode Tudo'}\r\n`;
        txt += `• Palavras-Chave / Tags: ${p.tags || 'Geral'}\r\n`;
        txt += `• Link Oficial: ${fullUrl}\r\n`;
        if (p.excerpt) {
          txt += `• Resumo da Pauta:\r\n  ${p.excerpt.trim()}\r\n`;
        }
        txt += subSep + '\r\n\r\n';
      });

      txt += sep + '\r\n';
      txt += 'FIM DO RELATÓRIO EDITORIAL DE CONTROLE INTERNO — VOCÊ PODE TUDO\r\n';
      txt += sep + '\r\n';

      const blob = new Blob([txt], { type: 'text/plain;charset=utf-8;' });
      const url = URL.createObjectURL(blob);
      const link = document.createElement('a');
      link.href = url;
      const dateStr = new Date().toISOString().slice(0, 10);
      const suffix = onlyFiltered ? 'filtrados' : 'controle_interno';
      link.download = `vocepodetudo_artigos_blog_${suffix}_${dateStr}.txt`;
      document.body.appendChild(link);
      link.click();
      document.body.removeChild(link);
      setTimeout(() => URL.revokeObjectURL(url), 1000);

      showToast(`Lista em texto (.TXT) baixada com sucesso (${list.length} artigos para controle interno)!`, 'success');
    }

    // Exportar Artigos para JSON Estruturado (Backup / Integrações - Exclusivo Administrador)
    function exportAdminBlogJSON() {
      if (state.userRole !== 'admin') {
        showToast('Acesso negado: a exportação de dados é restrita ao administrador pleno.', 'error');
        return;
      }

      const list = state.blog || [];
      if (!list || list.length === 0) {
        showToast('Nenhum artigo disponível para exportação.', 'warning');
        return;
      }

      const payload = {
        plataforma: 'Você Pode Tudo',
        origem: 'vocepodetudo.com',
        exportado_em: new Date().toISOString(),
        total_artigos: list.length,
        artigos: list
      };

      const jsonContent = JSON.stringify(payload, null, 2);
      const blob = new Blob([jsonContent], { type: 'application/json;charset=utf-8;' });
      const url = URL.createObjectURL(blob);
      const link = document.createElement('a');
      link.href = url;
      const dateStr = new Date().toISOString().slice(0, 10);
      link.download = `vocepodetudo_artigos_blog_backup_${dateStr}.json`;
      document.body.appendChild(link);
      link.click();
      document.body.removeChild(link);
      setTimeout(() => URL.revokeObjectURL(url), 1000);

      showToast(`Backup JSON exportado com sucesso (${list.length} artigos)!`, 'success');
    }

    // Listeners do Dropdown e Botões de Exportação
    const btnExportToggle = document.getElementById('btn-admin-blog-export-toggle');
    const exportMenu = document.getElementById('admin-blog-export-menu');
    const btnExportCSVFiltered = document.getElementById('btn-export-blog-csv-filtered');
    const btnExportCSVAll = document.getElementById('btn-export-blog-csv-all');
    const btnExportJSON = document.getElementById('btn-export-blog-json');
    const btnQuickExport = document.getElementById('btn-quick-export-blog-csv');
    const exportFilteredCountLabel = document.getElementById('export-filtered-count-label');

    function updateExportFilteredCount() {
      if (exportFilteredCountLabel) {
        const count = (state.filteredBlog || []).length;
        exportFilteredCountLabel.textContent = `${count} artigo${count === 1 ? '' : 's'} visíveis`;
      }
    }

    if (btnExportToggle && exportMenu) {
      btnExportToggle.addEventListener('click', (e) => {
        e.stopPropagation();
        exportMenu.classList.toggle('hidden');
        updateExportFilteredCount();
      });

      document.addEventListener('click', (e) => {
        if (!exportMenu.contains(e.target) && e.target !== btnExportToggle) {
          exportMenu.classList.add('hidden');
        }
      });
    }

    if (btnExportCSVFiltered) {
      btnExportCSVFiltered.addEventListener('click', () => {
        if (exportMenu) exportMenu.classList.add('hidden');
        exportAdminBlogCSV(true);
      });
    }

    if (btnExportCSVAll) {
      btnExportCSVAll.addEventListener('click', () => {
        if (exportMenu) exportMenu.classList.add('hidden');
        exportAdminBlogCSV(false);
      });
    }

    const btnExportTXTAll = document.getElementById('btn-export-blog-txt-all');
    if (btnExportTXTAll) {
      btnExportTXTAll.addEventListener('click', () => {
        if (exportMenu) exportMenu.classList.add('hidden');
        exportAdminBlogTXT(false);
      });
    }

    const btnQuickExportTXT = document.getElementById('btn-quick-export-blog-txt');
    if (btnQuickExportTXT) {
      btnQuickExportTXT.addEventListener('click', () => {
        exportAdminBlogTXT(false);
      });
    }

    if (btnExportJSON) {
      btnExportJSON.addEventListener('click', () => {
        if (exportMenu) exportMenu.classList.add('hidden');
        exportAdminBlogJSON();
      });
    }

    if (btnQuickExport) {
      btnQuickExport.addEventListener('click', () => {
        exportAdminBlogCSV(false);
      });
    }

    if (searchInput) searchInput.addEventListener('input', filterAdminBlog);
    if (filterCat) filterCat.addEventListener('change', filterAdminBlog);
    if (filterStatus) filterStatus.addEventListener('change', filterAdminBlog);
    if (filterMonth) filterMonth.addEventListener('change', filterAdminBlog);
    if (filterOrder) filterOrder.addEventListener('change', filterAdminBlog);

    // ==========================================
    // AÇÕES EM LOTE (BULK ACTIONS)
    // ==========================================
    const checkAllBox = document.getElementById('admin-blog-check-all');
    if (checkAllBox) {
      checkAllBox.addEventListener('change', (e) => {
        if (!state.selectedBlogIds) state.selectedBlogIds = new Set();
        const isChecked = e.currentTarget.checked;
        (state.filteredBlog || []).forEach(p => {
          const id = Number(p.id);
          if (isChecked) {
            state.selectedBlogIds.add(id);
          } else {
            state.selectedBlogIds.delete(id);
          }
        });
        renderAdminBlogTable();
      });
    }

    async function executeBlogBulkAction(actionType, extraData = {}) {
      if (state.userRole !== 'admin') {
        showToast('Acesso negado: operações em lote são restritas ao administrador.', 'error');
        return;
      }
      const ids = Array.from(state.selectedBlogIds || []);
      if (ids.length === 0) {
        showToast('Nenhum artigo selecionado.', 'warning');
        return;
      }

      if (actionType === 'delete') {
        if (!(await window.vptConfirm(`Tem certeza que deseja excluir permanentemente ${ids.length} artigo(s) selecionados?`, 'Excluir artigos em lote', 'danger'))) return;
      }

      try {
        const res = await fetch(`${API_BASE}/blog.php?action=bulk_action`, {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json',
            'Authorization': `Bearer ${state.token}`
          },
          body: JSON.stringify({
            action_type: actionType,
            ids: ids,
            ...extraData
          })
        });
        const data = await res.json();
        if (res.ok && data.success) {
          showToast(data.message || 'Operação realizada com sucesso!', 'success');
          state.selectedBlogIds.clear();
          updateBulkActionBar();
          fetchAdminBlogData();
        } else {
          showToast(data.message || data.error || 'Erro ao processar ação em lote.', 'error');
        }
      } catch (err) {
        showToast('Erro de comunicação ao executar ação em lote.', 'error');
      }
    }

    document.getElementById('btn-bulk-publish-now')?.addEventListener('click', () => executeBlogBulkAction('publish_now'));
    document.getElementById('btn-bulk-reschedule-forward')?.addEventListener('click', () => executeBlogBulkAction('reschedule_days', { days: 7 }));
    document.getElementById('btn-bulk-reschedule-month')?.addEventListener('click', () => executeBlogBulkAction('reschedule_days', { days: 30 }));
    document.getElementById('btn-bulk-draft')?.addEventListener('click', () => executeBlogBulkAction('to_draft'));
    document.getElementById('btn-bulk-push')?.addEventListener('click', async () => {
      if (state.userRole !== 'admin') {
        showToast('Acesso restrito: apenas administradores podem disparar notificações push.', 'error');
        return;
      }
      const ids = Array.from(state.selectedBlogIds || []);
      if (ids.length === 0) {
        showToast('Nenhum artigo selecionado para notificação.', 'warning');
        return;
      }
      const selectedPosts = state.blog.filter(p => ids.includes(Number(p.id)));
      if (selectedPosts.length === 0) return;

      const firstPost = selectedPosts[0];
      const count = selectedPosts.length;
      const confirmMsg = count === 1 
        ? `Deseja disparar Notificação Push aos inscritos para o artigo selecionado "${firstPost.title}"?`
        : `Deseja disparar Notificação Push aos inscritos anunciando o destaque "${firstPost.title}" e mais ${count - 1} novos artigos?`;

      if (!(await window.vptConfirm(confirmMsg, 'Disparar notificação push'))) return;

      const articleUrl = `https://vocepodetudo.com/artigo/${encodeURIComponent(firstPost.slug || firstPost.id)}`;
      const title = count === 1 ? `Novo Artigo: ${firstPost.title}` : `Novos Artigos no Blog Você Pode Tudo (${count} publicações)`;
      const body = firstPost.excerpt || 'Confira os novos conteúdos práticos de carreira, cursos e direitos!';

      try {
        const token = state.token || localStorage.getItem('vpt_admin_token') || sessionStorage.getItem('vpt_auth_token');
        const res = await fetch(`${API_BASE}/push.php?action=send`, {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json',
            'Authorization': `Bearer ${token}`
          },
          body: JSON.stringify({ title, body, url: articleUrl })
        });
        const data = await res.json();
        if (res.ok && data.success) {
          showToast(data.message || 'Notificação Push enviada com sucesso aos inscritos!', 'success');
        } else {
          showToast(data.error || 'Erro ao disparar notificação push.', 'error');
        }
      } catch (err) {
        showToast('Erro de comunicação ao enviar push.', 'error');
      }
    });
    document.getElementById('btn-bulk-reset-views')?.addEventListener('click', async () => {
      const ids = Array.from(state.selectedBlogIds || []);
      if (ids.length === 0) {
        showToast('Nenhum artigo selecionado.', 'warning');
        return;
      }
      if (!(await window.vptConfirm(`Deseja realmente ZERAR a contagem de cliques de ${ids.length} artigo(s) selecionado(s)? Esta ação não pode ser desfeita.`, 'Zerar cliques', 'danger'))) return;
      executeBlogBulkAction('reset_views');
    });

    document.getElementById('btn-bulk-delete')?.addEventListener('click', () => executeBlogBulkAction('delete'));
    document.getElementById('btn-bulk-clear')?.addEventListener('click', () => {
      state.selectedBlogIds.clear();
      renderAdminBlogTable();
    });

    ['admin-blog-title', 'admin-blog-excerpt', 'admin-blog-content', 'admin-blog-tags'].forEach(id => {
      document.getElementById(id)?.addEventListener('input', updateBlogSeoScore);
    });

    const titleField = document.getElementById('admin-blog-title');
    const slugField = document.getElementById('admin-blog-slug');
    const genSlugBtn = document.getElementById('btn-generate-blog-slug');

    if (titleField && slugField) {
      titleField.addEventListener('input', () => {
        const isNew = !document.getElementById('admin-blog-id')?.value;
        if (isNew && !slugManuallyEdited) {
          slugField.value = generateClientSlug(titleField.value);
        }
        validateAdminSlugCoherence();
      });
      slugField.addEventListener('input', () => {
        slugManuallyEdited = true;
        validateAdminSlugCoherence();
      });
    }
    if (genSlugBtn && titleField && slugField) {
      genSlugBtn.addEventListener('click', () => {
        slugField.value = generateClientSlug(titleField.value);
        slugManuallyEdited = true;
        validateAdminSlugCoherence();
      });
    }

    // ==========================================
    // RANKING TOP ARTIGOS MAIS LIDOS
    // ==========================================
    const rankingModal = document.getElementById('admin-blog-ranking-modal');
    const btnOpenRanking = document.getElementById('btn-open-blog-ranking-modal');
    const closeRankingBtn1 = document.getElementById('close-blog-ranking-modal-btn');
    const closeRankingBtn2 = document.getElementById('btn-close-blog-ranking');

    function closeBlogRankingModal() {
      if (rankingModal) rankingModal.classList.add('hidden');
    }

    function openBlogRankingModal() {
      const listEl = document.getElementById('admin-blog-ranking-list');
      if (!rankingModal || !listEl) return;

      const sorted = (state.blog || []).toSorted((a, b) => {
        const vA = Number(a.views_count || a.views || 0);
        const vB = Number(b.views_count || b.views || 0);
        return vB - vA;
      }).slice(0, 10);

      if (sorted.length === 0) {
        listEl.innerHTML = '<p class="text-xs text-slate-400 py-6 text-center">Nenhum dado de leitura registrado ainda.</p>';
      } else {
        listEl.innerHTML = sorted.map((p, index) => {
          const rank = index + 1;
          const views = Number(p.views_count || p.views || 0);
          const catInfo = BLOG_CATEGORY_BADGES[p.category] || { class: 'bg-slate-100 text-slate-800', name: p.category };
          const badgeIcon = rank === 1 ? '🥇' : rank === 2 ? '🥈' : rank === 3 ? '🥉' : `#${rank}`;
          const badgeBg = rank === 1 ? 'bg-amber-100 text-amber-950 border border-amber-300 font-black' : rank === 2 ? 'bg-slate-200 text-slate-900 border border-slate-300 font-black' : rank === 3 ? 'bg-amber-50 text-amber-900 border border-amber-200 font-black' : 'bg-slate-100 text-slate-600 font-bold';

          return `
            <div class="p-3.5 rounded-2xl bg-slate-50 border border-slate-200 flex items-center justify-between gap-3 hover:bg-white hover:shadow-xs transition-all">
              <div class="flex items-center gap-3 flex-1 min-w-0">
                <span class="w-8 h-8 rounded-xl flex items-center justify-center text-sm ${badgeBg} flex-shrink-0">
                  ${badgeIcon}
                </span>
                <div class="min-w-0 flex-1">
                  <div class="font-bold text-slate-900 text-xs truncate">${escapeHTML(p.title)}</div>
                  <div class="flex items-center gap-2 mt-0.5">
                    <span class="px-2 py-0.5 rounded-full text-[9px] font-black uppercase tracking-wider ${catInfo.class}">${escapeHTML(catInfo.name)}</span>
                    <span class="text-[10px] text-slate-400 font-mono">${p.created_at ? p.created_at.slice(0, 10) : ''}</span>
                  </div>
                </div>
              </div>
              <div class="text-right flex-shrink-0">
                <span class="text-sm font-black text-emerald-700 flex items-center gap-1 justify-end">
                  <i data-lucide="eye" class="w-3.5 h-3.5"></i>
                  ${views}
                </span>
                <span class="text-[10px] text-slate-400 font-bold block">acessos</span>
              </div>
            </div>
          `;
        }).join('');
      }

      rankingModal.classList.remove('hidden');
      if (window.lucide) window.lucide.createIcons();
    }

    if (btnOpenRanking) btnOpenRanking.addEventListener('click', openBlogRankingModal);
    if (closeRankingBtn1) closeRankingBtn1.addEventListener('click', closeBlogRankingModal);
    if (closeRankingBtn2) closeRankingBtn2.addEventListener('click', closeBlogRankingModal);
    if (rankingModal) {
      rankingModal.addEventListener('click', (e) => {
        if (e.target === rankingModal) closeBlogRankingModal();
      });
    }

    // ==========================================
    // IMPORTAÇÃO DE PLANILHA CSV
    // ==========================================
    const importModal = document.getElementById('admin-blog-import-modal');
    const btnOpenImport = document.getElementById('btn-open-blog-import-modal');
    const closeImportBtn = document.getElementById('close-blog-import-modal-btn');
    const cancelImportBtn = document.getElementById('btn-cancel-blog-import');
    const downloadTemplateBtn = document.getElementById('btn-download-blog-csv-template');
    const processImportBtn = document.getElementById('btn-process-blog-import');

    function closeBlogImportModal() {
      if (importModal) importModal.classList.add('hidden');
    }

    if (btnOpenImport) {
      btnOpenImport.addEventListener('click', () => {
        if (state.userRole !== 'admin') {
          showToast('Acesso restrito ao administrador pleno.', 'warning');
          return;
        }
        if (exportMenu) exportMenu.classList.add('hidden');
        if (importModal) importModal.classList.remove('hidden');
        if (window.lucide) window.lucide.createIcons();
      });
    }

    if (closeImportBtn) closeImportBtn.addEventListener('click', closeBlogImportModal);
    if (cancelImportBtn) cancelImportBtn.addEventListener('click', closeBlogImportModal);
    if (importModal) {
      importModal.addEventListener('click', (e) => {
        if (e.target === importModal) closeBlogImportModal();
      });
    }

    if (downloadTemplateBtn) {
      downloadTemplateBtn.addEventListener('click', () => {
        const delimiter = ';';
        const headers = ['Título', 'Categoria', 'Resumo', 'Conteúdo HTML', 'Data Agendamento (AAAA-MM-DD HH:MM:SS)', 'Tags', 'Autor'];
        const ex1 = ['Como se destacar em uma dinâmica de grupo', 'entrevistas', 'Dicas práticas para demonstrar liderança em entrevistas.', '<p>Participar de dinâmicas exige postura ativa e escuta atenta...</p>', '2026-11-20 08:00:00', 'Dinâmica, Entrevistas, Carreira', 'Equipe Você Pode Tudo'];
        const ex2 = ['10 Habilidades Essenciais para o Profissional do Futuro', 'carreira', 'O que as empresas mais buscam além da formação acadêmica.', '<p>O mercado valoriza soft skills como inteligência emocional...</p>', '2026-11-21 08:00:00', 'Futuro, Habilidades, Carreira', 'Equipe Você Pode Tudo'];

        const content = '\uFEFF' + [
          headers.map(h => `"${h}"`).join(delimiter),
          ex1.map(v => `"${v}"`).join(delimiter),
          ex2.map(v => `"${v}"`).join(delimiter)
        ].join('\r\n');

        const blob = new Blob([content], { type: 'text/csv;charset=utf-8;' });
        const url = URL.createObjectURL(blob);
        const a = document.createElement('a');
        a.href = url;
        a.download = 'modelo_importacao_artigos_vocepodetudo.csv';
        document.body.appendChild(a);
        a.click();
        document.body.removeChild(a);
        setTimeout(() => URL.revokeObjectURL(url), 1000);
        showToast('Modelo de planilha baixado com sucesso!', 'success');
      });
    }

    if (processImportBtn) {
      processImportBtn.addEventListener('click', () => {
        if (state.userRole !== 'admin') {
          showToast('Acesso negado: a importação é restrita ao administrador.', 'error');
          return;
        }

        const fileInput = document.getElementById('admin-blog-import-file-input');
        const msgEl = document.getElementById('admin-blog-import-msg');
        const file = fileInput?.files?.[0];

        if (!file) {
          if (msgEl) {
            msgEl.textContent = 'Por favor, selecione um arquivo CSV para continuar.';
            msgEl.className = 'text-xs font-bold p-3 rounded-xl bg-amber-50 text-amber-800 block border border-amber-200';
          }
          return;
        }

        const reader = new FileReader();
        reader.onload = async (e) => {
          try {
            const text = e.target.result;
            const lines = text.split(/\r?\n/).filter(l => l.trim().length > 0);
            if (lines.length < 2) {
              throw new Error('O arquivo CSV precisa conter ao menos uma linha de cabeçalho e uma linha de conteúdo.');
            }

            const delimiter = lines[0].includes(';') ? ';' : ',';

            function parseCSVLine(line) {
              const result = [];
              let cur = '';
              let inQuotes = false;
              for (let i = 0; i < line.length; i++) {
                const char = line[i];
                if (char === '"' || char === "'") {
                  if (inQuotes && line[i + 1] === char) {
                    cur += char;
                    i++;
                  } else {
                    inQuotes = !inQuotes;
                  }
                } else if (char === delimiter && !inQuotes) {
                  result.push(cur.trim());
                  cur = '';
                } else {
                  cur += char;
                }
              }
              result.push(cur.trim());
              return result;
            }

            const dataRows = lines.slice(1);
            const parsedPosts = [];

            dataRows.forEach(rowStr => {
              const cols = parseCSVLine(rowStr);
              if (cols.length >= 2 && cols[0]) {
                parsedPosts.push({
                  title: cols[0],
                  category: cols[1] || 'carreira',
                  excerpt: cols[2] || '',
                  content: cols[3] || '',
                  created_at: cols[4] || '',
                  tags: cols[5] || '',
                  author: cols[6] || 'Equipe Você Pode Tudo'
                });
              }
            });

            if (parsedPosts.length === 0) {
              throw new Error('Nenhum artigo válido encontrado na planilha.');
            }

            if (msgEl) {
              msgEl.textContent = `Importando ${parsedPosts.length} artigos para o servidor...`;
              msgEl.className = 'text-xs font-bold p-3 rounded-xl bg-blue-50 text-blue-800 block border border-blue-200';
            }

            const res = await fetch(`${API_BASE}/blog.php?action=import_batch`, {
              method: 'POST',
              headers: {
                'Content-Type': 'application/json',
                'Authorization': `Bearer ${state.token}`
              },
              body: JSON.stringify({ posts: parsedPosts })
            });

            const resData = await res.json();
            if (res.ok && resData.success) {
              showToast(resData.message || 'Artigos importados com sucesso!', 'success');
              closeBlogImportModal();
              if (fileInput) fileInput.value = '';
              if (msgEl) msgEl.classList.add('hidden');
              fetchAdminBlogData();
            } else {
              throw new Error(resData.message || resData.error || 'Erro ao importar artigos.');
            }
          } catch (err) {
            if (msgEl) {
              msgEl.textContent = `Erro na importação: ${err.message}`;
              msgEl.className = 'text-xs font-bold p-3 rounded-xl bg-rose-50 text-rose-700 block border border-rose-200';
            }
          }
        };
        reader.readAsText(file, 'utf-8');
      });
    }

    if (form) {
      form.addEventListener('submit', async (e) => {
        e.preventDefault();

        if (currentBlogEditorMode === 'visual') {
          syncVisualToTextarea();
        }

        const titleCheck = document.getElementById('admin-blog-title')?.value.trim() || '';
        const contentCheck = document.getElementById('admin-blog-content')?.value.trim() || '';
        if (!titleCheck || !contentCheck || contentCheck === '<br>' || contentCheck === '<p><br></p>') {
          if (msgBox) {
            msgBox.textContent = 'Preencha o título e o conteúdo do artigo antes de salvar.';
            msgBox.className = 'text-xs font-bold p-3 rounded-xl bg-rose-50 border border-rose-200 text-rose-700 block';
          }
          return;
        }

        if (state.userRole === 'viewer') {
          showToast('Visualizadores não possuem permissão para salvar artigos.', 'error');
          return;
        }

        const id = document.getElementById('admin-blog-id')?.value;
        const rawDate = document.getElementById('admin-blog-created-at')?.value;
        const formattedDate = rawDate ? (rawDate.replace('T', ' ') + ':00') : '';

        const slugRaw = document.getElementById('admin-blog-slug')?.value.trim() || '';
        const payload = {
          id: id ? Number(id) : 0,
          slug: slugRaw ? generateClientSlug(slugRaw) : '',
          title: document.getElementById('admin-blog-title')?.value.trim(),
          category: document.getElementById('admin-blog-category')?.value,
          author: document.getElementById('admin-blog-author')?.value.trim() || 'Equipe Você Pode Tudo',
          read_time_minutes: Number(document.getElementById('admin-blog-read-time')?.value || 5),
          cover_image: document.getElementById('admin-blog-cover-image')?.value.trim(),
          tags: document.getElementById('admin-blog-tags')?.value.trim(),
          excerpt: document.getElementById('admin-blog-excerpt')?.value.trim(),
          content: document.getElementById('admin-blog-content')?.value.trim(),
          created_at: formattedDate,
          is_published: document.getElementById('admin-blog-published')?.checked ? 1 : 0,
          show_in_pcd: document.getElementById('admin-blog-show-pcd')?.checked ? 1 : 0,
          views_count: Math.max(0, Number(document.getElementById('admin-blog-views')?.value || 0))
        };

        const submitBtn = document.getElementById('btn-save-admin-blog');
        const origText = submitBtn ? submitBtn.innerHTML : '';
        if (submitBtn) {
          submitBtn.disabled = true;
          submitBtn.innerHTML = `<i data-lucide="loader" class="w-3.5 h-3.5 animate-spin"></i><span>Salvando Artigo...</span>`;
          if (window.lucide) window.lucide.createIcons();
        }

        try {
          const res = await fetch(`${API_BASE}/blog.php?action=save`, {
            method: 'POST',
            headers: {
              'Content-Type': 'application/json',
              'Authorization': `Bearer ${state.token}`
            },
            body: JSON.stringify(payload)
          });
          const data = await res.json();
          if (res.ok && data.success) {
            showToast(data.message || 'Artigo salvo com sucesso!', 'success');
            closeBlogModal();
            fetchAdminBlogData();
          } else {
            if (msgBox) {
              msgBox.textContent = data.message || data.error || 'Erro ao salvar artigo.';
              msgBox.className = 'text-xs font-bold p-3 rounded-xl bg-rose-50 border border-rose-200 text-rose-700 block';
            }
          }
        } catch (err) {
          if (msgBox) {
            msgBox.textContent = 'Erro de comunicação com o servidor de blog.';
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


  window.VPTAdmin.fetchAdminBlogData = fetchAdminBlogData;
  window.VPTAdmin.setupBlogAdminHandlers = setupBlogAdminHandlers;
})();
