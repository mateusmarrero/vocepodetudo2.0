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

  function initWidget() {
    if (window.__vptVlibrasWidgetInit) return;
    if (window.VLibras && typeof window.VLibras.Widget === 'function') {
      window.__vptVlibrasWidgetInit = true;
      try {
        new window.VLibras.Widget(VLIBRAS_APP_URL);
      } catch (e) {
        window.__vptVlibrasWidgetInit = false;
      }
    }
  }

  function mount() {
    ensureContainer();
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
