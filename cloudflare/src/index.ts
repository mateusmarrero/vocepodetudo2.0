import { Hono, type Context } from 'hono';
import type { Env } from './types';
import { nowBrasiliaSql } from './lib/helpers';
import { registerSeoRoutes } from './routes/seo';
import { registerSsrRoutes } from './routes/ssr';
import { registerPublicApiRoutes } from './routes/api-public';
import { registerStudentRoutes } from './routes/api-student';
import { registerAdminRoutes } from './routes/api-admin';

const app = new Hono<{ Bindings: Env }>();

// Headers globais de segurança (espelhados do .htaccess oficial)
const CSP_HEADER = [
  "default-src 'self'",
  "script-src 'self' 'unsafe-inline' https://pagead2.googlesyndication.com https://*.googlesyndication.com https://*.google.com https://*.google.com.br https://accounts.google.com https://*.googleadservices.com https://*.doubleclick.net https://*.adtrafficquality.google https://*.gstatic.com https://adservice.google.com https://adservice.google.com.br https://*.googletagmanager.com https://static.cloudflareinsights.com https://unpkg.com https://cdn.jsdelivr.net https://cdnjs.cloudflare.com https://vlibras.gov.br https://*.vlibras.gov.br",
  "style-src 'self' 'unsafe-inline' https://fonts.googleapis.com https://accounts.google.com/gsi/style https://vlibras.gov.br https://*.vlibras.gov.br",
  "font-src 'self' https://fonts.gstatic.com https://vlibras.gov.br https://*.vlibras.gov.br data:",
  "img-src 'self' data: https: blob: https://*.google.com https://*.google.com.br https://*.googlesyndication.com https://*.doubleclick.net https://*.adtrafficquality.google",
  "connect-src 'self' https://api.open-meteo.com https://geocoding-api.open-meteo.com https://nominatim.openstreetmap.org https://api.bigdatacloud.net https://get.geojs.io https://ipwho.is https://pagead2.googlesyndication.com https://*.googlesyndication.com https://*.google.com https://*.google.com.br https://accounts.google.com https://*.doubleclick.net https://*.googleadservices.com https://*.adtrafficquality.google https://*.gstatic.com https://adservice.google.com https://adservice.google.com.br https://*.googletagmanager.com https://static.cloudflareinsights.com https://vlibras.gov.br https://*.vlibras.gov.br",
  "frame-src 'self' https://googleads.g.doubleclick.net https://*.googlesyndication.com https://*.google.com https://*.google.com.br https://accounts.google.com https://*.doubleclick.net https://*.googleadservices.com https://*.adtrafficquality.google https://vlibras.gov.br https://*.vlibras.gov.br",
  "object-src 'none'",
  "base-uri 'self'",
  "frame-ancestors 'self'",
  "form-action 'self'",
].join('; ');

app.use('*', async (c, next) => {
  await next();
  c.header('Strict-Transport-Security', 'max-age=63072000; includeSubDomains; preload');
  c.header('X-Content-Type-Options', 'nosniff');
  c.header('X-Frame-Options', 'SAMEORIGIN');
  c.header('Referrer-Policy', 'strict-origin-when-cross-origin');
  c.header(
    'Permissions-Policy',
    'camera=(), microphone=(), geolocation=(self), payment=(), usb=(), display-capture=()'
  );
  c.header('Content-Security-Policy', CSP_HEADER);
  c.header('X-Permitted-Cross-Domain-Policies', 'none');
  c.header('Cross-Origin-Opener-Policy', 'same-origin-allow-popups');
});

// Rotas SEO: Redirects 301 (.htaccess), /sitemap.xml e /rss.xml
registerSeoRoutes(app);

// Páginas dinâmicas SSR (/blog, /artigo/:slug, /curso/:id, /vaga/:id)
registerSsrRoutes(app);

// APIs públicas compatíveis com os endpoints atuais (/api/*.php)
registerPublicApiRoutes(app);

// Área do Aluno (/api/student.php)
registerStudentRoutes(app);

// Painel Administrativo, Auth JWT+2FA, Audit Logs, Push e Backup
registerAdminRoutes(app);

// Healthcheck da infraestrutura Cloudflare + D1
const healthHandler = async (c: Context<{ Bindings: Env }>) => {
  try {
    const [courses, posts, jobs, students] = await Promise.all([
      c.env.DB.prepare('SELECT COUNT(*) as total FROM courses').first<{ total: number }>(),
      c.env.DB.prepare('SELECT COUNT(*) as total FROM blog_posts').first<{ total: number }>(),
      c.env.DB.prepare('SELECT COUNT(*) as total FROM job_vacancies').first<{ total: number }>(),
      c.env.DB.prepare('SELECT COUNT(*) as total FROM students').first<{ total: number }>(),
    ]);

    return c.json({
      ok: true,
      runtime: 'cloudflare-workers',
      database: 'd1',
      counts: {
        courses: courses?.total ?? 0,
        blog_posts: posts?.total ?? 0,
        job_vacancies: jobs?.total ?? 0,
        students: students?.total ?? 0,
      },
    });
  } catch (err) {
    return c.json(
      {
        ok: false,
        error: err instanceof Error ? err.message : 'Database error',
      },
      500
    );
  }
};

app.get('/api/health', healthHandler);
app.get('/api/health.php', healthHandler);

// Fallback para Static Assets (com suporte a URLs amigáveis sem .html e /painel-gestao)
app.all('*', async (c) => {
  const url = new URL(c.req.url);
  const pathname = url.pathname;

  if (pathname === '/painel-gestao' || pathname === '/gestao-interna') {
    url.pathname = '/admin.html';
    return c.env.ASSETS.fetch(new Request(url.toString(), c.req.raw));
  }

  let res = await c.env.ASSETS.fetch(c.req.raw);
  if (res.status === 404 && !pathname.includes('.') && pathname !== '/') {
    const cleanPath = pathname.endsWith('/') ? pathname.slice(0, -1) : pathname;
    url.pathname = `${cleanPath}.html`;
    const htmlRes = await c.env.ASSETS.fetch(new Request(url.toString(), c.req.raw));
    if (htmlRes.status !== 404) {
      return htmlRes;
    }
  }

  if (res.status === 404) {
    url.pathname = '/404.html';
    const notFoundRes = await c.env.ASSETS.fetch(new Request(url.toString(), c.req.raw));
    if (notFoundRes.ok) {
      return new Response(notFoundRes.body, {
        status: 404,
        headers: notFoundRes.headers,
      });
    }
  }

  return res;
});

export default {
  fetch: app.fetch,
  async scheduled(_controller: ScheduledController, env: Env, _ctx: ExecutionContext) {
    // Rotina diária de retenção LGPD e snapshot operacional em KV
    const cutoff = new Date(Date.now() - 180 * 24 * 60 * 60 * 1000)
      .toISOString()
      .slice(0, 19)
      .replace('T', ' ');
    await env.DB.prepare(`DELETE FROM analytics_events WHERE created_at < ?`).bind(cutoff).run();
    if (env.CACHE_KV) {
      await env.CACHE_KV.put(
        'cron:last_run',
        JSON.stringify({ ran_at: nowBrasiliaSql(), retention_cutoff: cutoff })
      );
    }
  },
};
