/**
 * Fonte única de verdade para rotulagem de certificado e tags de curso (Frontend JS)
 * Portal Você Pode Tudo — mantém paridade 1:1 com vptGetCourseCertMeta() em api/config.php.
 */
(function (root, factory) {
  if (typeof define === 'function' && define.amd) {
    define([], factory);
  } else if (typeof module === 'object' && module.exports) {
    module.exports = factory();
  } else {
    var api = factory();
    root.VPTCourseCert = api;
    root.getCourseCertMeta = api.getCourseCertMeta;
    root.getCourseCertStatus = api.getCourseCertStatus;
    root.filterCourseTags = api.filterCourseTags;
  }
})(typeof self !== 'undefined' ? self : this, function () {
  'use strict';

  function resolveCourseCertStatus(course) {
    if (!course || typeof course !== 'object') return 'none';
    if (course.certificateStatus === 'free' || course.certificateStatus === 'paid_optional' || course.certificateStatus === 'none') {
      return course.certificateStatus;
    }
    if (course.hasFreeCertificate) return 'free';
    var noteLower = String(course.certificateNote || '').toLowerCase();
    return (noteLower.includes('opcional') || noteLower.includes('pago') || noteLower.includes('cert. pago'))
      ? 'paid_optional'
      : 'none';
  }

  var CERT_META_MAP = {
    free: {
      status: 'free',
      hasFreeCertificate: true,
      badgeLabel: 'Certificado Gratuito',
      pageBadgeLabel: 'Certificado Gratuito Incluso',
      shortLabel: 'Gratuito incluso',
      cardCostLabel: '100% Gratuito',
      defaultNote: 'Certificado gratuito incluso',
      badgeClasses: 'bg-emerald-100 text-[#00702a] border border-emerald-300 font-bold',
      badgeTextClass: 'text-[#00702a]',
      badgeIcon: 'check-circle-2',
      shareCertText: ' e certificado grátis',
      shareSentence: 'curso gratuito com certificado'
    },
    paid_optional: {
      status: 'paid_optional',
      hasFreeCertificate: false,
      badgeLabel: 'Aulas Grátis • Cert. Pago',
      pageBadgeLabel: 'Aulas grátis • Cert. pago',
      shortLabel: 'Aulas grátis • Cert. pago',
      cardCostLabel: 'Aulas grátis • Cert. pago',
      defaultNote: 'Aulas gratuitas • Certificado opcional pago na plataforma',
      badgeClasses: 'bg-amber-100 text-amber-900 border border-amber-300 font-semibold',
      badgeTextClass: 'text-amber-800',
      badgeIcon: 'info',
      shareCertText: ' (aulas grátis • cert. pago opcional)',
      shareSentence: 'curso com aulas grátis e certificado opcional pago'
    },
    none: {
      status: 'none',
      hasFreeCertificate: false,
      badgeLabel: 'Sem Certificado (Ouvinte)',
      pageBadgeLabel: 'Sem Certificado (Modo Ouvinte)',
      shortLabel: 'Sem certificado (Ouvinte)',
      cardCostLabel: 'Sem Certificado (Ouvinte)',
      defaultNote: 'Sem certificado (modo ouvinte gratuito)',
      badgeClasses: 'bg-slate-100 text-slate-800 border border-slate-300 font-semibold',
      badgeTextClass: 'text-slate-700',
      badgeIcon: 'book-open',
      shareCertText: ' (aulas grátis em modo ouvinte, sem certificado)',
      shareSentence: 'curso em modo ouvinte com aulas gratuitas'
    }
  };

  function getCourseCertMeta(course) {
    var status = resolveCourseCertStatus(course);
    return CERT_META_MAP[status] || CERT_META_MAP.none;
  }

  function getCourseCertStatus(course) {
    return getCourseCertMeta(course).status;
  }

  function filterCourseTags(tags) {
    if (!Array.isArray(tags)) return [];
    return tags
      .map(function (t) {
        var s = String(t || '').trim();
        return /^outros$/i.test(s) ? 'Geral' : s;
      })
      .filter(function (t) {
        if (!t) return false;
        if (/^oficial$/i.test(t)) return false;
        if (/certificado\s+oficial/i.test(t)) return false;
        return true;
      });
  }

  function buildCertBadgeHtml(course) {
    var meta = getCourseCertMeta(course);
    return '<span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] ' + meta.badgeClasses + '">' +
      '<i data-lucide="' + meta.badgeIcon + '" class="w-3.5 h-3.5"></i>' +
      meta.badgeLabel +
      '</span>';
  }

  function hasFreeWord(title) {
    return /\b(gr[aá]tis|gratuit[ao]s?)\b/i.test(String(title || ''));
  }

  function formatCourseTabTitle(course) {
    var meta = getCourseCertMeta(course);
    var rawTitle = String((course && course.title) || 'Curso').trim();
    var providerTag = String((course && (course.providerTag || course.provider)) || 'Instituição').trim();
    var alreadyHasFree = hasFreeWord(rawTitle);

    if (meta.status === 'free') {
      return (alreadyHasFree ? rawTitle : rawTitle + ' Grátis') + ' | ' + providerTag + ' — Você Pode Tudo';
    }
    if (meta.status === 'paid_optional') {
      var basePaid = rawTitle.replace(/\s+(?:gr[aá]tis|gratuit[ao]s?)$/i, '').trim() || rawTitle;
      return basePaid + ' — Aulas grátis • Cert. pago | ' + providerTag + ' — Você Pode Tudo';
    }
    if (alreadyHasFree) {
      return rawTitle + ' (Modo Ouvinte) | ' + providerTag + ' — Você Pode Tudo';
    }
    return rawTitle + ' — Aulas grátis (Modo Ouvinte) | ' + providerTag + ' — Você Pode Tudo';
  }

  function formatCourseMetaDescription(course) {
    var meta = getCourseCertMeta(course);
    var title = String((course && course.title) || 'Curso').trim();
    var provider = String((course && course.provider) || 'Instituição').trim();
    var workload = Number((course && course.workloadHours) || 20);
    if (meta.status === 'free') {
      return 'Curso ' + title + ' com ' + workload + 'h ministrado por ' + provider + '. Aulas e certificado gratuitos na instituição. Veja pré-requisitos e acesse a plataforma.';
    }
    if (meta.status === 'paid_optional') {
      return 'Curso ' + title + ' (' + workload + 'h) ministrado por ' + provider + '. Aulas grátis • Cert. pago (emissão opcional na plataforma). Veja pré-requisitos e acesse a instituição.';
    }
    return 'Curso ' + title + ' (' + workload + 'h) ministrado por ' + provider + '. Aulas gratuitas em modo ouvinte, sem emissão de certificado. Veja detalhes e acesse a plataforma.';
  }

  return {
    getCourseCertMeta: getCourseCertMeta,
    getCourseCertStatus: getCourseCertStatus,
    filterCourseTags: filterCourseTags,
    buildCertBadgeHtml: buildCertBadgeHtml,
    formatCourseTabTitle: formatCourseTabTitle,
    formatCourseMetaDescription: formatCourseMetaDescription
  };
});
