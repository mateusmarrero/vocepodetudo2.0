import type { Hono } from 'hono';
import type { Env } from '../types';
import { nowBrasiliaSql } from '../lib/helpers';
import { checkRateLimit, getClientIp } from '../lib/rate-limit';

const CATEGORY_ALIASES: Record<string, string> = {
  administracao: 'gestao',
  administração: 'gestao',
  ti: 'tecnologia',
  profissionalização: 'profissionalizacao',
  educação: 'educacao',
  saúde: 'saude',
  finanças: 'financas',
  gestão: 'gestao',
  agronegócio: 'agro',
  negócios: 'negocios',
};

const CATEGORY_NAMES: Record<string, string> = {
  tecnologia: 'Tecnologia',
  ia: 'Inteligência Artificial',
  nuvem: 'Computação em Nuvem',
  profissionalizacao: 'Profissionalização',
  gestao: 'Gestão',
  negocios: 'Negócios',
  empreendedorismo: 'Empreendedorismo',
  financas: 'Finanças',
  produtividade: 'Produtividade',
  saude: 'Saúde',
  educacao: 'Educação',
  acessibilidade: 'Acessibilidade',
  artes: 'Artes & Design',
  idiomas: 'Idiomas',
  concursos: 'Concursos & Setor Público',
  agro: 'Agronegócio',
  outros: 'Geral',
};

function normalizeCategory(cat?: string | null): string {
  const key = (cat || '').trim().toLowerCase();
  return CATEGORY_ALIASES[key] || key || 'tecnologia';
}

function parseTags(raw?: string | null): string[] {
  if (!raw) return [];
  try {
    const parsed = JSON.parse(raw);
    if (Array.isArray(parsed)) return parsed.map(String);
  } catch {
    // fallback CSV
  }
  return raw
    .split(',')
    .map((s) => s.trim())
    .filter(Boolean);
}

export function registerPublicApiRoutes(app: Hono<{ Bindings: Env }>) {
  // =========================================================================
  // 1. CURSOS: /api/courses.php
  // =========================================================================
  app.get('/api/courses.php', async (c) => {
    const action = c.req.query('action') || 'list';

    if (action === 'get') {
      const id = (c.req.query('id') || '').trim();
      if (!id) return c.json({ success: false, error: 'ID não informado' }, 400);
      const row = await c.env.DB.prepare(
        `SELECT * FROM courses WHERE id = ? AND is_active = 1 LIMIT 1`
      )
        .bind(id)
        .first<Record<string, unknown>>();
      if (!row) return c.json({ success: false, error: 'Curso não encontrado' }, 404);
      return c.json({ success: true, course: mapCourseRow(row) });
    }

    const pageParam = c.req.query('page');
    const limitParam = c.req.query('limit');

    const res = await c.env.DB.prepare(
      `SELECT id, title, provider, provider_tag, provider_color, category, description, url,
              workload_hours, has_free_certificate, certificate_note, level, tags,
              featured, rating, reviews_count, is_active, created_at
       FROM courses
       WHERE is_active = 1
       ORDER BY featured DESC, rating DESC, id DESC`
    ).all<Record<string, unknown>>();

    const courses = (res.results ?? []).map(mapCourseRow);
    const total = courses.length;

    if (pageParam && limitParam) {
      const page = Math.max(1, Number(pageParam) || 1);
      const limit = Math.max(1, Math.min(100, Number(limitParam) || 12));
      const offset = (page - 1) * limit;
      const paged = courses.slice(offset, offset + limit);
      return c.json({
        success: true,
        count: paged.length,
        total,
        page,
        limit,
        hasMore: offset + limit < total,
        courses: paged,
      });
    }

    return c.json({
      success: true,
      count: total,
      total,
      courses,
    });
  });

  // =========================================================================
  // 2. BLOG: /api/blog.php
  // =========================================================================
  app.get('/api/blog.php', async (c) => {
    const action = c.req.query('action') || 'list';
    const nowBrt = nowBrasiliaSql();

    if (action === 'get') {
      const id = Number(c.req.query('id') || 0);
      const slug = (c.req.query('slug') || '').trim();
      if (id <= 0 && !slug) {
        return c.json({ error: true, message: 'Identificador ou slug não informado.' }, 400);
      }

      const post =
        id > 0
          ? await c.env.DB.prepare(`SELECT * FROM blog_posts WHERE id = ? LIMIT 1`)
              .bind(id)
              .first<Record<string, unknown>>()
          : await c.env.DB.prepare(`SELECT * FROM blog_posts WHERE slug = ? LIMIT 1`)
              .bind(slug)
              .first<Record<string, unknown>>();

      if (!post || Number(post.is_published) !== 1 || String(post.created_at || '') > nowBrt) {
        return c.json({ error: true, message: 'Artigo não encontrado.' }, 404);
      }

      // Incremento leve de visualizações ignorando bots conhecidos
      const ua = (c.req.header('User-Agent') || '').toLowerCase();
      const isBot =
        !ua || /(bot|crawl|spider|slurp|google|bing|curl|wget|python|headless|lighthouse)/i.test(ua);
      if (!isBot) {
        c.executionCtx.waitUntil(
          c.env.DB.prepare(`UPDATE blog_posts SET views_count = views_count + 1 WHERE id = ?`)
            .bind(post.id)
            .run()
        );
      }

      return c.json({ success: true, post });
    }

    // Listagem pública paginada
    const page = Math.max(1, Number(c.req.query('page') || 1));
    const limit = Math.max(1, Math.min(100, Number(c.req.query('limit') || 24)));
    const offset = (page - 1) * limit;
    const category = (c.req.query('category') || c.req.query('categoria') || '').trim();
    const search = (c.req.query('search') || c.req.query('q') || '').trim();
    const onlyPcd = c.req.query('pcd') === '1' || c.req.query('show_in_pcd') === '1';

    let where = `WHERE is_published = 1 AND created_at <= ?`;
    const params: unknown[] = [nowBrt];

    if (onlyPcd) {
      where += ` AND show_in_pcd = 1`;
    }
    if (category && category !== 'todos' && category !== 'all') {
      where += ` AND category = ?`;
      params.push(category);
    }
    if (search) {
      where += ` AND (title LIKE ? OR excerpt LIKE ? OR tags LIKE ?)`;
      const like = `%${search}%`;
      params.push(like, like, like);
    }

    const countRow = await c.env.DB.prepare(`SELECT COUNT(*) AS total FROM blog_posts ${where}`)
      .bind(...params)
      .first<{ total: number }>();

    const rowsRes = await c.env.DB.prepare(
      `SELECT id, slug, title, category, excerpt, author, read_time_minutes, cover_image,
              tags, views_count, is_published, show_in_pcd, created_at, updated_at
       FROM blog_posts ${where}
       ORDER BY created_at DESC, id DESC
       LIMIT ? OFFSET ?`
    )
      .bind(...params, limit, offset)
      .all<Record<string, unknown>>();

    return c.json({
      success: true,
      total: countRow?.total ?? 0,
      page,
      limit,
      posts: rowsRes.results ?? [],
    });
  });

  app.post('/api/blog.php', async (c) => {
    const action = c.req.query('action') || '';
    if (action === 'view') {
      const body = await c.req.json<{ id?: number }>().catch(() => ({ id: 0 }));
      const id = Number(body.id || c.req.query('id') || 0);
      if (id > 0) {
        await c.env.DB.prepare(
          `UPDATE blog_posts SET views_count = views_count + 1 WHERE id = ? AND is_published = 1 AND created_at <= ?`
        )
          .bind(id, nowBrasiliaSql())
          .run();
      }
      return c.json({ success: true });
    }
    return c.json({ error: true, message: 'Ação administrativa requer autenticação (Fase 4).' }, 401);
  });

  // =========================================================================
  // 3. VAGAS: /api/jobs.php
  // =========================================================================
  app.get('/api/jobs.php', async (c) => {
    const action = c.req.query('action') || 'list';

    if (action === 'click') {
      const id = Number(c.req.query('id') || 0);
      if (id > 0) {
        const rl = await checkRateLimit(c.env, `job_click_${id}`, getClientIp(c), 20, 300);
        if (rl.allowed) {
          await c.env.DB.prepare(`UPDATE job_vacancies SET clicks_count = clicks_count + 1 WHERE id = ?`)
            .bind(id)
            .run();
        }
      }
      return c.json({ success: true, id });
    }

    if (action === 'get') {
      const id = Number(c.req.query('id') || 0);
      if (id <= 0) return c.json({ success: false, error: 'Vaga não encontrada.' }, 404);
      const job = await c.env.DB.prepare(`SELECT * FROM job_vacancies WHERE id = ? LIMIT 1`)
        .bind(id)
        .first<Record<string, unknown>>();
      if (!job) return c.json({ success: false, error: 'Vaga não encontrada.' }, 404);
      c.executionCtx.waitUntil(
        c.env.DB.prepare(`UPDATE job_vacancies SET views_count = views_count + 1 WHERE id = ?`)
          .bind(id)
          .run()
      );
      return c.json({ success: true, job });
    }

    // Listagem com filtros
    const search = (c.req.query('search') || '').trim();
    const type = (c.req.query('type') || 'all').trim();
    const modality = (c.req.query('modality') || 'all').trim();
    const area = (c.req.query('area') || 'all').trim();
    const stateFilter = (c.req.query('state') || 'all').trim();
    const page = Math.max(1, Number(c.req.query('page') || 1));
    const limit = Math.min(150, Math.max(6, Number(c.req.query('limit') || 12)));
    const offset = (page - 1) * limit;

    const where: string[] = ['is_active = 1'];
    const params: unknown[] = [];

    if (type && type !== 'all') {
      where.push('type = ?');
      params.push(type);
    }
    if (modality && modality !== 'all') {
      where.push('modality = ?');
      params.push(modality);
    }
    if (area && area !== 'all') {
      where.push('area = ?');
      params.push(area);
    }
    if (stateFilter && stateFilter !== 'all') {
      where.push(`(state = ? OR state = 'BR')`);
      params.push(stateFilter);
    }
    if (search) {
      where.push(`(title LIKE ? OR company LIKE ? OR description LIKE ? OR requirements LIKE ?)`);
      const like = `%${search}%`;
      params.push(like, like, like, like);
    }

    const whereSql = `WHERE ${where.join(' AND ')}`;
    const countRow = await c.env.DB.prepare(`SELECT COUNT(*) AS total FROM job_vacancies ${whereSql}`)
      .bind(...params)
      .first<{ total: number }>();

    const rowsRes = await c.env.DB.prepare(
      `SELECT * FROM job_vacancies ${whereSql} ORDER BY id DESC LIMIT ? OFFSET ?`
    )
      .bind(...params, limit, offset)
      .all<Record<string, unknown>>();

    return c.json({
      success: true,
      total: countRow?.total ?? 0,
      page,
      limit,
      jobs: rowsRes.results ?? [],
    });
  });

  // =========================================================================
  // 4. ANALYTICS: /api/analytics.php (com geolocalização nativa Cloudflare!)
  // =========================================================================
  app.all('/api/analytics.php', async (c) => {
    const method = c.req.method;
    const action = c.req.query('action') || (method === 'POST' ? 'track' : 'stats');

    if (method === 'POST' || action === 'track') {
      const body = await c.req.json<Record<string, string>>().catch(() => ({} as Record<string, string>));
      const eventType = (body.event_type || body.type || c.req.query('type') || 'pageview_home').slice(0, 50);
      const cf = (c.req.raw as Request & { cf?: Record<string, string> }).cf;
      const city = body.city || cf?.city || null;
      const region = body.region || cf?.regionCode || null;
      const country = body.country || cf?.country || 'BR';

      await c.env.DB.prepare(
        `INSERT INTO analytics_events (event_type, course_id, course_title, course_provider, city, region, country, created_at)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?)`
      )
        .bind(
          eventType,
          body.course_id || null,
          body.course_title || null,
          body.course_provider || null,
          city,
          region,
          country,
          nowBrasiliaSql()
        )
        .run();

      return c.json({ success: true });
    }

    const [totals, topCourses] = await Promise.all([
      c.env.DB.prepare(
        `SELECT
           COUNT(*) as total_visits,
           SUM(CASE WHEN event_type = 'pageview_home' THEN 1 ELSE 0 END) as home_views,
           SUM(CASE WHEN event_type = 'pageview_tracks' THEN 1 ELSE 0 END) as tracks_views,
           SUM(CASE WHEN event_type = 'course_click' THEN 1 ELSE 0 END) as course_clicks
         FROM analytics_events`
      ).first<Record<string, number>>(),
      c.env.DB.prepare(
        `SELECT course_id, course_title, course_provider, COUNT(*) as clicks
         FROM analytics_events
         WHERE event_type = 'course_click' AND course_id IS NOT NULL
         GROUP BY course_id
         ORDER BY clicks DESC
         LIMIT 10`
      ).all<Record<string, unknown>>(),
    ]);

    return c.json({
      success: true,
      summary: {
        total_visits: totals?.total_visits ?? 0,
        home_views: totals?.home_views ?? 0,
        tracks_views: totals?.tracks_views ?? 0,
        course_clicks: totals?.course_clicks ?? 0,
      },
      top_courses: topCourses.results ?? [],
    });
  });

  // =========================================================================
  // 5. NEWSLETTER: /api/newsletter.php
  // =========================================================================
  app.post('/api/newsletter.php', async (c) => {
    const ip = getClientIp(c);
    const rl = await checkRateLimit(c.env, 'newsletter', ip, 10, 600);
    if (!rl.allowed) {
      return c.json({ success: false, error: 'Muitas tentativas. Tente novamente em instantes.' }, 429);
    }

    const body = await c.req.json<Record<string, string>>().catch(() => ({} as Record<string, string>));
    const email = (body.email || '').trim().toLowerCase();
    const name = (body.name || '').trim().slice(0, 150) || null;
    const sourcePage = (body.source_page || 'home').trim().slice(0, 100);

    if (!email || !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
      return c.json({ success: false, error: 'Informe um e-mail válido.' }, 400);
    }

    const now = nowBrasiliaSql();
    await c.env.DB.prepare(
      `INSERT INTO newsletter_subscribers (email, name, source_page, ip_address, is_active, consent_version, consent_timestamp, created_at)
       VALUES (?, ?, ?, ?, 1, 'lgpd-v1', ?, ?)
       ON CONFLICT(email) DO UPDATE SET is_active = 1, name = COALESCE(excluded.name, name)`
    )
      .bind(email, name, sourcePage, ip, now, now)
      .run();

    return c.json({ success: true, message: 'Inscrição confirmada com sucesso!' });
  });

  // =========================================================================
  // 6. CONTATO: /api/contact.php
  // =========================================================================
  app.post('/api/contact.php', async (c) => {
    const ip = getClientIp(c);
    const rl = await checkRateLimit(c.env, 'contact', ip, 5, 600);
    if (!rl.allowed) {
      return c.json({ success: false, error: 'Aguarde alguns minutos antes de enviar outra mensagem.' }, 429);
    }

    const body = await c.req.json<Record<string, string>>().catch(() => ({} as Record<string, string>));
    const name = (body.name || body.nome || '').trim();
    const email = (body.email || '').trim();
    const message = (body.message || body.mensagem || '').trim();

    if (!name || !email || !message) {
      return c.json({ success: false, error: 'Preencha nome, e-mail e mensagem.' }, 400);
    }

    if (c.env.CACHE_KV) {
      const id = `contact:${Date.now()}:${crypto.randomUUID().slice(0, 8)}`;
      await c.env.CACHE_KV.put(
        id,
        JSON.stringify({ name, email, subject: body.subject || body.assunto || '', message, ip, created_at: nowBrasiliaSql() }),
        { expirationTtl: 60 * 60 * 24 * 90 }
      );
    }

    return c.json({ success: true, message: 'Mensagem recebida com sucesso!' });
  });

  // =========================================================================
  // 7. AVALIAÇÕES DE CURSOS: /api/ratings.php
  // =========================================================================
  app.get('/api/ratings.php', async (c) => {
    const courseId = (c.req.query('course_id') || '').trim();
    if (!courseId) return c.json({ success: true, ratings: [] });

    const res = await c.env.DB.prepare(
      `SELECT id, course_id, rating, comment, student_name, created_at
       FROM course_ratings
       WHERE course_id = ? AND status = 'aprovado'
       ORDER BY created_at DESC LIMIT 50`
    )
      .bind(courseId)
      .all<Record<string, unknown>>();

    return c.json({ success: true, ratings: res.results ?? [] });
  });

  app.post('/api/ratings.php', async (c) => {
    const ip = getClientIp(c);
    const rl = await checkRateLimit(c.env, 'rating', ip, 10, 600);
    if (!rl.allowed) {
      return c.json({ success: false, error: 'Muitas avaliações enviadas. Tente mais tarde.' }, 429);
    }

    const body = await c.req.json<Record<string, unknown>>().catch(() => ({} as Record<string, unknown>));
    const courseId = String(body.course_id || '').trim();
    const rating = Number(body.rating || 0);
    const comment = String(body.comment || '').trim().slice(0, 255) || null;
    const studentName = String(body.student_name || 'Estudante').trim().slice(0, 100);

    if (!courseId || !Number.isInteger(rating) || rating < 1 || rating > 5) {
      return c.json({ success: false, error: 'Curso e nota entre 1 e 5 são obrigatórios.' }, 400);
    }

    await c.env.DB.prepare(
      `INSERT INTO course_ratings (course_id, rating, comment, student_name, status, ip_address, created_at)
       VALUES (?, ?, ?, ?, 'aprovado', ?, ?)`
    )
      .bind(courseId, rating, comment, studentName, ip, nowBrasiliaSql())
      .run();

    return c.json({ success: true, message: 'Avaliação registrada!' });
  });

  // =========================================================================
  // 8. CURRÍCULOS GERADOS: /api/resumes.php
  // =========================================================================
  app.post('/api/resumes.php', async (c) => {
    const ip = getClientIp(c);
    const rl = await checkRateLimit(c.env, 'resumes', ip, 20, 600);
    if (!rl.allowed) {
      return c.json({ success: false, error: 'Limite de gerações excedido temporariamente.' }, 429);
    }

    const body = await c.req.json<Record<string, unknown>>().catch(() => ({} as Record<string, unknown>));
    const candidateName = String(body.candidate_name || body.name || 'Candidato').trim().slice(0, 150);
    const resumeData = typeof body.resume_data === 'string' ? body.resume_data : JSON.stringify(body);
    const now = nowBrasiliaSql();

    const result = await c.env.DB.prepare(
      `INSERT INTO generated_resumes
        (student_id, candidate_name, candidate_email, candidate_phone, candidate_city, candidate_state,
         target_role, template_id, has_photo, resume_data, downloads_count, ip_address, created_at, updated_at)
       VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1, ?, ?, ?)`
    )
      .bind(
        body.student_id ? Number(body.student_id) : null,
        candidateName,
        body.candidate_email ? String(body.candidate_email).slice(0, 150) : null,
        body.candidate_phone ? String(body.candidate_phone).slice(0, 50) : null,
        body.candidate_city ? String(body.candidate_city).slice(0, 100) : null,
        body.candidate_state ? String(body.candidate_state).slice(0, 20) : null,
        body.target_role ? String(body.target_role).slice(0, 150) : null,
        String(body.template_id || 'moderno').slice(0, 50),
        body.has_photo ? 1 : 0,
        resumeData,
        ip,
        now,
        now
      )
      .run();

    return c.json({ success: true, id: result.meta.last_row_id });
  });

  // =========================================================================
  // 9. BANNERS, AVISOS & NOTÍCIAS: /api/banners.php, /api/announcement.php, /api/news.php
  // =========================================================================
  app.get('/api/banners.php', async (c) => {
    const position = (c.req.query('position') || '').trim();
    const res = position
      ? await c.env.DB.prepare(
          `SELECT * FROM partner_banners WHERE status = 'active' AND position = ? ORDER BY id DESC`
        )
          .bind(position)
          .all<Record<string, unknown>>()
      : await c.env.DB.prepare(`SELECT * FROM partner_banners WHERE status = 'active' ORDER BY id DESC`).all<
          Record<string, unknown>
        >();

    return c.json({ success: true, banners: res.results ?? [] });
  });

  app.get('/api/announcement.php', async (c) => {
    const raw = c.env.CACHE_KV ? await c.env.CACHE_KV.get('site:announcement') : null;
    const data = raw ? JSON.parse(raw) : { active: false, message: '' };
    return c.json({ success: true, announcement: data });
  });

  app.get('/api/news.php', async (c) => {
    const raw = c.env.CACHE_KV ? await c.env.CACHE_KV.get('site:news') : null;
    const items = raw ? JSON.parse(raw) : [];
    return c.json({ success: true, news: items });
  });
}

function mapCourseRow(c: Record<string, unknown>) {
  const normCat = normalizeCategory(String(c.category || 'tecnologia'));
  const hasFree = Boolean(Number(c.has_free_certificate ?? 1));
  return {
    id: String(c.id),
    title: String(c.title || ''),
    provider: String(c.provider || ''),
    providerTag: String(c.provider_tag || String(c.provider || '').slice(0, 15)),
    providerColor: String(c.provider_color || 'bg-slate-100 text-slate-800 border-slate-300 font-bold'),
    category: normCat,
    categoryName: CATEGORY_NAMES[normCat] || normCat,
    description: String(c.description || ''),
    url: String(c.url || ''),
    workloadHours: Number(c.workload_hours || 10),
    hasFreeCertificate: hasFree,
    certificateStatus: hasFree ? 'free' : 'none',
    certificateNote: String(
      c.certificate_note || (hasFree ? 'Certificado 100% Gratuito' : 'Modo Ouvinte Gratuito')
    ),
    level: String(c.level || 'Iniciante'),
    tags: parseTags(c.tags as string | null),
    featured: Boolean(Number(c.featured || 0)),
    rating: Number(c.rating || 5.0),
    reviewsCount: Number(c.reviews_count || 100),
    isActive: Boolean(Number(c.is_active ?? 1)),
    createdAt: c.created_at || null,
  };
}
