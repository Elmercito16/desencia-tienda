{{-- Estilos compartidos de los reportes del panel (Reporte de ventas, Estadísticas del test). Clases "sr-…" --}}
<style>
    .sr { display: grid; gap: 1.5rem; grid-template-columns: minmax(0, 1fr); }
    /* Que ninguna tabla o gráfico ensanche la página (en celular) */
    .sr > *, .sr-cols > *, .sr-cols3 > * { min-width: 0; }
    @media (max-width: 640px) {
        .sr-bar .sr-select { min-width: 0; flex: 1 1 10rem; }
        .sr-kpis { grid-template-columns: repeat(2, minmax(0, 1fr)); gap: .6rem; }
        .sr-kpi { padding: .8rem; }
        .sr-kpi__value { font-size: 1.2rem; }
        .sr-chart--months { gap: .25rem; }
        .sr-chart--months .sr-chart__col:nth-child(even) .sr-chart__x, .sr-chart--months .sr-chart__val { visibility: hidden; }
        .sr-table { font-size: .8rem; }
        .sr-table th, .sr-table td { padding: .45rem .35rem; }
    }
    .sr-bar { display: flex; flex-wrap: wrap; align-items: center; gap: .75rem 1rem; }
    .sr-bar label { font-weight: 600; font-size: .9rem; }
    .sr-bar .sr-select { min-width: 14rem; }
    .sr-note { font-size: .8rem; color: var(--gray-500); }
    .sr-kpis { display: grid; gap: 1rem; grid-template-columns: repeat(auto-fit, minmax(190px, 1fr)); }
    .sr-kpi { border: 1px solid var(--gray-200); border-radius: .75rem; padding: 1rem 1.1rem; background: #fff; }
    .dark .sr-kpi { background: var(--gray-900); border-color: var(--gray-800); }
    .sr-kpi__label { font-size: .8rem; color: var(--gray-500); margin: 0; }
    .sr-kpi__value { font-size: 1.55rem; font-weight: 700; margin: .25rem 0 .2rem; letter-spacing: -.01em; }
    .sr-kpi__sub { font-size: .78rem; color: var(--gray-500); margin: 0; }
    .sr-kpi--profit { border-color: var(--primary-400); }
    .sr-change { font-weight: 600; font-size: .78rem; }
    .sr-change.is-up { color: var(--success-600, #16a34a); }
    .sr-change.is-down { color: var(--danger-600, #dc2626); }
    .sr-cols { display: grid; gap: 1.5rem; grid-template-columns: minmax(0, 3fr) minmax(0, 2fr); }
    .sr-cols3 { display: grid; gap: 1.5rem; grid-template-columns: repeat(3, minmax(0, 1fr)); }
    @media (max-width: 1100px) { .sr-cols, .sr-cols3 { grid-template-columns: minmax(0, 1fr); } }
    .sr-chart { display: flex; align-items: flex-end; gap: 3px; height: 190px; padding-top: 1.2rem; }
    .sr-chart__col { flex: 1 1 0; display: flex; flex-direction: column; align-items: center; justify-content: flex-end; height: 100%; min-width: 0; position: relative; }
    .sr-chart__bar { width: 100%; max-width: 46px; background: var(--primary-400); border-radius: 4px 4px 0 0; min-height: 2px; transition: background .15s; }
    .sr-chart__bar.is-zero { background: var(--gray-200); }
    .dark .sr-chart__bar.is-zero { background: var(--gray-700); }
    .sr-chart__col:hover .sr-chart__bar { background: var(--primary-600); }
    .sr-chart__x { font-size: .65rem; color: var(--gray-500); margin-top: .3rem; white-space: nowrap; }
    .sr-chart__val { font-size: .65rem; color: var(--gray-600); position: absolute; top: -1.05rem; white-space: nowrap; }
    .dark .sr-chart__val { color: var(--gray-300); }
    .sr-chart--months { height: 220px; gap: .6rem; }
    .sr-chart--months .sr-chart__x { font-size: .72rem; }
    .sr-chart--months .sr-chart__val { font-size: .68rem; }
    .sr-chart__col.is-current .sr-chart__bar { background: var(--primary-600); }
    .sr-table { width: 100%; border-collapse: collapse; font-size: .875rem; }
    .sr-table th { text-align: left; font-weight: 600; font-size: .75rem; color: var(--gray-500); padding: .5rem .6rem; border-bottom: 1px solid var(--gray-200); white-space: nowrap; }
    .sr-table td { padding: .55rem .6rem; border-bottom: 1px solid var(--gray-100); vertical-align: top; }
    .dark .sr-table th { border-color: var(--gray-700); }
    .dark .sr-table td { border-color: var(--gray-800); }
    .sr-table .num { text-align: right; white-space: nowrap; font-variant-numeric: tabular-nums; }
    .sr-table tr.is-total td { font-weight: 700; border-top: 2px solid var(--gray-300); border-bottom: 0; }
    .sr-table tr.is-sub td { color: var(--gray-500); }
    .sr-muted { color: var(--gray-500); }
    .sr-tag { display: inline-block; font-size: .68rem; padding: .05rem .45rem; border-radius: 999px; background: var(--gray-100); color: var(--gray-600); margin-left: .3rem; }
    .dark .sr-tag { background: var(--gray-800); color: var(--gray-300); }
    .sr-tag--warn { background: #fef3c7; color: #92400e; }
    .sr-share { display: flex; align-items: center; gap: .5rem; }
    .sr-share__track { flex: 1; height: 6px; background: var(--gray-100); border-radius: 3px; overflow: hidden; min-width: 50px; }
    .dark .sr-share__track { background: var(--gray-800); }
    .sr-share__fill { height: 100%; background: var(--primary-400); }
    .sr-empty { text-align: center; padding: 2.5rem 1rem; color: var(--gray-500); }
    .sr-scroll { overflow-x: auto; }
</style>
