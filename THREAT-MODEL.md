# Threat model: Você Pode Tudo (vocepodetudo.com)
<!-- threat-model-format: 1 -->

## System
Portal educacional brasileiro de curadoria gratuita de cursos (538 cursos, 55 instituições), blog de empregabilidade, mural de vagas, trilhas guiadas e ferramentas de carreira (Currículo ATS, Simulador STAR, Calculadoras CLT, Teste Vocacional, ABNT, Lattes).
Roda em PHP 8.5 + MySQL (PDO com fallback JSON em `api/cache_*.json`), front-end HTML/Tailwind/JS vanilla e PWA, atrás do proxy da Cloudflare (`vocepodetudo.com`) com deploy via FTP.
Os diretórios `scripts/`, `backups/`, `curadoria_pendente/`, `.agents/` e `tests` locais não compõem rotas públicas do site em produção.

## Principals
- P1 Anonymous Visitor: usuário não autenticado na internet. Controls: query strings, corpo JSON/POST em formulários públicos (`contato`, `newsletter`, `push`, `resumes:save`), headers HTTP. Trusted for: leitura pública de páginas e catálogos.
- P2 Authenticated Student: aluno com conta própria (`role: student`). Controls: perfil, favoritos, progresso, exclusão de conta/currículo (`api/student.php`, `api/resumes.php`). Trusted for: apenas seus próprios dados (isolados por `sub` do JWT de aluno).
- P3 Admin Staff (`viewer`, `editor`, `moderator`, `custom`): usuário do painel `/admin` autenticado com JWT + banco `admin_users`. Controls: conteúdo editorial, vagas, mensagens, curadoria dentro das permissões granulares do módulo. Trusted for: ações permitidas em `permissions` e seu próprio perfil (`action=my_profile`).
- P4 Super Admin (`super_admin` / `admin`): operador com acesso irrestrito ao painel `/admin`, gestão de usuários admin, backups e sistema. Trusted for: administração geral do portal.
- P5 Cron / Deploy Operator: scripts CLI e agendamentos protegidos por segredo (`CRON_SECRET_*` / credenciais FTP em `.env`). Trusted for: rotinas de sincronização, retenção LGPD e deploy.

## Assets
- A1 Credenciais e segredos de servidor (`api/secrets.php`, `.env`, `JWT_SECRET`, `FTP_PASSWORD`, segredos TOTP 2FA): comprometimento permite acesso total ao painel, banco e hospedagem.
- A2 Dados pessoais de alunos, currículos e contatos (LGPD): nomes, e-mails, telefones, currículos (`students`, `generated_resumes`, `cache_contacts.json`).
- A3 Integridade do painel `/admin` e do catálogo público: alterações não autorizadas podem injetar links maliciosos em cursos/vagas/artigos ou desfigurar o portal.
- A4 Disponibilidade e reputação do domínio (Cloudflare, AdSense, SEO): spam automatizado, abuso de SSRF ou exposição de arquivos internos.

## Wanted
- W1 Quebra de autenticação ou escalada de privilégio no `/admin` e nas APIs administrativas (acesso sem `requireAdmin`/`requireAdminPermission` ou exposição do DOM do painel antes do login). Where: S1, S2. Why: protege A1 e A3. (assumed)
- W2 Vazamento ou alteração indevida de dados pessoais de alunos, currículos ou mensagens (IDOR, falta de `requireStudentAuth`, falha de exclusão LGPD ou CSV Injection em exportações). Where: S3, S4. Why: protege A2 e conformidade LGPD. (assumed)
- W3 Execução de código ou injeção no cliente/servidor (XSS em artigos/comentários/currículos, SQL Injection em queries PDO, bypass de CSP). Where: S2, S4, S5. Why: protege A3 e visitantes. (assumed)
- W4 SSRF ou leitura de arquivos/metadados internos em rotinas de curadoria/verificação de links. Where: S6. Why: protege A1 e A4. (assumed)
- W5 Abuso de formulários públicos e endpoints de login (brute force sem rate limit, bypass de desafio anti-bot/honeypot). Where: S1, S5. Why: protege A1 e A4. (assumed)

## Not wanted
- N1 Vulnerabilidades que exigem acesso físico ou comprometimento prévio de P4 (Super Admin) ou P5 (acesso direto ao `.env`/FTP). Reason: principal confiável. Source: premissa padrão de auditoria. (assumed)
- N2 DoS que dependa de tráfego volumétrico puro (DDoS L3/L4/L7) já mitigado na borda pela Cloudflare. Reason: mitigado na infraestrutura externa. Source: arquitetura de deploy. (assumed)

## Validation
- V1 Todo achado deve apontar: principal de menor privilégio, arquivo e linha de entrada, caminho até a operação sensível (sink) e o controle ausente ou contornável.
- V2 Checagem local obrigatória: `php -l` nos arquivos PHP alterados e `node scripts/test_p0_security.js` (14/14).

## Surfaces
### S1 Autenticação e Sessão Administrativa
- paths: `admin.php`, `api/auth.php`, `api/admin_users.php`, `api/config.php`
- reached by: P1, P3, P4
- input: credenciais JSON/POST (`username`, `password`, `totp_code`, `captcha_token`, `captcha_answer`), cookie `vpt_auth_token`, header `Authorization` / `X-CSRF-Token`.
- invariants:
  - I1 `admin.php` não renderiza `#admin-panel`, abas ou modais internos sem sessão válida via `vptGetAuthenticatedAdminSilent()`. Enforced: `admin.php`, `api/config.php` `vptGetAuthenticatedAdminSilent`.
  - I2 Login admin exige verificação HMAC do desafio anti-bot, rate limit (`checkAuthRateLimit`) e TOTP 2FA quando habilitado (`verifyTotp`). Enforced: `api/auth.php`.
  - I3 `requireAdmin` exige JWT assinado com `JWT_SECRET`, papel de staff explícito e validação ativa no MySQL (`is_active`, `expires_at`, `token_version`); `my_profile` restringe edição aos próprios campos sem escalada de `role`/`permissions`. Enforced: `api/config.php` `requireAdmin`, `api/admin_users.php`.
- sinks: emissão de JWT/cookies, queries em `admin_users`, renderização HTML do painel.

### S2 APIs Administrativas de Conteúdo, Sistema e Auditoria
- paths: `api/courses.php`, `api/blog.php`, `api/jobs.php`, `api/banners.php`, `api/announcement.php`, `api/backup.php`, `api/audit_logs.php`, `api/analytics.php`, `api/ratings.php`, `api/newsletter.php`, `api/push.php`, `api/social_autopost.php`
- reached by: P1 (rotas públicas de leitura), P3, P4
- input: query params (`action`, filtros, paginação) e payloads JSON de escrita/exportação.
- invariants:
  - I4 Toda ação administrativa de leitura, escrita, exportação ou exclusão chama `requireAdminPermission(module, action)` antes de alterar estado ou retornar dados privados. Enforced: handlers em `api/*.php`, `api/config.php` `requireAdminPermission`.
  - I5 Exportações CSV escapam operadores de fórmula (`=`, `+`, `-`, `@`). Enforced: `api/config.php` / `scripts/test_p0_security.js`.
- sinks: queries SQL/PDO, escrita em `api/cache_*.json`, geração de dumps/CSV.

### S3 Área do Aluno e Currículos (Dados Pessoais / LGPD)
- paths: `api/student.php`, `api/admin_students.php`, `api/resumes.php`, `src/curriculo.js`, `src/aluno.js`
- reached by: P1, P2, P3, P4
- input: dados cadastrais do aluno, payload de currículo (`candidate_name`, `candidate_email`, `resume_data`), token JWT de aluno.
- invariants:
  - I6 Rotas de perfil, progresso e exclusão do aluno validam `requireStudentAuth()` e vinculam operações ao `sub` autenticado; login de aluno aplica `vptEnforceRateLimit`. Enforced: `api/config.php` `requireStudentAuth`, `api/student.php`.
  - I7 Envio de currículo ao servidor exige opt-in explícito (`consentJobMatching`); listagem, leitura, stats e exportação de currículos exigem `requireAdminPermission('resumes', ...)`. Enforced: `src/curriculo.js`, `api/resumes.php`.
- sinks: tabelas `students`, `generated_resumes`, `api/cache_students.json`, `api/cache_generated_resumes.json`.

### S4 Renderização SSR, Páginas Públicas e Sanitização
- paths: `index.html`, `artigo.php`, `blog.php`, `curso.php`, `trilha.php`, `trilhas.php`, `vaga.php`, `politica-editorial.php`, `src/app.js`, `src/blog.js`
- reached by: P1
- input: slugs/parâmetros URL (`slug`, `id`, `cat`, `q`, `pagina`), conteúdo HTML de artigos.
- invariants:
  - I8 HTML de artigos passa por `vptSanitizeArticleHtml()` e parâmetros exibidos em SSR usam `htmlspecialchars` / `json_encode` com `JSON_HEX_TAG | JSON_HEX_AMP`. Enforced: `artigo.php`, `blog.php`, `curso.php`.
  - I9 Links externos `target="_blank"` usam `rel="noopener noreferrer"`; CSP em `.htaccess` e `admin.php` não utiliza `'unsafe-inline'` em `script-src`/`style-src`. Enforced: `.htaccess`, `admin.php`, `scripts/update_csp_hashes.js`.
- sinks: HTML SSR, JSON-LD, DOM client-side.

### S5 Formulários Públicos e Proteção Anti-Spam
- paths: `contato.html`, `midia-kit.html`, `api/contact.php`
- reached by: P1, P3
- input: `nome`, `email`, `assunto`, `mensagem`, `website_hp`, `captcha_token`, `captcha_answer`.
- invariants:
  - I10 Submissão pública de contato aplica `vptEnforceRateLimit`, rejeita honeypot (`website_hp`) e exige desafio HMAC válido quando originado de `/contato`. Enforced: `api/contact.php`, `contato.html`.
- sinks: `api/cache_contacts.json`, exibição no painel admin.

### S6 Curadoria, Sync, Crons e Proteção de Borda
- paths: `api/curation.php`, `api/courses_sync.php`, `api/jobs_sync.php`, `api/check_course_links.php`, `api/cron_retention.php`, `api/cron_backup.php`, `.htaccess`, `robots.txt`
- reached by: P1 (bloqueado), P3, P4, P5
- input: URLs de cursos/vagas para verificação ou importação, chaves cron.
- invariants:
  - I11 Verificações/sincronizações de URLs bloqueiam loopback, link-local (`169.254.0.0/16`), redes privadas RFC 1918 e esquemas não-HTTP (anti-SSRF); caminhos internos (`.git`, `backups/`, `curadoria_pendente/`, `scratch/`, `api/*.json`, `api/secrets.php`) retornam 403 no servidor. Enforced: `api/config.php`, `.htaccess`, `scripts/test_p0_security.js`.
- sinks: requisições HTTP de saída (cURL/fetch), filesystem de backups e caches.

## Global invariants
- G1 Toda query MySQL usa prepared statements (`PDO::prepare` + `execute`) com parâmetros vinculados, sem concatenação de input de P1/P2/P3. Enforced: `api/*.php`.
- G2 Diretórios e arquivos sensíveis (`.env`, `api/secrets.php`, `backups/`, `api/cache_*.json`, `reset_admin.php`, `setup.php`, `test_db.php`) são bloqueados externamente via `.htaccess`. Enforced: `.htaccess`.
