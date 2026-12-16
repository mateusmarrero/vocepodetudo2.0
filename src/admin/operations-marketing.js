(function() {
  const { API_BASE, state, escapeHTML, showToast, downloadWithAuth } = window.VPTAdmin;

  // ==========================================
  // MARKETING KIT & COMPOSITOR DE NEWSLETTER
  // ==========================================
  window.copyMarketingCopy = function(type) {
    let text = '';
    if (type === 'whatsapp') {
      text = '🎓 *OPORTUNIDADE 100% GRATUITA NO BRASIL!*\n\nVocê sabia que não precisa pagar nada para ter cursos de instituições como *Fundação Bradesco, Sebrae, Microsoft, Cisco e Gov.br* no seu currículo?\n\nO portal *Você Pode Tudo* reúne mais de 175 cursos oficiais livres, teste vocacional interativo e um criador de currículo profissional em PDF A4 gratuito:\n\n👉 Acesse agora: https://vocepodetudo.com\n\nCompartilhe com quem está buscando qualificação ou o primeiro emprego! 🚀';
    } else if (type === 'status_whatsapp') {
      text = '🔥 *Dica de ouro pra quem quer estudar ou trabalhar!* 🚀\n\nSabia que tem mais de 175 cursos 100% gratuitos com certificado oficial (Bradesco, Sebrae, Cisco, MEC e Microsoft) reunidos em um só lugar?\n\n📄 E ainda tem Criador de Currículo profissional gratuito em PDF!\n\n👉 Acesse aqui: https://vocepodetudo.com\n\n(Compartilhe com quem precisa! ❤️)';
    } else if (type === 'instagram') {
      text = '🚨 VOCÊ NÃO PRECISA PAGAR NADA PARA TURBINAR O SEU CURRÍCULO! 🚨\n\nMuita gente gasta centenas de reais em cursos básicos quando instituições oficiais gigantes oferecem capacitação 100% gratuita e com certificado válido:\n\n✅ Fundação Bradesco (Excel, Pacote Office e Administração)\n✅ Escola Virtual Gov / Enap (Gestão, Políticas e Liderança)\n✅ Cisco Networking Academy (Redes, TI e Cibersegurança)\n✅ Sebrae (Empreendedorismo, Finanças e Vendas)\n✅ Microsoft Learn (Tecnologia, Nuvem e Inteligência Artificial)\n\nNo portal Você Pode Tudo reunimos os links diretos para todas essas oportunidades em um só lugar, além de:\n📄 Criador de Currículos ATS gratuito em PDF\n💼 Mural de Vagas abertas para Jovem Aprendiz e Estágio\n🎯 Calculadora de Salário de Aprendiz\n\n🔗 Link direto na bio: @vocepodetudo (ou acesse vocepodetudo.com)\n\nSalve esse post para consultar depois e envie para um amigo que está buscando emprego! 🚀\n\n#cursosgratuitos #jovemaprendiz #primeiroemprego #curriculo #estagios #capacitacao #vocepodetudo #carreira #oportunidades';
    } else if (type === 'linkedin') {
      text = 'A democratização do conhecimento é o pilar mais sólido para a empregabilidade no Brasil.\n\nPara quem busca qualificação de qualidade ou está ingressando no mercado de trabalho (Jovem Aprendiz, Estágio e Primeiro Emprego), o portal Você Pode Tudo centraliza curadorias oficiais de instituições como Fundação Bradesco, Sebrae, Microsoft, Cisco e Enap.\n\nAlém dos cursos 100% gratuitos, o portal oferece:\n✔️ Teste Vocacional e Trilhas Guiadas de Aprendizagem\n✔️ Criador de Currículos Profissionais nos padrões aceitos por RHs (ATS)\n✔️ Mural de Vagas e Orientações para Entrevistas\n\nVale a pena conferir e compartilhar com sua rede: https://vocepodetudo.com\n\n#Educacao #Empregabilidade #Carreira #CursosGratuitos #VocePodeTudo';
    } else if (type === 'video') {
      text = '[GANCHO - Primeiros 3 segundos]\\n"Pare de pagar por curso básico de informática, Excel ou atendimento ao cliente!"\\n\\n[CORPO]\\n"Você sabia que instituições gigantes como Fundação Bradesco, Sebrae, Cisco e o próprio Governo Federal oferecem cursos 100% gratuitos com certificado?\\nO portal Você Pode Tudo reuniu mais de 175 desses cursos em um só lugar, organizados por área, além de um criador de currículo profissional em PDF que você faz em 5 minutos no celular!"\\n\\n[CHAMADA PARA AÇÃO]\\n"Comente \\"CURSO\\" ou acesse o link na bio: vocepodetudo.com! Salve esse vídeo e compartilhe com um amigo!"';
    } else if (type === 'escolas') {
      text = 'Prezados estudantes, professores e coordenadores pedagógicos,\n\nRecomendamos o acesso ao portal educacional Você Pode Tudo (https://vocepodetudo.com), uma iniciativa de curadoria pública de cursos gratuitos de instituições como Fundação Bradesco, Sebrae, Enap e Microsoft.\n\nO portal disponibiliza ferramentas práticas de desenvolvimento profissional, teste vocacional e criador de currículo para alunos do Ensino Médio e Técnico sem qualquer cobrança.\n\nAproveitem esta oportunidade de qualificação!';
    }

    if (navigator.clipboard && navigator.clipboard.writeText) {
      navigator.clipboard.writeText(text).then(() => {
        showToast('Texto copiado com sucesso! Pronto para colar.');
      }).catch(() => {
        fallbackCopyText(text);
      });
    } else {
      fallbackCopyText(text);
    }
  };

  function fallbackCopyText(text) {
    const ta = document.createElement('textarea');
    ta.value = text;
    ta.style.position = 'fixed';
    ta.style.opacity = '0';
    document.body.appendChild(ta);
    ta.focus();
    ta.select();
    try {
      document.execCommand('copy');
      showToast('Texto copiado para a área de transferência!');
    } catch (e) {
      if (typeof window.vptPrompt === 'function') {
        window.vptPrompt('Copie o texto abaixo:', text, 'Copiar texto');
      }
    }
    document.body.removeChild(ta);
  }

  // Modelos de Boletim da Newsletter
  function setupNewsletterBroadcastFeatures() {
    const btnCourses = document.getElementById('btn-template-courses');
    const btnJobs = document.getElementById('btn-template-jobs');
    const btnCopyEmails = document.getElementById('btn-copy-all-emails');
    const btnPreview = document.getElementById('btn-preview-newsletter-broadcast');
    const subjInput = document.getElementById('newsletter-broadcast-subject');
    const bodyInput = document.getElementById('newsletter-broadcast-body');

    if (btnCourses) {
      btnCourses.addEventListener('click', () => {
        if (subjInput) subjInput.value = '🚀 5 Cursos Gratuitos de Destaque da Semana no Você Pode Tudo';
        if (bodyInput) {
          bodyInput.value = 'Olá, estudante!\n\nConfira os 5 cursos gratuitos mais procurados desta semana com inscrições abertas nas plataformas oficiais:\n\n1. Excel do Básico ao Avançado (Fundação Bradesco) - 15h\n2. Gestão Financeira & Fluxo de Caixa (Sebrae) - 20h\n3. Fundamentos de Cibersegurança (Cisco / Hackers do Bem) - 40h\n4. Inglês Básico para o Mercado de Trabalho (MEC) - 30h\n5. Inteligência Artificial Generativa no Trabalho (Gov.br) - 20h\n\nAcesse todos com link direto no portal: https://vocepodetudo.com\n\nBons estudos e conte conosco na sua jornada!\nEquipe Você Pode Tudo';
        }
        showToast('Modelo de Cursos carregado!');
      });
    }

    if (btnJobs) {
      btnJobs.addEventListener('click', () => {
        if (subjInput) subjInput.value = '💼 Novas Oportunidades: Vagas de Jovem Aprendiz & Estágio Abertas';
        if (bodyInput) {
          bodyInput.value = 'Olá! Tudo bem?\n\nNovas oportunidades de primeiro emprego e aprendizagem foram adicionadas ao Mural de Vagas do Você Pode Tudo:\n\n🔹 Vagas de Jovem Aprendiz Administrativo nos principais bancos e redes de varejo\n🔹 Estágios para estudantes do Ensino Médio e Técnico\n🔹 Dicas para preparar seu currículo nos padrões dos recrutadores (ATS)\n\nConfira as vagas e monte seu currículo gratuito em PDF em menos de 5 minutos:\n👉 https://vocepodetudo.com/vagas.html\n\nSucesso no seu processo seletivo!\nEquipe Você Pode Tudo';
        }
        showToast('Modelo de Vagas carregado!');
      });
    }

    if (btnCopyEmails) {
      btnCopyEmails.addEventListener('click', () => {
        if (!state.newsletter || state.newsletter.length === 0) {
          showToast('Nenhum e-mail para copiar no momento.', 'warning');
          return;
        }
        const emailList = state.newsletter.map(n => n.email).filter(Boolean).join(', ');
        fallbackCopyText(emailList);
      });
    }

    if (btnPreview) {
      btnPreview.addEventListener('click', () => {
        const fullMsg = (subjInput ? subjInput.value : '') + '\n\n' + (bodyInput ? bodyInput.value : '');
        if (!fullMsg.trim()) {
          showToast('Preencha o assunto ou mensagem antes de copiar.', 'warning');
          return;
        }
        fallbackCopyText(fullMsg);
      });
    }
  }

// Chamar na inicialização
document.addEventListener("DOMContentLoaded", () => { setupNewsletterBroadcastFeatures(); });


  // ===========================================================================
  // MÓDULO 14: CENTRAL DE MENSAGENS & FALE CONOSCO (INBOX)
  // ===========================================================================
  let adminMessages = [];
  let selectedMessageId = null;

  function getMessagesAdminToken() {
    return state.token
      || localStorage.getItem('vpt_admin_token')
      || sessionStorage.getItem('vpt_auth_token')
      || sessionStorage.getItem('vpt_admin_token')
      || '';
  }

  function decodeContactEntities(str) {
    if (str === null || str === undefined) return '';
    return String(str)
      .replace(/&#0*39;|&#x0*27;/gi, "'")
      .replace(/&quot;/gi, '"')
      .replace(/&lt;/gi, '<')
      .replace(/&gt;/gi, '>')
      .replace(/&amp;/gi, '&');
  }

  function getActiveMessagesFilters() {
    const filter = document.querySelector('.msg-filter-btn.active')?.getAttribute('data-filter') || 'all';
    const search = document.getElementById('input-search-messages')?.value || '';
    return { filter, search };
  }

  async function fetchMessagesData() {
    const container = document.getElementById('messages-list-container');
    try {
      const token = getMessagesAdminToken();
      const res = await fetch(`${API_BASE}/contact.php?action=list&t=${Date.now()}`, {
        headers: { 'Authorization': `Bearer ${token}` }
      });
      if (!res.ok) {
        if (container && adminMessages.length === 0) {
          container.innerHTML = `<div class="p-8 text-center text-rose-600 text-xs font-bold">Não foi possível carregar mensagens (HTTP ${res.status}).</div>`;
        }
        return;
      }
      const data = await res.json();
      if (data && data.success) {
        adminMessages = data.messages || [];
        updateMessagesBadges(data);
        const { filter, search } = getActiveMessagesFilters();
        renderMessagesUI(filter, search);
      } else if (container && adminMessages.length === 0) {
        container.innerHTML = `<div class="p-8 text-center text-rose-600 text-xs font-bold">${escapeHTML(data?.error || 'Erro ao carregar mensagens.')}</div>`;
      }
    } catch (e) {
      console.warn('[Messages] Erro ao carregar mensagens:', e);
      if (container && adminMessages.length === 0) {
        container.innerHTML = `<div class="p-8 text-center text-rose-600 text-xs font-bold">Erro de conexão ao buscar mensagens.</div>`;
      }
    }
  }
  window.fetchMessagesData = fetchMessagesData;
  if (window.VPTAdmin) window.VPTAdmin.fetchMessagesData = fetchMessagesData;

  function updateMessagesBadges(data) {
    const totalEl = document.getElementById('msg-stat-total');
    const unreadEl = document.getElementById('msg-stat-unread');
    const repliedEl = document.getElementById('msg-stat-replied');
    const archivedEl = document.getElementById('msg-stat-archived');

    if (totalEl) totalEl.textContent = data.total || 0;
    if (unreadEl) unreadEl.textContent = data.unread_count || 0;
    if (repliedEl) repliedEl.textContent = data.replied_count || 0;
    if (archivedEl) archivedEl.textContent = data.archived_count || 0;

    const navBadge = document.getElementById('badge-unread-messages');
    const navBadgeMobile = document.getElementById('badge-unread-messages-mobile');
    const count = data.unread_count || 0;

    if (navBadge) {
      navBadge.textContent = count;
      navBadge.classList.toggle('hidden', count === 0);
    }
    if (navBadgeMobile) {
      navBadgeMobile.textContent = count;
      navBadgeMobile.classList.toggle('hidden', count === 0);
    }
  }

  function renderMessagesUI(filter = 'all', search = '') {
    const container = document.getElementById('messages-list-container');
    const counter = document.getElementById('msg-list-counter');
    if (!container) return;

    let filtered = [...adminMessages];
    if (filter !== 'all') {
      filtered = filtered.filter(m => (m.status || 'nao_lida') === filter);
    }
    if (search.trim()) {
      const q = search.toLowerCase();
      filtered = filtered.filter(m => 
        (m.nome || '').toLowerCase().includes(q) ||
        (m.email || '').toLowerCase().includes(q) ||
        (m.assunto || '').toLowerCase().includes(q)
      );
    }

    if (counter) counter.textContent = `${filtered.length} mensagens`;

    if (filtered.length === 0) {
      container.innerHTML = `<div class="p-8 text-center text-slate-400 text-xs font-bold">Nenhuma mensagem encontrada neste filtro.</div>`;
      return;
    }

    container.innerHTML = filtered.map(m => {
      const isUnread = (m.status || 'nao_lida') === 'nao_lida';
      const isReplied = m.status === 'respondida';
      const isSelected = m.id === selectedMessageId;

      let badgeBg = 'bg-slate-100 text-slate-700';
      let badgeText = 'Lida';
      if (isUnread) { badgeBg = 'bg-rose-100 text-rose-700 font-black'; badgeText = 'Nova'; }
      if (isReplied) { badgeBg = 'bg-emerald-100 text-emerald-700 font-bold'; badgeText = 'Respondida'; }
      if (m.status === 'arquivada') { badgeBg = 'bg-slate-100 text-slate-500'; badgeText = 'Arquivada'; }

      const nome = decodeContactEntities(m.nome || 'Visitante');
      const assunto = decodeContactEntities(m.assunto || 'Contato Geral');
      const mensagem = decodeContactEntities(m.mensagem || '');

      return `
        <div class="p-3.5 hover:bg-slate-50 cursor-pointer transition-colors ${isSelected ? 'bg-blue-50/70 border-l-4 border-[#002776]' : ''}" onclick="window.selectAdminMessage('${escapeHTML(m.id)}')">
          <div class="flex items-center justify-between gap-2 mb-1">
            <span class="font-bold text-xs text-slate-900 truncate ${isUnread ? 'font-black text-[#002776]' : ''}">${escapeHTML(nome)}</span>
            <span class="px-2 py-0.5 rounded-full text-[9px] ${badgeBg}">${badgeText}</span>
          </div>
          <div class="text-[11px] font-bold text-slate-700 truncate mb-1">${escapeHTML(assunto)}</div>
          <p class="text-[10px] text-slate-500 line-clamp-1 mb-1.5">${escapeHTML(mensagem)}</p>
          <div class="text-[9px] text-slate-400">📅 ${escapeHTML(m.data || '')}</div>
        </div>
      `;
    }).join('');
  }

  window.selectAdminMessage = function(id) {
    selectedMessageId = id;
    const msg = adminMessages.find(m => m.id === id);
    if (!msg) return;

    const { filter, search } = getActiveMessagesFilters();
    renderMessagesUI(filter, search);

    const emptyPanel = document.getElementById('message-detail-empty');
    const contentPanel = document.getElementById('message-detail-content');
    if (emptyPanel) emptyPanel.classList.add('hidden');
    if (contentPanel) contentPanel.classList.remove('hidden');

    document.getElementById('msg-detail-subject').textContent = decodeContactEntities(msg.assunto || 'Sem assunto');
    document.getElementById('msg-detail-sender').textContent = decodeContactEntities(msg.nome || 'Visitante');
    document.getElementById('msg-detail-email').textContent = decodeContactEntities(msg.email || '');
    document.getElementById('msg-detail-date').textContent = msg.data || '';
    document.getElementById('msg-detail-ip').textContent = msg.ip || '127.0.0.1';
    document.getElementById('msg-detail-body').textContent = decodeContactEntities(msg.mensagem || '');

    const badge = document.getElementById('msg-detail-status-badge');
    if (badge) {
      if (msg.status === 'nao_lida') {
        badge.className = 'px-2.5 py-1 rounded-full text-[10px] font-black bg-rose-100 text-rose-700 uppercase';
        badge.textContent = 'Não Lida';
      } else if (msg.status === 'respondida') {
        badge.className = 'px-2.5 py-1 rounded-full text-[10px] font-black bg-emerald-100 text-emerald-700 uppercase';
        badge.textContent = 'Respondida';
      } else if (msg.status === 'arquivada') {
        badge.className = 'px-2.5 py-1 rounded-full text-[10px] font-black bg-slate-100 text-slate-600 uppercase';
        badge.textContent = 'Arquivada';
      } else {
        badge.className = 'px-2.5 py-1 rounded-full text-[10px] font-black bg-blue-100 text-blue-700 uppercase';
        badge.textContent = 'Lida';
      }
    }

    const replyHist = document.getElementById('msg-reply-history');
    const replyHistText = document.getElementById('msg-reply-history-text');
    if (replyHist && replyHistText) {
      if (msg.reply) {
        replyHist.classList.remove('hidden');
        replyHistText.textContent = decodeContactEntities(msg.reply);
      } else {
        replyHist.classList.add('hidden');
      }
    }

    // Se estiver como não lida, marcar automaticamente como lida no servidor
    if (msg.status === 'nao_lida') {
      updateMessageStatusOnServer(id, 'lida');
    }
  };

  async function updateMessageStatusOnServer(id, newStatus) {
    try {
      const token = getMessagesAdminToken();
      const res = await fetch(`${API_BASE}/contact.php?action=update_status`, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'Authorization': `Bearer ${token}` },
        body: JSON.stringify({ id, status: newStatus })
      });
      if (!res.ok) return false;
      const m = adminMessages.find(item => item.id === id);
      if (m) m.status = newStatus;
      await fetchMessagesData();
      if (selectedMessageId === id) {
        const updated = adminMessages.find(item => item.id === id);
        if (updated) {
          const badge = document.getElementById('msg-detail-status-badge');
          if (badge && updated.status === 'lida') {
            badge.className = 'px-2.5 py-1 rounded-full text-[10px] font-black bg-blue-100 text-blue-700 uppercase';
            badge.textContent = 'Lida';
          }
        }
      }
      return true;
    } catch (e) {
      return false;
    }
  }

  // Ações de Botões de Mensagens
  document.addEventListener('DOMContentLoaded', () => {
    // Filtros de mensagens
    document.querySelectorAll('.msg-filter-btn').forEach(btn => {
      btn.addEventListener('click', () => {
        document.querySelectorAll('.msg-filter-btn').forEach(b => {
          b.className = 'msg-filter-btn px-3 py-1.5 rounded-xl text-xs font-bold text-slate-700 hover:bg-slate-100 cursor-pointer';
        });
        btn.className = 'msg-filter-btn active px-3 py-1.5 rounded-xl text-xs font-bold bg-[#002776] text-white cursor-pointer';
        const searchVal = document.getElementById('input-search-messages')?.value || '';
        renderMessagesUI(btn.getAttribute('data-filter'), searchVal);
      });
    });

    // Busca de mensagens
    const searchInput = document.getElementById('input-search-messages');
    if (searchInput) {
      searchInput.addEventListener('input', (e) => {
        const activeFilter = document.querySelector('.msg-filter-btn.active')?.getAttribute('data-filter') || 'all';
        renderMessagesUI(activeFilter, e.target.value);
      });
    }

    // Botão Atualizar Mensagens
    document.getElementById('btn-refresh-messages')?.addEventListener('click', () => {
      fetchMessagesData();
      showToast('Caixa de entrada atualizada!', 'info');
    });

    // Marcar como lida / arquivar / excluir
    document.getElementById('btn-msg-mark-read')?.addEventListener('click', async () => {
      if (selectedMessageId) {
        const ok = await updateMessageStatusOnServer(selectedMessageId, 'lida');
        showToast(ok ? 'Mensagem marcada como lida.' : 'Não foi possível atualizar o status.', ok ? 'success' : 'error');
      }
    });

    document.getElementById('btn-msg-archive')?.addEventListener('click', async () => {
      if (selectedMessageId) {
        const ok = await updateMessageStatusOnServer(selectedMessageId, 'arquivada');
        showToast(ok ? 'Mensagem arquivada com sucesso.' : 'Não foi possível arquivar.', ok ? 'info' : 'error');
      }
    });

    document.getElementById('btn-msg-delete')?.addEventListener('click', async () => {
      if (!selectedMessageId) return;
      if (!(await window.vptConfirm('Deseja realmente excluir esta mensagem permanentemente?', 'Excluir mensagem', 'danger'))) return;
      try {
        const token = getMessagesAdminToken();
        const res = await fetch(`${API_BASE}/contact.php?action=delete`, {
          method: 'POST',
          headers: { 'Content-Type': 'application/json', 'Authorization': `Bearer ${token}` },
          body: JSON.stringify({ id: selectedMessageId })
        });
        const data = await res.json();
        if (res.ok && data.success) {
          adminMessages = adminMessages.filter(m => m.id !== selectedMessageId);
          selectedMessageId = null;
          document.getElementById('message-detail-content')?.classList.add('hidden');
          document.getElementById('message-detail-empty')?.classList.remove('hidden');
          await fetchMessagesData();
          showToast('Mensagem excluída.', 'success');
        } else {
          showToast(data?.error || 'Erro ao excluir mensagem.', 'error');
        }
      } catch (e) {
        showToast('Erro ao excluir mensagem.', 'error');
      }
    });

    // Modal de Resposta
    const replyModal = document.getElementById('modal-reply-message');
    document.getElementById('btn-msg-open-reply')?.addEventListener('click', () => {
      const msg = adminMessages.find(m => m.id === selectedMessageId);
      if (!msg || !replyModal) return;
      document.getElementById('reply-msg-id').value = msg.id;
      document.getElementById('reply-msg-to').value = `${decodeContactEntities(msg.nome || 'Visitante')} <${decodeContactEntities(msg.email || '')}>`;
      document.getElementById('reply-msg-text').value = '';
      replyModal.classList.remove('hidden');
    });

    document.getElementById('btn-close-reply-modal')?.addEventListener('click', () => replyModal?.classList.add('hidden'));
    document.getElementById('btn-cancel-reply')?.addEventListener('click', () => replyModal?.classList.add('hidden'));

    document.getElementById('form-reply-message')?.addEventListener('submit', async (e) => {
      e.preventDefault();
      const id = document.getElementById('reply-msg-id').value;
      const text = document.getElementById('reply-msg-text').value.trim();
      if (!id || !text) return;

      try {
        const token = getMessagesAdminToken();
        const res = await fetch(`${API_BASE}/contact.php?action=reply`, {
          method: 'POST',
          headers: { 'Content-Type': 'application/json', 'Authorization': `Bearer ${token}` },
          body: JSON.stringify({ id, reply_text: text })
        });
        const data = await res.json();
        if (res.ok && data.success) {
          showToast('Resposta enviada com sucesso!', 'success');
          replyModal?.classList.add('hidden');
          await fetchMessagesData();
          if (selectedMessageId === id) window.selectAdminMessage(id);
        } else {
          showToast(data.error || 'Erro ao enviar resposta.', 'error');
        }
      } catch (err) {
        showToast('Erro de conexão ao responder.', 'error');
      }
    });
  });

  // ===========================================================================
  // MÓDULO 15: AVALIAÇÕES & PROVA SOCIAL DE CURSOS
  // ===========================================================================
  let adminRatings = [];

  async function fetchRatingsData() {
    try {
      const token = state.token || localStorage.getItem('vpt_admin_token') || sessionStorage.getItem('vpt_admin_token');
      const res = await fetch(`${API_BASE}/ratings.php?action=admin_list&t=${Date.now()}`, {
        headers: { 'Authorization': `Bearer ${token}` }
      });
      if (!res.ok) return;
      const data = await res.json();
      if (data && data.success) {
        adminRatings = data.reviews || [];
        renderRatingsUI(data);
      }
    } catch (e) {
      console.warn('[Ratings] Erro ao carregar avaliações:', e);
    }
  }

  function renderRatingsUI(data) {
    const avgEl = document.getElementById('rating-stat-avg');
    const totalEl = document.getElementById('rating-stat-total');
    const coursesEl = document.getElementById('rating-stat-courses');
    const satEl = document.getElementById('rating-stat-satisfaction');

    if (avgEl && data.platform_average) avgEl.textContent = data.platform_average;
    if (totalEl) totalEl.textContent = data.total_votes || adminRatings.length;
    if (coursesEl) coursesEl.textContent = data.courses_evaluated || 0;
    if (satEl && data.platform_average) {
      const pct = Math.min(100, Math.round((data.platform_average / 5.0) * 100));
      satEl.textContent = `${pct}%`;
    }

    renderRatingsTable(adminRatings);
  }

  function renderRatingsTable(list) {
    const tbody = document.getElementById('ratings-table-body');
    if (!tbody) return;

    if (!list || list.length === 0) {
      tbody.innerHTML = `<tr><td colspan="6" class="p-8 text-center text-slate-400 font-bold">Nenhuma avaliação cadastrada ainda.</td></tr>`;
      return;
    }

    tbody.innerHTML = list.map(r => {
      const stars = '★'.repeat(r.rating || 5) + '☆'.repeat(5 - (r.rating || 5));
      const isApproved = (r.status || 'aprovado') === 'aprovado';
      const statusBadge = isApproved 
        ? '<span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800">Aprovado</span>'
        : '<span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 text-amber-800">Pendente</span>';

      return `
        <tr class="hover:bg-slate-50 transition-colors">
          <td class="p-3.5 font-bold text-slate-900">${escapeHTML(r.course_id || 'Curso')}</td>
          <td class="p-3.5 text-amber-500 font-black text-sm tracking-widest">${stars}</td>
          <td class="p-3.5">
            <span class="font-bold text-slate-900 block">${escapeHTML(r.student_name || 'Aluno')}</span>
            <span class="text-slate-500 text-[11px]">${escapeHTML(r.comment || 'Sem comentário')}</span>
          </td>
          <td class="p-3.5 text-slate-400 text-[11px] whitespace-nowrap">${escapeHTML(r.created_at || '')}</td>
          <td class="p-3.5">${statusBadge}</td>
          <td class="p-3.5 text-right whitespace-nowrap">
            <button type="button" onclick="window.moderateAdminRating(${r.id}, '${isApproved ? 'pendente' : 'aprovado'}')" class="p-1.5 rounded-lg text-slate-600 hover:text-emerald-700 hover:bg-emerald-50 cursor-pointer" title="${isApproved ? 'Desaprovar' : 'Aprovar'}">
              <i data-lucide="${isApproved ? 'eye-off' : 'check'}" class="w-4 h-4"></i>
            </button>
            <button type="button" onclick="window.deleteAdminRating(${r.id})" class="p-1.5 rounded-lg text-slate-600 hover:text-rose-700 hover:bg-rose-50 cursor-pointer" title="Excluir">
              <i data-lucide="trash-2" class="w-4 h-4"></i>
            </button>
          </td>
        </tr>
      `;
    }).join('');

    if (window.lucide) window.lucide.createIcons({ root: tbody });
  }

  window.moderateAdminRating = async function(id, newStatus) {
    try {
      const token = state.token || localStorage.getItem('vpt_admin_token') || sessionStorage.getItem('vpt_admin_token');
      const res = await fetch(`${API_BASE}/ratings.php?action=moderate`, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'Authorization': `Bearer ${token}` },
        body: JSON.stringify({ id, status: newStatus })
      });
      const data = await res.json();
      if (data.success) {
        showToast(data.message || 'Status da avaliação atualizado.', 'success');
        fetchRatingsData();
      }
    } catch (e) {
      showToast('Erro ao moderar avaliação.', 'error');
    }
  };

  window.deleteAdminRating = async function(id) {
    if (!(await window.vptConfirm('Deseja excluir esta avaliação?', 'Excluir avaliação', 'danger'))) return;
    try {
      const token = state.token || localStorage.getItem('vpt_admin_token') || sessionStorage.getItem('vpt_admin_token');
      const res = await fetch(`${API_BASE}/ratings.php?action=delete`, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'Authorization': `Bearer ${token}` },
        body: JSON.stringify({ id })
      });
      const data = await res.json();
      if (data.success) {
        showToast('Avaliação excluída.', 'success');
        fetchRatingsData();
      }
    } catch (e) {
      showToast('Erro ao excluir avaliação.', 'error');
    }
  };

  document.getElementById('btn-refresh-ratings')?.addEventListener('click', () => {
    fetchRatingsData();
    showToast('Avaliações atualizadas.', 'info');
  });

  document.getElementById('input-search-ratings')?.addEventListener('input', (e) => {
    const q = e.target.value.toLowerCase();
    const filtered = adminRatings.filter(r => 
      (r.course_id || '').toLowerCase().includes(q) || 
      (r.student_name || '').toLowerCase().includes(q) ||
      (r.comment || '').toLowerCase().includes(q)
    );
    renderRatingsTable(filtered);
  });

  // ===========================================================================
  // MÓDULO 16: BANNERS DE PARCEIROS & ANUNCIANTES DIRETOS
  // ===========================================================================
  let adminBanners = [];

  async function fetchBannersData() {
    try {
      const token = state.token || localStorage.getItem('vpt_admin_token') || sessionStorage.getItem('vpt_admin_token');
      const res = await fetch(`${API_BASE}/banners.php?action=list&t=${Date.now()}`, {
        headers: { 'Authorization': `Bearer ${token}` }
      });
      if (!res.ok) return;
      const data = await res.json();
      if (data && data.success) {
        adminBanners = data.banners || [];
        renderBannersUI();
      }
    } catch (e) {
      console.warn('[Banners] Erro ao carregar banners:', e);
    }
  }

  function renderBannersUI() {
    const activeCount = adminBanners.filter(b => (b.status || 'active') === 'active').length;
    let totalImpr = 0;
    let totalClicks = 0;
    adminBanners.forEach(b => {
      totalImpr += parseInt(b.impressions || 0, 10);
      totalClicks += parseInt(b.clicks || 0, 10);
    });

    const ctr = totalImpr > 0 ? ((totalClicks / totalImpr) * 100).toFixed(1) : '0.0';

    const activeEl = document.getElementById('banner-stat-active');
    const imprEl = document.getElementById('banner-stat-impressions');
    const clicksEl = document.getElementById('banner-stat-clicks');
    const ctrEl = document.getElementById('banner-stat-ctr');
    const countBadge = document.getElementById('banners-count-badge');

    if (activeEl) activeEl.textContent = activeCount;
    if (imprEl) imprEl.textContent = totalImpr.toLocaleString('pt-BR');
    if (clicksEl) clicksEl.textContent = totalClicks.toLocaleString('pt-BR');
    if (ctrEl) ctrEl.textContent = `${ctr}%`;
    if (countBadge) countBadge.textContent = `${adminBanners.length} cadastrados`;

    renderBannersTable(adminBanners);
  }

  function renderBannersTable(list) {
    const tbody = document.getElementById('banners-table-body');
    if (!tbody) return;

    if (!list || list.length === 0) {
      tbody.innerHTML = `<tr><td colspan="7" class="p-8 text-center text-slate-400 font-bold">Nenhum banner cadastrado. Clique em "+ Novo Banner Parceiro" para criar.</td></tr>`;
      return;
    }

    tbody.innerHTML = list.map(b => {
      const isActive = (b.status || 'active') === 'active';
      const posLabels = { home_top: 'Topo da Home', sidebar: 'Barra Lateral', footer: 'Rodapé' };
      const posText = posLabels[b.position] || b.position;
      const clicks = parseInt(b.clicks || 0, 10);
      const impr = parseInt(b.impressions || 0, 10);
      const ctr = impr > 0 ? ((clicks / impr) * 100).toFixed(1) : '0.0';

      return `
        <tr class="hover:bg-slate-50 transition-colors">
          <td class="p-3.5">
            <div class="flex items-center gap-3">
              <img src="${escapeHTML(b.image_url)}" alt="Banner" class="w-12 h-8 rounded object-cover border border-slate-200 shadow-2xs" onerror="this.src='assets/logo-icon.png'">
              <div>
                <span class="font-bold text-slate-900 block leading-tight">${escapeHTML(b.title)}</span>
                <a href="${escapeHTML(b.target_url)}" target="_blank" class="text-[10px] text-blue-600 hover:underline truncate max-w-[180px] block">${escapeHTML(b.target_url)}</a>
              </div>
            </div>
          </td>
          <td class="p-3.5 font-bold text-slate-700">${escapeHTML(b.advertiser || 'Parceiro')}</td>
          <td class="p-3.5 text-slate-600"><span class="px-2 py-0.5 rounded-md text-[10px] font-bold bg-slate-100">${posText}</span></td>
          <td class="p-3.5 text-[11px] text-slate-500 whitespace-nowrap">${b.start_date || 'Imediato'} até ${b.end_date || 'Indeterminado'}</td>
          <td class="p-3.5 font-bold text-slate-900">${clicks} <span class="text-[10px] text-slate-400">(${ctr}%)</span></td>
          <td class="p-3.5">
            <button type="button" onclick="window.toggleAdminBanner(${b.id})" class="px-2.5 py-1 rounded-full text-[10px] font-black cursor-pointer transition-colors ${isActive ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-200 text-slate-600'}">
              ${isActive ? 'Ativo' : 'Pausado'}
            </button>
          </td>
          <td class="p-3.5 text-right whitespace-nowrap">
            <button type="button" onclick="window.editAdminBanner(${b.id})" class="p-1.5 rounded-lg text-slate-600 hover:text-blue-700 hover:bg-blue-50 cursor-pointer" title="Editar">
              <i data-lucide="edit-3" class="w-4 h-4"></i>
            </button>
            <button type="button" onclick="window.deleteAdminBanner(${b.id})" class="p-1.5 rounded-lg text-slate-600 hover:text-rose-700 hover:bg-rose-50 cursor-pointer" title="Excluir">
              <i data-lucide="trash-2" class="w-4 h-4"></i>
            </button>
          </td>
        </tr>
      `;
    }).join('');

    if (window.lucide) window.lucide.createIcons({ root: tbody });
  }

  window.toggleAdminBanner = async function(id) {
    try {
      const token = state.token || localStorage.getItem('vpt_admin_token') || sessionStorage.getItem('vpt_admin_token');
      const res = await fetch(`${API_BASE}/banners.php?action=toggle`, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'Authorization': `Bearer ${token}` },
        body: JSON.stringify({ id })
      });
      const data = await res.json();
      if (data.success) {
        showToast(data.message || 'Status alterado.', 'success');
        fetchBannersData();
      }
    } catch (e) {
      showToast('Erro ao alternar status do banner.', 'error');
    }
  };

  window.editAdminBanner = function(id) {
    const b = adminBanners.find(item => item.id === id);
    if (!b) return;

    document.getElementById('banner-id').value = b.id;
    document.getElementById('banner-title').value = b.title || '';
    document.getElementById('banner-advertiser').value = b.advertiser || '';
    document.getElementById('banner-image-url').value = b.image_url || '';
    document.getElementById('banner-target-url').value = b.target_url || '';
    document.getElementById('banner-position').value = b.position || 'home_top';
    document.getElementById('banner-status').value = b.status || 'active';
    document.getElementById('banner-start-date').value = b.start_date || '';
    document.getElementById('banner-end-date').value = b.end_date || '';

    document.getElementById('modal-banner-title-text').textContent = 'Editar Banner Parceiro';
    document.getElementById('modal-banner')?.classList.remove('hidden');
  };

  window.deleteAdminBanner = async function(id) {
    if (!(await window.vptConfirm('Deseja excluir este banner permanentemente?', 'Excluir banner', 'danger'))) return;
    try {
      const token = state.token || localStorage.getItem('vpt_admin_token') || sessionStorage.getItem('vpt_admin_token');
      const res = await fetch(`${API_BASE}/banners.php?action=delete`, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'Authorization': `Bearer ${token}` },
        body: JSON.stringify({ id })
      });
      const data = await res.json();
      if (data.success) {
        showToast('Banner excluído com sucesso.', 'success');
        fetchBannersData();
      }
    } catch (e) {
      showToast('Erro ao excluir banner.', 'error');
    }
  };

  document.addEventListener('DOMContentLoaded', () => {
    const bannerModal = document.getElementById('modal-banner');
    document.getElementById('btn-new-banner')?.addEventListener('click', () => {
      document.getElementById('form-banner')?.reset();
      document.getElementById('banner-id').value = '0';
      document.getElementById('modal-banner-title-text').textContent = 'Novo Banner Parceiro';
      bannerModal?.classList.remove('hidden');
    });

    document.getElementById('btn-close-banner-modal')?.addEventListener('click', () => bannerModal?.classList.add('hidden'));
    document.getElementById('btn-cancel-banner')?.addEventListener('click', () => bannerModal?.classList.add('hidden'));

    document.getElementById('form-banner')?.addEventListener('submit', async (e) => {
      e.preventDefault();
      const payload = {
        id: parseInt(document.getElementById('banner-id').value, 10) || 0,
        title: document.getElementById('banner-title').value.trim(),
        advertiser: document.getElementById('banner-advertiser').value.trim(),
        image_url: document.getElementById('banner-image-url').value.trim(),
        target_url: document.getElementById('banner-target-url').value.trim(),
        position: document.getElementById('banner-position').value,
        status: document.getElementById('banner-status').value,
        start_date: document.getElementById('banner-start-date').value,
        end_date: document.getElementById('banner-end-date').value
      };

      try {
        const token = state.token || localStorage.getItem('vpt_admin_token') || sessionStorage.getItem('vpt_admin_token');
        const res = await fetch(`${API_BASE}/banners.php?action=save`, {
          method: 'POST',
          headers: { 'Content-Type': 'application/json', 'Authorization': `Bearer ${token}` },
          body: JSON.stringify(payload)
        });
        const data = await res.json();
        if (data.success) {
          showToast(data.message || 'Banner salvo com sucesso!', 'success');
          bannerModal?.classList.add('hidden');
          fetchBannersData();
        } else {
          showToast(data.error || 'Erro ao salvar banner.', 'error');
        }
      } catch (err) {
        showToast('Erro de conexão ao salvar banner.', 'error');
      }
    });
  });

  // ===========================================================================
  // MÓDULO 17: LOG DE AUDITORIA & SEGURANÇA
  // ===========================================================================
  let adminAuditLogs = [];

  async function fetchAuditLogsData() {
    try {
      const token = state.token || localStorage.getItem('vpt_admin_token') || sessionStorage.getItem('vpt_admin_token');
      const res = await fetch(`${API_BASE}/audit_logs.php?action=list&t=${Date.now()}`, {
        headers: { 'Authorization': `Bearer ${token}` }
      });
      if (!res.ok) return;
      const data = await res.json();
      if (data && data.success) {
        adminAuditLogs = data.logs || [];
        renderAuditTable(adminAuditLogs);
      }
    } catch (e) {
      console.warn('[Audit] Erro ao carregar logs:', e);
    }
  }

  function renderAuditTable(list) {
    const tbody = document.getElementById('audit-table-body');
    if (!tbody) return;

    if (!list || list.length === 0) {
      tbody.innerHTML = `<tr><td colspan="5" class="p-8 text-center text-slate-400 font-bold">Nenhum registro de auditoria encontrado.</td></tr>`;
      return;
    }

    tbody.innerHTML = list.map(l => {
      let badgeStyle = 'bg-slate-100 text-slate-700';
      if ((l.action || '').includes('login')) badgeStyle = 'bg-blue-100 text-blue-800 font-bold';
      if ((l.action || '').includes('delete')) badgeStyle = 'bg-rose-100 text-rose-800 font-bold';
      if ((l.action || '').includes('save') || (l.action || '').includes('create')) badgeStyle = 'bg-emerald-100 text-emerald-800 font-bold';

      return `
        <tr class="hover:bg-slate-50 transition-colors">
          <td class="p-3.5 text-slate-500 font-mono text-[11px] whitespace-nowrap">${escapeHTML(l.created_at || '')}</td>
          <td class="p-3.5 font-black text-slate-900">${escapeHTML(l.admin_username || 'admin')}</td>
          <td class="p-3.5"><span class="px-2 py-0.5 rounded-md text-[10px] ${badgeStyle}">${escapeHTML(l.action || '')}</span></td>
          <td class="p-3.5 text-slate-700 font-medium">${escapeHTML(l.details || '-')}</td>
          <td class="p-3.5 text-slate-400 font-mono text-[11px]">${escapeHTML(l.ip_address || '127.0.0.1')}</td>
        </tr>
      `;
    }).join('');
  }

  document.addEventListener('DOMContentLoaded', () => {
    document.getElementById('btn-refresh-audit')?.addEventListener('click', () => {
      fetchAuditLogsData();
      showToast('Logs de auditoria atualizados.', 'info');
    });

    document.getElementById('btn-export-audit-csv')?.addEventListener('click', () => {
      const token = state.token || localStorage.getItem('vpt_admin_token') || sessionStorage.getItem('vpt_admin_token');
      downloadWithAuth(`${API_BASE}/audit_logs.php?action=export_csv`, 'audit_logs_vocepodetudo.csv');
    });

    document.getElementById('input-search-audit')?.addEventListener('input', (e) => {
      const q = e.target.value.toLowerCase();
      const filtered = adminAuditLogs.filter(l => 
        (l.admin_username || '').toLowerCase().includes(q) ||
        (l.action || '').toLowerCase().includes(q) ||
        (l.details || '').toLowerCase().includes(q)
      );
      renderAuditTable(filtered);
    });
  });

  // ===========================================================================
  // MÓDULO 18: CENTRAL DE BACKUP 1-CLIQUE & SAÚDE DO SERVIDOR
  // ===========================================================================
  async function fetchSystemHealthData() {
    try {
      const token = state.token || localStorage.getItem('vpt_admin_token') || sessionStorage.getItem('vpt_admin_token');
      const res = await fetch(`${API_BASE}/backup.php?action=system_health&t=${Date.now()}`, {
        headers: { 'Authorization': `Bearer ${token}` }
      });
      if (!res.ok) return;
      const data = await res.json();
      if (data && data.success) {
        renderSystemHealthUI(data);
      }
    } catch (e) {
      console.warn('[SystemHealth] Erro:', e);
    }
  }

  function renderSystemHealthUI(data) {
    const dbBadge = document.getElementById('health-db-badge');
    const phpEl = document.getElementById('health-php-version');
    const memEl = document.getElementById('health-memory-limit');
    const cacheEl = document.getElementById('health-cache-status');

    if (dbBadge && data.database) {
      if (data.database.connected) {
        dbBadge.className = 'px-2 py-0.5 rounded-md font-black text-[10px] bg-emerald-100 text-emerald-800';
        dbBadge.textContent = 'Online / Conectado';
      } else {
        dbBadge.className = 'px-2 py-0.5 rounded-md font-black text-[10px] bg-amber-100 text-amber-800';
        dbBadge.textContent = 'Modo Cache Local';
      }
    }

    if (phpEl && data.environment) {
      phpEl.textContent = `PHP ${data.environment.php_version || '8.x'}`;
    }

    if (memEl && data.environment) {
      memEl.textContent = `${data.environment.memory_limit || '256M'} (Upload: ${data.environment.upload_max_filesize || '64M'})`;
    }

    if (cacheEl && data.filesystem) {
      cacheEl.textContent = `${data.filesystem.total_caches} arquivos (${data.filesystem.total_cache_size})`;
    }
  }

  document.addEventListener('DOMContentLoaded', () => {
    // Baixar backup SQL
    document.getElementById('btn-download-sql-backup')?.addEventListener('click', () => {
      showToast('Gerando dump do banco de dados MySQL...', 'info');
      downloadWithAuth(`${API_BASE}/backup.php?action=dump_mysql`, `backup_vocepodetudo_${new Date().toISOString().slice(0,10)}.sql`);
    });

    // Baixar backup JSON
    document.getElementById('btn-download-json-backup')?.addEventListener('click', () => {
      showToast('Gerando dump estruturado em JSON...', 'info');
      downloadWithAuth(`${API_BASE}/backup.php?action=dump_json`, `backup_vocepodetudo_${new Date().toISOString().slice(0,10)}.json`);
    });

    // Limpar e Recarregar Caches
    document.getElementById('btn-clear-system-cache')?.addEventListener('click', async () => {
      if (!(await window.vptConfirm('Deseja purgar e regenerar todos os arquivos de cache do sistema?', 'Purgar caches', 'danger'))) return;
      try {
        const token = state.token || localStorage.getItem('vpt_admin_token') || sessionStorage.getItem('vpt_admin_token');
        const res = await fetch(`${API_BASE}/backup.php?action=clear_cache`, {
          method: 'POST',
          headers: { 'Authorization': `Bearer ${token}` }
        });
        const data = await res.json();
        if (data.success) {
          showToast(data.message || 'Caches purgados com sucesso!', 'success');
          loadAllDashboardData();
        }
      } catch (e) {
        showToast('Erro ao limpar caches.', 'error');
      }
    });

  // ==============================================================================
  // GERADOR DINÂMICO DE PROPOSTA COMERCIAL & ALUGUEL DE ESPAÇOS (MÍDIA KIT)
  // ==============================================================================
  window.copyMediaKitPitch = function() {
    const pitch = `*PORTAL VOCÊ PODE TUDO — MÍDIA KIT & OPORTUNIDADES 2026*\n\n` +
      `Somos o maior ecossistema gratuito de qualificação profissional, ferramentas de carreira e cursos oficiais do Brasil (vocepodetudo.com).\n\n` +
      `📌 *Destaques do Ecossistema:*\n` +
      `• Mais de 240 Cursos Oficiais com Certificado Gratuito (MEC, Sebrae, Bradesco, EV.G, USP)\n` +
      `• Ferramentas de Alta Retenção: Criador de Currículos ATS, Simulador de Entrevistas com IA e Calculadoras CLT/PJ\n` +
      `• Audiência: 42% entre 16-24 anos (Jovem Aprendiz/Estágio) e 38% entre 25-34 anos (Especialização/Carreira)\n` +
      `• Espaços para Patrocinadores: Super Leaderboard Topo, Cards Nativos In-Feed, Naming Rights de Ferramentas, Half-Page no Blog e Publieditoriais Dofollow.\n\n` +
      `Gostaria de receber nossa proposta personalizada de aluguel de espaço para sua marca?\n` +
      `WhatsApp Comercial: (11) 99999-9999 | E-mail: comercial@vocepodetudo.com`;

    if (navigator.clipboard && navigator.clipboard.writeText) {
      navigator.clipboard.writeText(pitch).then(() => {
        showToast('Apresentação rápida (pitch) copiada para a área de transferência!', 'success');
      }).catch(() => {
        copyTextToClipboard(pitch);
      });
    } else {
      copyTextToClipboard(pitch);
    }
  };

  window.updateProposalPreview = function() {
    const company = (document.getElementById('prop-company-name')?.value || '').trim() || '[Nome da Marca / Empresa]';
    const contact = (document.getElementById('prop-contact-name')?.value || '').trim() || 'Equipe Comercial / Marketing';
    const period = document.getElementById('prop-period')?.value || 'trimestral';
    const discount = Math.max(0, Math.min(50, parseFloat(document.getElementById('prop-discount')?.value || 0)));

    let items = [];
    let monthlySubtotal = 0;
    let oneTimeSubtotal = 0;

    const chkTopo = document.getElementById('chk-banner-topo');
    const chkNativo = document.getElementById('chk-card-nativo');
    const chkHalf = document.getElementById('chk-halfpage');
    const chkBill = document.getElementById('chk-billboard');
    const chkCv = document.getElementById('chk-naming-cv');
    const chkIa = document.getElementById('chk-patrocinio-ia');
    const chkCalc = document.getElementById('chk-patrocinio-calc');
    const chkPush = document.getElementById('chk-push-alunos');
    const chkPubli = document.getElementById('chk-publieditorial');

    if (chkTopo && chkTopo.checked) {
      items.push('• Banner Super Leaderboard Topo (Todas as Páginas e Cursos) — R$ 850,00/mês');
      monthlySubtotal += 850;
    }
    if (chkNativo && chkNativo.checked) {
      items.push('• Card Patrocinado Nativo In-Feed (Grade de Cursos & Mural de Vagas) — R$ 650,00/mês');
      monthlySubtotal += 650;
    }
    if (chkHalf && chkHalf.checked) {
      items.push('• Half-Page Lateral Sticky no Blog (80+ Artigos de Carreira) — R$ 750,00/mês');
      monthlySubtotal += 750;
    }
    if (chkBill && chkBill.checked) {
      items.push('• Billboard Intertítulo Editorial (970x250 Desktop / 300x250 Mobile) — R$ 800,00/mês');
      monthlySubtotal += 800;
    }
    if (chkCv && chkCv.checked) {
      items.push('• Naming Rights do Criador de Currículos (Logo no Topo + Selo no PDF) — R$ 1.500,00/mês');
      monthlySubtotal += 1500;
    }
    if (chkIa && chkIa.checked) {
      items.push('• Patrocínio Oficial do Simulador de Entrevistas com IA — R$ 1.200,00/mês');
      monthlySubtotal += 1200;
    }
    if (chkCalc && chkCalc.checked) {
      items.push('• Patrocínio Oficial da Calculadora Trabalhista CLT/PJ — R$ 700,00/mês');
      monthlySubtotal += 700;
    }
    if (chkPush && chkPush.checked) {
      items.push('• Disparo de Push Notification para Alunos Inscritos — R$ 450,00/disparo');
      oneTimeSubtotal += 450;
    }
    if (chkPubli && chkPubli.checked) {
      items.push('• 1 Publieditorial Assinado com Link Dofollow Perpétuo no Blog — R$ 1.250,00 (vitalício)');
      oneTimeSubtotal += 1250;
    }

    let months = 1;
    let periodDiscount = 0;
    let periodLabel = 'Mensal';

    if (period === 'trimestral') {
      months = 3;
      periodDiscount = 10;
      periodLabel = 'Trimestral (com 10% de desconto)';
    } else if (period === 'semestral') {
      months = 6;
      periodDiscount = 15;
      periodLabel = 'Semestral (com 15% de desconto)';
    } else if (period === 'anual') {
      months = 12;
      periodDiscount = 25;
      periodLabel = 'Anual (com 25% de desconto)';
    }

    const totalRecorrenteBruto = monthlySubtotal * months;
    const descTotalPerc = periodDiscount + discount;
    const totalRecorrenteComDesc = totalRecorrenteBruto * (1 - descTotalPerc / 100);
    const totalFinal = totalRecorrenteComDesc + oneTimeSubtotal;

    const totalCalculatedEl = document.getElementById('prop-total-calculated');
    if (totalCalculatedEl) {
      totalCalculatedEl.textContent = `Investimento: R$ ${totalFinal.toLocaleString('pt-BR', { minimumFractionDigits: 2, maximumFractionDigits: 2 })} (${periodLabel})`;
    }

    const text = `PROPOSTA COMERCIAL & ALUGUEL DE ESPAÇO DE PROPAGANDA\n` +
      `De: Portal Você Pode Tudo (vocepodetudo.com)\n` +
      `Para: ${company} (A/C: ${contact})\n` +
      `Data: ${new Date().toLocaleDateString('pt-BR')} • Validade: 15 dias\n\n` +
      `Olá, ${contact}! Apresentamos nossa proposta de parceria comercial para inserção e homologação da ${company} no ecossistema do Portal Você Pode Tudo, o maior portal gratuito de cursos, empregabilidade e carreira do Brasil.\n\n` +
      `🎯 ENTREGÁVEIS & ESPAÇOS CONTRATADOS:\n` +
      (items.length > 0 ? items.join('\n') : '• Nenhum formato selecionado') + `\n\n` +
      `💰 INVESTIMENTO & CONDIÇÕES:\n` +
      `• Período do Contrato: ${periodLabel}\n` +
      (descTotalPerc > 0 ? `• Desconto Especial Aplicado: ${descTotalPerc}% OFF\n` : '') +
      `• Valor Total do Plano: R$ ${totalFinal.toLocaleString('pt-BR', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}\n` +
      `• Forma de Pagamento: Pix, Boleto Bancário ou Cartão de Crédito com Nota Fiscal Eletrônica\n\n` +
      `📊 BENEFÍCIOS PARA A SUA MARCA:\n` +
      `1. Alcance massivo e qualificado diante de milhares de estudantes, jovens profissionais e candidatos motivados em todo o Brasil.\n` +
      `2. Ambiente 100% Brand Safe (Tier 1) e em estrita conformidade com a LGPD (Lei nº 13.709/2018).\n` +
      `3. Formatos de alta visibilidade e conversão direta (CTR médio de 3,4% e picos de 5,2% nos cards nativos).\n\n` +
      `Ficamos à disposição para darmos início imediato à veiculação da ${company}!\n\n` +
      `Atenciosamente,\n` +
      `Coordenação Comercial • Portal Você Pode Tudo\n` +
      `WhatsApp: (11) 99999-9999 | E-mail: comercial@vocepodetudo.com`;

    const previewArea = document.getElementById('prop-message-preview');
    if (previewArea) {
      previewArea.value = text;
    }
  };

  window.copyProposalToClipboard = function() {
    const previewArea = document.getElementById('prop-message-preview');
    if (!previewArea || !previewArea.value) {
      window.updateProposalPreview();
    }
    const val = previewArea ? previewArea.value : '';
    if (navigator.clipboard && navigator.clipboard.writeText) {
      navigator.clipboard.writeText(val).then(() => {
        showToast('Proposta comercial copiada com sucesso! Pronto para colar no WhatsApp ou E-mail.', 'success');
      }).catch(() => {
        copyTextToClipboard(val);
      });
    } else {
      copyTextToClipboard(val);
    }
  };

  window.sendProposalWhatsApp = function() {
    const previewArea = document.getElementById('prop-message-preview');
    if (!previewArea || !previewArea.value) {
      window.updateProposalPreview();
    }
    const rawPhone = (document.getElementById('prop-contact-phone')?.value || '').replace(/\D/g, '');
    const phone = rawPhone ? (rawPhone.startsWith('55') ? rawPhone : '55' + rawPhone) : '';
    const text = encodeURIComponent(previewArea.value);
    const url = phone ? `https://wa.me/${phone}?text=${text}` : `https://wa.me/?text=${text}`;
    window.open(url, '_blank');
  };

    window.updateProposalPreview();
  });



})();
