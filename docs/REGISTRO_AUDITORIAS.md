# Registro Oficial de Auditorias de Segurança e Conformidade

## Ciclo 2026-12-13 (v5.32.0 → v5.35.0)
- **Escopo:** Segurança Técnica, Privacidade/LGPD, CDC, Marco Civil da Internet e Governança Operacional (40 requisitos).
- **Principais Controles Implementados:**
  - Criptografia AES-256-GCM para segredos TOTP 2FA e tokens OAuth sociais (`vptEncryptSecret` / `vptDecryptSecret`).
  - Cookies de sessão `HttpOnly; Secure; SameSite=Lax` pareados com proteção Double-Submit CSRF (`X-CSRF-Token`) e remoção de `'unsafe-eval'` do CSP.
  - Desindexação dos caches JSON do Git (`git rm --cached`) e restrição estrita de `Access-Control-Allow-Origin`.
  - Rotina automatizada de retenção e descarte (`api/cron_retention.php`, agendada no StackCP às 03:00).
  - Rotina automatizada de backup + teste de integridade/restauração (`api/cron_backup.php`).
  - Opt-in explícito e autoatendimento de edição cadastral (`update_profile`), portabilidade (`export_my_data`) e exclusão de currículos (`delete_mine`) e conta (`delete_account`).
  - Documentação completa de Bases Legais (Art. 7º LGPD), Operadores/DPAs, Licenças, Plano de Resposta a Incidentes, Notificação ANPD, CI e Gate de Testes pré-deploy.
- **Resultado da Suíte P0 (`npm run test:security`):** Executada e validada antes da publicação.
