---
name: Você Pode Tudo
description: Portal gratuito de curadoria independente de cursos, vagas e ferramentas de carreira no Brasil.
colors:
  civic-green: "#008254"
  civic-green-deep: "#006642"
  civic-green-forest: "#00482f"
  civic-green-tint: "#e3faf2"
  mint-50: "#effcf8"
  mint-100: "#e3faf2"
  mint-200: "#b7ecda"
  civic-yellow: "#ffcc29"
  civic-yellow-deep: "#d97706"
  civic-blue: "#005fb9"
  civic-blue-deep: "#002776"
  wired-ink-link: "#057dbc"
  warm-paper: "#effcf8"
  surface-white: "#ffffff"
  surface-soft: "#f7f7f7"
  ink-primary: "#000000"
  ink-body: "#3d4045"
  ink-muted: "#64666a"
  border-subtle: "#ebebec"
  border-strong: "#d8d9da"
  wired-hairline: "#e0e0e0"
typography:
  display:
    fontFamily: "system-ui, -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif"
    fontSize: "2.25rem"
    fontWeight: 800
    lineHeight: 1.15
    letterSpacing: "-0.025em"
  headline:
    fontFamily: "system-ui, -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif"
    fontSize: "1.5rem"
    fontWeight: 700
    lineHeight: 1.25
  body:
    fontFamily: "system-ui, -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif"
    fontSize: "1rem"
    fontWeight: 400
    lineHeight: 1.6
  label:
    fontFamily: "system-ui, -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif"
    fontSize: "0.75rem"
    fontWeight: 700
    lineHeight: 1.2
rounded:
  sm: "0.375rem"
  md: "0.5rem"
  lg: "0.5rem"
  pill: "9999px"
spacing:
  xs: "0.5rem"
  sm: "0.75rem"
  md: "1rem"
  lg: "1.5rem"
  xl: "2.5rem"
components:
  button-primary:
    backgroundColor: "{colors.civic-green}"
    textColor: "{colors.surface-white}"
    rounded: "{rounded.md}"
    padding: "0.625rem 1rem"
  button-primary-hover:
    backgroundColor: "{colors.civic-green-deep}"
  badge-free-cert:
    backgroundColor: "{colors.civic-green-tint}"
    textColor: "{colors.civic-green-deep}"
    rounded: "{rounded.pill}"
    padding: "0.25rem 0.625rem"
  card-course:
    backgroundColor: "{colors.surface-white}"
    textColor: "{colors.ink-primary}"
    rounded: "{rounded.lg}"
    padding: "1.25rem"
---

# Design System: Você Pode Tudo

## Overview

**Creative North Star: "Comparador Cívico (NerdWallet) + Editorial Jornalístico (Wired)"**

O sistema visual do Você Pode Tudo evoluiu para unir a clareza de utilidade pública e comparação objetiva inspirada no **NerdWallet** (verde institucional `#008254`, escada menta `#effcf8` / `#e3faf2` / `#b7ecda`, fundo branco nítido `#ffffff`, cantos de `8px` em cartões e `6px` em controles, elevação mínima guiada por bordas `1px`) com a seriedade editorial inspirada no **Wired** no Blog e artigos longos (contraste preto `#000000` sobre branco, divisórias finas `#e0e0e0`, links azul-tinta `#057dbc` e leitura em serifa editorial nos artigos).

**Características principais:**
- Clareza acima de ornamento: hierarquia direta entre título, instituição, carga horária e status real do certificado.
- Separação por linhas finas (`#ebebec` / `#d8d9da`) e faixas menta suaves em vez de sombras pesadas.
- Números tabulares (`tabular-nums`) para contadores de cursos, certificados e instituições.

## Colors

Paleta institucional brasileira equilibrada com neutros limpos de alto contraste.

### Primary
- **Civic Green** (`#009639`) / **Deep** (`#00702a`): Ações principais, foco de busca, ícones de destaque e selos de certificado gratuito (`#e8f5e9`).

### Secondary
- **Civic Blue** (`#002776`) / **Deep** (`#001a4e`): Links institucionais, cabeçalhos secundários e contraste de autoridade.
- **Civic Yellow** (`#ffcc29`) / **Amber** (`#d97706`): Filete tricolor de marca e alertas de atenção (como certificado opcional pago).

### Neutral
- **Surface White** (`#ffffff`) e **Warm Paper** (`#f4efe4`): Fundo de cartões e faixas editoriais.
- **Ink Primary** (`#0f172a`) e **Ink Muted** (`#475569`): Texto principal e descrições.
- **Border Subtle** (`#e2e8f0`): Divisórias e contornos de cartões/inputs.

## Typography

**Display / Body / Label Fonts:** Pilha de sistema (`system-ui, -apple-system, 'Segoe UI', Roboto, sans-serif`) para carregamento instantâneo em conexões móveis.

### Hierarchy
- **Display** (`800`, `2.25rem`, `line-height: 1.15`, `tracking: -0.025em`): H1 do Hero com números em `tabular-nums`.
- **Headline** (`700`, `1.5rem`, `line-height: 1.25`): Títulos de seção (Trilhas, Ferramentas, Catálogo).
- **Body** (`400`, `1rem`, `line-height: 1.6`): Textos corridos e descrições de curso.
- **Label** (`700`, `0.75rem`, `line-height: 1.2`): Badges de certificado, categorias e metadados.

## Layout

- Grade responsiva de 1 coluna no mobile (`< 768px`), 2 colunas no tablet (`md:`) e 3 colunas no desktop (`lg:`), com `gap: 1.5rem` (`gap-6`) e `items-stretch` para alinhamento uniforme dos cartões.
- Breakpoints padrão do Tailwind com adição de `xs: 420px` (`tailwind.config.js`).
- Rodapé com área segura inferior no mobile (`pb-24 sm:pb-12`) para evitar sobreposição com botões flutuantes (VLibras e Acessibilidade).

## Elevation & Depth

Superfícies em camadas suaves com bordas sutis (`border-slate-200`) e sombras discretas (`shadow-xs`, `shadow-sm`).

- **Shadow Vocabulary:**
  - `shadow-2xs`: `0 1px 1px 0 rgb(0 0 0 / 0.04)` — micro-elevação de chips e inputs.
  - `shadow-xs`: `0 1px 2px 0 rgb(0 0 0 / 0.05)` — cartões de curso e painéis de filtro.

## Shapes

- Cantos arredondados consistentes: `0.5rem` (`rounded-lg`) em inputs, `0.75rem` (`rounded-xl`) em botões e seletores, `1rem` (`rounded-2xl`) em cartões e `9999px` (`rounded-full`) em pílulas de categoria e badges.

## Components

- **Botão Primário (`button-primary`):** Fundo `#009639` (hover `#00702a`), texto `#ffffff`, `rounded-xl`, foco visível.
- **Cartão de Curso (`card-course`):** Fundo `#ffffff`, borda `#e2e8f0`, `rounded-2xl`, `shadow-xs`, layout flex vertical para manter o CTA alinhado na base.
- **Badge de Certificado (`badge-free-cert`):** Pílula com fundo `#e8f5e9` e texto `#00702a` para certificado grátis; variantes neutras/âmbar para ouvinte e certificado pago opcional.

## Do's and Don'ts

- **Fazer:** Manter contraste ≥ 4.5:1, busca mobile acessível logo abaixo do Hero e alvos de toque confortáveis no celular.
- **Não fazer:** Não usar texto com gradiente ilegível (`bg-clip-text` sem fallback), não misturar cores fora da paleta cívica/neutra e não exibir selo de certificado gratuito onde o certificado é pago ou inexistente.
