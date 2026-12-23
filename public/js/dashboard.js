(() => {
  const dashboard = document.querySelector('.compras-dashboard');
  const input = document.querySelector('#compras-search');
  const table = document.querySelector('#compras-table');
  const counter = document.querySelector('#compras-visible-count');
  const empty = document.querySelector('#compras-no-search');
  const form = document.querySelector('#compras-filters');

  const sizeDashboard = () => {
    if (!dashboard) return;
    if (window.matchMedia('(min-width: 768px) and (min-height: 900px)').matches) {
      const top = dashboard.getBoundingClientRect().top;
      dashboard.style.height = `${Math.max(680, window.innerHeight - top - 12)}px`;
    } else {
      dashboard.style.height = '';
    }
  };
  sizeDashboard();
  window.addEventListener('resize', sizeDashboard, { passive: true });

  if (form) {
    const competence = form.querySelector('[name="competencia"]');
    const start = form.querySelector('[name="data_inicio"]');
    const end = form.querySelector('[name="data_fim"]');
    const appStart = form.querySelector('[name="data_aprovacao_inicio"]');
    const appEnd = form.querySelector('[name="data_aprovacao_fim"]');

    const onDateInput = (e) => {
      const hasSpecificDate = Boolean(start?.value || end?.value || appStart?.value || appEnd?.value);
      if (hasSpecificDate && competence && e?.target !== competence) {
        competence.value = '';
      }
    };

    [start, end, appStart, appEnd].forEach((el) => {
      el?.addEventListener('input', onDateInput);
      el?.addEventListener('change', onDateInput);
    });

    competence?.addEventListener('change', () => {
      if (competence.value) {
        if (start) start.value = '';
        if (end) end.value = '';
        if (appStart) appStart.value = '';
        if (appEnd) appEnd.value = '';
      }
    });
  }

  if (!input || !table) return;
  const rows = [...table.querySelectorAll('tbody .compras-row')];
  const normalize = (value) => value.normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase();
  const filter = () => {
    const needle = normalize(input.value.trim());
    let visible = 0;
    rows.forEach((row) => {
      const show = needle === '' || normalize(row.textContent || '').includes(needle);
      row.hidden = !show;
      if (show) visible += 1;
    });
    if (counter) counter.textContent = String(visible);
    if (empty) empty.hidden = visible > 0 || rows.length === 0;
  };
  input.addEventListener('input', filter);
})();
