import type { Hono } from 'hono';
import type { Env } from '../types';
import { escapeHtml, getBaseUrl, nowBrasiliaSql, toDateOnly } from '../lib/helpers';
import { renderPublicPage } from '../lib/layout';

const CATEGORY_LABELS: Record<string, string> = {
  primeiro_emprego: 'Primeiro Emprego',
  curriculo_linkedin: 'Currículo & LinkedIn',
  entrevistas: 'Entrevistas de Emprego',
  tecnologia: 'Carreira em TI',
  carreira: 'Desenvolvimento Profissional',
  estudos: 'Estudos & Certificações',
  estudos_e_ferramentas: 'Estudos & Ferramentas',
  direitos: 'Direitos Trabalhistas',
  cidadania_digital: 'Cidadania Digital',
  produtividade: 'Produtividade',
  acessibilidade: 'Acessibilidade & Inclusão',
  empreendedorismo: 'Empreendedorismo',
  academico: 'Vida Acadêmica & Lattes',
  dicas: 'Dicas Práticas',
};

function formatDateBr(sqlDate?: string | null): string {
  const iso = toDateOnly(sqlDate);
  const [y, m, d] = iso.split('-');
  return y && m && d ? `${d}/${m}/${y}` : iso;
}

export function registerSsrRoutes(app: Hono<{ Bindings: Env }>) {
  // 1. Listagem oficial do Blog (SSR)
  app.get('/blog', async (c) => {
    const baseUrl = getBaseUrl(c);
    const nowBrt = nowBrasiliaSql();
    const category = (c.req.query('categoria') || '').trim();
    const q = (c.req.query('q') || '').trim();

    let sql = `SELECT id, slug, title, category, excerpt, author, read_time_minutes, cover_image, views_count, created_at
               FROM blog_posts
               WHERE is_published = 1 AND created_at <= ?`;
    const params: unknown[] = [nowBrt];

    if (category && category !== 'todos') {
      sql += ` AND category = ?`;
      params.push(category);
    }
    if (q) {
      sql += ` AND (title LIKE ? OR excerpt LIKE ? OR tags LIKE ?)`;
      const like = `%${q}%`;
      params.push(like, like, like);
    }
    sql += ` ORDER BY created_at DESC, id DESC LIMIT 60`;

    const res = await c.env.DB.prepare(sql)
      .bind(...params)
      .all<{
        id: number;
        slug: string;
        title: string;
        category: string;
        excerpt: string;
        author: string;
        read_time_minutes: number;
        cover_image: string | null;
        views_count: number;
        created_at: string;
      }>();

    const posts = res.results ?? [];

    const cardsHtml = posts.length
      ? posts
          .map((p) => {
            const catLabel = CATEGORY_LABELS[p.category] || p.category;
            const imgHtml = p.cover_image
              ? `<img src="${escapeHtml(p.cover_image)}" alt="${escapeHtml(p.title)}" loading="lazy" class="w-full h-44 object-cover">`
              : `<div class="w-full h-44 bg-gradient-to-br from-[#002776] to-[#009639] flex items-center justify-center text-white font-bold text-sm px-4 text-center">${escapeHtml(catLabel)}</div>`;
            return `<article class="bg-white rounded-2xl border border-slate-200 overflow-hidden shadow-xs hover:shadow-md transition-shadow flex flex-col">
              <a href="/artigo/${encodeURIComponent(p.slug)}" class="block">${imgHtml}</a>
              <div class="p-5 flex-1 flex flex-col">
                <div class="flex items-center justify-between gap-2 text-xs text-slate-500 mb-2">
                  <span class="font-bold text-[#008031] uppercase tracking-wide">${escapeHtml(catLabel)}</span>
                  <span>${formatDateBr(p.created_at)} &bull; ${p.read_time_minutes || 5} min</span>
                </div>
                <h2 class="text-lg font-bold text-slate-900 mb-2 leading-snug">
                  <a href="/artigo/${encodeURIComponent(p.slug)}" class="hover:text-[#002776]">${escapeHtml(p.title)}</a>
                </h2>
                <p class="text-sm text-slate-600 line-clamp-3 mb-4 flex-1">${escapeHtml(p.excerpt)}</p>
                <a href="/artigo/${encodeURIComponent(p.slug)}" class="text-sm font-bold text-[#002776] hover:underline">Ler artigo completo &rarr;</a>
              </div>
            </article>`;
          })
          .join('\n')
      : `<div class="col-span-full bg-white rounded-2xl border border-slate-200 p-8 text-center text-slate-600">Nenhum artigo encontrado para este filtro.</div>`;

    const bodyHtml = `
      <section class="mb-8">
        <h1 class="text-3xl sm:text-4xl font-extrabold text-[#002776] tracking-tight mb-2">Blog Você Pode Tudo</h1>
        <p class="text-slate-600 text-base">Guias práticos sobre currículo, entrevistas, primeiro emprego, tecnologia e cursos gratuitos com certificado.</p>
        <form method="GET" action="/blog" class="mt-5 flex flex-col sm:flex-row gap-3">
          <input type="search" name="q" value="${escapeHtml(q)}" placeholder="Buscar artigos..." class="flex-1 rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm">
          <button type="submit" class="rounded-xl bg-[#002776] text-white font-bold px-5 py-2.5 text-sm hover:bg-blue-900 cursor-pointer">Buscar</button>
        </form>
      </section>
      <section class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
        ${cardsHtml}
      </section>
    `;

    return c.html(
      renderPublicPage(
        {
          title: 'Blog Você Pode Tudo — Carreira, Currículo e Empregabilidade',
          description:
            'Artigos práticos sobre primeiro emprego, currículo ATS, entrevistas, direitos trabalhistas e cursos gratuitos com certificado.',
          canonicalUrl: `${baseUrl}/blog`,
          activeNav: 'blog',
        },
        bodyHtml
      )
    );
  });

  // 2. Artigo Individual (SSR + Redirect 301 via blog_slug_history + Proteção de Agendados)
  app.get('/artigo/:slug', async (c) => {
    const slug = c.req.param('slug').trim();
    const baseUrl = getBaseUrl(c);
    const nowBrt = nowBrasiliaSql();

    const post = await c.env.DB.prepare(
      `SELECT * FROM blog_posts WHERE slug = ? LIMIT 1`
    )
      .bind(slug)
      .first<{
        id: number;
        slug: string;
        title: string;
        category: string;
        excerpt: string;
        content: string;
        author: string;
        read_time_minutes: number;
        cover_image: string | null;
        tags: string | null;
        views_count: number;
        is_published: number;
        created_at: string;
        updated_at: string | null;
      }>();

    if (!post) {
      // Checar histórico de slugs para redirect 301 permanente
      const hist = await c.env.DB.prepare(
        `SELECT bp.slug FROM blog_slug_history h
         INNER JOIN blog_posts bp ON bp.id = h.post_id
         WHERE h.old_slug = ? AND bp.is_published = 1 AND bp.created_at <= ?
         LIMIT 1`
      )
        .bind(slug, nowBrt)
        .first<{ slug: string }>();

      if (hist?.slug) {
        return c.redirect(`/artigo/${encodeURIComponent(hist.slug)}`, 301);
      }

      return c.html(
        renderPublicPage(
          {
            title: 'Artigo não encontrado — Você Pode Tudo',
            description: 'O artigo solicitado não foi encontrado.',
            canonicalUrl: `${baseUrl}/blog`,
            activeNav: 'blog',
          },
          `<div class="bg-white rounded-2xl border border-slate-200 p-8 text-center">
            <h1 class="text-2xl font-bold text-slate-900 mb-2">Artigo não encontrado</h1>
            <p class="text-slate-600 mb-6">Este conteúdo pode ter sido movido ou ainda não foi publicado.</p>
            <a href="/blog" class="inline-block rounded-xl bg-[#002776] text-white font-bold px-5 py-2.5 text-sm">Voltar para o Blog</a>
          </div>`
        ),
        404
      );
    }

    // Proteção estrita contra vazamento de rascunhos/agendados
    if (post.is_published !== 1 || post.created_at > nowBrt) {
      return c.html(
        renderPublicPage(
          {
            title: 'Artigo não encontrado — Você Pode Tudo',
            description: 'O artigo solicitado não foi encontrado.',
            canonicalUrl: `${baseUrl}/blog`,
            activeNav: 'blog',
          },
          `<div class="bg-white rounded-2xl border border-slate-200 p-8 text-center">
            <h1 class="text-2xl font-bold text-slate-900 mb-2">Artigo não encontrado</h1>
            <a href="/blog" class="inline-block mt-4 rounded-xl bg-[#002776] text-white font-bold px-5 py-2.5 text-sm">Voltar para o Blog</a>
          </div>`
        ),
        404
      );
    }

    const relatedRes = await c.env.DB.prepare(
      `SELECT slug, title, category, created_at FROM blog_posts
       WHERE is_published = 1 AND created_at <= ? AND id != ?
       ORDER BY CASE WHEN category = ? THEN 0 ELSE 1 END, created_at DESC
       LIMIT 3`
    )
      .bind(nowBrt, post.id, post.category)
      .all<{ slug: string; title: string; category: string; created_at: string }>();

    const catLabel = CATEGORY_LABELS[post.category] || post.category;
    const relatedHtml = (relatedRes.results ?? [])
      .map(
        (r) =>
          `<a href="/artigo/${encodeURIComponent(r.slug)}" class="block bg-white rounded-xl border border-slate-200 p-4 hover:border-[#009639] transition-colors">
            <span class="text-xs font-bold text-[#008031] uppercase">${escapeHtml(CATEGORY_LABELS[r.category] || r.category)}</span>
            <h3 class="text-sm font-bold text-slate-900 mt-1">${escapeHtml(r.title)}</h3>
          </a>`
      )
      .join('');

    const bodyHtml = `
      <nav class="text-xs text-slate-500 mb-4">
        <a href="/" class="hover:underline">Início</a> / <a href="/blog" class="hover:underline">Blog</a> / <span>${escapeHtml(catLabel)}</span>
      </nav>
      <article class="bg-white rounded-2xl border border-slate-200 p-6 sm:p-10 shadow-xs">
        <div class="flex flex-wrap items-center gap-3 text-xs text-slate-500 mb-3">
          <span class="px-2.5 py-1 rounded-full bg-emerald-50 text-[#008031] font-bold">${escapeHtml(catLabel)}</span>
          <span>Publicado em ${formatDateBr(post.created_at)}</span>
          <span>&bull; ${post.read_time_minutes || 5} min de leitura</span>
          <span>&bull; Por ${escapeHtml(post.author)}</span>
        </div>
        <h1 class="text-2xl sm:text-4xl font-extrabold text-slate-900 leading-tight mb-4">${escapeHtml(post.title)}</h1>
        <p class="text-base sm:text-lg text-slate-600 mb-6">${escapeHtml(post.excerpt)}</p>
        ${post.cover_image ? `<img src="${escapeHtml(post.cover_image)}" alt="${escapeHtml(post.title)}" class="w-full max-h-[420px] object-cover rounded-xl mb-8">` : ''}
        <div class="prose prose-slate max-w-none leading-relaxed text-slate-800 space-y-4">
          ${post.content}
        </div>
      </article>
      ${
        relatedHtml
          ? `<section class="mt-10"><h2 class="text-xl font-bold text-slate-900 mb-4">Leia também</h2><div class="grid grid-cols-1 sm:grid-cols-3 gap-4">${relatedHtml}</div></section>`
          : ''
      }
    `;

    return c.html(
      renderPublicPage(
        {
          title: `${post.title} — Blog Você Pode Tudo`,
          description: post.excerpt,
          canonicalUrl: `${baseUrl}/artigo/${encodeURIComponent(post.slug)}`,
          ogImage: post.cover_image || undefined,
          ogType: 'article',
          activeNav: 'blog',
          jsonLd: {
            '@context': 'https://schema.org',
            '@type': 'Article',
            headline: post.title,
            description: post.excerpt,
            datePublished: toDateOnly(post.created_at),
            dateModified: toDateOnly(post.updated_at || post.created_at),
            author: { '@type': 'Organization', name: post.author || 'Você Pode Tudo' },
            publisher: { '@type': 'Organization', name: 'Você Pode Tudo' },
            mainEntityOfPage: `${baseUrl}/artigo/${encodeURIComponent(post.slug)}`,
          },
        },
        bodyHtml
      )
    );
  });

  // 3. Página Individual de Curso (SSR + JSON-LD Course)
  app.get('/curso/:id', async (c) => {
    const id = c.req.param('id').trim();
    const baseUrl = getBaseUrl(c);

    const course = await c.env.DB.prepare(
      `SELECT * FROM courses WHERE id = ? AND is_active = 1 LIMIT 1`
    )
      .bind(id)
      .first<{
        id: string;
        title: string;
        provider: string;
        category: string;
        description: string | null;
        url: string;
        workload_hours: number;
        has_free_certificate: number;
        certificate_note: string | null;
        level: string | null;
        rating: number;
        reviews_count: number;
      }>();

    if (!course) {
      return c.html(
        renderPublicPage(
          {
            title: 'Curso não encontrado — Você Pode Tudo',
            description: 'O curso solicitado não foi encontrado no catálogo.',
            canonicalUrl: `${baseUrl}/`,
            activeNav: 'cursos',
          },
          `<div class="bg-white rounded-2xl border border-slate-200 p-8 text-center">
            <h1 class="text-2xl font-bold text-slate-900 mb-2">Curso não encontrado</h1>
            <a href="/" class="inline-block mt-4 rounded-xl bg-[#002776] text-white font-bold px-5 py-2.5 text-sm">Ver todos os cursos gratuitos</a>
          </div>`
        ),
        404
      );
    }

    const bodyHtml = `
      <nav class="text-xs text-slate-500 mb-4">
        <a href="/" class="hover:underline">Catálogo de Cursos</a> / <span>${escapeHtml(course.provider)}</span>
      </nav>
      <section class="bg-white rounded-2xl border border-slate-200 p-6 sm:p-10 shadow-xs">
        <div class="flex flex-wrap items-center gap-2 text-xs mb-3">
          <span class="px-3 py-1 rounded-full bg-blue-50 text-[#002776] font-bold">${escapeHtml(course.provider)}</span>
          <span class="px-3 py-1 rounded-full bg-emerald-50 text-[#008031] font-bold">${course.has_free_certificate ? 'Certificado Gratuito' : 'Acesso Gratuito'}</span>
          <span class="px-3 py-1 rounded-full bg-slate-100 text-slate-700 font-semibold">${course.workload_hours || 10}h &bull; ${escapeHtml(course.level || 'Iniciante')}</span>
        </div>
        <h1 class="text-2xl sm:text-4xl font-extrabold text-slate-900 mb-4">${escapeHtml(course.title)}</h1>
        <p class="text-base text-slate-700 leading-relaxed mb-6">${escapeHtml(course.description || '')}</p>
        <div class="flex flex-wrap items-center gap-4 text-sm text-slate-600 mb-8">
          <span><strong>Avaliação:</strong> ${Number(course.rating || 5).toFixed(1)} / 5.0 (${course.reviews_count || 100} avaliações)</span>
          ${course.certificate_note ? `<span>&bull; ${escapeHtml(course.certificate_note)}</span>` : ''}
        </div>
        <div class="flex flex-wrap gap-3">
          <a href="${escapeHtml(course.url)}" target="_blank" rel="noopener noreferrer" class="inline-flex items-center justify-center rounded-xl bg-[#009639] hover:bg-emerald-700 text-white font-bold px-6 py-3 text-sm transition-colors">
            Acessar Curso Gratuito Oficial &rarr;
          </a>
          <a href="/" class="inline-flex items-center justify-center rounded-xl border border-slate-300 bg-white hover:bg-slate-50 text-slate-800 font-bold px-5 py-3 text-sm">
            Explorar mais cursos
          </a>
        </div>
      </section>
    `;

    return c.html(
      renderPublicPage(
        {
          title: `${course.title} (${course.provider}) — Curso Gratuito | Você Pode Tudo`,
          description: course.description || `Curso gratuito de ${course.title} pela instituição ${course.provider}.`,
          canonicalUrl: `${baseUrl}/curso/${encodeURIComponent(course.id)}`,
          activeNav: 'cursos',
          jsonLd: {
            '@context': 'https://schema.org',
            '@type': 'Course',
            name: course.title,
            description: course.description || course.title,
            provider: { '@type': 'Organization', name: course.provider },
            isAccessibleForFree: true,
          },
        },
        bodyHtml
      )
    );
  });

  // 4. Página Individual de Vaga (SSR + JSON-LD JobPosting)
  app.get('/vaga/:id', async (c) => {
    const id = Number(c.req.param('id'));
    const baseUrl = getBaseUrl(c);

    const job =
      Number.isInteger(id) && id > 0
        ? await c.env.DB.prepare(`SELECT * FROM job_vacancies WHERE id = ? AND is_active = 1 LIMIT 1`)
            .bind(id)
            .first<{
              id: number;
              title: string;
              company: string;
              type: string;
              modality: string;
              area: string;
              state: string;
              city: string | null;
              salary: string | null;
              description: string;
              requirements: string;
              benefits: string | null;
              apply_url: string;
              deadline: string | null;
              created_at: string;
            }>()
        : null;

    if (!job) {
      return c.html(
        renderPublicPage(
          {
            title: 'Vaga não encontrada — Você Pode Tudo',
            description: 'Esta oportunidade não está mais ativa.',
            canonicalUrl: `${baseUrl}/vagas`,
            activeNav: 'vagas',
          },
          `<div class="bg-white rounded-2xl border border-slate-200 p-8 text-center">
            <h1 class="text-2xl font-bold text-slate-900 mb-2">Vaga encerrada ou não encontrada</h1>
            <a href="/vagas" class="inline-block mt-4 rounded-xl bg-[#002776] text-white font-bold px-5 py-2.5 text-sm">Ver vagas abertas</a>
          </div>`
        ),
        404
      );
    }

    const location = job.city ? `${job.city} - ${job.state}` : job.state;
    const bodyHtml = `
      <nav class="text-xs text-slate-500 mb-4">
        <a href="/vagas" class="hover:underline">Mural de Vagas</a> / <span>${escapeHtml(job.company)}</span>
      </nav>
      <section class="bg-white rounded-2xl border border-slate-200 p-6 sm:p-10 shadow-xs">
        <div class="flex flex-wrap items-center gap-2 text-xs mb-3">
          <span class="px-3 py-1 rounded-full bg-blue-50 text-[#002776] font-bold uppercase">${escapeHtml(job.type.replace('_', ' '))}</span>
          <span class="px-3 py-1 rounded-full bg-emerald-50 text-[#008031] font-bold capitalize">${escapeHtml(job.modality)}</span>
          <span class="px-3 py-1 rounded-full bg-slate-100 text-slate-700 font-semibold">${escapeHtml(location)}</span>
          ${job.salary ? `<span class="px-3 py-1 rounded-full bg-amber-50 text-amber-900 font-bold">${escapeHtml(job.salary)}</span>` : ''}
        </div>
        <h1 class="text-2xl sm:text-4xl font-extrabold text-slate-900 mb-2">${escapeHtml(job.title)}</h1>
        <p class="text-base font-semibold text-slate-600 mb-6">${escapeHtml(job.company)}</p>

        <div class="space-y-5 text-slate-700 leading-relaxed mb-8">
          <div>
            <h2 class="text-lg font-bold text-slate-900 mb-1">Descrição da Vaga</h2>
            <p class="whitespace-pre-line">${escapeHtml(job.description)}</p>
          </div>
          <div>
            <h2 class="text-lg font-bold text-slate-900 mb-1">Requisitos</h2>
            <p class="whitespace-pre-line">${escapeHtml(job.requirements)}</p>
          </div>
          ${
            job.benefits
              ? `<div><h2 class="text-lg font-bold text-slate-900 mb-1">Benefícios</h2><p class="whitespace-pre-line">${escapeHtml(job.benefits)}</p></div>`
              : ''
          }
        </div>

        <div class="flex flex-wrap gap-3">
          <a href="${escapeHtml(job.apply_url)}" target="_blank" rel="noopener noreferrer" class="inline-flex items-center justify-center rounded-xl bg-[#009639] hover:bg-emerald-700 text-white font-bold px-6 py-3 text-sm transition-colors">
            Candidatar-se na Vaga Oficial &rarr;
          </a>
          <a href="/vagas" class="inline-flex items-center justify-center rounded-xl border border-slate-300 bg-white hover:bg-slate-50 text-slate-800 font-bold px-5 py-3 text-sm">
            Ver todas as vagas
          </a>
        </div>
      </section>
    `;

    return c.html(
      renderPublicPage(
        {
          title: `Vaga: ${job.title} na ${job.company} — Você Pode Tudo`,
          description: `${job.title} (${job.modality}) em ${location}. Confira requisitos e candidate-se gratuitamente.`,
          canonicalUrl: `${baseUrl}/vaga/${job.id}`,
          activeNav: 'vagas',
          jsonLd: {
            '@context': 'https://schema.org',
            '@type': 'JobPosting',
            title: job.title,
            description: job.description,
            datePosted: toDateOnly(job.created_at),
            hiringOrganization: { '@type': 'Organization', name: job.company },
            jobLocationType: job.modality === 'remoto' ? 'TELECOMMUTE' : undefined,
          },
        },
        bodyHtml
      )
    );
  });
}
