# Checklist de Revisão Pré-Deploy — Portal Você Pode Tudo

Execute antes de publicar alterações em produção (`npm run deploy` / `scripts/deploy_ftp.js`):

1. **Segredos e Dados Sensíveis**
   - Garantir que `api/secrets.php`, `.env`, dumps `.sql` e caches `api/cache_*.json` não estejam rastreados no Git (`git status` limpo de arquivos sensíveis).
   - Confirmar que nenhuma senha, token ou hash foi adicionado em `PROJECT_RULES.md`, `database.sql` ou arquivos `src/*.js`.

2. **Sintaxe e Testes de Segurança**
   - Executar `php -l` nos arquivos PHP alterados (quando `php` disponível localmente).
   - Executar `npm run test:security` (`scripts/test_p0_security.js`) e exigir **14/14 APROVADOS**.

3. **Service Worker e Cache**
   - Incrementar `CACHE_NAME` em `sw.js` sempre que alterar HTML, CSS ou JS públicos.

4. **Verificação Pós-Deploy (HTTPS Real)**
   - Validar status HTTP `200` nas rotas alteradas, `401` em endpoints administrativos/cron sem token e `403` em arquivos bloqueados pelo `.htaccess`.
   - Conferir `sw.js` em produção com a nova versão publicada.
