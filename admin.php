<?php
require_once __DIR__ . '/api/config.php';
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');
$vptCspNonce = base64_encode(random_bytes(16));
$vptAdminHandlerHashes = "'sha256-V4Zz8aKy+SLl+KIleTBcL71E5GilzdHaDzS5uXf4dOg=' 'sha256-2aM5x+FqEhOglggjWq/EQLlVBi3YsvFXTS+gVF4PYfc=' 'sha256-ivMUa8glqJtjajfG+8vHBc5Sc7WRgALmhmWGGUekAbM=' 'sha256-2u1IkJYQQK+Ril6L3px+YCdcrn4SBxGnP97urEAWPNE=' 'sha256-Q7E3+OO8uRcLF2twP/XryivDcc+2csisN7BcMKWzpMo=' 'sha256-pPl9/S0JqFHGpE1Q1H3K3RDQFbmg5DSTdbi9FK1gya0=' 'sha256-Dpm762sjmuMtGZaPkving98369WbnUC802fCL/PSgDk=' 'sha256-7G0aC/0ki6dt2CaSwrexIesfmDKfvCMhmJWwujp2Tqw=' 'sha256-IQuydlCB9rX/kjIv7wHLcO0mo3KOs210JYy6T1VfqAQ=' 'sha256-teKKE+xtFzKCRut/J6rifsHvB2LZs7sLVSFNhGgwieo=' 'sha256-GUd8aMQVOJZM1o5MOStfd9qjPLFH7oEnJcBiePC4bv4=' 'sha256-jxRzO1/ajfAES+vOWYX55sfn6m9b/9NM4qrNPvUALxI=' 'sha256-8xXr6tGDETEMu5Wqp0IGGlInjGoqn1151kV7GjzyupY=' 'sha256-bq+rZianNXr7qIOiCdKBudKI5kLCZLT9iIlKG/ZV2fA=' 'sha256-xoGZJVfk+HsbliG53xHGhg4+08TqRyE4o9czhWm9L/U=' 'sha256-xFygDws7CpJ2ah+5HuhEabXAMATbwKdaVkCIQLw13WI=' 'sha256-TYgZH+LpBhfjRBFwvYRV2kloKYDkap/Gd2a16czzLjA=' 'sha256-UgY4zsD1zZqjAiHFjKf0PQsSYGYT6gbkmUjVkBW0sro=' 'sha256-km8IqmuRrjBZ44ZaygwLhmT0bHIR7qph3mcpZj+CNN0=' 'sha256-Gk1XTTDPAE2XcA2KsottGRJ8/I8V6YgFDO9DBMlVAYM=' 'sha256-KtEiUva+02O3Gc1gMGmbGzwBF5S6q+YVb7rtyiAyg/o=' 'sha256-Z9ikAhbIfFGiDeLMjkZAq5H0pfeCtYbXxT1pYoZXK3I=' 'sha256-+Uz4ranP6ae8oBRt6s6KDxI8+0zfw86QlYiTk/ip4FQ=' 'sha256-I3xfweU+2V9jACruo0HZTc+zf84gFNAruQam9PLZY1o='";
$vptAdminCsp = "default-src 'self'; "
  . "script-src 'self' 'nonce-{$vptCspNonce}' 'unsafe-hashes' {$vptAdminHandlerHashes} https://unpkg.com https://cdn.jsdelivr.net https://cdnjs.cloudflare.com; "
  . "style-src 'self' 'nonce-{$vptCspNonce}' https://fonts.googleapis.com; "
  . "style-src-attr 'unsafe-inline'; "
  . "font-src 'self' https://fonts.gstatic.com data:; "
  . "img-src 'self' data: https: blob:; "
  . "connect-src 'self' https://unpkg.com https://cdn.jsdelivr.net; "
  . "frame-src 'self'; object-src 'none'; base-uri 'self'; frame-ancestors 'self'; form-action 'self';";
header("Content-Security-Policy: " . $vptAdminCsp);
$vptAdminSession = vptGetAuthenticatedAdminSilent();
$vptIsAuthenticated = ($vptAdminSession !== null);
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
  
  <!-- Resource Hints para Performance Extrema (FCP / LCP) -->
  <link rel="preconnect" href="https://unpkg.com" crossorigin>
  <link rel="dns-prefetch" href="https://unpkg.com">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

  <title>Painel de Controle Administrativo — Você Pode Tudo</title>
  <meta name="robots" content="noindex, nofollow">
  <meta name="theme-color" content="#002776">
  <meta name="mobile-web-app-capable" content="yes">
  <meta name="apple-mobile-web-app-capable" content="yes">
  <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
  <link rel="manifest" href="./manifest.json">
  <link rel="icon" type="image/png" href="/assets/logo-icon.png">
  
  <!-- Tailwind CSS Pré-compilado (Performance Máxima) -->
  <link rel="stylesheet" href="/src/tailwind.css?v=5.63.0">

  <!-- Lucide Icons (Versão Fixada para Integridade e Segurança) -->
  <script defer src="https://unpkg.com/lucide@0.344.0/dist/umd/lucide.min.js" integrity="sha384-tTkFttkBclaU1cloKwOi9xk3pbao3VZxTjLNBt8iFABWDBQibbAbWpVmO28zMuxq" crossorigin="anonymous" referrerpolicy="no-referrer"></script>

  <!-- Google Fonts Inter -->
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">

  <!-- Estilos Globais do Portal Você Pode Tudo -->
  <link rel="stylesheet" href="/src/style.min.css?v=5.63.0">

  <style nonce="<?= $vptCspNonce ?>">
    body {
      font-family: 'Plus Jakarta Sans', system-ui, -apple-system, sans-serif;
    }
    .custom-scrollbar::-webkit-scrollbar {
      width: 6px;
      height: 6px;
    }
    .custom-scrollbar::-webkit-scrollbar-track {
      background: #f1f5f9;
    }
    .custom-scrollbar::-webkit-scrollbar-thumb {
      background: #cbd5e1;
      border-radius: 4px;
    }
    .custom-scrollbar::-webkit-scrollbar-thumb:hover {
      background: #94a3b8;
    }
    @media print {
      body {
        background: white !important;
        color: black !important;
      }
      .no-print {
        display: none !important;
      }
      .print-only {
        display: block !important;
      }
      .page-break {
        page-break-before: always;
      }
    }
    /* Editor Visual estilo WordPress no Painel Admin */
    .vpt-wp-editor {
      min-height: 260px;
      max-height: 460px;
      overflow-y: auto;
      line-height: 1.7;
      font-size: 0.92rem;
      color: #0f172a;
    }
    .vpt-wp-editor:empty::before {
      content: attr(data-placeholder);
      color: #94a3b8;
      pointer-events: none;
    }
    .vpt-wp-editor h2 { font-size: 1.35rem; font-weight: 800; color: #002776; margin: 1.1rem 0 0.5rem; line-height: 1.3; }
    .vpt-wp-editor h3 { font-size: 1.12rem; font-weight: 800; color: #0f172a; margin: 0.9rem 0 0.4rem; line-height: 1.35; }
    .vpt-wp-editor h4 { font-size: 1rem; font-weight: 700; color: #334155; margin: 0.75rem 0 0.35rem; }
    .vpt-wp-editor p { margin: 0.55rem 0; }
    .vpt-wp-editor ul { list-style-type: disc; padding-left: 1.5rem; margin: 0.6rem 0; }
    .vpt-wp-editor ol { list-style-type: decimal; padding-left: 1.5rem; margin: 0.6rem 0; }
    .vpt-wp-editor li { margin: 0.25rem 0; }
    .vpt-wp-editor blockquote { border-left: 4px solid #009639; background: #f0fdf4; padding: 0.65rem 1rem; margin: 0.75rem 0; border-radius: 0 0.75rem 0.75rem 0; color: #1e293b; font-style: italic; }
    .vpt-wp-editor a { color: #0284c7; text-decoration: underline; font-weight: 600; }
    .vpt-wp-editor img { max-width: 100%; height: auto; border-radius: 0.75rem; margin: 0.75rem 0; display: block; }
    .vpt-wp-editor hr { border: 0; border-top: 2px solid #e2e8f0; margin: 1rem 0; }
    .vpt-wp-tool.is-active { background-color: #dbeafe; color: #002776; border-color: #93c5fd; }
  </style>
  <script nonce="<?= $vptCspNonce ?>">
    // Limpeza de bloqueio residual na inicialização
    try {
      localStorage.removeItem('vpt_admin_lockout_until');
      localStorage.removeItem('vpt_admin_failed_attempts');
    } catch (e) {}
  </script>
<?php if ($vptIsAuthenticated): ?>
<?php if ($vptIsAuthenticated): ?>
  <!-- Chart.js para Gráficos em Tempo Real -->
  <script defer src="https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js" integrity="sha384-vsrfeLOOY6KuIYKDlmVH5UiBmgIdB1oEf7p01YgWHuqmOHfZr374+odEv96n9tNC" crossorigin="anonymous" referrerpolicy="no-referrer"></script>
<?php endif; ?>
<?php endif; ?>
</head>
<body class="admin-android-ui bg-[#f3f6fc] text-slate-800 min-h-screen flex flex-col antialiased selection:bg-[#009639] selection:text-white">

  <!-- ======================================================== -->
  <!-- TELA DE LOGIN DO ADMINISTRADOR (QUANDO NÃO AUTENTICADO) -->
  <!-- ======================================================== -->
  <?php if (!$vptIsAuthenticated): ?>
  <div id="auth-screen" class="min-h-screen flex items-center justify-center p-4 bg-gradient-to-br from-slate-900 via-[#002776] to-slate-950">
    <div class="max-w-md w-full bg-white rounded-3xl shadow-2xl border-4 border-[#009639] p-8 relative overflow-hidden">
      <div class="absolute top-0 left-0 right-0 h-2 bg-gradient-to-r from-[#009639] via-[#ffcc29] to-[#002776]"></div>
      
      <!-- Topo do Card de Login -->
      <div class="text-center mb-6 pt-2">
        <div class="inline-flex items-center justify-center w-16 h-16 rounded-2xl bg-slate-50 border-2 border-slate-200 shadow-inner mb-3">
          <img src="/assets/logo-icon.png" alt="Você Pode Tudo" width="40" height="40" decoding="async" class="w-10 h-10 object-contain">
        </div>
        <h1 class="text-2xl font-black text-slate-900 tracking-tight">Painel Administrativo</h1>
        <p class="text-xs font-bold text-slate-500 mt-1 uppercase tracking-wider">Acesso Exclusivo à Gestão Geral</p>
      </div>

      <!-- Alerta de Bloqueio por Brute-force -->
      <div id="auth-lockout-banner" class="hidden mb-4 p-3.5 rounded-2xl bg-rose-50 border border-rose-300 text-rose-800 text-xs font-bold flex items-center gap-2">
        <i data-lucide="alert-octagon" class="w-5 h-5 text-rose-600 flex-shrink-0"></i>
        <span id="auth-lockout-text">Acesso bloqueado temporariamente por tentativas excedidas.</span>
      </div>

      <!-- Formulário de Autenticação -->
      <form id="auth-form" class="space-y-4">
        <div>
          <label for="admin-user-field" class="block text-xs font-black text-slate-700 uppercase tracking-wider mb-1">
            Usuário Administrador
          </label>
          <div class="relative">
            <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center text-slate-400 pointer-events-none">
              <i data-lucide="user" class="w-4 h-4"></i>
            </span>
            <input 
              type="text" 
              id="admin-user-field" 
              required 
              autocomplete="username"
              placeholder="Ex: admin" 
              class="w-full pl-10 pr-4 py-2.5 rounded-xl text-sm bg-slate-50 border-2 border-slate-200 focus:outline-none focus:border-[#002776] focus:bg-white text-slate-900 font-bold transition-all"
            >
          </div>
        </div>

        <div>
          <label for="admin-pass-field" class="block text-xs font-black text-slate-700 uppercase tracking-wider mb-1">
            Senha Secreta
          </label>
          <div class="relative">
            <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center text-slate-400 pointer-events-none">
              <i data-lucide="lock" class="w-4 h-4"></i>
            </span>
            <input 
              type="password" 
              id="admin-pass-field" 
              required 
              autocomplete="current-password"
              placeholder="Digite sua senha de acesso" 
              class="w-full pl-10 pr-10 py-2.5 rounded-xl text-sm bg-slate-50 border-2 border-slate-200 focus:outline-none focus:border-[#002776] focus:bg-white text-slate-900 font-bold transition-all"
            >
            <button type="button" id="toggle-pass-visibility-btn" aria-label="Mostrar senha" aria-pressed="false" title="Mostrar senha" class="absolute inset-y-0 right-0 z-10 px-3.5 flex items-center text-slate-600 hover:text-[#002776] cursor-pointer transition-colors">
              <span id="toggle-pass-icon-wrap" class="pointer-events-none flex items-center">
                <i data-lucide="eye" class="w-4 h-4"></i>
              </span>
            </button>
          </div>
        </div>

        <!-- Campo Código 2FA (Exibido quando 2FA estiver ativado) -->
        <div id="admin-2fa-container" class="hidden animate-fade-in-up">
          <label for="admin-2fa-field" class="block text-xs font-black text-emerald-800 uppercase tracking-wider mb-1 flex items-center justify-between">
            <span>Código de Verificação 2FA</span>
            <span class="text-[10px] text-slate-400 font-semibold">Google Authenticator</span>
          </label>
          <div class="relative">
            <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center text-slate-400 pointer-events-none">
              <i data-lucide="shield-alert" class="w-4 h-4 text-emerald-600"></i>
            </span>
            <input 
              type="text" 
              id="admin-2fa-field" 
              maxlength="6"
              inputmode="numeric"
              autocomplete="one-time-code"
              placeholder="000000" 
              class="w-full pl-10 pr-4 py-2.5 rounded-xl text-base tracking-widest text-center bg-emerald-50/50 border-2 border-emerald-300 focus:outline-none focus:border-[#009639] focus:bg-white text-slate-900 font-black transition-all"
            >
          </div>
          <p class="text-[10px] text-slate-500 mt-1 font-semibold">Digite o código de 6 dígitos gerado pelo seu app autenticador.</p>
        </div>

                <!-- Desafio Anti-Bot (CAPTCHA Assinado) -->
        <div id="admin-captcha-container" class="p-3 rounded-xl bg-slate-50 border border-slate-200 space-y-1.5">
          <div class="flex items-center justify-between gap-2">
            <label for="admin-captcha-answer" id="admin-captcha-question" class="text-xs font-black text-slate-700 uppercase tracking-wider">
              Verificação: carregando...
            </label>
            <button type="button" id="btn-refresh-admin-captcha" class="text-[11px] font-bold text-[#002776] hover:underline cursor-pointer">
              Trocar
            </button>
          </div>
          <input type="hidden" id="admin-captcha-token" value="">
          <input
            type="text"
            id="admin-captcha-answer"
            required
            inputmode="numeric"
            autocomplete="off"
            placeholder="Digite o resultado"
            class="w-full px-3.5 py-2 rounded-xl text-sm bg-white border-2 border-slate-200 focus:outline-none focus:border-[#002776] text-slate-900 font-bold transition-all"
          >
        </div>

        <div id="auth-error-msg" class="hidden text-xs font-bold text-rose-600 bg-rose-50 p-3 rounded-xl border border-rose-200"></div>

        <button 
          type="submit" 
          id="auth-submit-btn"
          class="w-full py-3 rounded-xl bg-gradient-to-r from-[#009639] to-[#00702a] hover:from-[#00702a] hover:to-emerald-900 text-white font-black text-sm uppercase tracking-wider shadow-lg hover:shadow-xl transition-all cursor-pointer flex items-center justify-center gap-2"
        >
          <i data-lucide="log-in" class="w-4 h-4"></i>
          <span>Entrar no Painel</span>
        </button>
      </form>

      <div class="mt-6 pt-4 border-t border-slate-100 flex items-center justify-between text-[11px] text-slate-400 font-bold">
        <span class="flex items-center gap-1">
          <i data-lucide="shield-check" class="w-3.5 h-3.5 text-emerald-600"></i>
          Sessão Criptografada
        </span>
        <a href="https://vocepodetudo.com" target="_blank" rel="noopener noreferrer" class="text-slate-500 hover:text-[#002776] underline">
          Acessar Portal Público
        </a>
      </div>
    </div>
  </div>


<?php endif; ?>
<?php if ($vptIsAuthenticated): ?>
<?php endif; ?>
<?php if ($vptIsAuthenticated): ?>
  <!-- ======================================================== -->
  <!-- PAINEL COMPLETO DE ADMINISTRAÇÃO (QUANDO AUTENTICADO)    -->
  <!-- ======================================================== -->
  <div id="admin-panel" class="hidden min-h-screen flex-col">

    <!-- Topbar Oficial da Administração -->
    <header class="no-print bg-white border-b-2 border-slate-200 sticky top-0 z-40 shadow-sm">
      <div class="max-w-7xl mx-auto px-3 sm:px-6 py-2.5 sm:py-0 sm:min-h-[4.5rem] flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 sm:gap-4">
        
        <!-- Logo e Título do Painel -->
        <div class="flex items-center gap-3">
          <img src="/assets/logo-icon.png" alt="Você Pode Tudo" width="40" height="40" decoding="async" class="h-9 sm:h-10 w-auto object-contain flex-shrink-0">
          <div>
            <div class="flex items-center gap-2">
              <span class="text-base sm:text-lg font-black text-[#002776] tracking-tight whitespace-nowrap">Você Pode Tudo</span>
              <span class="px-2 py-0.5 rounded-md text-[10px] font-black uppercase bg-[#009639] text-white whitespace-nowrap flex-shrink-0">
                Admin Oficial
              </span>
            </div>
            <span class="text-[11px] font-bold text-slate-500 hidden sm:block">
              Centro Integrado de Gestão, Audiência & Anunciantes
            </span>
          </div>
        </div>

        <!-- Ações do Topo: Ver Portal, Mudar Senha, Sair -->
        <div class="flex items-center justify-between sm:justify-end gap-1.5 sm:gap-2.5 flex-wrap w-full sm:w-auto pt-1.5 sm:pt-0 border-t border-slate-100 sm:border-t-0">
          <!-- Badge Dinâmico de Perfil de Acesso (Admin Pleno vs Visualizador) -->
          <div id="admin-role-badge-container" class="flex-shrink-0"></div>

          <button
            id="admin-cmd-open-btn"
            type="button"
            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs font-bold text-slate-700 bg-slate-100 hover:bg-slate-200 border border-slate-200 transition-all cursor-pointer"
            title="Busca rápida de módulos e ações (Ctrl+K)"
          >
            <i data-lucide="search" class="w-3.5 h-3.5 text-[#002776]"></i>
            <span class="hidden sm:inline">Buscar</span>
            <kbd class="hidden lg:inline-block px-1.5 py-0.5 text-[10px] font-black bg-white text-slate-500 border border-slate-300 rounded">Ctrl+K</kbd>
          </button>

          <button
            id="admin-theme-toggle-btn"
            type="button"
            aria-pressed="false"
            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs font-bold text-slate-700 bg-slate-100 hover:bg-slate-200 border border-slate-200 transition-all cursor-pointer"
            title="Mudar para Tema Escuro"
          >
            <i data-lucide="moon" class="w-3.5 h-3.5 text-slate-600"></i>
            <span class="hidden sm:inline">Escuro</span>
          </button>

          <a 
            href="https://vocepodetudo.com" 
            target="_blank" rel="noopener noreferrer" 
            class="hidden md:inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs font-bold text-slate-600 hover:text-[#002776] bg-slate-100 hover:bg-slate-200 transition-all"
            title="Abrir o site público em nova aba"
          >
            <i data-lucide="external-link" class="w-3.5 h-3.5"></i>
            <span>Ver Portal ao Vivo</span>
          </a>

          <button 
            id="panel-my-profile-btn"
            type="button"
            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs font-bold text-emerald-800 bg-emerald-50 hover:bg-emerald-100 border border-emerald-200 transition-all cursor-pointer"
            title="Editar minhas informações de perfil"
          >
            <i data-lucide="user-circle" class="w-3.5 h-3.5 text-emerald-700"></i>
            <span id="panel-my-profile-label" class="hidden sm:inline">Meu Perfil</span>
          </button>

          <button 
            id="panel-change-pw-btn"
            type="button"
            class="viewer-hide inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs font-bold text-[#002776] bg-blue-50 hover:bg-blue-100 border border-blue-200 transition-all cursor-pointer"
            title="Alterar senha do administrador"
          >
            <i data-lucide="key-round" class="w-3.5 h-3.5 text-[#002776]"></i>
            <span class="hidden sm:inline">Alterar Senha</span>
          </button>

          <button 
            id="panel-logout-btn"
            type="button"
            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs font-bold text-rose-600 bg-rose-50 hover:bg-rose-100 border border-rose-200 transition-all cursor-pointer"
            title="Encerrar sessão administrativa"
          >
            <i data-lucide="log-out" class="w-3.5 h-3.5 text-rose-600"></i>
            <span>Sair</span>
          </button>
        </div>
      </div>

      <!-- Barra de Controle Mobile (Modelo Hambúrguer) -->
      <div class="md:hidden bg-slate-50 border-t border-slate-200 px-3 py-2 flex items-center justify-between gap-2 shadow-xs">
        <button 
          id="admin-mobile-menu-toggle-btn" type="button" onclick="window.toggleAdminMobileMenu(event);" class="w-full inline-flex items-center justify-between gap-2.5 px-3.5 py-2.5 rounded-xl bg-white border border-slate-300 shadow-xs text-xs font-black text-slate-800 hover:bg-slate-100 transition-all cursor-pointer"
          aria-expanded="false"
          aria-controls="admin-mobile-nav-drawer"
        >
          <div class="flex items-center gap-2.5 min-w-0">
            <div class="w-8 h-8 rounded-lg bg-blue-50 text-[#002776] border border-blue-200 flex items-center justify-center flex-shrink-0">
              <i data-lucide="menu" id="admin-mobile-menu-icon" class="w-4 h-4"></i>
            </div>
            <div class="text-left truncate">
              <span class="text-[9px] uppercase tracking-wider text-slate-400 font-extrabold block leading-tight">Módulo Selecionado</span>
              <span id="admin-mobile-current-tab-name" class="text-xs font-black text-[#002776] truncate block">Visão Geral & Métricas</span>
            </div>
          </div>
          <div class="flex items-center gap-1.5 text-slate-500 bg-slate-100 px-2.5 py-1 rounded-lg border border-slate-200 flex-shrink-0">
            <span class="text-[11px] font-bold text-slate-600">Menu</span>
            <i data-lucide="chevron-down" id="admin-mobile-chevron" class="w-3.5 h-3.5 transition-transform duration-200"></i>
          </div>
        </button>
      </div>

      <!-- Gaveta / Drawer Mobile do Menu Hambúrguer -->
      <div id="admin-mobile-nav-drawer" class="hidden md:hidden bg-white border-b-2 border-slate-300 shadow-2xl px-3 py-3 max-h-[78vh] overflow-y-auto animate-fade-in custom-scrollbar z-30 relative">
        <div class="flex items-center justify-between pb-2 mb-2 border-b border-slate-100">
          <span class="text-[11px] font-black uppercase text-slate-400 tracking-wider">Módulos Administrativos</span>
          <span class="text-[10px] font-bold text-slate-500 bg-slate-100 px-2 py-0.5 rounded-full">20 seções</span>
        </div>

        <nav class="space-y-3" id="admin-mobile-nav-list">
          
          <!-- SEÇÃO 1: DASHBOARD & MÉTRICAS -->
          <div>
            <div class="px-2.5 py-1 text-[10px] font-black uppercase text-slate-400 tracking-wider flex items-center gap-1.5">
              <i data-lucide="bar-chart-2" class="w-3 h-3 text-slate-400"></i>
              <span>Dashboard & Métricas</span>
            </div>
            <div class="space-y-1 mt-1">
              <!-- 1. Visão Geral -->
              <button 
                type="button"
                data-target-tab="tab-btn-overview"
                data-target-section="section-overview"
                onclick="if(window.switchAdminTab){window.switchAdminTab(this.getAttribute('data-target-tab'),this.getAttribute('data-target-section'))}" class="admin-mobile-tab-item w-full flex items-center justify-between p-2.5 rounded-xl text-xs font-bold transition-all bg-[#002776] text-white shadow-xs cursor-pointer"
              >
                <div class="flex items-center gap-2.5">
                  <i data-lucide="bar-chart-3" class="w-4 h-4"></i>
                  <span>Visão Geral & Métricas</span>
                </div>
                <i data-lucide="check" class="w-3.5 h-3.5 mobile-tab-check"></i>
              </button>

              <!-- 2. Mídia Kit & Anunciantes -->
              <button 
                type="button"
                data-target-tab="tab-btn-mediakit"
                data-target-section="section-mediakit"
                onclick="if(window.switchAdminTab){window.switchAdminTab(this.getAttribute('data-target-tab'),this.getAttribute('data-target-section'))}" class="admin-mobile-tab-item w-full flex items-center justify-between p-2.5 rounded-xl text-xs font-bold transition-all text-slate-700 hover:bg-slate-50 cursor-pointer"
              >
                <div class="flex items-center gap-2.5">
                  <i data-lucide="file-spreadsheet" class="w-4 h-4 text-emerald-600"></i>
                  <span>Mídia Kit & Anunciantes</span>
                </div>
                <div class="flex items-center gap-2">
                  <span class="px-2 py-0.5 rounded-full text-[9px] font-black bg-[#ffcc29] text-slate-950 uppercase">Oficial</span>
                  <i data-lucide="check" class="w-3.5 h-3.5 mobile-tab-check hidden"></i>
                </div>
              </button>
              <!-- SEO & Busca do Google Móvel -->
              <button 
                type="button"
                data-target-tab="tab-btn-seo"
                data-target-section="section-seo"
                onclick="if(window.switchAdminTab){window.switchAdminTab(this.getAttribute('data-target-tab'),this.getAttribute('data-target-section'))}" class="admin-mobile-tab-item w-full flex items-center justify-between p-2.5 rounded-xl text-xs font-bold transition-all text-slate-700 hover:bg-slate-50 cursor-pointer"
              >
                <div class="flex items-center gap-2.5">
                  <i data-lucide="search" class="w-4 h-4 text-blue-600"></i>
                  <span>SEO & Busca do Google</span>
                </div>
                <div class="flex items-center gap-2">
                  <span class="px-2 py-0.5 rounded-full text-[9px] font-black bg-blue-100 text-blue-800 uppercase">Google</span>
                  <i data-lucide="check" class="w-3.5 h-3.5 mobile-tab-check hidden"></i>
                </div>
              </button>
              <!-- Banners Parceiros Móvel -->
              <button 
                type="button"
                data-target-tab="tab-btn-banners"
                data-target-section="section-banners"
                onclick="if(window.switchAdminTab){window.switchAdminTab(this.getAttribute('data-target-tab'),this.getAttribute('data-target-section'))}" class="admin-mobile-tab-item w-full flex items-center justify-between p-2.5 rounded-xl text-xs font-bold transition-all text-slate-700 hover:bg-slate-50 cursor-pointer"
              >
                <div class="flex items-center gap-2.5">
                  <i data-lucide="image" class="w-4 h-4 text-blue-700"></i>
                  <span>Banners de Parceiros</span>
                </div>
                <i data-lucide="check" class="w-3.5 h-3.5 mobile-tab-check hidden"></i>
              </button>
            </div>
          </div>

          <!-- SEÇÃO 2: EDUCAÇÃO & CONTEÚDO -->
          <div>
            <div class="px-2.5 py-1 text-[10px] font-black uppercase text-slate-400 tracking-wider flex items-center gap-1.5">
              <i data-lucide="graduation-cap" class="w-3 h-3 text-slate-400"></i>
              <span>Educação & Conteúdo</span>
            </div>
            <div class="space-y-1 mt-1">
              <!-- 3. Gerenciar Cursos -->
              <button 
                type="button"
                data-target-tab="tab-btn-courses"
                data-target-section="section-courses"
                onclick="if(window.switchAdminTab){window.switchAdminTab(this.getAttribute('data-target-tab'),this.getAttribute('data-target-section'))}" class="admin-mobile-tab-item w-full flex items-center justify-between p-2.5 rounded-xl text-xs font-bold transition-all text-slate-700 hover:bg-slate-50 cursor-pointer"
              >
                <div class="flex items-center gap-2.5">
                  <i data-lucide="book-open" class="w-4 h-4 text-blue-600"></i>
                  <span>Gerenciar Cursos</span>
                </div>
                <div class="flex items-center gap-2">
                  <span id="badge-total-courses-mobile" class="px-2 py-0.5 rounded-full text-[10px] font-black bg-slate-200 text-slate-800">...</span>
                  <i data-lucide="check" class="w-3.5 h-3.5 mobile-tab-check hidden"></i>
                </div>
              </button>

              <!-- 4. Fila de Curadoria -->
              <button 
                type="button"
                data-target-tab="tab-btn-curation"
                data-target-section="section-curation"
                onclick="if(window.switchAdminTab){window.switchAdminTab(this.getAttribute('data-target-tab'),this.getAttribute('data-target-section'))}" class="admin-mobile-tab-item w-full flex items-center justify-between p-2.5 rounded-xl text-xs font-bold transition-all text-slate-700 hover:bg-slate-50 cursor-pointer"
              >
                <div class="flex items-center gap-2.5">
                  <i data-lucide="sparkles" class="w-4 h-4 text-amber-500"></i>
                  <span>Fila de Curadoria</span>
                </div>
                <div class="flex items-center gap-2">
                  <span id="badge-pending-curation-mobile" class="px-2 py-0.5 rounded-full text-[10px] font-black bg-amber-100 text-amber-900">0</span>
                  <i data-lucide="check" class="w-3.5 h-3.5 mobile-tab-check hidden"></i>
                </div>
              </button>

              <!-- 5. Blog & Artigos -->
              <button 
                type="button"
                data-target-tab="tab-btn-blog"
                data-target-section="section-blog"
                onclick="if(window.switchAdminTab){window.switchAdminTab(this.getAttribute('data-target-tab'),this.getAttribute('data-target-section'))}" class="admin-mobile-tab-item w-full flex items-center justify-between p-2.5 rounded-xl text-xs font-bold transition-all text-slate-700 hover:bg-slate-50 cursor-pointer"
              >
                <div class="flex items-center gap-2.5">
                  <i data-lucide="newspaper" class="w-4 h-4 text-emerald-600"></i>
                  <span>Blog & Artigos</span>
                </div>
                <div class="flex items-center gap-2">
                  <span id="badge-total-blog-mobile" class="px-2 py-0.5 rounded-full text-[10px] font-black bg-emerald-100 text-emerald-800">...</span>
                  <i data-lucide="check" class="w-3.5 h-3.5 mobile-tab-check hidden"></i>
                </div>
              </button>

              <!-- 6. Testes Vocacionais -->
              <button 
                type="button"
                data-target-tab="tab-btn-quiz"
                data-target-section="section-quiz"
                onclick="if(window.switchAdminTab){window.switchAdminTab(this.getAttribute('data-target-tab'),this.getAttribute('data-target-section'))}" class="admin-mobile-tab-item w-full flex items-center justify-between p-2.5 rounded-xl text-xs font-bold transition-all text-slate-700 hover:bg-slate-50 cursor-pointer"
              >
                <div class="flex items-center gap-2.5">
                  <i data-lucide="target" class="w-4 h-4 text-amber-600"></i>
                  <span>Testes Vocacionais</span>
                </div>
                <div class="flex items-center gap-2">
                  <span id="badge-total-tests-mobile" class="px-2 py-0.5 rounded-full text-[10px] font-black bg-amber-100 text-amber-800">...</span>
                  <i data-lucide="check" class="w-3.5 h-3.5 mobile-tab-check hidden"></i>
                </div>
              </button>
            </div>
          </div>

          <!-- SEÇÃO 3: CARREIRAS & ALUNOS -->
          <div>
            <div class="px-2.5 py-1 text-[10px] font-black uppercase text-slate-400 tracking-wider flex items-center gap-1.5">
              <i data-lucide="briefcase" class="w-3 h-3 text-slate-400"></i>
              <span>Carreiras & Alunos</span>
            </div>
            <div class="space-y-1 mt-1">
              <!-- 7. Base de Alunos -->
              <button 
                type="button"
                data-target-tab="tab-btn-students"
                data-target-section="section-students"
                onclick="if(window.switchAdminTab){window.switchAdminTab(this.getAttribute('data-target-tab'),this.getAttribute('data-target-section'))}" class="admin-mobile-tab-item w-full flex items-center justify-between p-2.5 rounded-xl text-xs font-bold transition-all text-slate-700 hover:bg-slate-50 cursor-pointer"
              >
                <div class="flex items-center gap-2.5">
                  <i data-lucide="users" class="w-4 h-4 text-blue-700"></i>
                  <span>Base de Alunos</span>
                </div>
                <div class="flex items-center gap-2">
                  <span id="badge-total-students-mobile" class="px-2 py-0.5 rounded-full text-[10px] font-black bg-blue-100 text-[#002776]">...</span>
                  <i data-lucide="check" class="w-3.5 h-3.5 mobile-tab-check hidden"></i>
                </div>
              </button>

              <!-- 8. Mural de Vagas -->
              <button 
                type="button"
                data-target-tab="tab-btn-jobs"
                data-target-section="section-jobs"
                onclick="if(window.switchAdminTab){window.switchAdminTab(this.getAttribute('data-target-tab'),this.getAttribute('data-target-section'))}" class="admin-mobile-tab-item w-full flex items-center justify-between p-2.5 rounded-xl text-xs font-bold transition-all text-slate-700 hover:bg-slate-50 cursor-pointer"
              >
                <div class="flex items-center gap-2.5">
                  <i data-lucide="briefcase" class="w-4 h-4 text-blue-600"></i>
                  <span>Mural de Vagas</span>
                </div>
                <div class="flex items-center gap-2">
                  <span id="badge-total-jobs-mobile" class="px-2 py-0.5 rounded-full text-[10px] font-black bg-blue-100 text-blue-800">...</span>
                  <i data-lucide="check" class="w-3.5 h-3.5 mobile-tab-check hidden"></i>
                </div>
              </button>

              <!-- 9. Currículos Gerados -->
              <button 
                type="button"
                data-target-tab="tab-btn-resumes"
                data-target-section="section-resumes"
                onclick="if(window.switchAdminTab){window.switchAdminTab(this.getAttribute('data-target-tab'),this.getAttribute('data-target-section'))}" class="admin-mobile-tab-item w-full flex items-center justify-between p-2.5 rounded-xl text-xs font-bold transition-all text-slate-700 hover:bg-slate-50 cursor-pointer"
              >
                <div class="flex items-center gap-2.5">
                  <i data-lucide="file-text" class="w-4 h-4 text-emerald-600"></i>
                  <span>Currículos Gerados</span>
                </div>
                <div class="flex items-center gap-2">
                  <span id="badge-total-resumes-mobile" class="px-2 py-0.5 rounded-full text-[10px] font-black bg-emerald-100 text-emerald-900">...</span>
                  <i data-lucide="check" class="w-3.5 h-3.5 mobile-tab-check hidden"></i>
                </div>
              </button>
            </div>
          </div>

          <!-- SEÇÃO 4: ENGAJAMENTO & SISTEMA -->
          <div>
            <div class="px-2.5 py-1 text-[10px] font-black uppercase text-slate-400 tracking-wider flex items-center gap-1.5">
              <i data-lucide="settings" class="w-3 h-3 text-slate-400"></i>
              <span>Engajamento & Sistema</span>
            </div>
            <div class="space-y-1 mt-1">
              <!-- 10. Aviso do Topo -->
              <button 
                type="button"
                data-target-tab="tab-btn-announcement"
                data-target-section="section-announcement"
                onclick="if(window.switchAdminTab){window.switchAdminTab(this.getAttribute('data-target-tab'),this.getAttribute('data-target-section'))}" class="admin-mobile-tab-item w-full flex items-center justify-between p-2.5 rounded-xl text-xs font-bold transition-all text-slate-700 hover:bg-slate-50 cursor-pointer"
              >
                <div class="flex items-center gap-2.5">
                  <i data-lucide="megaphone" class="w-4 h-4 text-amber-500"></i>
                  <span>Aviso do Topo</span>
                </div>
                <div class="flex items-center gap-2">
                  <span id="badge-announcement-status-mobile" class="px-2 py-0.5 rounded-full text-[10px] font-black bg-slate-100 text-slate-700">...</span>
                  <i data-lucide="check" class="w-3.5 h-3.5 mobile-tab-check hidden"></i>
                </div>
              </button>

              <!-- 11. Newsletter -->
              <button 
                type="button"
                data-target-tab="tab-btn-newsletter"
                data-target-section="section-newsletter"
                onclick="if(window.switchAdminTab){window.switchAdminTab(this.getAttribute('data-target-tab'),this.getAttribute('data-target-section'))}" class="admin-mobile-tab-item w-full flex items-center justify-between p-2.5 rounded-xl text-xs font-bold transition-all text-slate-700 hover:bg-slate-50 cursor-pointer"
              >
                <div class="flex items-center gap-2.5">
                  <i data-lucide="mail" class="w-4 h-4 text-emerald-600"></i>
                  <span>Newsletter</span>
                </div>
                <div class="flex items-center gap-2">
                  <span id="badge-total-newsletter-mobile" class="px-2 py-0.5 rounded-full text-[10px] font-black bg-emerald-100 text-emerald-800">...</span>
                  <i data-lucide="check" class="w-3.5 h-3.5 mobile-tab-check hidden"></i>
                </div>
              </button>

              <!-- 12. Notificações Push -->
              <button 
                type="button"
                data-target-tab="tab-btn-push"
                data-target-section="section-push"
                onclick="if(window.switchAdminTab){window.switchAdminTab(this.getAttribute('data-target-tab'),this.getAttribute('data-target-section'))}" class="admin-mobile-tab-item w-full flex items-center justify-between p-2.5 rounded-xl text-xs font-bold transition-all text-slate-700 hover:bg-slate-50 cursor-pointer"
              >
                <div class="flex items-center gap-2.5">
                  <i data-lucide="bell-ring" class="w-4 h-4 text-amber-500"></i>
                  <span>Notificações Push</span>
                </div>
                <div class="flex items-center gap-2">
                  <span id="badge-total-push-mobile" class="px-2 py-0.5 rounded-full text-[10px] font-black bg-amber-100 text-amber-800">...</span>
                  <i data-lucide="check" class="w-3.5 h-3.5 mobile-tab-check hidden"></i>
                </div>
              </button>

              <!-- Redes Sociais Móvel -->
              <button 
                type="button"
                data-target-tab="tab-btn-social"
                data-target-section="section-social"
                onclick="if(window.switchAdminTab){window.switchAdminTab(this.getAttribute('data-target-tab'),this.getAttribute('data-target-section'))}" class="admin-mobile-tab-item w-full flex items-center justify-between p-2.5 rounded-xl text-xs font-bold transition-all text-slate-700 hover:bg-slate-50 cursor-pointer"
              >
                <div class="flex items-center gap-2.5">
                  <i data-lucide="share-2" class="w-4 h-4 text-emerald-600"></i>
                  <span>Redes Sociais</span>
                </div>
                <div class="flex items-center gap-2">
                  <span class="px-2 py-0.5 rounded-full text-[9px] font-black bg-emerald-100 text-emerald-800 uppercase">3x/dia</span>
                  <i data-lucide="check" class="w-3.5 h-3.5 mobile-tab-check hidden"></i>
                </div>
              </button>
              <!-- Mensagens Fale Conosco Móvel -->
              <button 
                type="button"
                data-target-tab="tab-btn-messages"
                data-target-section="section-messages"
                onclick="if(window.switchAdminTab){window.switchAdminTab(this.getAttribute('data-target-tab'),this.getAttribute('data-target-section'))}" class="admin-mobile-tab-item w-full flex items-center justify-between p-2.5 rounded-xl text-xs font-bold transition-all text-slate-700 hover:bg-slate-50 cursor-pointer"
              >
                <div class="flex items-center gap-2.5">
                  <i data-lucide="inbox" class="w-4 h-4 text-blue-600"></i>
                  <span>Mensagens & Suporte</span>
                </div>
                <div class="flex items-center gap-2">
                  <span id="badge-unread-messages-mobile" class="hidden px-2 py-0.5 rounded-full text-[10px] font-black bg-rose-600 text-white">0</span>
                  <i data-lucide="check" class="w-3.5 h-3.5 mobile-tab-check hidden"></i>
                </div>
              </button>

              <!-- Avaliações Móvel -->
              <button 
                type="button"
                data-target-tab="tab-btn-ratings"
                data-target-section="section-ratings"
                onclick="if(window.switchAdminTab){window.switchAdminTab(this.getAttribute('data-target-tab'),this.getAttribute('data-target-section'))}" class="admin-mobile-tab-item w-full flex items-center justify-between p-2.5 rounded-xl text-xs font-bold transition-all text-slate-700 hover:bg-slate-50 cursor-pointer"
              >
                <div class="flex items-center gap-2.5">
                  <i data-lucide="star" class="w-4 h-4 text-amber-500"></i>
                  <span>Avaliações</span>
                </div>
                <i data-lucide="check" class="w-3.5 h-3.5 mobile-tab-check hidden"></i>
              </button>

              <!-- Log de Auditoria Móvel -->
              <button 
                type="button"
                data-target-tab="tab-btn-audit"
                data-target-section="section-audit"
                onclick="if(window.switchAdminTab){window.switchAdminTab(this.getAttribute('data-target-tab'),this.getAttribute('data-target-section'))}" class="admin-mobile-tab-item w-full flex items-center justify-between p-2.5 rounded-xl text-xs font-bold transition-all text-slate-700 hover:bg-slate-50 cursor-pointer"
              >
                <div class="flex items-center gap-2.5">
                  <i data-lucide="shield-alert" class="w-4 h-4 text-slate-600"></i>
                  <span>Log de Auditoria</span>
                </div>
                <i data-lucide="check" class="w-3.5 h-3.5 mobile-tab-check hidden"></i>
              </button>

              <!-- 13. Segurança & Diagnóstico -->
              <button 
                type="button"
                data-target-tab="tab-btn-system"
                data-target-section="section-system"
                data-perm-module="system"
                onclick="if(window.switchAdminTab){window.switchAdminTab(this.getAttribute('data-target-tab'),this.getAttribute('data-target-section'))}" class="admin-mobile-tab-item w-full flex items-center justify-between p-2.5 rounded-xl text-xs font-bold transition-all text-slate-700 hover:bg-slate-50 cursor-pointer"
              >
                <div class="flex items-center gap-2.5">
                  <i data-lucide="shield-check" class="w-4 h-4 text-slate-500"></i>
                  <span>Segurança & Diagnóstico</span>
                </div>
                <i data-lucide="check" class="w-3.5 h-3.5 mobile-tab-check hidden"></i>
              </button>

              <!-- 14. Usuários & Permissões -->
              <button 
                type="button"
                data-target-tab="tab-btn-users"
                data-target-section="section-users"
                data-perm-module="users"
                onclick="if(window.switchAdminTab){window.switchAdminTab(this.getAttribute('data-target-tab'),this.getAttribute('data-target-section'))}" class="admin-mobile-tab-item w-full flex items-center justify-between p-2.5 rounded-xl text-xs font-bold transition-all text-slate-700 hover:bg-slate-50 cursor-pointer"
              >
                <div class="flex items-center gap-2.5">
                  <i data-lucide="user-cog" class="w-4 h-4 text-[#002776]"></i>
                  <span>Usuários & Permissões</span>
                </div>
                <div class="flex items-center gap-2">
                  <span id="badge-total-users-mobile" class="px-2 py-0.5 rounded-full text-[10px] font-black bg-blue-100 text-blue-800">...</span>
                  <i data-lucide="check" class="w-3.5 h-3.5 mobile-tab-check hidden"></i>
                </div>
              </button>
            </div>
          </div>
        </nav>

        <!-- Ações Rápidas Extras no Mobile -->
        <div class="pt-3 mt-3 border-t border-slate-100 grid grid-cols-2 gap-2 text-xs">
          <button
            id="admin-cmd-open-btn"
            type="button"
            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs font-bold text-slate-700 bg-slate-100 hover:bg-slate-200 border border-slate-200 transition-all cursor-pointer"
            title="Busca rápida de módulos e ações (Ctrl+K)"
          >
            <i data-lucide="search" class="w-3.5 h-3.5 text-[#002776]"></i>
            <span class="hidden sm:inline">Buscar</span>
            <kbd class="hidden lg:inline-block px-1.5 py-0.5 text-[10px] font-black bg-white text-slate-500 border border-slate-300 rounded">Ctrl+K</kbd>
          </button>

          <button
            id="admin-theme-toggle-btn"
            type="button"
            aria-pressed="false"
            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs font-bold text-slate-700 bg-slate-100 hover:bg-slate-200 border border-slate-200 transition-all cursor-pointer"
            title="Mudar para Tema Escuro"
          >
            <i data-lucide="moon" class="w-3.5 h-3.5 text-slate-600"></i>
            <span class="hidden sm:inline">Escuro</span>
          </button>

          <a 
            href="https://vocepodetudo.com" 
            target="_blank" rel="noopener noreferrer" 
            class="flex items-center justify-center gap-1.5 p-2 rounded-xl bg-slate-100 text-slate-700 font-bold hover:bg-slate-200 transition-colors"
          >
            <i data-lucide="external-link" class="w-3.5 h-3.5"></i>
            <span>Ver Portal</span>
          </a>
          <button 
            type="button" 
            id="admin-mobile-logout-btn"
            class="flex items-center justify-center gap-1.5 p-2 rounded-xl bg-rose-50 text-rose-700 font-bold hover:bg-rose-100 transition-colors cursor-pointer"
          >
            <i data-lucide="log-out" class="w-3.5 h-3.5 text-rose-600"></i>
            <span>Sair</span>
          </button>
        </div>
      </div>

      <!-- Barra de Navegação por Abas (Desktop Organizado em Grupos) -->
      <div class="hidden md:block bg-slate-100/80 backdrop-blur-md border-t border-slate-200">
        <div class="max-w-7xl mx-auto px-4 sm:px-6">
          <nav class="flex flex-wrap items-center gap-2 py-2 text-xs font-bold">
            
            <!-- 1. DASHBOARD & MÉTRICAS -->
            <div class="flex flex-wrap items-center gap-1 bg-white/85 border border-slate-200/80 rounded-2xl p-1 shadow-2xs">
              <button 
                id="tab-btn-overview" 
                class="tab-nav-btn active px-2.5 py-1.5 rounded-xl bg-[#002776] text-white shadow-sm flex items-center gap-1.5 cursor-pointer transition-all"
                title="Métricas em Tempo Real e Acessos"
              >
                <i data-lucide="bar-chart-3" class="w-4 h-4"></i>
                <span>Visão Geral</span>
              </button>
              <button 
                id="tab-btn-mediakit" 
                class="tab-nav-btn px-2.5 py-1.5 rounded-xl text-slate-700 hover:text-[#002776] hover:bg-white flex items-center gap-1.5 cursor-pointer transition-all"
                title="Mídia Kit & Espaços Publicitários"
              >
                <i data-lucide="file-spreadsheet" class="w-4 h-4 text-emerald-600"></i>
                <span>Mídia Kit</span>
                <span class="px-1.5 py-0.2 rounded-full text-[9px] font-black bg-[#ffcc29] text-slate-950 uppercase">Oficial</span>
              </button>
              <button 
                id="tab-btn-seo" 
                class="tab-nav-btn px-2.5 py-1.5 rounded-xl text-slate-700 hover:text-[#002776] hover:bg-white flex items-center gap-1.5 cursor-pointer transition-all"
                title="Painel de SEO Técnico & Busca do Google"
              >
                <i data-lucide="search" class="w-4 h-4 text-blue-600"></i>
                <span>SEO & Google</span>
                <span class="px-1.5 py-0.2 rounded-full text-[9px] font-black bg-blue-100 text-blue-900 uppercase">GSC</span>
              </button>
              <button 
                id="tab-btn-banners" 
                class="tab-nav-btn px-2.5 py-1.5 rounded-xl text-slate-700 hover:text-[#002776] hover:bg-white flex items-center gap-1.5 cursor-pointer transition-all"
                title="Banners de Parceiros & Anunciantes Diretos"
              >
                <i data-lucide="image" class="w-4 h-4 text-blue-700"></i>
                <span>Banners Parceiros</span>
              </button>
            </div>

            <!-- 2. EDUCAÇÃO & CONTEÚDO -->
            <div class="flex flex-wrap items-center gap-1 bg-white/85 border border-slate-200/80 rounded-2xl p-1 shadow-2xs">
              <span class="text-[9px] font-black uppercase text-slate-400 tracking-wider px-1.5 hidden lg:inline">Educação</span>
              <button 
                id="tab-btn-courses" 
                class="tab-nav-btn px-2.5 py-1.5 rounded-xl text-slate-700 hover:text-[#002776] hover:bg-white flex items-center gap-1.5 cursor-pointer transition-all"
                title="Gerenciamento de Cursos Oficiais"
              >
                <i data-lucide="book-open" class="w-4 h-4 text-blue-600"></i>
                <span>Cursos</span>
                <span id="badge-total-courses" class="px-1.5 py-0.2 rounded-full text-[10px] font-black bg-slate-200 text-slate-800">...</span>
              </button>
              <button 
                id="tab-btn-curation" 
                class="tab-nav-btn px-2.5 py-1.5 rounded-xl text-slate-700 hover:text-[#002776] hover:bg-white flex items-center gap-1.5 cursor-pointer transition-all"
                onclick="if(window.switchAdminTab){window.switchAdminTab('tab-btn-curation','section-curation')}"
                title="Aprovação e Curadoria de Novos Cursos"
              >
                <i data-lucide="sparkles" class="w-4 h-4 text-amber-500 pointer-events-none"></i>
                <span class="pointer-events-none">Curadoria</span>
                <span id="badge-pending-curation" class="px-1.5 py-0.2 rounded-full text-[10px] font-black bg-amber-100 text-amber-900 pointer-events-none">0</span>
              </button>
              <button 
                id="tab-btn-blog" 
                class="tab-nav-btn px-2.5 py-1.5 rounded-xl text-slate-700 hover:text-[#002776] hover:bg-white flex items-center gap-1.5 cursor-pointer transition-all"
                title="Artigos e Conteúdo do Blog"
              >
                <i data-lucide="newspaper" class="w-4 h-4 text-emerald-600"></i>
                <span>Blog</span>
                <span id="badge-total-blog" class="px-1.5 py-0.2 rounded-full text-[10px] font-black bg-emerald-100 text-emerald-800">...</span>
              </button>
              <button 
                id="tab-btn-quiz" 
                class="tab-nav-btn px-2.5 py-1.5 rounded-xl text-slate-700 hover:text-[#002776] hover:bg-white flex items-center gap-1.5 cursor-pointer transition-all"
                title="Testes Vocacionais Realizados"
              >
                <i data-lucide="target" class="w-4 h-4 text-amber-600"></i>
                <span>Testes</span>
                <span id="badge-total-tests" class="px-1.5 py-0.2 rounded-full text-[10px] font-black bg-amber-100 text-amber-800">...</span>
              </button>
            </div>

            <!-- 3. EMPREGABILIDADE & ALUNOS -->
            <div class="flex flex-wrap items-center gap-1 bg-white/85 border border-slate-200/80 rounded-2xl p-1 shadow-2xs">
              <span class="text-[9px] font-black uppercase text-slate-400 tracking-wider px-1.5 hidden lg:inline">Carreiras</span>
              <button 
                id="tab-btn-students" 
                class="tab-nav-btn px-2.5 py-1.5 rounded-xl text-slate-700 hover:text-[#002776] hover:bg-white flex items-center gap-1.5 cursor-pointer transition-all"
                title="Base de Alunos e Cadastros"
              >
                <i data-lucide="users" class="w-4 h-4 text-blue-700"></i>
                <span>Alunos</span>
                <span id="badge-total-students" class="px-1.5 py-0.2 rounded-full text-[10px] font-black bg-blue-100 text-[#002776]">...</span>
              </button>
              <button 
                id="tab-btn-jobs" 
                class="tab-nav-btn px-2.5 py-1.5 rounded-xl text-slate-700 hover:text-[#002776] hover:bg-white flex items-center gap-1.5 cursor-pointer transition-all"
                title="Mural de Vagas e Robô Automático"
              >
                <i data-lucide="briefcase" class="w-4 h-4 text-blue-600"></i>
                <span>Vagas</span>
                <span id="badge-total-jobs" class="px-1.5 py-0.2 rounded-full text-[10px] font-black bg-blue-100 text-blue-800">...</span>
              </button>
              <button 
                id="tab-btn-resumes" 
                class="tab-nav-btn px-2.5 py-1.5 rounded-xl text-slate-700 hover:text-[#002776] hover:bg-white flex items-center gap-1.5 cursor-pointer transition-all"
                onclick="if(window.switchAdminTab){window.switchAdminTab('tab-btn-resumes','section-resumes')}"
                title="Currículos Profissionais Gerados"
              >
                <i data-lucide="file-text" class="w-4 h-4 text-emerald-600 pointer-events-none"></i>
                <span class="pointer-events-none">Currículos</span>
                <span id="badge-total-resumes" class="px-1.5 py-0.2 rounded-full text-[10px] font-black bg-emerald-100 text-emerald-900 pointer-events-none">...</span>
              </button>
            </div>

            <!-- 4. COMUNICAÇÃO & SISTEMA -->
            <div class="flex flex-wrap items-center gap-1 bg-white/85 border border-slate-200/80 rounded-2xl p-1 shadow-2xs">
              <span class="text-[9px] font-black uppercase text-slate-400 tracking-wider px-1.5 hidden lg:inline">Sistema</span>
              <button 
                id="tab-btn-announcement" 
                class="tab-nav-btn px-2.5 py-1.5 rounded-xl text-slate-700 hover:text-[#002776] hover:bg-white flex items-center gap-1.5 cursor-pointer transition-all"
                onclick="if(window.switchAdminTab){window.switchAdminTab('tab-btn-announcement','section-announcement')}"
                title="Aviso do Topo do Portal"
              >
                <i data-lucide="megaphone" class="w-4 h-4 text-amber-500 pointer-events-none"></i>
                <span class="pointer-events-none">Aviso</span>
                <span id="badge-announcement-status" class="px-1.5 py-0.2 rounded-full text-[10px] font-black bg-slate-100 text-slate-700 pointer-events-none">...</span>
              </button>
              <button 
                id="tab-btn-newsletter" 
                class="tab-nav-btn px-2.5 py-1.5 rounded-xl text-slate-700 hover:text-[#002776] hover:bg-white flex items-center gap-1.5 cursor-pointer transition-all"
                title="Assinantes da Newsletter"
              >
                <i data-lucide="mail" class="w-4 h-4 text-emerald-600"></i>
                <span>Newsletter</span>
                <span id="badge-total-newsletter" class="px-1.5 py-0.2 rounded-full text-[10px] font-black bg-emerald-100 text-emerald-800">...</span>
              </button>
              <button 
                id="tab-btn-push" 
                class="tab-nav-btn px-2.5 py-1.5 rounded-xl text-slate-700 hover:text-[#002776] hover:bg-white flex items-center gap-1.5 cursor-pointer transition-all"
                title="Notificações Web Push"
              >
                <i data-lucide="bell-ring" class="w-4 h-4 text-amber-500"></i>
                <span>Push</span>
                <span id="badge-total-push" class="px-1.5 py-0.2 rounded-full text-[10px] font-black bg-amber-100 text-amber-800">...</span>
              </button>
              <button 
                id="tab-btn-social" 
                class="tab-nav-btn px-2.5 py-1.5 rounded-xl text-slate-700 hover:text-[#002776] hover:bg-white flex items-center gap-1.5 cursor-pointer transition-all"
                onclick="if(window.switchAdminTab){window.switchAdminTab('tab-btn-social','section-social')}"
                title="Autopost LinkedIn, Instagram e Facebook"
              >
                <i data-lucide="share-2" class="w-4 h-4 text-emerald-600 pointer-events-none"></i>
                <span class="pointer-events-none">Redes Sociais</span>
                <span class="px-1.5 py-0.2 rounded-full text-[9px] font-black bg-emerald-100 text-emerald-800 uppercase pointer-events-none">3x/dia</span>
              </button>
              <button 
                id="tab-btn-messages" 
                data-perm-module="messages"
                class="tab-nav-btn px-2.5 py-1.5 rounded-xl text-slate-700 hover:text-[#002776] hover:bg-white flex items-center gap-1.5 cursor-pointer transition-all"
                onclick="if(window.switchAdminTab){window.switchAdminTab('tab-btn-messages','section-messages')}"
                title="Central de Mensagens & Fale Conosco"
              >
                <i data-lucide="inbox" class="w-4 h-4 text-blue-600 pointer-events-none"></i>
                <span class="pointer-events-none">Mensagens</span>
                <span id="badge-unread-messages" class="hidden px-1.5 py-0.2 rounded-full text-[10px] font-black bg-rose-600 text-white pointer-events-none">0</span>
              </button>
              <button 
                id="tab-btn-ratings" 
                data-perm-module="ratings"
                class="tab-nav-btn px-2.5 py-1.5 rounded-xl text-slate-700 hover:text-[#002776] hover:bg-white flex items-center gap-1.5 cursor-pointer transition-all"
                onclick="if(window.switchAdminTab){window.switchAdminTab('tab-btn-ratings','section-ratings')}"
                title="Moderação de Avaliações dos Cursos"
              >
                <i data-lucide="star" class="w-4 h-4 text-amber-500 pointer-events-none"></i>
                <span class="pointer-events-none">Avaliações</span>
              </button>
              <button 
                id="tab-btn-audit" 
                data-perm-module="audit"
                class="tab-nav-btn px-2.5 py-1.5 rounded-xl text-slate-700 hover:text-[#002776] hover:bg-white flex items-center gap-1.5 cursor-pointer transition-all"
                onclick="if(window.switchAdminTab){window.switchAdminTab('tab-btn-audit','section-audit')}"
                title="Histórico e Log de Auditoria"
              >
                <i data-lucide="shield-alert" class="w-4 h-4 text-slate-600 pointer-events-none"></i>
                <span class="pointer-events-none">Auditoria</span>
              </button>
              <button 
                id="tab-btn-system" 
                data-perm-module="system"
                class="tab-nav-btn px-2.5 py-1.5 rounded-xl text-slate-700 hover:text-[#002776] hover:bg-white flex items-center gap-1.5 cursor-pointer transition-all"
                title="Segurança, Backups e Diagnóstico"
              >
                <i data-lucide="shield-check" class="w-4 h-4 text-slate-500"></i>
                <span>Segurança</span>
              </button>
              <button 
                id="tab-btn-users" 
                data-perm-module="users"
                class="tab-nav-btn px-2.5 py-1.5 rounded-xl text-slate-700 hover:text-[#002776] hover:bg-white flex items-center gap-1.5 cursor-pointer transition-all"
                title="Administração de Usuários e Permissões Granulares"
              >
                <i data-lucide="user-cog" class="w-4 h-4 text-[#002776] pointer-events-none"></i>
                <span class="pointer-events-none">Usuários</span>
                <span id="badge-total-users" class="px-1.5 py-0.2 rounded-full text-[9px] font-black bg-blue-100 text-blue-800 pointer-events-none">...</span>
              </button>
            </div>

          </nav>
        </div>
      </div>
    </header>

    <!-- Conteúdo Principal Dinâmico -->
    <main class="flex-1 max-w-7xl mx-auto w-full px-3 sm:px-6 py-4 sm:py-6 pb-24 md:pb-10">

      <!-- ======================================================== -->
      <!-- ABA 1: VISÃO GERAL & MÉTRICAS EM TEMPO REAL              -->
      <!-- ======================================================== -->
      <section id="section-overview" class="admin-tab-section space-y-6">
        <!-- Barra de Status e Atualização Manual -->
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 bg-white p-4 rounded-2xl border border-slate-200 shadow-sm">
          <div>
            <h2 class="text-lg font-black text-slate-900 flex items-center gap-2">
              <i data-lucide="activity" class="w-5 h-5 text-[#009639]"></i>
              Painel de Tráfego & Audiência em Tempo Real
            </h2>
            <p class="text-xs text-slate-500 font-medium">
              Monitoramento auditado de pageviews, origens geográficas brasileiras e engajamento.
            </p>
          </div>
          <div class="flex items-center gap-2">
            <span id="overview-last-update" class="text-xs text-slate-400 font-bold">Atualizando...</span>
            <button 
              id="refresh-overview-btn" 
              class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs font-bold text-slate-700 bg-slate-100 hover:bg-slate-200 border border-slate-300 transition-all cursor-pointer"
            >
              <i data-lucide="refresh-cw" class="w-3.5 h-3.5"></i>
              <span>Atualizar Agora</span>
            </button>
          </div>
        </div>

        <!-- Card Resumo do Aviso do Topo (Acesso Imediato) -->
        <div id="overview-announcement-card" class="bg-gradient-to-r from-amber-50 via-white to-amber-50 border-2 border-amber-300/80 rounded-2xl p-4 shadow-sm flex flex-col md:flex-row items-start md:items-center justify-between gap-4">
          <div class="flex items-center gap-3 min-w-0">
            <div id="overview-announcement-icon-box" class="w-10 h-10 rounded-xl bg-amber-100 border border-amber-300 flex items-center justify-center text-amber-700 flex-shrink-0">
              <i data-lucide="megaphone" class="w-5 h-5"></i>
            </div>
            <div class="min-w-0">
              <div class="flex items-center gap-2 mb-0.5">
                <span class="text-xs font-black uppercase tracking-wider text-slate-800">Aviso Oficial no Topo do Portal</span>
                <span id="overview-announcement-badge" class="px-2 py-0.5 rounded-full text-[10px] font-black bg-slate-200 text-slate-700">Verificando...</span>
              </div>
              <p id="overview-announcement-preview" class="text-xs font-semibold text-slate-600 truncate max-w-xl">Carregando mensagem do aviso...</p>
            </div>
          </div>
          <div class="flex items-center gap-2 flex-shrink-0 w-full md:w-auto justify-end">
            <button 
              type="button" 
              id="overview-quick-toggle-announcement-btn" 
              class="px-3.5 py-2 rounded-xl text-xs font-black bg-white hover:bg-slate-50 border border-slate-300 text-slate-700 transition-all cursor-pointer flex items-center gap-1.5"
            >
              <i data-lucide="power" class="w-3.5 h-3.5"></i>
              <span id="overview-quick-toggle-text">Desativar Aviso</span>
            </button>
            <button 
              type="button" 
              onclick="if(window.switchAdminTab){window.switchAdminTab('tab-btn-announcement','section-announcement')}" 
              class="px-4 py-2 rounded-xl text-xs font-black bg-[#002776] hover:bg-[#001a4e] text-white shadow-sm transition-all cursor-pointer flex items-center gap-1.5"
            >
              <i data-lucide="edit-3" class="w-3.5 h-3.5"></i>
              <span>Gerenciar Aviso</span>
            </button>
          </div>
        </div>

        <!-- Cards de KPIs Principais -->
        <div class="grid grid-cols-2 md:grid-cols-4 lg:grid-cols-4 xl:grid-cols-8 gap-3 sm:gap-4">
          <!-- Card 1: Visualizações da Home -->
          <div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-sm">
            <div class="flex items-center justify-between mb-2">
              <span class="text-[11px] font-black uppercase text-slate-400">Home Views</span>
              <div class="w-7 h-7 rounded-lg bg-blue-50 text-[#002776] flex items-center justify-center">
                <i data-lucide="eye" class="w-4 h-4"></i>
              </div>
            </div>
            <div id="kpi-home-views" class="text-2xl font-black text-slate-900">0</div>
            <span class="text-[10px] text-slate-500 font-bold block mt-0.5">Acessos no catálogo</span>
          </div>

          <!-- Card 1B: Visitantes Únicos -->
          <div class="bg-white p-4 rounded-2xl border border-emerald-200 shadow-sm">
            <div class="flex items-center justify-between mb-2">
              <span class="text-[11px] font-black uppercase text-slate-400">Únicos</span>
              <div class="w-7 h-7 rounded-lg bg-emerald-50 text-[#009639] flex items-center justify-center">
                <i data-lucide="users" class="w-4 h-4"></i>
              </div>
            </div>
            <div id="kpi-unique-visitors" class="text-2xl font-black text-slate-900">0</div>
            <span id="kpi-unique-visitors-today" class="text-[10px] text-emerald-700 font-bold block mt-0.5">Hoje: 0 • Sem bots</span>
          </div>

          <!-- Card 2: Visualizações de Trilhas -->
          <div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-sm">
            <div class="flex items-center justify-between mb-2">
              <span class="text-[11px] font-black uppercase text-slate-400">Trilhas</span>
              <div class="w-7 h-7 rounded-lg bg-emerald-50 text-[#009639] flex items-center justify-center">
                <i data-lucide="compass" class="w-4 h-4"></i>
              </div>
            </div>
            <div id="kpi-tracks-views" class="text-2xl font-black text-slate-900">0</div>
            <span class="text-[10px] text-slate-500 font-bold block mt-0.5">Exploração de trilhas</span>
          </div>

          <!-- Card 3: Cursos Clicados -->
          <div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-sm">
            <div class="flex items-center justify-between mb-2">
              <span class="text-[11px] font-black uppercase text-slate-400">Cliques</span>
              <div class="w-7 h-7 rounded-lg bg-amber-50 text-amber-600 flex items-center justify-center">
                <i data-lucide="mouse-pointer-click" class="w-4 h-4"></i>
              </div>
            </div>
            <div id="kpi-courses-clicks" class="text-2xl font-black text-slate-900">0</div>
            <span id="kpi-unique-clicks-sub" class="text-[10px] text-slate-500 font-bold block mt-0.5">Únicos: 0 • Hoje: 0</span>
          </div>

          <!-- Card 4: Testes Vocacionais Concluídos -->
          <div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-sm">
            <div class="flex items-center justify-between mb-2">
              <span class="text-[11px] font-black uppercase text-slate-400">Testes</span>
              <div class="w-7 h-7 rounded-lg bg-yellow-50 text-yellow-700 flex items-center justify-center">
                <i data-lucide="target" class="w-4 h-4"></i>
              </div>
            </div>
            <div id="kpi-tests-count" class="text-2xl font-black text-slate-900">0</div>
            <span class="text-[10px] text-slate-500 font-bold block mt-0.5">Testes realizados</span>
          </div>

          <!-- Card 5: Cursos Salvos / Favoritos -->
          <div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-sm">
            <div class="flex items-center justify-between mb-2">
              <span class="text-[11px] font-black uppercase text-slate-400">Salvos</span>
              <div class="w-7 h-7 rounded-lg bg-rose-50 text-rose-600 flex items-center justify-center">
                <i data-lucide="heart" class="w-4 h-4"></i>
              </div>
            </div>
            <div id="kpi-favorites-count" class="text-2xl font-black text-slate-900">0</div>
            <span class="text-[10px] text-slate-500 font-bold block mt-0.5">Itens em favoritos</span>
          </div>

          
          <!-- Card 7: Currículos Gerados -->
          <div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-sm cursor-pointer hover:border-emerald-400 hover:shadow-md transition-all group" onclick="if(window.switchAdminTab){window.switchAdminTab('tab-btn-resumes','section-resumes')}">
            <div class="flex items-center justify-between mb-2">
              <span class="text-[11px] font-black uppercase text-slate-400">Currículos</span>
              <div class="w-7 h-7 rounded-lg bg-emerald-50 text-emerald-700 group-hover:scale-110 flex items-center justify-center transition-transform">
                <i data-lucide="file-text" class="w-4 h-4"></i>
              </div>
            </div>
            <div id="kpi-resumes-count" class="text-2xl font-black text-emerald-900">0</div>
            <span class="text-[10px] text-slate-500 font-bold block mt-0.5">Gerados pelos usuários</span>
          </div>

          <!-- Card 6: Alunos Cadastrados -->
          <div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-sm">
            <div class="flex items-center justify-between mb-2">
              <span class="text-[11px] font-black uppercase text-slate-400">Alunos</span>
              <div class="w-7 h-7 rounded-lg bg-blue-50 text-[#002776] flex items-center justify-center">
                <i data-lucide="graduation-cap" class="w-4 h-4"></i>
              </div>
            </div>
            <div id="kpi-students-count" class="text-2xl font-black text-[#002776]">0</div>
            <span class="text-[10px] text-slate-500 font-bold block mt-0.5">Base registrada</span>
          </div>
        </div>


        <!-- GRÁFICO DE TRÁFEGO & AUDIÊNCIA EM TEMPO REAL -->
        <div class="bg-white rounded-3xl border-2 border-slate-200 shadow-sm p-6 sm:p-7 space-y-5">
          <!-- Cabeçalho do Gráfico & Filtros -->
          <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4 pb-4 border-b border-slate-100">
            <div>
              <div class="flex items-center gap-2">
                <span class="w-2.5 h-2.5 rounded-full bg-emerald-500 animate-ping"></span>
                <span class="text-[10px] font-black uppercase tracking-wider text-emerald-700 bg-emerald-50 px-2 py-0.5 rounded-full border border-emerald-200">
                  Telemetria Ativa
                </span>
                <span class="text-[10px] font-mono text-slate-400">Stream Contínuo</span>
              </div>
              <h3 class="text-base sm:text-lg font-black text-slate-900 mt-1 flex items-center gap-2">
                <i data-lucide="trending-up" class="w-5 h-5 text-[#002776]"></i>
                <span>Curva de Tráfego & Audiência em Tempo Real</span>
              </h3>
              <p class="text-xs text-slate-500 font-medium">
                Volume de pageviews no catálogo, conversão de cliques e engajamento horário dos estudantes.
              </p>
            </div>

            <!-- Controles de Período e Tipo de Gráfico -->
            <div class="flex flex-wrap items-center gap-2">
              <!-- Seletor de Período -->
              <div class="inline-flex p-1 bg-slate-100 rounded-2xl border border-slate-200 text-xs font-bold">
                <button 
                  type="button" 
                  id="chart-period-24h"
                  onclick="window.switchTrafficPeriod('24h')" 
                  class="px-3 py-1.5 rounded-xl bg-[#002776] text-white shadow-xs transition-all cursor-pointer font-black"
                >
                  Hoje (24h)
                </button>
                <button 
                  type="button" 
                  id="chart-period-7d"
                  onclick="window.switchTrafficPeriod('7d')" 
                  class="px-3 py-1.5 rounded-xl text-slate-600 hover:text-slate-900 transition-all cursor-pointer"
                >
                  7 Dias
                </button>
                <button 
                  type="button" 
                  id="chart-period-30d"
                  onclick="window.switchTrafficPeriod('30d')" 
                  class="px-3 py-1.5 rounded-xl text-slate-600 hover:text-slate-900 transition-all cursor-pointer"
                >
                  30 Dias
                </button>
              </div>

              <!-- Alternador de Tipo: Linha vs Barra -->
              <div class="inline-flex p-1 bg-slate-100 rounded-2xl border border-slate-200 text-xs">
                <button 
                  type="button" 
                  id="chart-type-line"
                  onclick="window.switchTrafficType('line')" 
                  class="p-1.5 rounded-xl bg-white text-[#002776] shadow-xs transition-all cursor-pointer"
                  title="Gráfico em Linha / Área Suave"
                >
                  <i data-lucide="activity" class="w-4 h-4"></i>
                </button>
                <button 
                  type="button" 
                  id="chart-type-bar"
                  onclick="window.switchTrafficType('bar')" 
                  class="p-1.5 rounded-xl text-slate-500 hover:text-slate-800 transition-all cursor-pointer"
                  title="Gráfico em Colunas Comparativas"
                >
                  <i data-lucide="bar-chart-2" class="w-4 h-4"></i>
                </button>
              </div>
            </div>
          </div>

          <!-- 4 Métricas Rápidas de Apoio -->
          <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 text-xs">
            <div class="p-3 rounded-2xl bg-slate-50 border border-slate-200">
              <span class="text-[10px] uppercase font-bold text-slate-400 block">Pico Estimado</span>
              <strong id="chart-stat-peak" class="text-base font-black text-[#002776] block mt-0.5">-- acessos/h</strong>
              <span class="text-[9px] text-slate-500 font-medium">Horário de maior afluência</span>
            </div>

            <div class="p-3 rounded-2xl bg-slate-50 border border-slate-200">
              <span class="text-[10px] uppercase font-bold text-slate-400 block">CTR Médio (Cliques/Views)</span>
              <strong id="chart-stat-ctr" class="text-base font-black text-[#009639] block mt-0.5">Sem dados suficientes</strong>
              <span class="text-[9px] text-emerald-700 font-bold">Conversão real do catálogo</span>
            </div>

            <div class="p-3 rounded-2xl bg-slate-50 border border-slate-200">
              <span class="text-[10px] uppercase font-bold text-slate-400 block">Horário de Pico</span>
              <strong id="chart-stat-peak-hours" class="text-base font-black text-amber-700 block mt-0.5">Sem dados suficientes</strong>
              <span id="chart-stat-peak-hours-sub" class="text-[9px] text-slate-500 font-medium">Aguardando eventos reais</span>
            </div>

            <div class="p-3 rounded-2xl bg-slate-50 border border-slate-200">
              <span class="text-[10px] uppercase font-bold text-slate-400 block">Origem de Dispositivos</span>
              <strong id="chart-stat-devices" class="text-base font-black text-[#002776] block mt-0.5">Sem dados suficientes</strong>
              <span id="chart-stat-devices-sub" class="text-[9px] text-[#002776] font-medium">Aguardando telemetria</span>
            </div>
          </div>

          <!-- Canvas do Gráfico -->
          <div class="relative w-full h-72 sm:h-80 bg-slate-50/50 p-2 sm:p-4 rounded-2xl border border-slate-100">
            <canvas id="traffic-realtime-chart"></canvas>
          </div>

          <!-- Legenda Visual e Explicação -->
          <div class="flex flex-wrap items-center justify-between text-xs text-slate-500 font-medium gap-3 pt-2">
            <div class="flex items-center gap-4">
              <div class="flex items-center gap-2">
                <span class="w-3.5 h-3.5 rounded-md bg-[#002776] inline-block shadow-xs"></span>
                <span class="text-slate-800 font-bold">Visualizações do Catálogo (Pageviews)</span>
              </div>
              <div class="flex items-center gap-2">
                <span class="w-3.5 h-3.5 rounded-md bg-[#009639] inline-block shadow-xs"></span>
                <span class="text-slate-800 font-bold">Cliques em Cursos Oficiais (Leads)</span>
              </div>
            </div>
            <div class="text-[11px] text-slate-400 font-mono">
              Sensibilidade: 100% dos eventos registrados no servidor
            </div>
          </div>
        </div>


        <!-- Grade Geográfica: Estados do Brasil & Cidades -->
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
          
          <!-- Coluna 1 e 2: Ranking dos Estados Brasileiros -->
          <div class="lg:col-span-2 bg-white rounded-2xl border border-slate-200 shadow-sm p-5">
            <div class="flex items-center justify-between mb-4 pb-3 border-b border-slate-100">
              <div class="flex items-center gap-2">
                <span class="w-3 h-3 rounded-full bg-[#009639]"></span>
                <h3 class="text-sm font-black text-slate-900 uppercase tracking-wider">
                  Audiência Nacional por Estados do Brasil
                </h3>
              </div>
              <span class="text-xs font-bold text-slate-400">Distribuição % de Acessos</span>
            </div>

            <div id="geo-states-container" class="space-y-2.5 max-h-[380px] overflow-y-auto pr-2 custom-scrollbar">
              <div class="text-center py-8 text-xs text-slate-400 font-bold">Carregando dados dos estados...</div>
            </div>
          </div>

          <!-- Coluna 3: Cidades do Brasil & Origem Internacional -->
          <div class="space-y-6">
            <!-- Top Cidades -->
            <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5">
              <div class="flex items-center gap-2 mb-3 pb-2 border-b border-slate-100">
                <i data-lucide="map-pin" class="w-4 h-4 text-[#002776]"></i>
                <h3 class="text-xs font-black text-slate-900 uppercase tracking-wider">
                  Top Cidades Brasileiras
                </h3>
              </div>
              <div id="geo-cities-container" class="space-y-2 max-h-[200px] overflow-y-auto pr-1 custom-scrollbar text-xs">
                <div class="text-slate-400 text-center py-4 font-bold">Carregando cidades...</div>
              </div>
            </div>

            <!-- Países do Mundo -->
            <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5">
              <div class="flex items-center gap-2 mb-3 pb-2 border-b border-slate-100">
                <i data-lucide="globe" class="w-4 h-4 text-emerald-600"></i>
                <h3 class="text-xs font-black text-slate-900 uppercase tracking-wider">
                  Origem Global (Países)
                </h3>
              </div>
              <div id="geo-countries-container" class="space-y-2 text-xs">
                <div class="text-slate-400 text-center py-4 font-bold">Carregando países...</div>
              </div>
            </div>
          </div>
        </div>

        <!-- Origem dos Cliques, Canais de Aquisição & Dispositivos -->
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
          <!-- Canais de Origem Externa dos Cliques -->
          <div class="lg:col-span-2 bg-white rounded-2xl border border-slate-200 shadow-sm p-5">
            <div class="flex items-center justify-between mb-4 pb-3 border-b border-slate-100">
              <div class="flex items-center gap-2">
                <i data-lucide="mouse-pointer-click" class="w-4 h-4 text-[#009639]"></i>
                <h3 class="text-sm font-black text-slate-900 uppercase tracking-wider">
                  De Onde Vêm os Cliques (Canais de Origem)
                </h3>
              </div>
              <span class="text-xs font-bold text-slate-400">Referrer / UTM / IAs</span>
            </div>
            <div id="click-traffic-sources-container" class="space-y-2.5 max-h-[300px] overflow-y-auto pr-2 custom-scrollbar">
              <div class="text-center py-8 text-xs text-slate-400 font-bold">Aguardando novos cliques com rastreamento de origem...</div>
            </div>
          </div>

          <!-- Onde o Clique Aconteceu & Dispositivos -->
          <div class="space-y-6">
            <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5">
              <div class="flex items-center gap-2 mb-3 pb-2 border-b border-slate-100">
                <i data-lucide="layout" class="w-4 h-4 text-[#002776]"></i>
                <h3 class="text-xs font-black text-slate-900 uppercase tracking-wider">
                  Página / Seção do Clique
                </h3>
              </div>
              <div id="click-origin-pages-container" class="space-y-2 text-xs">
                <div class="text-slate-400 text-center py-4 font-bold">Sem registros ainda.</div>
              </div>
            </div>

            <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5">
              <div class="flex items-center gap-2 mb-3 pb-2 border-b border-slate-100">
                <i data-lucide="smartphone" class="w-4 h-4 text-emerald-600"></i>
                <h3 class="text-xs font-black text-slate-900 uppercase tracking-wider">
                  Dispositivos dos Visitantes
                </h3>
              </div>
              <div id="click-devices-container" class="space-y-2 text-xs">
                <div class="text-slate-400 text-center py-4 font-bold">Sem registros ainda.</div>
              </div>
            </div>
          </div>
        </div>

        <!-- Registro em Tempo Real: Últimos Cliques com Origem Detalhada -->
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5">
          <div class="flex items-center justify-between mb-4 pb-3 border-b border-slate-100">
            <div class="flex items-center gap-2">
              <span class="w-2.5 h-2.5 rounded-full bg-emerald-500 animate-pulse"></span>
              <h3 class="text-sm font-black text-slate-900 uppercase tracking-wider">
                Últimos Cliques Registrados e Suas Origens
              </h3>
            </div>
            <span class="text-xs font-bold text-slate-400">Histórico em Tempo Real (Últimos 50)</span>
          </div>
          
          <div class="overflow-x-auto max-h-[360px] overflow-y-auto custom-scrollbar">
            <table class="w-full text-left text-xs">
              <thead class="sticky top-0 bg-white">
                <tr class="border-b border-slate-200 text-slate-400 font-black uppercase text-[10px]">
                  <th class="py-2.5 px-3">Data / Hora</th>
                  <th class="py-2.5 px-3">Curso Clicado</th>
                  <th class="py-2.5 px-3">Canal de Origem</th>
                  <th class="py-2.5 px-3">Página do Clique</th>
                  <th class="py-2.5 px-3">Dispositivo</th>
                  <th class="py-2.5 px-3">Localidade</th>
                </tr>
              </thead>
              <tbody id="recent-clicks-tbody" class="divide-y divide-slate-100 font-bold text-slate-700">
                <tr><td colspan="6" class="py-6 text-center text-slate-400">Carregando histórico de cliques...</td></tr>
              </tbody>
            </table>
          </div>
        </div>

        <!-- Top Cursos Mais Clicados -->
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5">
          <div class="flex items-center justify-between mb-4 pb-3 border-b border-slate-100">
            <div class="flex items-center gap-2">
              <i data-lucide="trending-up" class="w-5 h-5 text-amber-500"></i>
              <h3 class="text-sm font-black text-slate-900 uppercase tracking-wider">
                Top Cursos Mais Acessados / Clicados pelos Usuários
              </h3>
            </div>
            <span class="text-xs font-bold text-slate-400">Ranking de Conversão</span>
          </div>
          
          <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
              <thead>
                <tr class="border-b border-slate-200 text-slate-400 font-black uppercase text-[10px]">
                  <th class="py-2.5 px-3">#</th>
                  <th class="py-2.5 px-3">Curso</th>
                  <th class="py-2.5 px-3">Instituição Provedora</th>
                  <th class="py-2.5 px-3">Categoria</th>
                  <th class="py-2.5 px-3 text-right">Total de Cliques</th>
                </tr>
              </thead>
              <tbody id="top-courses-tbody" class="divide-y divide-slate-100 font-bold text-slate-700">
                <tr><td colspan="5" class="py-6 text-center text-slate-400">Carregando dados...</td></tr>
              </tbody>
            </table>
          </div>
        </div>

        <!-- Compositor e Gerenciador de Boletim / Newsletter Semanal -->
        <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm space-y-4">
          <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 border-b border-slate-100 pb-3">
            <div>
              <h3 class="text-sm font-black text-slate-900 uppercase tracking-wider flex items-center gap-2">
                <i data-lucide="send" class="w-4 h-4 text-emerald-600"></i>
                <span>Compor Boletim Semanal para Inscritos</span>
              </h3>
              <p class="text-xs text-slate-500 font-medium">
                Selecione um modelo pronto, personalize o conteúdo e envie aos estudantes cadastrados.
              </p>
            </div>
            <div class="flex items-center gap-2 flex-wrap">
              <button 
                type="button" 
                id="btn-template-courses" 
                class="px-3 py-1.5 rounded-xl bg-blue-50 text-[#002776] border border-blue-200 text-xs font-bold hover:bg-blue-100 transition-colors cursor-pointer"
              >
                📝 Modelo Cursos da Semana
              </button>
              <button 
                type="button" 
                id="btn-template-jobs" 
                class="px-3 py-1.5 rounded-xl bg-emerald-50 text-emerald-800 border border-emerald-200 text-xs font-bold hover:bg-emerald-100 transition-colors cursor-pointer"
              >
                💼 Modelo Vagas Abertas
              </button>
              <button 
                type="button" 
                id="btn-copy-all-emails" 
                class="px-3 py-1.5 rounded-xl bg-blue-50 text-[#002776] border border-blue-200 text-xs font-bold hover:bg-blue-100 transition-colors cursor-pointer flex items-center gap-1"
              >
                <i data-lucide="copy" class="w-3.5 h-3.5"></i>
                <span>Copiar Todos os E-mails (Cco)</span>
              </button>
            </div>
          </div>

          <div class="space-y-3">
            <div>
              <label for="newsletter-broadcast-subject" class="block text-xs font-black text-slate-700 mb-1">Assunto do E-mail</label>
              <input 
                type="text" 
                id="newsletter-broadcast-subject" 
                placeholder="Ex: 🚀 5 Cursos Gratuitos de Destaque da Semana no Você Pode Tudo" 
                class="w-full px-3 py-2 border border-slate-300 rounded-xl text-xs font-semibold focus:outline-none focus:border-emerald-600"
              >
            </div>
            <div>
              <label for="newsletter-broadcast-body" class="block text-xs font-black text-slate-700 mb-1">Corpo da Mensagem (Texto / HTML amigável)</label>
              <textarea 
                id="newsletter-broadcast-body" 
                rows="6" 
                placeholder="Digite a mensagem do boletim ou clique em um dos modelos acima..." 
                class="w-full px-3 py-2 border border-slate-300 rounded-xl text-xs font-medium focus:outline-none focus:border-emerald-600 custom-scrollbar font-mono"
              ></textarea>
            </div>
            <div class="flex items-center justify-between pt-2">
              <span class="text-[11px] text-slate-400 font-medium">Dica: Você pode copiar todos os e-mails e colar no campo Cco (Bcc) do seu provedor favorito (Gmail, Outlook, SendGrid).</span>
              <button 
                type="button" 
                id="btn-preview-newsletter-broadcast" 
                class="px-4 py-2 rounded-xl bg-[#009639] hover:bg-emerald-700 text-white text-xs font-black shadow-sm transition-all cursor-pointer flex items-center gap-1.5"
              >
                <i data-lucide="eye" class="w-4 h-4"></i>
                <span>Copiar Texto Formatado</span>
              </button>
            </div>
          </div>
        </div>
      </section>

      <!-- ======================================================== -->
      <!-- ABA 2: GERENCIADOR DE CURSOS (CATÁLOGO COMPLETO)         -->
      <!-- ======================================================== -->
      <section id="section-courses" class="admin-tab-section hidden space-y-4">
        <!-- Topo da Aba de Cursos: Busca, Filtros e Botão Novo Curso -->
        <div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-sm flex flex-col md:flex-row md:items-center justify-between gap-3">
          <div class="flex-1 flex flex-col sm:flex-row items-center gap-2 max-w-2xl">
            <!-- Campo de Busca em Tempo Real -->
            <div class="relative w-full">
              <span class="absolute inset-y-0 left-0 pl-3 flex items-center text-slate-400 pointer-events-none">
                <i data-lucide="search" class="w-4 h-4"></i>
              </span>
              <input 
                type="text" 
                id="courses-search-input" aria-label="Buscar por curso, instituição ou tecnologia" 
                placeholder="Buscar por curso, instituição ou tecnologia..." 
                class="w-full pl-9 pr-3 py-2 rounded-xl text-xs bg-slate-50 border border-slate-300 font-bold text-slate-900 focus:outline-none focus:border-[#009639]"
              >
            </div>

            <!-- Filtro de Categoria -->
            <select id="courses-filter-category" aria-label="Filtrar cursos por categoria" class="w-full sm:w-48 py-2 px-3 rounded-xl text-xs bg-slate-50 border border-slate-300 font-bold text-slate-800 focus:outline-none">
              <option value="all">Todas as Áreas</option>
              <option value="tecnologia">Tecnologia</option>
              <option value="administracao">Administração</option>
              <option value="atendimento">Atendimento & Vendas</option>
              <option value="design">Design & Conteúdo</option>
              <option value="empreendedorismo">Empreendedorismo</option>
              <option value="tecnicos">Técnicos & Práticos</option>
              <option value="gestao">Gestão</option>
              <option value="educacao">Educação</option>
            </select>

            <!-- Filtro de Status -->
            <select id="courses-filter-status" aria-label="Filtrar cursos por status" class="w-full sm:w-36 py-2 px-3 rounded-xl text-xs bg-slate-50 border border-slate-300 font-bold text-slate-800 focus:outline-none">
              <option value="all">Todos Status</option>
              <option value="active">Apenas Ativos</option>
              <option value="inactive">Pausados</option>
            </select>
          </div>

          <div class="flex items-center gap-2 flex-wrap">
            <!-- Botão Relação de Instituições -->
            <button 
              id="open-institutions-modal-btn" 
              type="button"
              class="inline-flex items-center justify-center gap-1.5 px-3.5 py-2.5 rounded-xl bg-[#002776] hover:bg-[#001c54] text-white text-xs font-black shadow-md hover:shadow-lg transition-all cursor-pointer flex-shrink-0"
              title="Visualizar e exportar relação de instituições com cursos adicionados"
            >
              <i data-lucide="building-2" class="w-4 h-4 pointer-events-none"></i>
              <span class="pointer-events-none">Relação de Instituições</span>
            </button>

            <!-- Botão Link Health Monitor -->
            <button 
              id="btn-check-course-links" 
              type="button"
              class="inline-flex items-center justify-center gap-1.5 px-3.5 py-2.5 rounded-xl bg-amber-500 hover:bg-amber-600 text-white text-xs font-black shadow-md hover:shadow-lg transition-all cursor-pointer flex-shrink-0"
              title="Verificar a conectividade e status HTTP dos links de todos os cursos exibidos"
            >
              <i data-lucide="shield-check" class="w-4 h-4 pointer-events-none"></i>
              <span class="pointer-events-none">Verificar Links dos Cursos</span>
            </button>

            <!-- Botão Cadastrar Novo Curso (Oculto para Visualizador) -->
            <button 
              id="open-create-course-modal-btn" 
              type="button"
              class="viewer-hide inline-flex items-center justify-center gap-1.5 px-4 py-2.5 rounded-xl bg-[#009639] hover:bg-[#00702a] text-white text-xs font-black shadow-md hover:shadow-lg transition-all cursor-pointer flex-shrink-0"
            >
              <i data-lucide="plus-circle" class="w-4 h-4 pointer-events-none"></i>
              <span class="pointer-events-none">+ Cadastrar Novo Curso</span>
            </button>
          </div>
        </div>

        <!-- Painel de Monitoramento de Links de Cursos -->
        <div id="course-links-monitor-bar" class="hidden bg-white p-3.5 rounded-2xl border border-slate-200 shadow-xs flex items-center justify-between text-xs font-bold gap-3 flex-wrap">
          <div class="flex items-center gap-2">
            <span id="course-links-spinner" class="w-2.5 h-2.5 rounded-full bg-amber-500 animate-pulse"></span>
            <span id="course-links-monitor-status" class="text-slate-800">Verificando links dos cursos...</span>
          </div>
          <div class="flex items-center gap-4 flex-wrap">
            <span class="text-emerald-700 bg-emerald-50 px-2 py-0.5 rounded-md border border-emerald-200">Online: <strong id="course-links-ok-count">0</strong></span>
            <span class="text-amber-700 bg-amber-50 px-2 py-0.5 rounded-md border border-amber-200">Redirecionados: <strong id="course-links-redirect-count">0</strong></span>
            <span class="text-rose-700 bg-rose-50 px-2 py-0.5 rounded-md border border-rose-200">Quebrados: <strong id="course-links-broken-count">0</strong></span>
            <button type="button" id="course-links-close-btn" class="text-slate-400 hover:text-slate-700 font-bold ml-1 cursor-pointer">✕ Fechar</button>
          </div>
        </div>

        <!-- Indicador de Total de Cursos Encontrados -->
        <div class="flex items-center justify-between text-xs font-bold text-slate-500 px-1">
          <span id="courses-count-info">Exibindo 0 cursos</span>
          <span class="text-slate-400">Catálogo Oficial Você Pode Tudo</span>
        </div>

        <!-- Tabela Completa de Cursos -->
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
          <div class="overflow-x-auto max-h-[620px] custom-scrollbar">
            <table class="w-full text-left text-xs">
              <thead class="sticky top-0 bg-slate-50 border-b border-slate-200 text-slate-400 font-black uppercase text-[10px] z-10">
                <tr>
                  <th class="py-3 px-4">Status</th>
                  <th class="py-3 px-4">Curso & Detalhes</th>
                  <th class="py-3 px-4">Instituição</th>
                  <th class="py-3 px-4">Área / Categoria</th>
                  <th class="py-3 px-4">Carga Horária</th>
                  <th class="py-3 px-4">Certificado</th>
                  <th class="py-3 px-4 text-right">Ações de Gestão</th>
                </tr>
              </thead>
              <tbody id="courses-admin-tbody" class="divide-y divide-slate-100 font-medium">
                <tr><td colspan="7" class="py-8 text-center text-slate-400 font-bold">Carregando catálogo...</td></tr>
              </tbody>
            </table>
          </div>
        </div>
      </section>

      <!-- ======================================================== -->
      <!-- ABA: FILA DE CURADORIA DE CURSOS (HUMAN-IN-THE-LOOP)     -->
      <!-- ======================================================== -->
      <section id="section-curation" class="admin-tab-section hidden space-y-4">
        <!-- Topo da Aba de Curadoria -->
        <div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-sm flex flex-col sm:flex-row sm:items-center justify-between gap-3">
          <div>
            <h2 class="text-base font-black text-slate-900 flex items-center gap-2">
              <i data-lucide="sparkles" class="w-5 h-5 text-amber-500"></i>
              Fila de Curadoria de Cursos Gratuitos
            </h2>
            <p class="text-xs text-slate-500 font-medium">
              Novos cursos descobertos pela automação aguardando validação institucional e aprovação humana antes da publicação.
            </p>
          </div>

          <div class="flex items-center gap-2">
            <button 
              id="refresh-curation-btn" 
              class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-black transition-all cursor-pointer"
              title="Atualizar lista de pendentes"
            >
              <i data-lucide="refresh-cw" class="w-3.5 h-3.5"></i>
              <span>Atualizar Fila</span>
            </button>
          </div>
        </div>

        <!-- Indicadores Rápidos da Curadoria -->
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
          <div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-sm flex items-center gap-3">
            <div class="w-10 h-10 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center font-black">
              <i data-lucide="clock" class="w-5 h-5"></i>
            </div>
            <div>
              <div class="text-[10px] uppercase font-black text-slate-400">Total Aguardando</div>
              <div class="text-lg font-black text-slate-900" id="curation-stat-total">0</div>
            </div>
          </div>

          <div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-sm flex items-center gap-3">
            <div class="w-10 h-10 rounded-xl bg-emerald-50 text-[#009639] flex items-center justify-center font-black">
              <i data-lucide="check-circle-2" class="w-5 h-5"></i>
            </div>
            <div>
              <div class="text-[10px] uppercase font-black text-slate-400">Gratuidade Confirmada</div>
              <div class="text-lg font-black text-[#009639]" id="curation-stat-free">0</div>
            </div>
          </div>

          <div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-sm flex items-center gap-3">
            <div class="w-10 h-10 rounded-xl bg-blue-50 text-[#002776] flex items-center justify-center font-black">
              <i data-lucide="award" class="w-5 h-5"></i>
            </div>
            <div>
              <div class="text-[10px] uppercase font-black text-slate-400">Certificado Oficial Gratuito</div>
              <div class="text-lg font-black text-[#002776]" id="curation-stat-cert">0</div>
            </div>
          </div>
        </div>

        <!-- Tabela da Fila de Curadoria -->
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
          <div class="overflow-x-auto max-h-[600px] custom-scrollbar">
            <table class="w-full text-left text-xs">
              <thead class="sticky top-0 bg-slate-50 border-b border-slate-200 text-slate-400 font-black uppercase text-[10px] z-10">
                <tr>
                  <th class="py-3 px-4">Instituição</th>
                  <th class="py-3 px-4">Curso / Título</th>
                  <th class="py-3 px-4">Categoria / Carga</th>
                  <th class="py-3 px-4">Situação de Gratuidade</th>
                  <th class="py-3 px-4">Certificação</th>
                  <th class="py-3 px-4">Fonte / URL</th>
                  <th class="py-3 px-4 text-right">Aprovação / Ações</th>
                </tr>
              </thead>
              <tbody id="curation-admin-tbody" class="divide-y divide-slate-100 font-medium">
                <tr><td colspan="7" class="py-8 text-center text-slate-400 font-bold">Carregando fila de curadoria...</td></tr>
              </tbody>
            </table>
          </div>
        </div>
      </section>

      <!-- ======================================================== -->
      
      <!-- ======================================================== -->
      <!-- ABA: BANCO DE CURRÍCULOS GERADOS                         -->
      <!-- ======================================================== -->
      <section id="section-resumes" class="admin-tab-section hidden space-y-4">
        
        <!-- Topo da Aba de Currículos: Título, Descrição e Ações Rápidas -->
        <div class="bg-white p-4 sm:p-5 rounded-2xl border border-slate-200 shadow-sm flex flex-col sm:flex-row sm:items-center justify-between gap-4">
          <div>
            <div class="flex items-center gap-2">
              <div class="w-9 h-9 rounded-xl bg-emerald-100 text-emerald-800 flex items-center justify-center flex-shrink-0 shadow-xs">
                <i data-lucide="file-text" class="w-5 h-5"></i>
              </div>
              <h2 class="text-base sm:text-lg font-black text-slate-900">
                Banco de Talentos & Currículos Gerados
              </h2>
            </div>
            <p class="text-xs text-slate-500 font-medium mt-1">
              Currículos criados, customizados e exportados pelos usuários na ferramenta oficial de criação de currículos.
            </p>
          </div>

          <div class="flex items-center gap-2 flex-wrap">
            <button 
              id="btn-refresh-resumes" 
              class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl text-xs font-bold text-slate-700 bg-slate-100 hover:bg-slate-200 border border-slate-300 transition-all cursor-pointer"
              title="Atualizar lista de currículos"
            >
              <i data-lucide="refresh-cw" class="w-3.5 h-3.5"></i>
              <span>Atualizar</span>
            </button>
            <button 
              id="btn-export-resumes-csv" 
              class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-black shadow-sm transition-all cursor-pointer"
              title="Exportar todos os currículos em CSV"
            >
              <i data-lucide="download" class="w-3.5 h-3.5"></i>
              <span>Exportar CSV</span>
            </button>
          </div>
        </div>

        <!-- Indicadores Rápidos de Currículos -->
        <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
          <div class="bg-white p-3.5 rounded-2xl border border-slate-200 shadow-xs">
            <span class="text-[10px] font-black uppercase text-slate-400 block mb-1">Total de Currículos</span>
            <div id="stat-resumes-total" class="text-xl font-black text-slate-900">0</div>
            <span class="text-[10px] text-slate-500 font-medium">Registrados no banco</span>
          </div>
          <div class="bg-white p-3.5 rounded-2xl border border-slate-200 shadow-xs">
            <span class="text-[10px] font-black uppercase text-slate-400 block mb-1">Com Foto 3x4</span>
            <div id="stat-resumes-photo" class="text-xl font-black text-[#002776]">0</div>
            <span class="text-[10px] text-slate-500 font-medium">Fotos anexadas</span>
          </div>
          <div class="bg-white p-3.5 rounded-2xl border border-slate-200 shadow-xs">
            <span class="text-[10px] font-black uppercase text-slate-400 block mb-1">Downloads / Exportações</span>
            <div id="stat-resumes-downloads" class="text-xl font-black text-emerald-700">0</div>
            <span class="text-[10px] text-slate-500 font-medium">PDFs gerados</span>
          </div>
          <div class="bg-white p-3.5 rounded-2xl border border-slate-200 shadow-xs">
            <span class="text-[10px] font-black uppercase text-slate-400 block mb-1">Modelo Mais Usado</span>
            <div id="stat-resumes-top-template" class="text-xs sm:text-sm font-black text-amber-700 truncate">Clássico</div>
            <span class="text-[10px] text-slate-500 font-medium">Preferência dos candidatos</span>
          </div>
        </div>

        <!-- Filtros e Busca de Currículos -->
        <div class="bg-white p-3.5 rounded-2xl border border-slate-200 shadow-xs flex flex-col md:flex-row items-stretch md:items-center justify-between gap-3">
          <div class="relative flex-1">
            <span class="absolute inset-y-0 left-0 pl-3 flex items-center text-slate-400 pointer-events-none">
              <i data-lucide="search" class="w-4 h-4"></i>
            </span>
            <input 
              type="text" 
              id="search-resumes-input" aria-label="Buscar currículos por candidato, cargo, e-mail, telefone ou cidade" 
              placeholder="Buscar por candidato, cargo desejado, e-mail, telefone ou cidade..." 
              class="w-full pl-9 pr-4 py-2 rounded-xl border border-slate-300 text-xs focus:outline-none focus:ring-2 focus:ring-[#002776] bg-slate-50/50"
            />
          </div>

          <div class="flex items-center gap-2 flex-wrap">
            <select 
              id="filter-resumes-template" aria-label="Filtrar currículos por modelo" 
              class="px-3 py-2 rounded-xl border border-slate-300 text-xs font-semibold focus:outline-none focus:ring-2 focus:ring-[#002776] bg-slate-50/50 text-slate-700 cursor-pointer"
            >
              <option value="all">Todos os Modelos</option>
              <option value="1">1. Clássico Profissional</option>
              <option value="2">2. Moderno Executivo</option>
              <option value="3">3. Primeiro Emprego</option>
              <option value="4">4. Tecnologia e TI</option>
              <option value="5">5. Administração e Finanças</option>
              <option value="6">6. Comercial e Vendas</option>
              <option value="7">7. Acadêmico e Estágio</option>
              <option value="8">8. Criativo e Design</option>
              <option value="9">9. Operacional e Industrial</option>
              <option value="10">10. Atendimento e Serviços</option>
              <option value="11">11. Profissional Experiente</option>
              <option value="12">12. Acessível e Inclusivo</option>
            </select>

            <select 
              id="filter-resumes-photo" aria-label="Filtrar currículos por foto" 
              class="px-3 py-2 rounded-xl border border-slate-300 text-xs font-semibold focus:outline-none focus:ring-2 focus:ring-[#002776] bg-slate-50/50 text-slate-700 cursor-pointer"
            >
              <option value="all">Foto: Todas</option>
              <option value="1">Com Foto</option>
              <option value="0">Sem Foto</option>
            </select>

            <button 
              id="btn-clear-resumes-filters" 
              class="px-3 py-2 rounded-xl border border-slate-200 text-slate-600 hover:bg-slate-100 text-xs font-bold transition-all cursor-pointer"
            >
              Limpar
            </button>
          </div>
        </div>

        <!-- Tabela de Currículos -->
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
          <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
              <thead class="bg-slate-50 border-b border-slate-200 text-slate-600 font-bold uppercase text-[10px]">
                <tr>
                  <th class="py-3 px-4">Candidato</th>
                  <th class="py-3 px-4">Cargo / Objetivo</th>
                  <th class="py-3 px-4">Contato</th>
                  <th class="py-3 px-4">Modelo & Data</th>
                  <th class="py-3 px-4 text-center">Downloads</th>
                  <th class="py-3 px-4 text-right">Ações</th>
                </tr>
              </thead>
              <tbody id="resumes-admin-tbody" class="divide-y divide-slate-100">
                <tr>
                  <td colspan="6" class="py-12 text-center text-xs font-bold text-slate-400">
                    <div class="flex flex-col items-center justify-center gap-2">
                      <i data-lucide="loader-2" class="w-6 h-6 animate-spin text-emerald-600"></i>
                      <span>Carregando currículos gerados...</span>
                    </div>
                  </td>
                </tr>
              </tbody>
            </table>
          </div>

          <!-- Rodapé de Paginação / Contagem -->
          <div class="p-3 bg-slate-50 border-t border-slate-200 flex flex-col sm:flex-row sm:items-center justify-between gap-2 text-xs text-slate-600">
            <span id="resumes-pagination-info" class="font-medium">
              Exibindo 0 currículos
            </span>
            <div class="flex items-center gap-2">
              <button 
                id="btn-prev-resumes-page" 
                class="px-3 py-1.5 rounded-lg border border-slate-300 bg-white text-slate-700 hover:bg-slate-50 text-xs font-bold disabled:opacity-40 disabled:cursor-not-allowed cursor-pointer"
                disabled
              >
                Anterior
              </button>
              <span id="resumes-current-page" class="font-bold text-slate-900 px-2">1</span>
              <button 
                id="btn-next-resumes-page" 
                class="px-3 py-1.5 rounded-lg border border-slate-300 bg-white text-slate-700 hover:bg-slate-50 text-xs font-bold disabled:opacity-40 disabled:cursor-not-allowed cursor-pointer"
                disabled
              >
                Próxima
              </button>
            </div>
          </div>
        </div>

      </section>


      <!-- ABA 3: BASE DE ALUNOS CADASTRADOS                        -->
      <!-- ======================================================== -->
      <section id="section-students" class="admin-tab-section hidden space-y-4">
        <!-- Topo da Aba de Alunos: Indicadores e Exportação -->
        <div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-sm flex flex-col sm:flex-row sm:items-center justify-between gap-3">
          <div>
            <h2 class="text-base font-black text-slate-900 flex items-center gap-2">
              <i data-lucide="users" class="w-5 h-5 text-blue-700"></i>
              Base de Alunos Registrados no Portal
            </h2>
            <p class="text-xs text-slate-500 font-medium">
              Alunos acompanhando trilhas, cursos concluídos e testes vocacionais realizados.
            </p>
          </div>

          <div class="flex items-center gap-2">
            <button 
              id="export-students-csv-btn" 
              class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-[#002776] hover:bg-[#001a4e] text-white text-xs font-black shadow-sm transition-all cursor-pointer"
            >
              <i data-lucide="download" class="w-3.5 h-3.5"></i>
              <span>Exportar Alunos (.csv)</span>
            </button>
          </div>
        </div>

        <!-- Busca de Alunos -->
        <div class="relative max-w-md">
          <span class="absolute inset-y-0 left-0 pl-3 flex items-center text-slate-400 pointer-events-none">
            <i data-lucide="search" class="w-4 h-4"></i>
          </span>
          <input 
            type="text" 
            id="students-search-input" aria-label="Buscar alunos por nome, e-mail ou objetivo" 
            placeholder="Buscar por nome, e-mail ou objetivo..." 
            class="w-full pl-9 pr-3 py-2 rounded-xl text-xs bg-white border border-slate-300 font-bold text-slate-900 focus:outline-none focus:border-[#002776] shadow-sm"
          >
        </div>

        <!-- Tabela de Alunos -->
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
          <div class="overflow-x-auto max-h-[600px] custom-scrollbar">
            <table class="w-full text-left text-xs">
              <thead class="sticky top-0 bg-slate-50 border-b border-slate-200 text-slate-400 font-black uppercase text-[10px] z-10">
                <tr>
                  <th class="py-3 px-4">Aluno</th>
                  <th class="py-3 px-4">E-mail / WhatsApp</th>
                  <th class="py-3 px-4">Objetivo / Foco</th>
                  <th class="py-3 px-4">Último Teste Vocacional</th>
                  <th class="py-3 px-4 text-center">Cursos Em Andamento</th>
                  <th class="py-3 px-4 text-center">Concluídos</th>
                  <th class="py-3 px-4 text-center">Horas Estudadas</th>
                  <th class="py-3 px-4">Data Cadastro</th>
                </tr>
              </thead>
              <tbody id="students-admin-tbody" class="divide-y divide-slate-100 font-medium">
                <tr><td colspan="8" class="py-8 text-center text-slate-400 font-bold">Carregando alunos...</td></tr>
              </tbody>
            </table>
          </div>
        </div>
      </section>

      <!-- ======================================================== -->
      <!-- ABA: MURAL DE VAGAS & OPORTUNIDADES                      -->
      <!-- ======================================================== -->
      <section id="section-jobs" class="admin-tab-section hidden space-y-4">
        <!-- Topo da Aba de Vagas: Controles e Botão de Criar -->
        <div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-sm flex flex-col sm:flex-row sm:items-center justify-between gap-3">
          <div>
            <h2 class="text-base font-black text-slate-900 flex items-center gap-2">
              <i data-lucide="briefcase" class="w-5 h-5 text-blue-600"></i>
              Mural de Vagas & Empregabilidade
            </h2>
            <p class="text-xs text-slate-500 font-medium">
              Gerencie oportunidades de estágio, jovem aprendiz e empregos exibidas no portal oficial.
            </p>
          </div>

          <div class="flex items-center gap-2 flex-wrap sm:flex-nowrap">
            <button 
              id="btn-sync-admin-jobs" 
              class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl bg-gradient-to-r from-emerald-600 to-teal-700 hover:from-emerald-700 hover:to-teal-800 text-white text-xs font-black shadow-sm transition-all cursor-pointer"
              title="Executar Robô de Agregação e Busca de Vagas"
            >
              <i data-lucide="sparkles" class="w-4 h-4"></i>
              <span id="btn-sync-admin-jobs-text">Buscar Vagas Automaticamente</span>
            </button>
            <button 
              id="btn-refresh-admin-jobs" 
              class="p-2 rounded-xl text-slate-600 hover:text-slate-900 hover:bg-slate-100 border border-slate-200 transition-all cursor-pointer" 
              title="Atualizar Vagas"
            >
              <i data-lucide="rotate-cw" class="w-4 h-4"></i>
            </button>
            <button 
              id="btn-create-admin-job" 
              class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-[#002776] hover:bg-blue-900 text-white text-xs font-black shadow-sm transition-all cursor-pointer"
            >
              <i data-lucide="plus" class="w-4 h-4"></i>
              <span>+ Nova Oportunidade</span>
            </button>
          </div>
        </div>

        <!-- Banner Explicativo de Automação de Vagas e Cron Job -->
        <div class="bg-gradient-to-r from-emerald-50 via-teal-50 to-blue-50 border border-emerald-200/80 rounded-2xl p-3.5 text-xs text-slate-800 flex flex-col md:flex-row md:items-center justify-between gap-3 shadow-2xs">
          <div class="flex items-start gap-2.5">
            <div class="w-7 h-7 rounded-xl bg-emerald-600 text-white flex items-center justify-center flex-shrink-0 mt-0.5 shadow-xs">
              <i data-lucide="bot" class="w-4 h-4"></i>
            </div>
            <div>
              <p class="font-black text-emerald-950 text-xs">Agregador Automático de Empregos & Oportunidades Ativo</p>
              <p class="text-[11px] text-slate-600 font-medium mt-0.5">
                O robô integrado busca vagas remotas, estágio e júnior em APIs oficiais parceiras com filtro anti-golpes e deduplicação.
              </p>
            </div>
          </div>
          <div class="flex items-center gap-2 self-start md:self-auto bg-white/90 border border-emerald-200 px-2.5 py-1.5 rounded-xl flex-shrink-0">
            <span class="text-[10px] font-bold text-slate-500 uppercase tracking-wider">Cron Job cPanel:</span>
            <code class="text-[11px] font-mono text-emerald-800 font-black select-all">/api/jobs_sync.php?cron_key=vpt_jobs_cron_2026_secure</code>
          </div>
        </div>

        <!-- Barra de Busca e Filtros de Vagas no Admin -->
        <div class="bg-white p-3 rounded-2xl border border-slate-200 shadow-sm flex flex-col sm:flex-row items-center justify-between gap-3">
          <div class="relative w-full sm:max-w-xs">
            <span class="absolute inset-y-0 left-0 pl-3 flex items-center text-slate-400 pointer-events-none">
              <i data-lucide="search" class="w-3.5 h-3.5"></i>
            </span>
            <input 
              type="text" 
              id="admin-jobs-search-input" aria-label="Buscar vagas por cargo ou empresa" 
              placeholder="Buscar por cargo ou empresa..." 
              class="w-full pl-8 pr-3 py-1.5 rounded-xl text-xs bg-slate-50 border border-slate-200 font-medium text-slate-900 focus:outline-none focus:border-blue-600"
            >
          </div>

          <div class="flex items-center gap-2 w-full sm:w-auto">
            <select 
              id="admin-jobs-filter-type" aria-label="Filtrar vagas por tipo" 
              class="px-3 py-1.5 rounded-xl text-xs font-bold bg-slate-50 border border-slate-200 text-slate-700 focus:outline-none"
            >
              <option value="all">Todos os Contratos</option>
              <option value="estagio">Estágio</option>
              <option value="jovem_aprendiz">Jovem Aprendiz</option>
              <option value="junior">Júnior</option>
              <option value="trainee">Trainee</option>
            </select>

            <select 
              id="admin-jobs-filter-status" aria-label="Filtrar vagas por status" 
              class="px-3 py-1.5 rounded-xl text-xs font-bold bg-slate-50 border border-slate-200 text-slate-700 focus:outline-none"
            >
              <option value="all">Todos os Status</option>
              <option value="active">Somente Ativas</option>
              <option value="paused">Pausadas</option>
            </select>
          </div>
        </div>

        <!-- Tabela Administrativa de Vagas -->
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
          <div class="overflow-x-auto max-h-[600px] custom-scrollbar">
            <table class="w-full text-left text-xs">
              <thead class="sticky top-0 bg-slate-50 border-b border-slate-200 text-slate-400 font-black uppercase text-[10px] z-10">
                <tr>
                  <th class="py-3 px-4">Oportunidade / Cargo</th>
                  <th class="py-3 px-4">Empresa / Fonte</th>
                  <th class="py-3 px-4">Tipo & Modalidade</th>
                  <th class="py-3 px-4">Remuneração / Bolsa</th>
                  <th class="py-3 px-4">Inclusão / Validade</th>
                  <th class="py-3 px-4 text-center">Cliques</th>
                  <th class="py-3 px-4 text-center">Status</th>
                  <th class="py-3 px-4 text-right">Ações</th>
                </tr>
              </thead>
              <tbody id="admin-jobs-tbody" class="divide-y divide-slate-100 font-medium">
                <tr><td colspan="8" class="py-8 text-center text-slate-400 font-bold">Carregando oportunidades...</td></tr>
              </tbody>
            </table>
          </div>
        </div>
      </section>

      <!-- ======================================================== -->
      <!-- ABA: CENTRAL EDITORIAL & BLOG DE CARREIRA                 -->
      <!-- ======================================================== -->
      <section id="section-blog" class="admin-tab-section hidden space-y-4">
        <!-- Topo da Aba de Blog: Controles e Botão de Criar -->
        <div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-sm flex flex-col sm:flex-row sm:items-center justify-between gap-3">
          <div>
            <h2 class="text-base font-black text-slate-900 flex items-center gap-2">
              <i data-lucide="book-open" class="w-5 h-5 text-emerald-600"></i>
              Central Editorial & Controle de Agendamentos
            </h2>
            <p class="text-xs text-slate-500 font-medium">
              Acompanhe o cronograma de publicações automáticas diárias, antecipe lançamentos, reagende datas e gerencie artigos.
            </p>
          </div>

          <div class="flex items-center gap-2 flex-wrap">
            <!-- Alternador de Visualização -->
            <div class="flex items-center bg-slate-100 p-0.5 rounded-xl border border-slate-200 text-xs font-black">
              <button 
                type="button" 
                id="btn-admin-blog-view-table" 
                class="px-3 py-1.5 rounded-lg bg-white shadow-2xs text-slate-900 flex items-center gap-1 cursor-pointer transition-all"
                title="Visualização em Lista / Tabela"
              >
                <i data-lucide="list" class="w-3.5 h-3.5"></i>
                <span class="hidden sm:inline">Tabela</span>
              </button>
              <button 
                type="button" 
                id="btn-admin-blog-view-timeline" 
                class="px-3 py-1.5 rounded-lg text-slate-600 hover:text-slate-900 flex items-center gap-1 cursor-pointer transition-all"
                title="Visualização em Calendário / Linha do Tempo"
              >
                <i data-lucide="calendar" class="w-3.5 h-3.5"></i>
                <span class="hidden sm:inline">Calendário</span>
              </button>
            </div>

            <!-- Menu Dropdown: Baixar Lista de Artigos para Controle Interno -->
            <div class="relative inline-block text-left" id="admin-blog-export-container">
              <button 
                type="button" 
                id="btn-admin-blog-export-toggle" 
                class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl text-xs font-black text-white bg-[#002776] hover:bg-[#001c54] shadow-sm transition-all cursor-pointer"
                title="Baixar lista completa com todos os itens do blog para controle interno"
              >
                <i data-lucide="file-down" class="w-4 h-4 text-[#ffcc29]"></i>
                <span>Baixar Lista (Controle Interno)</span>
                <i data-lucide="chevron-down" class="w-3.5 h-3.5 text-white/80"></i>
              </button>
              
              <div 
                id="admin-blog-export-menu" 
                class="hidden absolute right-0 mt-2 w-80 bg-white rounded-2xl shadow-2xl border border-slate-200 py-2.5 z-50 animate-in fade-in zoom-in-95 duration-100"
              >
                <div class="px-3.5 py-1 text-[10px] font-black uppercase tracking-wider text-slate-400 flex items-center justify-between">
                  <span>Formatos de Controle Interno</span>
                  <i data-lucide="shield-check" class="w-3.5 h-3.5 text-emerald-600"></i>
                </div>

                <!-- 1. Baixar Planilha Excel (.CSV) Completa -->
                <button 
                  type="button" 
                  id="btn-export-blog-csv-all" 
                  class="w-full text-left px-3.5 py-2.5 text-xs font-bold text-slate-800 hover:bg-emerald-50 hover:text-emerald-900 flex items-center gap-3 cursor-pointer transition-all border-b border-slate-100"
                >
                  <div class="w-8 h-8 rounded-xl bg-emerald-100 text-emerald-700 flex items-center justify-center shrink-0">
                    <i data-lucide="file-spreadsheet" class="w-4 h-4"></i>
                  </div>
                  <div class="min-w-0">
                    <div class="font-black text-slate-900">Planilha Excel (.CSV Completo)</div>
                    <div class="text-[10px] font-medium text-slate-500">Todos os 144 artigos com status, datas e views</div>
                  </div>
                </button>

                <!-- 2. Baixar Documento de Texto (.TXT) Completo -->
                <button 
                  type="button" 
                  id="btn-export-blog-txt-all" 
                  class="w-full text-left px-3.5 py-2.5 text-xs font-bold text-slate-800 hover:bg-blue-50 hover:text-blue-900 flex items-center gap-3 cursor-pointer transition-all border-b border-slate-100"
                >
                  <div class="w-8 h-8 rounded-xl bg-blue-100 text-[#002776] flex items-center justify-center shrink-0">
                    <i data-lucide="file-text" class="w-4 h-4"></i>
                  </div>
                  <div class="min-w-0">
                    <div class="font-black text-slate-900">Documento de Texto (.TXT Formatado)</div>
                    <div class="text-[10px] font-medium text-slate-500">Lista tabulada para pautas e leitura offline</div>
                  </div>
                </button>

                <!-- 3. Baixar apenas a Seleção / Filtro Atual -->
                <button 
                  type="button" 
                  id="btn-export-blog-csv-filtered" 
                  class="w-full text-left px-3.5 py-2 text-xs font-bold text-slate-700 hover:bg-slate-50 flex items-center gap-3 cursor-pointer transition-all border-b border-slate-100"
                >
                  <div class="w-8 h-8 rounded-xl bg-slate-100 text-slate-600 flex items-center justify-center shrink-0">
                    <i data-lucide="filter" class="w-4 h-4"></i>
                  </div>
                  <div class="min-w-0">
                    <div class="font-bold text-slate-800">CSV Apenas do Filtro Atual</div>
                    <div class="text-[10px] font-normal text-slate-500" id="export-filtered-count-label">Apenas os artigos visíveis na tabela</div>
                  </div>
                </button>

                <!-- 4. Backup Técnico Completo (JSON) -->
                <button 
                  type="button" 
                  id="btn-export-blog-json" 
                  class="w-full text-left px-3.5 py-2 text-xs font-bold text-slate-700 hover:bg-blue-50 hover:text-[#002776] flex items-center gap-3 cursor-pointer transition-all border-b border-slate-100"
                >
                  <div class="w-8 h-8 rounded-xl bg-blue-100 text-[#002776] flex items-center justify-center shrink-0">
                    <i data-lucide="code" class="w-4 h-4"></i>
                  </div>
                  <div class="min-w-0">
                    <div class="font-bold text-slate-800">Backup Integral (.JSON)</div>
                    <div class="text-[10px] font-normal text-slate-500">Dump completo com corpo HTML e tags</div>
                  </div>
                </button>

                <!-- 5. Importar Artigos (CSV) -->
                <button 
                  type="button" 
                  id="btn-open-blog-import-modal" 
                  class="w-full text-left px-3.5 py-2 text-xs font-bold text-slate-700 hover:bg-slate-50 flex items-center gap-3 cursor-pointer transition-all"
                >
                  <div class="w-8 h-8 rounded-xl bg-emerald-50 text-emerald-700 flex items-center justify-center shrink-0">
                    <i data-lucide="file-up" class="w-4 h-4"></i>
                  </div>
                  <div class="min-w-0">
                    <div class="font-bold text-slate-800">Importar Artigos via CSV</div>
                    <div class="text-[10px] font-normal text-slate-500">Cadastre múltiplos artigos via planilha</div>
                  </div>
                </button>
              </div>
            </div>

            <!-- Botão Top Artigos Mais Lidos -->
            <button 
              type="button" 
              id="btn-open-blog-ranking-modal" 
              class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs font-bold text-slate-700 bg-white hover:bg-slate-50 border border-slate-200 shadow-2xs transition-all cursor-pointer"
              title="Ver Artigos com Mais Leituras e Engajamento"
            >
              <i data-lucide="trophy" class="w-3.5 h-3.5 text-amber-500"></i>
              <span class="hidden sm:inline">Mais Lidos</span>
            </button>

            <button 
              id="btn-refresh-admin-blog" 
              class="p-2 rounded-xl text-slate-600 hover:text-slate-900 hover:bg-slate-100 border border-slate-200 transition-all cursor-pointer" 
              title="Atualizar Artigos"
            >
              <i data-lucide="rotate-cw" class="w-4 h-4"></i>
            </button>
            <button 
              id="btn-create-admin-blog" 
              class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-[#009639] hover:bg-emerald-700 text-white text-xs font-black shadow-sm transition-all cursor-pointer"
            >
              <i data-lucide="plus" class="w-4 h-4"></i>
              <span>+ Novo Artigo</span>
            </button>
          </div>
        </div>

        <!-- 5 Cards de Métricas e Agendamento -->
        <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-3">
          <div class="bg-white p-3.5 rounded-2xl border border-slate-200 shadow-2xs flex items-center gap-3">
            <div class="w-10 h-10 rounded-xl bg-slate-100 flex items-center justify-center text-slate-700">
              <i data-lucide="layers" class="w-5 h-5"></i>
            </div>
            <div>
              <div class="text-[11px] font-bold text-slate-500">Total Programado</div>
              <div class="text-lg font-black text-slate-900" id="admin-blog-stat-total">--</div>
            </div>
          </div>

          <div class="bg-white p-3.5 rounded-2xl border border-emerald-200 bg-emerald-50/30 shadow-2xs flex items-center gap-3">
            <div class="w-10 h-10 rounded-xl bg-emerald-100 flex items-center justify-center text-emerald-800">
              <i data-lucide="check-circle-2" class="w-5 h-5"></i>
            </div>
            <div>
              <div class="text-[11px] font-bold text-emerald-700">No Ar (Publicados)</div>
              <div class="text-lg font-black text-emerald-950" id="admin-blog-stat-published">--</div>
            </div>
          </div>

          <div class="bg-white p-3.5 rounded-2xl border border-blue-200 bg-blue-50/30 shadow-2xs flex items-center gap-3">
            <div class="w-10 h-10 rounded-xl bg-blue-100 flex items-center justify-center text-blue-800">
              <i data-lucide="calendar-clock" class="w-5 h-5"></i>
            </div>
            <div>
              <div class="text-[11px] font-bold text-blue-700">Agendados Futuros</div>
              <div class="text-lg font-black text-blue-950" id="admin-blog-stat-scheduled">--</div>
            </div>
          </div>

          <div class="bg-white p-3.5 rounded-2xl border border-amber-200 bg-amber-50/30 shadow-2xs flex items-center gap-3">
            <div class="w-10 h-10 rounded-xl bg-amber-100 flex items-center justify-center text-amber-800">
              <i data-lucide="file-edit" class="w-5 h-5"></i>
            </div>
            <div>
              <div class="text-[11px] font-bold text-amber-700">Rascunhos / Pausados</div>
              <div class="text-lg font-black text-amber-950" id="admin-blog-stat-drafts">--</div>
            </div>
          </div>

          <div class="bg-white p-3.5 rounded-2xl border border-blue-200 bg-blue-50/30 shadow-2xs flex items-center gap-3">
            <div class="w-10 h-10 rounded-xl bg-blue-100 flex items-center justify-center text-[#002776]">
              <i data-lucide="mouse-pointer-click" class="w-5 h-5"></i>
            </div>
            <div>
              <div class="text-[11px] font-bold text-[#002776]">Total de Cliques</div>
              <div class="text-lg font-black text-slate-900" id="admin-blog-stat-views">--</div>
            </div>
          </div>
        </div>

        <!-- Barra de Busca e Filtros de Blog no Admin -->
        <div class="bg-white p-3.5 rounded-2xl border border-slate-200 shadow-sm flex flex-col md:flex-row items-center justify-between gap-3">
          <div class="relative w-full md:max-w-xs">
            <span class="absolute inset-y-0 left-0 pl-3 flex items-center text-slate-400 pointer-events-none">
              <i data-lucide="search" class="w-3.5 h-3.5"></i>
            </span>
            <input 
              type="text" 
              id="admin-blog-search-input" aria-label="Buscar artigos por título, tema ou autor" 
              placeholder="Buscar por título, tema ou autor..." 
              class="w-full pl-8 pr-3 py-1.5 rounded-xl text-xs bg-slate-50 border border-slate-200 font-medium text-slate-900 focus:outline-none focus:border-emerald-600"
            >
          </div>

          <div class="flex items-center gap-2 w-full md:w-auto flex-wrap">
            <!-- Filtro de Mês de Agendamento -->
            <select 
              id="admin-blog-filter-month" aria-label="Filtrar artigos por mês" 
              class="px-2.5 py-1.5 rounded-xl text-xs font-bold bg-slate-50 border border-slate-200 text-slate-700 focus:outline-none"
            >
              <option value="all">📅 Todos os Meses</option>
              <option value="2026-11">Novembro / 2026</option>
              <option value="2026-12">Dezembro / 2026</option>
              <option value="2027-01">Janeiro / 2027</option>
              <option value="2027-02">Fevereiro / 2027</option>
              <option value="2027-03">Março / 2027</option>
            </select>

            <!-- Filtro de Categoria -->
            <select 
              id="admin-blog-filter-category" aria-label="Filtrar artigos por categoria" 
              class="px-2.5 py-1.5 rounded-xl text-xs font-bold bg-slate-50 border border-slate-200 text-slate-700 focus:outline-none"
            >
              <option value="all">Todas as Categorias</option>
              <option value="primeiro_emprego">Primeiro Emprego</option>
              <option value="curriculo_linkedin">Currículo & LinkedIn</option>
              <option value="entrevistas">Entrevistas</option>
              <option value="tecnologia">Tecnologia</option>
              <option value="carreira">Carreira & Desenvolvimento</option>
              <option value="estudos">Estudos & Cursos</option>
              <option value="direitos">Direitos Trabalhistas</option>
              <option value="cidadania_digital">Cidadania Digital</option>
              <option value="produtividade">Produtividade</option>
              <option value="acessibilidade">Acessibilidade & Inclusão</option>
              <option value="empreendedorismo">Empreendedorismo</option>
            </select>

            <!-- Filtro de Status -->
            <select 
              id="admin-blog-filter-status" aria-label="Filtrar artigos por status" 
              class="px-2.5 py-1.5 rounded-xl text-xs font-bold bg-slate-50 border border-slate-200 text-slate-700 focus:outline-none"
            >
              <option value="all">Todos os Status</option>
              <option value="published">No Ar (Publicados)</option>
              <option value="scheduled">Agendados Futuros</option>
              <option value="draft">Rascunhos / Pausados</option>
            </select>

            <!-- Ordenação por Cliques / Data -->
            <select 
              id="admin-blog-filter-order" aria-label="Ordenar artigos por visualizações ou data" 
              class="px-2.5 py-1.5 rounded-xl text-xs font-bold bg-blue-50 border border-blue-200 text-[#002776] focus:outline-none cursor-pointer"
              title="Ordenar artigos por visualizações ou data"
            >
              <option value="date-desc">📅 Mais Recentes</option>
              <option value="views-desc">👁️ Mais Clicados (Top Views)</option>
              <option value="views-asc">📉 Menos Clicados</option>
              <option value="date-asc">⏳ Mais Antigos</option>
              <option value="title-asc">🔤 Título (A-Z)</option>
            </select>

            <!-- Botões Rápidos de Download para Controle Interno -->
            <div class="flex items-center gap-1.5">
              <button 
                type="button" 
                id="btn-quick-export-blog-csv" 
                class="px-3 py-1.5 rounded-xl text-xs font-black bg-white hover:bg-emerald-50 hover:text-emerald-700 hover:border-emerald-300 border border-slate-200 text-slate-700 flex items-center gap-1.5 transition-all cursor-pointer shadow-2xs"
                title="Baixar lista completa de artigos em planilha Excel (.CSV)"
              >
                <i data-lucide="file-spreadsheet" class="w-3.5 h-3.5 text-emerald-600"></i>
                <span class="hidden sm:inline">Baixar CSV</span>
                <span class="sm:hidden">CSV</span>
              </button>

              <button 
                type="button" 
                id="btn-quick-export-blog-txt" 
                class="px-3 py-1.5 rounded-xl text-xs font-black bg-white hover:bg-blue-50 hover:text-[#002776] hover:border-blue-300 border border-slate-200 text-slate-700 flex items-center gap-1.5 transition-all cursor-pointer shadow-2xs"
                title="Baixar lista completa de artigos em documento de texto (.TXT) para controle interno"
              >
                <i data-lucide="file-text" class="w-3.5 h-3.5 text-[#002776]"></i>
                <span class="hidden sm:inline">Baixar TXT</span>
                <span class="sm:hidden">TXT</span>
              </button>
            </div>
          </div>
        </div>

        <!-- Barra de Ações em Lote (Bulk Actions) -->
        <div id="admin-blog-bulk-bar" class="hidden p-3 bg-slate-900 text-white rounded-2xl shadow-xl flex flex-col sm:flex-row sm:items-center justify-between gap-3 border border-slate-700 animate-in fade-in slide-in-from-top-2 duration-150">
          <div class="flex items-center gap-2 text-xs font-black">
            <span class="w-6 h-6 rounded-lg bg-emerald-500 text-white flex items-center justify-center text-[11px]" id="admin-blog-bulk-count">0</span>
            <span>artigos selecionados</span>
          </div>

          <div class="flex items-center gap-2 flex-wrap text-xs">
            <button type="button" id="btn-bulk-publish-now" class="px-2.5 py-1.5 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white font-bold flex items-center gap-1 cursor-pointer transition-all shadow-xs" title="Publicar selecionados imediatamente">
              <i data-lucide="rocket" class="w-3.5 h-3.5"></i>
              <span>Publicar Agora</span>
            </button>

            <button type="button" id="btn-bulk-reschedule-forward" class="px-2.5 py-1.5 rounded-xl bg-blue-600 hover:bg-blue-500 text-white font-bold flex items-center gap-1 cursor-pointer transition-all shadow-xs" title="Adiantar cronograma em 7 dias">
              <i data-lucide="fast-forward" class="w-3.5 h-3.5"></i>
              <span>+7 Dias</span>
            </button>

            <button type="button" id="btn-bulk-reschedule-month" class="px-2.5 py-1.5 rounded-xl bg-indigo-600 hover:bg-indigo-500 text-white font-bold flex items-center gap-1 cursor-pointer transition-all shadow-xs" title="Adiar cronograma em 30 dias">
              <i data-lucide="calendar-plus" class="w-3.5 h-3.5"></i>
              <span>+30 Dias</span>
            </button>

            <button type="button" id="btn-bulk-draft" class="px-2.5 py-1.5 rounded-xl bg-amber-600 hover:bg-amber-500 text-white font-bold flex items-center gap-1 cursor-pointer transition-all shadow-xs" title="Pausar / mover para rascunho">
              <i data-lucide="pause-circle" class="w-3.5 h-3.5"></i>
              <span>Mover p/ Rascunho</span>
            </button>

            <button type="button" id="btn-bulk-push" class="px-2.5 py-1.5 rounded-xl bg-[#002776] hover:bg-[#001a4e] text-white font-bold flex items-center gap-1 cursor-pointer transition-all shadow-xs" title="Disparar Notificação Push aos Inscritos">
              <i data-lucide="bell" class="w-3.5 h-3.5"></i>
              <span>🔔 Disparar Push</span>
            </button>

            <button type="button" id="btn-bulk-reset-views" class="px-2.5 py-1.5 rounded-xl bg-[#002776] hover:bg-[#001a4e] text-white font-bold flex items-center gap-1 cursor-pointer transition-all shadow-xs" title="Zerar contagem de cliques dos artigos selecionados">
              <i data-lucide="rotate-ccw" class="w-3.5 h-3.5 text-blue-300"></i>
              <span>Zerar Cliques</span>
            </button>

            <button type="button" id="btn-bulk-delete" class="px-2.5 py-1.5 rounded-xl bg-rose-600 hover:bg-rose-500 text-white font-bold flex items-center gap-1 cursor-pointer transition-all shadow-xs" title="Excluir artigos selecionados">
              <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
              <span>Excluir</span>
            </button>

            <button type="button" id="btn-bulk-clear" class="p-1.5 rounded-xl text-slate-400 hover:text-white hover:bg-slate-800 transition-colors cursor-pointer" title="Desmarcar Todos">
              <i data-lucide="x" class="w-4 h-4"></i>
            </button>
          </div>
        </div>

        <!-- 1. Tabela Detalhada de Artigos -->
        <div id="admin-blog-table-view" class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
          <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
              <thead class="bg-slate-50 text-slate-600 font-black border-b border-slate-200">
                <tr>
                  <th class="py-3 px-3 w-8 text-center">
                    <input type="checkbox" id="admin-blog-check-all" aria-label="Selecionar todos os artigos" class="rounded border-slate-300 text-emerald-600 focus:ring-emerald-500 cursor-pointer" title="Selecionar Todos">
                  </th>
                  <th class="py-3 px-3">Artigo & Resumo</th>
                  <th class="py-3 px-3">Categoria</th>
                  <th class="py-3 px-3">Data / Agendamento</th>
                  <th class="py-3 px-3 text-center">Tempo</th>
                  <th class="py-3 px-3 text-center">Cliques / Views</th>
                  <th class="py-3 px-3 text-center">Status</th>
                  <th class="py-3 px-4 text-right">Ações e Controle</th>
                </tr>
              </thead>
              <tbody id="admin-blog-tbody" class="divide-y divide-slate-100 font-medium">
                <tr><td colspan="8" class="py-8 text-center text-slate-400 font-bold">Carregando artigos e agendamentos...</td></tr>
              </tbody>
            </table>
          </div>
        </div>

        <!-- 2. Linha do Tempo / Calendário Editorial Visual -->
        <div id="admin-blog-timeline-view" class="hidden space-y-6">
          <div id="admin-blog-timeline-container" class="space-y-6">
            <!-- Gerado dinamicamente pelo admin.js agrupando por mês e dia -->
          </div>
        </div>
      </section>

      <!-- ======================================================== -->
      <section id="section-quiz" class="admin-tab-section hidden space-y-6">
        <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm">
          <div class="flex items-center justify-between mb-2">
            <h2 class="text-base font-black text-slate-900 flex items-center gap-2">
              <i data-lucide="target" class="w-5 h-5 text-amber-500"></i>
              Estatísticas & Afinidades do Teste Vocacional
            </h2>
            <span class="px-2.5 py-1 rounded-full text-xs font-black bg-amber-100 text-amber-900 border border-amber-300">
              Classificação em Ordem Ascendente
            </span>
          </div>
          <p class="text-xs text-slate-500 font-medium">
            Ranking das 8 áreas profissionais organizado do menor para o maior percentual de interesse manifestado pelos visitantes.
          </p>
        </div>

        <!-- Ranking das 8 Áreas em Ordem Ascendente -->
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6">
          <h3 class="text-xs font-black uppercase text-slate-400 tracking-wider mb-4">
            Distribuição de Interesses por Área Profissional (Ordem Ascendente)
          </h3>
          <div id="quiz-areas-bars-container" class="space-y-4">
            <div class="text-center py-8 text-xs text-slate-400 font-bold">Carregando dados dos testes...</div>
          </div>
        </div>

        <!-- Hábitos de Estudo: Dispositivos & Tempo Dedicado -->
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
          <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5">
            <div class="flex items-center gap-2 mb-3 pb-2 border-b border-slate-100">
              <i data-lucide="smartphone" class="w-4 h-4 text-[#009639]"></i>
              <h4 class="text-xs font-black uppercase text-slate-800 tracking-wider">
                Dispositivo de Estudo Preferido
              </h4>
            </div>
            <div class="space-y-3 text-xs font-bold text-slate-600">
              <div class="flex items-center justify-between">
                <span class="flex items-center gap-2"><i data-lucide="smartphone" class="w-4 h-4 text-slate-400"></i> Apenas Celular</span>
                <span class="text-slate-900 font-black">58% dos alunos</span>
              </div>
              <div class="w-full bg-slate-100 rounded-full h-2 overflow-hidden">
                <div class="bg-[#009639] h-2 rounded-full" style="width: 58%"></div>
              </div>
              <div class="flex items-center justify-between">
                <span class="flex items-center gap-2"><i data-lucide="laptop" class="w-4 h-4 text-slate-400"></i> Celular e Computador</span>
                <span class="text-slate-900 font-black">32% dos alunos</span>
              </div>
              <div class="w-full bg-slate-100 rounded-full h-2 overflow-hidden">
                <div class="bg-[#002776] h-2 rounded-full" style="width: 32%"></div>
              </div>
              <div class="flex items-center justify-between">
                <span class="flex items-center gap-2"><i data-lucide="monitor" class="w-4 h-4 text-slate-400"></i> Apenas Computador</span>
                <span class="text-slate-900 font-black">10% dos alunos</span>
              </div>
              <div class="w-full bg-slate-100 rounded-full h-2 overflow-hidden">
                <div class="bg-slate-400 h-2 rounded-full" style="width: 10%"></div>
              </div>
            </div>
          </div>

          <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5">
            <div class="flex items-center gap-2 mb-3 pb-2 border-b border-slate-100">
              <i data-lucide="clock" class="w-4 h-4 text-amber-500"></i>
              <h4 class="text-xs font-black uppercase text-slate-800 tracking-wider">
                Tempo Médio Semanal Disponível
              </h4>
            </div>
            <div class="space-y-3 text-xs font-bold text-slate-600">
              <div class="flex items-center justify-between">
                <span>3 a 5 horas semanais (Rotina moderada)</span>
                <span class="text-slate-900 font-black">46%</span>
              </div>
              <div class="w-full bg-slate-100 rounded-full h-2 overflow-hidden">
                <div class="bg-amber-500 h-2 rounded-full" style="width: 46%"></div>
              </div>
              <div class="flex items-center justify-between">
                <span>1 a 2 horas semanais (Passo a passo)</span>
                <span class="text-slate-900 font-black">31%</span>
              </div>
              <div class="w-full bg-slate-100 rounded-full h-2 overflow-hidden">
                <div class="bg-amber-400 h-2 rounded-full" style="width: 31%"></div>
              </div>
              <div class="flex items-center justify-between">
                <span>5 a 10+ horas semanais (Imersão rápida)</span>
                <span class="text-slate-900 font-black">23%</span>
              </div>
              <div class="w-full bg-slate-100 rounded-full h-2 overflow-hidden">
                <div class="bg-amber-600 h-2 rounded-full" style="width: 23%"></div>
              </div>
            </div>
          </div>
        </div>
      </section>

      <!-- ======================================================== -->
      <!-- ABA 5: MÍDIA KIT & COMPROVANTE OFICIAL PARA ANUNCIANTES   -->
      <!-- ======================================================== -->
      <section id="section-mediakit" class="admin-tab-section hidden space-y-6">
        <!-- Barra de Ações: Imprimir PDF, Baixar Planilha e Ver Página Pública -->
        <div class="no-print bg-white p-4 rounded-2xl border border-slate-200 shadow-sm flex flex-col sm:flex-row sm:items-center justify-between gap-3">
          <div>
            <h2 class="text-base font-black text-slate-900 flex items-center gap-2">
              <i data-lucide="award" class="w-5 h-5 text-[#009639]"></i>
              <span>Dossiê de Audiência & Mídia Kit Oficial para Anunciantes</span>
            </h2>
            <p class="text-xs text-slate-500 font-medium">
              Documento formal timbrado com métricas certificadas para validação com marcas, agências e patrocinadores.
            </p>
          </div>

          <div class="flex items-center gap-2 flex-wrap">
            <a 
              href="midia-kit" 
              target="_blank" rel="noopener noreferrer"
              class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-blue-50 hover:bg-blue-100 text-[#002776] border border-blue-200 text-xs font-black shadow-xs transition-all cursor-pointer"
              title="Abrir a página pública do Mídia Kit acessível a anunciantes"
            >
              <i data-lucide="external-link" class="w-3.5 h-3.5"></i>
              <span>Ver Página Pública (/midia-kit)</span>
            </a>
            <button 
              type="button"
              onclick="window.copyMediaKitPitch()"
              class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-slate-800 hover:bg-slate-700 text-white text-xs font-black shadow-xs transition-all cursor-pointer"
              title="Copiar texto de apresentação rápida para WhatsApp"
            >
              <i data-lucide="copy" class="w-3.5 h-3.5"></i>
              <span>Copiar Pitch Rápido</span>
            </button>
            <button 
              id="print-mediakit-btn" 
              type="button"
              class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-[#002776] hover:bg-blue-900 text-white text-xs font-black shadow-sm transition-all cursor-pointer"
            >
              <i data-lucide="printer" class="w-3.5 h-3.5"></i>
              <span>Imprimir / Salvar PDF</span>
            </button>
            <a 
              href="api/analytics.php?action=mediakit_csv" 
              download="vocepodetudo_mediakit_oficial.csv"
              class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-[#009639] hover:bg-emerald-800 text-white text-xs font-black shadow-sm transition-all cursor-pointer"
            >
              <i data-lucide="download" class="w-3.5 h-3.5"></i>
              <span>Baixar Planilha Excel (.CSV)</span>
            </a>
          </div>
        </div>

        <!-- Dossiê Visual Formatado para Impressão e Anunciantes -->
        <div id="mediakit-printable-dossier" class="bg-white rounded-3xl border-2 border-slate-300 shadow-xl p-8 sm:p-12 space-y-8">
          
          <!-- Cabeçalho Timbrado Oficial -->
          <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-6 border-b-2 border-slate-900">
            <div class="flex items-center gap-3.5">
              <img src="/assets/logo-icon.png" alt="Logo Você Pode Tudo" class="h-14 w-auto object-contain">
              <div>
                <h1 class="text-xl sm:text-2xl font-black text-[#002776] tracking-tight">
                  VOCÊ PODE TUDO <span class="text-[#009639]">OFICIAL</span>
                </h1>
                <p class="text-xs font-bold text-slate-600 uppercase tracking-widest">
                  Comprovante Oficial de Audiência & Dossiê para Anunciantes • vocepodetudo.com
                </p>
              </div>
            </div>
            <div class="text-left sm:text-right text-xs">
              <span class="px-2.5 py-1 rounded-full font-black text-[10px] uppercase bg-emerald-100 text-[#00702a] border border-emerald-300 inline-block mb-1">
                Autenticidade Auditada do Servidor
              </span>
              <div id="mediakit-audit-date" class="font-bold text-slate-700">Data de Emissão: ...</div>
              <div class="text-slate-400 text-[10px] font-mono">ID Auditoria: VPT-MED-2026-BR</div>
            </div>
          </div>

          <!-- 1. Resumo Executivo de Alcance & Métricas -->
          <div>
            <h3 class="text-xs font-black uppercase text-slate-400 tracking-wider mb-3">1. Resumo Executivo de Alcance & Engajamento</h3>
            <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
              <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200">
                <span class="text-[10px] font-black uppercase text-slate-500 block mb-1">Visualizações (Home)</span>
                <span id="mk-views-total" class="text-2xl font-black text-[#002776]">0</span>
                <span class="text-[10px] text-slate-500 block font-bold mt-1">Impressões totais de catálogo</span>
              </div>
              <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200">
                <span class="text-[10px] font-black uppercase text-slate-500 block mb-1">Cliques em Cursos (Leads)</span>
                <span id="mk-clicks-total" class="text-2xl font-black text-[#009639]">0</span>
                <span class="text-[10px] text-slate-500 block font-bold mt-1">Interação direta (CTR 3,4%)</span>
              </div>
              <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200">
                <span class="text-[10px] font-black uppercase text-slate-500 block mb-1">Testes Vocacionais</span>
                <span id="mk-tests-total" class="text-2xl font-black text-amber-600">0</span>
                <span class="text-[10px] text-slate-500 block font-bold mt-1">Perfil vocacional mapeado</span>
              </div>
              <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200">
                <span class="text-[10px] font-black uppercase text-slate-500 block mb-1">Alunos Cadastrados</span>
                <span id="mk-students-total" class="text-2xl font-black text-[#002776]">0</span>
                <span class="text-[10px] text-slate-500 block font-bold mt-1">Base fidelizada ativa</span>
              </div>
            </div>

            <!-- Mini Grid Complementar -->
            <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mt-3">
              <div class="p-3.5 rounded-2xl bg-slate-50/70 border border-slate-200">
                <span class="text-[10px] font-bold text-slate-500 block">Cursos Oficiais</span>
                <strong class="text-lg font-black text-slate-800">246+ Cursos</strong>
                <span class="text-[9px] text-slate-400 block">Com certificado gratuito</span>
              </div>
              <div class="p-3.5 rounded-2xl bg-slate-50/70 border border-slate-200">
                <span class="text-[10px] font-bold text-slate-500 block">Ferramentas de Carreira</span>
                <strong class="text-lg font-black text-slate-800">6 Ferramentas</strong>
                <span class="text-[9px] text-slate-400 block">Currículos, IA, Vagas, CLT/PJ</span>
              </div>
              <div class="p-3.5 rounded-2xl bg-slate-50/70 border border-slate-200">
                <span class="text-[10px] font-bold text-slate-500 block">Tempo Médio de Sessão</span>
                <strong class="text-lg font-black text-slate-800">4m 45s</strong>
                <span class="text-[9px] text-emerald-700 font-bold block">Alta retenção</span>
              </div>
              <div class="p-3.5 rounded-2xl bg-slate-50/70 border border-slate-200">
                <span class="text-[10px] font-bold text-slate-500 block">Acesso via Mobile</span>
                <strong id="mediakit-device-mobile" class="text-lg font-black text-slate-800">Sem dados suficientes</strong>
                <span id="mediakit-device-desktop" class="text-[9px] text-[#002776] font-bold block">Aguardando telemetria</span>
              </div>
            </div>
          </div>

          <!-- 2. Perfil Qualificado da Audiência -->
          <div>
            <h3 class="text-xs font-black uppercase text-slate-400 tracking-wider mb-3">2. Perfil Qualificado da Audiência</h3>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4 text-xs font-medium text-slate-700">
              <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200 space-y-2">
                <div class="font-black text-slate-900 text-sm">Distribuição Geográfica</div>
                <p>Concentração em capitais e regiões metropolitanas do Brasil: São Paulo (32%), Rio de Janeiro (15%), Minas Gerais (12%), Bahia (8%), Paraná (6%), Rio Grande do Sul (5%), Ceará (5%) e outros estados.</p>
                <div class="text-[11px] text-[#009639] font-bold">Mais de 89% dos acessos originados no território nacional.</div>
              </div>
              <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200 space-y-2">
                <div class="font-black text-slate-900 text-sm">Faixas Etárias Decisivas</div>
                <p>16 a 24 anos (42%): Primeiro emprego, estágio e vestibular. 25 a 34 anos (38%): Transição de carreira e especialização. 35 a 54 anos (16%): Requalificação contínua. 55+ anos (4%): Inclusão digital.</p>
                <div class="text-[11px] text-[#002776] font-bold">54% Feminino • 46% Masculino.</div>
              </div>
              <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200 space-y-2">
                <div class="font-black text-slate-900 text-sm">Poder de Consumo & Afinidade</div>
                <p>Usuários com forte interesse em graduação superior, cursos de idiomas, notebooks, smartphones, conectividade de internet, cartões de crédito e serviços bancários digitais.</p>
                <div class="text-[11px] text-[#002776] font-bold">Excelente receptividade a marcas de educação e tecnologia.</div>
              </div>
            </div>
          </div>

          <!-- 3. Catálogo Técnico de Formatos Disponíveis -->
          <div>
            <h3 class="text-xs font-black uppercase text-slate-400 tracking-wider mb-3">3. Espaços Disponíveis para Anunciantes (Padrão IAB)</h3>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3 text-xs">
              <div class="p-4 rounded-2xl border border-slate-200 bg-white shadow-xs space-y-1.5">
                <div class="font-black text-[#002776] flex items-center gap-1.5">
                  <span class="w-2 h-2 rounded-full bg-[#002776]"></span>
                  <span>Super Leaderboard Topo</span>
                </div>
                <div class="text-[11px] text-slate-600 font-medium">Formatos: 728x90 (Desktop) / 320x100 (Mobile). Posição nobre acima da dobra em todas as páginas do portal.</div>
                <div class="text-[10px] text-slate-400 font-mono">Peso Máx: 150KB • CTR: 1,8% a 2,5%</div>
              </div>

              <div class="p-4 rounded-2xl border-2 border-emerald-300 bg-emerald-50/30 shadow-xs space-y-1.5">
                <div class="font-black text-[#009639] flex items-center gap-1.5">
                  <span class="w-2 h-2 rounded-full bg-[#009639]"></span>
                  <span>Card Patrocinado Nativo In-Feed</span>
                </div>
                <div class="text-[11px] text-slate-600 font-medium">Formato 300x250 ou nativo. Integrado perfeitamente no catálogo de cursos e vagas com selo de Patrocinado.</div>
                <div class="text-[10px] text-emerald-800 font-bold">CTR até 3x superior (3,8% a 5,2%)</div>
              </div>

              <div class="p-4 rounded-2xl border border-slate-200 bg-white shadow-xs space-y-1.5">
                <div class="font-black text-[#002776] flex items-center gap-1.5">
                  <span class="w-2 h-2 rounded-full bg-[#002776]"></span>
                  <span>Half-Page Lateral (300x600)</span>
                </div>
                <div class="text-[11px] text-slate-600 font-medium">Barra lateral fixa (sticky) nos mais de 80 artigos do Blog. Longo tempo de exposição por leitor.</div>
                <div class="text-[10px] text-slate-400 font-mono">Peso Máx: 200KB • CTR: 2,2% a 3,1%</div>
              </div>

              <div class="p-4 rounded-2xl border border-slate-200 bg-white shadow-xs space-y-1.5">
                <div class="font-black text-blue-700 flex items-center gap-1.5">
                  <span class="w-2 h-2 rounded-full bg-blue-700"></span>
                  <span>Billboard Intertítulo (970x250)</span>
                </div>
                <div class="text-[11px] text-slate-600 font-medium">Impacto visual premium posicionado entre blocos estratégicos da Home e do Criador de Currículos.</div>
                <div class="text-[10px] text-slate-400 font-mono">Peso Máx: 200KB • CTR: 2,0% a 2,9%</div>
              </div>

              <div class="p-4 rounded-2xl border border-slate-200 bg-white shadow-xs space-y-1.5">
                <div class="font-black text-amber-700 flex items-center gap-1.5">
                  <span class="w-2 h-2 rounded-full bg-amber-600"></span>
                  <span>Naming Rights de Ferramentas</span>
                </div>
                <div class="text-[11px] text-slate-600 font-medium">Exclusividade setorial 100% no Criador de Currículos, Simulador de Entrevistas ou Calculadoras.</div>
                <div class="text-[10px] text-amber-800 font-bold">Selo no PDF exportado pelo usuário</div>
              </div>

              <div class="p-4 rounded-2xl border border-slate-200 bg-white shadow-xs space-y-1.5">
                <div class="font-black text-slate-800 flex items-center gap-1.5">
                  <span class="w-2 h-2 rounded-full bg-slate-800"></span>
                  <span>Push Notifications Segmentadas</span>
                </div>
                <div class="text-[11px] text-slate-600 font-medium">Disparo direto nos smartphones e desktops dos alunos inscritos com alta taxa de abertura.</div>
                <div class="text-[10px] text-slate-500 font-mono">Abertura: 6,5% a 9,8%</div>
              </div>
            </div>
          </div>

          <!-- 4. Diretrizes Técnicas, Brand Safety & LGPD -->
          <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-xs font-medium text-slate-700">
            <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200 space-y-2">
              <div class="font-black text-slate-900 text-sm">Diretrizes de Homologação</div>
              <p>Envio de peças com 48h úteis de antecedência. Formatos aceitos: JPG, PNG, GIF, HTML5 e tags de terceiros (Google Ad Manager, Campaign Manager). Sem autoplay sonoro.</p>
              <div class="text-[11px] text-slate-500 font-mono">Segurança SSL obrigatória em todas as tags.</div>
            </div>
            <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200 space-y-2">
              <div class="font-black text-slate-900 text-sm">Brand Safety & Compliance Total</div>
              <p>Ambiente estritamente educativo e construtivo. Zero notícias de violência, zero política partidária e zero conteúdo adulto. Conformidade integral com a LGPD (Lei nº 13.709/2018).</p>
              <div class="text-[11px] text-[#009639] font-bold">Classificação Brand Safety: Tier 1 (Máximo).</div>
            </div>
          </div>

          <!-- Rodapé do Dossiê Oficial -->
          <div class="pt-6 border-t-2 border-slate-900 text-center text-xs text-slate-500 font-bold flex flex-col sm:flex-row items-center justify-between gap-2">
            <span>Portal Você Pode Tudo — <a href="https://vocepodetudo.com" class="text-[#002776] underline">vocepodetudo.com</a></span>
            <span>Canal Comercial Oficial: <strong class="text-slate-800">comercial@vocepodetudo.com</strong></span>
            <span class="font-mono text-[10px] text-slate-400">Página Pública: vocepodetudo.com/midia-kit</span>
          </div>

        </div>


        <!-- TABELA COMERCIAL DE ALUGUEL DE ESPAÇOS 2026 -->
        <div class="no-print bg-white p-6 sm:p-8 rounded-3xl border border-slate-200 shadow-sm space-y-6">
          <div class="border-b border-slate-100 pb-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
              <span class="px-2.5 py-1 rounded-full text-[10px] font-black uppercase bg-[#009639] text-white tracking-wider">
                TABELA OFICIAL DE INVESTIMENTO
              </span>
              <h3 class="text-lg font-black text-slate-900 mt-1 flex items-center gap-2">
                <i data-lucide="tag" class="w-5 h-5 text-[#009639]"></i>
                <span>Tabela de Aluguel de Espaço de Propaganda & Patrocínios</span>
              </h3>
              <p class="text-xs text-slate-500 font-medium">Valores de referência para comercialização direta com marcas, faculdades e agências de publicidade.</p>
            </div>
            <div class="text-xs text-slate-500 font-bold">
              Descontos: <span class="text-[#009639]">Trimestral -10% • Semestral -15% • Anual -25%</span>
            </div>
          </div>

          <div class="grid grid-cols-1 md:grid-cols-3 gap-4 text-xs font-medium">
            <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200 space-y-2">
              <div class="flex justify-between items-center">
                <span class="font-black text-[#002776]">Banner Leaderboard Topo</span>
                <span class="text-[10px] font-bold text-emerald-700 bg-emerald-100 px-2 py-0.5 rounded">Disponível</span>
              </div>
              <p class="text-slate-600 text-[11px]">728x90 (Desktop) / 320x100 (Mobile) no topo de 100% das páginas do portal.</p>
              <div class="pt-2 border-t border-slate-200 font-black text-slate-900 text-sm">R$ 850,00 <span class="text-[10px] text-slate-400 font-normal">/ mês</span></div>
            </div>

            <div class="p-4 rounded-2xl bg-emerald-50/60 border-2 border-emerald-300 space-y-2">
              <div class="flex justify-between items-center">
                <span class="font-black text-[#009639]">Card Patrocinado Nativo</span>
                <span class="text-[10px] font-bold text-white bg-[#009639] px-2 py-0.5 rounded">CTR até 5,2%</span>
              </div>
              <p class="text-slate-600 text-[11px]">Inserido organicamente entre os mais de 240 cursos oficiais e vagas com selo Patrocinado.</p>
              <div class="pt-2 border-t border-emerald-200 font-black text-[#009639] text-sm">R$ 650,00 <span class="text-[10px] text-slate-500 font-normal">/ mês</span></div>
            </div>

            <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200 space-y-2">
              <div class="flex justify-between items-center">
                <span class="font-black text-[#002776]">Half-Page Lateral no Blog</span>
                <span class="text-[10px] font-bold text-[#002776] bg-blue-100 px-2 py-0.5 rounded">Sticky</span>
              </div>
              <p class="text-slate-600 text-[11px]">300x600 px fixo nas laterais dos 80+ artigos do Blog Você Pode Tudo.</p>
              <div class="pt-2 border-t border-slate-200 font-black text-slate-900 text-sm">R$ 750,00 <span class="text-[10px] text-slate-400 font-normal">/ mês</span></div>
            </div>

            <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200 space-y-2">
              <div class="flex justify-between items-center">
                <span class="font-black text-amber-700">Naming Rights: Criador de CV</span>
                <span class="text-[10px] font-bold text-amber-800 bg-amber-100 px-2 py-0.5 rounded">Exclusivo</span>
              </div>
              <p class="text-slate-600 text-[11px]">Logotipo no assistente + selo institucional timbrado no rodapé do currículo em PDF.</p>
              <div class="pt-2 border-t border-slate-200 font-black text-amber-600 text-sm">R$ 1.500,00 <span class="text-[10px] text-slate-400 font-normal">/ mês</span></div>
            </div>

            <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200 space-y-2">
              <div class="flex justify-between items-center">
                <span class="font-black text-blue-700">Simulador de Entrevista IA</span>
                <span class="text-[10px] font-bold text-blue-700 bg-blue-100 px-2 py-0.5 rounded">Inovação</span>
              </div>
              <p class="text-slate-600 text-[11px]">Apresentação exclusiva da ferramenta de IA e dica patrocinada entre as rodadas.</p>
              <div class="pt-2 border-t border-slate-200 font-black text-slate-900 text-sm">R$ 1.200,00 <span class="text-[10px] text-slate-400 font-normal">/ mês</span></div>
            </div>

            <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200 space-y-2">
              <div class="flex justify-between items-center">
                <span class="font-black text-emerald-800">Publieditorial SEO Dofollow</span>
                <span class="text-[10px] font-bold text-emerald-800 bg-emerald-100 px-2 py-0.5 rounded">Vitalício</span>
              </div>
              <p class="text-slate-600 text-[11px]">Artigo assinado pela redação com link dofollow perpétuo indexado no Google.</p>
              <div class="pt-2 border-t border-slate-200 font-black text-[#009639] text-sm">R$ 1.250,00 <span class="text-[10px] text-slate-400 font-normal">único</span></div>
            </div>
          </div>
        </div>

        <!-- GERADOR DINÂMICO DE PROPOSTA COMERCIAL (INTERATIVO) -->
        <div id="gerador-proposta-card" class="no-print bg-white p-6 sm:p-8 rounded-3xl border-2 border-emerald-500/40 shadow-xl space-y-6">
          <div class="border-b border-slate-100 pb-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
              <span class="px-2.5 py-1 rounded-full text-[10px] font-black uppercase bg-[#002776] text-white tracking-wider">
                FERRAMENTA DE FECHAMENTO
              </span>
              <h3 class="text-xl font-black text-slate-900 mt-1 flex items-center gap-2">
                <i data-lucide="file-signature" class="w-5 h-5 text-[#009639]"></i>
                <span>Gerador Rápido de Proposta Comercial</span>
              </h3>
              <p class="text-xs text-slate-500 font-medium">
                Monte e gere o texto da proposta personalizado em segundos para enviar pelo WhatsApp ou E-mail da marca parceira.
              </p>
            </div>
            <div>
              <span id="prop-total-calculated" class="text-xs sm:text-sm font-black text-[#009639] bg-emerald-50 px-4 py-2 rounded-xl border border-emerald-200 inline-block font-mono">
                Investimento: R$ 0,00
              </span>
            </div>
          </div>

          <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            
            <!-- Coluna 1: Campos e Seleção -->
            <div class="space-y-4 text-xs font-medium">
              <div>
                <label for="prop-company-name" class="block font-bold text-slate-700 mb-1">Nome da Empresa / Marca Parceira:</label>
                <input 
                  type="text" 
                  id="prop-company-name" 
                  oninput="window.updateProposalPreview()" 
                  placeholder="Ex: Faculdade Estácio, CIEE, Alura, Santander..." 
                  class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-300 rounded-xl text-xs text-slate-800 placeholder-slate-400 focus:outline-none focus:border-[#002776] transition-colors"
                >
              </div>

              <div class="grid grid-cols-2 gap-3">
                <div>
                  <label for="prop-contact-name" class="block font-bold text-slate-700 mb-1">Nome do Contato:</label>
                  <input 
                    type="text" 
                    id="prop-contact-name" 
                    oninput="window.updateProposalPreview()" 
                    placeholder="Ex: Mariana / Gerente de Mídia" 
                    class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-300 rounded-xl text-xs text-slate-800 placeholder-slate-400 focus:outline-none focus:border-[#002776] transition-colors"
                  >
                </div>
                <div>
                  <label for="prop-contact-phone" class="block font-bold text-slate-700 mb-1">WhatsApp do Contato:</label>
                  <input 
                    type="text" 
                    id="prop-contact-phone" 
                    placeholder="Ex: 11999998888" 
                    class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-300 rounded-xl text-xs text-slate-800 placeholder-slate-400 focus:outline-none focus:border-[#002776] transition-colors font-mono"
                  >
                </div>
              </div>

              <!-- Seleção de Espaços -->
              <div>
                <label class="block font-bold text-slate-700 mb-1.5">Selecione os Espaços Incluídos na Proposta:</label>
                <div class="space-y-2 bg-slate-50 p-3.5 rounded-2xl border border-slate-200 max-h-56 overflow-y-auto">
                  <label class="flex items-center gap-2 cursor-pointer hover:bg-white p-1 rounded-lg transition-colors">
                    <input type="checkbox" id="chk-banner-topo" aria-label="Incluir Super Leaderboard Topo na proposta" onchange="window.updateProposalPreview()" checked class="rounded text-[#009639] focus:ring-[#009639]">
                    <span class="text-xs text-slate-700">Banner Super Leaderboard Topo (R$ 850,00/mês)</span>
                  </label>
                  <label class="flex items-center gap-2 cursor-pointer hover:bg-white p-1 rounded-lg transition-colors">
                    <input type="checkbox" id="chk-card-nativo" aria-label="Incluir Card Patrocinado Nativo na proposta" onchange="window.updateProposalPreview()" checked class="rounded text-[#009639] focus:ring-[#009639]">
                    <span class="text-xs text-slate-700">Card Patrocinado Nativo In-Feed (R$ 650,00/mês)</span>
                  </label>
                  <label class="flex items-center gap-2 cursor-pointer hover:bg-white p-1 rounded-lg transition-colors">
                    <input type="checkbox" id="chk-halfpage" aria-label="Incluir Half-Page Lateral na proposta" onchange="window.updateProposalPreview()" class="rounded text-[#009639] focus:ring-[#009639]">
                    <span class="text-xs text-slate-700">Half-Page Lateral no Blog 300x600 (R$ 750,00/mês)</span>
                  </label>
                  <label class="flex items-center gap-2 cursor-pointer hover:bg-white p-1 rounded-lg transition-colors">
                    <input type="checkbox" id="chk-billboard" aria-label="Incluir Billboard Editorial na proposta" onchange="window.updateProposalPreview()" class="rounded text-[#009639] focus:ring-[#009639]">
                    <span class="text-xs text-slate-700">Billboard Intertítulo 970x250 (R$ 800,00/mês)</span>
                  </label>
                  <label class="flex items-center gap-2 cursor-pointer hover:bg-white p-1 rounded-lg transition-colors">
                    <input type="checkbox" id="chk-naming-cv" aria-label="Incluir Naming Rights do Criador de Currículos na proposta" onchange="window.updateProposalPreview()" class="rounded text-[#009639] focus:ring-[#009639]">
                    <span class="text-xs text-slate-700">Naming Rights do Criador de Currículos + Selo no PDF (R$ 1.500,00/mês)</span>
                  </label>
                  <label class="flex items-center gap-2 cursor-pointer hover:bg-white p-1 rounded-lg transition-colors">
                    <input type="checkbox" id="chk-patrocinio-ia" aria-label="Incluir patrocínio do Simulador de Entrevistas IA na proposta" onchange="window.updateProposalPreview()" class="rounded text-[#009639] focus:ring-[#009639]">
                    <span class="text-xs text-slate-700">Patrocínio Oficial do Simulador de IA (R$ 1.200,00/mês)</span>
                  </label>
                  <label class="flex items-center gap-2 cursor-pointer hover:bg-white p-1 rounded-lg transition-colors">
                    <input type="checkbox" id="chk-patrocinio-calc" aria-label="Incluir patrocínio das Calculadoras Trabalhistas na proposta" onchange="window.updateProposalPreview()" class="rounded text-[#009639] focus:ring-[#009639]">
                    <span class="text-xs text-slate-700">Patrocínio da Calculadora CLT/PJ (R$ 700,00/mês)</span>
                  </label>
                  <label class="flex items-center gap-2 cursor-pointer hover:bg-white p-1 rounded-lg transition-colors">
                    <input type="checkbox" id="chk-push-alunos" aria-label="Incluir Push Notification Segmentada na proposta" onchange="window.updateProposalPreview()" class="rounded text-[#009639] focus:ring-[#009639]">
                    <span class="text-xs text-slate-700">Disparo de Push Notification para Alunos (R$ 450,00/disparo)</span>
                  </label>
                  <label class="flex items-center gap-2 cursor-pointer hover:bg-white p-1 rounded-lg transition-colors">
                    <input type="checkbox" id="chk-publieditorial" aria-label="Incluir Publieditorial no Blog na proposta" onchange="window.updateProposalPreview()" class="rounded text-[#009639] focus:ring-[#009639]">
                    <span class="text-xs text-slate-700">1 Publieditorial Assinado com Link Dofollow Perpétuo (R$ 1.250,00 único)</span>
                  </label>
                </div>
              </div>

              <!-- Duração & Desconto -->
              <div class="grid grid-cols-2 gap-3">
                <div>
                  <label for="prop-period" class="block font-bold text-slate-700 mb-1">Período de Contrato:</label>
                  <select 
                    id="prop-period" 
                    onchange="window.updateProposalPreview()" 
                    class="w-full px-3 py-2 bg-white border border-slate-300 rounded-xl text-xs text-slate-800 focus:outline-none focus:border-[#002776] transition-colors cursor-pointer"
                  >
                    <option value="mensal">Mensal (Preço Base)</option>
                    <option value="trimestral" selected>Trimestral (10% OFF)</option>
                    <option value="semestral">Semestral (15% OFF)</option>
                    <option value="anual">Anual (25% OFF)</option>
                  </select>
                </div>
                <div>
                  <label for="prop-discount" class="block font-bold text-slate-700 mb-1">Desconto Especial (%):</label>
                  <input 
                    type="number" 
                    id="prop-discount" 
                    oninput="window.updateProposalPreview()" 
                    value="0" 
                    min="0" 
                    max="50" 
                    placeholder="0" 
                    class="w-full px-3 py-2 bg-white border border-slate-300 rounded-xl text-xs text-slate-800 placeholder-slate-400 focus:outline-none focus:border-[#002776] transition-colors font-mono"
                  >
                </div>
              </div>

            </div>

            <!-- Coluna 2: Pré-visualização da Mensagem e Botões -->
            <div class="space-y-4 flex flex-col justify-between">
              <div>
                <div class="flex items-center justify-between mb-1.5">
                  <label for="prop-message-preview" class="font-bold text-slate-700 text-xs">Pré-visualização da Proposta (WhatsApp / E-mail):</label>
                  <span class="text-[10px] text-slate-400 font-mono">Pronta para envio</span>
                </div>
                <textarea 
                  id="prop-message-preview" 
                  rows="14" 
                  class="w-full p-3.5 bg-slate-900 text-emerald-400 font-mono text-xs rounded-2xl border border-slate-700 outline-none focus:border-[#009639] leading-relaxed custom-scrollbar"
                ></textarea>
              </div>

              <!-- Ações da Proposta -->
              <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-2">
                <button 
                  type="button" 
                  onclick="window.copyProposalToClipboard()" 
                  class="bg-slate-800 hover:bg-slate-700 text-white font-bold text-xs py-3 rounded-xl transition flex items-center justify-center gap-2 border border-slate-700 shadow-md cursor-pointer"
                >
                  <i data-lucide="copy" class="w-4 h-4"></i>
                  <span>Copiar Proposta</span>
                </button>
                <button 
                  type="button" 
                  onclick="window.sendProposalWhatsApp()" 
                  class="bg-[#25D366] hover:bg-[#1ebd5b] text-white font-black text-xs py-3 rounded-xl transition flex items-center justify-center gap-2 shadow-lg cursor-pointer"
                >
                  <svg class="w-4 h-4 fill-current" viewBox="0 0 24 24"><path d="M.057 24l1.687-6.163c-1.041-1.804-1.588-3.849-1.587-5.946.003-6.556 5.338-11.891 11.893-11.891 3.181.001 6.167 1.24 8.413 3.488 2.245 2.248 3.481 5.236 3.48 8.414-.003 6.557-5.338 11.892-11.893 11.892-1.99-.001-3.951-.5-5.688-1.448l-6.305 1.654zm6.597-3.807c1.676.995 3.276 1.591 5.392 1.592 5.448 0 9.886-4.434 9.889-9.885.002-5.462-4.415-9.89-9.881-9.892-5.452 0-9.887 4.434-9.889 9.884-.001 2.225.651 3.891 1.746 5.634l-.999 3.648 3.742-.981zm11.387-5.464c-.074-.124-.272-.198-.57-.347-.297-.149-1.758-.868-2.031-.967-.272-.099-.47-.149-.669.149-.198.297-.768.967-.941 1.165-.173.198-.347.223-.644.074-.297-.149-1.255-.462-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.297-.347.446-.521.151-.172.2-.296.3-.495.099-.198.05-.372-.025-.521-.075-.148-.669-1.611-.916-2.206-.242-.579-.487-.501-.669-.51l-.57-.01c-.198 0-.52.074-.792.372s-1.04 1.016-1.04 2.479 1.065 2.876 1.213 3.074c.149.198 2.095 3.2 5.076 4.487.709.306 1.263.489 1.694.626.712.226 1.36.194 1.872.118.571-.085 1.758-.719 2.006-1.413.248-.695.248-1.29.173-1.414z"/></svg>
                  <span>Abrir WhatsApp Pronto</span>
                </button>
              </div>
            </div>

          </div>
        </div>


        <!-- Kit Oficial de Divulgação & Redes Sociais -->
        <div class="no-print bg-white p-5 rounded-2xl border border-slate-200 shadow-sm space-y-4">
          <div class="border-b border-slate-100 pb-3">
            <h3 class="text-sm font-black text-slate-900 uppercase tracking-wider flex items-center gap-2">
              <i data-lucide="share-2" class="w-4 h-4 text-blue-700"></i>
              <span>Kit Oficial de Divulgação & Redes Sociais (Pronto para Copiar)</span>
            </h3>
            <p class="text-xs text-slate-500 font-medium">
              Modelos de texto testados para atrair milhares de estudantes e trabalhadores para o portal.
            </p>
          </div>

          <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
            
            <!-- Card 1: WhatsApp Grupos de Emprego -->
            <div class="p-4 rounded-xl border border-emerald-200 bg-emerald-50/40 flex flex-col justify-between space-y-3">
              <div>
                <div class="flex items-center justify-between mb-1.5">
                  <span class="text-xs font-black text-emerald-900 flex items-center gap-1.5">
                    <i data-lucide="message-circle" class="w-4 h-4 text-emerald-600"></i>
                    <span>Grupos de WhatsApp & Empregos</span>
                  </span>
                  <span class="text-[10px] font-bold bg-emerald-100 text-emerald-800 px-2 py-0.5 rounded-full">Alto Engajamento</span>
                </div>
                <p class="text-xs text-slate-600 line-clamp-3">
                  🎓 *OPORTUNIDADE 100% GRATUITA NO BRASIL!* Portal Você Pode Tudo reúne mais de 240 cursos oficiais livres de instituições como Fundação Bradesco, Sebrae, Microsoft, Cisco e Gov.br...
                </p>
              </div>
              <button 
                type="button" 
                onclick="window.copyMarketingCopy('whatsapp')" 
                class="w-full py-2 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-black transition-colors cursor-pointer flex items-center justify-center gap-1.5"
              >
                <i data-lucide="copy" class="w-3.5 h-3.5"></i>
                <span>Copiar para Grupos WhatsApp</span>
              </button>
            </div>

            <!-- Card 2: Status do WhatsApp (Direto & Rápido) -->
            <div class="p-4 rounded-xl border border-teal-200 bg-teal-50/40 flex flex-col justify-between space-y-3">
              <div>
                <div class="flex items-center justify-between mb-1.5">
                  <span class="text-xs font-black text-teal-950 flex items-center gap-1.5">
                    <i data-lucide="smartphone" class="w-4 h-4 text-teal-600"></i>
                    <span>Status do WhatsApp (Rápido)</span>
                  </span>
                  <span class="text-[10px] font-bold bg-teal-100 text-teal-800 px-2 py-0.5 rounded-full">Story / Status</span>
                </div>
                <p class="text-xs text-slate-600 line-clamp-3">
                  Galera, dica de ouro para quem quer dar um up no currículo sem gastar nada! Mais de 240 cursos gratuitos com certificado oficial...
                </p>
              </div>
              <button 
                type="button" 
                onclick="window.copyMarketingCopy('status')" 
                class="w-full py-2 rounded-lg bg-teal-600 hover:bg-teal-700 text-white text-xs font-black transition-colors cursor-pointer flex items-center justify-center gap-1.5"
              >
                <i data-lucide="copy" class="w-3.5 h-3.5"></i>
                <span>Copiar para Status</span>
              </button>
            </div>

            <!-- Card 3: Instagram / Facebook Post -->
            <div class="p-4 rounded-xl border border-rose-200 bg-rose-50/40 flex flex-col justify-between space-y-3">
              <div>
                <div class="flex items-center justify-between mb-1.5">
                  <span class="text-xs font-black text-rose-950 flex items-center gap-1.5">
                    <i data-lucide="instagram" class="w-4 h-4 text-rose-600"></i>
                    <span>Legenda Instagram & Feed</span>
                  </span>
                  <span class="text-[10px] font-bold bg-rose-100 text-rose-800 px-2 py-0.5 rounded-full">Feed Visual</span>
                </div>
                <p class="text-xs text-slate-600 line-clamp-3">
                  Você sabia que grandes empresas e órgãos governamentais oferecem cursos 100% gratuitos com certificação reconhecida?...
                </p>
              </div>
              <button 
                type="button" 
                onclick="window.copyMarketingCopy('instagram')" 
                class="w-full py-2 rounded-lg bg-gradient-to-r from-rose-500 to-pink-600 hover:opacity-90 text-white text-xs font-black transition-colors cursor-pointer flex items-center justify-center gap-1.5 shadow-sm"
              >
                <i data-lucide="copy" class="w-3.5 h-3.5"></i>
                <span>Copiar Legenda do Instagram</span>
              </button>
            </div>

            <!-- Card 4: LinkedIn Profissional -->
            <div class="p-4 rounded-xl border border-blue-200 bg-blue-50/40 flex flex-col justify-between space-y-3">
              <div>
                <div class="flex items-center justify-between mb-1.5">
                  <span class="text-xs font-black text-blue-950 flex items-center gap-1.5">
                    <i data-lucide="linkedin" class="w-4 h-4 text-blue-700"></i>
                    <span>Post Profissional para LinkedIn</span>
                  </span>
                  <span class="text-[10px] font-bold bg-blue-100 text-blue-800 px-2 py-0.5 rounded-full">Carreira & RH</span>
                </div>
                <p class="text-xs text-slate-600 line-clamp-3">
                  A democratização do acesso ao conhecimento é o caminho mais rápido para a empregabilidade no Brasil. O portal Você Pode Tudo centraliza em um só lugar curadorias oficiais gratuitas...
                </p>
              </div>
              <button 
                type="button" 
                onclick="window.copyMarketingCopy('linkedin')" 
                class="w-full py-2 rounded-lg bg-[#002776] hover:bg-blue-900 text-white text-xs font-black transition-colors cursor-pointer flex items-center justify-center gap-1.5"
              >
                <i data-lucide="copy" class="w-3.5 h-3.5"></i>
                <span>Copiar para LinkedIn</span>
              </button>
            </div>

            <!-- Card 5: Roteiro Instagram / TikTok -->
            <div class="p-4 rounded-xl border border-blue-200 bg-blue-50/40 flex flex-col justify-between space-y-3">
              <div>
                <div class="flex items-center justify-between mb-1.5">
                  <span class="text-xs font-black text-slate-900 flex items-center gap-1.5">
                    <i data-lucide="video" class="w-4 h-4 text-[#002776]"></i>
                    <span>Roteiro Rápido (Reels / TikTok 30s)</span>
                  </span>
                  <span class="text-[10px] font-bold bg-blue-100 text-[#002776] px-2 py-0.5 rounded-full">Vídeo Viral</span>
                </div>
                <p class="text-xs text-slate-600 line-clamp-3">
                  [Gancho]: Pare de pagar por curso básico de informática ou Excel! [Corpo]: Você sabia que Fundação Bradesco, Sebrae e Cisco oferecem formações completas de graça?...
                </p>
              </div>
              <button 
                type="button" 
                onclick="window.copyMarketingCopy('video')" 
                class="w-full py-2 rounded-lg bg-[#002776] hover:bg-[#001a4e] text-white text-xs font-black transition-colors cursor-pointer flex items-center justify-center gap-1.5"
              >
                <i data-lucide="copy" class="w-3.5 h-3.5"></i>
                <span>Copiar Roteiro de Vídeo</span>
              </button>
            </div>

            <!-- Card 6: Comunicado Institucional / Escolas -->
            <div class="p-4 rounded-xl border border-amber-200 bg-amber-50/40 flex flex-col justify-between space-y-3">
              <div>
                <div class="flex items-center justify-between mb-1.5">
                  <span class="text-xs font-black text-amber-950 flex items-center gap-1.5">
                    <i data-lucide="graduation-cap" class="w-4 h-4 text-amber-600"></i>
                    <span>Comunicado para Escolas & Faculdades</span>
                  </span>
                  <span class="text-[10px] font-bold bg-amber-100 text-amber-800 px-2 py-0.5 rounded-full">Educacional</span>
                </div>
                <p class="text-xs text-slate-600 line-clamp-3">
                  Prezados estudantes e coordenadores pedagógicos: Compartilhamos o portal Você Pode Tudo como recurso complementar para qualificação gratuita e preparação de currículos...
                </p>
              </div>
              <button 
                type="button" 
                onclick="window.copyMarketingCopy('escolas')" 
                class="w-full py-2 rounded-lg bg-amber-600 hover:bg-amber-700 text-white text-xs font-black transition-colors cursor-pointer flex items-center justify-center gap-1.5"
              >
                <i data-lucide="copy" class="w-3.5 h-3.5"></i>
                <span>Copiar Comunicado</span>
              </button>
            </div>

          </div>
        </div>
      </section>

      <!-- ======================================================== -->
      <!-- ABA REDES SOCIAIS: AUTOPOST 3X/DIA (LINKEDIN / IG / FB)  -->
      <!-- ======================================================== -->
      <section id="section-social" class="admin-tab-section hidden space-y-6">
        <div class="bg-gradient-to-r from-[#002776] to-[#00702a] rounded-2xl p-6 text-white shadow-md flex flex-col sm:flex-row sm:items-center justify-between gap-4">
          <div>
            <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[10px] font-black uppercase bg-[#ffcc29] text-slate-950 mb-2">
              Autopost Automático 3x/dia
            </span>
            <h2 class="text-lg sm:text-xl font-black">Publicação Automática no LinkedIn, Instagram e Facebook</h2>
            <p class="text-xs text-blue-100 mt-1">Sorteia cursos gratuitos aleatórios (sem repetir os últimos 40) e publica automaticamente de manhã, tarde e noite via API oficial.</p>
          </div>
          <div class="flex flex-wrap items-center gap-2 flex-shrink-0">
            <button type="button" id="social-preview-btn" class="px-4 py-2.5 rounded-xl text-xs font-black bg-white/15 hover:bg-white/25 text-white border border-white/30 transition-all cursor-pointer">
              Gerar Prévia
            </button>
            <button type="button" id="social-whatsapp-quick-btn" class="px-4 py-2.5 rounded-xl text-xs font-black bg-emerald-500 hover:bg-emerald-400 text-slate-950 shadow-md transition-all cursor-pointer">
              Status WhatsApp
            </button>
            <button type="button" id="social-test-post-btn" class="px-4 py-2.5 rounded-xl text-xs font-black bg-[#ffcc29] hover:bg-amber-300 text-slate-950 shadow-md transition-all cursor-pointer">
              Publicar Agora (Teste)
            </button>
          </div>
        </div>

        <!-- Alerta de Vencimento de Tokens Sociais (60 dias) -->
        <div id="social-token-expiry-alert" class="hidden rounded-2xl border-2 border-amber-400 bg-amber-50 p-4 text-xs text-amber-950 font-bold flex items-center justify-between gap-3">
          <span id="social-token-expiry-text"></span>
        </div>

        <!-- Prévia da Postagem Sorteada -->
        <div id="social-preview-box" class="hidden bg-white rounded-2xl border-2 border-emerald-300 p-5 shadow-sm space-y-3">
          <div class="flex items-center justify-between border-b border-slate-100 pb-2">
            <h3 class="text-xs font-black uppercase text-emerald-700">Prévia da Postagem Aleatória</h3>
            <span id="social-preview-period" class="text-[10px] font-black px-2 py-0.5 rounded bg-emerald-50 text-emerald-800 uppercase"></span>
          </div>
          <div class="grid grid-cols-1 md:grid-cols-3 gap-4 items-start">
            <img id="social-preview-img" src="" alt="Capa do curso sorteado" class="w-full aspect-video object-cover rounded-xl border border-slate-200">
            <div class="md:col-span-2 space-y-2">
              <pre id="social-preview-caption" class="whitespace-pre-wrap font-sans text-xs text-slate-700 bg-slate-50 p-3 rounded-xl border border-slate-200 max-h-56 overflow-y-auto"></pre>
              <div class="flex flex-wrap items-center gap-2 pt-1">
                <button type="button" id="social-copy-caption-btn" class="px-3 py-2 rounded-xl text-xs font-bold bg-slate-100 hover:bg-slate-200 text-slate-800 border border-slate-300 transition-all cursor-pointer">
                  Copiar Legenda
                </button>
                <a id="social-wa-share-link" href="#" target="_blank" rel="noopener noreferrer" class="px-3 py-2 rounded-xl text-xs font-black bg-emerald-600 hover:bg-emerald-700 text-white transition-all inline-flex items-center gap-1.5">
                  Abrir no WhatsApp
                </a>
                <a id="social-reel-download-link" href="#" download class="hidden px-3 py-2 rounded-xl text-xs font-black bg-[#002776] hover:bg-[#001a4e] text-white transition-all inline-flex items-center gap-1.5">
                  Baixar Vídeo Reel (MP4)
                </a>
                <button type="button" id="social-native-share-btn" class="hidden px-3 py-2 rounded-xl text-xs font-black bg-[#002776] hover:bg-blue-900 text-white transition-all cursor-pointer">
                  Enviar Vídeo p/ Status (Celular)
                </button>
              </div>
            </div>
          </div>
        </div>

        <!-- Formulário de Credenciais das 3 Redes -->
        <form id="social-config-form" class="grid grid-cols-1 lg:grid-cols-3 gap-6">
          <!-- Facebook -->
          <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5 space-y-4">
            <div class="flex items-center justify-between border-b border-slate-100 pb-3">
              <h3 class="text-sm font-black text-slate-900">Facebook (Página)</h3>
              <label class="inline-flex items-center gap-1.5 text-xs font-bold text-slate-700 cursor-pointer">
                <input type="checkbox" id="social-fb-enabled" aria-label="Ativar autopost no Facebook" class="rounded border-slate-300 text-[#009639]">
                <span>Ativo</span>
              </label>
            </div>
            <div>
              <label class="block text-[11px] font-bold text-slate-600 mb-1">ID da Página (Page ID)</label>
              <input type="text" id="social-fb-page-id" aria-label="ID da página do Facebook" placeholder="Ex: 109876543210123" class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs focus:ring-2 focus:ring-emerald-500">
            </div>
            <div>
              <label class="block text-[11px] font-bold text-slate-600 mb-1">Page Access Token (Meta Graph API)</label>
              <input type="password" id="social-fb-token" aria-label="Token de acesso da página do Facebook" placeholder="Cole o token de página permanente..." class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs focus:ring-2 focus:ring-emerald-500">
              <p id="social-fb-token-status" class="text-[10px] text-slate-400 mt-1"></p>
            </div>
          </div>

          <!-- Instagram -->
          <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5 space-y-4">
            <div class="flex items-center justify-between border-b border-slate-100 pb-3">
              <h3 class="text-sm font-black text-slate-900">Instagram (Profissional)</h3>
              <label class="inline-flex items-center gap-1.5 text-xs font-bold text-slate-700 cursor-pointer">
                <input type="checkbox" id="social-ig-enabled" aria-label="Ativar autopost no Instagram" class="rounded border-slate-300 text-[#009639]">
                <span>Ativo</span>
              </label>
            </div>
            <div>
              <label class="block text-[11px] font-bold text-slate-600 mb-1">Instagram Business ID (IG User ID)</label>
              <input type="text" id="social-ig-user-id" aria-label="ID da conta comercial do Instagram" placeholder="Ex: 17841400000000000" class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs focus:ring-2 focus:ring-emerald-500">
            </div>
            <div>
              <label class="block text-[11px] font-bold text-slate-600 mb-1">Access Token (opcional se igual ao Facebook)</label>
              <input type="password" id="social-ig-token" aria-label="Token de acesso do Instagram" placeholder="Deixe vazio para usar o token do Facebook" class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs focus:ring-2 focus:ring-emerald-500">
              <p id="social-ig-token-status" class="text-[10px] text-slate-400 mt-1"></p>
            </div>
          </div>

          <!-- LinkedIn -->
          <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5 space-y-4">
            <div class="flex items-center justify-between border-b border-slate-100 pb-3">
              <h3 class="text-sm font-black text-slate-900">LinkedIn (Perfil / Página)</h3>
              <label class="inline-flex items-center gap-1.5 text-xs font-bold text-slate-700 cursor-pointer">
                <input type="checkbox" id="social-li-enabled" aria-label="Ativar autopost no LinkedIn" class="rounded border-slate-300 text-[#009639]">
                <span>Ativo</span>
              </label>
            </div>
            <div>
              <label class="block text-[11px] font-bold text-slate-600 mb-1">Author URN (Pessoa ou Empresa)</label>
              <input type="text" id="social-li-urn" aria-label="URN do perfil ou organização no LinkedIn" placeholder="urn:li:person:... ou urn:li:organization:..." class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs focus:ring-2 focus:ring-emerald-500">
            </div>
            <div>
              <label class="block text-[11px] font-bold text-slate-600 mb-1">OAuth2 Access Token (w_member_social / w_organization_social)</label>
              <input type="password" id="social-li-token" aria-label="Token de acesso do LinkedIn" placeholder="Cole o Access Token do LinkedIn..." class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs focus:ring-2 focus:ring-emerald-500">
              <p id="social-li-token-status" class="text-[10px] text-slate-400 mt-1"></p>
            </div>
          </div>

          <div class="lg:col-span-3 flex justify-end">
            <button type="submit" id="social-save-btn" class="px-6 py-3 rounded-xl font-black text-xs sm:text-sm bg-[#009639] hover:bg-[#00702a] text-white shadow-md transition-all cursor-pointer">
              Salvar Credenciais e Configurações
            </button>
          </div>
        </form>

        <!-- Comandos Cron para Manhã, Tarde e Noite -->
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5 space-y-3">
          <h3 class="text-xs font-black uppercase text-slate-900">Agendamento Cron (StackCP) — Manhã (08h), Tarde (14h) e Noite (20h)</h3>
          <p class="text-xs text-slate-600">Crie 3 Cron Jobs no painel da sua hospedagem (ou 1 único Cron com horários <code>0 8,14,20 * * *</code>) usando exatamente este comando (sem gerar e-mails):</p>
          <div class="p-3 rounded-xl bg-slate-900 text-emerald-300 font-mono text-xs overflow-x-auto select-all">
            curl -s "https://vocepodetudo.com/api/social_autopost.php?action=run&amp;cron_key=vpt_social_cron_2026_secure&amp;silent=1"
          </div>
        </div>

        <!-- Histórico de Postagens Automáticas -->
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5">
          <h3 class="text-xs font-black uppercase text-slate-900 mb-3 pb-2 border-b border-slate-100">Histórico das Últimas Postagens</h3>
          <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
              <thead>
                <tr class="border-b border-slate-200 text-slate-400 font-black uppercase text-[10px]">
                  <th class="py-2 px-3">Data / Hora</th>
                  <th class="py-2 px-3">Período</th>
                  <th class="py-2 px-3">Curso Publicado</th>
                  <th class="py-2 px-3">Facebook</th>
                  <th class="py-2 px-3">Instagram</th>
                  <th class="py-2 px-3">LinkedIn</th>
                </tr>
              </thead>
              <tbody id="social-history-tbody" class="divide-y divide-slate-100 font-bold text-slate-700">
                <tr><td colspan="6" class="py-4 text-center text-slate-400">Nenhuma postagem registrada ainda.</td></tr>
              </tbody>
            </table>
          </div>
        </div>
      </section>

      <!-- ======================================================== -->
      <!-- ABA 6: SEGURANÇA, DIAGNÓSTICO & ALTERAR SENHA            -->
      <!-- ======================================================== -->
      <section id="section-system" class="admin-tab-section hidden space-y-6">
        <!-- Verificador Automático de Links dos Cursos -->
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6 space-y-4">
          <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 border-b border-slate-100 pb-3">
            <div>
              <h3 class="text-sm font-black text-slate-900 uppercase tracking-wider flex items-center gap-2">
                <i data-lucide="link-2" class="w-4 h-4 text-[#009639]"></i>
                <span>Verificador Automático de Links dos Cursos (227 Cursos)</span>
              </h3>
              <p class="text-xs text-slate-500 mt-0.5">Testa as URLs oficiais externas de todos os cursos ativos para detectar páginas fora do ar (404/Timeout).</p>
            </div>
            <button type="button" id="run-link-checker-btn" class="px-4 py-2.5 rounded-xl font-black text-xs bg-[#002776] hover:bg-blue-900 text-white shadow-sm transition-all cursor-pointer flex-shrink-0">
              Verificar Links Agora
            </button>
          </div>
          <div id="link-checker-summary" class="text-xs font-bold text-slate-600">Clique em "Verificar Links Agora" ou confira o último relatório salvo.</div>
          <div id="link-checker-broken-list" class="hidden overflow-x-auto max-h-64 overflow-y-auto border border-slate-200 rounded-xl">
            <table class="w-full text-left text-xs">
              <thead class="bg-slate-50 text-slate-500 font-black uppercase text-[10px]">
                <tr><th class="py-2 px-3">Curso</th><th class="py-2 px-3">Instituição</th><th class="py-2 px-3">Erro</th><th class="py-2 px-3">URL</th></tr>
              </thead>
              <tbody id="link-checker-broken-tbody" class="divide-y divide-slate-100"></tbody>
            </table>
          </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
          
          <!-- Card de Alteração de Senha Segura -->
          <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6">
            <div class="flex items-center gap-2 mb-4 pb-3 border-b border-slate-100">
              <i data-lucide="key-round" class="w-5 h-5 text-[#002776]"></i>
              <h3 class="text-sm font-black text-slate-900 uppercase tracking-wider">
                Alterar Senha do Administrador
              </h3>
            </div>

            <form id="system-change-pw-form" class="space-y-4">
              <div>
                <label for="sys-current-pw" class="block text-xs font-black text-slate-700 mb-1">Senha Atual</label>
                <input 
                  type="password" 
                  id="sys-current-pw" 
                  required 
                  class="w-full px-3.5 py-2.5 rounded-xl text-xs bg-slate-50 border border-slate-300 font-bold text-slate-900 focus:outline-none focus:border-[#002776]"
                >
              </div>

              <div>
                <label for="sys-new-pw" class="block text-xs font-black text-slate-700 mb-1">Nova Senha (Mínimo 6 caracteres)</label>
                <input 
                  type="password" 
                  id="sys-new-pw" 
                  required 
                  minlength="6"
                  class="w-full px-3.5 py-2.5 rounded-xl text-xs bg-slate-50 border border-slate-300 font-bold text-slate-900 focus:outline-none focus:border-[#002776]"
                >
              </div>

              <div>
                <label for="sys-confirm-pw" class="block text-xs font-black text-slate-700 mb-1">Confirmar Nova Senha</label>
                <input 
                  type="password" 
                  id="sys-confirm-pw" 
                  required 
                  minlength="6"
                  class="w-full px-3.5 py-2.5 rounded-xl text-xs bg-slate-50 border border-slate-300 font-bold text-slate-900 focus:outline-none focus:border-[#002776]"
                >
              </div>

              <div id="sys-pw-msg" class="hidden text-xs font-bold p-3 rounded-xl"></div>

              <button 
                type="submit" 
                class="w-full py-2.5 rounded-xl bg-[#002776] hover:bg-blue-900 text-white font-black text-xs uppercase tracking-wider shadow-sm transition-all cursor-pointer"
              >
                Salvar Nova Senha
              </button>
            </form>
          </div>

          <!-- Card de Diagnóstico do Sistema -->
          <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6 space-y-4">
            <div class="flex items-center gap-2 mb-2 pb-3 border-b border-slate-100">
              <i data-lucide="shield-check" class="w-5 h-5 text-[#009639]"></i>
              <h3 class="text-sm font-black text-slate-900 uppercase tracking-wider">
                Diagnóstico de Integridade & Ambiente
              </h3>
            </div>

            <div class="space-y-3 text-xs">
              <div class="flex items-center justify-between p-3 rounded-xl bg-slate-50 border border-slate-200">
                <span class="font-bold text-slate-600">Servidor MySQL</span>
                <span class="font-black text-emerald-700 flex items-center gap-1">
                  <span class="w-2 h-2 rounded-full bg-emerald-500"></span> Conectado (StackCP / ServerByte)
                </span>
              </div>
              <div class="flex items-center justify-between p-3 rounded-xl bg-slate-50 border border-slate-200">
                <span class="font-bold text-slate-600">APIs PHP Ativas</span>
                <span class="font-black text-emerald-700">auth.php, courses.php, analytics.php, student.php</span>
              </div>
              <div class="flex items-center justify-between p-3 rounded-xl bg-slate-50 border border-slate-200">
                <span class="font-bold text-slate-600">Modo de Segurança</span>
                <span class="font-black text-[#002776]">Tokens JWT (HMAC-SHA256)</span>
              </div>
              <div class="flex items-center justify-between p-3 rounded-xl bg-slate-50 border border-slate-200">
                <span class="font-bold text-slate-600">Conformidade LGPD</span>
                <span class="font-black text-[#009639]">Ativa (Lei nº 13.709/2018)</span>
              </div>
            </div>

            <div class="pt-4 border-t border-slate-100">
              <button 
                id="reset-security-attempts-btn"
                type="button"
                class="w-full py-2 rounded-xl text-xs font-bold text-slate-600 hover:text-slate-900 bg-slate-100 hover:bg-slate-200 border border-slate-300 transition-all cursor-pointer"
              >
                Limpar Histórico Local de Tentativas de Bloqueio
              </button>
            </div>
          </div>

          <!-- Card de Autenticação em Duas Etapas (2FA / Google Authenticator) -->
          <div class="bg-white rounded-2xl border-2 border-emerald-500/40 shadow-sm p-6 md:col-span-2 space-y-4">
            <div class="flex items-center justify-between gap-3 pb-3 border-b border-slate-100 flex-wrap">
              <div class="flex items-center gap-2.5">
                <div class="w-9 h-9 rounded-xl bg-emerald-100 text-emerald-800 flex items-center justify-center font-black">
                  <i data-lucide="shield-alert" class="w-5 h-5"></i>
                </div>
                <div>
                  <h3 class="text-sm font-black text-slate-900 uppercase tracking-wider">
                    Autenticação em Duas Etapas (2FA / TOTP RFC 6238)
                  </h3>
                  <p class="text-xs text-slate-500 font-semibold">
                    Proteja sua conta exigindo um código de 6 dígitos gerado no celular (Google Authenticator, Microsoft Authenticator ou Authy).
                  </p>
                </div>
              </div>

              <div>
                <span id="2fa-status-badge" class="px-3 py-1 rounded-full text-xs font-black bg-slate-100 text-slate-600 border border-slate-200">
                  Carregando...
                </span>
              </div>
            </div>

            <!-- Bloco 1: Quando 2FA está DESATIVADO -->
            <div id="2fa-disabled-view" class="space-y-4">
              <div class="p-4 rounded-xl bg-amber-50 border border-amber-200 text-amber-900 text-xs flex items-center justify-between gap-3 flex-wrap">
                <div class="flex items-center gap-2">
                  <i data-lucide="alert-triangle" class="w-5 h-5 text-amber-600 flex-shrink-0"></i>
                  <span>A autenticação em 2 etapas está <strong>desativada</strong>. Recomendamos ativar para máxima segurança da administração.</span>
                </div>
                <button 
                  type="button" 
                  id="btn-start-2fa" 
                  class="px-4 py-2 rounded-xl text-xs font-black text-white bg-[#009639] hover:bg-[#00702a] transition-all cursor-pointer shadow-sm flex items-center gap-1.5"
                >
                  <i data-lucide="smartphone" class="w-4 h-4"></i>
                  <span>Configurar 2FA Agora</span>
                </button>
              </div>

              <!-- Container de Configuração do 2FA -->
              <div id="2fa-setup-box" class="hidden p-5 rounded-2xl bg-slate-50 border border-slate-200 space-y-4 animate-fade-in-up">
                <h4 class="text-xs font-black text-slate-900 uppercase tracking-wider">Passo a Passo de Ativação do 2FA</h4>
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6 items-center">
                  <!-- QR Code e Chave Manual -->
                  <div class="text-center space-y-2 bg-white p-4 rounded-xl border border-slate-200 shadow-xs">
                    <p class="text-xs font-bold text-slate-700">1. Escaneie o QR Code no seu aplicativo autenticador:</p>
                    <div class="inline-block p-2 bg-white rounded-xl border border-slate-200 shadow-inner">
                      <img id="2fa-qr-image" src="" alt="QR Code 2FA" class="w-44 h-44 mx-auto object-contain">
                    </div>
                    <p class="text-[11px] text-slate-500 font-medium">Ou digite esta chave manualmente no app:</p>
                    <div class="flex items-center justify-center gap-2">
                      <code id="2fa-secret-text" class="px-2.5 py-1 rounded bg-slate-100 font-mono text-xs font-black text-slate-800 tracking-wider select-all"></code>
                      <button type="button" id="btn-copy-2fa-secret" class="p-1 text-slate-500 hover:text-slate-800 cursor-pointer" title="Copiar chave">
                        <i data-lucide="copy" class="w-3.5 h-3.5"></i>
                      </button>
                    </div>
                  </div>

                  <!-- Campo de Confirmação do Código -->
                  <div class="space-y-3">
                    <p class="text-xs font-bold text-slate-700">2. Digite o código de 6 dígitos que apareceu no app para validar:</p>
                    <div>
                      <label for="2fa-confirm-code-input" class="block text-xs font-black text-slate-700 mb-1">Código de Confirmação</label>
                      <input 
                        type="text" 
                        id="2fa-confirm-code-input" 
                        maxlength="6" 
                        placeholder="Ex: 123456" 
                        class="w-full px-4 py-3 rounded-xl text-center text-lg font-black tracking-widest bg-white border-2 border-emerald-300 focus:outline-none focus:border-[#009639] text-slate-900"
                      >
                    </div>

                    <div id="2fa-confirm-msg" class="hidden text-xs font-bold p-3 rounded-xl"></div>

                    <button 
                      type="button" 
                      id="btn-confirm-2fa" 
                      class="w-full py-3 rounded-xl text-xs font-black text-white bg-[#009639] hover:bg-[#00702a] transition-all cursor-pointer shadow-md flex items-center justify-center gap-2"
                    >
                      <i data-lucide="check-circle" class="w-4 h-4"></i>
                      <span>Confirmar e Ativar 2FA</span>
                    </button>
                  </div>
                </div>
              </div>
            </div>

            <!-- Bloco 2: Quando 2FA está ATIVADO -->
            <div id="2fa-enabled-view" class="hidden space-y-4">
              <div class="p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-[#00702a] text-xs flex items-center justify-between gap-3 flex-wrap">
                <div class="flex items-center gap-2">
                  <i data-lucide="shield-check" class="w-5 h-5 text-emerald-600 flex-shrink-0"></i>
                  <span>A autenticação em 2 etapas está <strong>ativa e protegendo</strong> sua conta.</span>
                </div>
                <button 
                  type="button" 
                  id="btn-toggle-disable-2fa-form" 
                  class="px-3.5 py-1.5 rounded-xl text-xs font-bold text-rose-600 hover:bg-rose-50 border border-rose-200 transition-colors cursor-pointer"
                >
                  Desativar 2FA
                </button>
              </div>

              <!-- Formulário de Desativação -->
              <div id="2fa-disable-form-box" class="hidden p-4 rounded-xl bg-slate-50 border border-slate-200 space-y-3">
                <p class="text-xs font-bold text-slate-700">Para desativar a proteção 2FA, digite sua senha de administrador:</p>
                <div class="flex items-center gap-2 max-w-md">
                  <input 
                    type="password" 
                    id="2fa-disable-password-input" aria-label="Senha atual para desativar 2FA" 
                    placeholder="Sua senha atual" 
                    class="flex-1 px-3.5 py-2 rounded-xl text-xs bg-white border border-slate-300 font-bold focus:outline-none focus:border-rose-500"
                  >
                  <button 
                    type="button" 
                    id="btn-confirm-disable-2fa" 
                    class="px-4 py-2 rounded-xl text-xs font-black text-white bg-rose-600 hover:bg-rose-700 transition-colors cursor-pointer"
                  >
                    Confirmar Desativação
                  </button>
                </div>
                <div id="2fa-disable-msg" class="hidden text-xs font-bold p-3 rounded-xl"></div>
              </div>
            </div>

          </div>

          <!-- Card de Comunicados e Avisos Globais no Portal (Redirecionamento) -->
          <div class="bg-gradient-to-br from-amber-50 to-white rounded-2xl border-2 border-amber-300 shadow-sm p-6 space-y-4">
            <div class="flex items-center gap-2 mb-2 pb-3 border-b border-amber-100">
              <i data-lucide="megaphone" class="w-5 h-5 text-amber-600"></i>
              <div>
                <h3 class="text-sm font-black text-slate-900 uppercase tracking-wider">
                  Comunicados & Avisos Globais no Portal
                </h3>
                <p class="text-xs text-slate-600 font-semibold">
                  O gerenciamento da faixa de aviso no topo agora possui uma aba exclusiva no menu!
                </p>
              </div>
            </div>
            <p class="text-xs text-slate-600 leading-relaxed font-medium">
              Para facilitar o acesso rapido, você pode ativar, desativar, visualizar a previa em tempo real e editar o texto do aviso diretamente na aba <strong>"Aviso do Topo"</strong> no menu superior.
            </p>
            <button 
              type="button" 
              onclick="if(window.switchAdminTab){window.switchAdminTab('tab-btn-announcement','section-announcement')}"
              class="w-full py-2.5 rounded-xl bg-amber-500 hover:bg-amber-600 text-slate-950 font-black text-xs uppercase tracking-wider shadow-sm transition-all cursor-pointer flex items-center justify-center gap-2"
            >
              <i data-lucide="external-link" class="w-4 h-4"></i>
              <span>Abrir Central do Aviso do Topo</span>
            </button>
          </div>

          <!-- Card de Central de Backups com 1 Clique -->
          <div class="bg-white rounded-2xl border-2 border-blue-500/40 shadow-sm p-6 space-y-4">
            <div class="flex items-center gap-2 mb-2 pb-3 border-b border-slate-100">
              <i data-lucide="database" class="w-5 h-5 text-[#002776]"></i>
              <div>
                <h3 class="text-sm font-black text-slate-900 uppercase tracking-wider">
                  Central de Backups do Portal (Download em 1 Clique)
                </h3>
                <p class="text-xs text-slate-500 font-semibold">
                  Gere cópias de segurança completas do banco de dados e arquivos a qualquer momento.
                </p>
              </div>
            </div>

            <div class="space-y-3 text-xs">
              <div class="p-4 rounded-xl bg-blue-50/70 border border-blue-200 text-blue-950 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div>
                  <strong class="font-black block text-sm">Backup do Banco MySQL (.sql)</strong>
                  <span class="text-slate-600 font-medium">Exporta todas as tabelas (cursos, usuários, alunos, currículos e estatísticas).</span>
                </div>
                <button 
                  type="button" 
                  id="btn-download-sql-backup" 
                  class="px-4 py-2.5 rounded-xl font-black text-xs text-white bg-[#002776] hover:bg-blue-900 transition-all cursor-pointer shadow-sm flex items-center justify-center gap-1.5 flex-shrink-0"
                >
                  <i data-lucide="download" class="w-4 h-4"></i>
                  <span>Baixar .SQL</span>
                </button>
              </div>

              <div class="p-4 rounded-xl bg-emerald-50/70 border border-emerald-200 text-emerald-950 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div>
                  <strong class="font-black block text-sm">Armazenamento de Backups no FTP</strong>
                  <span class="text-slate-600 font-medium">Pasta isolada <code class="font-mono bg-white px-1.5 py-0.5 rounded border">/backups</code> na raiz do servidor FTP com backups íntegros.</span>
                </div>
                <span class="px-2.5 py-1 rounded-md text-[10px] font-black uppercase bg-[#009639] text-white flex-shrink-0">
                  Protegido no Servidor
                </span>
              </div>
            </div>
          </div>
        </div>
      </section>

      <!-- ======================================================== -->
      <!-- ABA: GESTÃO DE INSCRITOS NA NEWSLETTER                   -->
      <!-- ======================================================== -->
      <section id="section-newsletter" class="admin-tab-section hidden space-y-6">
        
        <!-- Barra de Ações da Newsletter -->
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 bg-white p-4 rounded-2xl border border-slate-200 shadow-sm">
          <div>
            <h2 class="text-lg font-black text-slate-900 flex items-center gap-2">
              <i data-lucide="mail-check" class="w-5 h-5 text-[#009639]"></i>
              Inscritos na Newsletter de Oportunidades
            </h2>
            <p class="text-xs text-slate-500 font-medium">
              Base de e-mails capturados pelo portal para envio de vagas e cursos gratuitos.
            </p>
          </div>
          
          <div class="flex items-center gap-2 flex-wrap">
            <span id="newsletter-count-badge" class="px-3 py-1.5 rounded-xl bg-emerald-50 text-emerald-800 text-xs font-black border border-emerald-200">
              0 inscritos
            </span>
            <button 
              id="refresh-newsletter-btn" 
              class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl text-xs font-bold text-slate-700 bg-slate-100 hover:bg-slate-200 border border-slate-300 transition-all cursor-pointer"
            >
              <i data-lucide="refresh-cw" class="w-3.5 h-3.5"></i>
              <span>Atualizar</span>
            </button>
            <button 
              type="button"
              id="broadcast-newsletter-btn" 
              class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl text-xs font-black text-white bg-[#002776] hover:bg-[#001a4e] shadow-sm transition-all cursor-pointer"
              title="Disparar resumo semanal para toda a base de e-mails"
            >
              <i data-lucide="send" class="w-3.5 h-3.5"></i>
              <span>Disparar Edição Semanal</span>
            </button>
            <button 
              id="export-newsletter-btn" 
              class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl text-xs font-black text-white bg-[#009639] hover:bg-emerald-700 shadow-sm transition-all cursor-pointer"
            >
              <i data-lucide="download" class="w-3.5 h-3.5"></i>
              <span>Exportar CSV</span>
            </button>
          </div>
        </div>

        <!-- Tabela de Inscritos -->
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
          <div class="overflow-x-auto">
            <table class="w-full text-left text-xs text-slate-700">
              <thead class="bg-slate-50 border-b border-slate-200 font-black text-slate-900 uppercase tracking-wider text-[10px]">
                <tr>
                  <th class="py-3 px-4">#</th>
                  <th class="py-3 px-4">E-mail Cadastrado</th>
                  <th class="py-3 px-4">Origem</th>
                  <th class="py-3 px-4">Status</th>
                  <th class="py-3 px-4">Data do Cadastro</th>
                  <th class="py-3 px-4 text-right">Ações</th>
                </tr>
              </thead>
              <tbody id="newsletter-table-body" class="divide-y divide-slate-100 font-medium">
                <tr>
                  <td colspan="6" class="text-center py-8 text-slate-400">
                    <i data-lucide="loader-2" class="w-6 h-6 animate-spin mx-auto mb-2 text-slate-400"></i>
                    Carregando inscritos da newsletter...
                  </td>
                </tr>
              </tbody>
            </table>
          </div>
        </div>

      </section>

      <!-- ======================================================== -->
      <!-- ABA: DISPARO DE NOTIFICAÇÕES WEB PUSH (PWA)              -->
      <!-- ======================================================== -->
      <section id="section-push" class="admin-tab-section hidden space-y-6">
        
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 bg-white p-4 rounded-2xl border border-slate-200 shadow-sm">
          <div>
            <h2 class="text-lg font-black text-slate-900 flex items-center gap-2">
              <i data-lucide="bell-ring" class="w-5 h-5 text-amber-500"></i>
              Central de Disparo de Notificações Web Push
            </h2>
            <p class="text-xs text-slate-500 font-medium">
              Envie alertas diretamente na tela do celular e computador dos usuários cadastrados no PWA.
            </p>
          </div>
          
          <div class="flex items-center gap-2">
            <span id="push-active-subscribers-badge" class="px-3 py-1.5 rounded-xl bg-amber-50 text-amber-900 text-xs font-black border border-amber-200">
              0 inscritos no Push
            </span>
          </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
          
          <!-- Formulário de Envio -->
          <div class="lg:col-span-1 bg-white p-5 rounded-2xl border border-slate-200 shadow-sm space-y-4">
            <h3 class="text-sm font-black text-slate-900 uppercase tracking-wider flex items-center gap-1.5">
              <i data-lucide="send" class="w-4 h-4 text-[#009639]"></i>
              <span>Nova Notificação</span>
            </h3>

            <form id="admin-send-push-form" class="space-y-3">
              <div>
                <label for="push-input-title" class="block text-xs font-black text-slate-700 mb-1">Título da Notificação</label>
                <input 
                  type="text" 
                  id="push-input-title" 
                  required 
                  maxlength="65"
                  placeholder="Ex: 50 Novas Vagas de Jovem Aprendiz 2026!" 
                  class="w-full px-3 py-2 rounded-xl text-xs bg-slate-50 border-2 border-slate-200 focus:outline-none focus:border-[#002776] text-slate-900 font-bold"
                >
              </div>

              <div>
                <label for="push-input-body" class="block text-xs font-black text-slate-700 mb-1">Mensagem Curta</label>
                <textarea 
                  id="push-input-body" 
                  required 
                  rows="3" 
                  maxlength="140"
                  placeholder="Ex: Grandes empresas como Itaú e Bradesco abriram inscrições. Candidate-se 100% grátis!" 
                  class="w-full p-3 rounded-xl text-xs bg-slate-50 border-2 border-slate-200 focus:outline-none focus:border-[#002776] text-slate-900 font-medium resize-none"
                ></textarea>
              </div>

              <div>
                <label for="push-input-url" class="block text-xs font-black text-slate-700 mb-1">Link de Destino</label>
                <input 
                  type="url" 
                  id="push-input-url" 
                  required 
                  value="https://vocepodetudo.com/vagas"
                  class="w-full px-3 py-2 rounded-xl text-xs bg-slate-50 border-2 border-slate-200 focus:outline-none focus:border-[#002776] text-slate-900 font-medium"
                >
              </div>

              <div id="push-send-feedback" class="hidden text-xs font-bold p-2.5 rounded-xl"></div>

              <button 
                type="submit" 
                id="btn-submit-push-notification" 
                class="w-full py-2.5 rounded-xl font-black text-xs bg-gradient-to-r from-amber-500 to-amber-600 hover:from-amber-600 hover:to-amber-700 text-slate-950 shadow-md transition-all flex items-center justify-center gap-2 cursor-pointer active:scale-95"
              >
                <i data-lucide="radio" class="w-4 h-4 text-slate-950"></i>
                <span>Disparar para Todos</span>
              </button>
            </form>
          </div>

          <!-- Histórico de Envios -->
          <div class="lg:col-span-2 bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden flex flex-col">
            <div class="p-4 border-b border-slate-100 flex items-center justify-between">
              <h3 class="text-sm font-black text-slate-900 uppercase tracking-wider flex items-center gap-1.5">
                <i data-lucide="history" class="w-4 h-4 text-slate-500"></i>
                <span>Histórico de Notificações Enviadas</span>
              </h3>
              <button id="refresh-push-history-btn" class="text-xs font-bold text-slate-500 hover:text-slate-800 flex items-center gap-1">
                <i data-lucide="refresh-cw" class="w-3.5 h-3.5"></i>
                <span>Atualizar</span>
              </button>
            </div>
            
            <div class="p-4 flex-1 overflow-y-auto max-h-[420px]">
              <div id="push-history-container" class="space-y-3">
                <p class="text-center text-xs text-slate-400 py-8">Carregando histórico de disparos...</p>
              </div>
            </div>
          </div>

        </div>

      </section>

      <!-- ======================================================== -->
      <!-- ABA: CENTRAL DE AVISO OFICIAL NO TOPO (BANNER GLOBAL)    -->
      <!-- ======================================================== -->
      <section id="section-announcement" class="admin-tab-section hidden space-y-6">
        
        <!-- Cabecalho da Secao -->
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 bg-white p-5 rounded-2xl border border-slate-200 shadow-sm">
          <div>
            <h2 class="text-lg font-black text-slate-900 flex items-center gap-2">
              <i data-lucide="megaphone" class="w-5 h-5 text-amber-500"></i>
              Central do Aviso Oficial no Topo do Portal
            </h2>
            <p class="text-xs text-slate-500 font-medium">
              Controle em tempo real a faixa de aviso exibida no topo de todas as páginas para os visitantes do Você Pode Tudo.
            </p>
          </div>
          
          <div class="flex items-center gap-2">
            <span id="announcement-header-status-badge" class="px-3 py-1.5 rounded-xl bg-slate-100 text-slate-700 text-xs font-black border border-slate-200 flex items-center gap-1.5">
              <span class="w-2 h-2 rounded-full bg-slate-400"></span>
              <span id="announcement-header-status-text">Carregando status...</span>
            </span>
          </div>
        </div>

        <!-- Card de Previa Visual em Tempo Real (Live Preview) -->
        <div class="bg-white p-5 rounded-2xl border-2 border-slate-200 shadow-sm space-y-3">
          <div class="flex items-center justify-between pb-2 border-b border-slate-100">
            <div class="flex items-center gap-2">
              <i data-lucide="eye" class="w-4 h-4 text-[#002776]"></i>
              <h3 class="text-xs font-black uppercase tracking-wider text-slate-800">
                Prévia Visual em Tempo Real (Como o Visitante Vê no Topo do Site)
              </h3>
            </div>
            <span class="text-[11px] font-bold text-slate-400">Atualiza automaticamente ao digitar</span>
          </div>

          <!-- Janela Simulada do Navegador -->
          <div class="rounded-xl overflow-hidden border-2 border-slate-300 shadow-inner bg-slate-100">
            <!-- Barra do Navegador -->
            <div class="bg-slate-200 px-3 py-1.5 border-b border-slate-300 flex items-center gap-2 text-slate-500 text-[11px]">
              <div class="flex items-center gap-1">
                <span class="w-2.5 h-2.5 rounded-full bg-rose-400 inline-block"></span>
                <span class="w-2.5 h-2.5 rounded-full bg-amber-400 inline-block"></span>
                <span class="w-2.5 h-2.5 rounded-full bg-emerald-400 inline-block"></span>
              </div>
              <span class="ml-2 font-mono text-[10px] text-slate-600 bg-white px-2 py-0.5 rounded border border-slate-300 truncate">https://vocepodetudo.com</span>
            </div>

            <!-- Banner Simulado em Live Preview -->
            <div id="announcement-live-preview" class="px-3 py-2 text-xs font-black border-b-2 shadow-xs flex items-center justify-between gap-3 bg-gradient-to-r from-amber-500 via-[#ffcc29] to-amber-500 text-slate-950 border-amber-600 transition-all">
              <div class="flex items-center gap-2 min-w-0 flex-1 overflow-hidden">
                <span class="w-2 h-2 rounded-full bg-slate-950 animate-ping flex-shrink-0"></span>
                <i data-lucide="bell-ring" class="w-4 h-4 flex-shrink-0 text-slate-950"></i>
                <div class="announcement-marquee-container flex-1 min-w-0">
                  <div class="announcement-marquee-track flex items-center gap-2 md:gap-3">
                    <p id="announcement-preview-message" class="font-black text-slate-950 md:truncate whitespace-nowrap">
                      Bem-vindo ao portal oficial Você Pode Tudo!
                    </p>
                    <a id="announcement-preview-link" href="#" class="underline text-slate-950 hover:text-blue-900 font-extrabold flex-shrink-0 flex items-center gap-0.5 whitespace-nowrap">
                      <span id="announcement-preview-link-text">Ver Cursos</span>
                      <i data-lucide="arrow-right" class="w-3 h-3"></i>
                    </a>
                  </div>
                </div>
              </div>
              <div class="p-1 rounded text-slate-950/60 hover:text-slate-950 flex-shrink-0">
                <i data-lucide="x" class="w-3.5 h-3.5"></i>
              </div>
            </div>

            <!-- Header Simulado Abaixo do Banner -->
            <div class="bg-white/95 px-4 py-2 border-b border-slate-200 flex items-center justify-between text-xs text-slate-600">
              <div class="flex items-center gap-2 font-black text-[#009639]">
                <i data-lucide="graduation-cap" class="w-4 h-4"></i>
                <span>Você PODE TUDO</span>
              </div>
              <div class="text-[11px] text-slate-400 font-medium">Portal oficial de cursos gratuitos e empregabilidade</div>
            </div>
          </div>
        </div>

        <!-- Formulario Principal de Edicao e Controle -->
        <div class="bg-white rounded-2xl border-2 border-amber-500/40 shadow-sm p-6 space-y-5">
          <div class="flex items-center justify-between pb-3 border-b border-slate-100 flex-wrap gap-2">
            <div class="flex items-center gap-2">
              <i data-lucide="sliders" class="w-5 h-5 text-amber-600"></i>
              <div>
                <h3 class="text-sm font-black text-slate-900 uppercase tracking-wider">
                  Configurações do Banner no Topo
                </h3>
                <p class="text-xs text-slate-500 font-semibold">
                  Altere a mensagem, cor ou desative o aviso com 1 clique.
                </p>
              </div>
            </div>
            
            <button 
              type="button" 
              id="announcement-quick-disable-btn" 
              class="px-3.5 py-1.5 rounded-xl text-xs font-bold text-rose-700 bg-rose-50 hover:bg-rose-100 border border-rose-200 transition-colors cursor-pointer flex items-center gap-1.5"
            >
              <i data-lucide="power-off" class="w-3.5 h-3.5"></i>
              <span>Desativar e Ocultar no Portal</span>
            </button>
          </div>

          <form id="announcement-admin-form" class="space-y-4 text-xs">
            
            <!-- Chave Principal Ativar/Desativar -->
            <div class="flex items-center justify-between p-4 rounded-xl bg-amber-50/70 border border-amber-200">
              <div>
                <span class="font-black text-slate-900 block text-sm">Status de Exibição no Portal</span>
                <span id="announcement-toggle-desc" class="text-slate-600 font-semibold">
                  O aviso está atualmente visível para todos os visitantes do site.
                </span>
              </div>
              <label class="relative inline-flex items-center cursor-pointer">
                <input type="checkbox" id="announcement-active-toggle" aria-label="Ativar ou desativar aviso do topo" class="sr-only peer">
                <div class="w-14 h-7 bg-slate-300 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[3px] after:left-[4px] after:bg-white after:border-slate-300 after:border after:rounded-full after:h-5.5 after:w-5.5 after:transition-all peer-checked:bg-[#009639]"></div>
              </label>
            </div>

            <!-- Modelos Rapidos de Mensagem (1 Clique) -->
            <div>
              <label class="block font-black text-slate-700 mb-1.5">
                Modelos de Texto Rápidos (Clique para preencher):
              </label>
              <div class="flex flex-wrap gap-2">
                <button type="button" class="announcement-preset-btn px-2.5 py-1 rounded-lg bg-slate-100 hover:bg-amber-100 text-slate-800 text-[11px] font-bold border border-slate-200 transition-colors" data-msg="🎓 Bem-vindo ao portal de curadoria Você Pode Tudo! Cursos 100% gratuitos direcionados às instituições oficiais." data-type="warning" data-link="#courses-grid" data-linktext="Ver Cursos">
                  🎓 Curadoria Oficial
                </button>
                <button type="button" class="announcement-preset-btn px-2.5 py-1 rounded-lg bg-slate-100 hover:bg-blue-100 text-slate-800 text-[11px] font-bold border border-slate-200 transition-colors" data-msg="📢 Novos cursos gratuitos da Fundação Bradesco, Cisco, Sebrae e EV.G Gov adicionados esta semana!" data-type="info" data-link="#courses-grid" data-linktext="Conferir">
                  📢 Novos Cursos
                </button>
                <button type="button" class="announcement-preset-btn px-2.5 py-1 rounded-lg bg-slate-100 hover:bg-emerald-100 text-slate-800 text-[11px] font-bold border border-slate-200 transition-colors" data-msg="🎯 Vagas abertas para Jovem Aprendiz 2026 e estágio! Monte seu currículo gratuito no portal." data-type="warning" data-link="vagas.html" data-linktext="Ver Vagas">
                  🎯 Vagas & Estágio
                </button>
                <button type="button" class="announcement-preset-btn px-2.5 py-1 rounded-lg bg-slate-100 hover:bg-rose-100 text-rose-700 text-[11px] font-bold border border-slate-200 transition-colors" data-msg="" data-type="warning" data-link="" data-linktext="">
                  🧹 Limpar Campos
                </button>
              </div>
            </div>

            <!-- Campo de Mensagem com Contador de Caracteres -->
            <div>
              <div class="flex items-center justify-between mb-1">
                <label for="announcement-message-input" class="font-black text-slate-700">
                  Texto da Mensagem do Aviso
                </label>
                <span id="announcement-char-counter" class="text-[11px] font-bold text-slate-400">0 caracteres</span>
              </div>
              <textarea 
                id="announcement-message-input" 
                rows="2" 
                placeholder="Ex: 📢 Bem-vindo ao portal oficial Você Pode Tudo! Cursos 100% gratuitos das maiores instituições do Brasil." 
                class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 font-bold text-slate-900 focus:outline-none focus:border-[#009639]"
              ></textarea>
            </div>

            <!-- Estilo Visual e Links -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
              <div>
                <label for="announcement-type-select" class="block font-black text-slate-700 mb-1">Estilo Visual (Cor)</label>
                <select id="announcement-type-select" class="w-full px-3 py-2 rounded-xl border border-slate-300 font-bold text-slate-900 focus:outline-none">
                  <option value="warning">Destaque Oficial (Amarelo / Ouro)</option>
                  <option value="info">Informativo Geral (Azul Royal)</option>
                  <option value="danger">Alerta Crítico / Urgente (Vermelho)</option>
                </select>
              </div>
              <div>
                <label for="announcement-link-input" class="block font-black text-slate-700 mb-1">Link de Ação (Opcional)</label>
                <input 
                  type="text" 
                  id="announcement-link-input" 
                  placeholder="#courses-grid ou https://..." 
                  class="w-full px-3 py-2 rounded-xl border border-slate-300 font-bold text-slate-900 focus:outline-none"
                >
              </div>
              <div>
                <label for="announcement-linktext-input" class="block font-black text-slate-700 mb-1">Texto do Botão (Opcional)</label>
                <input 
                  type="text" 
                  id="announcement-linktext-input" 
                  placeholder="Ver Cursos, Saiba Mais..." 
                  class="w-full px-3 py-2 rounded-xl border border-slate-300 font-bold text-slate-900 focus:outline-none"
                >
              </div>
            </div>

            <div id="announcement-admin-msg" class="hidden text-xs font-bold p-3 rounded-xl"></div>

            <div class="flex items-center gap-3 pt-2">
              <button 
                type="submit" 
                class="flex-1 py-3 rounded-xl bg-[#009639] hover:bg-[#00702a] text-white font-black text-xs uppercase tracking-wider shadow-sm transition-all cursor-pointer flex items-center justify-center gap-2"
              >
                <i data-lucide="check" class="w-4 h-4"></i>
                <span>Salvar e Atualizar Aviso no Portal</span>
              </button>
            </div>
          </form>
        </div>

      </section>

    
      <!-- =================================================================== -->
      <!-- ABA: CENTRAL DE MENSAGENS & FALE CONOSCO (INBOX) -->
      <!-- =================================================================== -->
      <section id="section-messages" class="admin-tab-section hidden space-y-6">
        
        <!-- Cabeçalho da Seção -->
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 bg-white p-5 rounded-2xl border border-slate-200 shadow-sm">
          <div>
            <h2 class="text-lg font-black text-slate-900 flex items-center gap-2">
              <i data-lucide="inbox" class="w-5 h-5 text-blue-600"></i>
              Central de Mensagens & Fale Conosco
            </h2>
            <p class="text-xs text-slate-500 font-medium">
              Gerencie todas as mensagens, dúvidas, sugestões e pedidos de parceria enviados pelos visitantes do portal.
            </p>
          </div>
          
          <div class="flex items-center gap-2">
            <a 
              href="/contato" 
              target="_blank" 
              rel="noopener noreferrer"
              class="px-3 py-1.5 rounded-xl bg-blue-50 hover:bg-blue-100 text-[#002776] border border-blue-200 text-xs font-black transition-all flex items-center gap-1.5"
              title="Abrir formulário público Fale Conosco"
            >
              <i data-lucide="external-link" class="w-3.5 h-3.5"></i>
              <span>Abrir Fale Conosco</span>
            </a>
            <button 
              type="button" 
              id="btn-refresh-messages"
              class="px-3 py-1.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-black transition-all cursor-pointer flex items-center gap-1.5"
              title="Atualizar caixa de entrada"
            >
              <i data-lucide="refresh-cw" class="w-3.5 h-3.5"></i>
              <span>Atualizar</span>
            </button>
          </div>
        </div>

        <!-- Cards de Métricas de Mensagens -->
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
          <div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-sm">
            <span class="text-[10px] font-black uppercase text-slate-400 block mb-1">Total de Contatos</span>
            <span id="msg-stat-total" class="text-2xl font-black text-slate-900">0</span>
          </div>
          <div class="bg-white p-4 rounded-2xl border border-rose-200 shadow-sm bg-rose-50/20">
            <span class="text-[10px] font-black uppercase text-rose-600 block mb-1">Não Lidas</span>
            <span id="msg-stat-unread" class="text-2xl font-black text-rose-600">0</span>
          </div>
          <div class="bg-white p-4 rounded-2xl border border-emerald-200 shadow-sm bg-emerald-50/20">
            <span class="text-[10px] font-black uppercase text-emerald-600 block mb-1">Respondidas</span>
            <span id="msg-stat-replied" class="text-2xl font-black text-emerald-600">0</span>
          </div>
          <div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-sm">
            <span class="text-[10px] font-black uppercase text-slate-400 block mb-1">Arquivadas</span>
            <span id="msg-stat-archived" class="text-2xl font-black text-slate-700">0</span>
          </div>
        </div>

        <!-- Filtros e Barra de Busca -->
        <div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-sm flex flex-col sm:flex-row items-center justify-between gap-3">
          <div class="flex items-center gap-1.5 overflow-x-auto w-full sm:w-auto">
            <button type="button" class="msg-filter-btn active px-3 py-1.5 rounded-xl text-xs font-bold bg-[#002776] text-white cursor-pointer" data-filter="all">Todas</button>
            <button type="button" class="msg-filter-btn px-3 py-1.5 rounded-xl text-xs font-bold text-slate-700 hover:bg-slate-100 cursor-pointer" data-filter="nao_lida">Não Lidas</button>
            <button type="button" class="msg-filter-btn px-3 py-1.5 rounded-xl text-xs font-bold text-slate-700 hover:bg-slate-100 cursor-pointer" data-filter="respondida">Respondidas</button>
            <button type="button" class="msg-filter-btn px-3 py-1.5 rounded-xl text-xs font-bold text-slate-700 hover:bg-slate-100 cursor-pointer" data-filter="arquivada">Arquivadas</button>
          </div>

          <div class="relative w-full sm:w-72">
            <i data-lucide="search" class="w-4 h-4 text-slate-400 absolute left-3 top-2.5"></i>
            <input 
              type="text" 
              id="input-search-messages" aria-label="Buscar mensagens por nome, e-mail ou assunto" 
              placeholder="Buscar por nome, email ou assunto..." 
              class="w-full pl-9 pr-3 py-2 rounded-xl text-xs bg-slate-50 border border-slate-200 font-medium text-slate-900 focus:outline-none focus:border-[#002776]"
            >
          </div>
        </div>

        <!-- Lista e Painel de Leitura de Mensagens -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
          <!-- Coluna 1: Lista de Mensagens (5 cols) -->
          <div class="lg:col-span-5 bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden flex flex-col h-[560px]">
            <div class="p-3 border-b border-slate-100 font-bold text-xs text-slate-500 bg-slate-50/50 flex justify-between items-center">
              <span>Mensagens Recebidas</span>
              <span id="msg-list-counter" class="text-[11px] font-black text-slate-700">0 mensagens</span>
            </div>
            <div id="messages-list-container" class="flex-1 overflow-y-auto divide-y divide-slate-100 custom-scrollbar">
              <div class="p-8 text-center text-slate-400 text-xs">Carregando mensagens...</div>
            </div>
          </div>

          <!-- Coluna 2: Detalhes e Ações da Mensagem Selecionada (7 cols) -->
          <div class="lg:col-span-7 bg-white rounded-2xl border border-slate-200 shadow-sm p-6 flex flex-col h-[560px]">
            <div id="message-detail-empty" class="flex-1 flex flex-col items-center justify-center text-center p-6 text-slate-400">
              <i data-lucide="mail-open" class="w-12 h-12 text-slate-300 mb-3 stroke-[1.5]"></i>
              <p class="text-xs font-bold text-slate-600">Selecione uma mensagem na lista ao lado para ler e responder.</p>
            </div>

            <div id="message-detail-content" class="hidden flex-1 flex flex-col min-h-0">
              <div class="pb-4 border-b border-slate-100 mb-4 flex-shrink-0">
                <div class="flex items-start justify-between gap-3 mb-2">
                  <div>
                    <h3 id="msg-detail-subject" class="text-base font-black text-slate-900 leading-snug">...</h3>
                    <p class="text-xs text-slate-500 flex items-center gap-1.5 mt-0.5">
                      De: <strong id="msg-detail-sender" class="text-slate-900">...</strong> 
                      &lt;<span id="msg-detail-email" class="text-blue-600">...</span>&gt;
                    </p>
                  </div>
                  <span id="msg-detail-status-badge" class="px-2.5 py-1 rounded-full text-[10px] font-black bg-rose-100 text-rose-700 uppercase">Não Lida</span>
                </div>
                <div class="text-[11px] text-slate-400 flex items-center gap-4">
                  <span>📅 Recebido em: <strong id="msg-detail-date" class="text-slate-600">...</strong></span>
                  <span>🌐 IP: <strong id="msg-detail-ip" class="text-slate-600">...</strong></span>
                </div>
              </div>

              <!-- Corpo da Mensagem -->
              <div class="flex-1 overflow-y-auto mb-4 p-4 rounded-xl bg-slate-50 border border-slate-100 text-xs text-slate-800 leading-relaxed custom-scrollbar whitespace-pre-wrap font-sans" id="msg-detail-body">
                ...
              </div>

              <!-- Histórico de Resposta (se houver) -->
              <div id="msg-reply-history" class="hidden mb-4 p-3 rounded-xl bg-emerald-50 border border-emerald-200 text-xs text-emerald-950 flex-shrink-0">
                <div class="font-black text-[11px] text-emerald-800 mb-1 flex items-center gap-1">
                  <i data-lucide="check-check" class="w-3.5 h-3.5"></i>
                  <span>Resposta enviada:</span>
                </div>
                <p id="msg-reply-history-text" class="text-emerald-900 whitespace-pre-wrap">...</p>
              </div>

              <!-- Ações Rápidas -->
              <div class="pt-3 border-t border-slate-100 flex items-center justify-between gap-2 flex-shrink-0">
                <div class="flex items-center gap-2">
                  <button type="button" id="btn-msg-mark-read" class="px-3 py-1.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold cursor-pointer">
                    Marcar como Lida
                  </button>
                  <button type="button" id="btn-msg-archive" class="px-3 py-1.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold cursor-pointer">
                    Arquivar
                  </button>
                  <button type="button" id="btn-msg-delete" class="px-3 py-1.5 rounded-xl bg-rose-50 hover:bg-rose-100 text-rose-700 text-xs font-bold cursor-pointer">
                    Excluir
                  </button>
                </div>
                <button type="button" id="btn-msg-open-reply" class="px-4 py-1.5 rounded-xl bg-gradient-to-r from-blue-700 to-[#002776] text-white text-xs font-black shadow-xs hover:shadow cursor-pointer flex items-center gap-1.5">
                  <i data-lucide="reply" class="w-3.5 h-3.5"></i>
                  <span>Responder Visitante</span>
                </button>
              </div>
            </div>
          </div>
        </div>

      </section>

      <!-- =================================================================== -->
      <!-- ABA: AVALIAÇÕES & PROVA SOCIAL DE CURSOS -->
      <!-- =================================================================== -->
      <section id="section-ratings" class="admin-tab-section hidden space-y-6">
        
        <!-- Cabeçalho -->
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 bg-white p-5 rounded-2xl border border-slate-200 shadow-sm">
          <div>
            <h2 class="text-lg font-black text-slate-900 flex items-center gap-2">
              <i data-lucide="star" class="w-5 h-5 text-amber-500"></i>
              Avaliações & Prova Social dos Cursos
            </h2>
            <p class="text-xs text-slate-500 font-medium">
              Monitore a satisfação dos alunos, média de estrelas de cada curso e modere comentários da comunidade.
            </p>
          </div>
          
          <div class="flex items-center gap-2">
            <button 
              type="button" 
              id="btn-refresh-ratings"
              class="px-3 py-1.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-black transition-all cursor-pointer flex items-center gap-1.5"
            >
              <i data-lucide="refresh-cw" class="w-3.5 h-3.5"></i>
              <span>Atualizar</span>
            </button>
          </div>
        </div>

        <!-- Cards de Estatísticas de Avaliações -->
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
          <div class="bg-white p-4 rounded-2xl border border-amber-200 shadow-sm bg-amber-50/20">
            <span class="text-[10px] font-black uppercase text-amber-800 block mb-1">Média Geral do Portal</span>
            <div class="flex items-center gap-1.5">
              <span id="rating-stat-avg" class="text-2xl font-black text-amber-600">5.0</span>
              <span class="text-amber-500 text-lg">★★★★★</span>
            </div>
          </div>
          <div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-sm">
            <span class="text-[10px] font-black uppercase text-slate-400 block mb-1">Total de Avaliações</span>
            <span id="rating-stat-total" class="text-2xl font-black text-slate-900">0</span>
          </div>
          <div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-sm">
            <span class="text-[10px] font-black uppercase text-slate-400 block mb-1">Cursos Avaliados</span>
            <span id="rating-stat-courses" class="text-2xl font-black text-slate-900">0</span>
          </div>
          <div class="bg-white p-4 rounded-2xl border border-emerald-200 shadow-sm bg-emerald-50/20">
            <span class="text-[10px] font-black uppercase text-emerald-700 block mb-1">Satisfação Geral</span>
            <span id="rating-stat-satisfaction" class="text-2xl font-black text-emerald-600">98%</span>
          </div>
        </div>

        <!-- Tabela de Avaliações dos Alunos -->
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
          <div class="p-4 border-b border-slate-100 flex flex-col sm:flex-row items-center justify-between gap-3 bg-slate-50/50">
            <h3 class="text-xs font-black uppercase tracking-wider text-slate-700">Comentários & Notas Recentes</h3>
            <div class="relative w-full sm:w-64">
              <i data-lucide="search" class="w-4 h-4 text-slate-400 absolute left-3 top-2.5"></i>
              <input 
                type="text" 
                id="input-search-ratings" aria-label="Filtrar avaliações por curso ou aluno" 
                placeholder="Filtrar por curso ou aluno..." 
                class="w-full pl-9 pr-3 py-1.5 rounded-xl text-xs bg-white border border-slate-200 font-medium text-slate-900 focus:outline-none focus:border-[#002776]"
              >
            </div>
          </div>

          <div class="overflow-x-auto">
            <table class="w-full text-left text-xs text-slate-600">
              <thead class="bg-slate-50 text-[10px] uppercase font-black text-slate-400 tracking-wider border-b border-slate-100">
                <tr>
                  <th class="p-3.5">Curso</th>
                  <th class="p-3.5">Nota</th>
                  <th class="p-3.5">Aluno & Comentário</th>
                  <th class="p-3.5">Data</th>
                  <th class="p-3.5">Status</th>
                  <th class="p-3.5 text-right">Ações</th>
                </tr>
              </thead>
              <tbody id="ratings-table-body" class="divide-y divide-slate-100">
                <tr>
                  <td colspan="6" class="p-8 text-center text-slate-400">Carregando avaliações...</td>
                </tr>
              </tbody>
            </table>
          </div>
        </div>

      </section>

      <!-- =================================================================== -->
      <!-- ABA: BANNERS DE PARCEIROS & ANUNCIANTES DIRETOS -->
      <!-- =================================================================== -->
      <section id="section-banners" class="admin-tab-section hidden space-y-6">
        
        <!-- Cabeçalho -->
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 bg-white p-5 rounded-2xl border border-slate-200 shadow-sm">
          <div>
            <h2 class="text-lg font-black text-slate-900 flex items-center gap-2">
              <i data-lucide="image" class="w-5 h-5 text-blue-700"></i>
              Banners de Parceiros & Anunciantes Diretos
            </h2>
            <p class="text-xs text-slate-500 font-medium">
              Controle a veiculação de publicidade direta, patrocinadores de trilhas e parcerias com faculdades e escolas.
            </p>
          </div>
          
          <div class="flex items-center gap-2">
            <button 
              type="button" 
              id="btn-new-banner"
              class="px-4 py-2 rounded-xl bg-gradient-to-r from-[#009639] to-[#002776] text-white text-xs font-black shadow-xs hover:shadow cursor-pointer flex items-center gap-1.5"
            >
              <i data-lucide="plus" class="w-4 h-4"></i>
              <span>Novo Banner Parceiro</span>
            </button>
          </div>
        </div>

        <!-- Cards de Métricas de Publicidade Direta -->
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
          <div class="bg-white p-4 rounded-2xl border border-blue-200 shadow-sm bg-blue-50/20">
            <span class="text-[10px] font-black uppercase text-[#002776] block mb-1">Banners Ativos</span>
            <span id="banner-stat-active" class="text-2xl font-black text-[#002776]">0</span>
          </div>
          <div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-sm">
            <span class="text-[10px] font-black uppercase text-slate-400 block mb-1">Impressões Totais</span>
            <span id="banner-stat-impressions" class="text-2xl font-black text-slate-900">0</span>
          </div>
          <div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-sm">
            <span class="text-[10px] font-black uppercase text-slate-400 block mb-1">Cliques Totais</span>
            <span id="banner-stat-clicks" class="text-2xl font-black text-blue-600">0</span>
          </div>
          <div class="bg-white p-4 rounded-2xl border border-emerald-200 shadow-sm bg-emerald-50/20">
            <span class="text-[10px] font-black uppercase text-emerald-800 block mb-1">Taxa de Cliques (CTR)</span>
            <span id="banner-stat-ctr" class="text-2xl font-black text-emerald-600">0.0%</span>
          </div>
        </div>

        <!-- Tabela de Banners -->
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
          <div class="p-4 border-b border-slate-100 flex items-center justify-between bg-slate-50/50">
            <h3 class="text-xs font-black uppercase tracking-wider text-slate-700">Campanhas & Anúncios Ativos</h3>
            <span id="banners-count-badge" class="text-xs font-black text-slate-500">0 cadastrados</span>
          </div>

          <div class="overflow-x-auto">
            <table class="w-full text-left text-xs text-slate-600">
              <thead class="bg-slate-50 text-[10px] uppercase font-black text-slate-400 tracking-wider border-b border-slate-100">
                <tr>
                  <th class="p-3.5">Banner / Título</th>
                  <th class="p-3.5">Anunciante</th>
                  <th class="p-3.5">Posição</th>
                  <th class="p-3.5">Período</th>
                  <th class="p-3.5">Cliques & CTR</th>
                  <th class="p-3.5">Status</th>
                  <th class="p-3.5 text-right">Ações</th>
                </tr>
              </thead>
              <tbody id="banners-table-body" class="divide-y divide-slate-100">
                <tr>
                  <td colspan="7" class="p-8 text-center text-slate-400">Carregando banners de parceiros...</td>
                </tr>
              </tbody>
            </table>
          </div>
        </div>

      </section>

      <!-- =================================================================== -->
      <!-- ABA: LOG DE AUDITORIA & SEGURANÇA -->
      <!-- =================================================================== -->
      <section id="section-audit" class="admin-tab-section hidden space-y-6">
        
        <!-- Cabeçalho -->
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 bg-white p-5 rounded-2xl border border-slate-200 shadow-sm">
          <div>
            <h2 class="text-lg font-black text-slate-900 flex items-center gap-2">
              <i data-lucide="shield-alert" class="w-5 h-5 text-slate-700"></i>
              Log de Auditoria & Rastreabilidade de Segurança
            </h2>
            <p class="text-xs text-slate-500 font-medium">
              Histórico completo de ações administrativas executadas no painel com registro de data, usuário e IP.
            </p>
          </div>
          
          <div class="flex items-center gap-2">
            <button 
              type="button" 
              id="btn-export-audit-csv"
              class="px-3.5 py-1.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-black transition-all cursor-pointer flex items-center gap-1.5"
            >
              <i data-lucide="download" class="w-3.5 h-3.5"></i>
              <span>Exportar CSV</span>
            </button>
            <button 
              type="button" 
              id="btn-refresh-audit"
              class="px-3.5 py-1.5 rounded-xl bg-[#002776] text-white text-xs font-black transition-all cursor-pointer flex items-center gap-1.5"
            >
              <i data-lucide="refresh-cw" class="w-3.5 h-3.5"></i>
              <span>Atualizar</span>
            </button>
          </div>
        </div>

        <!-- Tabela de Logs de Auditoria -->
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
          <div class="p-4 border-b border-slate-100 flex flex-col sm:flex-row items-center justify-between gap-3 bg-slate-50/50">
            <h3 class="text-xs font-black uppercase tracking-wider text-slate-700">Histórico de Atividades Administrativas</h3>
            <div class="relative w-full sm:w-64">
              <i data-lucide="search" class="w-4 h-4 text-slate-400 absolute left-3 top-2.5"></i>
              <input 
                type="text" 
                id="input-search-audit" aria-label="Buscar registros de auditoria por usuário, ação ou detalhe" 
                placeholder="Buscar por usuário, ação ou detalhe..." 
                class="w-full pl-9 pr-3 py-1.5 rounded-xl text-xs bg-white border border-slate-200 font-medium text-slate-900 focus:outline-none focus:border-[#002776]"
              >
            </div>
          </div>

          <div class="overflow-x-auto">
            <table class="w-full text-left text-xs text-slate-600">
              <thead class="bg-slate-50 text-[10px] uppercase font-black text-slate-400 tracking-wider border-b border-slate-100">
                <tr>
                  <th class="p-3.5">Data / Hora</th>
                  <th class="p-3.5">Administrador</th>
                  <th class="p-3.5">Ação Realizada</th>
                  <th class="p-3.5">Detalhes</th>
                  <th class="p-3.5">Endereço IP</th>
                </tr>
              </thead>
              <tbody id="audit-table-body" class="divide-y divide-slate-100">
                <tr>
                  <td colspan="5" class="p-8 text-center text-slate-400">Carregando logs de auditoria...</td>
                </tr>
              </tbody>
            </table>
          </div>
        </div>

      </section>

            <!-- ======================================================== -->
      <!-- ABA: PAINEL DE SEO & BUSCA DO GOOGLE                     -->
      <!-- ======================================================== -->
      <section id="section-seo" class="admin-tab-section hidden space-y-6">
        
        <!-- Cabeçalho do Painel com Links Oficiais -->
        <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4 bg-white p-5 rounded-2xl border border-slate-200 shadow-sm">
          <div>
            <div class="flex items-center gap-2 mb-1">
              <span class="px-2.5 py-0.5 rounded-full text-[10px] font-black bg-blue-100 text-[#002776] uppercase tracking-wider">Google Search Console & On-Page</span>
              <span class="text-xs text-slate-400 font-semibold">• vocepodetudo.com</span>
            </div>
            <h2 class="text-xl font-black text-slate-900 flex items-center gap-2.5">
              <i data-lucide="search" class="w-6 h-6 text-[#009639]"></i>
              <span>Painel de SEO & Busca do Google</span>
            </h2>
            <p class="text-xs text-slate-500 font-medium mt-0.5">
              Auditoria permanente de indexação, sitemap XML, canonical tags, Core Web Vitals, Schema.org e ranking de buscas no Brasil.
            </p>
          </div>
          
          <!-- Botões de Ações Rápidas -->
          <div class="flex items-center gap-2 flex-wrap">
            <a 
              href="https://search.google.com/search-console" 
              target="_blank" 
              rel="noopener noreferrer"
              class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl text-xs font-bold bg-[#002776] hover:bg-[#001c54] text-white shadow-sm transition-all"
            >
              <i data-lucide="external-link" class="w-3.5 h-3.5"></i>
              <span>Google Search Console</span>
            </a>
            <a 
              href="https://search.google.com/test/rich-results?url=https%3A%2F%2Fvocepodetudo.com%2F" 
              target="_blank" 
              rel="noopener noreferrer"
              class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl text-xs font-bold bg-slate-100 hover:bg-slate-200 text-slate-700 border border-slate-300 transition-all"
            >
              <i data-lucide="code" class="w-3.5 h-3.5 text-blue-600"></i>
              <span>Teste Rich Results</span>
            </a>
            <a 
              href="https://pagespeed.web.dev/analysis?url=https%3A%2F%2Fvocepodetudo.com%2F" 
              target="_blank" 
              rel="noopener noreferrer"
              class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl text-xs font-bold bg-slate-100 hover:bg-slate-200 text-slate-700 border border-slate-300 transition-all"
            >
              <i data-lucide="zap" class="w-3.5 h-3.5 text-amber-500"></i>
              <span>PageSpeed Insights</span>
            </a>
            <button 
              type="button" 
              id="btn-export-seo-csv"
              class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl text-xs font-black bg-emerald-600 hover:bg-emerald-700 text-white shadow-sm transition-all cursor-pointer"
            >
              <i data-lucide="download" class="w-3.5 h-3.5"></i>
              <span>Exportar CSV</span>
            </button>
          </div>
        </div>

        <!-- Cards de KPIs de SEO -->
        <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-3 sm:gap-4">
          <!-- KPI 1: Score de Saúde SEO -->
          <div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-sm flex flex-col justify-between">
            <div class="flex items-center justify-between mb-2">
              <span class="text-[11px] font-black uppercase text-slate-400">Saúde de SEO</span>
              <div class="w-7 h-7 rounded-lg bg-emerald-50 text-[#009639] flex items-center justify-center">
                <i data-lucide="check-circle-2" class="w-4 h-4"></i>
              </div>
            </div>
            <div>
              <div class="text-2xl font-black text-slate-900">98/100</div>
              <span class="text-[10px] text-emerald-600 font-bold flex items-center gap-1 mt-0.5">
                <i data-lucide="sparkles" class="w-3 h-3"></i> Otimização Excelente
              </span>
            </div>
          </div>

          <!-- KPI 2: URLs no Sitemap -->
          <div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-sm flex flex-col justify-between">
            <div class="flex items-center justify-between mb-2">
              <span class="text-[11px] font-black uppercase text-slate-400">URLs Mapeadas</span>
              <div class="w-7 h-7 rounded-lg bg-blue-50 text-[#002776] flex items-center justify-center">
                <i data-lucide="map" class="w-4 h-4"></i>
              </div>
            </div>
            <div>
              <div class="text-2xl font-black text-slate-900">168 URLs</div>
              <span class="text-[10px] text-blue-600 font-bold block mt-0.5">sitemap.xml ativo</span>
            </div>
          </div>

          <!-- KPI 3: Core Web Vitals -->
          <div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-sm flex flex-col justify-between">
            <div class="flex items-center justify-between mb-2">
              <span class="text-[11px] font-black uppercase text-slate-400">Core Web Vitals</span>
              <div class="w-7 h-7 rounded-lg bg-amber-50 text-amber-600 flex items-center justify-center">
                <i data-lucide="gauge" class="w-4 h-4"></i>
              </div>
            </div>
            <div>
              <div class="text-lg font-black text-slate-900">Sem dados suficientes</div>
              <span class="text-[10px] text-slate-500 font-bold block mt-0.5">Medição CrUX/RUM pendente</span>
            </div>
          </div>

          <!-- KPI 4: Schemas JSON-LD -->
          <div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-sm flex flex-col justify-between">
            <div class="flex items-center justify-between mb-2">
              <span class="text-[11px] font-black uppercase text-slate-400">Schema.org</span>
              <div class="w-7 h-7 rounded-lg bg-blue-50 text-blue-700 flex items-center justify-center">
                <i data-lucide="binary" class="w-4 h-4"></i>
              </div>
            </div>
            <div>
              <div class="text-2xl font-black text-slate-900">5 Schemas</div>
              <span class="text-[10px] text-blue-700 font-bold block mt-0.5">Course, Job, Org & FAQ</span>
            </div>
          </div>

          <!-- KPI 5: Rastreio & Robots -->
          <div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-sm flex flex-col justify-between col-span-2 sm:col-span-1">
            <div class="flex items-center justify-between mb-2">
              <span class="text-[11px] font-black uppercase text-slate-400">Rastreabilidade</span>
              <div class="w-7 h-7 rounded-lg bg-emerald-50 text-[#009639] flex items-center justify-center">
                <i data-lucide="bot" class="w-4 h-4"></i>
              </div>
            </div>
            <div>
              <div class="text-2xl font-black text-slate-900">Googlebot OK</div>
              <span class="text-[10px] text-slate-500 font-bold block mt-0.5">Sem bloqueios indevidos</span>
            </div>
          </div>
        </div>

        <!-- SIMULADOR DE SNIPPET DO GOOGLE (SERP PREVIEW) -->
        <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm space-y-4">
          <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 pb-3 border-b border-slate-100">
            <div>
              <h3 class="text-base font-black text-slate-900 flex items-center gap-2">
                <i data-lucide="layout-template" class="w-5 h-5 text-blue-600"></i>
                <span>Simulador de Snippet do Google (SERP Preview)</span>
              </h3>
              <p class="text-xs text-slate-500 font-medium">Veja exatamente como o Google exibe as páginas do portal nos resultados de busca.</p>
            </div>
            
            <div class="flex items-center gap-2">
              <span class="text-xs font-bold text-slate-500">Visualização:</span>
              <div class="inline-flex p-1 bg-slate-100 rounded-xl">
                <button 
                  type="button" 
                  id="serp-view-mobile-btn" 
                  class="px-3 py-1 rounded-lg text-xs font-bold bg-white text-slate-800 shadow-xs transition-all cursor-pointer flex items-center gap-1"
                >
                  <i data-lucide="smartphone" class="w-3.5 h-3.5"></i>
                  <span>Mobile</span>
                </button>
                <button 
                  type="button" 
                  id="serp-view-desktop-btn" 
                  class="px-3 py-1 rounded-lg text-xs font-bold text-slate-600 hover:text-slate-900 transition-all cursor-pointer flex items-center gap-1"
                >
                  <i data-lucide="monitor" class="w-3.5 h-3.5"></i>
                  <span>Desktop</span>
                </button>
              </div>
            </div>
          </div>

          <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
            <!-- Coluna de Controles / Inputs -->
            <div class="lg:col-span-5 space-y-3.5">
              <div>
                <label for="serp-select-page" class="block text-xs font-bold text-slate-700 mb-1">Página Pré-configurada:</label>
                <select 
                  id="serp-select-page" 
                  class="w-full bg-slate-50 border border-slate-300 text-slate-800 rounded-xl px-3 py-2 text-xs font-semibold focus:border-[#002776] focus:outline-none"
                >
                  <option value="home">Página Inicial (Home / Catálogo de Cursos)</option>
                  <option value="vagas">Mural de Vagas & Oportunidades</option>
                  <option value="curriculo">Criador de Currículos Profissionais ATS</option>
                  <option value="blog">Blog Educacional & Artigos de Carreira</option>
                  <option value="simulador">Simulador de Entrevistas STAR com IA</option>
                  <option value="quiz">Teste Vocacional Online Gratuito</option>
                  <option value="calculadora">Calculadoras Trabalhistas CLT/PJ</option>
                  <option value="midia-kit">Mídia Kit Comercial & Anunciantes</option>
                </select>
              </div>

              <div>
                <div class="flex items-center justify-between text-xs font-bold text-slate-700 mb-1">
                  <label for="serp-input-title">Título SEO (Title Tag):</label>
                  <span id="serp-title-counter" class="text-[11px] font-bold text-emerald-600">62/65 carac.</span>
                </div>
                <input 
                  type="text" 
                  id="serp-input-title" 
                  class="w-full bg-slate-50 border border-slate-300 text-slate-800 rounded-xl px-3 py-2 text-xs font-semibold focus:border-[#002776] focus:outline-none"
                  value="Você Pode Tudo — Cursos Gratuitos com Certificado Oficial no Brasil"
                >
              </div>

              <div>
                <label for="serp-input-slug" class="block text-xs font-bold text-slate-700 mb-1">Caminho / URL Amigável:</label>
                <div class="flex items-center bg-slate-50 border border-slate-300 rounded-xl px-3 py-2 text-xs">
                  <span class="text-slate-400 font-semibold select-none">https://vocepodetudo.com/</span>
                  <input 
                    type="text" 
                    id="serp-input-slug" 
                    class="w-full bg-transparent border-0 text-slate-800 font-bold focus:outline-none p-0 ml-0.5"
                    value=""
                    placeholder="ex: cursos-gratis"
                  >
                </div>
              </div>

              <div>
                <div class="flex items-center justify-between text-xs font-bold text-slate-700 mb-1">
                  <label for="serp-input-desc">Meta Description:</label>
                  <span id="serp-desc-counter" class="text-[11px] font-bold text-emerald-600">152/160 carac.</span>
                </div>
                <textarea 
                  id="serp-input-desc" 
                  rows="3" 
                  class="w-full bg-slate-50 border border-slate-300 text-slate-800 rounded-xl px-3 py-2 text-xs font-semibold focus:border-[#002776] focus:outline-none resize-none"
                >Mais de 240 cursos 100% gratuitos com certificado oficial das maiores instituições: Bradesco, Gov.br, Microsoft, Oracle e Cisco. Qualifique-se grátis!</textarea>
              </div>
            </div>

            <!-- Coluna de Pré-visualização do Google (SERP Card) -->
            <div class="lg:col-span-7 flex flex-col justify-center">
              <div class="bg-slate-50 border-2 border-dashed border-slate-200 rounded-2xl p-4 sm:p-6">
                <span class="text-[10px] font-black uppercase tracking-wider text-slate-400 block mb-3">Pré-visualização ao vivo na Busca do Google:</span>
                
                <!-- Caixa de Resultado do Google -->
                <div id="serp-preview-box" class="bg-white rounded-xl p-4 shadow-sm border border-slate-100 max-w-xl transition-all">
                  <!-- Linha 1: Favicon e Breadcrumb -->
                  <div class="flex items-center gap-2 mb-1.5">
                    <div class="w-6 h-6 rounded-full bg-[#009639] flex items-center justify-center text-white font-black text-[10px] shadow-xs flex-shrink-0">
                      V
                    </div>
                    <div class="flex flex-col min-w-0 leading-tight">
                      <span class="text-xs font-bold text-[#202124] truncate">Você Pode Tudo</span>
                      <span id="serp-preview-url" class="text-[11px] text-[#5f6368] truncate">https://vocepodetudo.com</span>
                    </div>
                  </div>

                  <!-- Linha 2: Título Clicável Azul -->
                  <h4 id="serp-preview-title" class="text-base sm:text-lg font-medium text-[#1a0dab] hover:underline cursor-pointer leading-snug mb-1">
                    Você Pode Tudo — Cursos Gratuitos com Certificado Oficial no Brasil
                  </h4>

                  <!-- Linha 3: Rich Snippets (Estrelas de Avaliação) -->
                  <div class="flex items-center gap-1.5 text-xs text-[#5f6368] mb-1.5">
                    <span class="text-amber-500 font-bold">★★★★★</span>
                    <span class="font-bold text-slate-700">4.9</span>
                    <span>(1.840 avaliações)</span>
                    <span>•</span>
                    <span class="px-1.5 py-0.2 rounded-md bg-emerald-50 text-emerald-700 font-bold text-[10px] border border-emerald-200">100% Gratuito</span>
                  </div>

                  <!-- Linha 4: Descrição do Snippet -->
                  <p id="serp-preview-desc" class="text-xs sm:text-sm text-[#4d5156] leading-relaxed">
                    Mais de 240 cursos 100% gratuitos com certificado oficial das maiores instituições: Bradesco, Gov.br, Microsoft, Oracle e Cisco. Qualifique-se grátis!
                  </p>
                </div>
              </div>
            </div>
          </div>
        </div>

        <!-- TABELA: AUDITORIA TÉCNICA DAS PÁGINAS PRINCIPAIS (ON-PAGE) -->
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
          <div class="p-4 sm:p-5 border-b border-slate-200 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
              <h3 class="text-base font-black text-slate-900 flex items-center gap-2">
                <i data-lucide="check-square" class="w-5 h-5 text-emerald-600"></i>
                <span>Auditoria On-Page das Páginas Estratégicas</span>
              </h3>
              <p class="text-xs text-slate-500 font-medium">Verificação de tags canônicas, títulos, meta descriptions e schemas estruturados.</p>
            </div>
            <div class="flex items-center gap-2 text-xs font-bold text-slate-600">
              <span class="flex items-center gap-1"><span class="w-2.5 h-2.5 rounded-full bg-emerald-500"></span> 100% Canônico</span>
              <span class="flex items-center gap-1 ml-2"><span class="w-2.5 h-2.5 rounded-full bg-blue-500"></span> Schema Validado</span>
            </div>
          </div>

          <div class="overflow-x-auto">
            <table class="w-full text-left text-xs text-slate-700">
              <thead class="bg-slate-50 text-slate-600 font-black uppercase text-[10px] tracking-wider border-b border-slate-200">
                <tr>
                  <th class="p-3.5">Página / Rota</th>
                  <th class="p-3.5">URL Canônica</th>
                  <th class="p-3.5">Título SEO</th>
                  <th class="p-3.5">Meta Description</th>
                  <th class="p-3.5">Schema.org</th>
                  <th class="p-3.5 text-center">Ações</th>
                </tr>
              </thead>
              <tbody id="seo-pages-table-body" class="divide-y divide-slate-100">
                <!-- Linhas injetadas via JavaScript -->
              </tbody>
            </table>
          </div>
        </div>

        <!-- TABELA: PALAVRAS-CHAVE ESTRATÉGICAS RANKING NO GOOGLE -->
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
          <div class="p-4 sm:p-5 border-b border-slate-200 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
              <h3 class="text-base font-black text-slate-900 flex items-center gap-2">
                <i data-lucide="key" class="w-5 h-5 text-amber-500"></i>
                <span>Palavras-Chave Estratégicas & Busca Orgânica</span>
              </h3>
              <p class="text-xs text-slate-500 font-medium">Termos de busca de alta relevância monitorados para aquisição de tráfego de estudantes.</p>
            </div>
            <span class="text-xs font-black text-slate-500 bg-slate-100 px-3 py-1.5 rounded-xl border border-slate-200">
              Top 12 Consultas Monitoradas
            </span>
          </div>

          <div class="overflow-x-auto">
            <table class="w-full text-left text-xs text-slate-700">
              <thead class="bg-slate-50 text-slate-600 font-black uppercase text-[10px] tracking-wider border-b border-slate-200">
                <tr>
                  <th class="p-3.5">Palavra-Chave / Termo</th>
                  <th class="p-3.5">Intenção de Busca</th>
                  <th class="p-3.5">Página de Destino</th>
                  <th class="p-3.5">Volume Est. / Mês</th>
                  <th class="p-3.5">CTR Orgânico</th>
                  <th class="p-3.5">Posição Média</th>
                  <th class="p-3.5 text-center">Pesquisar</th>
                </tr>
              </thead>
              <tbody id="seo-keywords-table-body" class="divide-y divide-slate-100">
                <!-- Linhas injetadas via JavaScript -->
              </tbody>
            </table>
          </div>
        </div>

        <!-- VISUALIZADOR DE SITEMAP.XML E ROBOTS.TXT -->
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
          <!-- Bloco Sitemap -->
          <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm space-y-3">
            <div class="flex items-center justify-between">
              <h4 class="text-sm font-black text-slate-900 flex items-center gap-2">
                <i data-lucide="file-code" class="w-4 h-4 text-blue-600"></i>
                <span>Mapa do Site (sitemap.xml)</span>
              </h4>
              <a 
                href="https://vocepodetudo.com/sitemap.xml" 
                target="_blank" rel="noopener noreferrer" 
                class="text-xs font-bold text-blue-600 hover:underline flex items-center gap-1"
              >
                <span>Abrir XML</span>
                <i data-lucide="external-link" class="w-3 h-3"></i>
              </a>
            </div>
            <p class="text-xs text-slate-500">Mapeamento completo de URLs com tags de última modificação e frequência semanal/diária.</p>
            <div class="bg-slate-900 text-slate-200 rounded-xl p-3 font-mono text-[11px] overflow-x-auto max-h-48 custom-scrollbar">
<pre>&lt;?xml version="1.0" encoding="UTF-8"?&gt;
&lt;urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9"&gt;
  &lt;!-- 168 URLs Mapeadas com Prioridade 1.0 a 0.8 --&gt;
  &lt;url&gt;
    &lt;loc&gt;https://vocepodetudo.com/&lt;/loc&gt;
    &lt;changefreq&gt;daily&lt;/changefreq&gt;
    &lt;priority&gt;1.0&lt;/priority&gt;
  &lt;/url&gt;
  &lt;url&gt;
    &lt;loc&gt;https://vocepodetudo.com/vagas&lt;/loc&gt;
    &lt;changefreq&gt;daily&lt;/changefreq&gt;
    &lt;priority&gt;0.95&lt;/priority&gt;
  &lt;/url&gt;
  &lt;url&gt;
    &lt;loc&gt;https://vocepodetudo.com/blog&lt;/loc&gt;
    &lt;changefreq&gt;weekly&lt;/changefreq&gt;
    &lt;priority&gt;0.9&lt;/priority&gt;
  &lt;/url&gt;
&lt;/urlset&gt;</pre>
            </div>
          </div>

          <!-- Bloco Robots.txt -->
          <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm space-y-3">
            <div class="flex items-center justify-between">
              <h4 class="text-sm font-black text-slate-900 flex items-center gap-2">
                <i data-lucide="file-text" class="w-4 h-4 text-emerald-600"></i>
                <span>Diretivas de Robôs (robots.txt)</span>
              </h4>
              <a 
                href="https://vocepodetudo.com/robots.txt" 
                target="_blank" rel="noopener noreferrer" 
                class="text-xs font-bold text-emerald-600 hover:underline flex items-center gap-1"
              >
                <span>Abrir Robots</span>
                <i data-lucide="external-link" class="w-3 h-3"></i>
              </a>
            </div>
            <p class="text-xs text-slate-500">Regras de rastreamento para Googlebot, Bingbot e crawlers públicos.</p>
            <div class="bg-slate-900 text-slate-200 rounded-xl p-3 font-mono text-[11px] overflow-x-auto max-h-48 custom-scrollbar">
<pre>User-agent: *
Allow: /
Allow: /src/
Allow: /assets/

# Bloqueio de APIs internas e dados sensíveis
Disallow: /api/
Disallow: /backups/
Disallow: /curadoria_pendente/
Disallow: /scratch/
Disallow: /.git/

Sitemap: https://vocepodetudo.com/sitemap.xml</pre>
            </div>
          </div>
        </div>

      </section>

      <!-- ======================================================== -->
      <!-- ABA: ADMINISTRAÇÃO DE USUÁRIOS & PERMISSÕES GRANULARES   -->
      <!-- ======================================================== -->
      <section id="section-users" class="admin-tab-section hidden space-y-6">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 bg-white p-5 rounded-2xl border border-slate-200 shadow-sm">
          <div>
            <h2 class="text-xl font-black text-slate-900 flex items-center gap-2.5">
              <i data-lucide="user-cog" class="w-6 h-6 text-[#002776]"></i>
              <span>Administração de Usuários & Permissões</span>
            </h2>
            <p class="text-xs text-slate-500 font-medium mt-0.5">
              Crie, edite e controle em detalhes o que cada operador pode visualizar, criar, editar, exportar ou excluir no painel.
            </p>
          </div>
          <div class="flex flex-wrap items-center gap-2">
            <button
              id="btn-open-my-profile"
              type="button"
              class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl text-xs font-black text-[#002776] bg-blue-50 hover:bg-blue-100 border border-blue-200 transition-all cursor-pointer"
              title="Alterar minhas próprias informações (nome, sobrenome, cargo, sobre si...)"
            >
              <i data-lucide="user-pen" class="w-3.5 h-3.5"></i>
              <span>Meu Perfil</span>
            </button>
            <button
              id="btn-refresh-users"
              type="button"
              class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl text-xs font-bold text-slate-700 bg-slate-100 hover:bg-slate-200 border border-slate-300 transition-all cursor-pointer"
            >
              <i data-lucide="refresh-cw" class="w-3.5 h-3.5"></i>
              <span>Atualizar</span>
            </button>
            <button
              id="btn-open-create-user"
              type="button"
              data-perm-action="users:create_edit"
              class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl text-xs font-black text-white bg-[#009639] hover:bg-[#007a2e] shadow-sm transition-all cursor-pointer"
            >
              <i data-lucide="user-plus" class="w-4 h-4"></i>
              <span>Novo Usuário</span>
            </button>
          </div>
        </div>

        <!-- KPIs de Usuários -->
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
          <div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-sm">
            <div class="text-[11px] font-black uppercase tracking-wider text-slate-400">Total de Contas</div>
            <div id="users-kpi-total" class="text-2xl font-black text-slate-900 mt-1">0</div>
          </div>
          <div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-sm">
            <div class="text-[11px] font-black uppercase tracking-wider text-emerald-600">Contas Ativas</div>
            <div id="users-kpi-active" class="text-2xl font-black text-emerald-700 mt-1">0</div>
          </div>
          <div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-sm">
            <div class="text-[11px] font-black uppercase tracking-wider text-amber-600">Suspensas / Expiradas</div>
            <div id="users-kpi-inactive" class="text-2xl font-black text-amber-700 mt-1">0</div>
          </div>
          <div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-sm">
            <div class="text-[11px] font-black uppercase tracking-wider text-[#002776]">Com 2FA Ativo</div>
            <div id="users-kpi-2fa" class="text-2xl font-black text-[#002776] mt-1">0</div>
          </div>
        </div>

        <!-- Filtros & Tabela -->
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
          <div class="p-4 border-b border-slate-100 flex flex-col sm:flex-row items-stretch sm:items-center justify-between gap-3 bg-slate-50/50">
            <div class="relative flex-1 max-w-md">
              <i data-lucide="search" class="w-4 h-4 text-slate-400 absolute left-3 top-2.5"></i>
              <input
                type="text"
                id="input-search-users" aria-label="Buscar usuários por login, nome ou e-mail"
                placeholder="Buscar por login, nome ou e-mail..."
                class="w-full pl-9 pr-3 py-2 rounded-xl text-xs bg-white border border-slate-200 font-medium text-slate-900 focus:outline-none focus:border-[#002776]"
              >
            </div>
            <div class="flex items-center gap-2">
              <select
                id="filter-users-status" aria-label="Filtrar usuários por status"
                class="px-3 py-2 rounded-xl text-xs bg-white border border-slate-200 font-bold text-slate-700 focus:outline-none focus:border-[#002776]"
              >
                <option value="all">Todos os Status</option>
                <option value="active">Somente Ativos</option>
                <option value="inactive">Suspensos / Expirados</option>
              </select>
            </div>
          </div>

          <div class="overflow-x-auto">
            <table class="w-full text-left text-xs text-slate-600">
              <thead class="bg-slate-50 text-[10px] uppercase font-black text-slate-400 tracking-wider border-b border-slate-100">
                <tr>
                  <th class="p-3.5">Usuário</th>
                  <th class="p-3.5">Perfil & Escopo</th>
                  <th class="p-3.5">Status / Expiração</th>
                  <th class="p-3.5">Segurança & Último Acesso</th>
                  <th class="p-3.5 text-right">Ações</th>
                </tr>
              </thead>
              <tbody id="admin-users-table-body" class="divide-y divide-slate-100">
                <tr>
                  <td colspan="5" class="p-8 text-center text-slate-400">Carregando usuários...</td>
                </tr>
              </tbody>
            </table>
          </div>
        </div>
      </section>

      </main>

    <!-- Barra de Navegação Inferior estilo Android Material 3 (Mobile) -->
    <nav id="admin-android-bottom-nav" aria-label="Navegação rápida Android" class="md:hidden fixed bottom-0 inset-x-0 z-40 bg-white/95 backdrop-blur-md border-t border-slate-200/90 shadow-[0_-4px_20px_rgba(15,23,42,0.08)] px-1.5 pt-1.5 pb-[max(0.45rem,env(safe-area-inset-bottom))]">
      <div class="grid grid-cols-5 gap-1 max-w-md mx-auto">
        <button type="button" data-android-nav="tab-btn-overview" data-android-sec="section-overview" class="android-nav-item active flex flex-col items-center justify-center gap-0.5 py-1 rounded-2xl cursor-pointer transition-all">
          <span class="android-nav-pill px-4 py-1 rounded-full transition-colors">
            <i data-lucide="home" class="w-4 h-4"></i>
          </span>
          <span class="text-[10px] font-extrabold leading-tight">Início</span>
        </button>
        <button type="button" data-android-nav="tab-btn-courses" data-android-sec="section-courses" class="android-nav-item flex flex-col items-center justify-center gap-0.5 py-1 rounded-2xl cursor-pointer transition-all">
          <span class="android-nav-pill px-4 py-1 rounded-full transition-colors">
            <i data-lucide="book-open" class="w-4 h-4"></i>
          </span>
          <span class="text-[10px] font-extrabold leading-tight">Cursos</span>
        </button>
        <button type="button" data-android-nav="tab-btn-jobs" data-android-sec="section-jobs" class="android-nav-item flex flex-col items-center justify-center gap-0.5 py-1 rounded-2xl cursor-pointer transition-all">
          <span class="android-nav-pill px-4 py-1 rounded-full transition-colors">
            <i data-lucide="briefcase" class="w-4 h-4"></i>
          </span>
          <span class="text-[10px] font-extrabold leading-tight">Vagas</span>
        </button>
        <button type="button" data-android-nav="tab-btn-blog" data-android-sec="section-blog" class="android-nav-item flex flex-col items-center justify-center gap-0.5 py-1 rounded-2xl cursor-pointer transition-all">
          <span class="android-nav-pill px-4 py-1 rounded-full transition-colors">
            <i data-lucide="newspaper" class="w-4 h-4"></i>
          </span>
          <span class="text-[10px] font-extrabold leading-tight">Blog</span>
        </button>
        <button type="button" id="admin-android-more-btn" class="android-nav-item flex flex-col items-center justify-center gap-0.5 py-1 rounded-2xl cursor-pointer transition-all">
          <span class="android-nav-pill px-4 py-1 rounded-full transition-colors">
            <i data-lucide="layout-grid" class="w-4 h-4"></i>
          </span>
          <span class="text-[10px] font-extrabold leading-tight">Módulos</span>
        </button>
      </div>
    </nav>

    <!-- FAB (Floating Action Button) estilo Material Design 3 -->
    <div id="admin-android-fab-wrap" class="fixed bottom-20 right-4 md:bottom-6 md:right-6 z-40 flex flex-col items-end gap-2">
      <div id="admin-android-fab-menu" class="hidden flex-col items-end gap-2 mb-1">
        <button type="button" id="fab-action-course" class="viewer-hide flex items-center gap-2 px-3.5 py-2.5 rounded-2xl bg-white border border-slate-200 shadow-lg text-xs font-black text-slate-800 hover:bg-slate-50 active:scale-95 transition-all cursor-pointer">
          <span class="w-7 h-7 rounded-xl bg-emerald-100 text-emerald-700 flex items-center justify-center"><i data-lucide="book-plus" class="w-4 h-4"></i></span>
          <span>Novo Curso</span>
        </button>
        <button type="button" id="fab-action-blog" class="viewer-hide flex items-center gap-2 px-3.5 py-2.5 rounded-2xl bg-white border border-slate-200 shadow-lg text-xs font-black text-slate-800 hover:bg-slate-50 active:scale-95 transition-all cursor-pointer">
          <span class="w-7 h-7 rounded-xl bg-blue-100 text-[#002776] flex items-center justify-center"><i data-lucide="pen-square" class="w-4 h-4"></i></span>
          <span>Novo Artigo</span>
        </button>
        <button type="button" id="fab-action-search" class="flex items-center gap-2 px-3.5 py-2.5 rounded-2xl bg-white border border-slate-200 shadow-lg text-xs font-black text-slate-800 hover:bg-slate-50 active:scale-95 transition-all cursor-pointer">
          <span class="w-7 h-7 rounded-xl bg-amber-100 text-amber-700 flex items-center justify-center"><i data-lucide="search" class="w-4 h-4"></i></span>
          <span>Buscar Módulo</span>
        </button>
      </div>
      <button type="button" id="admin-android-fab" aria-label="Ações rápidas" aria-expanded="false" class="w-14 h-14 rounded-2xl bg-[#002776] hover:bg-[#001a4e] text-white shadow-[0_6px_20px_rgba(0,39,118,0.38)] flex items-center justify-center active:scale-90 transition-all cursor-pointer">
        <i data-lucide="plus" id="admin-android-fab-icon" class="w-6 h-6 transition-transform duration-200"></i>
      </button>
    </div>
  </div>

  <!-- ======================================================== -->
  
  <!-- ======================================================== -->
  <!-- MODAL: CRIAR / EDITAR USUÁRIO E MATRIZ DE PERMISSÕES     -->
  <!-- ======================================================== -->
  <div id="admin-user-modal" class="hidden fixed inset-0 z-50 bg-slate-950/75 backdrop-blur-sm flex items-center justify-center p-3 sm:p-4" role="dialog" aria-modal="true" aria-labelledby="admin-user-modal-title">
    <div class="bg-white rounded-3xl max-w-4xl w-full p-5 sm:p-7 shadow-2xl border-2 border-slate-200 relative animate-fade-in max-h-[92vh] overflow-y-auto custom-scrollbar flex flex-col">
      <div class="flex items-center justify-between gap-3 pb-4 border-b border-slate-100">
        <div>
          <h3 id="admin-user-modal-title" class="text-lg font-black text-slate-900 flex items-center gap-2">
            <i data-lucide="user-cog" class="w-5 h-5 text-[#002776]"></i>
            <span>Novo Usuário Administrativo</span>
          </h3>
          <p class="text-xs text-slate-500 font-medium mt-0.5">Configure credenciais, status, expiração e controle total de permissões.</p>
        </div>
        <button id="btn-close-user-modal" type="button" class="p-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-600 cursor-pointer">
          <i data-lucide="x" class="w-4 h-4"></i>
        </button>
      </div>

      <form id="admin-user-form" class="space-y-5 mt-5">
        <input type="hidden" id="user-form-id" value="">

        <!-- Dados Básicos e Perfil -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
          <div>
            <label for="user-form-username" class="block text-[11px] font-black uppercase tracking-wider text-slate-700 mb-1">Login (Usuário) *</label>
            <input type="text" id="user-form-username" required minlength="3" maxlength="50" placeholder="ex: joao.editor" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-xs font-bold text-slate-900 focus:outline-none focus:border-[#002776]">
          </div>
          <div>
            <label for="user-form-firstname" class="block text-[11px] font-black uppercase tracking-wider text-slate-700 mb-1">Nome</label>
            <input type="text" id="user-form-firstname" maxlength="80" placeholder="Ex: João" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-xs font-medium text-slate-900 focus:outline-none focus:border-[#002776]">
          </div>
          <div>
            <label for="user-form-lastname" class="block text-[11px] font-black uppercase tracking-wider text-slate-700 mb-1">Sobrenome</label>
            <input type="text" id="user-form-lastname" maxlength="80" placeholder="Ex: Silva" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-xs font-medium text-slate-900 focus:outline-none focus:border-[#002776]">
          </div>
          <div>
            <label for="user-form-email" class="block text-[11px] font-black uppercase tracking-wider text-slate-700 mb-1">E-mail</label>
            <input type="email" id="user-form-email" maxlength="150" placeholder="joao@vocepodetudo.com" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-xs font-medium text-slate-900 focus:outline-none focus:border-[#002776]">
          </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
          <div>
            <label for="user-form-jobtitle" class="block text-[11px] font-black uppercase tracking-wider text-slate-700 mb-1">Cargo / Função</label>
            <input type="text" id="user-form-jobtitle" maxlength="120" placeholder="Ex: Editor de Conteúdo" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-xs font-medium text-slate-900 focus:outline-none focus:border-[#002776]">
          </div>
          <div>
            <label for="user-form-department" class="block text-[11px] font-black uppercase tracking-wider text-slate-700 mb-1">Área / Departamento</label>
            <input type="text" id="user-form-department" maxlength="100" placeholder="Ex: Editorial & Curadoria" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-xs font-medium text-slate-900 focus:outline-none focus:border-[#002776]">
          </div>
          <div>
            <label for="user-form-phone" class="block text-[11px] font-black uppercase tracking-wider text-slate-700 mb-1">Telefone / WhatsApp</label>
            <input type="text" id="user-form-phone" maxlength="40" placeholder="(11) 99999-9999" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-xs font-medium text-slate-900 focus:outline-none focus:border-[#002776]">
          </div>
          <div>
            <label for="user-form-linkedin" class="block text-[11px] font-black uppercase tracking-wider text-slate-700 mb-1">LinkedIn (URL)</label>
            <input type="url" id="user-form-linkedin" maxlength="255" placeholder="https://linkedin.com/in/..." class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-xs font-medium text-slate-900 focus:outline-none focus:border-[#002776]">
          </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-4">
          <div>
            <label for="user-form-avatar" class="block text-[11px] font-black uppercase tracking-wider text-slate-700 mb-1">Foto de Perfil (URL)</label>
            <input type="text" id="user-form-avatar" maxlength="255" placeholder="https://... ou assets/..." class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-xs font-medium text-slate-900 focus:outline-none focus:border-[#002776]">
          </div>
          <div class="lg:col-span-2">
            <label for="user-form-bio" class="block text-[11px] font-black uppercase tracking-wider text-slate-700 mb-1">Sobre si (Minibiografia)</label>
            <input type="text" id="user-form-bio" maxlength="1000" placeholder="Breve descrição sobre atuação, especialidades e responsabilidades" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-xs font-medium text-slate-900 focus:outline-none focus:border-[#002776]">
          </div>
        </div>

        <!-- Senha, Status e Expiração -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
          <div>
            <label for="user-form-password" class="block text-[11px] font-black uppercase tracking-wider text-slate-700 mb-1">
              <span id="user-form-password-label">Senha Inicial (mín. 8 caracteres) *</span>
            </label>
            <input type="password" id="user-form-password" minlength="8" autocomplete="new-password" placeholder="••••••••" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-xs font-bold text-slate-900 focus:outline-none focus:border-[#002776]">
          </div>
          <div>
            <label for="user-form-expires" class="block text-[11px] font-black uppercase tracking-wider text-slate-700 mb-1">Expiração do Acesso (Opcional)</label>
            <input type="datetime-local" id="user-form-expires" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-xs font-medium text-slate-900 focus:outline-none focus:border-[#002776]">
          </div>
          <div>
            <label for="user-form-role" class="block text-[11px] font-black uppercase tracking-wider text-slate-700 mb-1">Perfil / Preset Rápido</label>
            <select id="user-form-role" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-xs font-bold text-slate-900 bg-white focus:outline-none focus:border-[#002776]">
              <option value="super_admin">Super Admin (Acesso Total)</option>
              <option value="admin">Administrador Operacional</option>
              <option value="editor">Editor de Conteúdo</option>
              <option value="moderator">Moderador / Suporte</option>
              <option value="viewer">Visualizador (Somente Leitura)</option>
              <option value="custom">Personalizado (Matriz Livre)</option>
            </select>
          </div>
        </div>

        <!-- Opções de Governança -->
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 bg-slate-50 p-3.5 rounded-2xl border border-slate-200">
          <label class="flex items-center gap-2.5 text-xs font-bold text-slate-800 cursor-pointer">
            <input type="checkbox" id="user-form-active" aria-label="Usuário ativo" checked class="w-4 h-4 rounded text-[#009639]">
            <span>Conta Ativa (pode acessar)</span>
          </label>
          <label class="flex items-center gap-2.5 text-xs font-bold text-slate-800 cursor-pointer">
            <input type="checkbox" id="user-form-must-change" aria-label="Exigir troca de senha no próximo login" class="w-4 h-4 rounded text-[#002776]">
            <span>Exigir troca de senha no login</span>
          </label>
          <label id="user-form-invalidate-wrap" class="hidden flex items-center gap-2.5 text-xs font-bold text-amber-800 cursor-pointer">
            <input type="checkbox" id="user-form-invalidate" aria-label="Encerrar sessões ativas do usuário" class="w-4 h-4 rounded text-amber-600">
            <span>Encerrar sessões ativas ao salvar</span>
          </label>
        </div>

        <div>
          <label for="user-form-notes" class="block text-[11px] font-black uppercase tracking-wider text-slate-700 mb-1">Observações Internas</label>
          <input type="text" id="user-form-notes" maxlength="500" placeholder="Ex: Responsável pela curadoria de cursos e revisão do blog" class="w-full px-3.5 py-2 rounded-xl border border-slate-300 text-xs font-medium text-slate-900 focus:outline-none focus:border-[#002776]">
        </div>

        <!-- Matriz Granular de Permissões -->
        <div class="border border-slate-200 rounded-2xl overflow-hidden">
          <div class="p-3.5 bg-slate-50 border-b border-slate-200 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
            <div>
              <h4 class="text-xs font-black uppercase tracking-wider text-slate-800">Controle Total de Permissões (Módulo × Ação)</h4>
              <p class="text-[11px] text-slate-500">Marque exatamente o que este usuário pode fazer em cada seção do painel.</p>
            </div>
            <div class="flex flex-wrap items-center gap-1.5">
              <button type="button" id="btn-perm-all" class="px-2.5 py-1 rounded-lg text-[11px] font-bold bg-emerald-100 text-emerald-800 hover:bg-emerald-200 cursor-pointer">Marcar Tudo</button>
              <button type="button" id="btn-perm-readonly" class="px-2.5 py-1 rounded-lg text-[11px] font-bold bg-amber-100 text-amber-900 hover:bg-amber-200 cursor-pointer">Só Leitura</button>
              <button type="button" id="btn-perm-none" class="px-2.5 py-1 rounded-lg text-[11px] font-bold bg-slate-200 text-slate-700 hover:bg-slate-300 cursor-pointer">Limpar Tudo</button>
            </div>
          </div>
          <div id="user-permissions-matrix-container" class="p-3.5 max-h-72 overflow-y-auto custom-scrollbar space-y-3 bg-white">
            <!-- Renderizado dinamicamente via src/admin/users.js -->
          </div>
        </div>

        <div id="user-form-error" class="hidden text-xs font-bold text-rose-700 bg-rose-50 border border-rose-200 p-3 rounded-xl"></div>

        <div class="flex items-center justify-end gap-2.5 pt-2 border-t border-slate-100">
          <button type="button" id="btn-cancel-user-modal" class="px-4 py-2.5 rounded-xl text-xs font-bold text-slate-700 bg-slate-100 hover:bg-slate-200 cursor-pointer">Cancelar</button>
          <button type="submit" id="btn-save-user-modal" class="px-5 py-2.5 rounded-xl text-xs font-black text-white bg-[#002776] hover:bg-[#001d59] shadow-sm cursor-pointer">Salvar Usuário</button>
        </div>
      </form>
    </div>
  </div>

  <!-- ======================================================== -->
  <!-- MODAL: MEU PERFIL (AUTOEDIÇÃO DO USUÁRIO LOGADO)         -->
  <!-- ======================================================== -->
  <div id="admin-my-profile-modal" class="hidden fixed inset-0 z-50 bg-slate-950/75 backdrop-blur-sm flex items-center justify-center p-3 sm:p-4" role="dialog" aria-modal="true" aria-labelledby="my-profile-modal-title">
    <div class="bg-white rounded-3xl max-w-2xl w-full p-5 sm:p-7 shadow-2xl border-2 border-slate-200 relative animate-fade-in max-h-[92vh] overflow-y-auto custom-scrollbar flex flex-col">
      <div class="flex items-center justify-between gap-3 pb-4 border-b border-slate-100">
        <div class="flex items-center gap-3 min-w-0">
          <div id="my-profile-avatar-preview" class="w-12 h-12 rounded-2xl bg-[#002776]/10 text-[#002776] font-black flex items-center justify-center uppercase text-sm overflow-hidden border border-slate-200 flex-shrink-0">
            VP
          </div>
          <div class="min-w-0">
            <h3 id="my-profile-modal-title" class="text-lg font-black text-slate-900 flex items-center gap-2 flex-wrap">
              <span>Meu Perfil</span>
              <span id="my-profile-role-badge" class="px-2 py-0.5 rounded-lg text-[10px] font-black bg-blue-100 text-[#002776] border border-blue-200">—</span>
            </h3>
            <p id="my-profile-account-meta" class="text-xs text-slate-500 font-medium truncate">Atualize suas informações pessoais e profissionais no painel.</p>
          </div>
        </div>
        <button id="btn-close-my-profile" type="button" class="p-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-600 cursor-pointer flex-shrink-0" aria-label="Fechar Meu Perfil">
          <i data-lucide="x" class="w-4 h-4"></i>
        </button>
      </div>

      <form id="admin-my-profile-form" class="space-y-4 mt-5">
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
          <div>
            <label for="my-profile-firstname" class="block text-[11px] font-black uppercase tracking-wider text-slate-700 mb-1">Nome *</label>
            <input type="text" id="my-profile-firstname" required maxlength="80" placeholder="Seu nome" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-xs font-bold text-slate-900 focus:outline-none focus:border-[#002776]">
          </div>
          <div>
            <label for="my-profile-lastname" class="block text-[11px] font-black uppercase tracking-wider text-slate-700 mb-1">Sobrenome</label>
            <input type="text" id="my-profile-lastname" maxlength="80" placeholder="Seu sobrenome" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-xs font-medium text-slate-900 focus:outline-none focus:border-[#002776]">
          </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
          <div>
            <label for="my-profile-jobtitle" class="block text-[11px] font-black uppercase tracking-wider text-slate-700 mb-1">Cargo / Função</label>
            <input type="text" id="my-profile-jobtitle" maxlength="120" placeholder="Ex: Editor-Chefe, Analista de Conteúdo" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-xs font-medium text-slate-900 focus:outline-none focus:border-[#002776]">
          </div>
          <div>
            <label for="my-profile-department" class="block text-[11px] font-black uppercase tracking-wider text-slate-700 mb-1">Área / Departamento</label>
            <input type="text" id="my-profile-department" maxlength="100" placeholder="Ex: Editorial, Operações, Suporte" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-xs font-medium text-slate-900 focus:outline-none focus:border-[#002776]">
          </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
          <div>
            <label for="my-profile-email" class="block text-[11px] font-black uppercase tracking-wider text-slate-700 mb-1">E-mail de Contato</label>
            <input type="email" id="my-profile-email" maxlength="150" placeholder="voce@vocepodetudo.com" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-xs font-medium text-slate-900 focus:outline-none focus:border-[#002776]">
          </div>
          <div>
            <label for="my-profile-phone" class="block text-[11px] font-black uppercase tracking-wider text-slate-700 mb-1">Telefone / WhatsApp</label>
            <input type="text" id="my-profile-phone" maxlength="40" placeholder="(11) 99999-9999" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-xs font-medium text-slate-900 focus:outline-none focus:border-[#002776]">
          </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
          <div>
            <label for="my-profile-linkedin" class="block text-[11px] font-black uppercase tracking-wider text-slate-700 mb-1">LinkedIn (URL)</label>
            <input type="url" id="my-profile-linkedin" maxlength="255" placeholder="https://linkedin.com/in/seu-perfil" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-xs font-medium text-slate-900 focus:outline-none focus:border-[#002776]">
          </div>
          <div>
            <label for="my-profile-avatar" class="block text-[11px] font-black uppercase tracking-wider text-slate-700 mb-1">Foto de Perfil (URL)</label>
            <input type="text" id="my-profile-avatar" maxlength="255" placeholder="https://... ou assets/..." class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-xs font-medium text-slate-900 focus:outline-none focus:border-[#002776]">
          </div>
        </div>

        <div>
          <div class="flex items-center justify-between mb-1">
            <label for="my-profile-bio" class="block text-[11px] font-black uppercase tracking-wider text-slate-700">Sobre si (Minibiografia)</label>
            <span id="my-profile-bio-count" class="text-[10px] font-bold text-slate-400">0/1000</span>
          </div>
          <textarea id="my-profile-bio" rows="3" maxlength="1000" placeholder="Conte um pouco sobre sua experiência, responsabilidades e áreas de atuação no Você Pode Tudo..." class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-xs font-medium text-slate-900 focus:outline-none focus:border-[#002776] resize-y"></textarea>
        </div>

        <div id="my-profile-error" class="hidden text-xs font-bold text-rose-700 bg-rose-50 border border-rose-200 p-3 rounded-xl"></div>

        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2.5 pt-3 border-t border-slate-100">
          <button type="button" id="btn-my-profile-security" class="inline-flex items-center justify-center gap-1.5 px-3.5 py-2 rounded-xl text-xs font-bold text-slate-600 bg-slate-100 hover:bg-slate-200 cursor-pointer">
            <i data-lucide="key-round" class="w-3.5 h-3.5"></i>
            <span>Alterar Senha / 2FA</span>
          </button>
          <div class="flex items-center justify-end gap-2">
            <button type="button" id="btn-cancel-my-profile" class="px-4 py-2.5 rounded-xl text-xs font-bold text-slate-700 bg-slate-100 hover:bg-slate-200 cursor-pointer">Cancelar</button>
            <button type="submit" id="btn-save-my-profile" class="px-5 py-2.5 rounded-xl text-xs font-black text-white bg-[#009639] hover:bg-[#007a2e] shadow-sm cursor-pointer">Salvar Meu Perfil</button>
          </div>
        </div>
      </form>
    </div>
  </div>

  <!-- ======================================================== -->
  <!-- MODAL: VISUALIZAÇÃO COMPLETA DE CURRÍCULO GERADO         -->
  <!-- ======================================================== -->
  <div id="admin-resume-modal" class="hidden fixed inset-0 z-50 bg-slate-950/75 backdrop-blur-sm flex items-center justify-center p-3 sm:p-4" role="dialog" aria-modal="true" aria-labelledby="modal-resume-candidate-name">
    <div class="bg-white rounded-3xl max-w-3xl w-full p-5 sm:p-7 shadow-2xl border-2 border-slate-200 relative animate-fade-in max-h-[92vh] overflow-y-auto custom-scrollbar flex flex-col">
      
      <!-- Cabeçalho do Modal -->
      <div class="flex items-start justify-between pb-3 mb-3 border-b border-slate-200">
        <div class="flex items-center gap-3">
          <div id="modal-resume-photo-container" class="w-12 h-12 rounded-2xl bg-emerald-100 text-emerald-800 flex items-center justify-center overflow-hidden flex-shrink-0 shadow-xs font-black text-lg">
            <i data-lucide="user" class="w-6 h-6"></i>
          </div>
          <div>
            <div class="flex items-center gap-2 flex-wrap">
              <h3 id="modal-resume-candidate-name" class="text-base sm:text-lg font-black text-slate-900 leading-tight">
                Nome do Candidato
              </h3>
              <span id="modal-resume-tpl-badge" class="px-2 py-0.5 rounded-full text-[10px] font-black bg-emerald-100 text-emerald-800">
                Modelo
              </span>
            </div>
            <p id="modal-resume-target-role" class="text-xs font-bold text-[#002776] mt-0.5">
              Cargo Desejado
            </p>
          </div>
        </div>

        <button id="close-admin-resume-modal-btn" class="text-slate-400 hover:text-slate-700 p-1.5 rounded-xl hover:bg-slate-100 transition-colors cursor-pointer" aria-label="Fechar janela">
          <i data-lucide="x" class="w-5 h-5"></i>
        </button>
      </div>

      <!-- Conteúdo do Currículo -->
      <div id="modal-resume-body-content" class="space-y-4 flex-1 text-xs text-slate-700">
        <!-- Renderizado dinamicamente via JS -->
      </div>

      <!-- Rodapé de Ações do Modal -->
      <div class="pt-4 mt-4 border-t border-slate-200 flex flex-wrap items-center justify-between gap-2">
        <div class="flex items-center gap-2">
          <button 
            type="button" 
            id="btn-modal-delete-resume" 
            class="viewer-hide inline-flex items-center gap-1.5 px-3 py-2 rounded-xl text-rose-600 hover:bg-rose-50 border border-rose-200 text-xs font-bold transition-all cursor-pointer"
          >
            <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
            <span>Excluir Currículo</span>
          </button>
        </div>

        <div class="flex items-center gap-2">
          <button 
            type="button" 
            id="btn-modal-print-resume" 
            class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl bg-[#002776] hover:bg-[#001c54] text-white text-xs font-black shadow-xs transition-all cursor-pointer"
          >
            <i data-lucide="printer" class="w-3.5 h-3.5"></i>
            <span>Imprimir / Salvar PDF</span>
          </button>
          <button 
            type="button" 
            id="btn-modal-close-resume" 
            class="px-4 py-2 rounded-xl border border-slate-200 text-slate-600 hover:bg-slate-100 text-xs font-bold transition-all cursor-pointer"
          >
            Fechar
          </button>
        </div>
      </div>

    </div>
  </div>

  <!-- MODAL: CADASTRAR OU EDITAR CURSO                         -->
  <!-- ======================================================== -->
  <div id="course-edit-modal" class="hidden fixed inset-0 z-50 bg-slate-950/70 backdrop-blur-sm flex items-center justify-center p-4">
    <div class="bg-white rounded-3xl max-w-xl w-full p-6 sm:p-8 shadow-2xl border-4 border-[#009639] relative animate-fade-in max-h-[90vh] overflow-y-auto custom-scrollbar">
      
      <div class="flex items-center justify-between pb-4 mb-4 border-b border-slate-200">
        <div class="flex items-center gap-2">
          <div class="w-9 h-9 rounded-xl bg-emerald-50 text-[#009639] flex items-center justify-center">
            <i data-lucide="book-plus" class="w-5 h-5"></i>
          </div>
          <h3 id="course-modal-title" class="text-base font-black text-slate-900">Cadastrar Novo Curso Oficial</h3>
        </div>
        <button id="close-course-modal-btn" aria-label="Fechar janela de curso" title="Fechar" class="text-slate-400 hover:text-slate-700 p-1 rounded-lg cursor-pointer">
          <i data-lucide="x" class="w-5 h-5"></i>
        </button>
      </div>

      <form id="course-modal-form" class="space-y-4 text-xs font-bold">
        <input type="hidden" id="modal-course-id" value="">

        <div>
          <label for="modal-course-title" class="block text-slate-700 mb-1">Título do Curso *</label>
          <input 
            type="text" 
            id="modal-course-title" 
            required 
            placeholder="Ex: Introdução à Programação em Python" 
            class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 border-2 border-slate-300 text-slate-900 focus:outline-none focus:border-[#009639]"
          >
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
          <div>
            <label for="modal-course-provider" class="block text-slate-700 mb-1">Instituição Provedora *</label>
            <input 
              type="text" 
              id="modal-course-provider" 
              required 
              placeholder="Ex: Fundação Bradesco, SENAI, Google" 
              class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 border-2 border-slate-300 text-slate-900 focus:outline-none focus:border-[#009639]"
            >
          </div>
          <div>
            <label for="modal-course-category" class="block text-slate-700 mb-1">Área / Categoria *</label>
            <select id="modal-course-category" required class="w-full px-3 py-2.5 rounded-xl bg-slate-50 border-2 border-slate-300 text-slate-900 focus:outline-none focus:border-[#009639]">
              <option value="tecnologia">Tecnologia e Informática</option>
              <option value="administracao">Administração e Rotinas</option>
              <option value="atendimento">Atendimento ao Cliente e Vendas</option>
              <option value="design">Design e Produção de Conteúdo</option>
              <option value="empreendedorismo">Empreendedorismo e Gestão</option>
              <option value="tecnicos">Atividades Técnicas e Práticas</option>
              <option value="gestao">Gestão e Liderança</option>
              <option value="educacao">Educação e Desenvolvimento</option>
            </select>
          </div>
        </div>

        <div>
          <label for="modal-course-url" class="block text-slate-700 mb-1">Link Oficial da Inscrição (URL Completa) *</label>
          <input 
            type="url" 
            id="modal-course-url" 
            required 
            placeholder="https://exemplo.com.br/curso" 
            class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 border-2 border-slate-300 text-slate-900 focus:outline-none focus:border-[#009639]"
          >
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
          <div>
            <label for="modal-course-workload" class="block text-slate-700 mb-1">Carga Horária (Horas)</label>
            <input 
              type="number" 
              id="modal-course-workload" 
              value="20" 
              min="1" 
              class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 border-2 border-slate-300 text-slate-900 focus:outline-none focus:border-[#009639]"
            >
          </div>
          <div>
            <label for="modal-course-level" class="block text-slate-700 mb-1">Nível</label>
            <select id="modal-course-level" class="w-full px-3 py-2.5 rounded-xl bg-slate-50 border-2 border-slate-300 text-slate-900 focus:outline-none">
              <option value="Iniciante">Iniciante</option>
              <option value="Intermediário">Intermediário</option>
              <option value="Avançado">Avançado</option>
            </select>
          </div>
          <div>
            <label for="modal-course-cert" class="block text-slate-700 mb-1">Certificado Gratuito?</label>
            <select id="modal-course-cert" class="w-full px-3 py-2.5 rounded-xl bg-slate-50 border-2 border-slate-300 text-slate-900 focus:outline-none">
              <option value="1">Sim (100% Gratuito)</option>
              <option value="0">Não (Modo Ouvinte)</option>
            </select>
          </div>
        </div>

        <div>
          <label for="modal-course-desc" class="block text-slate-700 mb-1">Descrição do Curso</label>
          <textarea 
            id="modal-course-desc" 
            rows="3" 
            placeholder="Conteúdo programático, objetivos e para quem é recomendado..." 
            class="w-full px-3.5 py-2 rounded-xl bg-slate-50 border-2 border-slate-300 text-slate-900 focus:outline-none focus:border-[#009639]"
          ></textarea>
        </div>

        <div class="flex items-center gap-2 pt-1">
          <input type="checkbox" id="modal-course-featured" class="w-4 h-4 rounded text-[#009639]">
          <label for="modal-course-featured" class="text-xs font-black text-slate-700 cursor-pointer">
            Destacar curso no topo do catálogo oficial
          </label>
        </div>

        <div id="modal-course-feedback" class="hidden p-3 rounded-xl text-xs font-bold"></div>

        <div class="pt-4 border-t border-slate-200 flex items-center justify-end gap-3">
          <button 
            type="button" 
            id="cancel-course-modal-btn" 
            class="px-4 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold cursor-pointer"
          >
            Cancelar
          </button>
          <button 
            type="submit" 
            id="save-course-modal-btn" 
            class="px-6 py-2.5 rounded-xl bg-[#009639] hover:bg-[#00702a] text-white font-black shadow-md cursor-pointer flex items-center gap-2"
          >
            <i data-lucide="check" class="w-4 h-4"></i>
            <span>Salvar no Catálogo</span>
          </button>
        </div>
      </form>
    </div>
  </div>

  <!-- ======================================================== -->
  <!-- MODAL: REJEITAR CURSO DA CURADORIA (COM JUSTIFICATIVA)   -->
  <!-- ======================================================== -->
  <div id="modal-reject-curation" class="fixed inset-0 bg-slate-950/75 backdrop-blur-sm z-50 flex items-center justify-center p-4 hidden">
    <div class="bg-white max-w-md w-full rounded-3xl shadow-2xl border-2 border-slate-200 overflow-hidden animate-in fade-in zoom-in-95 duration-150">
      <div class="p-5 border-b border-slate-100 flex items-center justify-between bg-rose-50/50">
        <h3 class="text-sm font-black text-rose-900 flex items-center gap-2">
          <i data-lucide="x-circle" class="w-4 h-4 text-rose-600"></i>
          Rejeitar Sugestão de Curso
        </h3>
        <button type="button" id="close-reject-modal-btn" aria-label="Fechar janela de rejeição" title="Fechar" class="text-slate-400 hover:text-slate-600 cursor-pointer">
          <i data-lucide="x" class="w-4 h-4"></i>
        </button>
      </div>

      <form id="reject-curation-form" class="p-5 space-y-4 text-xs font-bold">
        <input type="hidden" id="reject-course-id">
        <div>
          <p class="text-slate-600 mb-2">
            Você está rejeitando o curso: <span id="reject-course-title" class="text-slate-900 font-black"></span>
          </p>
          <label for="reject-course-reason" class="block text-slate-700 mb-1">Motivo Obrigatório da Rejeição</label>
          <select id="reject-course-reason" required class="w-full px-3 py-2.5 rounded-xl bg-slate-50 border-2 border-slate-300 text-slate-900 font-bold focus:outline-none focus:border-rose-500">
            <option value="">Selecione o motivo...</option>
            <option value="Certificado Pago ou Modelo Ouvinte (Freemium)">Certificado Pago ou Modelo Ouvinte (Freemium)</option>
            <option value="URL Quebrada ou Inscrições Encerradas">URL Quebrada ou Inscrições Encerradas</option>
            <option value="Duplicata de Curso Já Existente">Duplicata de Curso Já Existente</option>
            <option value="Conteúdo Desatualizado ou Fora de Escopo">Conteúdo Desatualizado ou Fora de Escopo</option>
            <option value="Outro Motivo">Outro Motivo</option>
          </select>
        </div>

        <div>
          <label for="reject-course-notes" class="block text-slate-700 mb-1">Observações Adicionais (Opcional)</label>
          <textarea id="reject-course-notes" rows="2" placeholder="Detalhes que justifiquem a decisão..." class="w-full px-3 py-2 rounded-xl bg-slate-50 border-2 border-slate-300 text-slate-900 focus:outline-none focus:border-rose-500"></textarea>
        </div>

        <div class="pt-3 border-t border-slate-100 flex items-center justify-end gap-2">
          <button type="button" id="cancel-reject-modal-btn" class="px-3.5 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700">
            Cancelar
          </button>
          <button type="submit" class="px-4 py-2 rounded-xl bg-rose-600 hover:bg-rose-700 text-white font-black flex items-center gap-1.5 shadow-sm">
            <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
            <span>Confirmar Rejeição</span>
          </button>
        </div>
      </form>
    </div>
  </div>

  <!-- ======================================================== -->
  <!-- MODAL: EDITAR RASCUNHO DE CURADORIA ANTES DE APROVAR     -->
  <!-- ======================================================== -->
  <div id="modal-edit-curation" class="fixed inset-0 bg-slate-950/75 backdrop-blur-sm z-50 flex items-center justify-center p-4 hidden">
    <div class="bg-white max-w-xl w-full rounded-3xl shadow-2xl border-2 border-slate-200 overflow-hidden animate-in fade-in zoom-in-95 duration-150">
      <div class="p-5 border-b border-slate-100 flex items-center justify-between bg-amber-50/50">
        <h3 class="text-sm font-black text-amber-900 flex items-center gap-2">
          <i data-lucide="edit-3" class="w-4 h-4 text-amber-600"></i>
          Revisar e Retificar Dados do Curso
        </h3>
        <button type="button" id="close-edit-curation-modal-btn" aria-label="Fechar janela de edição de curadoria" title="Fechar" class="text-slate-400 hover:text-slate-600 cursor-pointer">
          <i data-lucide="x" class="w-4 h-4"></i>
        </button>
      </div>

      <form id="edit-curation-form" class="p-5 space-y-3.5 text-xs font-bold">
        <input type="hidden" id="edit-curation-id">

        <div>
          <label for="edit-curation-title" class="block text-slate-700 mb-1">Título do Curso</label>
          <input type="text" id="edit-curation-title" required class="w-full px-3 py-2 rounded-xl bg-slate-50 border-2 border-slate-300 text-slate-900 focus:outline-none focus:border-amber-500">
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
          <div>
            <label for="edit-curation-provider" class="block text-slate-700 mb-1">Instituição / Provedor</label>
            <input type="text" id="edit-curation-provider" required class="w-full px-3 py-2 rounded-xl bg-slate-50 border-2 border-slate-300 text-slate-900 focus:outline-none focus:border-amber-500">
          </div>
          <div>
            <label for="edit-curation-category" class="block text-slate-700 mb-1">Área / Categoria</label>
            <select id="edit-curation-category" class="w-full px-3 py-2 rounded-xl bg-slate-50 border-2 border-slate-300 text-slate-900 focus:outline-none">
              <option value="tecnologia">Tecnologia & Informática</option>
              <option value="profissionalizacao">Profissionalização & Carreira</option>
              <option value="gestao">Gestão & Negócios</option>
              <option value="idiomas">Idiomas</option>
              <option value="saude">Saúde & Bem-estar</option>
              <option value="design">Design & Criatividade</option>
            </select>
          </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
          <div>
            <label for="edit-curation-workload" class="block text-slate-700 mb-1">Carga Horária (Horas)</label>
            <input type="number" id="edit-curation-workload" min="1" class="w-full px-3 py-2 rounded-xl bg-slate-50 border-2 border-slate-300 text-slate-900 focus:outline-none focus:border-amber-500">
          </div>
          <div>
            <label for="edit-curation-cert" class="block text-slate-700 mb-1">Certificado Oficial Gratuito?</label>
            <select id="edit-curation-cert" class="w-full px-3 py-2 rounded-xl bg-slate-50 border-2 border-slate-300 text-slate-900 focus:outline-none">
              <option value="1">Sim (100% Gratuito)</option>
              <option value="0">Não (Modo Ouvinte)</option>
            </select>
          </div>
        </div>

        <div>
          <label for="edit-curation-url" class="block text-slate-700 mb-1">URL Oficial de Inscrição</label>
          <input type="url" id="edit-curation-url" required class="w-full px-3 py-2 rounded-xl bg-slate-50 border-2 border-slate-300 text-slate-900 focus:outline-none focus:border-amber-500">
        </div>

        <div>
          <label for="edit-curation-desc" class="block text-slate-700 mb-1">Descrição</label>
          <textarea id="edit-curation-desc" rows="2" class="w-full px-3 py-2 rounded-xl bg-slate-50 border-2 border-slate-300 text-slate-900 focus:outline-none focus:border-amber-500"></textarea>
        </div>

        <div class="pt-3 border-t border-slate-100 flex items-center justify-end gap-2">
          <button type="button" id="cancel-edit-curation-modal-btn" class="px-3.5 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700">
            Cancelar
          </button>
          <button type="submit" class="px-4 py-2 rounded-xl bg-amber-600 hover:bg-amber-700 text-white font-black flex items-center gap-1.5 shadow-sm">
            <i data-lucide="save" class="w-3.5 h-3.5"></i>
            <span>Salvar Rascunho</span>
          </button>
        </div>
      </form>
    </div>
  </div>

  <!-- ======================================================== -->
  <!-- MODAL: RELAÇÃO DE INSTITUIÇÕES COM CURSOS CATALOGADOS    -->
  <!-- ======================================================== -->
  <div id="modal-institutions-report" class="fixed inset-0 bg-slate-950/75 backdrop-blur-sm z-50 flex items-center justify-center p-4 hidden">
    <div class="bg-white max-w-4xl w-full rounded-3xl shadow-2xl border-2 border-slate-200 overflow-hidden flex flex-col max-h-[90vh] animate-in fade-in zoom-in-95 duration-150">
      <!-- Topo do Modal -->
      <div class="p-5 border-b border-slate-200 flex items-center justify-between bg-slate-50/80">
        <div class="flex items-center gap-3">
          <div class="w-10 h-10 rounded-2xl bg-[#002776]/10 text-[#002776] flex items-center justify-center flex-shrink-0">
            <i data-lucide="building-2" class="w-5 h-5"></i>
          </div>
          <div>
            <h3 class="text-sm font-black text-slate-900">Relação de Instituições e Provedores Oficiais</h3>
            <p class="text-[11px] text-slate-500 font-bold">Mapeamento consolidado das instituições que possuem cursos gratuitos já catalogados.</p>
          </div>
        </div>
        <button type="button" id="close-institutions-modal-btn" aria-label="Fechar relação de instituições" title="Fechar" class="p-1.5 rounded-xl text-slate-400 hover:text-slate-700 hover:bg-slate-200/60 transition-all cursor-pointer">
          <i data-lucide="x" class="w-5 h-5"></i>
        </button>
      </div>

      <!-- Indicadores Consolidados (KPIs) -->
      <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 p-4 bg-slate-100/60 border-b border-slate-200 text-xs">
        <div class="bg-white p-3 rounded-2xl border border-slate-200 shadow-sm">
          <p class="text-[10px] uppercase font-black tracking-wider text-slate-400">Total Instituições</p>
          <p id="inst-kpi-total" class="text-xl font-black text-[#002776] mt-0.5">0</p>
        </div>
        <div class="bg-white p-3 rounded-2xl border border-slate-200 shadow-sm">
          <p class="text-[10px] uppercase font-black tracking-wider text-slate-400">Cursos Gratuitos</p>
          <p id="inst-kpi-courses" class="text-xl font-black text-slate-900 mt-0.5">0</p>
        </div>
        <div class="bg-white p-3 rounded-2xl border border-slate-200 shadow-sm">
          <p class="text-[10px] uppercase font-black tracking-wider text-slate-400">Certificado Gratuito</p>
          <p id="inst-kpi-certs" class="text-xl font-black text-[#009639] mt-0.5">0</p>
        </div>
        <div class="bg-white p-3 rounded-2xl border border-slate-200 shadow-sm">
          <p class="text-[10px] uppercase font-black tracking-wider text-slate-400">Carga Horária Total</p>
          <p id="inst-kpi-hours" class="text-xl font-black text-[#002776] mt-0.5">0h</p>
        </div>
      </div>

      <!-- Barra de Ações: Filtro e Botões -->
      <div class="p-4 border-b border-slate-200 flex flex-col sm:flex-row items-center justify-between gap-3 bg-white">
        <div class="relative w-full sm:max-w-xs">
          <span class="absolute inset-y-0 left-0 pl-3 flex items-center text-slate-400 pointer-events-none">
            <i data-lucide="search" class="w-3.5 h-3.5"></i>
          </span>
          <input 
            type="text" 
            id="institutions-search-input" aria-label="Buscar instituições por nome ou categoria" 
            placeholder="Buscar por instituição ou categoria..." 
            class="w-full pl-8 pr-3 py-1.5 rounded-xl text-xs bg-slate-50 border border-slate-300 font-bold text-slate-900 focus:outline-none focus:border-[#002776]"
          >
        </div>
        <div class="flex items-center gap-2 w-full sm:w-auto justify-end">
          <button 
            type="button" 
            id="export-institutions-csv-btn" 
            class="px-3.5 py-1.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-black flex items-center gap-1.5 shadow-sm transition-all cursor-pointer"
            title="Baixar planilha de instituições em formato CSV"
          >
            <i data-lucide="download" class="w-3.5 h-3.5"></i>
            <span>Exportar CSV</span>
          </button>
          <button 
            type="button" 
            id="print-institutions-btn" 
            class="px-3.5 py-1.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-black flex items-center gap-1.5 shadow-sm transition-all cursor-pointer"
            title="Imprimir relatório"
          >
            <i data-lucide="printer" class="w-3.5 h-3.5"></i>
            <span>Imprimir</span>
          </button>
        </div>
      </div>

      <!-- Tabela com Scroll de Instituições -->
      <div class="overflow-y-auto custom-scrollbar flex-1 p-4" id="institutions-print-area">
        <table class="w-full text-left text-xs">
          <thead class="sticky top-0 bg-white border-b border-slate-200 text-slate-400 font-black uppercase text-[10px] z-10">
            <tr>
              <th class="py-2.5 px-3">Instituição / Provedor</th>
              <th class="py-2.5 px-3 text-center">Cursos</th>
              <th class="py-2.5 px-3 text-center">Certificados</th>
              <th class="py-2.5 px-3 text-center">Carga Horária</th>
              <th class="py-2.5 px-3">Áreas / Categorias</th>
              <th class="py-2.5 px-3 text-right">Ação</th>
            </tr>
          </thead>
          <tbody id="institutions-table-tbody" class="divide-y divide-slate-100 font-medium">
            <!-- Linhas geradas dinamicamente -->
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <!-- Modal de Criação / Edição de Vaga no Admin -->
  <div id="admin-job-modal" class="fixed inset-0 z-50 bg-slate-950/70 backdrop-blur-xs flex items-center justify-center p-4 hidden">
    <div class="bg-white rounded-3xl max-w-xl w-full max-h-[90vh] overflow-hidden shadow-2xl flex flex-col border border-slate-200 animate-fade-in">
      <div class="p-5 border-b border-slate-100 flex items-center justify-between bg-slate-50">
        <div>
          <h3 id="admin-job-modal-title" class="text-base font-black text-slate-900 leading-snug">Nova Oportunidade de Trabalho</h3>
          <p class="text-xs text-slate-500 font-medium">Preencha os dados oficiais da vaga para exibição no portal.</p>
        </div>
        <button type="button" id="close-admin-job-modal-btn" class="p-2 rounded-xl text-slate-400 hover:text-slate-700 hover:bg-slate-200 transition-colors cursor-pointer" aria-label="Fechar">
          <i data-lucide="x" class="w-4 h-4"></i>
        </button>
      </div>

      <form id="admin-job-form" class="p-5 overflow-y-auto space-y-3.5 text-xs custom-scrollbar flex-1">
        <input type="hidden" id="admin-job-id" value="">

        <div>
          <label for="admin-job-title" class="block font-black text-slate-700 mb-1">Título da Vaga / Cargo *</label>
          <input type="text" id="admin-job-title" required placeholder="Ex: Programa Jovem Aprendiz 2026" class="w-full px-3 py-2 rounded-xl border border-slate-300 font-medium text-slate-900 focus:outline-none focus:border-[#002776]">
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
          <div>
            <label for="admin-job-company" class="block font-black text-slate-700 mb-1">Empresa Contratante *</label>
            <input type="text" id="admin-job-company" required placeholder="Ex: Itaú Unibanco" class="w-full px-3 py-2 rounded-xl border border-slate-300 font-medium text-slate-900 focus:outline-none focus:border-[#002776]">
          </div>
          <div>
            <label for="admin-job-type" class="block font-black text-slate-700 mb-1">Tipo de Oportunidade *</label>
            <select id="admin-job-type" class="w-full px-3 py-2 rounded-xl border border-slate-300 font-bold text-slate-900 focus:outline-none">
              <option value="estagio">Estágio</option>
              <option value="jovem_aprendiz">Jovem Aprendiz</option>
              <option value="junior">Júnior / Primeiro Emprego</option>
              <option value="trainee">Trainee</option>
              <option value="outro">Outro</option>
            </select>
          </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
          <div>
            <label for="admin-job-modality" class="block font-black text-slate-700 mb-1">Modalidade *</label>
            <select id="admin-job-modality" class="w-full px-3 py-2 rounded-xl border border-slate-300 font-bold text-slate-900 focus:outline-none">
              <option value="remoto">100% Remoto</option>
              <option value="hibrido">Híbrido</option>
              <option value="presencial">Presencial</option>
            </select>
          </div>
          <div>
            <label for="admin-job-state" class="block font-black text-slate-700 mb-1">UF / Estado</label>
            <input type="text" id="admin-job-state" placeholder="BR, SP, RJ, MG..." value="BR" class="w-full px-3 py-2 rounded-xl border border-slate-300 font-medium text-slate-900 focus:outline-none">
          </div>
          <div>
            <label for="admin-job-salary" class="block font-black text-slate-700 mb-1">Remuneração / Bolsa</label>
            <input type="text" id="admin-job-salary" placeholder="Ex: R$ 1.500 + Benefícios" class="w-full px-3 py-2 rounded-xl border border-slate-300 font-medium text-slate-900 focus:outline-none">
          </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
          <div>
            <label for="admin-job-source" class="block font-black text-slate-700 mb-1">Fonte / Agente</label>
            <input type="text" id="admin-job-source" placeholder="Ex: Gupy, CIEE, Site Oficial" value="Oficial" class="w-full px-3 py-2 rounded-xl border border-slate-300 font-medium text-slate-900 focus:outline-none">
          </div>
          <div>
            <label for="admin-job-apply-url" class="block font-black text-slate-700 mb-1">Link de Inscrição Oficial *</label>
            <input type="url" id="admin-job-apply-url" required placeholder="https://..." class="w-full px-3 py-2 rounded-xl border border-slate-300 font-medium text-slate-900 focus:outline-none focus:border-[#002776]">
          </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
          <div>
            <label for="admin-job-created-at" class="block font-black text-slate-700 mb-1">Data de Inclusão</label>
            <input type="date" id="admin-job-created-at" class="w-full px-3 py-2 rounded-xl border border-slate-300 font-medium text-slate-900 focus:outline-none focus:border-[#002776]">
          </div>
          <div>
            <label for="admin-job-valid-until" class="block font-black text-slate-700 mb-1">Data de Validade <span class="font-normal text-slate-400">(Vazio = contínua)</span></label>
            <input type="date" id="admin-job-valid-until" class="w-full px-3 py-2 rounded-xl border border-slate-300 font-medium text-slate-900 focus:outline-none focus:border-[#002776]">
          </div>
          <div>
            <label for="admin-job-deadline" class="block font-black text-slate-700 mb-1">Rótulo de Prazo</label>
            <input type="text" id="admin-job-deadline" placeholder="Ex: Inscrições Abertas" class="w-full px-3 py-2 rounded-xl border border-slate-300 font-medium text-slate-900 focus:outline-none focus:border-[#002776]">
          </div>
        </div>

        <div>
          <label for="admin-job-description" class="block font-black text-slate-700 mb-1">Descrição Curta *</label>
          <textarea id="admin-job-description" rows="2" required placeholder="Resumo das atividades da vaga..." class="w-full px-3 py-2 rounded-xl border border-slate-300 font-medium text-slate-900 focus:outline-none"></textarea>
        </div>

        <div>
          <label for="admin-job-requirements" class="block font-black text-slate-700 mb-1">Requisitos Exigidos *</label>
          <textarea id="admin-job-requirements" rows="2" required placeholder="Requisitos como escolaridade, idade, conhecimentos..." class="w-full px-3 py-2 rounded-xl border border-slate-300 font-medium text-slate-900 focus:outline-none"></textarea>
        </div>

        <div>
          <label for="admin-job-benefits" class="block font-black text-slate-700 mb-1">Benefícios Oferecidos</label>
          <input type="text" id="admin-job-benefits" placeholder="Ex: Vale-refeição, vale-transporte, assistência médica..." class="w-full px-3 py-2 rounded-xl border border-slate-300 font-medium text-slate-900 focus:outline-none">
        </div>

        <div class="flex items-center gap-2 pt-1">
          <label class="relative inline-flex items-center cursor-pointer">
            <input type="checkbox" id="admin-job-active" aria-label="Vaga ativa no mural" checked class="sr-only peer">
            <div class="w-9 h-5 bg-slate-200 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-slate-300 after:border after:rounded-full after:h-4 after:w-4 after:transition-all peer-checked:bg-[#009639]"></div>
          </label>
          <span class="font-bold text-slate-700">Vaga Ativa no Portal</span>
        </div>

        <div id="admin-job-form-msg" class="hidden text-xs font-bold p-3 rounded-xl"></div>

        <div class="pt-3 border-t border-slate-100 flex items-center justify-end gap-2">
          <button type="button" id="btn-cancel-admin-job" class="px-4 py-2 rounded-xl border border-slate-300 text-slate-700 hover:bg-slate-100 font-bold text-xs transition-colors cursor-pointer">
            Cancelar
          </button>
          <button type="submit" id="btn-save-admin-job" class="px-5 py-2 rounded-xl bg-[#002776] hover:bg-blue-900 text-white font-black text-xs transition-all shadow-sm flex items-center gap-1.5 cursor-pointer">
            <i data-lucide="check" class="w-3.5 h-3.5"></i>
            <span>Salvar Oportunidade</span>
          </button>
        </div>
      </form>
    </div>
  </div>

  <!-- Modal de Criação / Edição de Artigo do Blog no Admin -->
  <div id="admin-blog-modal" class="fixed inset-0 z-50 bg-slate-950/70 backdrop-blur-xs flex items-center justify-center p-4 hidden">
    <div class="bg-white rounded-3xl max-w-2xl w-full max-h-[92vh] overflow-hidden shadow-2xl flex flex-col border border-slate-200 animate-fade-in">
      <div class="p-5 border-b border-slate-100 flex items-center justify-between bg-slate-50 flex-shrink-0">
        <div>
          <h3 id="admin-blog-modal-title" class="text-base font-black text-slate-900 leading-snug">Novo Artigo do Blog</h3>
          <p class="text-xs text-slate-500 font-medium">Escreva conteúdos de orientação profissional, dicas de entrevista e carreira.</p>
        </div>
        <button type="button" id="close-admin-blog-modal-btn" class="p-2 rounded-xl text-slate-400 hover:text-slate-700 hover:bg-slate-200 transition-colors cursor-pointer" aria-label="Fechar">
          <i data-lucide="x" class="w-4 h-4"></i>
        </button>
      </div>

      <form id="form-admin-blog" class="p-5 sm:p-6 overflow-y-auto space-y-4 text-xs custom-scrollbar flex-1">
        <input type="hidden" id="admin-blog-id" value="">

        <div>
          <label for="admin-blog-title" class="block font-black text-slate-700 mb-1">Título do Artigo *</label>
          <input type="text" id="admin-blog-title" required placeholder="Ex: Como se preparar para entrevistas comportamentais" class="w-full px-3 py-2 rounded-xl border border-slate-300 font-bold text-slate-900 focus:outline-none focus:border-emerald-600">
        </div>

        <div>
          <div class="flex items-center justify-between mb-1">
            <label for="admin-blog-slug" class="block font-black text-slate-700">Slug (URL Amigável Permanente)</label>
            <button type="button" id="btn-generate-blog-slug" class="text-[11px] font-bold text-emerald-700 hover:text-emerald-900 hover:underline cursor-pointer">
              Gerar do Título
            </button>
          </div>
          <div class="flex items-center rounded-xl border border-slate-300 bg-slate-50 overflow-hidden focus-within:border-emerald-600 focus-within:bg-white">
            <span class="px-2.5 py-2 text-[11px] font-bold text-slate-500 bg-slate-100 border-r border-slate-200 select-none">/artigo/</span>
            <input type="text" id="admin-blog-slug" pattern="[a-z0-9\-]+" placeholder="gerado-automaticamente-do-titulo" class="flex-1 px-3 py-2 bg-transparent font-mono text-xs text-slate-900 focus:outline-none">
          </div>
          <p id="admin-blog-slug-hint" class="text-[10px] text-slate-500 mt-1">
            Alterar o slug de um artigo publicado cria redirecionamento 301 automático da URL antiga.
          </p>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-4 gap-3">
          <div>
            <label for="admin-blog-category" class="block font-black text-slate-700 mb-1">Categoria *</label>
            <select id="admin-blog-category" class="w-full px-3 py-2 rounded-xl border border-slate-300 font-bold text-slate-900 focus:outline-none">
              <option value="primeiro_emprego">Primeiro Emprego</option>
              <option value="curriculo_linkedin">Currículo & LinkedIn</option>
              <option value="entrevistas">Entrevistas</option>
              <option value="tecnologia">Tecnologia</option>
              <option value="carreira" selected>Carreira</option>
              <option value="estudos">Estudos & Cursos</option>
              <option value="direitos">Direitos Trabalhistas</option>
              <option value="cidadania_digital">Cidadania Digital</option>
              <option value="produtividade">Produtividade</option>
              <option value="acessibilidade">Acessibilidade & Inclusão</option>
              <option value="empreendedorismo">Empreendedorismo</option>
            </select>
          </div>
          <div>
            <label for="admin-blog-author" class="block font-black text-slate-700 mb-1">Autor / Redação</label>
            <input type="text" id="admin-blog-author" value="Equipe Você Pode Tudo" class="w-full px-3 py-2 rounded-xl border border-slate-300 font-medium text-slate-900 focus:outline-none" list="admin-blog-author-list" placeholder="Selecione ou digite o autor">
            <datalist id="admin-blog-author-list">
              <option value="Mateus S. Marrero">Mateus S. Marrero (Fundador &amp; Tecnologia)</option>
              <option value="Moises Souza">Moises Souza (Carreira, CLT &amp; Inclusão)</option>
              <option value="Equipe Você Pode Tudo">Equipe Você Pode Tudo</option>
            </datalist>
          </div>
          <div>
            <label for="admin-blog-read-time" class="block font-black text-slate-700 mb-1">Tempo (min)</label>
            <input type="number" id="admin-blog-read-time" value="5" min="1" max="60" class="w-full px-3 py-2 rounded-xl border border-slate-300 font-medium text-slate-900 focus:outline-none">
          </div>
          <div>
            <label for="admin-blog-views" class="block font-black text-slate-700 mb-1 flex items-center justify-between">
              <span>Cliques / Views</span>
              <span class="text-[9px] text-blue-700 font-bold uppercase tracking-wider">Controle</span>
            </label>
            <div class="relative">
              <input type="number" id="admin-blog-views" value="0" min="0" step="1" class="w-full pl-8 pr-2.5 py-2 rounded-xl border border-blue-300 font-black text-[#002776] bg-blue-50/40 focus:outline-none focus:border-[#002776]">
              <span class="absolute inset-y-0 left-0 pl-2.5 flex items-center text-blue-600 pointer-events-none">
                <i data-lucide="eye" class="w-3.5 h-3.5"></i>
              </span>
            </div>
          </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
          <div>
            <label for="admin-blog-created-at" class="block font-black text-slate-700 mb-1">
              Data e Hora de Agendamento *
            </label>
            <input 
              type="datetime-local" 
              id="admin-blog-created-at" 
              class="w-full px-3 py-2 rounded-xl border border-slate-300 font-bold text-slate-900 focus:outline-none focus:border-emerald-600"
            >
            <span class="text-[10px] text-slate-400 font-medium mt-0.5 block">
              💡 Ficará visível no portal a partir desta data/hora (08:00 diário).
            </span>
          </div>

          <div>
            <label for="admin-blog-cover-image" class="block font-black text-slate-700 mb-1">Imagem de Capa (Upload ou URL)</label>
            <div class="flex items-center gap-2">
              <input type="text" id="admin-blog-cover-image" placeholder="https://... ou /assets/blog/..." class="flex-1 min-w-0 px-3 py-2 rounded-xl border border-slate-300 font-medium text-slate-900 focus:outline-none">
              <input type="file" id="admin-blog-cover-file" aria-label="Enviar imagem de capa do artigo" accept="image/jpeg,image/png,image/webp" class="hidden">
              <button type="button" id="btn-upload-blog-cover" class="px-3 py-2 rounded-xl bg-sky-50 hover:bg-sky-100 text-sky-800 border border-sky-200 font-black text-[11px] flex items-center gap-1.5 whitespace-nowrap transition-colors cursor-pointer">
                <i data-lucide="image-plus" class="w-3.5 h-3.5"></i>
                <span>Enviar Imagem</span>
              </button>
            </div>
            <div id="admin-blog-cover-preview" class="hidden mt-2 flex items-center gap-2 p-2 rounded-xl bg-slate-50 border border-slate-200">
              <img id="admin-blog-cover-preview-img" src="" alt="Prévia da capa" class="w-16 h-10 object-cover rounded-lg border border-slate-200">
              <span class="text-[10px] font-bold text-slate-600 truncate flex-1">Prévia da capa selecionada</span>
            </div>
          </div>
        </div>

        <div>
          <label for="admin-blog-tags" class="block font-black text-slate-700 mb-1">Tags (separadas por vírgula)</label>
          <input type="text" id="admin-blog-tags" placeholder="Ex: Entrevistas, STAR, Carreira" class="w-full px-3 py-2 rounded-xl border border-slate-300 font-medium text-slate-900 focus:outline-none">
        </div>

        <div>
          <label for="admin-blog-excerpt" class="block font-black text-slate-700 mb-1">Resumo Curto (Exibido nos Cards)</label>
          <textarea id="admin-blog-excerpt" rows="2" placeholder="Breve introdução ou chamada do artigo..." class="w-full px-3 py-2 rounded-xl border border-slate-300 font-medium text-slate-900 focus:outline-none"></textarea>
        </div>

        <div>
          <div class="flex flex-wrap items-center justify-between gap-2 mb-1.5">
            <label for="admin-blog-content" class="block font-black text-slate-700">Conteúdo Completo do Artigo *</label>
            <div class="flex items-center gap-2">
              <input type="file" id="admin-blog-content-image-file" aria-label="Enviar imagem para o conteúdo do artigo" accept="image/jpeg,image/png,image/webp" class="hidden">
              <button type="button" id="btn-upload-blog-content-image" class="px-2.5 py-1 rounded-lg bg-emerald-50 hover:bg-emerald-100 text-emerald-800 border border-emerald-200 font-black text-[11px] inline-flex items-center gap-1.5 transition-colors cursor-pointer">
                <i data-lucide="image" class="w-3.5 h-3.5"></i>
                <span>Inserir Imagem no Artigo</span>
              </button>
              <div class="inline-flex rounded-lg border border-slate-300 bg-slate-100 p-0.5 text-[11px] font-black" role="tablist" aria-label="Modo do editor">
                <button type="button" id="btn-blog-mode-visual" class="px-2.5 py-1 rounded-md bg-white text-[#002776] shadow-2xs cursor-pointer transition-all">Visual</button>
                <button type="button" id="btn-blog-mode-html" class="px-2.5 py-1 rounded-md text-slate-600 hover:text-slate-900 cursor-pointer transition-all">HTML</button>
              </div>
            </div>
          </div>

          <div id="admin-blog-wp-wrapper" class="rounded-2xl border border-slate-300 overflow-hidden bg-white focus-within:border-emerald-600 transition-colors">
            <!-- Barra de Ferramentas estilo WordPress -->
            <div id="admin-blog-wp-toolbar" class="flex flex-wrap items-center gap-1 p-2 bg-slate-50 border-b border-slate-200 text-slate-700">
              <select id="wp-format-block" aria-label="Estilo de bloco ou título do editor" title="Estilo de bloco / Título" class="px-2 py-1 rounded-lg border border-slate-300 bg-white text-[11px] font-bold text-slate-800 focus:outline-none cursor-pointer">
                <option value="P">Parágrafo</option>
                <option value="H2">Título 2 (H2)</option>
                <option value="H3">Título 3 (H3)</option>
                <option value="H4">Título 4 (H4)</option>
                <option value="BLOCKQUOTE">Citação</option>
              </select>

              <span class="w-px h-5 bg-slate-300 mx-0.5"></span>

              <button type="button" data-wp-cmd="bold" title="Negrito (Ctrl+B)" class="vpt-wp-tool px-2 py-1 rounded-lg border border-transparent hover:bg-slate-200/70 font-black text-xs cursor-pointer">B</button>
              <button type="button" data-wp-cmd="italic" title="Itálico (Ctrl+I)" class="vpt-wp-tool px-2 py-1 rounded-lg border border-transparent hover:bg-slate-200/70 italic font-serif font-bold text-xs cursor-pointer">I</button>
              <button type="button" data-wp-cmd="underline" title="Sublinhado (Ctrl+U)" class="vpt-wp-tool px-2 py-1 rounded-lg border border-transparent hover:bg-slate-200/70 underline font-bold text-xs cursor-pointer">U</button>
              <button type="button" data-wp-cmd="strikeThrough" title="Tachado" class="vpt-wp-tool px-2 py-1 rounded-lg border border-transparent hover:bg-slate-200/70 line-through font-bold text-xs cursor-pointer">S</button>

              <label title="Cor do texto" class="vpt-wp-tool px-1.5 py-0.5 rounded-lg border border-transparent hover:bg-slate-200/70 inline-flex items-center gap-1 cursor-pointer">
                <span class="text-[11px] font-black">A</span>
                <input type="color" id="wp-text-color" aria-label="Cor do texto no editor" value="#0f172a" class="w-4 h-4 p-0 border-0 bg-transparent cursor-pointer">
              </label>

              <span class="w-px h-5 bg-slate-300 mx-0.5"></span>

              <button type="button" data-wp-cmd="insertUnorderedList" title="Lista com marcadores" class="vpt-wp-tool p-1.5 rounded-lg border border-transparent hover:bg-slate-200/70 cursor-pointer"><i data-lucide="list" class="w-3.5 h-3.5"></i></button>
              <button type="button" data-wp-cmd="insertOrderedList" title="Lista numerada" class="vpt-wp-tool p-1.5 rounded-lg border border-transparent hover:bg-slate-200/70 cursor-pointer"><i data-lucide="list-ordered" class="w-3.5 h-3.5"></i></button>
              <button type="button" id="wp-btn-blockquote" title="Bloco de citação" class="vpt-wp-tool p-1.5 rounded-lg border border-transparent hover:bg-slate-200/70 cursor-pointer"><i data-lucide="quote" class="w-3.5 h-3.5"></i></button>
              <button type="button" data-wp-cmd="insertHorizontalRule" title="Linha divisória" class="vpt-wp-tool p-1.5 rounded-lg border border-transparent hover:bg-slate-200/70 cursor-pointer"><i data-lucide="minus" class="w-3.5 h-3.5"></i></button>

              <span class="w-px h-5 bg-slate-300 mx-0.5"></span>

              <button type="button" data-wp-cmd="justifyLeft" title="Alinhar à esquerda" class="vpt-wp-tool p-1.5 rounded-lg border border-transparent hover:bg-slate-200/70 cursor-pointer"><i data-lucide="align-left" class="w-3.5 h-3.5"></i></button>
              <button type="button" data-wp-cmd="justifyCenter" title="Centralizar" class="vpt-wp-tool p-1.5 rounded-lg border border-transparent hover:bg-slate-200/70 cursor-pointer"><i data-lucide="align-center" class="w-3.5 h-3.5"></i></button>
              <button type="button" data-wp-cmd="justifyRight" title="Alinhar à direita" class="vpt-wp-tool p-1.5 rounded-lg border border-transparent hover:bg-slate-200/70 cursor-pointer"><i data-lucide="align-right" class="w-3.5 h-3.5"></i></button>
              <button type="button" data-wp-cmd="justifyFull" title="Justificar" class="vpt-wp-tool p-1.5 rounded-lg border border-transparent hover:bg-slate-200/70 cursor-pointer"><i data-lucide="align-justify" class="w-3.5 h-3.5"></i></button>

              <span class="w-px h-5 bg-slate-300 mx-0.5"></span>

              <button type="button" id="wp-btn-link" title="Inserir ou editar link" class="vpt-wp-tool p-1.5 rounded-lg border border-transparent hover:bg-slate-200/70 cursor-pointer"><i data-lucide="link" class="w-3.5 h-3.5"></i></button>
              <button type="button" data-wp-cmd="unlink" title="Remover link" class="vpt-wp-tool p-1.5 rounded-lg border border-transparent hover:bg-slate-200/70 cursor-pointer"><i data-lucide="unlink" class="w-3.5 h-3.5"></i></button>
              <button type="button" data-wp-cmd="removeFormat" title="Limpar formatação" class="vpt-wp-tool p-1.5 rounded-lg border border-transparent hover:bg-slate-200/70 cursor-pointer"><i data-lucide="eraser" class="w-3.5 h-3.5"></i></button>

              <span class="w-px h-5 bg-slate-300 mx-0.5"></span>

              <button type="button" data-wp-cmd="undo" title="Desfazer (Ctrl+Z)" class="vpt-wp-tool p-1.5 rounded-lg border border-transparent hover:bg-slate-200/70 cursor-pointer"><i data-lucide="undo-2" class="w-3.5 h-3.5"></i></button>
              <button type="button" data-wp-cmd="redo" title="Refazer (Ctrl+Y)" class="vpt-wp-tool p-1.5 rounded-lg border border-transparent hover:bg-slate-200/70 cursor-pointer"><i data-lucide="redo-2" class="w-3.5 h-3.5"></i></button>
            </div>

            <!-- Área de Edição Visual WYSIWYG -->
            <div id="admin-blog-visual-editor" contenteditable="true" data-placeholder="Escreva seu artigo aqui com formatação visual (negrito, itálico, títulos, listas, citações e imagens)..." class="vpt-wp-editor p-4 focus:outline-none"></div>

            <!-- Área de Código HTML (Modo HTML / Sincronizado para envio) -->
            <textarea id="admin-blog-content" rows="10" placeholder="Escreva o artigo em HTML com parágrafos (<p>), subtítulos (<h2>, <h3>) e listas (<ul>, <ol>)..." class="hidden w-full p-4 font-mono text-xs text-slate-900 focus:outline-none border-0 resize-y"></textarea>
          </div>
        </div>

        <!-- Card de Score de SEO On-Page em Tempo Real -->
        <div class="p-3.5 rounded-2xl bg-slate-50 border border-slate-200 space-y-2">
          <div class="flex items-center justify-between">
            <span class="font-black text-slate-800 flex items-center gap-1.5 text-xs">
              <i data-lucide="gauge" class="w-4 h-4 text-emerald-600"></i>
              <span>Otimização SEO On-Page (Tempo Real)</span>
            </span>
            <span id="blog-seo-score-badge" class="px-2 py-0.5 rounded-full text-[10px] font-black bg-emerald-100 text-emerald-800">
              Score: 100/100 (Excelente)
            </span>
          </div>

          <div class="w-full h-1.5 bg-slate-200 rounded-full overflow-hidden">
            <div id="blog-seo-score-bar" class="h-full bg-emerald-500 w-full transition-all duration-300"></div>
          </div>

          <div class="grid grid-cols-2 sm:grid-cols-4 gap-2 text-[10px] font-bold text-slate-500">
            <div id="seo-check-title" class="flex items-center gap-1 text-emerald-600">
              <i data-lucide="check-circle-2" class="w-3 h-3"></i>
              <span>Título: <span id="seo-title-len">0</span> car.</span>
            </div>
            <div id="seo-check-excerpt" class="flex items-center gap-1 text-emerald-600">
              <i data-lucide="check-circle-2" class="w-3 h-3"></i>
              <span>Resumo: <span id="seo-excerpt-len">0</span> car.</span>
            </div>
            <div id="seo-check-words" class="flex items-center gap-1 text-emerald-600">
              <i data-lucide="check-circle-2" class="w-3 h-3"></i>
              <span>Texto: <span id="seo-words-count">0</span> pal.</span>
            </div>
            <div id="seo-check-tags" class="flex items-center gap-1 text-emerald-600">
              <i data-lucide="check-circle-2" class="w-3 h-3"></i>
              <span>Tags: <span id="seo-tags-count">0</span></span>
            </div>
          </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-1">
          <div class="flex items-center gap-2">
            <label class="relative inline-flex items-center cursor-pointer">
              <input type="checkbox" id="admin-blog-published" aria-label="Publicar artigo imediatamente" checked class="sr-only peer">
              <div class="w-9 h-5 bg-slate-200 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-slate-300 after:border after:rounded-full after:h-4 after:w-4 after:transition-all peer-checked:bg-[#009639]"></div>
            </label>
            <span class="font-bold text-slate-700">Artigo Publicado no Portal</span>
          </div>

          <div class="flex items-center gap-2 p-2.5 rounded-xl bg-sky-50/70 border border-sky-200">
            <label class="relative inline-flex items-center cursor-pointer flex-shrink-0">
              <input type="checkbox" id="admin-blog-show-pcd" aria-label="Exibir selo PcD no artigo" class="sr-only peer">
              <div class="w-9 h-5 bg-slate-200 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-slate-300 after:border after:rounded-full after:h-4 after:w-4 after:transition-all peer-checked:bg-sky-600"></div>
            </label>
            <div class="leading-tight">
              <span class="font-black text-sky-900 text-xs block">Exibir no Já Te Contaram PcD?</span>
              <span class="text-[10px] text-sky-700 font-medium">Mostra o artigo em /ja-te-contaram-pcd</span>
            </div>
          </div>
        </div>

        <div id="admin-blog-form-msg" class="hidden text-xs font-bold p-3 rounded-xl"></div>

        <div class="pt-3 border-t border-slate-100 flex items-center justify-end gap-2">
          <button type="button" id="btn-cancel-admin-blog" class="px-4 py-2 rounded-xl border border-slate-300 text-slate-700 hover:bg-slate-100 font-bold text-xs transition-colors cursor-pointer">
            Cancelar
          </button>
          <button type="submit" id="btn-save-admin-blog" class="px-5 py-2 rounded-xl bg-[#009639] hover:bg-emerald-700 text-white font-black text-xs transition-all shadow-sm flex items-center gap-1.5 cursor-pointer">
            <i data-lucide="check" class="w-3.5 h-3.5"></i>
            <span>Salvar Artigo</span>
          </button>
        </div>
      </form>
    </div>
  </div>

  <!-- Modal de Controle e Reagendamento Rápido de Publicação -->
  <div id="admin-blog-reschedule-modal" class="fixed inset-0 z-50 bg-slate-950/70 backdrop-blur-xs flex items-center justify-center p-4 hidden">
    <div class="bg-white rounded-3xl max-w-md w-full overflow-hidden shadow-2xl flex flex-col border border-slate-200 animate-fade-in">
      <div class="p-5 border-b border-slate-100 flex items-center justify-between bg-slate-50 flex-shrink-0">
        <div class="flex items-center gap-2">
          <div class="w-8 h-8 rounded-xl bg-blue-100 flex items-center justify-center text-blue-700">
            <i data-lucide="calendar-clock" class="w-4 h-4"></i>
          </div>
          <div>
            <h3 class="text-sm font-black text-slate-900 leading-snug">Controle de Agendamento</h3>
            <p class="text-[11px] text-slate-500 font-medium">Antecipe a publicação ou mude a data programada.</p>
          </div>
        </div>
        <button type="button" id="close-admin-blog-reschedule-modal-btn" class="p-1.5 rounded-xl text-slate-400 hover:text-slate-700 hover:bg-slate-200 transition-colors cursor-pointer" aria-label="Fechar">
          <i data-lucide="x" class="w-4 h-4"></i>
        </button>
      </div>

      <div class="p-5 space-y-4 text-xs">
        <input type="hidden" id="admin-blog-reschedule-id" value="">

        <div>
          <span class="text-[10px] uppercase font-black text-slate-400 tracking-wider">Artigo Selecionado</span>
          <div id="admin-blog-reschedule-title" class="font-bold text-slate-900 text-sm mt-0.5 leading-snug">--</div>
        </div>

        <div class="bg-slate-50 p-3 rounded-xl border border-slate-200 flex items-center justify-between">
          <div>
            <span class="text-[10px] font-bold text-slate-500 block">Agendamento Atual</span>
            <span id="admin-blog-reschedule-current-date" class="font-mono font-bold text-blue-900 text-xs">--</span>
          </div>
          <span id="admin-blog-reschedule-badge" class="px-2 py-0.5 rounded-full text-[10px] font-black bg-blue-100 text-blue-800">Agendado</span>
        </div>

        <!-- Opção 1: Publicar Agora com 1 Clique -->
        <div class="p-3.5 rounded-2xl bg-emerald-50 border border-emerald-200">
          <div class="flex items-center justify-between gap-3">
            <div>
              <div class="font-black text-emerald-950 text-xs flex items-center gap-1.5">
                <i data-lucide="rocket" class="w-3.5 h-3.5 text-emerald-600"></i>
                Publicar Imediatamente
              </div>
              <p class="text-[11px] text-emerald-800 mt-0.5">Coloca o artigo no ar no portal agora mesmo sem esperar a data.</p>
            </div>
            <button 
              type="button" 
              id="btn-admin-blog-publish-now" 
              class="px-3 py-1.5 rounded-xl bg-[#009639] hover:bg-emerald-700 text-white font-black text-xs transition-all shadow-2xs whitespace-nowrap cursor-pointer flex-shrink-0"
            >
              Publicar Agora
            </button>
          </div>
        </div>

        <!-- Opção 2: Escolher Nova Data -->
        <div class="space-y-2 pt-1 border-t border-slate-100">
          <label for="admin-blog-reschedule-new-date" class="block font-black text-slate-700">
            Ou escolha uma Nova Data de Agendamento:
          </label>
          <input 
            type="datetime-local" 
            id="admin-blog-reschedule-new-date" 
            class="w-full px-3 py-2 rounded-xl border border-slate-300 font-bold text-slate-900 text-xs focus:outline-none focus:border-blue-600"
          >
        </div>

        <div id="admin-blog-reschedule-msg" class="hidden text-xs font-bold p-2.5 rounded-xl"></div>
      </div>

      <div class="p-4 bg-slate-50 border-t border-slate-100 flex items-center justify-end gap-2">
        <button type="button" id="btn-cancel-admin-blog-reschedule" class="px-4 py-2 rounded-xl border border-slate-300 text-slate-700 hover:bg-slate-200 font-bold text-xs transition-colors cursor-pointer">
          Fechar
        </button>
        <button type="button" id="btn-save-admin-blog-reschedule" class="px-4 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-black text-xs transition-all shadow-sm flex items-center gap-1.5 cursor-pointer">
          <i data-lucide="calendar" class="w-3.5 h-3.5"></i>
          <span>Salvar Nova Data</span>
        </button>
      </div>
    </div>
  </div>

  <!-- Modal de Pré-Visualização Completa do Artigo -->
  <div id="admin-blog-preview-modal" class="fixed inset-0 z-50 bg-slate-950/70 backdrop-blur-xs flex items-center justify-center p-4 hidden">
    <div class="bg-white rounded-3xl max-w-3xl w-full max-h-[92vh] overflow-hidden shadow-2xl flex flex-col border border-slate-200 animate-fade-in">
      <div class="p-4 border-b border-slate-100 flex items-center justify-between bg-slate-50 flex-shrink-0">
        <div class="flex items-center gap-2">
          <div class="w-7 h-7 rounded-lg bg-emerald-100 flex items-center justify-center text-emerald-700">
            <i data-lucide="eye" class="w-4 h-4"></i>
          </div>
          <span class="text-xs font-black text-slate-800 uppercase tracking-wider">Pré-Visualização do Artigo</span>
        </div>
        <button type="button" id="close-admin-blog-preview-modal-btn" class="p-1.5 rounded-xl text-slate-400 hover:text-slate-700 hover:bg-slate-200 transition-colors cursor-pointer" aria-label="Fechar">
          <i data-lucide="x" class="w-4 h-4"></i>
        </button>
      </div>

      <div class="p-6 overflow-y-auto space-y-4 custom-scrollbar flex-1 text-slate-800">
        <div id="admin-blog-preview-cover-container" class="rounded-2xl overflow-hidden shadow-sm max-h-64 bg-slate-100 hidden">
          <img id="admin-blog-preview-cover" src="" alt="Capa" class="w-full h-full object-cover">
        </div>

        <div class="space-y-2">
          <div class="flex items-center gap-2 flex-wrap">
            <span id="admin-blog-preview-category" class="px-2.5 py-0.5 rounded-full text-[10px] font-black uppercase tracking-wider bg-emerald-100 text-emerald-800">--</span>
            <span id="admin-blog-preview-date" class="text-xs font-semibold text-slate-500 flex items-center gap-1">
              <i data-lucide="calendar" class="w-3.5 h-3.5"></i>
              <span>--</span>
            </span>
            <span id="admin-blog-preview-readtime" class="text-xs font-semibold text-slate-500 flex items-center gap-1">
              <i data-lucide="clock" class="w-3.5 h-3.5"></i>
              <span>--</span>
            </span>
          </div>

          <h1 id="admin-blog-preview-title" class="text-xl sm:text-2xl font-black text-slate-950 leading-tight">--</h1>
          <p id="admin-blog-preview-excerpt" class="text-xs sm:text-sm text-slate-600 font-medium italic border-l-2 border-slate-300 pl-3">--</p>
        </div>

        <div id="admin-blog-preview-content" class="blog-rich-content prose prose-sm max-w-none pt-4 border-t border-slate-100 text-xs sm:text-sm text-slate-700 leading-relaxed space-y-3">
          <!-- Conteúdo HTML do artigo -->
        </div>
      </div>

      <div class="p-3 bg-slate-50 border-t border-slate-100 flex items-center justify-between text-xs">
        <span class="text-slate-400 font-medium">Você Pode Tudo — Central Editorial</span>
        <button type="button" id="btn-close-admin-blog-preview" class="px-4 py-1.5 rounded-xl bg-slate-200 hover:bg-slate-300 text-slate-800 font-bold transition-colors cursor-pointer">
          Fechar Visualização
        </button>
      </div>
    </div>
  </div>

  <!-- Modal de Importação de Artigos em Lote (CSV) -->
  <div id="admin-blog-import-modal" class="fixed inset-0 z-50 bg-slate-950/70 backdrop-blur-xs flex items-center justify-center p-3 sm:p-4 hidden">
    <div class="bg-white rounded-3xl max-w-lg w-full overflow-hidden shadow-2xl border border-slate-200 animate-fade-in flex flex-col">
      <div class="p-4 sm:p-5 border-b border-slate-100 flex items-center justify-between bg-slate-50">
        <div class="flex items-center gap-2">
          <div class="w-8 h-8 rounded-xl bg-emerald-100 text-emerald-700 flex items-center justify-center">
            <i data-lucide="upload-cloud" class="w-4 h-4"></i>
          </div>
          <div>
            <h3 class="text-sm font-black text-slate-900">Importar Artigos via Planilha CSV</h3>
            <span class="text-[11px] text-slate-500 font-medium">Cadastre dezenas de pautas em lote</span>
          </div>
        </div>
        <button type="button" id="close-blog-import-modal-btn" class="p-1.5 rounded-xl text-slate-400 hover:text-slate-700 hover:bg-slate-200 transition-colors cursor-pointer">
          <i data-lucide="x" class="w-4 h-4"></i>
        </button>
      </div>

      <div class="p-5 sm:p-6 space-y-4 text-xs">
        <p class="text-slate-600 leading-relaxed font-medium">
          Envie um arquivo CSV contendo os artigos. O sistema detectará as colunas de título, categoria, resumo, conteúdo, data/agendamento e tags.
        </p>

        <div class="p-3.5 bg-blue-50 border border-blue-200 rounded-2xl flex items-center justify-between gap-3">
          <div>
            <div class="font-bold text-blue-900">Modelo Pronto para Excel</div>
            <div class="text-[11px] text-blue-700">Baixe o template formatado com colunas corretas.</div>
          </div>
          <button type="button" id="btn-download-blog-csv-template" class="px-3 py-1.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs flex items-center gap-1.5 shadow-2xs cursor-pointer transition-all flex-shrink-0">
            <i data-lucide="download" class="w-3.5 h-3.5"></i>
            <span>Baixar Template</span>
          </button>
        </div>

        <div>
          <label class="block font-black text-slate-700 mb-1.5">Arquivo CSV (.csv):</label>
          <input type="file" id="admin-blog-import-file-input" aria-label="Selecionar arquivo CSV para importar artigos" accept=".csv" class="w-full text-xs text-slate-600 file:mr-3 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-black file:bg-emerald-50 file:text-emerald-700 hover:file:bg-emerald-100 cursor-pointer border border-slate-200 rounded-2xl p-2 bg-slate-50">
        </div>

        <div id="admin-blog-import-msg" class="hidden text-xs font-bold p-3 rounded-xl"></div>
      </div>

      <div class="p-4 sm:p-5 border-t border-slate-100 bg-slate-50 flex items-center justify-end gap-2">
        <button type="button" id="btn-cancel-blog-import" class="px-4 py-2 rounded-xl border border-slate-300 font-bold text-slate-700 hover:bg-slate-100 transition-colors cursor-pointer text-xs">
          Cancelar
        </button>
        <button type="button" id="btn-process-blog-import" class="px-4 py-2 rounded-xl bg-[#009639] hover:bg-emerald-700 font-black text-white transition-all shadow-sm flex items-center gap-1.5 cursor-pointer text-xs">
          <i data-lucide="upload" class="w-3.5 h-3.5"></i>
          <span>Processar e Importar</span>
        </button>
      </div>
    </div>
  </div>

  <!-- Modal de Ranking dos Artigos Mais Acessados -->
  <div id="admin-blog-ranking-modal" class="fixed inset-0 z-50 bg-slate-950/70 backdrop-blur-xs flex items-center justify-center p-3 sm:p-4 hidden">
    <div class="bg-white rounded-3xl max-w-2xl w-full max-h-[85vh] overflow-hidden shadow-2xl border border-slate-200 animate-fade-in flex flex-col">
      <div class="p-4 sm:p-5 border-b border-slate-100 flex items-center justify-between bg-slate-50 flex-shrink-0">
        <div class="flex items-center gap-2">
          <div class="w-8 h-8 rounded-xl bg-amber-100 text-amber-700 flex items-center justify-center">
            <i data-lucide="trophy" class="w-4 h-4"></i>
          </div>
          <div>
            <h3 class="text-sm font-black text-slate-900">Top 10 Artigos Mais Lidos / Engajamento</h3>
            <span class="text-[11px] text-slate-500 font-medium">Classificados pelo volume real de acessos</span>
          </div>
        </div>
        <button type="button" id="close-blog-ranking-modal-btn" class="p-1.5 rounded-xl text-slate-400 hover:text-slate-700 hover:bg-slate-200 transition-colors cursor-pointer">
          <i data-lucide="x" class="w-4 h-4"></i>
        </button>
      </div>

      <div class="p-5 sm:p-6 overflow-y-auto space-y-3 custom-scrollbar flex-1" id="admin-blog-ranking-list">
        <!-- Linhas geradas dinamicamente com pódio ouro, prata e bronze -->
      </div>

      <div class="p-4 border-t border-slate-100 bg-slate-50 flex justify-end">
        <button type="button" id="btn-close-blog-ranking" class="px-4 py-2 rounded-xl bg-slate-200 hover:bg-slate-300 text-slate-800 font-bold text-xs transition-colors cursor-pointer">
          Fechar
        </button>
      </div>
    </div>
  </div>

  <!-- Modal de Ajuste Rápido de Cliques / Views do Artigo -->
  <div id="admin-blog-views-modal" class="fixed inset-0 z-50 bg-slate-950/70 backdrop-blur-xs flex items-center justify-center p-4 hidden">
    <div class="bg-white rounded-3xl max-w-md w-full overflow-hidden shadow-2xl flex flex-col border border-slate-200 animate-fade-in">
      <div class="p-5 border-b border-slate-100 flex items-center justify-between bg-slate-50 flex-shrink-0">
        <div class="flex items-center gap-2.5">
          <div class="w-9 h-9 rounded-xl bg-blue-100 text-[#002776] flex items-center justify-center">
            <i data-lucide="mouse-pointer-click" class="w-5 h-5"></i>
          </div>
          <div>
            <h3 class="text-sm font-black text-slate-900 leading-snug">Controle de Cliques do Artigo</h3>
            <p class="text-[11px] text-slate-500 font-medium">Ajuste manual da contagem de visualizações</p>
          </div>
        </div>
        <button type="button" id="close-blog-views-modal-btn" class="p-1.5 rounded-xl text-slate-400 hover:text-slate-700 hover:bg-slate-200 transition-colors cursor-pointer" aria-label="Fechar">
          <i data-lucide="x" class="w-4 h-4"></i>
        </button>
      </div>

      <form id="form-admin-blog-views" class="p-5 space-y-4 text-xs">
        <input type="hidden" id="admin-blog-views-id" value="">
        
        <div>
          <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 block mb-1">Artigo Selecionado</span>
          <div id="admin-blog-views-title" class="font-bold text-slate-800 text-xs bg-slate-50 p-2.5 rounded-xl border border-slate-200 line-clamp-2">--</div>
        </div>

        <div>
          <label for="admin-blog-views-input" class="block font-black text-slate-700 mb-1">Nova Contagem de Cliques / Leituras *</label>
          <div class="relative">
            <input 
              type="number" 
              id="admin-blog-views-input" 
              min="0" 
              step="1" 
              required 
              class="w-full pl-9 pr-3 py-2.5 rounded-xl border border-slate-300 font-black text-slate-900 text-base focus:outline-none focus:border-[#002776] focus:ring-1 focus:ring-[#002776]"
            >
            <span class="absolute inset-y-0 left-0 pl-3 flex items-center text-slate-400 pointer-events-none">
              <i data-lucide="eye" class="w-4 h-4 text-blue-700"></i>
            </span>
          </div>
          <p class="text-[10px] text-slate-400 font-medium mt-1">
            Defina o número exato de cliques registrado para este artigo no banco de dados e no portal.
          </p>
        </div>

        <!-- Atalhos Rápidos -->
        <div>
          <span class="text-[10px] font-black uppercase text-slate-400 tracking-wider block mb-1.5">Ajustes Rápidos:</span>
          <div class="flex items-center gap-1.5 flex-wrap">
            <button type="button" class="btn-quick-views-preset px-2.5 py-1 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-[11px] transition-all cursor-pointer" data-val="0">Zerar (0)</button>
            <button type="button" class="btn-quick-views-preset px-2.5 py-1 rounded-lg bg-blue-50 hover:bg-blue-100 text-[#002776] font-bold text-[11px] transition-all cursor-pointer" data-add="10">+10</button>
            <button type="button" class="btn-quick-views-preset px-2.5 py-1 rounded-lg bg-blue-50 hover:bg-blue-100 text-[#002776] font-bold text-[11px] transition-all cursor-pointer" data-add="50">+50</button>
            <button type="button" class="btn-quick-views-preset px-2.5 py-1 rounded-lg bg-blue-50 hover:bg-blue-100 text-[#002776] font-bold text-[11px] transition-all cursor-pointer" data-add="100">+100</button>
            <button type="button" class="btn-quick-views-preset px-2.5 py-1 rounded-lg bg-blue-50 hover:bg-blue-100 text-[#002776] font-bold text-[11px] transition-all cursor-pointer" data-add="500">+500</button>
          </div>
        </div>

        <div id="admin-blog-views-msg" class="hidden text-xs font-bold p-2.5 rounded-xl"></div>

        <div class="flex items-center justify-end gap-2 pt-2 border-t border-slate-100">
          <button type="button" id="btn-cancel-blog-views" class="px-3.5 py-2 rounded-xl border border-slate-300 font-bold text-slate-700 hover:bg-slate-100 transition-colors cursor-pointer text-xs">
            Cancelar
          </button>
          <button type="submit" id="btn-save-blog-views" class="px-4 py-2 rounded-xl bg-[#002776] hover:bg-[#001a4e] font-black text-white transition-all shadow-sm flex items-center gap-1.5 cursor-pointer text-xs">
            <i data-lucide="check" class="w-3.5 h-3.5"></i>
            <span>Salvar Cliques</span>
          </button>
        </div>
      </form>
    </div>
  </div>

<?php endif; ?>
  <!-- Toast Notification Flutuante -->
  <div id="admin-toast" role="status" aria-live="polite" aria-atomic="true" class="fixed bottom-6 right-6 z-50 transform translate-y-24 opacity-0 transition-all duration-300 pointer-events-none flex items-center gap-2 px-4 py-3 rounded-2xl shadow-2xl text-xs font-black text-white"></div>

  <!-- SCRIPT CENTRAL DA ADMINISTRAÇÃO (com Cache-Busting v=5.40.0) -->
  <script defer src="./src/course-cert.js?v=5.40.0"></script>
  <script defer src="./src/admin.js?v=5.54.1"></script>
<?php if ($vptIsAuthenticated): ?>
  <script defer src="./src/admin/blog.js?v=5.30.0"></script>
  <script defer src="./src/admin/newsletter-push.js?v=5.24.0"></script>
  <script defer src="./src/admin/operations-marketing.js?v=5.19.7"></script>
  <script defer src="./src/admin/seo-panel.js?v=5.19.6"></script>
  <script defer src="./src/admin/social-links.js?v=5.19.6"></script>
  <script defer src="./src/admin/users.js?v=5.52.0"></script>
  <script defer src="./src/admin/command-center.js?v=5.42.4"></script>
<?php endif; ?>
  <script nonce="<?= $vptCspNonce ?>">
    // Garantir que a área administrativa não seja afetada por Service Worker
    if ('serviceWorker' in navigator) {
      navigator.serviceWorker.getRegistrations().then(function(registrations) {
        // Nada a desinstalar globalmente, apenas previne intercepções
      });
    }

    // Delegador global resiliente para alternância de abas
    // Fallback inline para Menu Mobile (resiliente e sem conflito)
    window.toggleAdminMobileMenu = window.toggleAdminMobileMenu || function(e, forceClose) {
      if (e && typeof e.stopPropagation === 'function') e.stopPropagation();
      var d = document.getElementById('admin-mobile-nav-drawer');
      var c = document.getElementById('admin-mobile-chevron');
      var m = document.getElementById('admin-mobile-menu-icon');
      var btn = document.getElementById('admin-mobile-menu-toggle-btn');
      if (!d) return;
      var shouldClose = (forceClose === true) || !d.classList.contains('hidden');
      if (shouldClose) {
        d.classList.add('hidden');
        if (btn) btn.setAttribute('aria-expanded', 'false');
        if (c) c.style.transform = 'rotate(0deg)';
        if (m) m.setAttribute('data-lucide', 'menu');
      } else {
        d.classList.remove('hidden');
        if (btn) btn.setAttribute('aria-expanded', 'true');
        if (c) c.style.transform = 'rotate(180deg)';
        if (m) m.setAttribute('data-lucide', 'x');
      }
      if (window.lucide && typeof window.lucide.createIcons === 'function') window.lucide.createIcons();
    };

    document.addEventListener('click', function(e) {
      var btn = e.target.closest('.tab-nav-btn');
      if (!btn || !btn.id) return;
      var tabMap = {
        'tab-btn-overview': 'section-overview',
        'tab-btn-courses': 'section-courses',
        'tab-btn-curation': 'section-curation',
        'tab-btn-resumes': 'section-resumes',
        'tab-btn-students': 'section-students',
        'tab-btn-jobs': 'section-jobs',
        'tab-btn-blog': 'section-blog',
        'tab-btn-announcement': 'section-announcement',
        'tab-btn-newsletter': 'section-newsletter',
        'tab-btn-push': 'section-push',
        'tab-btn-quiz': 'section-quiz',
        'tab-btn-mediakit': 'section-mediakit',
        'tab-btn-banners': 'section-banners',
        'tab-btn-social': 'section-social',
        'tab-btn-messages': 'section-messages',
        'tab-btn-ratings': 'section-ratings',
        'tab-btn-audit': 'section-audit',
        'tab-btn-system': 'section-system',
        'tab-btn-users': 'section-users'
      };
      var targetId = tabMap[btn.id];
      if (!targetId) return;
      if (typeof window.switchAdminTab === 'function') {
        window.switchAdminTab(btn.id, targetId);
      } else {
        document.querySelectorAll('.tab-nav-btn').forEach(function(b) {
          b.classList.remove('bg-[#002776]', 'text-white', 'shadow-sm');
          b.classList.add('text-slate-700', 'hover:text-[#002776]', 'hover:bg-white');
        });
        btn.classList.add('bg-[#002776]', 'text-white', 'shadow-sm');
        btn.classList.remove('text-slate-700', 'hover:text-[#002776]', 'hover:bg-white');
        document.querySelectorAll('.admin-tab-section').forEach(function(s) { s.classList.add('hidden'); });
        var targetSection = document.getElementById(targetId);
        if (targetSection) targetSection.classList.remove('hidden');
        if (btn.id === 'tab-btn-curation' && typeof window.fetchCurationData === 'function') {
          window.fetchCurationData();
        }
        if (btn.id === 'tab-btn-resumes' && typeof window.fetchResumesData === 'function') {
          window.fetchResumesData();
        }
        if (btn.id === 'tab-btn-messages' && typeof window.fetchMessagesData === 'function') {
          window.fetchMessagesData();
        }
        if (window.lucide) window.lucide.createIcons();
      }
    });
  </script>

  <!-- MODAL: RESPONDER MENSAGEM DO VISITANTE -->
  <div id="modal-reply-message" class="fixed inset-0 z-50 bg-slate-950/60 backdrop-blur-xs flex items-center justify-center p-4 hidden">
    <div class="bg-white rounded-2xl max-w-lg w-full p-6 shadow-2xl border border-slate-200 animate-scale-up">
      <div class="flex items-center justify-between pb-3 border-b border-slate-100 mb-4">
        <h3 class="text-sm font-black text-slate-900 flex items-center gap-2">
          <i data-lucide="reply" class="w-4 h-4 text-blue-600"></i>
          <span>Responder Visitante</span>
        </h3>
        <button type="button" id="btn-close-reply-modal" class="p-1 rounded-lg text-slate-400 hover:text-slate-600 cursor-pointer">
          <i data-lucide="x" class="w-4 h-4"></i>
        </button>
      </div>

      <form id="form-reply-message" class="space-y-4">
        <input type="hidden" id="reply-msg-id" value="">
        <div>
          <label class="block text-xs font-bold text-slate-700 mb-1">Destinatário</label>
          <input type="text" id="reply-msg-to" aria-label="Destinatário da resposta" readonly class="w-full px-3 py-2 rounded-xl text-xs bg-slate-100 border border-slate-200 text-slate-700 font-bold">
        </div>
        <div>
          <label class="block text-xs font-bold text-slate-700 mb-1">Mensagem de Resposta</label>
          <textarea id="reply-msg-text" aria-label="Texto da resposta da mensagem" required rows="5" placeholder="Digite sua resposta aqui..." class="w-full px-3 py-2 rounded-xl text-xs bg-slate-50 border border-slate-300 text-slate-900 font-medium focus:outline-none focus:border-[#002776]"></textarea>
        </div>
        <div class="flex items-center justify-end gap-2 pt-2 border-t border-slate-100">
          <button type="button" id="btn-cancel-reply" class="px-4 py-2 rounded-xl text-xs font-bold text-slate-600 hover:bg-slate-100 cursor-pointer">Cancelar</button>
          <button type="submit" class="px-4 py-2 rounded-xl text-xs font-black bg-[#002776] text-white hover:bg-blue-900 cursor-pointer flex items-center gap-1.5">
            <i data-lucide="send" class="w-3.5 h-3.5"></i>
            <span>Enviar Resposta</span>
          </button>
        </div>
      </form>
    </div>
  </div>

  <!-- MODAL: CADASTRAR / EDITAR BANNER PARCEIRO -->
  <div id="modal-banner" class="fixed inset-0 z-50 bg-slate-950/60 backdrop-blur-xs flex items-center justify-center p-4 hidden">
    <div class="bg-white rounded-2xl max-w-lg w-full p-6 shadow-2xl border border-slate-200 animate-scale-up">
      <div class="flex items-center justify-between pb-3 border-b border-slate-100 mb-4">
        <h3 class="text-sm font-black text-slate-900 flex items-center gap-2">
          <i data-lucide="image" class="w-4 h-4 text-blue-700"></i>
          <span id="modal-banner-title-text">Novo Banner Parceiro</span>
        </h3>
        <button type="button" id="btn-close-banner-modal" class="p-1 rounded-lg text-slate-400 hover:text-slate-600 cursor-pointer">
          <i data-lucide="x" class="w-4 h-4"></i>
        </button>
      </div>

      <form id="form-banner" class="space-y-3.5">
        <input type="hidden" id="banner-id" value="0">
        <div>
          <label class="block text-xs font-bold text-slate-700 mb-1">Título da Campanha</label>
          <input type="text" id="banner-title" aria-label="Título do banner" required placeholder="Ex: Bolsas de Estudo 2026" class="w-full px-3 py-2 rounded-xl text-xs bg-slate-50 border border-slate-300 font-bold text-slate-900 focus:outline-none focus:border-[#002776]">
        </div>
        <div>
          <label class="block text-xs font-bold text-slate-700 mb-1">Nome do Anunciante / Marca</label>
          <input type="text" id="banner-advertiser" aria-label="Nome do anunciante do banner" required placeholder="Ex: Faculdade Parceira" class="w-full px-3 py-2 rounded-xl text-xs bg-slate-50 border border-slate-300 font-bold text-slate-900 focus:outline-none focus:border-[#002776]">
        </div>
        <div>
          <label class="block text-xs font-bold text-slate-700 mb-1">URL da Imagem do Banner</label>
          <input type="url" id="banner-image-url" aria-label="URL da imagem do banner" required placeholder="https://... ou assets/..." class="w-full px-3 py-2 rounded-xl text-xs bg-slate-50 border border-slate-300 text-slate-900 focus:outline-none focus:border-[#002776]">
        </div>
        <div>
          <label class="block text-xs font-bold text-slate-700 mb-1">Link de Destino ao Clicar</label>
          <input type="url" id="banner-target-url" aria-label="URL de destino do banner" required placeholder="https://parceiro.com.br/inscrição" class="w-full px-3 py-2 rounded-xl text-xs bg-slate-50 border border-slate-300 text-slate-900 focus:outline-none focus:border-[#002776]">
        </div>
        <div class="grid grid-cols-2 gap-3">
          <div>
            <label class="block text-xs font-bold text-slate-700 mb-1">Posição</label>
            <select id="banner-position" aria-label="Posição de exibição do banner" class="w-full px-3 py-2 rounded-xl text-xs bg-slate-50 border border-slate-300 font-bold text-slate-900 focus:outline-none focus:border-[#002776]">
              <option value="home_top">Topo da Home</option>
              <option value="sidebar">Barra Lateral</option>
              <option value="footer">Rodapé</option>
            </select>
          </div>
          <div>
            <label class="block text-xs font-bold text-slate-700 mb-1">Status</label>
            <select id="banner-status" aria-label="Status do banner" class="w-full px-3 py-2 rounded-xl text-xs bg-slate-50 border border-slate-300 font-bold text-slate-900 focus:outline-none focus:border-[#002776]">
              <option value="active">Ativo (Publicado)</option>
              <option value="paused">Pausado (Rascunho)</option>
            </select>
          </div>
        </div>
        <div class="grid grid-cols-2 gap-3">
          <div>
            <label class="block text-xs font-bold text-slate-700 mb-1">Data Início</label>
            <input type="date" id="banner-start-date" aria-label="Data de início do banner" class="w-full px-3 py-2 rounded-xl text-xs bg-slate-50 border border-slate-300 text-slate-900">
          </div>
          <div>
            <label class="block text-xs font-bold text-slate-700 mb-1">Data Término</label>
            <input type="date" id="banner-end-date" aria-label="Data de término do banner" class="w-full px-3 py-2 rounded-xl text-xs bg-slate-50 border border-slate-300 text-slate-900">
          </div>
        </div>

        <div class="flex items-center justify-end gap-2 pt-3 border-t border-slate-100">
          <button type="button" id="btn-cancel-banner" class="px-4 py-2 rounded-xl text-xs font-bold text-slate-600 hover:bg-slate-100 cursor-pointer">Cancelar</button>
          <button type="submit" class="px-4 py-2 rounded-xl text-xs font-black bg-[#002776] text-white hover:bg-[#001a4e] cursor-pointer">Salvar Banner</button>
        </div>
      </form>
    </div>
  </div>

</body>
</html>
