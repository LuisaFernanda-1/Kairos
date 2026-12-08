{{-- Estilos del PDF de factura. Los usan facturas/pdf (una factura) y facturas/pdf/lote (varias). --}}
* { margin:0; padding:0; box-sizing:border-box; }
body { font-family:'DejaVu Sans', sans-serif; font-size:10px; color:#1a1a1a; background:#fff; }

/* ── FRANJAS ── */
.stripe-gold  { height:5px; background:#cfa63b; }
.stripe-dark  { height:3px; background:#1a1d23; }

/* ── HEADER ── */
.header { background:#1a1d23; padding:16px 36px; display:table; width:100%; border-bottom:3px solid #cfa63b; }
.h-logo  { display:table-cell; width:22%; vertical-align:middle; text-align:center; }
.h-logo-frame { display:inline-block; border:2px solid #cfa63b; padding:7px; }
.h-logo-frame img { width:58px; height:58px; display:block; }
.h-empresa { display:table-cell; width:46%; vertical-align:middle; text-align:center; padding:0 14px; border-left:1px solid #2e3340; border-right:1px solid #2e3340; }
.h-marca { font-size:22px; font-weight:900; color:#fff; letter-spacing:6px; text-transform:uppercase; line-height:1; }
.h-marca span { color:#cfa63b; }
.h-subtitulo { font-size:7.5px; color:#cfa63b; letter-spacing:3px; text-transform:uppercase; margin-top:3px; }
.h-datos { font-size:8.5px; color:#9ca3af; margin-top:7px; line-height:1.7; }
.h-datos strong { color:#d1d5db; }
.h-doc { display:table-cell; width:32%; vertical-align:middle; text-align:center; padding-left:14px; }
.doc-tipo { font-size:8px; font-weight:900; text-transform:uppercase; letter-spacing:2px; color:#9ca3af; margin-bottom:5px; }
.doc-num-box { border:2px solid #cfa63b; padding:8px 10px; background:rgba(207,166,59,0.06); }
.doc-num-label { font-size:7px; color:#6b7280; text-transform:uppercase; letter-spacing:1.5px; }
.doc-num-val { font-size:20px; font-weight:900; color:#cfa63b; letter-spacing:2px; margin-top:2px; }
.doc-estado { margin-top:8px; }
.badge-pagado   { display:inline-block; background:#064e3b; color:#6ee7b7; border:1px solid #059669; padding:4px 14px; font-size:8px; font-weight:700; text-transform:uppercase; letter-spacing:1.5px; }
.badge-pendiente{ display:inline-block; background:#451a03; color:#fbbf24; border:1px solid #cfa63b; padding:4px 14px; font-size:8px; font-weight:700; text-transform:uppercase; letter-spacing:1.5px; }

/* ── EMISOR ── */
.emisor-bar { background:#f9f7f2; border-bottom:1px solid #e9e0cc; padding:7px 36px; display:table; width:100%; }
.emisor-label { display:table-cell; width:18%; font-size:7px; font-weight:900; color:#cfa63b; text-transform:uppercase; letter-spacing:1.5px; vertical-align:middle; }
.emisor-val   { display:table-cell; font-size:9px; color:#4b5563; vertical-align:middle; }
.emisor-resol { display:table-cell; text-align:right; font-size:7.5px; color:#9ca3af; vertical-align:middle; }
.emisor-resol strong { color:#4b5563; }

/* ── INFO SECTION ── */
.info-section { display:table; width:100%; border-bottom:1px solid #e5e7eb; }
.info-left  { display:table-cell; width:58%; padding:14px 36px; vertical-align:top; border-right:1px solid #e5e7eb; }
.info-right { display:table-cell; width:42%; padding:14px 24px; vertical-align:top; }
.info-title { font-size:7px; font-weight:900; text-transform:uppercase; letter-spacing:2.5px; color:#cfa63b; border-bottom:2px solid #f0e6c8; padding-bottom:5px; margin-bottom:10px; }
.info-row   { display:table; width:100%; margin-bottom:5px; }
.info-key   { display:table-cell; width:28%; font-size:8px; font-weight:700; color:#9ca3af; text-transform:uppercase; letter-spacing:0.5px; vertical-align:top; padding-top:1px; }
.info-val   { display:table-cell; font-size:10px; color:#111827; font-weight:600; }

/* ── BARRA CONDICION ── */
.cond-bar { background:#1a1d23; padding:9px 36px; display:table; width:100%; border-top:2px solid #cfa63b; border-bottom:2px solid #cfa63b; }
.cond-item { display:table-cell; color:#fff; text-align:center; padding:0 8px; border-right:1px solid #2e3340; }
.cond-item:last-child { border-right:none; }
.cond-lbl { color:#cfa63b; font-weight:700; text-transform:uppercase; letter-spacing:1px; font-size:7px; display:block; margin-bottom:2px; }
.cond-val { font-weight:600; font-size:9.5px; color:#f3f4f6; }

/* ── VENDEDOR ── */
.vendedor-bar { background:#fff; border-bottom:1px solid #f3f4f6; padding:8px 36px; display:table; width:100%; }
.v-icon  { display:table-cell; width:2%; vertical-align:middle; }
.v-label { display:table-cell; width:12%; font-size:7.5px; font-weight:900; color:#cfa63b; text-transform:uppercase; letter-spacing:1px; vertical-align:middle; }
.v-nombre { display:table-cell; font-size:10px; font-weight:700; color:#111827; vertical-align:middle; }
.v-contact { display:table-cell; font-size:8.5px; color:#6b7280; text-align:right; vertical-align:middle; }

/* ── TABLA ── */
.table-section { padding:14px 36px 0; }
.table-header-label { font-size:7px; font-weight:900; text-transform:uppercase; letter-spacing:2.5px; color:#cfa63b; margin-bottom:8px; padding-bottom:5px; border-bottom:1px solid #f0e6c8; }
table { width:100%; border-collapse:collapse; }
thead tr.th-dark { background:#1a1d23; }
thead th { padding:9px 8px; color:#fff; font-size:7.5px; font-weight:700; text-transform:uppercase; letter-spacing:0.8px; text-align:center; border:1px solid #2e3340; }
thead th.al { text-align:left; }
tr.gold-row td { height:2px; background:#cfa63b; padding:0; border:none; }
tbody tr:nth-child(odd)  { background:#fff; }
tbody tr:nth-child(even) { background:#f9fafb; }
tbody td { padding:8px 8px; font-size:9.5px; color:#374151; text-align:center; border:1px solid #f3f4f6; vertical-align:middle; }
tbody td.al    { text-align:left; font-weight:600; color:#111827; }
tbody td.money { font-weight:700; color:#111827; }

/* ── BOTTOM ── */
.bottom-section { display:table; width:100%; padding:14px 36px; }
.bottom-left  { display:table-cell; width:52%; vertical-align:top; padding-right:18px; }
.bottom-right { display:table-cell; width:48%; vertical-align:top; }

.letras-box { border-left:3px solid #cfa63b; background:#f9f7f2; padding:10px 12px; margin-bottom:10px; }
.letras-title { font-size:7px; font-weight:900; text-transform:uppercase; letter-spacing:1.5px; color:#cfa63b; margin-bottom:4px; }
.letras-val   { font-size:9.5px; color:#111827; font-weight:600; font-style:italic; line-height:1.5; }

.obs-box { border:1px solid #f3f4f6; background:#fafafa; padding:10px 12px; }
.obs-title { font-size:7px; font-weight:900; text-transform:uppercase; letter-spacing:1.5px; color:#9ca3af; margin-bottom:4px; }
.obs-val  { font-size:9px; color:#6b7280; line-height:1.5; }

.totales-table { width:100%; border-collapse:collapse; }
.totales-table td { padding:7px 12px; font-size:9.5px; border-bottom:1px solid #f3f4f6; }
.t-label { color:#6b7280; font-weight:600; text-transform:uppercase; font-size:8px; letter-spacing:0.5px; width:55%; }
.t-val   { text-align:right; font-weight:700; color:#111827; }
.totales-table tr.iva-row td { background:#fffbf0; }
.totales-table tr.total-final td { background:#1a1d23; border-bottom:none; padding:11px 12px; border-top:2px solid #cfa63b; }
.totales-table tr.total-final .t-label { color:#cfa63b; font-size:9px; font-weight:900; letter-spacing:1px; }
.totales-table tr.total-final .t-val   { color:#fff; font-size:15px; font-weight:900; }

/* ── FIRMAS ── */
.firmas-section { display:table; width:100%; padding:4px 70px 16px; border-top:1px solid #f3f4f6; }
.firma-cell   { display:table-cell; width:45%; text-align:center; }
.firma-spacer { display:table-cell; width:10%; }
.firma-line   { border-top:1px solid #9ca3af; width:85%; margin:44px auto 8px; }
.firma-titulo { font-size:8px; font-weight:700; text-transform:uppercase; letter-spacing:1.5px; color:#374151; }
.firma-sub    { font-size:8.5px; color:#9ca3af; margin-top:2px; }

/* ── FOOTER ── */
.footer { background:#1a1d23; padding:10px 36px; display:table; width:100%; border-top:2px solid #cfa63b; }
.footer-left  { display:table-cell; vertical-align:middle; }
.footer-right { display:table-cell; vertical-align:middle; text-align:right; }
.footer-brand { font-size:13px; font-weight:900; color:#fff; letter-spacing:4px; text-transform:uppercase; }
.footer-brand span { color:#cfa63b; }
.footer-slogan { font-size:7px; color:#4b5563; letter-spacing:1.5px; text-transform:uppercase; margin-top:2px; }
.footer-date { font-size:8px; color:#6b7280; }
.footer-ref  { font-size:7px; color:#374151; margin-top:2px; letter-spacing:1px; }
.stripe-bottom { height:4px; background:#cfa63b; }
