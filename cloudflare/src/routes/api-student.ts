import type { Hono } from 'hono';
import type { Env } from '../types';
import { nowBrasiliaSql } from '../lib/helpers';
import { checkRateLimit, getClientIp } from '../lib/rate-limit';
import {
  getAuthenticatedAdmin,
  getAuthenticatedStudent,
  hashPassword,
  signJwt,
  verifyPassword,
  type StudentRow,
} from '../lib/auth';

function sanitizeStudent(s: StudentRow) {
  return {
    id: s.id,
    name: s.name,
    email: s.email,
    phone: s.phone,
    avatar_color: s.avatar_color,
    goal: s.goal,
    device_preference: s.device_preference,
    weekly_hours: s.weekly_hours,
    created_at: s.created_at,
    last_login_at: s.last_login_at,
  };
}

export function registerStudentRoutes(app: Hono<{ Bindings: Env }>) {
  app.all('/api/student.php', async (c) => {
    const method = c.req.method;
    const body =
      method === 'POST' || method === 'PUT'
        ? await c.req.json<Record<string, unknown>>().catch(() => ({} as Record<string, unknown>))
        : ({} as Record<string, unknown>);
    const action = String(c.req.query('action') || body.action || 'me').trim();
    const ip = getClientIp(c);

    // 1. CADASTRO DE ALUNO
    if (action === 'register') {
      const rl = await checkRateLimit(c.env, 'student_register', ip, 10, 600);
      if (!rl.allowed) return c.json({ success: false, error: 'Muitas tentativas. Aguarde.' }, 429);

      const name = String(body.name || '').trim().slice(0, 100);
      const email = String(body.email || '').trim().toLowerCase().slice(0, 150);
      const password = String(body.password || '');
      const phone = body.phone ? String(body.phone).trim().slice(0, 30) : null;

      if (!name || !email || !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email) || password.length < 6) {
        return c.json(
          { success: false, error: 'Informe nome, e-mail válido e senha com no mínimo 6 caracteres.' },
          400
        );
      }

      const existing = await c.env.DB.prepare(`SELECT id FROM students WHERE email = ? LIMIT 1`)
        .bind(email)
        .first<{ id: number }>();
      if (existing) {
        return c.json({ success: false, error: 'Este e-mail já está cadastrado.' }, 409);
      }

      const hash = await hashPassword(password);
      const now = nowBrasiliaSql();
      const res = await c.env.DB.prepare(
        `INSERT INTO students (name, email, phone, password_hash, is_active, avatar_color, goal, device_preference, weekly_hours, created_at, last_login_at)
         VALUES (?, ?, ?, ?, 1, ?, ?, ?, ?, ?, ?)`
      )
        .bind(
          name,
          email,
          phone,
          hash,
          String(body.avatar_color || '#002776').slice(0, 20),
          String(body.goal || 'primeiro_emprego').slice(0, 50),
          String(body.device_preference || 'ambos').slice(0, 20),
          String(body.weekly_hours || '5-10h').slice(0, 20),
          now,
          now
        )
        .run();

      const studentId = Number(res.meta.last_row_id);
      const student = await c.env.DB.prepare(`SELECT * FROM students WHERE id = ? LIMIT 1`)
        .bind(studentId)
        .first<StudentRow>();

      const token = await signJwt({ scope: 'student', sub: studentId, email }, c.env);
      return c.json({
        success: true,
        token,
        student: student ? sanitizeStudent(student) : { id: studentId, name, email },
      });
    }

    // 2. LOGIN DO ALUNO
    if (action === 'login') {
      const rl = await checkRateLimit(c.env, 'student_login', ip, 12, 900);
      if (!rl.allowed) return c.json({ success: false, error: 'Muitas tentativas de login.' }, 429);

      const email = String(body.email || '').trim().toLowerCase();
      const password = String(body.password || '');
      if (!email || !password) {
        return c.json({ success: false, error: 'Informe e-mail e senha.' }, 400);
      }

      const student = await c.env.DB.prepare(`SELECT * FROM students WHERE email = ? LIMIT 1`)
        .bind(email)
        .first<StudentRow>();

      if (!student || student.is_active !== 1 || !(await verifyPassword(password, student.password_hash))) {
        return c.json({ success: false, error: 'E-mail ou senha inválidos.' }, 401);
      }

      await c.env.DB.prepare(`UPDATE students SET last_login_at = ? WHERE id = ?`)
        .bind(nowBrasiliaSql(), student.id)
        .run();

      const token = await signJwt({ scope: 'student', sub: student.id, email: student.email }, c.env);
      return c.json({ success: true, token, student: sanitizeStudent(student) });
    }

    // 3. LOGOUT
    if (action === 'logout') {
      return c.json({ success: true });
    }

    // 4. LISTAGEM ADMIN DE ALUNOS
    if (action === 'list_all' || action === 'admin_list') {
      const admin = await getAuthenticatedAdmin(c);
      if (!admin) return c.json({ success: false, error: 'Acesso restrito a administradores.' }, 401);

      const rows = await c.env.DB.prepare(
        `SELECT id, name, email, phone, is_active, goal, created_at, last_login_at FROM students ORDER BY id DESC LIMIT 500`
      ).all<Record<string, unknown>>();
      return c.json({ success: true, students: rows.results ?? [] });
    }

    // --- A partir daqui, exige sessão do aluno ---
    const student = await getAuthenticatedStudent(c);
    if (!student) {
      return c.json({ success: false, error: 'Sessão expirada ou não autenticada.' }, 401);
    }

    // 5. PERFIL / ME
    if (action === 'me') {
      return c.json({ success: true, student: sanitizeStudent(student) });
    }

    // 6. DASHBOARD DO ALUNO
    if (action === 'dashboard') {
      const [coursesRes, testsRes, resumesRes] = await Promise.all([
        c.env.DB.prepare(
          `SELECT sc.*, c.title, c.provider, c.category, c.url, c.has_free_certificate
           FROM student_courses sc
           LEFT JOIN courses c ON c.id = sc.course_id
           WHERE sc.student_id = ?
           ORDER BY sc.created_at DESC`
        )
          .bind(student.id)
          .all<Record<string, unknown>>(),
        c.env.DB.prepare(
          `SELECT * FROM student_career_tests WHERE student_id = ? ORDER BY created_at DESC LIMIT 10`
        )
          .bind(student.id)
          .all<Record<string, unknown>>(),
        c.env.DB.prepare(
          `SELECT id, candidate_name, target_role, template_id, created_at, updated_at
           FROM generated_resumes WHERE student_id = ? ORDER BY created_at DESC LIMIT 20`
        )
          .bind(student.id)
          .all<Record<string, unknown>>(),
      ]);

      return c.json({
        success: true,
        student: sanitizeStudent(student),
        courses: coursesRes.results ?? [],
        career_tests: testsRes.results ?? [],
        resumes: resumesRes.results ?? [],
      });
    }

    // 7. ATUALIZAR PERFIL
    if (action === 'update_profile') {
      const name = String(body.name || student.name).trim().slice(0, 100);
      const phone = body.phone !== undefined ? String(body.phone || '').trim().slice(0, 30) : student.phone;
      const goal = String(body.goal || student.goal).slice(0, 50);
      const device = String(body.device_preference || student.device_preference).slice(0, 20);
      const hours = String(body.weekly_hours || student.weekly_hours).slice(0, 20);

      await c.env.DB.prepare(
        `UPDATE students SET name = ?, phone = ?, goal = ?, device_preference = ?, weekly_hours = ? WHERE id = ?`
      )
        .bind(name, phone, goal, device, hours, student.id)
        .run();

      return c.json({ success: true, message: 'Perfil atualizado!' });
    }

    // 8. SALVAR/ATUALIZAR CURSO DO ALUNO
    if (action === 'update_course') {
      const courseId = String(body.course_id || '').trim();
      const status = ['saved', 'in_progress', 'completed'].includes(String(body.status))
        ? String(body.status)
        : 'saved';
      const workloadHours = Number(body.workload_hours || 10);
      const certUrl = body.certificate_url ? String(body.certificate_url).slice(0, 500) : null;
      if (!courseId) return c.json({ success: false, error: 'course_id obrigatório.' }, 400);

      const now = nowBrasiliaSql();
      const completedAt = status === 'completed' ? now : null;
      await c.env.DB.prepare(
        `INSERT INTO student_courses (student_id, course_id, status, workload_hours, started_at, completed_at, certificate_url, created_at)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?)
         ON CONFLICT(student_id, course_id) DO UPDATE SET
           status = excluded.status,
           workload_hours = excluded.workload_hours,
           completed_at = COALESCE(excluded.completed_at, completed_at),
           certificate_url = COALESCE(excluded.certificate_url, certificate_url)`
      )
        .bind(student.id, courseId, status, workloadHours, now, completedAt, certUrl, now)
        .run();

      return c.json({ success: true });
    }

    // 9. REMOVER CURSO DO ALUNO
    if (action === 'remove_course') {
      const courseId = String(body.course_id || c.req.query('course_id') || '').trim();
      if (!courseId) return c.json({ success: false, error: 'course_id obrigatório.' }, 400);
      await c.env.DB.prepare(`DELETE FROM student_courses WHERE student_id = ? AND course_id = ?`)
        .bind(student.id, courseId)
        .run();
      return c.json({ success: true });
    }

    // 10. SALVAR TESTE VOCACIONAL
    if (action === 'save_test') {
      const primaryArea = String(body.primary_area || 'tecnologia').slice(0, 50);
      const secondaryArea = body.secondary_area ? String(body.secondary_area).slice(0, 50) : null;
      const scoresJson =
        typeof body.scores_json === 'string'
          ? body.scores_json
          : JSON.stringify(body.scores || {});
      const track = body.recommended_track ? String(body.recommended_track).slice(0, 50) : null;

      await c.env.DB.prepare(
        `INSERT INTO student_career_tests (student_id, primary_area, secondary_area, scores_json, recommended_track, created_at)
         VALUES (?, ?, ?, ?, ?, ?)`
      )
        .bind(student.id, primaryArea, secondaryArea, scoresJson, track, nowBrasiliaSql())
        .run();
      return c.json({ success: true });
    }

    // 11. EXPORTAÇÃO DE DADOS (LGPD)
    if (action === 'export_my_data') {
      const [courses, tests, resumes] = await Promise.all([
        c.env.DB.prepare(`SELECT * FROM student_courses WHERE student_id = ?`).bind(student.id).all(),
        c.env.DB.prepare(`SELECT * FROM student_career_tests WHERE student_id = ?`).bind(student.id).all(),
        c.env.DB.prepare(`SELECT * FROM generated_resumes WHERE student_id = ?`).bind(student.id).all(),
      ]);
      return c.json({
        success: true,
        exported_at: nowBrasiliaSql(),
        student: sanitizeStudent(student),
        courses: courses.results ?? [],
        career_tests: tests.results ?? [],
        resumes: resumes.results ?? [],
      });
    }

    // 12. EXCLUSÃO DE CONTA (LGPD)
    if (action === 'delete_account') {
      await c.env.DB.prepare(`DELETE FROM students WHERE id = ?`).bind(student.id).run();
      return c.json({ success: true, message: 'Conta e dados excluídos permanentemente (LGPD).' });
    }

    return c.json({ success: false, error: `Ação desconhecida: ${action}` }, 400);
  });
}
