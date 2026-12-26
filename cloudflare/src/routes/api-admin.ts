import type { Hono } from 'hono';
import type { Env } from '../types';
import { nowBrasiliaSql } from '../lib/helpers';
import { checkRateLimit, getClientIp } from '../lib/rate-limit';
import {
  generateBase32Secret,
  getAuthenticatedAdmin,
  hasAdminPermission,
  hashPassword,
  recordAuditLog,
  signJwt,
  verifyPassword,
  verifyTotp,
  type AdminUserRow,
} from '../lib/auth';

function forbidden(c: Parameters<typeof getAuthenticatedAdmin>[0], module: string, action: string) {
  return c.json(
    { success: false, error: `Permissão insuficiente (${module}:${action}).` },
    403
  );
}

function sanitizeAdmin(a: AdminUserRow) {
  let perms: unknown = null;
  if (a.permissions) {
    try {
      perms = JSON.parse(a.permissions);
    } catch {
      perms = a.permissions;
    }
  }
  return {
    id: a.id,
    username: a.username,
    full_name: a.full_name,
    email: a.email,
    role: a.role,
    permissions: perms,
    is_active: a.is_active === 1,
    must_change_password: a.must_change_password === 1,
    totp_enabled: a.totp_enabled === 1,
  };
}

export function registerAdminRoutes(app: Hono<{ Bindings: Env }>) {
  // =========================================================================
  // 1. AUTENTICAÇÃO ADMIN + 2FA TOTP: /api/auth.php
  // =========================================================================
  app.all('/api/auth.php', async (c) => {
    const method = c.req.method;
    const body =
      method === 'POST' || method === 'PUT'
        ? await c.req.json<Record<string, unknown>>().catch(() => ({} as Record<string, unknown>))
        : ({} as Record<string, unknown>);
    const action = String(c.req.query('action') || body.action || 'verify').trim();
    const ip = getClientIp(c);

    if (action === 'login') {
      const rl = await checkRateLimit(c.env, 'admin_login', ip, 8, 900);
      if (!rl.allowed) {
        return c.json(
          { success: false, error: 'Muitas tentativas de login. Aguarde 15 minutos.' },
          429
        );
      }

      const username = String(body.username || '').trim();
      const password = String(body.password || '');
      const totpCode = String(body.totp_code || body.code || '').trim();

      if (!username || !password) {
        return c.json({ success: false, error: 'Usuário e senha são obrigatórios.' }, 400);
      }

      const admin = await c.env.DB.prepare(`SELECT * FROM admin_users WHERE username = ? LIMIT 1`)
        .bind(username)
        .first<AdminUserRow>();

      if (!admin || admin.is_active !== 1 || !(await verifyPassword(password, admin.password_hash))) {
        await recordAuditLog(c, username || 'unknown', 'login_failed', { reason: 'invalid_credentials' });
        return c.json({ success: false, error: 'Usuário ou senha inválidos.' }, 401);
      }

      if (admin.expires_at && admin.expires_at < nowBrasiliaSql()) {
        return c.json({ success: false, error: 'Acesso expirado.' }, 403);
      }

      if (admin.totp_enabled === 1 && admin.totp_secret) {
        if (!totpCode) {
          return c.json({ success: false, requires_2fa: true, message: 'Informe o código 2FA.' }, 200);
        }
        const okTotp = await verifyTotp(admin.totp_secret, totpCode);
        if (!okTotp) {
          await recordAuditLog(c, admin.username, 'login_2fa_failed', {});
          return c.json({ success: false, error: 'Código 2FA inválido.' }, 401);
        }
      }

      const now = nowBrasiliaSql();
      await c.env.DB.prepare(`UPDATE admin_users SET last_login_at = ?, last_login_ip = ? WHERE id = ?`)
        .bind(now, ip, admin.id)
        .run();

      const token = await signJwt(
        { scope: 'admin', sub: admin.id, username: admin.username, role: admin.role, tv: admin.token_version },
        c.env,
        60 * 60 * 12
      );
      await recordAuditLog(c, admin.username, 'login_success', { role: admin.role });

      return c.json({
        success: true,
        token,
        user: sanitizeAdmin(admin),
      });
    }

    if (action === 'logout') {
      const admin = await getAuthenticatedAdmin(c);
      if (admin) {
        await c.env.DB.prepare(`UPDATE admin_users SET token_version = token_version + 1 WHERE id = ?`)
          .bind(admin.id)
          .run();
        await recordAuditLog(c, admin.username, 'logout', {});
      }
      return c.json({ success: true });
    }

    const admin = await getAuthenticatedAdmin(c);
    if (!admin) {
      return c.json({ success: false, authenticated: false, error: 'Não autenticado.' }, 401);
    }

    if (action === 'verify') {
      return c.json({ success: true, authenticated: true, user: sanitizeAdmin(admin) });
    }

    if (action === 'get_2fa_status') {
      return c.json({ success: true, enabled: admin.totp_enabled === 1 });
    }

    if (action === 'setup_2fa') {
      const secret = generateBase32Secret(16);
      await c.env.DB.prepare(`UPDATE admin_users SET totp_secret = ? WHERE id = ?`)
        .bind(secret, admin.id)
        .run();
      const otpauth = `otpauth://totp/VocePodeTudo:${encodeURIComponent(admin.username)}?secret=${secret}&issuer=VocePodeTudo`;
      return c.json({ success: true, secret, otpauth_url: otpauth });
    }

    if (action === 'enable_2fa') {
      const code = String(body.code || body.totp_code || '').trim();
      if (!admin.totp_secret || !(await verifyTotp(admin.totp_secret, code))) {
        return c.json({ success: false, error: 'Código 2FA inválido.' }, 400);
      }
      await c.env.DB.prepare(`UPDATE admin_users SET totp_enabled = 1 WHERE id = ?`)
        .bind(admin.id)
        .run();
      await recordAuditLog(c, admin.username, '2fa_enabled', {});
      return c.json({ success: true, message: '2FA ativado com sucesso!' });
    }

    if (action === 'disable_2fa') {
      await c.env.DB.prepare(`UPDATE admin_users SET totp_enabled = 0, totp_secret = NULL WHERE id = ?`)
        .bind(admin.id)
        .run();
      await recordAuditLog(c, admin.username, '2fa_disabled', {});
      return c.json({ success: true, message: '2FA desativado.' });
    }

    if (action === 'change_password') {
      const current = String(body.current_password || '');
      const nextPass = String(body.new_password || '');
      if (nextPass.length < 8) {
        return c.json({ success: false, error: 'A nova senha deve ter no mínimo 8 caracteres.' }, 400);
      }
      if (!(await verifyPassword(current, admin.password_hash))) {
        return c.json({ success: false, error: 'Senha atual incorreta.' }, 400);
      }
      const newHash = await hashPassword(nextPass);
      await c.env.DB.prepare(
        `UPDATE admin_users SET password_hash = ?, must_change_password = 0, token_version = token_version + 1, updated_at = ? WHERE id = ?`
      )
        .bind(newHash, nowBrasiliaSql(), admin.id)
        .run();
      await recordAuditLog(c, admin.username, 'password_changed', {});
      return c.json({ success: true, message: 'Senha alterada com sucesso. Faça login novamente.' });
    }

    return c.json({ success: false, error: `Ação desconhecida: ${action}` }, 400);
  });

  // =========================================================================
  // 2. PERMISSÕES, AUDITORIA, ADMIN USERS E ADMIN STUDENTS
  // =========================================================================
  app.get('/api/permissions.php', async (c) => {
    const admin = await getAuthenticatedAdmin(c);
    if (!admin) return c.json({ success: false, error: 'Não autorizado.' }, 401);
    return c.json({ success: true, user: sanitizeAdmin(admin) });
  });

  app.get('/api/audit_logs.php', async (c) => {
    const admin = await getAuthenticatedAdmin(c);
    if (!admin) return c.json({ success: false, error: 'Não autorizado.' }, 401);
    if (!hasAdminPermission(admin, 'audit', 'view')) return forbidden(c, 'audit', 'view');
    const limit = Math.min(200, Math.max(10, Number(c.req.query('limit') || 50)));
    const rows = await c.env.DB.prepare(
      `SELECT * FROM admin_audit_logs ORDER BY id DESC LIMIT ?`
    )
      .bind(limit)
      .all<Record<string, unknown>>();
    return c.json({ success: true, logs: rows.results ?? [] });
  });

  app.all('/api/admin_users.php', async (c) => {
    const admin = await getAuthenticatedAdmin(c);
    if (!admin) return c.json({ success: false, error: 'Não autorizado.' }, 401);

    if (c.req.method === 'GET') {
      if (!hasAdminPermission(admin, 'users', 'view')) return forbidden(c, 'users', 'view');
      const rows = await c.env.DB.prepare(
        `SELECT id, username, full_name, email, role, permissions, is_active, expires_at,
                must_change_password, totp_enabled, last_login_at, last_login_ip, created_at
         FROM admin_users ORDER BY id ASC`
      ).all<Record<string, unknown>>();
      return c.json({ success: true, users: rows.results ?? [] });
    }

    const body = await c.req.json<Record<string, unknown>>().catch(() => ({} as Record<string, unknown>));
    const action = String(c.req.query('action') || body.action || 'create');

    if (action === 'delete' && body.id) {
      if (!hasAdminPermission(admin, 'users', 'delete')) return forbidden(c, 'users', 'delete');
      const targetId = Number(body.id);
      if (targetId === admin.id) {
        return c.json({ success: false, error: 'Você não pode excluir sua própria conta.' }, 400);
      }
      await c.env.DB.prepare(`DELETE FROM admin_users WHERE id = ? AND username != 'admin'`)
        .bind(targetId)
        .run();
      await recordAuditLog(c, admin.username, 'admin_user_deleted', { target_id: targetId });
      return c.json({ success: true });
    }

    if (!hasAdminPermission(admin, 'users', 'create_edit')) {
      return forbidden(c, 'users', 'create_edit');
    }

    if (action === 'create') {
      const username = String(body.username || '').trim();
      const password = String(body.password || '');
      if (!username || password.length < 8) {
        return c.json({ success: false, error: 'Username e senha (mín. 8 caracteres) obrigatórios.' }, 400);
      }
      const hash = await hashPassword(password);
      const now = nowBrasiliaSql();
      await c.env.DB.prepare(
        `INSERT INTO admin_users (username, full_name, email, password_hash, role, permissions, is_active, created_by, created_at, updated_at)
         VALUES (?, ?, ?, ?, ?, ?, 1, ?, ?, ?)`
      )
        .bind(
          username,
          body.full_name ? String(body.full_name) : null,
          body.email ? String(body.email) : null,
          hash,
          String(body.role || 'editor'),
          body.permissions ? JSON.stringify(body.permissions) : null,
          admin.username,
          now,
          now
        )
        .run();
      await recordAuditLog(c, admin.username, 'admin_user_created', { username });
      return c.json({ success: true });
    }

    if (action === 'toggle' && body.id) {
      await c.env.DB.prepare(
        `UPDATE admin_users SET is_active = CASE WHEN is_active = 1 THEN 0 ELSE 1 END, token_version = token_version + 1 WHERE id = ? AND id != ?`
      )
        .bind(Number(body.id), admin.id)
        .run();
      await recordAuditLog(c, admin.username, 'admin_user_toggled', { target_id: body.id });
      return c.json({ success: true });
    }

    return c.json({ success: false, error: 'Ação inválida.' }, 400);
  });

  app.all('/api/admin_students.php', async (c) => {
    const admin = await getAuthenticatedAdmin(c);
    if (!admin) return c.json({ success: false, error: 'Não autorizado.' }, 401);

    if (c.req.method === 'GET') {
      if (!hasAdminPermission(admin, 'students', 'view')) return forbidden(c, 'students', 'view');
      const rows = await c.env.DB.prepare(
        `SELECT id, name, email, phone, is_active, goal, created_at, last_login_at FROM students ORDER BY id DESC LIMIT 500`
      ).all<Record<string, unknown>>();
      return c.json({ success: true, students: rows.results ?? [] });
    }

    const body = await c.req.json<Record<string, unknown>>().catch(() => ({} as Record<string, unknown>));
    const action = String(c.req.query('action') || body.action || '');
    const id = Number(body.id || c.req.query('id') || 0);
    if (id <= 0) return c.json({ success: false, error: 'ID inválido.' }, 400);

    if (action === 'delete') {
      if (!hasAdminPermission(admin, 'students', 'delete')) return forbidden(c, 'students', 'delete');
      await c.env.DB.prepare(`DELETE FROM students WHERE id = ?`).bind(id).run();
      await recordAuditLog(c, admin.username, 'student_deleted', { id });
      return c.json({ success: true });
    }

    if (!hasAdminPermission(admin, 'students', 'create_edit')) {
      return forbidden(c, 'students', 'create_edit');
    }

    await c.env.DB.prepare(
      `UPDATE students SET is_active = CASE WHEN is_active = 1 THEN 0 ELSE 1 END WHERE id = ?`
    )
      .bind(id)
      .run();
    await recordAuditLog(c, admin.username, 'student_toggled', { id });
    return c.json({ success: true });
  });

  // =========================================================================
  // 3. MUTAÇÕES ADMIN: CURSOS, BLOG, VAGAS, BANNERS, NEWSLETTER, AVISOS, PUSH
  // =========================================================================
  app.post('/api/courses.php', async (c) => {
    const admin = await getAuthenticatedAdmin(c);
    if (!admin) return c.json({ success: false, error: 'Não autorizado.' }, 401);

    const body = await c.req.json<Record<string, unknown>>().catch(() => ({} as Record<string, unknown>));
    const action = String(c.req.query('action') || body.action || 'create');
    const id = String(body.id || c.req.query('id') || '').trim();

    if (action === 'delete') {
      if (!hasAdminPermission(admin, 'courses', 'delete')) return forbidden(c, 'courses', 'delete');
      if (!id) return c.json({ success: false, error: 'ID obrigatório.' }, 400);
      await c.env.DB.prepare(`DELETE FROM courses WHERE id = ?`).bind(id).run();
      await recordAuditLog(c, admin.username, 'course_deleted', { id });
      return c.json({ success: true });
    }

    if (!hasAdminPermission(admin, 'courses', 'create_edit')) {
      return forbidden(c, 'courses', 'create_edit');
    }

    const title = String(body.title || '').trim();
    const provider = String(body.provider || '').trim();
    const url = String(body.url || '').trim();
    if (!id || !title || !provider || !url) {
      return c.json({ success: false, error: 'id, title, provider e url são obrigatórios.' }, 400);
    }

    const tags = Array.isArray(body.tags) ? JSON.stringify(body.tags) : String(body.tags || '[]');
    await c.env.DB.prepare(
      `INSERT INTO courses (id, title, provider, provider_tag, provider_color, category, description, url,
                            workload_hours, has_free_certificate, certificate_note, level, tags, featured, rating, reviews_count, is_active, created_at)
       VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
       ON CONFLICT(id) DO UPDATE SET
         title = excluded.title, provider = excluded.provider, category = excluded.category,
         description = excluded.description, url = excluded.url, workload_hours = excluded.workload_hours,
         has_free_certificate = excluded.has_free_certificate, certificate_note = excluded.certificate_note,
         level = excluded.level, tags = excluded.tags, featured = excluded.featured, is_active = excluded.is_active`
    )
      .bind(
        id,
        title,
        provider,
        String(body.providerTag || body.provider_tag || provider),
        String(body.providerColor || body.provider_color || 'bg-slate-100 text-slate-800 border-slate-300 font-bold'),
        String(body.category || 'tecnologia'),
        String(body.description || ''),
        url,
        Number(body.workloadHours ?? body.workload_hours ?? 20),
        body.hasFreeCertificate === false || body.has_free_certificate === 0 ? 0 : 1,
        String(body.certificateNote || body.certificate_note || 'Certificado 100% Gratuito'),
        String(body.level || 'Iniciante'),
        tags,
        body.featured ? 1 : 0,
        Number(body.rating ?? 4.9),
        Number(body.reviewsCount ?? body.reviews_count ?? 100),
        body.isActive === false || body.is_active === 0 ? 0 : 1,
        nowBrasiliaSql()
      )
      .run();

    await recordAuditLog(c, admin.username, 'course_upserted', { id, title });
    return c.json({ success: true, id });
  });

  app.post('/api/jobs.php', async (c) => {
    const admin = await getAuthenticatedAdmin(c);
    if (!admin) return c.json({ success: false, error: 'Não autorizado.' }, 401);

    const body = await c.req.json<Record<string, unknown>>().catch(() => ({} as Record<string, unknown>));
    const action = String(c.req.query('action') || body.action || 'create');
    const id = Number(body.id || c.req.query('id') || 0);

    if (action === 'delete' && id > 0) {
      if (!hasAdminPermission(admin, 'jobs', 'delete')) return forbidden(c, 'jobs', 'delete');
      await c.env.DB.prepare(`DELETE FROM job_vacancies WHERE id = ?`).bind(id).run();
      await recordAuditLog(c, admin.username, 'job_deleted', { id });
      return c.json({ success: true });
    }

    if (!hasAdminPermission(admin, 'jobs', 'create_edit')) {
      return forbidden(c, 'jobs', 'create_edit');
    }

    const now = nowBrasiliaSql();
    if (id > 0 && action === 'update') {
      await c.env.DB.prepare(
        `UPDATE job_vacancies SET title = ?, company = ?, type = ?, modality = ?, area = ?, state = ?,
         city = ?, salary = ?, description = ?, requirements = ?, benefits = ?, apply_url = ?, is_active = ?, updated_at = ?
         WHERE id = ?`
      )
        .bind(
          String(body.title || ''),
          String(body.company || ''),
          String(body.type || 'estagio'),
          String(body.modality || 'remoto'),
          String(body.area || 'tecnologia'),
          String(body.state || 'BR'),
          body.city ? String(body.city) : null,
          body.salary ? String(body.salary) : null,
          String(body.description || ''),
          String(body.requirements || ''),
          body.benefits ? String(body.benefits) : null,
          String(body.apply_url || ''),
          body.is_active === 0 ? 0 : 1,
          now,
          id
        )
        .run();
      await recordAuditLog(c, admin.username, 'job_updated', { id });
      return c.json({ success: true, id });
    }

    const res = await c.env.DB.prepare(
      `INSERT INTO job_vacancies (title, company, type, modality, area, state, city, salary, description, requirements, benefits, apply_url, source_name, deadline, is_active, created_at, updated_at)
       VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1, ?, ?)`
    )
      .bind(
        String(body.title || ''),
        String(body.company || ''),
        String(body.type || 'estagio'),
        String(body.modality || 'remoto'),
        String(body.area || 'tecnologia'),
        String(body.state || 'BR'),
        body.city ? String(body.city) : null,
        body.salary ? String(body.salary) : null,
        String(body.description || ''),
        String(body.requirements || ''),
        body.benefits ? String(body.benefits) : null,
        String(body.apply_url || ''),
        String(body.source_name || 'Oficial'),
        body.deadline ? String(body.deadline) : null,
        now,
        now
      )
      .run();
    await recordAuditLog(c, admin.username, 'job_created', { id: res.meta.last_row_id });
    return c.json({ success: true, id: res.meta.last_row_id });
  });

  app.get('/api/newsletter.php', async (c) => {
    const admin = await getAuthenticatedAdmin(c);
    if (!admin) return c.json({ success: false, error: 'Não autorizado.' }, 401);
    if (!hasAdminPermission(admin, 'newsletter', 'view')) return forbidden(c, 'newsletter', 'view');
    const rows = await c.env.DB.prepare(
      `SELECT id, email, name, source_page, is_active, consent_version, consent_timestamp, created_at
       FROM newsletter_subscribers ORDER BY id DESC LIMIT 1000`
    ).all<Record<string, unknown>>();
    return c.json({ success: true, subscribers: rows.results ?? [] });
  });

  app.post('/api/announcement.php', async (c) => {
    const admin = await getAuthenticatedAdmin(c);
    if (!admin) return c.json({ success: false, error: 'Não autorizado.' }, 401);
    if (!hasAdminPermission(admin, 'announcement', 'create_edit')) {
      return forbidden(c, 'announcement', 'create_edit');
    }
    const body = await c.req.json<Record<string, unknown>>().catch(() => ({} as Record<string, unknown>));
    if (c.env.CACHE_KV) {
      await c.env.CACHE_KV.put('site:announcement', JSON.stringify(body));
    }
    await recordAuditLog(c, admin.username, 'announcement_updated', body);
    return c.json({ success: true });
  });

  app.post('/api/news.php', async (c) => {
    const admin = await getAuthenticatedAdmin(c);
    if (!admin) return c.json({ success: false, error: 'Não autorizado.' }, 401);
    if (!hasAdminPermission(admin, 'blog', 'create_edit')) return forbidden(c, 'blog', 'create_edit');
    const body = await c.req.json<unknown>().catch(() => []);
    if (c.env.CACHE_KV) {
      await c.env.CACHE_KV.put('site:news', JSON.stringify(body));
    }
    await recordAuditLog(c, admin.username, 'news_updated', {});
    return c.json({ success: true });
  });

  // =========================================================================
  // 4. WEB PUSH SUBSCRIPTIONS: /api/push.php
  // =========================================================================
  app.all('/api/push.php', async (c) => {
    const action = c.req.query('action') || '';
    const ip = getClientIp(c);

    if (c.req.method === 'POST' && action === 'unsubscribe') {
      const body = await c.req.json<{ endpoint_hash?: string }>().catch(() => ({ endpoint_hash: '' }));
      if (body.endpoint_hash) {
        await c.env.DB.prepare(`UPDATE push_subscriptions SET is_active = 0 WHERE endpoint_hash = ?`)
          .bind(body.endpoint_hash)
          .run();
      }
      return c.json({ success: true });
    }

    if (c.req.method === 'POST') {
      const body = await c.req.json<Record<string, unknown>>().catch(() => ({} as Record<string, unknown>));
      const endpoint = String(body.endpoint || '').trim();
      if (!endpoint) return c.json({ success: false, error: 'endpoint obrigatório.' }, 400);
      const hashBuf = await crypto.subtle.digest('SHA-256', new TextEncoder().encode(endpoint));
      const endpointHash = Array.from(new Uint8Array(hashBuf))
        .map((b) => b.toString(16).padStart(2, '0'))
        .join('');
      const keys = (body.keys as Record<string, string>) || {};

      await c.env.DB.prepare(
        `INSERT INTO push_subscriptions (endpoint, endpoint_hash, keys_p256dh, keys_auth, user_agent, ip_address, is_active, created_at)
         VALUES (?, ?, ?, ?, ?, ?, 1, ?)
         ON CONFLICT(endpoint_hash) DO UPDATE SET is_active = 1`
      )
        .bind(
          endpoint,
          endpointHash,
          keys.p256dh || null,
          keys.auth || null,
          (c.req.header('User-Agent') || '').slice(0, 255),
          ip,
          nowBrasiliaSql()
        )
        .run();
      return c.json({ success: true, endpoint_hash: endpointHash });
    }

    const admin = await getAuthenticatedAdmin(c);
    if (!admin) return c.json({ success: false, error: 'Não autorizado.' }, 401);
    if (!hasAdminPermission(admin, 'push', 'view')) return forbidden(c, 'push', 'view');
    const [subs, history] = await Promise.all([
      c.env.DB.prepare(`SELECT COUNT(*) as total FROM push_subscriptions WHERE is_active = 1`).first<{
        total: number;
      }>(),
      c.env.DB.prepare(`SELECT * FROM push_notifications_history ORDER BY id DESC LIMIT 50`).all(),
    ]);
    return c.json({
      success: true,
      active_subscriptions: subs?.total ?? 0,
      history: history.results ?? [],
    });
  });

  // =========================================================================
  // 5. BACKUP EXPORTÁVEL DO D1: /api/backup.php (Apenas Admin)
  // =========================================================================
  app.get('/api/backup.php', async (c) => {
    const admin = await getAuthenticatedAdmin(c);
    if (!admin) return c.json({ success: false, error: 'Não autorizado.' }, 401);
    if (!hasAdminPermission(admin, 'system', 'backup')) return forbidden(c, 'system', 'backup');

    const [courses, blogPosts, jobs, banners, newsletter] = await Promise.all([
      c.env.DB.prepare(`SELECT * FROM courses`).all(),
      c.env.DB.prepare(`SELECT * FROM blog_posts`).all(),
      c.env.DB.prepare(`SELECT * FROM job_vacancies`).all(),
      c.env.DB.prepare(`SELECT * FROM partner_banners`).all(),
      c.env.DB.prepare(`SELECT id, email, name, source_page, is_active, created_at FROM newsletter_subscribers`).all(),
    ]);

    await recordAuditLog(c, admin.username, 'backup_downloaded', {});
    return c.json({
      success: true,
      exported_at: nowBrasiliaSql(),
      source: 'cloudflare-d1',
      tables: {
        courses: courses.results ?? [],
        blog_posts: blogPosts.results ?? [],
        job_vacancies: jobs.results ?? [],
        partner_banners: banners.results ?? [],
        newsletter_subscribers: newsletter.results ?? [],
      },
    });
  });
}
