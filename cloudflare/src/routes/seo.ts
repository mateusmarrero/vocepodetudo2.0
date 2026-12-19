import type { Hono } from 'hono';
import type { Env } from '../types';
import { escapeXml, formatRssDate, getBaseUrl, nowBrasiliaSql, toDateOnly } from '../lib/helpers';

// Redirecionamentos 301 legados extraídos diretamente do .htaccess
const LEGACY_REDIRECTS: Record<string, string> = {
  '/materiais-gratuitos': '/downloads',
  '/download': '/downloads',
  '/criar-curriculo': '/curriculo',
  '/media-kit': '/midia-kit',
  '/anuncie': '/midia-kit',
  '/publicidade': '/midia-kit',
  '/planos-e-precos': '/planos',
  '/todos-os-recursos': '/recursos',
  '/ajuda': '/central-de-ajuda',
  '/cookies': '/politica-de-cookies',
  '/privacidade': '/politica-privacidade',
  '/termos': '/termos-de-uso',
  '/termos-de-servico': '/termos-de-uso',
  '/pcd': '/ja-te-contaram-pcd',
  '/jatecontarampcd': '/ja-te-contaram-pcd',
  '/ja-te-contaram': '/ja-te-contaram-pcd',
  '/artigo/como-comecar-a-vender-pela-internet-sem-loja-fisica': '/blog',
};

const SITEMAP_STATIC_PAGES = [
  { path: '/', priority: '1.0', changefreq: 'daily', lastmod: '2026-12-03' },
  { path: '/vagas', priority: '0.95', changefreq: 'daily', lastmod: '2026-11-14' },
  { path: '/blog', priority: '0.9', changefreq: 'daily', lastmod: '2026-12-03' },
  { path: '/curriculo', priority: '0.95', changefreq: 'weekly', lastmod: '2026-11-14' },
  { path: '/simulador-entrevista', priority: '0.95', changefreq: 'weekly', lastmod: '2026-11-14' },
  { path: '/calculadora-trabalhista', priority: '0.9', changefreq: 'monthly', lastmod: '2026-11-14' },
  { path: '/teste-vocacional', priority: '0.9', changefreq: 'monthly', lastmod: '2026-11-14' },
  { path: '/central-academica', priority: '0.9', changefreq: 'weekly', lastmod: '2026-12-03' },
  { path: '/gerador-referencias-abnt', priority: '0.85', changefreq: 'monthly', lastmod: '2026-12-03' },
  { path: '/assistente-curriculo-lattes', priority: '0.85', changefreq: 'monthly', lastmod: '2026-12-03' },
  { path: '/downloads', priority: '0.9', changefreq: 'weekly', lastmod: '2026-11-14' },
  { path: '/midia-kit', priority: '0.85', changefreq: 'weekly', lastmod: '2026-11-14' },
  { path: '/sobre', priority: '0.8', changefreq: 'monthly', lastmod: '2026-11-14' },
  { path: '/politica-editorial', priority: '0.8', changefreq: 'monthly', lastmod: '2026-11-19' },
  { path: '/contato', priority: '0.8', changefreq: 'monthly', lastmod: '2026-11-14' },
  { path: '/politica-privacidade', priority: '0.5', changefreq: 'yearly', lastmod: '2026-11-14' },
  { path: '/exclusao-de-dados', priority: '0.5', changefreq: 'yearly', lastmod: '2026-11-14' },
  { path: '/termos-de-uso', priority: '0.5', changefreq: 'yearly', lastmod: '2026-11-14' },
  { path: '/funcionalidades', priority: '0.85', changefreq: 'monthly', lastmod: '2026-11-22' },
  { path: '/planos', priority: '0.85', changefreq: 'monthly', lastmod: '2026-11-22' },
  { path: '/como-funciona', priority: '0.85', changefreq: 'monthly', lastmod: '2026-11-22' },
  { path: '/parcerias', priority: '0.8', changefreq: 'monthly', lastmod: '2026-11-22' },
  { path: '/ja-te-contaram-pcd', priority: '0.9', changefreq: 'weekly', lastmod: '2026-12-02' },
  { path: '/recursos', priority: '0.9', changefreq: 'weekly', lastmod: '2026-11-22' },
  { path: '/central-de-ajuda', priority: '0.85', changefreq: 'monthly', lastmod: '2026-11-22' },
  { path: '/politica-de-cookies', priority: '0.5', changefreq: 'yearly', lastmod: '2026-11-22' },
  { path: '/lgpd', priority: '0.5', changefreq: 'yearly', lastmod: '2026-11-22' },
  { path: '/cursos-gratis-informatica', priority: '0.85', changefreq: 'weekly', lastmod: '2026-11-14' },
  { path: '/cursos-gratis-excel', priority: '0.85', changefreq: 'weekly', lastmod: '2026-11-14' },
  { path: '/cursos-gratis-programacao', priority: '0.85', changefreq: 'weekly', lastmod: '2026-11-14' },
  { path: '/cursos-gratis-ia', priority: '0.85', changefreq: 'weekly', lastmod: '2026-11-14' },
  { path: '/cursos-gratis-administracao', priority: '0.85', changefreq: 'weekly', lastmod: '2026-11-14' },
  { path: '/cursos-gratis-ingles', priority: '0.85', changefreq: 'weekly', lastmod: '2026-11-14' },
  { path: '/vagas-jovem-aprendiz-2026', priority: '0.9', changefreq: 'weekly', lastmod: '2026-11-14' },
];

export function registerSeoRoutes(app: Hono<{ Bindings: Env }>) {
  // Middleware de redirecionamentos canônicos e de legado (301)
  app.use('*', async (c, next) => {
    const url = new URL(c.req.url);
    const pathname = url.pathname;
    const trimmedPath = pathname.length > 1 && pathname.endsWith('/') ? pathname.slice(0, -1) : pathname;

    // 1. Consolidar www.vocepodetudo.com -> vocepodetudo.com
    if (url.hostname.toLowerCase() === 'www.vocepodetudo.com') {
      url.hostname = 'vocepodetudo.com';
      return c.redirect(url.toString(), 301);
    }

    // 2. /index.html -> /
    if (pathname === '/index.html') {
      return c.redirect('/', 301);
    }

    // 3. Parâmetros legados de artigo/curso
    if (trimmedPath === '/blog' || trimmedPath === '/blog.html') {
      const legacySlug = url.searchParams.get('artigo') || url.searchParams.get('post');
      if (legacySlug && /^[a-zA-Z0-9_-]+$/.test(legacySlug)) {
        return c.redirect(`/artigo/${legacySlug}`, 301);
      }
    }
    if (trimmedPath === '/' || trimmedPath === '/index.html') {
      const legacyCourse = url.searchParams.get('curso');
      if (legacyCourse && /^[a-zA-Z0-9_-]+$/.test(legacyCourse)) {
        return c.redirect(`/curso/${legacyCourse}`, 301);
      }
    }

    // 4. Remover extensão .html (exceto /404.html)
    if (pathname.endsWith('.html') && pathname !== '/404.html' && !pathname.startsWith('/api/')) {
      const clean = pathname.slice(0, -5);
      return c.redirect(`${clean}${url.search}`, 301);
    }

    // 5. Redirects de legado exatos
    const legacyTarget = LEGACY_REDIRECTS[trimmedPath.toLowerCase()];
    if (legacyTarget) {
      return c.redirect(legacyTarget, 301);
    }

    // 6. /blog/:slug -> /artigo/:slug e /cursos/:id -> /curso/:id
    const blogSlugMatch = trimmedPath.match(/^\/blog\/([a-zA-Z0-9_-]+)$/);
    if (blogSlugMatch) {
      return c.redirect(`/artigo/${blogSlugMatch[1]}`, 301);
    }
    const cursosMatch = trimmedPath.match(/^\/cursos\/([a-zA-Z0-9_-]+)$/);
    if (cursosMatch) {
      return c.redirect(`/curso/${cursosMatch[1]}`, 301);
    }

    await next();
  });

  // Sitemap XML dinâmico (respeitando agendamentos: created_at <= horário de Brasília)
  app.get('/sitemap.xml', async (c) => {
    const baseUrl = getBaseUrl(c);
    const nowBrt = nowBrasiliaSql();

    const [articlesRes, coursesRes, jobsRes] = await Promise.all([
      c.env.DB.prepare(
        `SELECT slug, created_at, updated_at FROM blog_posts
         WHERE is_published = 1 AND created_at <= ?
         ORDER BY created_at DESC`
      )
        .bind(nowBrt)
        .all<{ slug: string; created_at: string; updated_at: string | null }>(),
      c.env.DB.prepare(
        `SELECT id, created_at FROM courses WHERE is_active = 1 ORDER BY featured DESC, id DESC`
      ).all<{ id: string; created_at: string | null }>(),
      c.env.DB.prepare(
        `SELECT id, created_at, updated_at FROM job_vacancies WHERE is_active = 1 ORDER BY id DESC`
      ).all<{ id: number; created_at: string | null; updated_at: string | null }>(),
    ]);

    const lines: string[] = [
      '<?xml version="1.0" encoding="UTF-8"?>',
      '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">',
    ];

    for (const p of SITEMAP_STATIC_PAGES) {
      lines.push(
        `  <url><loc>${escapeXml(baseUrl + p.path)}</loc><lastmod>${p.lastmod}</lastmod><changefreq>${p.changefreq}</changefreq><priority>${p.priority}</priority></url>`
      );
    }

    for (const a of articlesRes.results ?? []) {
      const lastmod = toDateOnly(a.updated_at && a.updated_at > a.created_at ? a.updated_at : a.created_at);
      lines.push(
        `  <url><loc>${escapeXml(`${baseUrl}/artigo/${a.slug}`)}</loc><lastmod>${lastmod}</lastmod><changefreq>monthly</changefreq><priority>0.8</priority></url>`
      );
    }

    for (const cr of coursesRes.results ?? []) {
      lines.push(
        `  <url><loc>${escapeXml(`${baseUrl}/curso/${cr.id}`)}</loc><lastmod>${toDateOnly(cr.created_at)}</lastmod><changefreq>weekly</changefreq><priority>0.85</priority></url>`
      );
    }

    for (const jb of jobsRes.results ?? []) {
      lines.push(
        `  <url><loc>${escapeXml(`${baseUrl}/vaga/${jb.id}`)}</loc><lastmod>${toDateOnly(jb.updated_at || jb.created_at)}</lastmod><changefreq>daily</changefreq><priority>0.8</priority></url>`
      );
    }

    lines.push('</urlset>');

    return new Response(lines.join('\n'), {
      status: 200,
      headers: {
        'Content-Type': 'application/xml; charset=UTF-8',
        'X-Robots-Tag': 'noindex',
        'Cache-Control': 'public, max-age=3600',
      },
    });
  });

  // Feed RSS 2.0 dinâmico
  app.get('/rss.xml', async (c) => {
    const baseUrl = getBaseUrl(c);
    const nowBrt = nowBrasiliaSql();

    const postsRes = await c.env.DB.prepare(
      `SELECT slug, title, excerpt, category, author, cover_image, created_at
       FROM blog_posts
       WHERE is_published = 1 AND created_at <= ?
       ORDER BY created_at DESC`
    )
      .bind(nowBrt)
      .all<{
        slug: string;
        title: string;
        excerpt: string;
        category: string;
        author: string;
        cover_image: string | null;
        created_at: string;
      }>();

    const items = (postsRes.results ?? [])
      .map((p) => {
        const url = `${baseUrl}/artigo/${encodeURIComponent(p.slug)}`;
        let imgTag = '';
        if (p.cover_image) {
          let imgUrl = p.cover_image;
          if (imgUrl.includes('images.unsplash.com')) {
            imgUrl = `${imgUrl.split('?')[0]}?w=1200&h=630&auto=format&fit=crop&q=85`;
          }
          const escImg = escapeXml(imgUrl);
          imgTag = `\n      <enclosure url="${escImg}" type="image/jpeg" length="120000" />\n      <media:thumbnail url="${escImg}" />\n      <media:content url="${escImg}" medium="image" />`;
        }
        return `    <item>
      <title>${escapeXml(p.title)}</title>
      <link>${escapeXml(url)}</link>
      <guid isPermaLink="true">${escapeXml(url)}</guid>
      <description>${escapeXml(p.excerpt || p.title)}</description>
      <category>${escapeXml(p.category || 'Carreira')}</category>
      <author>contato@vocepodetudo.com (${escapeXml(p.author || 'Equipe Você Pode Tudo')})</author>
      <pubDate>${formatRssDate(p.created_at)}</pubDate>${imgTag}
    </item>`;
      })
      .join('\n');

    const xml = `<?xml version="1.0" encoding="UTF-8"?>
<rss version="2.0" xmlns:atom="http://www.w3.org/2005/Atom" xmlns:media="http://search.yahoo.com/mrss/">
  <channel>
    <title>Blog Você Pode Tudo — Empregabilidade e Carreira</title>
    <link>${escapeXml(baseUrl)}/blog</link>
    <description>Dicas de currículo, entrevistas de emprego, mercado de trabalho e cursos gratuitos com certificado.</description>
    <language>pt-BR</language>
    <lastBuildDate>${new Date().toUTCString()}</lastBuildDate>
    <atom:link href="${escapeXml(baseUrl)}/rss.xml" rel="self" type="application/rss+xml"/>
    <image>
      <url>${escapeXml(baseUrl)}/assets/logo-icon.png</url>
      <title>Você Pode Tudo</title>
      <link>${escapeXml(baseUrl)}/blog</link>
    </image>
${items}
  </channel>
</rss>`;

    return new Response(xml, {
      status: 200,
      headers: {
        'Content-Type': 'application/rss+xml; charset=utf-8',
        'Cache-Control': 'public, max-age=1800',
      },
    });
  });
}
