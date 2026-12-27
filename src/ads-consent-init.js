/**
 * Google Consent Mode v2 (LGPD) + Deferred Google AdSense Loader
 * External script (CSP-clean, protects LCP/INP).
 */
(function () {
  'use strict';

  window.dataLayer = window.dataLayer || [];
  function gtag() {
    window.dataLayer.push(arguments);
  }
  window.gtag = window.gtag || gtag;

  var consent = null;
  try {
    consent = localStorage.getItem('vpt_lgpd_consent');
  } catch (e) {}

  if (consent === 'all') {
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

  var loaded = false;
  function loadAdSense() {
    if (loaded) return;
    loaded = true;
    if (document.querySelector('script[src*="adsbygoogle.js"]')) return;
    var s = document.createElement('script');
    s.async = true;
    s.crossOrigin = 'anonymous';
    s.src = 'https://pagead2.googlesyndication.com/pagead/js/adsbygoogle.js?client=ca-pub-9421145457118515';
    document.head.appendChild(s);
  }

  ['pointerdown', 'keydown', 'scroll', 'touchstart'].forEach(function (evt) {
    window.addEventListener(evt, loadAdSense, { once: true, passive: true });
  });
  window.addEventListener(
    'load',
    function () {
      setTimeout(loadAdSense, 3500);
    },
    { once: true }
  );
})();
