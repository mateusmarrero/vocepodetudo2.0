# Calendário de Conformidade e Auditoria Periódica

## 1. Rotina Mensal (Técnica e Operacional)
- Executar `npm run test:security` e verificar sintaxe PHP/JS antes de qualquer deploy (gate automático em `scripts/deploy_ftp.js`).
- Conferir integridade dos backups automatizados gerados por `api/cron_backup.php` (incluindo campo `restore_test_ok: true`) e manter cópia de segurança em local externo.
- Verificar atualizações de dependências (`npm audit` / `.github/dependabot.yml`) e links de cursos (`api/check_course_links.php`).

## 2. Rotina Semestral (LGPD, CDC, Marco Civil e AdSense)
- Revisar aderência entre o código real de coleta/armazenamento e as páginas legais (`politica-privacidade.html`, `politica-de-cookies.html`, `lgpd.html`, `termos-de-uso.html`, `politica-editorial.html`).
- Auditar expurgo de dados expirados conforme tabela de retenção publicada (`politica-privacidade.html`): logs técnicos > 180 dias (6 meses) e contatos > 365 dias (12 meses) via `api/cron_retention.php`; currículos enquanto ativa a finalidade ou até solicitação de exclusão.
- Revisar contratos/DPAs em `docs/OPERADORES_E_DPAS.md` (StackCP/20i, Cloudflare, Google AdSense/Analytics/Identity, StackMail) e registrar cada ciclo em `docs/REGISTRO_AUDITORIAS.md`.
