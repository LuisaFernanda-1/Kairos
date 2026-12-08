{{-- Estilos de los listados de Cartera de Clientes y Cartera de Proveedores (mismo diseño en ambas). --}}
<style>
.row-vencido { background:#fff5f5 !important; }
.row-vencido:hover { background:#ffe8e8 !important; }
.vencido-text { color:#e74c3c; font-size:0.8rem; font-weight:600; white-space:nowrap; }
.fecha-text { color:#6c757d; font-size:0.8rem; white-space:nowrap; }
.abonado-badge { background:rgba(39,174,96,0.12); color:#27ae60; padding:0.25rem 0.6rem; border-radius:5px; font-weight:700; font-size:0.8rem; white-space:nowrap; }
.saldo-badge { background:rgba(231,76,60,0.12); color:#e74c3c; padding:0.25rem 0.6rem; border-radius:5px; font-weight:700; font-size:0.8rem; white-space:nowrap; }
.saldo-badge.saldo-cero { background:rgba(39,174,96,0.12); }
.cartera-ref { display:block; margin-top:.3rem; color:#9ca3af; font-size:.68rem; font-weight:600; white-space:nowrap; }
.entity-cell { display:flex; align-items:center; gap:0.5rem; }
.entity-cell i { color:#cfa63b; }
.entity-cell span { font-weight:600; color:#2c3e50; line-height:1.25; }
.progress-wrap { display:flex; flex-direction:column; gap:0.2rem; }
.progress-wrap small { font-size:0.7rem; color:#6c757d; }
/* Progreso con los colores del estado: rojo pendiente, dorado parcial, verde pagado. */
.progress-pendiente { background:#e74c3c; }
.progress-parcial   { background:linear-gradient(90deg,#cfa63b,#e0bf6b); }
.progress-pagado    { background:#27ae60; }
/* 9 columnas: celdas compactas para que quepan sin scroll horizontal en pantallas de 1366px. */
.data-card table.tabla-cartera thead th { padding:.7rem .5rem; letter-spacing:.3px; font-size:.66rem; }
.data-card table.tabla-cartera tbody td { padding:.7rem .5rem; }
.data-card table.tabla-cartera .th-content { gap:.25rem; }
</style>
