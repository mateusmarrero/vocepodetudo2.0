/**
 * src/vagas.js - Mural de Vagas e Oportunidades Independente
 * Você Pode Tudo — Empregabilidade & Qualificação Profissional
 */

(function () {
  'use strict';

  let jobsData = [];
  let filteredJobs = [];
  let catalogCourses = [];
  let jobImagesMap = {
    default: { src: '/assets/vagas/area-geral.jpg', kind: 'cover' },
    areas: {},
    jobs: {}
  };
  let currentJobTypeFilter = 'all';
  let currentJobModalityFilter = 'all';
  let currentJobSearchFilter = '';

  const JOB_TYPE_LABELS = {
    'estagio': 'Estágio',
    'jovem_aprendiz': 'Jovem Aprendiz',
    'junior': 'Júnior',
    'trainee': 'Trainee',
    'outro': 'Oportunidade'
  };

  const JOB_MODALITY_LABELS = {
    'remoto': '100% Remoto',
    'hibrido': 'Híbrido',
    'presencial': 'Presencial'
  };

  function escapeHTML(str) {
    if (str === null || str === undefined) return '';
    return String(str)
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#39;');
  }

  function normalizeText(str) {
    if (str === null || str === undefined) return '';
    return String(str)
      .normalize('NFD')
      .replace(/[\u0300-\u036f]/g, '')
      .toLowerCase()
      .trim();
  }

  function extractIsoDate(raw) {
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

  function formatJobDateBR(raw) {
    const iso = extractIsoDate(raw);
    if (!iso) return '';
    const [y, m, d] = iso.split('-');
    return `${d}/${m}/${y}`;
  }

  function isNewThisWeek(raw) {
    const iso = extractIsoDate(raw);
    if (!iso) return false;
    const [y, m, d] = iso.split('-').map(Number);
    const createdUtc = Date.UTC(y, m - 1, d);
    const now = new Date();
    const todayUtc = Date.UTC(now.getFullYear(), now.getMonth(), now.getDate());
    const diffDays = Math.floor((todayUtc - createdUtc) / 86400000);
    return diffDays >= 0 && diffDays <= 7;
  }

  function getJobValidityInfo(job) {
    const validIso = extractIsoDate(job && job.valid_until);
    const now = new Date();
    const todayIso = `${now.getFullYear()}-${String(now.getMonth() + 1).padStart(2, '0')}-${String(now.getDate()).padStart(2, '0')}`;
    if (validIso) {
      return {
        label: `Até ${formatJobDateBR(validIso)}`,
        iso: validIso,
        isFixed: true,
        isExpired: validIso < todayIso
      };
    }
    const fallbackDeadline = String((job && job.deadline) || '').trim() || 'Inscrições Abertas';
    return {
      label: fallbackDeadline,
      iso: '',
      isFixed: false,
      isExpired: false
    };
  }

  function showToast(message, type = 'info') {
    const toast = document.getElementById('toast');
    if (!toast) return;
    toast.textContent = message;
    toast.className = `fixed bottom-6 right-6 z-50 transform transition-all duration-300 flex items-center gap-2 px-4 py-3 rounded-2xl shadow-2xl text-xs font-black text-white ${
      type === 'success' ? 'bg-[#009639]' : type === 'error' ? 'bg-rose-600' : 'bg-[#002776]'
    }`;
    toast.classList.remove('translate-y-24', 'opacity-0');
    setTimeout(() => {
      toast.classList.add('translate-y-24', 'opacity-0');
    }, 3500);
  }

  function initDarkMode() {
    const toggleBtn = document.getElementById('btn-dark-mode-toggle');
    const icon = document.getElementById('dark-mode-icon');
    const isDark = localStorage.getItem('vpt_theme') === 'dark';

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
      if (icon) icon.setAttribute('data-lucide', 'sun');
    } else {
      document.documentElement.classList.remove('dark');
      if (icon) icon.setAttribute('data-lucide', 'moon');
    }

    if (toggleBtn) {
      toggleBtn.addEventListener('click', () => {
        const currentlyDark = document.documentElement.classList.contains('dark');
        const nextDark = !currentlyDark;
        document.documentElement.style.colorScheme = nextDark ? 'dark' : 'light';
        colorMeta.content = nextDark ? 'dark' : 'light';
        if (currentlyDark) {
          document.documentElement.classList.remove('dark');
          localStorage.setItem('vpt_theme', 'light');
          if (icon) icon.setAttribute('data-lucide', 'moon');
        } else {
          document.documentElement.classList.add('dark');
          localStorage.setItem('vpt_theme', 'dark');
          if (icon) icon.setAttribute('data-lucide', 'sun');
        }
        if (window.lucide) window.lucide.createIcons();
      });
    }
  }

  function initMobileDrawer() {
    const toggleBtn = document.getElementById('btn-mobile-nav-toggle');
    const drawer = document.getElementById('mobile-nav-drawer');
    const closeBtn = document.getElementById('btn-close-mobile-drawer');

    if (toggleBtn && drawer) {
      toggleBtn.addEventListener('click', () => drawer.classList.toggle('hidden'));
    }
    if (closeBtn && drawer) {
      closeBtn.addEventListener('click', () => drawer.classList.add('hidden'));
    }
  }

  // ============================================================================
  // GOOGLE FOR JOBS (SCHEMA.ORG / JOBPOSTING) - ESTRUTURAÇÃO OFICIAL DE DADOS
  // ============================================================================
  function updateGoogleJobsSchema(jobs) {
    let scriptTag = document.getElementById('google-jobs-schema-jsonld');
    if (!scriptTag) {
      scriptTag = document.createElement('script');
      scriptTag.id = 'google-jobs-schema-jsonld';
      scriptTag.type = 'application/ld+json';
      document.head.appendChild(scriptTag);
    }

    if (!jobs || jobs.length === 0) {
      return;
    }

    const empTypeMap = {
      'jovem_aprendiz': 'PART_TIME',
      'estagio': 'INTERN',
      'junior': 'FULL_TIME',
      'trainee': 'FULL_TIME'
    };

    const cepByUf = {
      AC: '69900-000', AL: '57020-000', AM: '69005-000', AP: '68900-000',
      BA: '40010-000', CE: '60010-000', DF: '70040-000', ES: '29010-000',
      GO: '74010-000', MA: '65010-000', MG: '30110-000', MS: '79002-000',
      MT: '78005-000', PA: '66010-000', PB: '58010-000', PE: '50010-000',
      PI: '64000-000', PR: '80010-000', RJ: '20010-000', RN: '59010-000',
      RO: '76801-000', RR: '69301-000', RS: '90010-000', SC: '88010-000',
      SE: '49010-000', SP: '01001-000', TO: '77001-000'
    };

    function parseBaseSalary(salaryText) {
      const text = String(salaryText || '').trim();
      if (!text || !/\d/.test(text)) return null;
      let currency = 'BRL';
      if (/\bUSD\b|US\$|(?:^|[^R])\$/.test(text)) currency = 'USD';
      else if (/\bEUR\b|€/.test(text)) currency = 'EUR';

      let unitText = 'MONTH';
      if (/\b(hora|horas|hour|hours|hr)\b|\/h\b/i.test(text)) unitText = 'HOUR';
      else if (/\b(ano|anos|year|years|anual)\b|\/y\b/i.test(text)) unitText = 'YEAR';
      else if (/\b(semana|week)\b/i.test(text)) unitText = 'WEEK';
      else if (/\b(dia|day)\b/i.test(text)) unitText = 'DAY';

      const matches = text.match(/\d{1,3}(?:[.,]\d{3})*(?:[.,]\d{1,2})?|\d+(?:[.,]\d{1,2})?/g);
      if (!matches) return null;
      const nums = matches.map(raw => {
        let clean = raw;
        if (/^\d{1,3}(\.\d{3})+(,\d{1,2})?$/.test(clean)) clean = clean.replace(/\./g, '').replace(',', '.');
        else if (/^\d{1,3}(,\d{3})+(\.\d{1,2})?$/.test(clean)) clean = clean.replace(/,/g, '');
        else if (clean.includes(',') && !clean.includes('.')) {
          const parts = clean.split(',');
          clean = parts[1].length === 3 ? clean.replace(/,/g, '') : clean.replace(',', '.');
        }
        return parseFloat(clean);
      }).filter(n => Number.isFinite(n) && n > 0);
      if (nums.length === 0) return null;

      const quantValue = { '@type': 'QuantitativeValue', unitText };
      if (nums.length >= 2 && nums[0] !== nums[1]) {
        quantValue.minValue = Math.min(nums[0], nums[1]);
        quantValue.maxValue = Math.max(nums[0], nums[1]);
      } else {
        quantValue.value = nums[0];
      }
      return { '@type': 'MonetaryAmount', currency, value: quantValue };
    }

    const structured = jobs.slice(0, 15).map(function(j, idx) {
      var isRemote = j.modality === 'remoto';
      var city = j.city || 'São Paulo';
      var state = j.state || 'SP';
      var nowObj = new Date();
      var todayFallback = `${nowObj.getFullYear()}-${String(nowObj.getMonth() + 1).padStart(2, '0')}-${String(nowObj.getDate()).padStart(2, '0')}`;
      var datePosted = extractIsoDate(j.created_at) || extractIsoDate(j.date) || todayFallback;
      var validUntilIso = extractIsoDate(j.valid_until);

      var jobCanonicalUrl = 'https://vocepodetudo.com/vaga/' + encodeURIComponent(String(j.id || idx));
      var rawApply = String(j.apply_url || j.url || '').trim();
      var orgSameAs = /^https?:\/\//i.test(rawApply) ? rawApply : 'https://vocepodetudo.com/vagas';

      var posting = {
        '@context': 'https://schema.org/',
        '@type': 'JobPosting',
        'title': j.title,
        'description': (j.description || j.title) + ' - Inscrição gratuita no Portal Você Pode Tudo.',
        'url': jobCanonicalUrl,
        'identifier': {
          '@type': 'PropertyValue',
          'name': j.company || 'Empresa Parceira',
          'value': 'vpt-job-' + (j.id || idx)
        },
        'datePosted': datePosted,
        'validThrough': validUntilIso ? (validUntilIso + 'T23:59:59Z') : '2026-12-31T23:59:59Z',
        'employmentType': empTypeMap[j.type] || 'FULL_TIME',
        'hiringOrganization': {
          '@type': 'Organization',
          'name': j.company || 'Empresa Confidencial',
          'sameAs': orgSameAs
        },
        'directApply': false
      };

      var baseSalary = parseBaseSalary(j.salary);
      if (baseSalary) {
        posting.baseSalary = baseSalary;
      }

      if (isRemote) {
        posting.jobLocationType = 'TELECOMMUTE';
        posting.applicantLocationRequirements = {
          '@type': 'Country',
          'name': 'BR'
        };
      } else {
        var zip = String(j.postal_code || j.cep || '').trim() || cepByUf[String(state).toUpperCase().trim()] || '01001-000';
        posting.jobLocation = {
          '@type': 'Place',
          'address': {
            '@type': 'PostalAddress',
            'streetAddress': 'Centro',
            'addressLocality': city,
            'addressRegion': state,
            'postalCode': zip,
            'addressCountry': 'BR'
          }
        };
      }

      return posting;
    });

    scriptTag.textContent = JSON.stringify(structured);
  }

  function renderJobsGrid() {
    const grid = document.getElementById('jobs-grid');
    const emptyState = document.getElementById('jobs-empty-state');
    const badge = document.getElementById('jobs-count-badge');
    if (!grid) return;

    if (badge) {
      const isFiltered = currentJobTypeFilter !== 'all' || currentJobModalityFilter !== 'all' || Boolean(currentJobSearchFilter);
      if (isFiltered) {
        badge.textContent = `${filteredJobs.length} vaga${filteredJobs.length === 1 ? '' : 's'} encontrada${filteredJobs.length === 1 ? '' : 's'}`;
      } else {
        badge.textContent = `${filteredJobs.length} vaga${filteredJobs.length === 1 ? '' : 's'} aberta${filteredJobs.length === 1 ? '' : 's'}`;
      }
    }

    if (filteredJobs.length === 0) {
      grid.replaceChildren();
      if (emptyState) emptyState.classList.remove('hidden');
      return;
    }

    if (emptyState) emptyState.classList.add('hidden');

    const jobCardsHtml = [];
    filteredJobs.forEach((job, idx) => {
      const typeLabel = JOB_TYPE_LABELS[job.type] || 'Oportunidade';
      const modalityLabel = JOB_MODALITY_LABELS[job.modality] || 'Remoto';
      const salaryText = job.salary ? escapeHTML(job.salary) : 'Bolsa / Salário a combinar';
      const locationText = job.modality === 'remoto' 
        ? 'Todo o Brasil (100% Remoto)' 
        : `${escapeHTML(job.city || 'Principal')}, ${escapeHTML(job.state || 'BR')}`;
      const jobIdEncoded = encodeURIComponent(String(job.id));
      const jobPageUrl = `/vaga/${jobIdEncoded}`;
      const jobCanonicalUrl = `https://vocepodetudo.com/vaga/${jobIdEncoded}`;
      const rawApplyUrl = String(job.apply_url || job.url || '').trim();
      const hasValidExternalApply = /^https?:\/\//i.test(rawApplyUrl);

      const shareMsg = `🚨 *Vaga de Emprego / Estágio Aberta*\n💼 *${job.title}*\n🏢 *Empresa:* ${job.company}\n📍 *Local:* ${locationText}\n💰 *Salário:* ${salaryText}\n\n👉 Veja os detalhes e candidate-se grátis:\n${jobCanonicalUrl}`;
      const shareWaUrl = 'https://api.whatsapp.com/send?text=' + encodeURIComponent(shareMsg);

      const isPcd = isPcdJob(job);
      const isRemote = job.modality === 'remoto';
      const createdBr = formatJobDateBR(job.created_at || job.date);
      const isFreshJob = isNewThisWeek(job.created_at || job.date);
      const validity = getJobValidityInfo(job);
      const jobImg = resolveJobImage(job);
      const modalityClass = isRemote 
        ? 'bg-emerald-50 text-emerald-700 border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800' 
        : 'bg-blue-50 text-blue-700 border-blue-200 dark:bg-blue-950/40 dark:text-blue-300 dark:border-blue-800';

      const typeClass = job.type === 'jovem_aprendiz'
        ? 'bg-amber-50 text-amber-800 border-amber-200 dark:bg-amber-950/40 dark:text-amber-300 dark:border-amber-800'
        : 'bg-blue-50 text-[#002776] border-blue-200 dark:bg-blue-950/40 dark:text-blue-300 dark:border-blue-800';

      const mediaHtml = jobImg.kind === 'logo'
        ? `<div class="h-36 w-full bg-gradient-to-br from-slate-50 to-blue-50/60 dark:from-slate-900 dark:to-slate-800 overflow-hidden border-b border-slate-100 dark:border-slate-700 flex items-center justify-center p-5">
             <img src="${escapeHTML(jobImg.src)}" alt="Logo ${escapeHTML(job.company)}" loading="lazy" decoding="async" class="job-card-img max-h-20 max-w-[75%] object-contain rounded-lg bg-white p-2 shadow-xs">
           </div>`
        : `<div class="h-36 w-full bg-slate-100 dark:bg-slate-900 overflow-hidden border-b border-slate-100 dark:border-slate-700">
             <img src="${escapeHTML(jobImg.src)}" alt="${escapeHTML(job.title)} — ${escapeHTML(job.company)}" loading="lazy" decoding="async" class="job-card-img w-full h-full object-cover group-hover:scale-[1.03] transition-transform duration-300">
           </div>`;

      jobCardsHtml.push(`
        <article class="bg-white dark:bg-slate-800 rounded-2xl border border-slate-200/80 dark:border-slate-700 shadow-sm hover:shadow-xl hover:border-[#002776]/30 dark:hover:border-blue-500/30 transition-all overflow-hidden flex flex-col justify-between group">
          <a href="${jobPageUrl}" class="block focus:outline-none">
            ${mediaHtml}
          </a>
          <div class="p-6 flex-1 flex flex-col justify-between">
          <div>
            <div class="flex items-center justify-between gap-2 mb-3 flex-wrap">
              <div class="flex items-center gap-1.5 flex-wrap">
                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold border ${typeClass}">
                  ${escapeHTML(typeLabel)}
                </span>
                ${isFreshJob ? '<span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-emerald-50 text-[#00702a] border border-emerald-200 dark:bg-emerald-950/50 dark:text-emerald-300 dark:border-emerald-800">Nova esta semana</span>' : ''}
                ${isPcd ? '<span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-sky-50 text-sky-800 border border-sky-200 dark:bg-sky-950/50 dark:text-sky-300 dark:border-sky-800">Inclusiva PcD</span>' : ''}
              </div>
              <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-semibold border ${modalityClass}">
                <i data-lucide="${isRemote ? 'wifi' : 'map-pin'}" class="w-3 h-3"></i>
                ${escapeHTML(modalityLabel)}
              </span>
            </div>

            <h3 class="text-base sm:text-lg font-black text-slate-900 dark:text-white leading-tight mb-1 group-hover:text-[#002776] dark:group-hover:text-blue-400 transition-colors">
              <a href="${jobPageUrl}" class="hover:underline focus:outline-none">
                ${escapeHTML(job.title)}
              </a>
            </h3>
            
            <p class="text-xs sm:text-sm font-bold text-slate-600 dark:text-slate-300 mb-3 flex items-center gap-1.5">
              <i data-lucide="building-2" class="w-4 h-4 text-slate-400"></i>
              ${escapeHTML(job.company)}
            </p>

            <div class="space-y-1.5 text-xs text-slate-500 dark:text-slate-400 font-medium mb-4">
              <div class="flex items-center gap-2">
                <i data-lucide="map-pin" class="w-3.5 h-3.5 text-slate-400 shrink-0"></i>
                <span>${escapeHTML(locationText)}</span>
              </div>
              <div class="flex items-center gap-2">
                <i data-lucide="banknote" class="w-3.5 h-3.5 text-emerald-500 shrink-0"></i>
                <span class="font-bold text-slate-700 dark:text-slate-200 tabular-nums">${salaryText}</span>
              </div>
              ${createdBr ? `
              <div class="flex items-center gap-2">
                <i data-lucide="calendar-plus" class="w-3.5 h-3.5 text-slate-400 shrink-0"></i>
                <span class="tabular-nums">Incluída em <strong class="font-semibold text-slate-700 dark:text-slate-300">${escapeHTML(createdBr)}</strong></span>
              </div>
              ` : ''}
              <div class="flex items-center gap-2">
                <i data-lucide="calendar-clock" class="w-3.5 h-3.5 ${validity.isFixed ? 'text-amber-600 dark:text-amber-400' : 'text-slate-400'} shrink-0"></i>
                <span class="tabular-nums ${validity.isFixed ? 'text-amber-800 dark:text-amber-300 font-semibold' : ''}">
                  ${validity.isFixed ? `Válida ${escapeHTML(validity.label.toLowerCase())}` : `Validade: ${escapeHTML(validity.label)}`}
                </span>
              </div>
            </div>

            <p class="text-xs text-slate-600 dark:text-slate-300 line-clamp-3 mb-4 leading-relaxed font-normal">
              ${escapeHTML(job.description || 'Confira todos os requisitos, benefícios e detalhes do processo seletivo na página oficial da vaga.')}
            </p>
          </div>

          <div class="pt-4 border-t border-slate-100 dark:border-slate-700/60 flex items-center gap-2">
            <a 
              href="${jobPageUrl}" 
              class="flex-1 py-2.5 px-4 rounded-xl bg-[#002776] hover:bg-[#001c54] text-white text-xs font-black transition-all shadow-xs hover:shadow-md flex items-center justify-center gap-1.5 text-center"
            >
              <span>Ver Detalhes e Candidatar-se</span>
              <i data-lucide="arrow-right" class="w-3.5 h-3.5"></i>
            </a>

            ${hasValidExternalApply ? `
            <a 
              href="${escapeHTML(rawApplyUrl)}" 
              target="_blank" 
              rel="noopener noreferrer" 
              onclick="window.trackJobClick && window.trackJobClick(${Number(job.id)})"
              class="p-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 dark:bg-slate-700 dark:hover:bg-slate-600 text-slate-700 dark:text-slate-200 transition-all shadow-xs flex items-center justify-center shrink-0"
              title="Ir direto para o site oficial da vaga"
              aria-label="Ir direto para o site oficial da vaga ${escapeHTML(job.title)}"
            >
              <i data-lucide="external-link" class="w-4 h-4"></i>
            </a>
            ` : ''}

            <a 
              href="${shareWaUrl}" 
              target="_blank" 
              rel="noopener noreferrer" 
              class="p-2.5 rounded-xl bg-emerald-500 hover:bg-emerald-600 text-white transition-all shadow-xs cursor-pointer flex items-center justify-center shrink-0"
              title="Compartilhar vaga no WhatsApp"
            >
              <svg class="w-4 h-4 fill-white shrink-0" viewBox="0 0 24 24" aria-hidden="true"><path d="M.057 24l1.687-6.163c-1.041-1.804-1.588-3.849-1.587-5.946.003-6.556 5.338-11.891 11.893-11.891 3.181.001 6.167 1.24 8.413 3.488 2.245 2.248 3.481 5.236 3.48 8.414-.003 6.557-5.338 11.892-11.893 11.892-1.99-.001-3.951-.5-5.688-1.448l-6.305 1.654zm6.597-3.807c1.676.995 3.276 1.591 5.392 1.592 5.448 0 9.886-4.434 9.889-9.885.002-5.462-4.415-9.89-9.881-9.892-5.452 0-9.887 4.434-9.889 9.884-.001 2.225.651 3.891 1.746 5.634l-.999 3.648 3.742-.981zm11.387-5.464c-.074-.124-.272-.198-.57-.347-.297-.149-1.758-.868-2.031-.967-.272-.099-.47-.149-.669.149-.198.297-.768.967-.941 1.165-.173.198-.347.223-.644.074-.297-.149-1.255-.462-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.297-.347.446-.521.151-.172.2-.296.3-.495.099-.198.05-.372-.025-.521-.075-.148-.669-1.611-.916-2.206-.242-.579-.487-.501-.669-.51l-.57-.01c-.198 0-.52.074-.792.372s-1.04 1.016-1.04 2.479 1.065 2.876 1.213 3.074c.149.198 2.095 3.2 5.076 4.487.709.306 1.263.489 1.694.626.712.226 1.36.194 1.872.118.571-.085 1.758-.719 2.006-1.413.248-.695.248-1.29.173-1.414z"/></svg>
            </a>
          </div>
          </div>
        </article>
      `);

    });

    grid.innerHTML = jobCardsHtml.join('');

    // Fallback seguro de imagem sem onerror inline (CSP)
    grid.querySelectorAll('img.job-card-img').forEach(imgEl => {
      imgEl.addEventListener('error', function onJobImgError() {
        imgEl.removeEventListener('error', onJobImgError);
        const fallbackSrc = (jobImagesMap && jobImagesMap.default && jobImagesMap.default.src) || '/assets/vagas/area-geral.jpg';
        if (imgEl.getAttribute('src') !== fallbackSrc) {
          imgEl.src = fallbackSrc;
          imgEl.className = 'job-card-img w-full h-full object-cover';
        }
      });
    });

    // Renderizar ícones do Lucide no grid
    if (window.lucide && typeof window.lucide.createIcons === 'function') {
      window.lucide.createIcons({ root: grid });
    }

    // Injetar dados estruturados Schema.org JobPosting para Google for Jobs
    updateGoogleJobsSchema(filteredJobs);
    renderVagasRelatedCourses();
    return;
    const _ignoredOldLoop = filteredJobs.map(job => {
      const typeLabel = JOB_TYPE_LABELS[job.type] || 'Oportunidade';
      const modalityLabel = JOB_MODALITY_LABELS[job.modality] || 'Remoto';
      const salaryText = job.salary ? escapeHTML(job.salary) : 'Bolsa / Salário a combinar';
      const locationText = job.modality === 'remoto' 
        ? 'Todo o Brasil (100% Remoto)' 
        : `${escapeHTML(job.city || 'Principal')}, ${escapeHTML(job.state || 'BR')}`;

      const shareMsg = `🚨 *Vaga de Emprego / Estágio Aberta*\n💼 *${job.title}*\n🏢 *Empresa:* ${job.company}\n📍 *Local:* ${locationText}\n💰 *Salário:* ${salaryText}\n\n👉 Inscrição 100% gratuita no portal Você Pode Tudo:\nhttps://vocepodetudo.com/vagas`;
      const waShareUrl = `https://api.whatsapp.com/send?text=${encodeURIComponent(shareMsg)}`;

      const typeBadgeClass = job.type === 'estagio' 
        ? 'bg-emerald-100 text-emerald-800' 
        : job.type === 'jovem_aprendiz' 
        ? 'bg-blue-100 text-blue-800' 
        : job.type === 'trainee'
        ? 'bg-blue-100 text-[#002776]'
        : 'bg-amber-100 text-amber-900';

      const modalityBadgeClass = job.modality === 'remoto'
        ? 'bg-emerald-50 text-emerald-800 border-emerald-300'
        : job.modality === 'hibrido'
        ? 'bg-blue-50 text-blue-800 border-blue-300'
        : 'bg-slate-100 text-slate-800 border-slate-300';

      return `
        <article class="bg-white rounded-3xl border border-slate-200 p-5 sm:p-6 shadow-sm hover:shadow-xl hover:border-blue-400 transition-all flex flex-col justify-between group">
          <div class="space-y-3.5">
            <div class="flex items-start justify-between gap-3">
              <div class="w-11 h-11 rounded-2xl bg-gradient-to-br from-blue-50 to-slate-100 border border-slate-200 flex items-center justify-center font-black text-sm text-[#002776] shadow-2xs flex-shrink-0 group-hover:scale-105 transition-transform">
                ${escapeHTML(job.company ? job.company.substring(0, 2).toUpperCase() : 'VP')}
              </div>
              <div class="flex items-center gap-1.5 flex-wrap justify-end">
                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-black uppercase tracking-wider ${typeBadgeClass}">
                  ${typeLabel}
                </span>
                <span class="px-2 py-0.5 rounded-md text-[10px] font-bold border ${modalityBadgeClass}">
                  ${modalityLabel}
                </span>
              </div>
            </div>

            <div>
              <h3 class="text-base font-black text-slate-900 group-hover:text-[#002776] transition-colors leading-snug line-clamp-2">
                ${escapeHTML(job.title)}
              </h3>
              <div class="flex items-center gap-1 text-xs font-bold text-slate-600 mt-1">
                <span>${escapeHTML(job.company)}</span>
                <span class="text-slate-300">•</span>
                <span class="text-slate-500 font-medium">${locationText}</span>
              </div>
            </div>

            <div class="p-2.5 rounded-xl bg-slate-50 border border-slate-100 flex items-center justify-between gap-2">
              <span class="text-[11px] font-black text-amber-800">${salaryText}</span>
              <span class="text-[10px] font-bold text-slate-400">${escapeHTML(job.source_name || 'Oficial')}</span>
            </div>

            <p class="text-xs text-slate-600 line-clamp-3 leading-relaxed">
              ${escapeHTML(job.description)}
            </p>
          </div>

          <div class="mt-4 pt-3.5 border-t border-slate-100 flex items-center gap-1.5 sm:gap-2">
            <button 
              type="button" 
              class="view-job-details-btn flex-1 py-2.5 rounded-xl text-xs font-bold text-slate-700 bg-slate-100 hover:bg-slate-200 transition-colors cursor-pointer text-center"
              data-job-id="${job.id}"
            >
              Ver Detalhes
            </button>
            <a 
              href="${waShareUrl}" 
              target="_blank" 
              rel="noopener noreferrer" 
              class="p-2.5 rounded-xl bg-emerald-50 hover:bg-[#25D366] text-[#00702a] hover:text-white border border-emerald-200/80 transition-all shadow-2xs flex items-center justify-center cursor-pointer flex-shrink-0 active:scale-95"
              title="Compartilhar esta vaga no WhatsApp"
              aria-label="Compartilhar vaga no WhatsApp"
            >
              <svg class="w-4 h-4 fill-current flex-shrink-0" viewBox="0 0 24 24"><path d="M.057 24l1.687-6.163c-1.041-1.804-1.588-3.849-1.587-5.946.003-6.556 5.338-11.891 11.893-11.891 3.181.001 6.167 1.24 8.413 3.488 2.245 2.248 3.481 5.236 3.48 8.414-.003 6.557-5.338 11.892-11.893 11.892-1.99-.001-3.951-.5-5.688-1.448l-6.305 1.654zm6.597-3.807c1.676.995 3.276 1.591 5.392 1.592 5.448 0 9.886-4.434 9.889-9.885.002-5.462-4.415-9.89-9.881-9.892-5.452 0-9.887 4.434-9.889 9.884-.001 2.225.651 3.891 1.746 5.634l-.999 3.648 3.742-.981zm11.387-5.464c-.074-.124-.272-.198-.57-.347-.297-.149-1.758-.868-2.031-.967-.272-.099-.47-.149-.669.149-.198.297-.768.967-.941 1.165-.173.198-.347.223-.644.074-.297-.149-1.255-.462-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.297-.347.446-.521.151-.172.2-.296.3-.495.099-.198.05-.372-.025-.521-.075-.148-.669-1.611-.916-2.206-.242-.579-.487-.501-.669-.51l-.57-.01c-.198 0-.52.074-.792.372s-1.04 1.016-1.04 2.479 1.065 2.876 1.213 3.074c.149.198 2.095 3.2 5.076 4.487.709.306 1.263.489 1.694.626.712.226 1.36.194 1.872.118.571-.085 1.758-.719 2.006-1.413.248-.695.248-1.29.173-1.414z"/></svg>
            </a>
            <a 
              href="${escapeHTML(job.apply_url || '#')}" 
              target="_blank" 
              rel="noopener noreferrer" 
              class="apply-job-link px-3.5 sm:px-4 py-2.5 rounded-xl text-xs font-black text-white bg-[#002776] hover:bg-blue-900 transition-all shadow-2xs flex items-center gap-1 cursor-pointer flex-shrink-0 active:scale-95"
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

    if (window.lucide) window.lucide.createIcons();
  }

  function resolveJobImage(job) {
    const idKey = String((job && job.id) || '');
    if (idKey && jobImagesMap && jobImagesMap.jobs && jobImagesMap.jobs[idKey] && jobImagesMap.jobs[idKey].src) {
      return {
        src: jobImagesMap.jobs[idKey].src,
        kind: jobImagesMap.jobs[idKey].kind || 'cover'
      };
    }

    const logoRaw = String((job && job.company_logo) || '').trim();
    if (logoRaw.startsWith('/assets/vagas/')) {
      return { src: logoRaw, kind: 'logo' };
    }

    const hay = normalizeText(`${(job && job.title) || ''} ${(job && job.area) || ''} ${(job && job.type) || ''} ${(job && job.description) || ''} ${(job && job.requirements) || ''}`);
    let slug = 'geral';
    if (hay.includes('pcd') || hay.includes('deficien') || hay.includes('lei de cotas') || hay.includes('inclusiv')) slug = 'pcd';
    else if ((job && job.type) === 'jovem_aprendiz' || hay.includes('jovem aprendiz') || hay.includes('aprendiz')) slug = 'jovem-aprendiz';
    else if (hay.includes('saude') || hay.includes('enferm') || hay.includes('farmac') || hay.includes('drogaria') || hay.includes('hospital')) slug = 'saude';
    else if (hay.includes('educac') || hay.includes('pedagog') || hay.includes('professor') || hay.includes('ensino')) slug = 'educacao';
    else if (hay.includes('design') || hay.includes('ux') || hay.includes('ui') || hay.includes('graphic')) slug = 'design';
    else if (hay.includes('marketing') || hay.includes('seo') || hay.includes('social media') || hay.includes('midia')) slug = 'marketing';
    else if (hay.includes('comercial') || hay.includes('vendas') || hay.includes('sdr') || hay.includes('b2b') || hay.includes('negocio')) slug = 'comercial';
    else if (hay.includes('atendimento') || hay.includes('customer') || hay.includes('suporte ao cliente') || hay.includes('recep')) slug = 'atendimento';
    else if (hay.includes('administr') || hay.includes('financ') || hay.includes('rh') || hay.includes('recursos humanos') || hay.includes('logistic') || hay.includes('operac')) slug = 'administracao';
    else if (hay.includes('tecnolog') || hay.includes('software') || hay.includes('developer') || hay.includes('program') || hay.includes('dados') || hay.includes('data') || hay.includes('web') || hay.includes('cloud') || hay.includes('devops') || hay.includes('engineer')) slug = 'tecnologia';

    if (jobImagesMap && jobImagesMap.areas && jobImagesMap.areas[slug]) {
      return { src: jobImagesMap.areas[slug], kind: 'cover' };
    }
    return {
      src: (jobImagesMap && jobImagesMap.default && jobImagesMap.default.src) || '/assets/vagas/area-geral.jpg',
      kind: (jobImagesMap && jobImagesMap.default && jobImagesMap.default.kind) || 'cover'
    };
  }

  async function loadJobImagesMap() {
    try {
      const res = await fetch('/src/data/job_images_map.json');
      if (!res.ok) return;
      const rawText = (await res.text()).replace(/^\uFEFF/, '');
      const parsed = JSON.parse(rawText);
      if (parsed && typeof parsed === 'object') {
        jobImagesMap = Object.assign({}, jobImagesMap, parsed);
        if (filteredJobs.length > 0) {
          renderJobsGrid();
        }
      }
    } catch (e) {}
  }

  const VAGA_COURSE_DOMAIN_RULES = [
    {
      terms: ['tecnologia', 'ti', 'dados', 'dev', 'desenvolvedor', 'programacao', 'python', 'java', 'javascript', 'software', 'suporte', 'redes', 'analista de sistemas', 'ia', 'inteligencia artificial', 'nuvem', 'cloud', 'seguranca da informacao', 'cyber'],
      categories: ['tecnologia', 'ia', 'nuvem'],
      boostTerms: ['programacao', 'python', 'dados', 'ia', 'nuvem', 'informatica', 'logica', 'web']
    },
    {
      terms: ['jovem aprendiz', 'aprendiz', 'estagio', 'estagiario', 'primeiro emprego', 'trainee', 'junior', 'auxiliar'],
      categories: ['profissionalizacao', 'produtividade', 'gestao'],
      boostTerms: ['informatica', 'excel', 'office', 'comunicacao', 'carreira', 'profissional', 'atendimento']
    },
    {
      terms: ['administracao', 'administrativo', 'financeiro', 'financas', 'contabil', 'contabilidade', 'rh', 'recursos humanos', 'departamento pessoal', 'escritorio', 'assistente', 'logistica'],
      categories: ['gestao', 'financas', 'produtividade'],
      boostTerms: ['excel', 'administracao', 'gestao', 'financas', 'planilhas', 'office', 'lideranca']
    },
    {
      terms: ['comercial', 'vendas', 'vendedor', 'atendimento', 'cliente', 'recepcao', 'marketing', 'social media', 'design', 'midias', 'ecommerce', 'telemarketing'],
      categories: ['negocios', 'empreendedorismo', 'artes'],
      boostTerms: ['vendas', 'atendimento', 'marketing', 'comunicacao', 'negociacao', 'design']
    },
    {
      terms: ['saude', 'enfermagem', 'farmacia', 'hospital', 'clinica', 'cuidador', 'sus', 'primeiros socorros', 'nutricao', 'fisioterapia'],
      categories: ['saude'],
      boostTerms: ['saude', 'sus', 'enfermagem', 'primeiros socorros', 'cuidador']
    },
    {
      terms: ['educacao', 'pedagogia', 'professor', 'docente', 'ensino', 'escola', 'libras', 'interprete'],
      categories: ['educacao', 'acessibilidade'],
      boostTerms: ['educacao', 'pedagogia', 'libras', 'ensino']
    },
    {
      terms: ['pcd', 'deficiencia', 'inclusao', 'acessibilidade', 'lei de cotas'],
      categories: ['acessibilidade', 'profissionalizacao'],
      boostTerms: ['libras', 'acessibilidade', 'inclusao', 'informatica']
    },
    {
      terms: ['direito', 'juridico', 'advocacia', 'setor publico', 'concurso', 'compliance', 'lgpd'],
      categories: ['concursos'],
      boostTerms: ['direito', 'lgpd', 'legislacao', 'publico']
    },
    {
      terms: ['agro', 'agronegocio', 'agricultura', 'ambiental', 'sustentabilidade', 'meio ambiente'],
      categories: ['agro'],
      boostTerms: ['agro', 'sustentabilidade', 'ambiental']
    },
    {
      terms: ['ingles', 'espanhol', 'idioma', 'bilingue'],
      categories: ['idiomas'],
      boostTerms: ['ingles', 'espanhol', 'idiomas']
    }
  ];

  function getRelatedCoursesForJobs(jobsInput, searchQuery = '', typeFilter = 'all', limit = 4) {
    if (!Array.isArray(catalogCourses) || catalogCourses.length === 0) return [];

    const jobsSlice = Array.isArray(jobsInput) ? jobsInput.slice(0, 12) : [];
    const jobParts = jobsSlice.map(j => `${j.title || ''} ${j.area || ''} ${j.type || ''} ${j.description || ''} ${j.requirements || ''}`);
    if (searchQuery) jobParts.push(searchQuery);
    if (typeFilter && typeFilter !== 'all') {
      jobParts.push(JOB_TYPE_LABELS[typeFilter] || typeFilter);
    }

    const haystack = normalizeText(jobParts.join(' '));
    const matchedCategories = new Set();
    const boostCourseTerms = new Set();

    VAGA_COURSE_DOMAIN_RULES.forEach(rule => {
      if (rule.terms.some(term => haystack.includes(term))) {
        rule.categories.forEach(cat => matchedCategories.add(cat));
        rule.boostTerms.forEach(bt => boostCourseTerms.add(bt));
      }
    });

    const stopWords = new Set(['para', 'como', 'vaga', 'vagas', 'area', 'com', 'sem', 'uma', 'dos', 'das', 'que', 'por', 'brasil', 'remoto', 'presencial', 'hibrido']);
    const jobTokens = Array.from(new Set(
      haystack.split(/[^a-z0-9]+/).filter(tok => tok.length >= 4 && !stopWords.has(tok))
    )).slice(0, 20);

    const scored = catalogCourses.map(course => {
      const cat = String(course.category || '').toLowerCase().trim();
      const tagsText = Array.isArray(course.tags) ? course.tags.join(' ') : '';
      const courseText = normalizeText(`${course.title || ''} ${course.description || ''} ${course.categoryName || ''} ${tagsText}`);

      let relevance = 0;
      if (cat && matchedCategories.has(cat)) relevance += 6;
      boostCourseTerms.forEach(bt => {
        if (courseText.includes(bt)) relevance += 2;
      });
      let tokenHits = 0;
      for (const tok of jobTokens) {
        if (courseText.includes(tok)) {
          relevance += 1.5;
          tokenHits++;
          if (tokenHits >= 5) break;
        }
      }

      const isFreeCert = course.certificateStatus === 'free' || Boolean(course.hasFreeCertificate);
      const quality = (isFreeCert ? 3 : 0) + (course.featured ? 1.5 : 0) + (Math.min(5, Math.max(0, Number(course.rating) || 0)) * 0.1);
      return { course, relevance, score: relevance + quality, isFreeCert: isFreeCert ? 1 : 0 };
    });

    const hasRelevant = scored.some(item => item.relevance > 0);
    if (!hasRelevant) {
      scored.forEach(item => {
        const cat = String(item.course.category || '').toLowerCase().trim();
        if (cat === 'profissionalizacao' || cat === 'produtividade') {
          item.score += 4;
        }
      });
    }

    scored.sort((a, b) => {
      if (b.score !== a.score) return b.score - a.score;
      if (b.isFreeCert !== a.isFreeCert) return b.isFreeCert - a.isFreeCert;
      return String(a.course.title || '').localeCompare(String(b.course.title || ''), 'pt-BR');
    });

    return scored.slice(0, limit).map(item => item.course);
  }

  function renderVagasRelatedCourses() {
    const section = document.getElementById('vagas-related-courses-section');
    const grid = document.getElementById('vagas-related-courses-grid');
    const subtitle = document.getElementById('vagas-related-courses-subtitle');
    if (!section || !grid) return;

    if (!Array.isArray(catalogCourses) || catalogCourses.length === 0) {
      section.classList.add('hidden');
      return;
    }

    const sourceJobs = filteredJobs.length > 0 ? filteredJobs : jobsData;
    const related = getRelatedCoursesForJobs(sourceJobs, currentJobSearchFilter, currentJobTypeFilter, 4);
    if (related.length === 0) {
      section.classList.add('hidden');
      return;
    }

    if (subtitle) {
      if (currentJobSearchFilter) {
        subtitle.textContent = `Sugestões gratuitas para fortalecer sua busca por "${currentJobSearchFilter}".`;
      } else if (currentJobTypeFilter !== 'all') {
        const label = currentJobTypeFilter === 'pcd' ? 'Inclusiva PcD' : (JOB_TYPE_LABELS[currentJobTypeFilter] || currentJobTypeFilter);
        subtitle.textContent = `Cursos gratuitos alinhados às oportunidades de ${label}.`;
      } else {
        subtitle.textContent = 'Cursos gratuitos do catálogo para fortalecer sua candidatura nas vagas abertas.';
      }
    }

    grid.innerHTML = related.map(course => {
      const courseUrl = `/curso/${encodeURIComponent(String(course.id))}`;
      const isFreeCert = course.certificateStatus === 'free' || Boolean(course.hasFreeCertificate);
      const hours = Number(course.workloadHours) || 0;
      const provider = course.providerTag || course.provider || 'Instituição';
      const rawImg = String(course.imageUrl || '').trim();
      const imgUrl = (rawImg.startsWith('https://') || rawImg.startsWith('/assets/')) ? rawImg : '/assets/og-banner.jpg';

      return `
        <article class="group bg-white dark:bg-slate-800 rounded-2xl overflow-hidden border border-slate-200/80 dark:border-slate-700 shadow-xs hover:shadow-md transition-all flex flex-col justify-between">
          <div>
            <a href="${courseUrl}" data-track-event="related_course_click" data-track-label="${escapeHTML(String(course.id))}" class="block relative h-36 bg-slate-100 dark:bg-slate-900 overflow-hidden">
              <img src="${escapeHTML(imgUrl)}" alt="${escapeHTML(course.title)}" width="600" height="338" loading="lazy" decoding="async" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300">
            </a>
            <div class="p-5">
              <div class="flex items-center justify-between gap-2 mb-2 flex-wrap">
                <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold border ${isFreeCert ? 'bg-emerald-50 text-[#00702a] border-emerald-200 dark:bg-emerald-950/50 dark:text-emerald-300 dark:border-emerald-800' : 'bg-slate-100 text-slate-700 border-slate-200 dark:bg-slate-700 dark:text-slate-200 dark:border-slate-600'}">
                  ${isFreeCert ? 'Certificado Grátis' : 'Aulas Grátis'}
                </span>
                ${hours > 0 ? `<span class="text-[11px] font-semibold text-slate-500 dark:text-slate-400 tabular-nums">${hours}h</span>` : ''}
              </div>
              <h3 class="text-sm font-extrabold text-slate-900 dark:text-white leading-snug mb-1 line-clamp-2">
                <a href="${courseUrl}" data-track-event="related_course_click" data-track-label="${escapeHTML(String(course.id))}" class="hover:text-[#00702a] dark:hover:text-emerald-400 hover:underline">${escapeHTML(course.title)}</a>
              </h3>
              <p class="text-xs font-semibold text-slate-500 dark:text-slate-400 mb-2">${escapeHTML(provider)}</p>
              ${course.description ? `<p class="text-xs text-slate-600 dark:text-slate-300 line-clamp-2 leading-relaxed">${escapeHTML(course.description)}</p>` : ''}
            </div>
          </div>
          <a href="${courseUrl}" data-track-event="related_course_click" data-track-label="${escapeHTML(String(course.id))}" class="mx-5 mb-5 pt-2.5 border-t border-slate-100 dark:border-slate-700 text-xs font-bold text-[#00702a] dark:text-emerald-400 hover:underline inline-flex items-center justify-between">
            <span>Ver curso grátis</span>
            <i data-lucide="arrow-right" class="w-3.5 h-3.5"></i>
          </a>
        </article>
      `;
    }).join('');

    section.classList.remove('hidden');
    if (window.lucide && typeof window.lucide.createIcons === 'function') {
      window.lucide.createIcons({ root: section });
    }
  }

  async function loadVagasCoursesCatalog() {
    const endpoints = ['/api/cache_courses.json', '/api/courses.php?action=list'];
    for (const url of endpoints) {
      try {
        const res = await fetch(url);
        if (!res.ok) continue;
        const rawText = (await res.text()).replace(/^\uFEFF/, '');
        const parsed = JSON.parse(rawText);
        const list = Array.isArray(parsed) ? parsed : (parsed && Array.isArray(parsed.courses) ? parsed.courses : []);
        const active = list.filter(c => c && c.isActive && c.id && c.title);
        if (active.length > 0) {
          catalogCourses = active;
          renderVagasRelatedCourses();
          return;
        }
      } catch (e) {}
    }
  }

  function isPcdJob(job) {
    const text = normalizeText(`${job.title || ''} ${job.area || ''} ${job.description || ''} ${job.requirements || ''}`);
    return text.includes('pcd') || text.includes('deficiencia') || text.includes('deficiente') || text.includes('lei de cotas');
  }

  function applyJobsFilters() {
    const rawTokens = currentJobSearchFilter ? normalizeText(currentJobSearchFilter).split(/\s+/).filter(Boolean) : [];

    filteredJobs = jobsData.filter(job => {
      if (currentJobTypeFilter === 'pcd') {
        if (!isPcdJob(job)) return false;
      } else if (currentJobTypeFilter !== 'all' && job.type !== currentJobTypeFilter) {
        return false;
      }
      if (currentJobModalityFilter !== 'all' && job.modality !== currentJobModalityFilter) return false;

      if (rawTokens.length > 0) {
        const typeLabel = JOB_TYPE_LABELS[job.type] || '';
        const modalityLabel = JOB_MODALITY_LABELS[job.modality] || '';
        const extraSynonyms = job.modality === 'remoto' ? 'home office teletrabalho ead virtual' : '';
        const typeSynonyms = job.type === 'estagio' 
          ? 'estagio estagiario programa de estagio' 
          : job.type === 'jovem_aprendiz' 
          ? 'aprendiz menor aprendiz primeiro emprego' 
          : job.type === 'junior'
          ? 'junior clt efetivo'
          : '';

        const hay = normalizeText(
          `${job.title || ''} ${job.company || ''} ${job.description || ''} ${job.requirements || ''} ${job.city || ''} ${job.state || ''} ${job.area || ''} ${job.salary || ''} ${job.type || ''} ${typeLabel} ${typeSynonyms} ${job.modality || ''} ${modalityLabel} ${extraSynonyms}`
        );

        const matchesAll = rawTokens.every(tok => hay.includes(tok));
        if (!matchesAll) return false;
      }
      return true;
    });
    renderJobsGrid();
  }

  function openJobModal(job) {
    const modal = document.getElementById('job-details-modal');
    if (!modal) return;

    const titleEl = document.getElementById('job-modal-title');
    const compEl = document.getElementById('job-modal-company');
    const typeEl = document.getElementById('job-modal-type-badge');
    const modEl = document.getElementById('job-modal-modality-badge');
    const salEl = document.getElementById('job-modal-salary');
    const locEl = document.getElementById('job-modal-location');
    const createdAtEl = document.getElementById('job-modal-created-at');
    const validUntilEl = document.getElementById('job-modal-valid-until');
    const descEl = document.getElementById('job-modal-description');
    const reqEl = document.getElementById('job-modal-requirements');
    const benBox = document.getElementById('job-modal-benefits-box');
    const benEl = document.getElementById('job-modal-benefits');
    const applyBtn = document.getElementById('job-modal-apply-btn');

    if (titleEl) titleEl.textContent = job.title;
    if (compEl) compEl.textContent = job.company;
    if (typeEl) {
      typeEl.textContent = JOB_TYPE_LABELS[job.type] || 'Estágio';
      typeEl.className = `px-2.5 py-0.5 rounded-full text-[10px] font-black uppercase tracking-wider ${
        job.type === 'estagio' ? 'bg-emerald-100 text-emerald-800' : 'bg-blue-100 text-blue-800'
      }`;
    }
    if (modEl) {
      modEl.textContent = JOB_MODALITY_LABELS[job.modality] || 'Remoto';
      modEl.className = `px-2.5 py-0.5 rounded-full text-[10px] font-black uppercase tracking-wider ${
        job.modality === 'remoto' ? 'bg-emerald-100 text-emerald-800' : 'bg-blue-100 text-blue-800'
      }`;
    }
    if (salEl) salEl.textContent = job.salary || 'A Combinar';
    if (locEl) locEl.textContent = job.modality === 'remoto' ? 'Todo o Brasil (100% Remoto)' : `${job.city || 'Principal'}, ${job.state || 'BR'}`;
    if (createdAtEl) createdAtEl.textContent = formatJobDateBR(job.created_at || job.date) || 'Não informada';
    if (validUntilEl) {
      const modalValidity = getJobValidityInfo(job);
      validUntilEl.textContent = modalValidity.label;
    }
    if (descEl) descEl.textContent = job.description;
    if (reqEl) reqEl.textContent = job.requirements || 'Nenhum requisito específico informado.';

    if (benBox && benEl) {
      if (job.benefits && job.benefits.trim()) {
        benEl.textContent = job.benefits;
        benBox.classList.remove('hidden');
      } else {
        benBox.classList.add('hidden');
      }
    }

    if (applyBtn) {
      applyBtn.href = job.apply_url || '#';
      applyBtn.onclick = () => trackJobClick(job.id);
    }

    const modalShareWaBtn = document.getElementById('job-modal-share-wa-btn');
    if (modalShareWaBtn) {
      const locText = job.modality === 'remoto' ? 'Todo o Brasil (100% Remoto)' : `${job.city || 'Principal'}, ${job.state || 'BR'}`;
      const salText = job.salary || 'A Combinar';
      const modalShareMsg = `🚨 *Vaga de Emprego / Estágio Aberta*\n💼 *${job.title}*\n🏢 *Empresa:* ${job.company}\n📍 *Local:* ${locText}\n💰 *Salário:* ${salText}\n\n👉 Inscrição 100% gratuita no portal Você Pode Tudo:\nhttps://vocepodetudo.com/vagas`;
      modalShareWaBtn.href = `https://api.whatsapp.com/send?text=${encodeURIComponent(modalShareMsg)}`;
    }

    const modalRelatedBox = document.getElementById('job-modal-related-courses-box');
    const modalRelatedList = document.getElementById('job-modal-related-courses-list');
    if (modalRelatedBox && modalRelatedList) {
      const modalCourses = getRelatedCoursesForJobs([job], '', job.type || 'all', 2);
      if (modalCourses.length > 0) {
        modalRelatedList.innerHTML = modalCourses.map(c => {
          const cUrl = `/curso/${encodeURIComponent(String(c.id))}`;
          const cIsFree = c.certificateStatus === 'free' || Boolean(c.hasFreeCertificate);
          const cHours = Number(c.workloadHours) || 0;
          return `
            <a href="${cUrl}" data-track-event="related_course_click" data-track-label="${escapeHTML(String(c.id))}" class="p-3 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 hover:border-emerald-400 transition-colors flex flex-col justify-between gap-1.5">
              <div>
                <div class="flex items-center justify-between gap-2 mb-1">
                  <span class="text-[10px] font-bold px-2 py-0.5 rounded-full ${cIsFree ? 'bg-emerald-100 text-[#00702a] dark:bg-emerald-950/60 dark:text-emerald-300' : 'bg-slate-200 text-slate-700 dark:bg-slate-700 dark:text-slate-200'}">${cIsFree ? 'Certificado Grátis' : 'Aulas Grátis'}</span>
                  ${cHours > 0 ? `<span class="text-[10px] font-semibold text-slate-500 dark:text-slate-400 tabular-nums">${cHours}h</span>` : ''}
                </div>
                <strong class="text-xs font-extrabold text-slate-900 dark:text-white line-clamp-1 block">${escapeHTML(c.title)}</strong>
              </div>
              <span class="text-[11px] font-bold text-[#00702a] dark:text-emerald-400 inline-flex items-center gap-1">
                <span>Ver curso grátis</span>
                <i data-lucide="arrow-right" class="w-3 h-3"></i>
              </span>
            </a>
          `;
        }).join('');
        modalRelatedBox.classList.remove('hidden');
      } else {
        modalRelatedBox.classList.add('hidden');
      }
    }

    modal.classList.remove('hidden');
    if (window.lucide) window.lucide.createIcons();
  }

  async function trackJobClick(jobId) {
    if (!jobId) return;
    if (typeof window.vptTrackEvent === 'function') {
      window.vptTrackEvent('job_apply_click', { job_id: String(jobId) });
    }
    try {
      fetch('/api/jobs.php?action=click&id=' + encodeURIComponent(String(jobId)), {
        method: 'GET',
        keepalive: true
      }).catch(() => {});
    } catch (e) {}
  }
  window.trackJobClick = trackJobClick;

  async function init() {
    initDarkMode();
    initMobileDrawer();

    const grid = document.getElementById('jobs-grid');
    if (!grid) return;

    loadJobImagesMap();
    loadVagasCoursesCatalog();

    // Fechar modal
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

    // Busca textual, Formulário & Botão Buscar Vagas
    const searchForm = document.getElementById('jobs-search-form');
    const searchInput = document.getElementById('jobs-search-input');
    const searchBtn = document.getElementById('jobs-search-btn');
    const searchClearBtn = document.getElementById('jobs-search-clear-btn');
    const heroBtnBuscarVagas = document.getElementById('hero-btn-buscar-vagas');

    function updateSearchClearBtn() {
      if (!searchClearBtn) return;
      if (searchInput && searchInput.value.trim().length > 0) {
        searchClearBtn.classList.remove('hidden');
      } else {
        searchClearBtn.classList.add('hidden');
      }
    }

    function triggerSearch(scroll = false) {
      if (!searchInput) return;
      currentJobSearchFilter = searchInput.value.trim();
      updateSearchClearBtn();
      applyJobsFilters();
      if (scroll) {
        const grid = document.getElementById('jobs-grid');
        if (grid) {
          const top = grid.getBoundingClientRect().top + window.pageYOffset - 100;
          window.scrollTo({ top, behavior: 'smooth' });
        }
      }
    }

    if (searchInput) {
      searchInput.addEventListener('input', () => {
        triggerSearch(false);
      });
      searchInput.addEventListener('keydown', (e) => {
        if (e.key === 'Enter') {
          e.preventDefault();
          if (e.isComposing || e.keyCode === 229) return;
          triggerSearch(true);
        }
      });
    }

    if (searchForm) {
      searchForm.addEventListener('submit', (e) => {
        e.preventDefault();
        triggerSearch(true);
      });
    }

    if (searchBtn) {
      searchBtn.addEventListener('click', (e) => {
        e.preventDefault();
        triggerSearch(true);
      });
    }

    if (heroBtnBuscarVagas) {
      heroBtnBuscarVagas.addEventListener('click', (e) => {
        e.preventDefault();
        const searchSection = document.getElementById('jobs-search-section');
        if (searchSection) {
          const top = searchSection.getBoundingClientRect().top + window.pageYOffset - 80;
          window.scrollTo({ top, behavior: 'smooth' });
        }
        if (searchInput) {
          setTimeout(() => searchInput.focus(), 300);
        }
      });
    }

    if (searchClearBtn && searchInput) {
      searchClearBtn.addEventListener('click', () => {
        searchInput.value = '';
        currentJobSearchFilter = '';
        updateSearchClearBtn();
        applyJobsFilters();
        searchInput.focus();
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
          p.classList.add('bg-white', 'text-slate-700');
        });
        pill.classList.add('bg-[#002776]', 'text-white', 'shadow-2xs');
        pill.classList.remove('bg-white', 'text-slate-700');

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
        if (searchClearBtn) searchClearBtn.classList.add('hidden');
        if (modSelect) modSelect.value = 'all';
        document.querySelectorAll('.job-type-pill').forEach(p => {
          if (p.dataset.type === 'all') {
            p.classList.add('bg-[#002776]', 'text-white', 'shadow-2xs');
            p.classList.remove('bg-white', 'text-slate-700');
          } else {
            p.classList.remove('bg-[#002776]', 'text-white', 'shadow-2xs');
            p.classList.add('bg-white', 'text-slate-700');
          }
        });
        applyJobsFilters();
      });
    }

    // Ler parâmetros da URL (?q=..., ?tipo=..., ?modalidade=...)
    try {
      const urlParams = new URLSearchParams(window.location.search);
      const qParam = urlParams.get('q') || urlParams.get('search') || urlParams.get('busca');
      const typeParam = urlParams.get('tipo') || urlParams.get('type');
      const modParam = urlParams.get('modalidade') || urlParams.get('modality');

      if (qParam && searchInput) {
        currentJobSearchFilter = qParam.trim();
        searchInput.value = qParam.trim();
        updateSearchClearBtn();
      }

      if (typeParam && ['estagio', 'jovem_aprendiz', 'junior', 'trainee', 'outro', 'pcd'].includes(typeParam)) {
        currentJobTypeFilter = typeParam;
        document.querySelectorAll('.job-type-pill').forEach(pill => {
          if (pill.dataset.type === typeParam) {
            pill.classList.add('bg-[#002776]', 'text-white', 'shadow-2xs');
            pill.classList.remove('bg-white', 'text-slate-700');
          } else {
            pill.classList.remove('bg-[#002776]', 'text-white', 'shadow-2xs');
            pill.classList.add('bg-white', 'text-slate-700');
          }
        });
      }

      if (modParam && ['remoto', 'hibrido', 'presencial'].includes(modParam)) {
        currentJobModalityFilter = modParam;
        if (modSelect) modSelect.value = modParam;
      }
    } catch (e) {}

    // Carregar vagas da API
    try {
      const res = await fetch('api/jobs.php?action=list&limit=100');
      if (res.ok) {
        const data = await res.json();
        if (data && data.success && Array.isArray(data.jobs)) {
          jobsData = data.jobs;
          applyJobsFilters();
          return;
        }
      }
    } catch (e) {
      console.warn('Erro ao carregar vagas da API:', e);
    }

    // Fallback de contingência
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

    function setupVagasNewsletter() {
    const form = document.getElementById('vagas-newsletter-form');
    if (!form) return;
    form.addEventListener('submit', async (e) => {
      e.preventDefault();
      const emailInput = document.getElementById('vagas-newsletter-email');
      const submitBtn = document.getElementById('vagas-newsletter-submit-btn');
      const feedback = document.getElementById('vagas-newsletter-feedback');
      const email = emailInput ? emailInput.value.trim() : '';
      if (!email) return;

      if (submitBtn) {
        submitBtn.disabled = true;
        submitBtn.innerHTML = '<i data-lucide="loader-2" class="w-4 h-4 animate-spin text-slate-950"></i><span>Inscrevendo...</span>';
        if (window.lucide) window.lucide.createIcons();
      }

      try {
        const res = await fetch('api/newsletter.php', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({ email: email, source: 'vagas' })
        });
        const data = await res.json();
        if (feedback) {
          feedback.classList.remove('hidden');
          if (res.ok && data.success) {
            if (typeof window.vptTrackEvent === 'function') {
              window.vptTrackEvent('newsletter_signup', { source: 'vagas' });
            }
            feedback.className = 'mt-3 text-xs font-bold p-2.5 rounded-xl bg-emerald-500/20 text-emerald-200 border border-emerald-400/40 animate-fade-in';
            feedback.textContent = data.message || 'Inscrição realizada com sucesso! Fique atento às novas vagas.';
            form.reset();
          } else {
            feedback.className = 'mt-3 text-xs font-bold p-2.5 rounded-xl bg-rose-500/20 text-rose-200 border border-rose-400/40 animate-fade-in';
            feedback.textContent = data.error || 'Ocorreu um erro ao registrar seu e-mail.';
          }
        }
      } catch (err) {
        if (feedback) {
          feedback.classList.remove('hidden');
          feedback.className = 'mt-3 text-xs font-bold p-2.5 rounded-xl bg-rose-500/20 text-rose-200 border border-rose-400/40 animate-fade-in';
          feedback.textContent = 'Erro de conexão com o servidor.';
        }
      } finally {
        if (submitBtn) {
          submitBtn.disabled = false;
          submitBtn.innerHTML = '<i data-lucide="send" class="w-4 h-4 text-slate-950"></i><span>Receber Vagas por E-mail</span>';
          if (window.lucide) window.lucide.createIcons();
        }
      }
    });
  }

  function setupScrollToTop() {
    const btn = document.getElementById('btn-scroll-top');
    if (!btn) return;

    window.addEventListener('scroll', () => {
      if (window.scrollY > 350) {
        btn.classList.remove('opacity-0', 'pointer-events-none', 'translate-y-3');
        btn.classList.add('opacity-100', 'translate-y-0');
      } else {
        btn.classList.add('opacity-0', 'pointer-events-none', 'translate-y-3');
        btn.classList.remove('opacity-100', 'translate-y-0');
      }
    }, { passive: true });

    btn.addEventListener('click', () => {
      window.scrollTo({ top: 0, behavior: 'smooth' });
    });
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', () => {
      init();
      setupVagasNewsletter();
      setupScrollToTop();
    });
  } else {
    init();
    setupVagasNewsletter();
    setupScrollToTop();
  }
})();
