# Product

<!-- impeccable:product-schema 1 -->

## Platform

web

## Users

Brasileiros buscando qualificação gratuita, certificado e primeiro emprego, com forte uso em dispositivos móveis.

## Product Purpose

Portal gratuito de curadoria independente que reúne cursos online gratuitos de instituições brasileiras, além de blog de empregabilidade, mural de vagas e ferramentas de carreira (como gerador de currículo), ajudando o visitante a encontrar oportunidades verificadas e dar o próximo passo profissional.

## Positioning

Curadoria independente que separa com transparência o status real de cada curso — 527 com certificado gratuito, 6 com aulas gratuitas e certificado opcional pago, e 5 em modo ouvinte sem certificado — sem prometer gratuidade universal onde ela não existe.

## Operating Context

- Acesso predominante via celular e desktop em conexões variadas.
- Monetização via Google AdSense e páginas públicas indexadas por buscadores (SEO / Search Console).
- Hospedagem compartilhada com PHP 8.5, MySQL, HTML5, Tailwind CSS e JavaScript vanilla, atrás de Cloudflare.

## Capabilities and Constraints

- **Catálogo verificado:** 538 cursos catalogados em 55 instituições, com filtros por tipo de certificado e busca multi-palavra.
- **Conteúdo e ferramentas:** Blog de empregabilidade (110 artigos), mural de vagas e ferramentas gratuitas de carreira.
- **Restrições inegociáveis:**
  - Nunca alterar URLs públicas existentes sem redirecionamento 301.
  - Nunca prometer certificado gratuito onde ele é pago ou inexistente; nunca inventar ementa ou data de verificação.
  - Preservar monetização AdSense, acessibilidade (VLibras, contraste, foco de teclado, alvos de toque no mobile) e compatibilidade com hospedagem compartilhada PHP 8.5 + MySQL + Cloudflare.
  - Nunca expor segredos, chaves ou tokens em código, relatórios ou commits.

## Brand Commitments

- **Nome:** Você Pode Tudo (`vocepodetudo.com`).
- **Tom de voz:** Claro, direto, honesto e acessível em português brasileiro (pt-BR), evitando promessas exageradas ou linguagem promocional enganosa.

## Evidence on Hand

- Catálogo real em `api/cache_courses.json` (538 cursos, 55 instituições).
- Artigos do blog em `api/cache_blog.json` (110 artigos).
- Ausências conhecidas a não fabricar: cursos sem ementa verificada devem exibir encaminhamento honesto para o site da instituição; ID real do GA4 ainda pendente de definição.

## Product Principles

1. **Honestidade acima de tudo:** Comunicar exatamente o que é gratuito (aulas vs. certificado) e só exibir ementas ou datas de verificação reais.
2. **Clareza no celular primeiro:** Navegação, filtros e cartões legíveis e fáceis de tocar em telas pequenas, sem elementos flutuantes cobrindo conteúdo.
3. **Estabilidade e preservação:** Manter URLs públicas, SEO, AdSense e estrutura leve compatível com hospedagem compartilhada.
4. **Acessibilidade contínua:** Garantir VLibras em todas as páginas, bom contraste e navegação por teclado.

## Accessibility & Inclusion

- Widget **VLibras** ativo em todas as páginas públicas (incluindo páginas geradas no servidor como cursos, artigos e 404).
- Contraste legível, foco visível no teclado, suporte a movimento reduzido e alvos de toque adequados no mobile.
