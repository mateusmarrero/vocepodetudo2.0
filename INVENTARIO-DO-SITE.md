# INVENTÁRIO DO SITE — Você Pode Tudo (`vocepodetudo.com`)

> Documento gerado em modo somente leitura a partir do código-fonte, configurações, banco de dados e documentação do repositório (`v5.39.0`). Nenhum arquivo de código existente foi alterado e nenhum segredo ou valor de variável de ambiente foi exposto.

---

## 1. IDENTIDADE E OBJETIVO

- **Nome do site:** Você Pode Tudo (`Você Pode Tudo — Cursos Gratuitos e Currículo`) — `manifest.json`, `package.json`, `index.html`.
- **Domínio oficial:** `https://vocepodetudo.com` (com redirecionamento 301 de `www.vocepodetudo.com` e URLs `.html` para URLs amigáveis sem extensão em `.htaccess`). Há referência legada de desenvolvimento para `https://vocepodetudo.netlify.app` em `README.md`.
- **Objetivo principal:** Portal editorial/conteúdo monetizado por **Google AdSense** (curadoria gratuita de cursos online com certificado, blog de empregabilidade, mural de vagas e ferramentas gratuitas de carreira/acadêmicas).
- **Público-alvo:** Estudantes, jovens em busca do primeiro emprego/Jovem Aprendiz, trabalhadores em requalificação profissional, concurseiros, universitários e Pessoas com Deficiência (PcD — editoria e parceria *Já Te Contaram PcD?*). (`README.md`, `llms.txt`, `ja-te-contaram-pcd.html`).

### Páginas e Rotas Existentes (`.htaccess` + arquivos na raiz)

#### Páginas principais e dinâmicas
- `/` (`index.html`, `/index.html` redireciona 301 para `/`) — Página inicial e catálogo de cursos.
- `/curso/<id>` (`curso.php?id=$1`; `/cursos/<id>` redireciona 301 para `/curso/<id>`; `/?curso=<id>` redireciona 301 para `/curso/<id>`) — Página individual SSR de curso.
- `/blog` (`blog.php`; `blog.html` é fallback estático) — Portal do blog e listagem de artigos.
- `/artigo/<slug>` (`artigo.php?slug=$1`; `/blog/<slug>` e `/blog?artigo=<slug>` redirecionam 301 para `/artigo/<slug>`) — Página individual SSR de artigo.
- `/vagas` (`vagas.html`) — Mural de vagas de emprego, estágio e Jovem Aprendiz.
- `/vaga/<id>` (`vaga.php?id=$1`) — Página individual SSR de vaga.
- `/vagas-jovem-aprendiz-2026` (`vagas-jovem-aprendiz-2026.html`) — Guia e vagas Jovem Aprendiz 2026.
- `/painel-gestao` e `/gestao-interna` (`admin.html`) — Painel administrativo (bloqueado em `robots.txt`).
- `/404.html` — Página personalizada de erro 404 (`ErrorDocument 404 /404.html`).

#### Trilhas temáticas de cursos (landing pages estáticas)
- `/cursos-gratis-ia` (`cursos-gratis-ia.html`)
- `/cursos-gratis-programacao` (`cursos-gratis-programacao.html`)
- `/cursos-gratis-excel` (`cursos-gratis-excel.html`)
- `/cursos-gratis-informatica` (`cursos-gratis-informatica.html`)
- `/cursos-gratis-administracao` (`cursos-gratis-administracao.html`)
- `/cursos-gratis-ingles` (`cursos-gratis-ingles.html`)

#### Ferramentas gratuitas e área PcD
- `/curriculo` (`curriculo.html`; `/criar-curriculo` redireciona 301) — Criador de Currículo ATS em PDF.
- `/simulador-entrevista` (`simulador-entrevista.html`) — Simulador de Entrevista STAR.
- `/calculadora-trabalhista` (`calculadora-trabalhista.html`) — Calculadora Trabalhista CLT.
- `/teste-vocacional` (`teste-vocacional.html`) — Teste Vocacional / Quiz de Carreira.
- `/central-academica` (`central-academica.html`) — Hub de ferramentas acadêmicas.
- `/gerador-referencias-abnt` (`gerador-referencias-abnt.html`) — Gerador de Referências ABNT NBR 6023.
- `/assistente-curriculo-lattes` (`assistente-curriculo-lattes.html`) — Assistente de Currículo Lattes.
- `/downloads` (`downloads.html`; `/materiais-gratuitos` e `/download` redirecionam 301; `materiais-gratuitos.html` mantido no disco).
- `/ja-te-contaram-pcd` (`ja-te-contaram-pcd.html`; `/pcd`, `/jatecontarampcd`, `/ja-te-contaram` redirecionam 301).
- `/ja-te-contaram-pcd-empresas` (`ja-te-contaram-pcd-empresas.html`).

#### Institucionais, produto, feeds e jurídico
- `/sobre` (`sobre.html`)
- `/contato` (`contato.html`)
- `/como-funciona` (`como-funciona.html`)
- `/recursos` (`recursos.html`; `/todos-os-recursos` redireciona 301)
- `/central-de-ajuda` (`central-de-ajuda.html`; `/ajuda` redireciona 301)
- `/parcerias` (`parcerias.html`)
- `/midia-kit` (`midia-kit.html`; `/media-kit`, `/anuncie`, `/publicidade` redirecionam 301)
- `/funcionalidades` (`funcionalidades.html`) e `/planos` (`planos.html`; `/planos-e-precos` redireciona 301)
- `/politica-privacidade` (`politica-privacidade.html`; `/privacidade` redireciona 301)
- `/termos-de-uso` (`termos-de-uso.html`; `/termos`, `/termos-de-servico` redirecionam 301; `termos-de-servico.html` mantido no disco)
- `/politica-de-cookies` (`politica-de-cookies.html`; `/cookies` redireciona 301)
- `/exclusao-de-dados` (`exclusao-de-dados.html`)
- `/lgpd` (`lgpd.html`)
- `/politica-editorial` (`politica-editorial.html`)
- `/sitemap.xml` (reescrito para `sitemap.php`), `/rss.xml` (reescrito para `api/rss.php`), `/robots.txt`, `/ads.txt`, `/llms.txt`, `/.well-known/security.txt`, `/.well-known/assetlinks.json`.

---

## 2. TECNOLOGIA

- **Linguagens:** HTML5, CSS3, JavaScript (ES6+ modular e vanilla no frontend; Node.js v24 em scripts CLI) e PHP 8.5 (`declare(strict_types=1)` nos módulos novos de API). (`api/*.php`, `package.json`, `.htaccess`).
- **Estilização / Framework CSS:** Tailwind CSS `^3.4.19` compilado localmente (`src/tailwind.input.css` -> `src/tailwind.css --minify`, `tailwind.config.js`) + CSS customizado (`src/style.css`, `src/curriculo.css`). (`package.json`, `tailwind.config.js`).
- **Banco de Dados:** MySQL / MariaDB via PDO (`tryGetDBConnection()` em `api/config.php`; schema em `database.sql` + migrações `ALTER TABLE` idempotentes em `api/permissions.php`, `api/student.php`, etc.), com contingência resiliente automática em arquivos JSON locais (`api/cache_*.json` e `api/seed_*.json`) caso o PDO não esteja disponível.
- **Hospedagem, CDN e DNS:**
  - Produção: Hospedagem compartilhada **StackCP / 20i** (Apache + PHP 8.5 + MySQL + StackMail) com deploy via FTP (`scripts/deploy_ftp.js`, `public_html/`). (`docs/OPERADORES_E_DPAS.md`, `.htaccess`).
  - CDN / DNS / WAF: **Cloudflare**. (`docs/OPERADORES_E_DPAS.md`).
  - Arquivos legados de configuração estática Netlify ainda presentes no repositório: `netlify.toml` e `_headers`.
- **PWA e App Mobile:**
  - Service Worker (`sw.js`, versão `vocepodetudo-pwa-v5.39.0`) e `manifest.json`.
  - Projeto Android nativo/TWA em `android_native_app/` (`build.gradle`, `app/`, `gradle.properties`) e APK compilado na raiz (`vocepodetudo.apk`, `vocepodetudo.apk.idsig`, `assetlinks.json`, `.well-known/assetlinks.json`).
- **Ferramentas de Build, Testes e Deploy (`package.json`, `.github/workflows/security-check.yml`):**
  - `npm start` (`npx serve .`)
  - `npm run build:css` (`tailwindcss -i ./src/tailwind.input.css -o ./src/tailwind.css --minify`)
  - `npm run test:security` (`node scripts/test_p0_security.js`)
  - `npm run deploy` (`node scripts/deploy_ftp.js` — executa `test_p0_security.js` como gate obrigatório antes do upload FTP).

### Dependências Principais e Versões
- **DevDependencies (`package.json`):**
  - `tailwindcss`: `^3.4.19` (MIT)
  - `basic-ftp`: `^6.2.3` (MIT)
- **Bibliotecas via CDN (`docs/LICENCAS_TERCEIROS.md`, HTMLs/`admin.html`):**
  - `Lucide Icons`: `0.344.0` (ISC, com SRI `integrity="sha384-..."`)
  - `Chart.js`: `4.4.7` (MIT — `admin.html`, `index.html`)
  - `html2pdf.js`: `0.10.1` (MIT — `curriculo.html`, `simulador-entrevista.html`)
  - `Google Fonts`: `Plus Jakarta Sans` (OFL)
  - `VLibras`: `vlibras.gov.br` (Software Público Brasileiro)

### Variáveis de Ambiente e Constantes de Configuração (somente NOMES)
- **`.env.example` / `scripts/ftp_config.js`:** `FTP_HOST`, `FTP_USER`, `FTP_PASSWORD`, `DB_HOST`, `DB_NAME`, `DB_USER`, `DB_PASS`, `JWT_SECRET`, `JWT_STUDENT_SECRET`, `CRON_SECRET_JOBS`, `CRON_SECRET_COURSES`, `CRON_SECRET_LINKS`, `CRON_SECRET_SOCIAL`, `GOOGLE_CLIENT_ID`.
- **`api/config.php` (`define` e `vptSecret` / `getenv`):** `DB_HOST`, `DB_NAME`, `DB_USER`, `DB_PASS`, `DB_CHARSET`, `JWT_SECRET`, `JWT_STUDENT_SECRET`, `DATA_ENCRYPTION_KEY`, `CRON_SECRET_JOBS`, `CRON_SECRET_COURSES`, `CRON_SECRET_LINKS`, `CRON_SECRET_SOCIAL`, `CRON_SECRET_BACKUP`, `CRON_SECRET_RETENTION`, `TOKEN_EXPIRATION_SECONDS`, `VPT_ENV`.
- **`.env` e `api/secrets.php`:** Arquivos locais privados ignorados pelo `.gitignore` e bloqueados no servidor via `.htaccess` (valores não inspecionados).
- **`api/secrets.example.php`:** Arquivo de exemplo presente na pasta `api/`, sem `define()` preenchidos.

---

## 3. FUNCIONALIDADES IMPLANTADAS

- **Catálogo de Cursos, Busca Multi-Palavra e Filtros (`index.html`, `src/app.js`, `api/courses.php`):**
  - Busca normalizada sem acentos com correspondência AND por múltiplas palavras e ranqueamento por relevância (`normalizeSearchText`, `scoreCourseSearchMatch` em `src/app.js`).
  - Filtros por categoria, instituição (55 instituições canônicas via `api/institutions.json`), carga horária, certificado gratuito/pago/ouvinte, busca por URL (`?q=`, `?categoria=`, `?trilha=`, `?view=tracks`) e 8 trilhas guiadas.
- **Páginas Individuais de Cursos SSR (`curso.php`, `api/cache_course_details.json`, `src/data/course_details.js`):**
  - Renderiza detalhes completos em `/curso/<id>`, ementa verificada módulo a módulo (ou aviso com link para o site da instituição quando `!hasVerifiedSyllabus`), status unificado de certificado (`free`, `paid_optional`, `none`), avaliações (`api/ratings.php`) e link externo de matrícula.
- **Blog Editorial SSR e Leitura (`blog.php`, `artigo.php`, `src/blog.js`, `api/blog.php`):**
  - Listagem com filtro por categoria, busca, data `<time>` de publicação, contagem de cliques (ocultando 0 cliques e corrigindo singular `1 clique`), sumário dinâmico clicável, indicação de conteúdo patrocinado (`is_sponsored` + `rel="sponsored"`) e fallback de capa `onerror`.
- **Mural de Vagas e Páginas de Vaga (`vagas.html`, `vaga.php`, `src/vagas.js`, `api/jobs.php`, `api/jobs_sync.php`):**
  - Listagem filtrável por estado, modalidade, área e tipo (CLT, Estágio, Jovem Aprendiz, PcD) e páginas individuais `/vaga/<id>` com JSON-LD `JobPosting`.
- **Área do Aluno & Autenticação Google OAuth (`index.html`, `src/app.js`, `api/student.php`):**
  - Cadastro/login próprio e Google Identity Services (`GOOGLE_CLIENT_ID`), cursos salvos/em andamento, histórico do teste vocacional, edição de perfil (`update_profile`), exportação de dados (`export_my_data`) e exclusão de conta (`delete_account`).
- **Criador de Currículo ATS (`curriculo.html`, `src/curriculo.js`, `api/resumes.php`):**
  - Geração local de currículo em PDF (`html2pdf.js`) com modelo otimizado para ATS, opt-in explícito (`consentJobMatching`) antes de persistir no servidor para indicação de vagas, e autoatendimento de exclusão (`delete_mine`).
- **Ferramentas Interativas Client-Side:**
  - **Simulador de Entrevista STAR** (`simulador-entrevista.html`, `src/simulador.js`), **Calculadora Trabalhista CLT** (`calculadora-trabalhista.html`, `src/calculadora.js`), **Teste Vocacional** (`teste-vocacional.html`, `src/teste-vocacional.js`, `src/data/career_quiz.js`), **Gerador de Referências ABNT** (`gerador-referencias-abnt.html`) e **Assistente Lattes** (`assistente-curriculo-lattes.html`). Todas rodam localmente no navegador (`docs/OPERADORES_E_DPAS.md`).
- **Painel Administrativo com RBAC Granular (`admin.html`, `src/admin.js`, `src/admin/*.js`, `api/auth.php`, `api/permissions.php`, `api/admin_users.php`):**
  - Gestão de cursos, curadoria (`api/curation.php`, `api/courses_sync.php`, `api/check_course_links.php`), blog (`src/admin/blog.js`), vagas, alunos (`api/admin_students.php`), currículos, banners (`api/banners.php`), avisos globais (`api/announcement.php`), newsletter (`api/newsletter.php`), push web (`api/push.php`), avaliações (`api/ratings.php`), auto-post em redes sociais (`api/social_autopost.php`), logs de auditoria (`api/audit_logs.php`), backups (`api/backup.php`) e usuários/2FA TOTP.
- **Contato, Newsletter e Push Notifications (`contato.html`, `api/contact.php`, `api/newsletter.php`, `api/push.php`, `sw.js`):**
  - Formulário de contato com rate limiting, inscrição em newsletter com descadastro e notificações push PWA.

---

## 4. CONTEÚDO E DADOS

- **Armazenamento e Exibição:** Arquitetura híbrida **MySQL (PDO) + JSON estático/cache + módulo JS**. `api/courses.php` consulta a tabela `courses` no MySQL, enriquece/sincroniza de forma idempotente com `api/cache_courses.json` e `api/institutions.json`, e possui fallback automático para JSON quando sem banco. Frontend também consome `src/data/courses.js` e `src/data/course_details.js`.
- **Tabelas MySQL (`database.sql` + `api/permissions.php` / `api/cron_backup.php`):**
  - `admin_users`, `courses`, `students`, `student_career_tests`, `student_courses`, `analytics_events`, `generated_resumes`, `job_vacancies`, `blog_posts`, `blog_slug_history` (e tabelas criadas dinamicamente como `course_ratings`, `admin_audit_logs`, `newsletter_subscribers`).
- **Estruturas e Contagens Reais dos Datasets:**
  - **Cursos (`api/seed_courses.json` / `api/cache_courses.json` — 538 cursos; 527 com certificado gratuito; 6 pago/opcional; 5 sem certificado):**
    `id`, `title`, `provider`, `institutionId`, `providerTag`, `providerColor`, `category`, `categoryName`, `description`, `url`, `workloadHours`, `hasFreeCertificate`, `certificateStatus` (`free` | `paid_optional` | `none`), `certificateNote`, `level`, `tags`, `featured`, `rating`, `reviewsCount`, `isActive`, `icon`, `imageUrl`, `curator`.
  - **Detalhes de Cursos (`api/cache_course_details.json` — 538 entradas):**
    `syllabus`, `learningOutcomes`, `passingScore`, `minEducation`, `targetAudience`, `methodology`, `certification`, `resumeTips`, `providerProfile`, `faqs`, `hasVerifiedSyllabus`.
  - **Instituições (`api/institutions.json` — 55 instituições canônicas):**
    `id`, `name`, `aliases`, `courseCount`.
  - **Artigos do Blog (`api/seed_blog.json` / `api/cache_blog.json` — 182 artigos cadastrados):**
    `id`, `slug`, `title`, `category`, `excerpt`, `content`, `author`, `read_time_minutes`, `cover_image`, `tags`, `views_count`, `is_published`, `created_at` (além de `is_sponsored` tratado em `artigo.php`).
  - **Vagas (`api/seed_jobs.json` / `api/cache_jobs.json` — 59 vagas):**
    `id`, `title`, `company`, `company_logo`, `type`, `modality`, `area`, `state`, `city`, `salary`, `description`, `requirements`, `benefits`, `apply_url`, `source_name`, `deadline`, `is_active`, `views_count`, `clicks_count`, `created_at`.
  - **Avisos Globais (`api/cache_announcement.json`) e Banners (`api/cache_banners.json` — 0 itens ativos).**
- **Contadores, Categorias, Filtros e Ordenações:**
  - Contadores sincronizados entre Home, Blog e API: `538` cursos, `527` certificados gratuitos, `55` instituições (`index.html`, `src/app.js`, `blog.php`).
  - 17 categorias normalizadas em `api/courses.php` (`tecnologia`, `ia`, `nuvem`, `profissionalizacao`, `gestao`, `negocios`, `empreendedorismo`, `financas`, `produtividade`, `saude`, `educacao`, `acessibilidade`, `artes`, `idiomas`, `concursos`, `agro`, `outros`).
  - Ordenação padrão no backend (`api/courses.php`): `featured DESC, rating DESC, id DESC`; no frontend (`src/app.js`): relevância de busca quando há termo ativo, destaques/avaliação nos demais casos.

---

## 5. SEO E MONETIZAÇÃO

- **Meta Tags, Open Graph, Twitter Cards e Canonical:** Presentes em `index.html`, `curso.php`, `blog.php`, `artigo.php`, `vaga.php`, `vagas.html`, `curriculo.html` e páginas institucionais/legais (`og:type`, `og:url`, `og:title`, `og:description`, `og:image` `1200x630`, `twitter:card=summary_large_image`, `<link rel="canonical">`).
- **Dados Estruturados (JSON-LD Schema.org):**
  - `index.html`: `WebSite` (`SearchAction`), `EducationalOrganization`, `ItemList`.
  - `curso.php`: `Course`, `BreadcrumbList`, `FAQPage`.
  - `artigo.php` / `blog.php`: `Article` / `Blog`, `BreadcrumbList`.
  - `vaga.php`: `JobPosting` (com `baseSalary` e `postalCode` tratados).
  - Páginas legais: `WebPage`.
- **Sitemap, Robots e LLMs:**
  - `sitemap.php` (servido como `/sitemap.xml` via `.htaccess`, omitindo artigos agendados no futuro) + `sitemap.xml` estático.
  - `robots.txt`: libera `Googlebot`, `Mediapartners-Google`, `Google-Display-Ads-Bot`, `Google-Extended`, `GPTBot`, `OAI-SearchBot`, `PerplexityBot`, `ClaudeBot`; bloqueia `/api/`, `/backups/`, `/curadoria_pendente/`, `/scratch/`, `/.git/`, `/admin.html`, `/painel-gestao`, `/gestao-interna`.
  - `llms.txt`: resumo estruturado de páginas e ferramentas para rastreadores de IA.
- **Monetização (Google AdSense e Mídia Kit):**
  - `ads.txt`: `google.com, pub-9421145457118515, DIRECT, f08c47fec0942fa0`.
  - Script AdSense (`googlesyndication.com`) presente nas páginas públicas de conteúdo (`index.html`, `curso.php`, `blog.php`, `artigo.php`, `vaga.php`, `vagas.html`, `curriculo.html`), e **explicitamente desativado** nas páginas jurídicas (`politica-privacidade.html`, `termos-de-uso.html`).
  - `midia-kit.html`: página comercial/mídia kit (sem coluna enganosa de "Planos e Preços" nos rodapés do blog/vagas/currículo após a Fase 4).
  - Suporte a publiposts transparentes (`is_sponsored` e `rel="sponsored"` em `artigo.php`).
- **Analytics e Medição:**
  - `src/analytics.js`: wrapper GA4 (`window.VCPD_GA_ID || 'G-XXXXXXXXXX'` — placeholder caso `VCPD_GA_ID` não seja injetado) com `anonymize_ip: true` e `vcpdTrackEvent` (eventos `download_apk`, `download_material`).
  - `api/analytics.php` + tabela `analytics_events`: telemetria própria de visualizações/cliques.
  - CSP em `.htaccess` também autoriza `static.cloudflareinsights.com` e `googletagmanager.com`.

---

## 6. SEGURANÇA

- **Autenticação & Controle de Acesso (`api/auth.php`, `api/student.php`, `api/permissions.php`, `api/config.php`):**
  - Tokens JWT HMAC-SHA256 com `token_version` para revogação global de sessões (`admin_users`) e expiração (`TOKEN_EXPIRATION_SECONDS`).
  - RBAC granular em 18 módulos (`overview`, `mediakit`, `seo`, `banners`, `courses`, `curation`, `blog`, `quiz`, `students`, `jobs`, `resumes`, `announcement`, `newsletter`, `push`, `social`, `messages`, `ratings`, `audit`, `system`, `users`) via `requireAdminPermission()`.
  - Suporte a **2FA TOTP** para administradores com segredo criptografado em AES-256-GCM.
  - Alunos: e-mail/senha ou Google OAuth verificado criptograficamente via API do Google (`GOOGLE_CLIENT_ID`), sem fallback inseguro (`test_p0_security.js` Teste 09).
- **Hashing de Senhas & Criptografia (`api/auth.php`, `api/student.php`, `api/config.php`):**
  - Senhas com `password_hash(..., PASSWORD_BCRYPT)` e `password_verify()`.
  - Dados sensíveis internos (segredos TOTP 2FA e tokens OAuth de redes sociais) criptografados em repouso com **AES-256-GCM** (`vptEncryptSecret` / `vptDecryptSecret` usando `DATA_ENCRYPTION_KEY`).
- **HTTPS/TLS & Headers de Segurança (`.htaccess`, `netlify.toml`, `_headers`):**
  - Redirecionamento 301 obrigatório HTTP → HTTPS e `www` → raiz em `.htaccess`.
  - `Strict-Transport-Security: max-age=63072000; includeSubDomains; preload`
  - `X-Content-Type-Options: nosniff`, `X-Frame-Options: SAMEORIGIN`, `Referrer-Policy: strict-origin-when-cross-origin`, `Permissions-Policy`, `X-Permitted-Cross-Domain-Policies: none`, `Cross-Origin-Opener-Policy: same-origin-allow-popups`.
  - `Content-Security-Policy` restritiva (sem `'unsafe-eval'`).
- **Cookies, CSRF e XSS:**
  - Cookies de sessão emitidos por `vptSetAuthCookies()` com flags `HttpOnly`, `Secure` e `SameSite=Lax`.
  - Proteção Double-Submit CSRF (`X-CSRF-Token` vs cookie `vpt_csrf_token`) validada em `requireAdmin()` e `requireStudentAuth()`.
  - Sanitização de saída HTML (`escapeHTML()`) e URLs (`sanitizeUrl()`) no frontend (`src/app.js`, etc.).
- **SQL Injection, SSRF, CSV Injection e Rate Limiting:**
  - Queries MySQL parametrizadas via PDO prepared statements (`api/*.php`).
  - Anti-SSRF bloqueando localhost, RFC 1918 (`10.x`, `172.16.x`, `192.168.x`), `169.254.x.x` e esquemas não-HTTP (`test_p0_security.js` Testes 02–06).
  - Anti-CSV Injection escapando `=`, `+`, `-`, `@` com apóstrofo em exportações (`test_p0_security.js` Testes 07–08).
  - Rate limiting por IP/ação em login, contato e formulários (`cache_ratelimit.json`, `cache_auth_ratelimit.json`).
  - CORS restrito via `vptApplyCors()` (`api/config.php`) e bloqueio via `.htaccess` de `.env`, `api/*.json`, `api/cache_*`, `api/seed_*`, `api/secrets*`, `backups/`, `curadoria_pendente/`, `scripts/`, `.git/`.
- **Backups, Logs, Monitoramento e Testes (`api/cron_backup.php`, `api/audit_logs.php`, `scripts/test_p0_security.js`):**
  - Backup automatizado diário em `api/cron_backup.php` (diretório privado `vpt_backups` fora de `public_html`, ou fallback `api/backups_private/.htaccess` `Require all denied`) com validação `restore_test_ok: true`, agendado no StackCP (`30 2 * * *`).
  - Auditoria centralizada `vptRecordAuditLog()` (`api/config.php` / `api/audit_logs.php`) sem gravar senhas ou tokens.
  - Suíte automatizada `scripts/test_p0_security.js` (14 testes P0) executada em CI (`.github/workflows/security-check.yml`) e antes de todo deploy FTP.

---

## 7. PRIVACIDADE E CONFORMIDADE

- **Páginas Legais Publicadas e Acessíveis:**
  - Política de Privacidade: `/politica-privacidade` (`politica-privacidade.html`)
  - Termos de Uso: `/termos-de-uso` (`termos-de-uso.html`; também `/termos-de-servico` -> `termos-de-servico.html`)
  - Política de Cookies: `/politica-de-cookies` (`politica-de-cookies.html`)
  - Exclusão de Dados: `/exclusao-de-dados` (`exclusao-de-dados.html`)
  - Portal LGPD: `/lgpd` (`lgpd.html`)
  - Política Editorial: `/politica-editorial` (`politica-editorial.html`)
- **Identificação do Fornecedor e DPO (`docs/OPERADORES_E_DPAS.md`, `docs/PLANO_RESPOSTA_INCIDENTES.md`, `politica-privacidade.html`):**
  - **Controlador:** Mateus S. Marrero (Pessoa Física) — Portal Você Pode Tudo (`vocepodetudo.com`).
  - **Encarregado (DPO) / Contato oficial:** `contato@vocepodetudo.com` (canal comercial `comercial@vocepodetudo.com`).
- **Cookies e Consentimento (`src/cookie-banner.js`):**
  - Banner de consentimento com **Google Consent Mode v2** (`ad_storage`, `ad_user_data`, `ad_personalization`, `analytics_storage` iniciando em `'denied'` por padrão até interação em `localStorage['vpt_lgpd_consent']`) e link reabrível `.vpt-manage-cookies`.
  - Observação técnica: `index.html` usa banner nativo `#lgpd-consent-banner` enquanto as demais páginas carregam `src/cookie-banner.js` (`seoMatrix` mostra `hasCookieBanner: false` em `index.html`).
- **Consentimento de Currículo, Direitos dos Titulares e Exclusão:**
  - Criador de currículos exige checkbox explícito `consentJobMatching` antes de enviar dados ao servidor (`src/curriculo.js`, `api/resumes.php`, validado pelo Teste 14 em `test_p0_security.js`), informando armazenamento em banco para indicação de vagas compatíveis.
  - Fluxos reais de autoatendimento em `api/student.php` e `api/resumes.php`: atualização (`update_profile`), portabilidade (`export_my_data`), exclusão de currículos (`delete_mine`) e exclusão de conta (`delete_account`).
- **Retenção e Descarte (`api/cron_retention.php`, `docs/CALENDARIO_CONFORMIDADE.md`):**
  - Cron diário agendado no StackCP (`0 3 * * *`) para expurgo de logs técnicos > 180 dias e contatos > 365 dias.
- **Governança Documental (`docs/`):**
  - Operadores e DPAs (`docs/OPERADORES_E_DPAS.md`), Plano de Resposta a Incidentes (`docs/PLANO_RESPOSTA_INCIDENTES.md`), Procedimento de Notificação à ANPD em 3 dias úteis (`docs/PROCEDIMENTO_NOTIFICACAO_ANPD.md`), Licenças de Terceiros (`docs/LICENCAS_TERCEIROS.md`), Calendário de Conformidade (`docs/CALENDARIO_CONFORMIDADE.md`), Checklist Pré-Deploy (`docs/CHECKLIST_REVISAO_PRE_DEPLOY.md`) e Registro de Auditorias (`docs/REGISTRO_AUDITORIAS.md`).
- **Transparência CDC / AdSense / Curadoria (`curso.php`, `artigo.php`, `docs/OPERADORES_E_DPAS.md`):**
  - Declaração de portal 100% gratuito mantido por anúncios, remoção de promessas absolutas de MEC/faculdades e de preços fictícios riscados, rotulagem de conteúdo patrocinado e aviso de que ferramentas interativas rodam localmente sem APIs externas de IA.

---

## 8. DESIGN E EXPERIÊNCIA

- **Identidade Visual (`tailwind.config.js`, `assets/`):**
  - Paleta inspirada no Brasil: `brand.green` (`#009B3A` / `brgreen` `#009639`, `dark` `#00702a`), `brand.yellow` (`#FFDF00` / `bryellow` `#ffcc29`), `brand.blue`/`navy` (`#002776`), `brand.amber` (`#d97706`), `brand.dark` (`#0a192f`) e escala `pcd` (`#f0f9ff` a `#082f49`).
  - Tipografia principal: **Plus Jakarta Sans** (`400, 500, 600, 700, 800`) via Google Fonts com `media="print" onload="this.media='all'"` + `<noscript>`.
  - Logotipos e identidade visual em `assets/logo.png`, `assets/logo-icon.png`, `assets/icon-192.png`, `assets/icon-512.png`, `assets/mascote.png` e `assets/pcd/`.
- **Tema Claro/Escuro e Responsividade:**
  - `darkMode: 'class'` no `tailwind.config.js`; todas as páginas iniciam em **modo claro por padrão**, com alternância para modo escuro corrigida inclusive em `/curriculo`.
  - Breakpoint extra `xs: '420px'` + layout responsivo mobile-first e cabeçalho enxuto sem barra de utilidades superior (`#top-utility-bar` removido na Fase 2).
- **Acessibilidade:**
  - Widget **VLibras** (`vlibras.gov.br`) integrado em `index.html` (`seoMatrix` indica ausência da tag VLibras em `curso.php`, `blog.php`, `artigo.php`, `vaga.php`, `vagas.html`, `curriculo.html`).
  - Contraste ajustado em modo claro/escuro e editoria dedicada **PcD** (`ja-te-contaram-pcd.html`, `assets/pcd/`).
- **Componentes Reutilizáveis:**
  - Cabeçalho principal padronizado (logo, `Cursos`, `Blog`, `Currículo`, `Vagas`, `Mais`, busca, tema, `Minha Área`), rodapé padronizado em 3 colunas (*Sobre*, *Recursos*, *Legal* — sem coluna *Produto* no blog/vagas/currículo), cards de curso/artigo/vaga, modal do aluno, modal leitor e banner de cookies.

---

## 9. INTEGRAÇÕES EXTERNAS

- **Google LLC:**
  - **Google AdSense** (`pagead2.googlesyndication.com`, `pub-9421145457118515`) — monetização por anúncios.
  - **Google Analytics 4 / Tag Manager** (`googletagmanager.com`, `src/analytics.js`) — medição de audiência com Consent Mode v2 (aguarda ID real `VCPD_GA_ID` se não definido).
  - **Google Identity Services / OAuth** (`accounts.google.com`) — login opcional do aluno.
- **Infraestrutura e E-mail:**
  - **Cloudflare** — DNS, SSL/TLS, CDN, WAF e `static.cloudflareinsights.com`.
  - **StackCP / 20i** — Hospedagem Apache/PHP/MySQL, Cron Jobs agendados (`cron_backup.php`, `cron_retention.php`, `jobs_sync.php`) e deploy via FTP (`basic-ftp`).
  - **StackMail** — SMTP/e-mail transacional para `contato@vocepodetudo.com` e `comercial@vocepodetudo.com`.
- **Redes Sociais (`api/social_autopost.php`, `src/admin/social-links.js`):**
  - Integração para autopost/compartilhamento em LinkedIn, Instagram/Facebook (Meta Graph API / `rupload.facebook.com`) e atalho de status para WhatsApp.
- **Serviços e CDNs Públicos:**
  - **VLibras** (`vlibras.gov.br`) — tradução em Libras.
  - **Unsplash** (`images.unsplash.com`) — imagens de capa de cursos e artigos.
  - **CDNs JS/CSS/Fontes:** `fonts.googleapis.com`, `fonts.gstatic.com`, `unpkg.com` (Lucide), `cdn.jsdelivr.net`, `cdnjs.cloudflare.com`.
  - **APIs de clima/geolocalização no CSP (`.htaccess`):** `api.open-meteo.com`, `geocoding-api.open-meteo.com`, `nominatim.openstreetmap.org`, `api.bigdatacloud.net`, `get.geojs.io`, `ipwho.is` (mantidas na diretiva `connect-src` do `.htaccess`, embora o ticker de clima `#top-utility-bar` tenha sido removido do cabeçalho da Home na Fase 2).
- **APIs externas de IA Generativa:** **NÃO ENCONTRADO** (as ferramentas interativas funcionam localmente no navegador).

---

## 10. HISTÓRICO E DECISÕES

- **Linha do tempo resumida (`CHANGELOG.md`, `git log`, `docs/REGISTRO_AUDITORIAS.md`):**
  - **v4.87.0 – v4.89.0 (22–23/11/2026):** Criação de páginas institucionais/legais, rodapé padronizado, auditoria ortográfica `pt-BR`, correção de 81 imagens de capa do blog e padronização do e-mail `contato@vocepodetudo.com`.
  - **v4.90.0 (25/11/2026):** Lançamento das páginas SSR individuais de cursos (`curso.php` -> `/curso/<id>`) com Schema.org (`Course`, `BreadcrumbList`, `FAQPage`) e sitemap expandido.
  - **v4.95.0 – v5.02.0 (Git log):** Expansão de cursos (FIAP ON, ENAP/EV.G, Einstein, Gupy, Solides, Kultivi, Senar, Finanças), integração Google Sign-In no modal do aluno, sistema de autopost social (LinkedIn/Instagram/Facebook + gerador local de Reels FFmpeg), Central Acadêmica (ABNT + Lattes), editoria *Já Te Contaram PcD?* e correções de contraste/PWA.
  - **v5.32.0 – v5.35.0 (13/12/2026):** Auditoria de 40 requisitos (Segurança, LGPD, CDC, Marco Civil) — implementação de AES-256-GCM, cookies `HttpOnly; Secure; SameSite=Lax`, Double-Submit CSRF, remoção de `'unsafe-eval'` da CSP, `cron_retention.php`, `cron_backup.php`, opt-in explícito e autoatendimento de currículos/conta, docs em `docs/` e suíte P0 (`14/14`).
  - **v5.36.0 – v5.39.0 (13/12/2026 — Produção atual):**
    - **Fase 1 (`v5.36.0`):** Remoção de ementas genéricas/erradas (ex.: `libras-basico`), status único de certificado (`free`, `paid_optional`, `none`), eliminação de preços riscados inventados e excesso de `"oficial"`.
    - **Fase 2 (`v5.37.0`):** Cabeçalho enxuto (sem `#top-utility-bar`) e busca multi-palavra sem ruído.
    - **Fase 3 (`v5.38.0`):** Unificação de 82 nomes de provedores em 55 instituições canônicas (`api/institutions.json`), sincronização no MySQL (`api/courses.php`) e contadores unificados (`538` cursos / `527` certificados grátis / `55` instituições).
    - **Fase 4 (`v5.39.0`):** Blog sem `"0 cliques"`/`"1 cliques"`, datas `<time>` nos cards e remoção da coluna `"Produto"` (`Planos e Preços`) nos rodapés.
- **Decisões técnicas documentadas:**
  - Proibição de versionar senhas/hashes/caches no Git (`PROJECT_RULES.md`, `.gitignore`).
  - Preservação estrita das URLs públicas existentes para não quebrar validação do Google Search Console (`.htaccess`).
  - Operação em modo duplo MySQL + fallback JSON (`api/courses.php`, `api/blog.php`, `api/jobs.php`) para resiliência.

---

## 11. PENDÊNCIAS CONHECIDAS

- **`TODO` / `FIXME` / `HACK` / `XXX` no código-fonte próprio (`src/`, `api/`, `scripts/`, raiz):** **NÃO ENCONTRADO** (as únicas 4 ocorrências encontradas no workspace pertencem a arquivos de documentação de skills em `.agents/skills/`).
- **Configurações e lacunas identificadas no código/repositório:**
  - **Google Analytics 4 (`src/analytics.js`):** Constante usa fallback `'G-XXXXXXXXXX'` caso `window.VCPD_GA_ID` não seja definido antes do carregamento do script.
  - **VLibras (`seoMatrix`):** Presente em `index.html`, mas ausente nas páginas SSR/secundárias verificadas (`curso.php`, `blog.php`, `artigo.php`, `vaga.php`, `vagas.html`, `curriculo.html`).
  - **`api/secrets.example.php`:** Arquivo presente no repositório sem a lista de `define()` de exemplo preenchida (enquanto `.env.example` documenta as variáveis).
  - **Arquivos/artefatos residuais ou legados no repositório:**
    - `index.html.bak_v4.15.0_pre_remove_sections` (backup antigo na raiz).
    - `planos.html`, `funcionalidades.html` e `termos-de-servico.html` ainda existem na raiz (embora a coluna "Produto" tenha sido removida dos rodapés na Fase 4 e `/termos-de-servico` redirecione para `/termos-de-uso` no `.htaccess`).
    - `netlify.toml` e `_headers` mantidos na raiz após migração para Apache/StackCP.
    - `api/setup.php`, `api/test_db.php`, `api/reset_admin.php`, `database.sql` e `package.zip` existem no repositório local (protegidos por `.htaccess` e removidos automaticamente de `public_html` pelo `scripts/deploy_ftp.js`).
    - Domínios de clima/geolocalização ainda listados em `connect-src` do `.htaccess` mesmo após remoção da barra de clima da Home.
    - `README.md` e `llms.txt` ainda citam números antigos de cursos (`155` e `280` respectivamente) em vez dos `538` atuais.

---

## RESUMO EXECUTIVO
O **Você Pode Tudo (`vocepodetudo.com`)** é um portal brasileiro gratuito de curadoria educacional, blog de empregabilidade, mural de vagas e ferramentas interativas de carreira/acadêmicas, monetizado via **Google AdSense** e mantido por **Pessoa Física (Mateus S. Marrero)** com contato `contato@vocepodetudo.com`.
Roda em arquitetura híbrida **PHP 8.5 + MySQL (PDO) com fallback JSON** e frontend **HTML5 + Tailwind CSS + JavaScript** sob **Cloudflare + StackCP (Apache)**, com PWA (`sw.js` `v5.39.0`), deploy FTP automatizado e gate de 14 testes de segurança P0.
Já estão prontos e em produção: 538 cursos unificados em 55 instituições canônicas, páginas SSR de cursos/artigos/vagas com Schema.org, 182 artigos no blog, 59 vagas, ferramentas client-side (Currículo ATS, Entrevista STAR, Calculadora CLT, Teste Vocacional, ABNT, Lattes), autenticação Google OAuth + painel admin RBAC com 2FA, criptografia AES-256-GCM, CSRF, Consent Mode v2, crons de backup e retenção LGPD e documentação completa de conformidade.
Faltam apenas ajustes pontuais: injetar o ID real do GA4 no lugar do placeholder `G-XXXXXXXXXX` em `src/analytics.js`, replicar o widget VLibras nas páginas secundárias/SSR, atualizar os textos numéricos legados de `README.md`/`llms.txt` e limpar arquivos residuais locais (`.bak`, `netlify.toml`, `api/secrets.example.php`).
