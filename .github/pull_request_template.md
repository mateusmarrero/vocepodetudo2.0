## Checklist de Revisão Pré-Publicação (Segurança & LGPD)

- [ ] Nenhum segredo, senha, hash real ou cache `api/cache_*.json` adicionado no diff.
- [ ] Validação de sintaxe PHP (`php -l`) sem erros.
- [ ] `npm run test:security` aprovado (14/14).
- [ ] Alterações em coleta de dados ou UI refletidas nas páginas legais (`politica-privacidade.html`, `lgpd.html`, `termos-de-uso.html`).
- [ ] `CACHE_NAME` em `sw.js` atualizado quando houver mudança de frontend.
