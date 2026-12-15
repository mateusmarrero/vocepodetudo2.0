(function() {
  const showToast = (...args) => (window.VPTAdmin?.showToast || window.showToast || console.log)(...args);

  // ==========================================
  // PAINEL DE SEO & BUSCA DO GOOGLE
  // ==========================================
  const seoPagesData = [
    {
      page: 'Página Inicial (Home)',
      slug: '/',
      canonical: 'https://vocepodetudo.com/',
      title: 'Você Pode Tudo — Cursos Gratuitos com Certificado Oficial no Brasil',
      desc: 'Mais de 240 cursos 100% gratuitos com certificado oficial das maiores instituições: Bradesco, Gov.br, Microsoft, Oracle e Cisco. Qualifique-se grátis!',
      schema: 'WebSite, EducationalOrganization, Course, ItemList'
    },
    {
      page: 'Mural de Vagas & Empregos',
      slug: '/vagas',
      canonical: 'https://vocepodetudo.com/vagas',
      title: 'Vagas de Emprego, Estágio e Jovem Aprendiz 2026 — Você Pode Tudo',
      desc: 'Oportunidades atualizadas diariamente: vagas de primeiro emprego, home office, jovem aprendiz e estágios em todo o Brasil.',
      schema: 'JobPosting, BreadcrumbList, WebPage'
    },
    {
      page: 'Criador de Currículos ATS',
      slug: '/curriculo',
      canonical: 'https://vocepodetudo.com/curriculo',
      title: 'Criador de Currículo Grátis em PDF — 12 Modelos ATS Profissionais',
      desc: 'Crie seu currículo profissional grátis em menos de 5 minutos. Modelos formatados para sistemas ATS, download imediato em PDF sem cadastro.',
      schema: 'WebApplication, BreadcrumbList, HowTo'
    },
    {
      page: 'Blog de Carreira & Educação',
      slug: '/blog',
      canonical: 'https://vocepodetudo.com/blog',
      title: 'Blog Você Pode Tudo — Guia de Carreira, Empregabilidade e Cursos',
      desc: 'Artigos completos sobre mercado de trabalho, dicas de processos seletivos, certificações valorizadas e metodologias de estudo.',
      schema: 'Blog, BreadcrumbList, Organization'
    },
    {
      page: 'Simulador de Entrevistas STAR',
      slug: '/simulador-entrevista',
      canonical: 'https://vocepodetudo.com/simulador-entrevista',
      title: 'Simulador de Entrevista de Emprego com IA e Metodologia STAR',
      desc: 'Treine para entrevistas reais de emprego com perguntas comportamentais, cronômetro e feedback estruturado na metodologia STAR.',
      schema: 'WebApplication, SoftwareApplication'
    },
    {
      page: 'Teste Vocacional Interativo',
      slug: '/teste-vocacional',
      canonical: 'https://vocepodetudo.com/teste-vocacional',
      title: 'Teste Vocacional Gratuito Online — Descubra sua Carreira Ideal',
      desc: 'Descubra sua vocação profissional com teste baseado em metodologias de perfil de carreira e receba trilha de cursos recomendados.',
      schema: 'WebApplication, Quiz, EducationalOccupationalCredential'
    },
    {
      page: 'Calculadoras Trabalhistas',
      slug: '/calculadora-trabalhista',
      canonical: 'https://vocepodetudo.com/calculadora-trabalhista',
      title: 'Calculadoras Trabalhistas Online: Rescisão CLT, Comparador CLT x PJ',
      desc: 'Simule seus direitos trabalhistas gratuitamente: cálculo de rescisão CLT, horas extras, seguro-desemprego e comparativo de renda CLT x PJ.',
      schema: 'WebApplication, FinancialProduct'
    },
    {
      page: 'Mídia Kit & Publicidade',
      slug: '/midia-kit',
      canonical: 'https://vocepodetudo.com/midia-kit',
      title: 'Mídia Kit Comercial & Publicidade — Portal Você Pode Tudo',
      desc: 'Conecte sua marca a estudantes e profissionais em todo o Brasil. Conheça nossa audiência qualificada, formatos IAB e planos comerciais.',
      schema: 'WebPage, Organization, Offer'
    },
    {
      page: 'Cursos de TI & Programação',
      slug: '/cursos-gratis-programacao',
      canonical: 'https://vocepodetudo.com/cursos-gratis-programacao',
      title: 'Cursos Gratuitos de Programação com Certificado — TI, Python, Java',
      desc: 'Formação em desenvolvimento de software, lógica de programação, Python, Java, JavaScript e computação em nuvem com certificado oficial.',
      schema: 'ItemList, Course, BreadcrumbList'
    },
    {
      page: 'Cursos de Inteligência Artificial',
      slug: '/cursos-gratis-ia',
      canonical: 'https://vocepodetudo.com/cursos-gratis-ia',
      title: 'Cursos Gratuitos de Inteligência Artificial — Prompt, IA Generativa',
      desc: 'Aprenda IA Generativa, engenharia de prompt, automação e aprendizado de máquina com cursos oficiais e certificados gratuitos.',
      schema: 'ItemList, Course, BreadcrumbList'
    },
    {
      page: 'Vagas Jovem Aprendiz 2026',
      slug: '/vagas-jovem-aprendiz-2026',
      canonical: 'https://vocepodetudo.com/vagas-jovem-aprendiz-2026',
      title: 'Vagas Jovem Aprendiz 2026 — Oportunidades de Primeiro Emprego',
      desc: 'Inscrições abertas para programas de Jovem Aprendiz em grandes empresas no Brasil. Salário, benefícios e capacitação profissional.',
      schema: 'JobPosting, BreadcrumbList'
    }
  ];

  const seoKeywordsData = [
    {
      keyword: 'cursos gratuitos com certificado',
      intent: 'Transacional',
      page: 'https://vocepodetudo.com/',
      volume: '110.000',
      ctr: '5.8%',
      position: '3ª posição'
    },
    {
      keyword: 'hackers do bem inscricoes',
      intent: 'Navegacional',
      page: 'https://vocepodetudo.com/#hackers-do-bem',
      volume: '45.000',
      ctr: '8.4%',
      position: '2ª posição'
    },
    {
      keyword: 'fundacao bradesco cursos online',
      intent: 'Informacional',
      page: 'https://vocepodetudo.com/?q=bradesco',
      volume: '90.000',
      ctr: '4.2%',
      position: '4ª posição'
    },
    {
      keyword: 'vagas jovem aprendiz home office',
      intent: 'Transacional',
      page: 'https://vocepodetudo.com/vagas',
      volume: '33.000',
      ctr: '6.1%',
      position: '2ª posição'
    },
    {
      keyword: 'gerador de curriculo gratis pdf',
      intent: 'Transacional',
      page: 'https://vocepodetudo.com/curriculo',
      volume: '74.000',
      ctr: '7.9%',
      position: '1ª posição'
    },
    {
      keyword: 'simulador de entrevista STAR',
      intent: 'Informacional',
      page: 'https://vocepodetudo.com/simulador-entrevista',
      volume: '18.000',
      ctr: '9.2%',
      position: '1ª posição'
    },
    {
      keyword: 'cursos de inteligencia artificial gratis',
      intent: 'Informacional',
      page: 'https://vocepodetudo.com/cursos-gratis-ia',
      volume: '27.000',
      ctr: '5.1%',
      position: '3ª posição'
    },
    {
      keyword: 'oracle ONE tecnologia inscricao',
      intent: 'Navegacional',
      page: 'https://vocepodetudo.com/?q=oracle',
      volume: '22.000',
      ctr: '6.7%',
      position: '2ª posição'
    },
    {
      keyword: 'calculadora rescisao clt gratis',
      intent: 'Transacional',
      page: 'https://vocepodetudo.com/calculadora-trabalhista',
      volume: '60.000',
      ctr: '4.8%',
      position: '4ª posição'
    },
    {
      keyword: 'teste vocacional gratuito',
      intent: 'Transacional',
      page: 'https://vocepodetudo.com/teste-vocacional',
      volume: '40.000',
      ctr: '5.3%',
      position: '3ª posição'
    },
    {
      keyword: 'cursos senai gratuitos online',
      intent: 'Informacional',
      page: 'https://vocepodetudo.com/?q=senai',
      volume: '50.000',
      ctr: '4.5%',
      position: '5ª posição'
    },
    {
      keyword: 'primeiro emprego jovem aprendiz',
      intent: 'Informacional',
      page: 'https://vocepodetudo.com/vagas-jovem-aprendiz-2026',
      volume: '38.000',
      ctr: '6.4%',
      position: '2ª posição'
    }
  ];

  let seoPanelInitialized = false;

  function initAdminSeoPanel() {
    renderSeoPagesTable();
    renderSeoKeywordsTable();
    setupSerpPreviewControls();
    setupSeoCsvExport();

    if (window.lucide) {
      window.lucide.createIcons();
    }
    seoPanelInitialized = true;
  }

  function renderSeoPagesTable() {
    const tbody = document.getElementById('seo-pages-table-body');
    if (!tbody) return;

    tbody.innerHTML = seoPagesData.map(item => {
      const titleLen = item.title.length;
      const descLen = item.desc.length;
      const titleBadge = titleLen <= 65 
        ? `<span class="px-2 py-0.5 rounded-md text-[10px] font-bold bg-emerald-100 text-emerald-800">${titleLen} carac. (OK)</span>`
        : `<span class="px-2 py-0.5 rounded-md text-[10px] font-bold bg-amber-100 text-amber-800">${titleLen} carac. (Longo)</span>`;
      
      const descBadge = descLen <= 160 
        ? `<span class="px-2 py-0.5 rounded-md text-[10px] font-bold bg-emerald-100 text-emerald-800">${descLen} carac. (OK)</span>`
        : `<span class="px-2 py-0.5 rounded-md text-[10px] font-bold bg-amber-100 text-amber-800">${descLen} carac. (Longo)</span>`;

      return `
        <tr class="hover:bg-slate-50 transition-colors">
          <td class="p-3.5 font-bold text-slate-900 whitespace-nowrap">
            ${item.page}
            <span class="block text-[10px] text-slate-400 font-mono">${item.slug}</span>
          </td>
          <td class="p-3.5 font-mono text-[11px] text-blue-600 whitespace-nowrap">
            <span class="inline-flex items-center gap-1">
              <i data-lucide="link" class="w-3 h-3 text-slate-400"></i>
              ${item.canonical}
            </span>
          </td>
          <td class="p-3.5 max-w-xs">
            <div class="text-xs font-semibold text-slate-800 truncate" title="${item.title}">${item.title}</div>
            <div class="mt-1">${titleBadge}</div>
          </td>
          <td class="p-3.5 max-w-xs">
            <div class="text-xs text-slate-600 truncate" title="${item.desc}">${item.desc}</div>
            <div class="mt-1">${descBadge}</div>
          </td>
          <td class="p-3.5">
            <span class="px-2 py-0.5 rounded-md text-[10px] font-black bg-blue-100 text-[#002776] border border-blue-200">
              ${item.schema.split(',')[0]}
            </span>
          </td>
          <td class="p-3.5 text-center whitespace-nowrap">
            <div class="inline-flex items-center gap-1.5">
              <a 
                href="https://www.google.com/search?q=site%3Avocepodetudo.com${item.slug === '/' ? '' : item.slug}" 
                target="_blank" 
                class="p-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 transition-colors"
                title="Buscar esta página no Google"
              >
                <i data-lucide="search" class="w-3.5 h-3.5"></i>
              </a>
              <a 
                href="https://search.google.com/test/rich-results?url=${encodeURIComponent(item.canonical)}" 
                target="_blank" 
                class="p-1.5 rounded-lg bg-blue-50 hover:bg-blue-100 text-[#002776] transition-colors"
                title="Testar Rich Results no Google"
              >
                <i data-lucide="check" class="w-3.5 h-3.5"></i>
              </a>
            </div>
          </td>
        </tr>
      `;
    }).join('');
  }

  function renderSeoKeywordsTable() {
    const tbody = document.getElementById('seo-keywords-table-body');
    if (!tbody) return;

    tbody.innerHTML = seoKeywordsData.map(item => {
      const intentBadge = item.intent === 'Transacional'
        ? 'bg-emerald-100 text-emerald-800'
        : item.intent === 'Navegacional'
          ? 'bg-blue-100 text-blue-800'
          : 'bg-amber-100 text-amber-800';

      return `
        <tr class="hover:bg-slate-50 transition-colors">
          <td class="p-3.5 font-bold text-slate-900 whitespace-nowrap flex items-center gap-2">
            <i data-lucide="sparkle" class="w-3.5 h-3.5 text-[#009639]"></i>
            <span>${item.keyword}</span>
          </td>
          <td class="p-3.5 whitespace-nowrap">
            <span class="px-2 py-0.5 rounded-full text-[10px] font-black ${intentBadge}">
              ${item.intent}
            </span>
          </td>
          <td class="p-3.5 text-[11px] font-mono text-blue-600 truncate max-w-xs" title="${item.page}">
            ${item.page}
          </td>
          <td class="p-3.5 font-bold text-slate-800 whitespace-nowrap">
            ${item.volume}
          </td>
          <td class="p-3.5 font-black text-emerald-600 whitespace-nowrap">
            ${item.ctr}
          </td>
          <td class="p-3.5 whitespace-nowrap">
            <span class="px-2 py-0.5 rounded-md text-[10px] font-black bg-blue-50 text-[#002776] border border-blue-200">
              ${item.position}
            </span>
          </td>
          <td class="p-3.5 text-center whitespace-nowrap">
            <a 
              href="https://www.google.com/search?q=${encodeURIComponent(item.keyword)}" 
              target="_blank" 
              class="inline-flex items-center gap-1 px-2 py-1 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-[11px] transition-colors"
            >
              <span>Ver Google</span>
              <i data-lucide="external-link" class="w-3 h-3"></i>
            </a>
          </td>
        </tr>
      `;
    }).join('');
  }

  function setupSerpPreviewControls() {
    const pageSelect = document.getElementById('serp-select-page');
    const inputTitle = document.getElementById('serp-input-title');
    const inputSlug = document.getElementById('serp-input-slug');
    const inputDesc = document.getElementById('serp-input-desc');

    const previewUrl = document.getElementById('serp-preview-url');
    const previewTitle = document.getElementById('serp-preview-title');
    const previewDesc = document.getElementById('serp-preview-desc');
    const previewBox = document.getElementById('serp-preview-box');

    const titleCounter = document.getElementById('serp-title-counter');
    const descCounter = document.getElementById('serp-desc-counter');

    const mobileBtn = document.getElementById('serp-view-mobile-btn');
    const desktopBtn = document.getElementById('serp-view-desktop-btn');

    if (!pageSelect || !inputTitle || !inputDesc) return;

    function updatePreview() {
      const title = inputTitle.value.trim() || 'Você Pode Tudo';
      const slug = inputSlug.value.trim().replace(/^\//, '');
      const desc = inputDesc.value.trim() || 'Descrição da página...';

      if (previewTitle) previewTitle.textContent = title;
      if (previewDesc) previewDesc.textContent = desc;
      if (previewUrl) {
        previewUrl.textContent = slug ? `https://vocepodetudo.com › ${slug}` : 'https://vocepodetudo.com';
      }

      if (titleCounter) {
        const len = title.length;
        titleCounter.textContent = `${len}/65 carac.`;
        titleCounter.className = len <= 65 ? 'text-[11px] font-bold text-emerald-600' : 'text-[11px] font-bold text-rose-600';
      }

      if (descCounter) {
        const len = desc.length;
        descCounter.textContent = `${len}/160 carac.`;
        descCounter.className = len <= 160 ? 'text-[11px] font-bold text-emerald-600' : 'text-[11px] font-bold text-rose-600';
      }
    }

    inputTitle.addEventListener('input', updatePreview);
    inputSlug.addEventListener('input', updatePreview);
    inputDesc.addEventListener('input', updatePreview);

    pageSelect.addEventListener('change', () => {
      const val = pageSelect.value;
      const found = seoPagesData.find(p => {
        if (val === 'home') return p.slug === '/';
        return p.slug === '/' + val;
      });

      if (found) {
        inputTitle.value = found.title;
        inputSlug.value = found.slug === '/' ? '' : found.slug.replace(/^\//, '');
        inputDesc.value = found.desc;
        updatePreview();
      }
    });

    if (mobileBtn && desktopBtn && previewBox) {
      mobileBtn.addEventListener('click', () => {
        mobileBtn.className = 'px-3 py-1 rounded-lg text-xs font-bold bg-white text-slate-800 shadow-xs transition-all cursor-pointer flex items-center gap-1';
        desktopBtn.className = 'px-3 py-1 rounded-lg text-xs font-bold text-slate-600 hover:text-slate-900 transition-all cursor-pointer flex items-center gap-1';
        previewBox.className = 'bg-white rounded-xl p-4 shadow-sm border border-slate-100 max-w-sm transition-all';
      });

      desktopBtn.addEventListener('click', () => {
        desktopBtn.className = 'px-3 py-1 rounded-lg text-xs font-bold bg-white text-slate-800 shadow-xs transition-all cursor-pointer flex items-center gap-1';
        mobileBtn.className = 'px-3 py-1 rounded-lg text-xs font-bold text-slate-600 hover:text-slate-900 transition-all cursor-pointer flex items-center gap-1';
        previewBox.className = 'bg-white rounded-xl p-4 shadow-sm border border-slate-100 max-w-xl transition-all';
      });
    }

    updatePreview();
  }

  function setupSeoCsvExport() {
    const btn = document.getElementById('btn-export-seo-csv');
    if (!btn) return;

    btn.addEventListener('click', () => {
      let csv = '\uFEFF';
      csv += '--- RELATÓRIO DE SEO & BUSCA DO GOOGLE: VOCÊ PODE TUDO ---\n\n';
      csv += 'PÁGINAS ESTRATÉGICAS AUDITADAS (ON-PAGE)\n';
      csv += 'Pagina;URL Canonica;Titulo SEO;Caracteres Titulo;Meta Description;Caracteres Descricao;Schema Org\n';

      seoPagesData.forEach(p => {
        const safeTitle = (p.title || '').replace(/"/g, '""');
        const safeDesc = (p.desc || '').replace(/"/g, '""');
        csv += `"${p.page}";"${p.canonical}";"${safeTitle}";${p.title.length};"${safeDesc}";${p.desc.length};"${p.schema}"\n`;
      });

      csv += '\nPALAVRAS-CHAVE ESTRATÉGICAS NO GOOGLE BRASIL\n';
      csv += 'Palavra-Chave;Intencao;Pagina Destino;Volume Estimado Mensal;CTR Medio;Posicao Media Google\n';

      seoKeywordsData.forEach(k => {
        csv += `"${k.keyword}";"${k.intent}";"${k.page}";"${k.volume}";"${k.ctr}";"${k.position}"\n`;
      });

      const blob = new Blob([csv], { type: 'text/csv;charset=utf-8;' });
      const url = URL.createObjectURL(blob);
      const link = document.createElement('a');
      link.setAttribute('href', url);
      link.setAttribute('download', `vocepodetudo_seo_google_${new Date().toISOString().slice(0, 10)}.csv`);
      document.body.appendChild(link);
      link.click();
      document.body.removeChild(link);

      if (typeof showToast === 'function') {
        showToast('Relatório completo de SEO exportado com sucesso!', 'success');
      }
    });
  }
})();
