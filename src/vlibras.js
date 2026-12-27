/**
 * Componente único e idempotente para o Widget VLibras (Gov.br)
 * Garante que o contêiner [vw], o script externo e o widget sejam inicializados uma única vez por página.
 */
(function () {
  'use strict';

  if (window.__vptVlibrasLoaded) return;
  window.__vptVlibrasLoaded = true;

  var VLIBRAS_APP_URL = 'https://vlibras.gov.br/app';
  var VLIBRAS_SCRIPT_URL = 'https://vlibras.gov.br/app/vlibras-plugin.js';

  function ensureContainer() {
    if (!document.body || document.querySelector('[vw]')) return;

    var wrapper = document.createElement('div');
    wrapper.setAttribute('vw', '');
    wrapper.className = 'enabled';

    var accessBtn = document.createElement('div');
    accessBtn.setAttribute('vw-access-button', '');
    accessBtn.className = 'active';

    var pluginWrapper = document.createElement('div');
    pluginWrapper.setAttribute('vw-plugin-wrapper', '');

    var topWrapper = document.createElement('div');
    topWrapper.className = 'vw-plugin-top-wrapper';

    pluginWrapper.appendChild(topWrapper);
    wrapper.appendChild(accessBtn);
    wrapper.appendChild(pluginWrapper);
    document.body.appendChild(wrapper);
  }

  function patchVlibrasAspectRatio() {
    var host = document.getElementById('vlibras-access-wrapper');
    if (!host || !host.shadowRoot) return false;

    if (!host.shadowRoot.__vptAspectPatched) {
      host.shadowRoot.__vptAspectPatched = true;
      var cssText =
        '#vlibras-access { overflow: hidden; border-radius: 8px; top: auto !important; bottom: calc(1rem + env(safe-area-inset-bottom, 0px)) !important; right: 0.75rem !important; z-index: 40 !important; transform: scale(0.85) !important; transform-origin: bottom right !important; }' +
        '#vlibras-access:has(#vlibras-button:focus-visible) { overflow: visible; }' +
        '#vlibras-popup { width: 150px !important; min-width: 150px !important; height: 40px !important; flex-shrink: 0 !important; object-fit: contain !important; }' +
        '@media (max-width: 767px) { #vlibras-access { top: auto !important; bottom: calc(5.25rem + env(safe-area-inset-bottom, 0px)) !important; right: 0.5rem !important; transform: scale(0.68) !important; transform-origin: bottom right !important; } }' +
        '@media (prefers-reduced-motion: reduce) { #vlibras-access, #vlibras-button, #vlibras-popup { transition: none !important; animation: none !important; } }';
      try {
        if (typeof CSSStyleSheet === 'function' && 'adoptedStyleSheets' in host.shadowRoot) {
          var sheet = new CSSStyleSheet();
          sheet.replaceSync(cssText);
          host.shadowRoot.adoptedStyleSheets = host.shadowRoot.adoptedStyleSheets.concat([sheet]);
        }
      } catch (e) {}
    }

    var popup = host.shadowRoot.getElementById('vlibras-popup');
    if (popup) {
      popup.setAttribute('width', '150');
      popup.setAttribute('height', '40');
    }
    return true;
  }

  function watchVlibrasMount() {
    if (patchVlibrasAspectRatio()) return;
    if (!document.body || typeof MutationObserver !== 'function') return;

    var observer = new MutationObserver(function () {
      if (patchVlibrasAspectRatio()) {
        observer.disconnect();
      }
    });
    observer.observe(document.body, { childList: true });
    setTimeout(function () {
      observer.disconnect();
    }, 15000);
  }

  function initWidget() {
    if (window.__vptVlibrasWidgetInit) return;
    if (window.VLibras && typeof window.VLibras.Widget === 'function') {
      window.__vptVlibrasWidgetInit = true;
      try {
        new window.VLibras.Widget(VLIBRAS_APP_URL);
        watchVlibrasMount();
      } catch (e) {
        window.__vptVlibrasWidgetInit = false;
      }
    }
  }

  function mount() {
    ensureContainer();
    watchVlibrasMount();
    if (window.VLibras && typeof window.VLibras.Widget === 'function') {
      initWidget();
      return;
    }
    if (!document.querySelector('script[src*="vlibras-plugin.js"]')) {
      var script = document.createElement('script');
      script.async = true;
      script.src = VLIBRAS_SCRIPT_URL;
      script.addEventListener('load', initWidget);
      document.body.appendChild(script);
    }
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', mount);
  } else {
    mount();
  }
})();
