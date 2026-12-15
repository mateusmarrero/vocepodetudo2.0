# Inventário de Operadores e Acordos de Proteção de Dados (DPA)

**Controlador:** Mateus S. Marrero (Pessoa Física) — Portal Você Pode Tudo (`vocepodetudo.com`)  
**Contato Oficial / DPO:** `contato@vocepodetudo.com`

| Operador / Fornecedor | Categoria | Dados Tratados | Finalidade | Termos / DPA Aplicável | Conferência |
|---|---|---|---|---|---|
| **StackCP / 20i** | Hospedagem Web & MySQL | Dados de alunos, currículos opt-in, contatos, newsletter, logs HTTP/PHP | Infraestrutura, banco de dados e backups | [20i Data Processing Addendum](https://www.20i.com/legal/data-processing-agreement) | Semestral (verificar painel StackCP) |
| **Cloudflare** | CDN, DNS e WAF | IP de requisição, cabeçalhos HTTP, logs de borda | TLS/HTTPS, cache, proteção DDoS e WAF | [Cloudflare Customer DPA](https://www.cloudflare.com/cloudflare-customer-dpa/) | Semestral (painel Cloudflare) |
| **Google LLC** (AdSense, Analytics, Identity) | Publicidade, Métricas e Login OAuth | Cookies/consentimento (Consent Mode v2), nome/e-mail Google no login | Veiculação de anúncios, audiência e autenticação opcional | [Google Ads Data Processing Terms](https://privacy.google.com/businesses/processorterms/) | Semestral (AdSense / Search Console / Consent Mode) |
| **StackMail** | E-mail Transacional | Endereço de e-mail e metadados SMTP | Envio/recebimento em `contato@vocepodetudo.com` e `comercial@vocepodetudo.com` | Vinculado ao contrato/DPA da hospedagem StackCP/20i | Semestral |

> **Observação:** Ferramentas interativas do portal (Criador de Currículos, Calculadoras Trabalhistas, Teste Vocacional e Simulador de Entrevista) rodam localmente no navegador sem envio de dados a APIs externas de IA.
