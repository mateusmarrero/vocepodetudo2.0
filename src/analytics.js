/**
 * Google Analytics 4 (GA4) & Tracking Centralizado — Você Pode Tudo
 * Compatível com LGPD / Google Consent Mode v2 e Google AdSense
 *
 * Para ativar em produção, defina `window.VCPD_GA_ID = 'G-SEU_ID_REAL'` antes deste script
 * ou substitua `FALLBACK_GA_ID` pelo ID de medição real (Admin → Fluxos de dados → ID de medição).
 */

(function () {
  'use strict';

  const PLACEHOLDER_GA_ID = 'G-XXXXXXXXXX';
  const FALLBACK_GA_ID = PLACEHOLDER_GA_ID;
  const rawGaId = String(window.VCPD_GA_ID || FALLBACK_GA_ID || '').trim();
  const isPlaceholder = !rawGaId || rawGaId === PLACEHOLDER_GA_ID || /^G-X+$/i.test(rawGaId);
  const isValidGaId = !isPlaceholder && /^G-[A-Z0-9]{6,}$/i.test(rawGaId);

  if (!isValidGaId) {
    // Analytics desativado enquanto o ID real do GA4 não for configurado (zero requisições externas)
    window.vcpdTrackEvent = function () {};
    return;
  }

  const GA_MEASUREMENT_ID = rawGaId;

  // Inicializa dataLayer / gtag e garante Google Consent Mode v2 (negado por padrão)
  window.dataLayer = window.dataLayer || [];
  const hasExistingGtag = typeof window.gtag === 'function';
  if (!hasExistingGtag) {
    window.gtag = function gtag() {
      window.dataLayer.push(arguments);
    };
  }
  const gtag = window.gtag;

  let hasConsentDefault = false;
  try {
    hasConsentDefault = window.dataLayer.some(function (entry) {
      return entry && entry[0] === 'consent' && entry[1] === 'default';
    });
  } catch (e) {}

  if (!hasConsentDefault) {
    let consentChoice = null;
    try {
      consentChoice = localStorage.getItem('vpt_lgpd_consent');
    } catch (e) {}

    if (consentChoice === 'all') {
      gtag('consent', 'default', {
        ad_storage: 'granted',
        ad_user_data: 'granted',
        ad_personalization: 'granted',
        analytics_storage: 'granted'
      });
    } else {
      gtag('consent', 'default', {
        ad_storage: 'denied',
        ad_user_data: 'denied',
        ad_personalization: 'denied',
        analytics_storage: 'denied',
        wait_for_update: 500
      });
    }
  }

  gtag('js', new Date());
  gtag('config', GA_MEASUREMENT_ID, {
    anonymize_ip: true,
    send_page_view: true
  });

  const script = document.createElement('script');
  script.async = true;
  script.src = `https://www.googletagmanager.com/gtag/js?id=${encodeURIComponent(GA_MEASUREMENT_ID)}`;
  document.head.appendChild(script);

  // Função utilitária para disparo de eventos personalizados
  window.vcpdTrackEvent = function (eventName, eventParams = {}) {
    if (typeof window.gtag === 'function') {
      window.gtag('event', eventName, eventParams);
    }
  };

  // Rastreamento automático de cliques e downloads de interesse
  document.addEventListener('DOMContentLoaded', function () {
    // Rastrear cliques em download de APK
    document.querySelectorAll('a[href*="vocepodetudo.apk"]').forEach(function (btn) {
      btn.addEventListener('click', function () {
        window.vcpdTrackEvent('download_apk', {
          item_name: 'vocepodetudo.apk',
          app_version: '4.48.0'
        });
      });
    });

    // Rastrear downloads de modelos na Central de Downloads
    document.querySelectorAll('[id^="btn-download-"]').forEach(function (btn) {
      btn.addEventListener('click', function () {
        window.vcpdTrackEvent('download_material', {
          material_id: btn.id
        });
      });
    });
  });
})();
