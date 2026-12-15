# Plano de Resposta a Incidentes — Você Pode Tudo

**Status:** Documento Operacional Ativo — Responsável: Mateus S. Marrero (Pessoa Física)

## 1. Classificação de Severidade e SLAs de Resposta
- **Crítico (P1):** Vazamento de dados pessoais (PII), comprometimento de conta administrativa, alteração não autorizada de arquivos em produção. *(SLA de contenção inicial: até 4 horas após detecção; notificação ANPD/titulares em até 3 dias úteis se aplicável).*
- **Alto (P2):** Indisponibilidade total do portal, falha de certificado/HTTPS, abuso de API ou brute-force persistente. *(SLA de atuação: até 24 horas).*
- **Médio/Baixo (P3):** Erro pontual em rota não crítica, falha isolada de script ou alerta preventivo sem impacto a dados. *(SLA de correção: até 72 horas).*

## 2. Procedimento de Contenção Imediata
1. **Revogar sessões administrativas ativas:** incrementar `token_version` na tabela `admin_users` (ou via `api/admin_users.php` / SQL direto) e desativar contas suspeitas (`is_active = 0`).
2. **Rotacionar segredos:** gerar novas chaves para `JWT_SECRET`, `JWT_STUDENT_SECRET` e `DATA_ENCRYPTION_KEY` em `api/secrets.php`, além de senhas de FTP/StackCP e MySQL se houver suspeita de acesso ao servidor.
3. **Preservar evidências:** exportar `admin_audit_logs`, logs HTTP/PHP no StackCP e logs de WAF/Cloudflare antes de limpar caches.
4. **Restaurar integridade:** comparar arquivos em `public_html` com o repositório Git e restaurar a partir do último snapshot validado por `api/cron_backup.php`.

## 3. Responsáveis e Canais Oficiais
- **Controlador e Responsável Técnico:** Mateus S. Marrero (Pessoa Física) — canal de resposta via `contato@vocepodetudo.com` *(telefone pessoal mantido em registro privado fora do repositório público por privacidade)*.
- **Encarregado de Dados (DPO):** Mateus S. Marrero — `contato@vocepodetudo.com`
- **Canal de reporte externo:** `contato@vocepodetudo.com` (`/.well-known/security.txt`)
