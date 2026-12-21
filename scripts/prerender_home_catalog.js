/**
 * Gera os primeiros 12 cursos pré-renderizados (SSG) diretamente dentro de #courses-grid em index.html.
 * Execução idempotente via marcadores <!-- SSR_CATALOG_START --> e <!-- SSR_CATALOG_END -->.
 */
'use strict';

const fs = require('fs');
const path = require('path');

const ROOT = path.resolve(__dirname, '..');
const INDEX_PATH = path.join(ROOT, 'index.html');
const coursesModule = require(path.join(ROOT, 'src', 'data', 'courses.js'));
const certModule = require(path.join(ROOT, 'src', 'course-cert.js'));

const courses = Array.isArray(coursesModule.courses) ? coursesModule.courses : [];
const { getCourseCertMeta, getCourseCertStatus, filterCourseTags } = certModule;

function escapeHTML(str) {
  return String(str == null ? '' : str)
    .replace(/&/g, '&amp;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;')
    .replace(/"/g, '&quot;')
    .replace(/'/g, '&#39;');
}

function sanitizeUrl(url) {
  const s = String(url || '').trim();
  if (/^https?:\/\//i.test(s) || s.startsWith('/')) return escapeHTML(s);
  return '#';
}

function formatCourseVerifiedDateBr(isoDate) {
  if (!isoDate) return '';
  const m = String(isoDate).match(/^(\d{4})-(\d{2})-(\d{2})/);
  if (!m) return '';
  return `${m[3]}/${m[2]}/${m[1]}`;
}

function sortRecommended(list) {
  const certRank = (c) => {
    const s = getCourseCertStatus(c);
    return s === 'free' ? 0 : (s === 'paid_optional' ? 1 : 2);
  };
  return list.slice().sort((a, b) => {
    if (a.featured && !b.featured) return -1;
    if (!a.featured && b.featured) return 1;
    const byCert = certRank(a) - certRank(b);
    if (byCert !== 0) return byCert;
    const byRating = (b.rating || 0) - (a.rating || 0);
    if (byRating !== 0) return byRating;
    const byTitle = (a.title || '').localeCompare(b.title || '', 'pt-BR', { sensitivity: 'base' });
    if (byTitle !== 0) return byTitle;
    return String(a.id).localeCompare(String(b.id));
  });
}

function buildSsrCardHtml(course, index) {
  const clampedStagger = Math.min(Math.max(0, index), 5);
  const safeTitle = escapeHTML(course.title);
  const safeDesc = escapeHTML(course.description);
  const safeProvider = escapeHTML(course.provider);
  const safeTag = escapeHTML(course.providerTag || course.provider);
  const safeUrl = sanitizeUrl(course.url);
  const coursePageUrl = `/curso/${encodeURIComponent(course.id)}`;
  const courseCoverImg = escapeHTML(
    course.imageUrl || 'https://images.unsplash.com/photo-1516321318423-f06f85e504b3?auto=format&fit=crop&w=600&q=80'
  );
  const certMeta = getCourseCertMeta(course);
  const certStatus = certMeta.status;
  const certBadge = `<span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-xs ${certMeta.badgeClasses}">
      <i data-lucide="${certMeta.badgeIcon}" class="w-3.5 h-3.5"></i>
      ${escapeHTML(certMeta.badgeLabel)}
    </span>`;

  const tagsHtml = filterCourseTags(course.tags).slice(0, 2).map((tag) => `
      <span class="inline-block px-2 py-0.5 rounded-md text-xs font-medium bg-slate-50 text-slate-600 border border-slate-200">
        #${escapeHTML(tag)}
      </span>
    `).join('');

  const deepLinkUrl = `https://vocepodetudo.com/?curso=${encodeURIComponent(course.id)}`;
  const shareMsg = `Olha esse ${certMeta.shareSentence} que encontrei no Você Pode Tudo: "${safeTitle}" (${safeProvider}) com ${course.workloadHours}h! Acesse: ${deepLinkUrl}`;
  const directWhatsappUrl = `https://api.whatsapp.com/send?text=${encodeURIComponent(shareMsg)}`;
  const categoryLabel = escapeHTML(
    course.categoryName || ((course.category || 'Curso Gratuito').charAt(0).toUpperCase() + (course.category || 'Curso Gratuito').slice(1))
  );
  const verifiedBr = formatCourseVerifiedDateBr(course.verifiedAt);
  const metaRight = verifiedBr
    ? `Verif.: ${verifiedBr}`
    : ((course.realReviewsCount && course.realReviewsCount > 0 && course.rating)
      ? `${Number(course.rating).toFixed(1)} (${course.realReviewsCount})`
      : 'Curadoria');
  const imgLoading = index < 2 ? 'eager' : 'lazy';
  const imgPriority = index < 2 ? ' fetchpriority="high"' : '';

  return `        <article
          data-ssr-card="true"
          class="course-card animate-fade-in-up flex flex-col justify-between bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl p-4 sm:p-5 hover:border-[#008031] transition-colors relative group cursor-pointer"
          style="--stagger-index: ${clampedStagger};"
          aria-label="${safeTitle}"
          data-course-id="${escapeHTML(course.id)}"
          tabindex="0"
          role="region"
        >
          <div>
            <a href="${coursePageUrl}" class="block relative w-full aspect-video rounded-lg overflow-hidden bg-slate-100 mb-4 border border-slate-200 cursor-pointer" title="Ver página e detalhes do curso ${safeTitle}">
              <img
                src="${courseCoverImg}"
                alt="${safeTitle}"
                loading="${imgLoading}"${imgPriority}
                decoding="async"
                width="600"
                height="338"
                class="w-full h-full object-cover"
              >
              <div class="absolute top-2 left-2 flex items-center gap-1.5 flex-wrap">
                <span class="inline-flex items-center px-2 py-0.5 rounded-md text-xs font-semibold border ${course.providerColor || 'bg-white/95 text-slate-800 border-slate-300'} shadow-xs">
                  ${safeTag}
                </span>
              </div>
              ${certStatus === 'paid_optional' ? '<div class="absolute top-2 right-2"><span class="inline-flex items-center px-2 py-0.5 rounded-md text-[11px] font-bold bg-amber-600 text-white shadow-xs">Certificado Pago</span></div>' : (certStatus === 'none' ? '<div class="absolute top-2 right-2"><span class="inline-flex items-center px-2 py-0.5 rounded-md text-[11px] font-bold bg-slate-800/90 text-white shadow-xs">Sem Certificado (Ouvinte)</span></div>' : '')}
              <div class="absolute bottom-2 right-2">
                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-xs font-semibold bg-slate-900/85 text-white tabular-nums">
                  <i data-lucide="clock" class="w-3.5 h-3.5 text-emerald-300"></i>
                  ${course.workloadHours}h
                </span>
              </div>
            </a>

            <div class="flex items-center justify-between gap-2 mb-2">
              <div class="flex items-center gap-2 min-w-0">
                <span class="text-xs font-medium text-slate-500 truncate">${categoryLabel}</span>
              </div>
            </div>

            <h3 class="text-base font-bold text-slate-900 leading-snug mb-2 group-hover:text-[#008031] transition-colors">
              <a href="${coursePageUrl}" class="hover:underline">${safeTitle}</a>
            </h3>

            <p class="text-xs font-semibold text-slate-500 mb-2 flex items-center gap-1.5">
              <i data-lucide="building-2" class="w-3.5 h-3.5 text-slate-400 flex-shrink-0"></i>
              <span class="truncate">${safeProvider}</span>
            </p>

            <p class="text-xs text-slate-600 mb-3.5 leading-relaxed line-clamp-3">${safeDesc}</p>
          </div>

          <div>
            <div class="flex flex-wrap items-center gap-2 mb-3 py-2 border-y border-slate-100 text-xs text-slate-700 font-semibold tabular-nums">
              <span class="inline-flex items-center gap-1"><i data-lucide="clock" class="w-3.5 h-3.5 text-[#009639]"></i>${course.workloadHours}h</span>
              <span class="text-slate-300">•</span>
              <span class="inline-flex items-center gap-1"><i data-lucide="bar-chart-2" class="w-3.5 h-3.5 text-[#002776]"></i>${escapeHTML(course.level || 'Iniciante')}</span>
              <span class="text-slate-300">•</span>
              <span class="inline-flex items-center gap-1 font-bold text-[#00702a]"><i data-lucide="${course.verifiedAt ? 'shield-check' : 'layers'}" class="w-3.5 h-3.5 text-[#009639]"></i>${escapeHTML(metaRight)}</span>
            </div>

            <div class="flex items-center justify-between gap-1.5 mb-3 flex-wrap">
              ${certBadge}
              <div class="flex items-center gap-1 overflow-hidden">${tagsHtml}</div>
            </div>

            <div class="flex items-center gap-2">
              <a
                href="${coursePageUrl}"
                class="course-page-link flex-1 inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-lg font-semibold text-xs bg-[#008031] hover:bg-[#006827] text-white transition-colors truncate group/btn"
                data-course-id="${escapeHTML(course.id)}"
                data-course-title="${safeTitle}"
                data-course-provider="${safeProvider}"
                data-course-category="${escapeHTML(course.category || 'Geral')}"
                aria-label="Ver informações completas e acessar curso ${safeTitle}"
              >
                <span>Ver Curso Completo</span>
                <i data-lucide="arrow-right" class="w-3.5 h-3.5 flex-shrink-0"></i>
              </a>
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
              <button
                type="button"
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
        </article>`;
}

function main() {
  if (!courses.length) {
    throw new Error('Nenhum curso encontrado em src/data/courses.js');
  }

  const sorted = sortRecommended(courses);
  const top36 = sorted.slice(0, 36);
  const ssrBlock = [
    '        <!-- SSR_CATALOG_START -->',
    ...top36.map((c, idx) => buildSsrCardHtml(c, idx)),
    '        <!-- SSR_CATALOG_END -->'
  ].join('\n');

  let html = fs.readFileSync(INDEX_PATH, 'utf8');

  // 1. Atualiza o texto inicial do contador de resultados e data do catálogo (fonte única de verdade)
  html = html.replace(
    /(<div id="results-count-text"[^>]*>)[\s\S]*?(<\/div>)/,
    `$1\n          Mostrando ${top36.length} de ${courses.length} cursos gratuitos disponíveis\n        $2`
  );
  const maxIso = courses.reduce((acc, c) => {
    const v = String(c.verifiedAt || '').trim();
    return /^\d{4}-\d{2}-\d{2}$/.test(v) && v > acc ? v : acc;
  }, '');
  const catalogDate = maxIso
    ? formatCourseVerifiedDateBr(maxIso)
    : ((coursesModule && coursesModule.catalogUpdatedAt) || '17/12/2026');
  html = html.replace(
    /(<span id="stat-catalog-updated"[^>]*>)[\s\S]*?(<\/span>)/,
    `$1Catálogo: ${escapeHTML(catalogDate)}$2`
  );

  // 2. Substitui conteúdo de #courses-grid (seja entre marcadores SSR ou skeletons iniciais)
  if (html.includes('<!-- SSR_CATALOG_START -->') && html.includes('<!-- SSR_CATALOG_END -->')) {
    html = html.replace(
      /        <!-- SSR_CATALOG_START -->[\s\S]*?        <!-- SSR_CATALOG_END -->/,
      ssrBlock
    );
  } else {
    html = html.replace(
      /(<div\s+id="courses-grid"[^>]*>)[\s\S]*?(\n\s*<\/div>\s*\n\s*<!-- Área de Carregamento Suave)/,
      `$1\n${ssrBlock}$2`
    );
  }

  fs.writeFileSync(INDEX_PATH, html, 'utf8');
  console.log(`[prerender:home] ${top36.length} cursos pré-renderizados em index.html (total catálogo: ${courses.length}).`);
}

main();
