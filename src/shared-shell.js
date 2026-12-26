/**
 * src/shared-shell.js
 * Comportamento padronizado de shell público (Dark Mode, Menu Mobile, Accordions, Dropdowns, Lucide).
 * Seguro para rodar junto a scripts específicos de página (ex: blog.js, vagas.js) sem duplicar listeners.
 */
(function () {
  'use strict';

  function swapLucideIcon(el, iconName) {
    if (!el) return;
    const tag = el.tagName ? el.tagName.toLowerCase() : '';
    if (tag === 'i' || tag === 'svg') {
      const fresh = document.createElement('i');
      if (el.id) fresh.id = el.id;
      const cls = (el.getAttribute('class') || '')
        .split(/\s+/)
        .filter((c) => c && !c.startsWith('lucide'))
        .join(' ');
      if (cls) fresh.className = cls;
      fresh.setAttribute('data-lucide', iconName);
      if (el.parentNode) el.parentNode.replaceChild(fresh, el);
    } else {
      const existing = el.querySelector('i, svg');
      const cls = existing
        ? (existing.getAttribute('class') || '')
            .split(/\s+/)
            .filter((c) => c && !c.startsWith('lucide'))
            .join(' ')
        : 'w-4 h-4';
      el.innerHTML = '';
      const fresh = document.createElement('i');
      if (cls) fresh.className = cls;
      fresh.setAttribute('data-lucide', iconName);
      el.appendChild(fresh);
    }
  }

  function applyTheme(isDark) {
    const freezeStyle = document.createElement('style');
    freezeStyle.setAttribute('data-vpt-theme-freeze', '1');
    freezeStyle.textContent = '*,*::before,*::after{transition:none!important}';
    document.head.appendChild(freezeStyle);

    document.documentElement.classList.toggle('dark', isDark);
    document.documentElement.style.colorScheme = isDark ? 'dark' : 'light';

    void document.body.offsetHeight;
    requestAnimationFrame(() => {
      requestAnimationFrame(() => freezeStyle.remove());
    });

    let colorMeta = document.querySelector('meta[name="color-scheme"]');
    if (!colorMeta) {
      colorMeta = document.createElement('meta');
      colorMeta.name = 'color-scheme';
      document.head.appendChild(colorMeta);
    }
    colorMeta.content = isDark ? 'dark' : 'light';

    const iconName = isDark ? 'sun' : 'moon';
    const iconWrap = document.getElementById('dark-mode-icon-wrap');
    const icon = document.getElementById('dark-mode-icon');
    swapLucideIcon(iconWrap || icon, iconName);

    const label = document.getElementById('dark-mode-label');
    if (label) label.textContent = isDark ? 'Claro' : 'Escuro';

    const mobileIconWrap = document.getElementById('mobile-dark-mode-icon-wrap');
    const mobileIcon = document.getElementById('mobile-dark-mode-icon');
    swapLucideIcon(mobileIconWrap || mobileIcon, iconName);

    const mobileText = document.getElementById('mobile-dark-mode-text');
    if (mobileText) mobileText.textContent = isDark ? 'Mudar para Modo Claro' : 'Mudar para Modo Escuro';

    if (window.lucide && typeof window.lucide.createIcons === 'function') {
      window.lucide.createIcons();
    }
  }

  function initDarkMode() {
    const savedDark = localStorage.getItem('vpt_theme') === 'dark';
    applyTheme(savedDark);

    const toggleHandler = function () {
      const nextDark = !document.documentElement.classList.contains('dark');
      localStorage.setItem('vpt_theme', nextDark ? 'dark' : 'light');
      applyTheme(nextDark);
    };

    const pageHasOwnThemeScript = !!document.querySelector('script[src*="blog.js"], script[src*="vagas.js"]');

    const desktopBtn = document.getElementById('btn-dark-mode-toggle');
    if (desktopBtn && !pageHasOwnThemeScript && !desktopBtn.dataset.vptShellBound) {
      desktopBtn.dataset.vptShellBound = '1';
      desktopBtn.addEventListener('click', toggleHandler);
    }

    const mobileBtn = document.getElementById('mobile-dark-mode-toggle');
    if (mobileBtn && !mobileBtn.dataset.vptShellBound) {
      mobileBtn.dataset.vptShellBound = '1';
      mobileBtn.addEventListener('click', toggleHandler);
    }
  }

  function initMobileNav() {
    const toggleBtn =
      document.getElementById('mobile-nav-toggle-btn') ||
      document.getElementById('btn-mobile-nav-toggle');
    const drawer = document.getElementById('mobile-nav-drawer');
    const closeBtn = document.getElementById('btn-close-mobile-drawer');

    if (toggleBtn && drawer && !toggleBtn.dataset.vptShellBound) {
      toggleBtn.dataset.vptShellBound = '1';
      toggleBtn.addEventListener('click', function () {
        const isHidden = drawer.classList.toggle('hidden');
        toggleBtn.setAttribute('aria-expanded', isHidden ? 'false' : 'true');
      });
    }

    if (closeBtn && drawer && !closeBtn.dataset.vptShellBound) {
      closeBtn.dataset.vptShellBound = '1';
      closeBtn.addEventListener('click', function () {
        drawer.classList.add('hidden');
        if (toggleBtn) toggleBtn.setAttribute('aria-expanded', 'false');
      });
    }

    document.addEventListener('keydown', function (e) {
      if (e.key === 'Escape' && drawer && !drawer.classList.contains('hidden')) {
        drawer.classList.add('hidden');
        if (toggleBtn) {
          toggleBtn.setAttribute('aria-expanded', 'false');
          toggleBtn.focus();
        }
      }
    });

    const accordionTriggers = document.querySelectorAll('.nav-mobile-accordion-trigger');
    accordionTriggers.forEach(function (trigger) {
      if (trigger.dataset.vptShellBound) return;
      trigger.dataset.vptShellBound = '1';
      if (!trigger.hasAttribute('aria-expanded')) {
        const initParent = trigger.closest('.nav-mobile-accordion');
        trigger.setAttribute('aria-expanded', initParent && initParent.classList.contains('is-expanded') ? 'true' : 'false');
      }
      trigger.addEventListener('click', function () {
        const parent = trigger.closest('.nav-mobile-accordion');
        if (parent) {
          const expanded = parent.classList.toggle('is-expanded');
          trigger.setAttribute('aria-expanded', expanded ? 'true' : 'false');
        }
      });
    });

    const cascataButtons = document.querySelectorAll('.nav-cascata > button');
    cascataButtons.forEach(function (btn) {
      if (btn.dataset.vptShellBound) return;
      btn.dataset.vptShellBound = '1';
      btn.addEventListener('click', function (e) {
        e.stopPropagation();
        const wrapper = btn.closest('.nav-cascata');
        if (!wrapper) return;
        const isOpen = wrapper.classList.toggle('is-open');
        btn.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
      });
    });

    document.addEventListener('click', function (e) {
      document.querySelectorAll('.nav-cascata.is-open').forEach(function (openEl) {
        if (!openEl.contains(e.target)) {
          openEl.classList.remove('is-open');
          const b = openEl.querySelector('button');
          if (b) b.setAttribute('aria-expanded', 'false');
        }
      });
    });
  }

  function initIcons() {
    if (window.lucide && typeof window.lucide.createIcons === 'function') {
      window.lucide.createIcons();
    }
  }

  function applyPersistedFontSize() {
    try {
      const saved = localStorage.getItem('vocepodetudo_fontsize');
      const fontSizes = ['font-size-small', 'font-size-normal', 'font-size-large', 'font-size-xlarge'];
      const idx = saved !== null ? parseInt(saved, 10) : 1;
      const cls = fontSizes[idx] || 'font-size-normal';
      fontSizes.forEach(c => document.documentElement.classList.remove(c));
      document.documentElement.classList.add(cls);
    } catch (e) {}
  }

  function init() {
    applyPersistedFontSize();
    initDarkMode();
    initMobileNav();
    initIcons();
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', init);
  } else {
    init();
  }
})();
