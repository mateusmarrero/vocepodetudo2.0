(function () {
  'use strict';

  const TRACK_SUBJECTS = {
    geral: [
      'Língua Portuguesa',
      'Raciocínio Lógico e Matemática',
      'Informática Básica',
      'Noções de Direito Constitucional',
      'Atualidades e Ética no Serviço Público'
    ],
    administrativa: [
      'Língua Portuguesa',
      'Direito Administrativo',
      'Direito Constitucional',
      'Administração Pública e Gestão',
      'Informática / Planilhas',
      'Raciocínio Lógico'
    ],
    fiscal: [
      'Direito Tributário',
      'Contabilidade Geral',
      'Direito Administrativo e Constitucional',
      'Língua Portuguesa',
      'Raciocínio Lógico e Estatística',
      'Auditoria e Análise de Dados'
    ],
    policial: [
      'Direito Penal e Processual Penal',
      'Direito Constitucional',
      'Direito Administrativo',
      'Legislação Especial / Trânsito',
      'Língua Portuguesa',
      'Informática e Raciocínio Lógico'
    ]
  };

  function renderCycle() {
    const hoursEl = document.getElementById('cycle-hours-select');
    const areaEl = document.getElementById('cycle-area-select');
    const outEl = document.getElementById('cycle-output');
    if (!hoursEl || !areaEl || !outEl) return;

    const hoursPerDay = Number(hoursEl.value) || 2;
    const area = areaEl.value || 'geral';
    const subjects = TRACK_SUBJECTS[area] || TRACK_SUBJECTS.geral;

    const totalWeeklyMinutes = hoursPerDay * 6 * 60; // 6 dias de estudo + 1 dia de simulado/descanso
    const theoryMin = Math.round(totalWeeklyMinutes * 0.5);
    const questionsMin = Math.round(totalWeeklyMinutes * 0.35);
    const reviewMin = totalWeeklyMinutes - theoryMin - questionsMin;

    const days = ['Segunda', 'Terça', 'Quarta', 'Quinta', 'Sexta', 'Sábado'];
    const scheduleHtml = days.map((day, idx) => {
      const s1 = subjects[idx % subjects.length];
      const s2 = subjects[(idx + 1) % subjects.length];
      return `
        <div class="p-3.5 rounded-xl bg-slate-50 dark:bg-slate-800/80 border border-slate-200 dark:border-slate-700 space-y-1">
          <div class="text-xs font-black text-[#002776] dark:text-blue-300 uppercase">${day}</div>
          <div class="text-xs font-bold text-slate-800 dark:text-white">${s1} <span class="text-slate-500 font-normal">(${Math.round((hoursPerDay * 60) * 0.55)} min teoria + questões)</span></div>
          <div class="text-xs text-slate-600 dark:text-slate-300">${s2} <span class="text-slate-500">(${Math.round((hoursPerDay * 60) * 0.45)} min prática + revisão)</span></div>
        </div>
      `;
    }).join('');

    outEl.innerHTML = `
      <div class="grid grid-cols-3 gap-3 text-center">
        <div class="p-3 rounded-xl bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800">
          <span class="text-[11px] font-bold text-[#00702a] dark:text-emerald-300 block">Teoria Base (50%)</span>
          <strong class="text-base font-black text-slate-900 dark:text-white tabular-nums">${(theoryMin / 60).toFixed(1)}h / sem</strong>
        </div>
        <div class="p-3 rounded-xl bg-blue-50 dark:bg-blue-950/40 border border-blue-200 dark:border-blue-800">
          <span class="text-[11px] font-bold text-[#002776] dark:text-blue-300 block">Questões (35%)</span>
          <strong class="text-base font-black text-slate-900 dark:text-white tabular-nums">${(questionsMin / 60).toFixed(1)}h / sem</strong>
        </div>
        <div class="p-3 rounded-xl bg-amber-50 dark:bg-amber-950/40 border border-amber-200 dark:border-amber-800">
          <span class="text-[11px] font-bold text-amber-800 dark:text-amber-300 block">Revisão (15%)</span>
          <strong class="text-base font-black text-slate-900 dark:text-white tabular-nums">${(reviewMin / 60).toFixed(1)}h / sem</strong>
        </div>
      </div>
      <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3 pt-2">
        ${scheduleHtml}
      </div>
      <p class="text-[11px] text-slate-500 dark:text-slate-400">Domingo sugerido para simulado curto (30 a 60 questões) ou descanso para consolidar a memória.</p>
    `;
  }

  function init() {
    const btn = document.getElementById('btn-generate-cycle');
    const hoursEl = document.getElementById('cycle-hours-select');
    const areaEl = document.getElementById('cycle-area-select');

    if (btn) btn.addEventListener('click', renderCycle);
    if (hoursEl) hoursEl.addEventListener('change', renderCycle);
    if (areaEl) areaEl.addEventListener('change', renderCycle);
    renderCycle();
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', init);
  } else {
    init();
  }
})();
