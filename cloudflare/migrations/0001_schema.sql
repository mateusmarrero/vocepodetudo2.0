-- =============================================================================
-- Portal Você Pode Tudo (VCPDTD) — Schema Completo para Cloudflare D1 (SQLite)
-- Consolidado a partir de database.sql + tabelas dinâmicas e ALTERs de api/*.php
-- Total: 16 tabelas + índices otimizados
-- Fuso padrão dos timestamps: Horário de Brasília (UTC-3)
-- =============================================================================

PRAGMA foreign_keys = ON;

-- 1. Administradores e Usuários com Acesso ao Painel
CREATE TABLE IF NOT EXISTS admin_users (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  username TEXT NOT NULL UNIQUE,
  full_name TEXT NULL,
  email TEXT NULL,
  password_hash TEXT NOT NULL,
  role TEXT NOT NULL DEFAULT 'viewer',
  permissions TEXT NULL,
  is_active INTEGER NOT NULL DEFAULT 1,
  expires_at TEXT NULL,
  must_change_password INTEGER NOT NULL DEFAULT 0,
  token_version INTEGER NOT NULL DEFAULT 1,
  notes TEXT NULL,
  totp_secret TEXT NULL,
  totp_enabled INTEGER NOT NULL DEFAULT 0,
  last_login_at TEXT NULL,
  last_login_ip TEXT NULL,
  created_by TEXT NULL,
  created_at TEXT DEFAULT (datetime('now', '-3 hours')),
  updated_at TEXT DEFAULT (datetime('now', '-3 hours'))
);

-- 2. Cursos Oficiais
CREATE TABLE IF NOT EXISTS courses (
  id TEXT PRIMARY KEY,
  title TEXT NOT NULL,
  provider TEXT NOT NULL,
  provider_tag TEXT NULL,
  provider_color TEXT NULL,
  category TEXT NOT NULL,
  description TEXT NULL,
  url TEXT NOT NULL,
  workload_hours INTEGER NOT NULL DEFAULT 10,
  has_free_certificate INTEGER NOT NULL DEFAULT 1,
  certificate_note TEXT NULL,
  level TEXT DEFAULT 'Iniciante',
  tags TEXT NULL,
  featured INTEGER DEFAULT 0,
  rating REAL DEFAULT 5.0,
  reviews_count INTEGER DEFAULT 1,
  is_active INTEGER DEFAULT 1,
  created_at TEXT DEFAULT (datetime('now', '-3 hours'))
);
CREATE INDEX IF NOT EXISTS idx_courses_category ON courses (category);
CREATE INDEX IF NOT EXISTS idx_courses_provider ON courses (provider);
CREATE INDEX IF NOT EXISTS idx_courses_is_active ON courses (is_active);
CREATE INDEX IF NOT EXISTS idx_courses_featured ON courses (featured);

-- 3. Alunos Cadastrados
CREATE TABLE IF NOT EXISTS students (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  name TEXT NOT NULL,
  email TEXT NOT NULL UNIQUE,
  phone TEXT NULL,
  password_hash TEXT NOT NULL,
  is_active INTEGER NOT NULL DEFAULT 1,
  avatar_color TEXT DEFAULT '#002776',
  goal TEXT DEFAULT 'primeiro_emprego',
  device_preference TEXT DEFAULT 'ambos',
  weekly_hours TEXT DEFAULT '5-10h',
  created_at TEXT DEFAULT (datetime('now', '-3 hours')),
  last_login_at TEXT NULL
);
CREATE INDEX IF NOT EXISTS idx_students_email ON students (email);

-- 4. Histórico de Testes Vocacionais dos Alunos
CREATE TABLE IF NOT EXISTS student_career_tests (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  student_id INTEGER NOT NULL,
  primary_area TEXT NOT NULL,
  secondary_area TEXT NULL,
  scores_json TEXT NOT NULL,
  recommended_track TEXT NULL,
  created_at TEXT DEFAULT (datetime('now', '-3 hours')),
  FOREIGN KEY (student_id) REFERENCES students (id) ON DELETE CASCADE
);
CREATE INDEX IF NOT EXISTS idx_student_test ON student_career_tests (student_id, created_at);

-- 5. Cursos Acompanhados, Em Andamento e Certificados dos Alunos
CREATE TABLE IF NOT EXISTS student_courses (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  student_id INTEGER NOT NULL,
  course_id TEXT NOT NULL,
  status TEXT DEFAULT 'saved' CHECK (status IN ('saved', 'in_progress', 'completed')),
  workload_hours INTEGER DEFAULT 10,
  started_at TEXT DEFAULT (datetime('now', '-3 hours')),
  completed_at TEXT NULL,
  certificate_url TEXT NULL,
  created_at TEXT DEFAULT (datetime('now', '-3 hours')),
  FOREIGN KEY (student_id) REFERENCES students (id) ON DELETE CASCADE,
  FOREIGN KEY (course_id) REFERENCES courses (id) ON DELETE CASCADE,
  UNIQUE (student_id, course_id)
);
CREATE INDEX IF NOT EXISTS idx_student_status ON student_courses (student_id, status);

-- 6. Métricas & Controle de Acessos (Analytics)
CREATE TABLE IF NOT EXISTS analytics_events (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  event_type TEXT NOT NULL,
  course_id TEXT NULL,
  course_title TEXT NULL,
  course_provider TEXT NULL,
  city TEXT NULL,
  region TEXT NULL,
  country TEXT DEFAULT 'Brasil',
  created_at TEXT DEFAULT (datetime('now', '-3 hours'))
);
CREATE INDEX IF NOT EXISTS idx_analytics_event_type ON analytics_events (event_type);
CREATE INDEX IF NOT EXISTS idx_analytics_region ON analytics_events (region);
CREATE INDEX IF NOT EXISTS idx_analytics_country ON analytics_events (country);
CREATE INDEX IF NOT EXISTS idx_analytics_course_id ON analytics_events (course_id);
CREATE INDEX IF NOT EXISTS idx_analytics_created_at ON analytics_events (created_at);

-- 7. Currículos Gerados pelos Usuários
CREATE TABLE IF NOT EXISTS generated_resumes (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  student_id INTEGER NULL,
  candidate_name TEXT NOT NULL,
  candidate_email TEXT NULL,
  candidate_phone TEXT NULL,
  candidate_city TEXT NULL,
  candidate_state TEXT NULL,
  target_role TEXT NULL,
  template_id TEXT NOT NULL DEFAULT 'moderno',
  has_photo INTEGER DEFAULT 0,
  resume_data TEXT NOT NULL,
  downloads_count INTEGER DEFAULT 1,
  ip_address TEXT NULL,
  created_at TEXT DEFAULT (datetime('now', '-3 hours')),
  updated_at TEXT DEFAULT (datetime('now', '-3 hours'))
);
CREATE INDEX IF NOT EXISTS idx_resumes_created_at ON generated_resumes (created_at);
CREATE INDEX IF NOT EXISTS idx_resumes_candidate_name ON generated_resumes (candidate_name);
CREATE INDEX IF NOT EXISTS idx_resumes_candidate_email ON generated_resumes (candidate_email);
CREATE INDEX IF NOT EXISTS idx_resumes_target_role ON generated_resumes (target_role);
CREATE INDEX IF NOT EXISTS idx_resumes_template_id ON generated_resumes (template_id);
CREATE INDEX IF NOT EXISTS idx_resumes_student_id ON generated_resumes (student_id);

-- 8. Vagas e Oportunidades de Emprego
CREATE TABLE IF NOT EXISTS job_vacancies (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  title TEXT NOT NULL,
  company TEXT NOT NULL,
  company_logo TEXT NULL,
  type TEXT NOT NULL DEFAULT 'estagio' CHECK (type IN ('estagio', 'jovem_aprendiz', 'junior', 'trainee', 'outro')),
  modality TEXT NOT NULL DEFAULT 'remoto' CHECK (modality IN ('remoto', 'hibrido', 'presencial')),
  area TEXT NOT NULL DEFAULT 'tecnologia',
  state TEXT NOT NULL DEFAULT 'BR',
  city TEXT NULL,
  salary TEXT NULL,
  description TEXT NOT NULL,
  requirements TEXT NOT NULL,
  benefits TEXT NULL,
  apply_url TEXT NOT NULL,
  source_name TEXT DEFAULT 'Oficial',
  deadline TEXT NULL,
  is_active INTEGER NOT NULL DEFAULT 1,
  views_count INTEGER NOT NULL DEFAULT 0,
  clicks_count INTEGER NOT NULL DEFAULT 0,
  created_at TEXT DEFAULT (datetime('now', '-3 hours')),
  updated_at TEXT DEFAULT (datetime('now', '-3 hours'))
);
CREATE INDEX IF NOT EXISTS idx_job_type ON job_vacancies (type);
CREATE INDEX IF NOT EXISTS idx_job_modality ON job_vacancies (modality);
CREATE INDEX IF NOT EXISTS idx_job_area ON job_vacancies (area);
CREATE INDEX IF NOT EXISTS idx_job_state ON job_vacancies (state);
CREATE INDEX IF NOT EXISTS idx_job_active ON job_vacancies (is_active);
CREATE INDEX IF NOT EXISTS idx_job_created ON job_vacancies (created_at);

-- 9. Artigos do Blog
CREATE TABLE IF NOT EXISTS blog_posts (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  slug TEXT NOT NULL UNIQUE,
  title TEXT NOT NULL,
  category TEXT NOT NULL DEFAULT 'carreira',
  excerpt TEXT NOT NULL,
  content TEXT NOT NULL,
  author TEXT NOT NULL DEFAULT 'Equipe Você Pode Tudo',
  read_time_minutes INTEGER NOT NULL DEFAULT 5,
  cover_image TEXT NULL,
  tags TEXT NULL,
  views_count INTEGER NOT NULL DEFAULT 0,
  is_published INTEGER NOT NULL DEFAULT 1,
  show_in_pcd INTEGER NOT NULL DEFAULT 0,
  created_at TEXT DEFAULT (datetime('now', '-3 hours')),
  updated_at TEXT DEFAULT (datetime('now', '-3 hours'))
);
CREATE INDEX IF NOT EXISTS idx_blog_category ON blog_posts (category);
CREATE INDEX IF NOT EXISTS idx_blog_published ON blog_posts (is_published);
CREATE INDEX IF NOT EXISTS idx_blog_created ON blog_posts (created_at);
CREATE INDEX IF NOT EXISTS idx_blog_views ON blog_posts (views_count);

-- 10. Histórico de Slugs do Blog (Redirects 301)
CREATE TABLE IF NOT EXISTS blog_slug_history (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  post_id INTEGER NOT NULL,
  old_slug TEXT NOT NULL UNIQUE,
  created_at TEXT DEFAULT (datetime('now', '-3 hours')),
  FOREIGN KEY (post_id) REFERENCES blog_posts (id) ON DELETE CASCADE
);
CREATE INDEX IF NOT EXISTS idx_slug_hist_post ON blog_slug_history (post_id);

-- 11. Logs de Auditoria Administrativa
CREATE TABLE IF NOT EXISTS admin_audit_logs (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  admin_username TEXT NOT NULL,
  action TEXT NOT NULL,
  details TEXT NULL,
  ip_address TEXT NULL,
  user_agent TEXT NULL,
  created_at TEXT DEFAULT (datetime('now', '-3 hours'))
);
CREATE INDEX IF NOT EXISTS idx_audit_admin_username ON admin_audit_logs (admin_username);
CREATE INDEX IF NOT EXISTS idx_audit_action ON admin_audit_logs (action);
CREATE INDEX IF NOT EXISTS idx_audit_created_at ON admin_audit_logs (created_at);

-- 12. Banners de Parceiros
CREATE TABLE IF NOT EXISTS partner_banners (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  title TEXT NOT NULL,
  advertiser TEXT NOT NULL,
  image_url TEXT NOT NULL,
  target_url TEXT NOT NULL,
  position TEXT DEFAULT 'home_top' CHECK (position IN ('home_top', 'sidebar', 'footer', 'course_card')),
  status TEXT DEFAULT 'active' CHECK (status IN ('active', 'paused')),
  start_date TEXT NULL,
  end_date TEXT NULL,
  impressions INTEGER DEFAULT 0,
  clicks INTEGER DEFAULT 0,
  created_at TEXT DEFAULT (datetime('now', '-3 hours'))
);
CREATE INDEX IF NOT EXISTS idx_banners_position_status ON partner_banners (position, status);

-- 13. Assinantes da Newsletter
CREATE TABLE IF NOT EXISTS newsletter_subscribers (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  email TEXT NOT NULL UNIQUE,
  name TEXT NULL,
  source_page TEXT DEFAULT 'home',
  ip_address TEXT NULL,
  is_active INTEGER DEFAULT 1,
  consent_version TEXT NULL,
  consent_timestamp TEXT NULL,
  created_at TEXT DEFAULT (datetime('now', '-3 hours'))
);
CREATE INDEX IF NOT EXISTS idx_newsletter_email ON newsletter_subscribers (email);
CREATE INDEX IF NOT EXISTS idx_newsletter_active ON newsletter_subscribers (is_active);
CREATE INDEX IF NOT EXISTS idx_newsletter_created ON newsletter_subscribers (created_at);

-- 14. Inscrições Web Push
CREATE TABLE IF NOT EXISTS push_subscriptions (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  endpoint TEXT NOT NULL,
  endpoint_hash TEXT NOT NULL UNIQUE,
  keys_p256dh TEXT NULL,
  keys_auth TEXT NULL,
  user_agent TEXT NULL,
  ip_address TEXT NULL,
  is_active INTEGER DEFAULT 1,
  created_at TEXT DEFAULT (datetime('now', '-3 hours'))
);
CREATE INDEX IF NOT EXISTS idx_push_endpoint_hash ON push_subscriptions (endpoint_hash);
CREATE INDEX IF NOT EXISTS idx_push_active ON push_subscriptions (is_active);

-- 15. Histórico de Notificações Web Push
CREATE TABLE IF NOT EXISTS push_notifications_history (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  title TEXT NOT NULL,
  body TEXT NOT NULL,
  url TEXT NOT NULL,
  sent_count INTEGER DEFAULT 0,
  created_at TEXT DEFAULT (datetime('now', '-3 hours'))
);

-- 16. Avaliações de Cursos
CREATE TABLE IF NOT EXISTS course_ratings (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  course_id TEXT NOT NULL,
  rating INTEGER NOT NULL CHECK (rating BETWEEN 1 AND 5),
  comment TEXT NULL,
  student_name TEXT NULL,
  status TEXT DEFAULT 'aprovado' CHECK (status IN ('aprovado', 'pendente', 'rejeitado')),
  ip_address TEXT NULL,
  user_token TEXT NULL,
  created_at TEXT DEFAULT (datetime('now', '-3 hours'))
);
CREATE INDEX IF NOT EXISTS idx_ratings_course_id ON course_ratings (course_id);
CREATE INDEX IF NOT EXISTS idx_ratings_rating ON course_ratings (rating);
CREATE INDEX IF NOT EXISTS idx_ratings_status ON course_ratings (status);
