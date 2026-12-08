@extends('layouts.app')

@section('content')
<div class="content-wrapper">
<div class="home-wrapper">

    {{-- ── ALERTA STOCK BAJO ── --}}
    @if($productosStockBajo->count() > 0)
    <div class="stock-alert-bar">
        <div class="stock-alert-left">
            <div class="stock-alert-icon"><i class="fas fa-exclamation-triangle"></i></div>
            <div>
                <strong>{{ $productosStockBajo->count() }} producto{{ $productosStockBajo->count() > 1 ? 's' : '' }} con stock bajo</strong>
                <div class="stock-alert-chips">
                    @foreach($productosStockBajo->take(4) as $p)
                    <a href="{{ route('productos.show', $p->id) }}" class="stock-chip">
                        {{ Str::limit($p->nombre, 20) }}
                        <span class="stock-chip-num">{{ $p->stockActual }}/{{ $p->stockMinimo }}</span>
                    </a>
                    @endforeach
                    @if($productosStockBajo->count() > 4)
                        <span class="stock-chip-more">+{{ $productosStockBajo->count() - 4 }} más</span>
                    @endif
                </div>
            </div>
        </div>
        <a href="{{ route('productos.index') }}" class="stock-alert-btn">Revisar <i class="fas fa-arrow-right ml-1"></i></a>
    </div>
    @endif

    {{-- ── BIENVENIDA ── --}}
    <div class="home-header">
        <div class="home-header-left">
            <h1 class="home-title">Bienvenido, <span class="home-title-name">{{ Auth::user()->name }}</span></h1>
            <p class="home-date"><i class="far fa-calendar-alt mr-1"></i>{{ now()->locale('es')->isoFormat('dddd, D [de] MMMM [de] YYYY') }}</p>
        </div>
        <div class="home-header-right">
            <div class="home-status-pill"><span class="home-status-dot"></span>Sistema Operativo</div>
        </div>
    </div>

    {{-- ── KPI CARDS ── --}}
    <div class="kpi-grid">
        <a href="{{ route('clientes.index') }}" class="kpi-card kpi-indigo">
            <div class="kpi-icon"><i class="fas fa-users"></i></div>
            <div class="kpi-body">
                <div class="kpi-num">{{ $clientes }}</div>
                <div class="kpi-label">Clientes</div>
            </div>
            <i class="fas fa-arrow-right kpi-arrow"></i>
        </a>
        <a href="{{ route('proveedores.index') }}" class="kpi-card kpi-teal">
            <div class="kpi-icon"><i class="fas fa-truck"></i></div>
            <div class="kpi-body">
                <div class="kpi-num">{{ $proveedores }}</div>
                <div class="kpi-label">Proveedores</div>
            </div>
            <i class="fas fa-arrow-right kpi-arrow"></i>
        </a>
        <a href="{{ route('productos.index') }}" class="kpi-card kpi-amber">
            <div class="kpi-icon"><i class="fas fa-boxes"></i></div>
            <div class="kpi-body">
                <div class="kpi-num">{{ $productos }}</div>
                <div class="kpi-label">Productos</div>
            </div>
            <i class="fas fa-arrow-right kpi-arrow"></i>
        </a>
        <a href="{{ route('facturas.index') }}" class="kpi-card kpi-violet">
            <div class="kpi-icon"><i class="fas fa-file-invoice-dollar"></i></div>
            <div class="kpi-body">
                <div class="kpi-num">{{ $facturas }}</div>
                <div class="kpi-label">Facturas</div>
            </div>
            <i class="fas fa-arrow-right kpi-arrow"></i>
        </a>
        <a href="{{ route('compras.index') }}" class="kpi-card kpi-rose">
            <div class="kpi-icon"><i class="fas fa-shopping-cart"></i></div>
            <div class="kpi-body">
                <div class="kpi-num">{{ $compras }}</div>
                <div class="kpi-label">Compras</div>
            </div>
            <i class="fas fa-arrow-right kpi-arrow"></i>
        </a>
        <a href="{{ route('vendedores.index') }}" class="kpi-card kpi-sky">
            <div class="kpi-icon"><i class="fas fa-user-tie"></i></div>
            <div class="kpi-body">
                <div class="kpi-num">{{ $vendedores }}</div>
                <div class="kpi-label">Vendedores</div>
            </div>
            <i class="fas fa-arrow-right kpi-arrow"></i>
        </a>
    </div>

    {{-- ── FILA MEDIA: CARTERA + ACCIONES RÁPIDAS ── --}}
    <div class="home-mid-grid">

        {{-- Cartera --}}
        <div class="home-panel">
            <div class="panel-header"><i class="fas fa-wallet"></i> Cartera Financiera</div>
            <div class="cartera-row">
                <a href="{{ route('carteraClientes.index') }}" class="cartera-card cartera-green">
                    <div class="cartera-icon"><i class="fas fa-arrow-down"></i></div>
                    <div>
                        <div class="cartera-num">{{ $carteraClientes }}</div>
                        <div class="cartera-lbl">Cuentas por Cobrar</div>
                    </div>
                </a>
                <a href="{{ route('carteraProveedores.index') }}" class="cartera-card cartera-red">
                    <div class="cartera-icon"><i class="fas fa-arrow-up"></i></div>
                    <div>
                        <div class="cartera-num">{{ $carteraProveedores }}</div>
                        <div class="cartera-lbl">Cuentas por Pagar</div>
                    </div>
                </a>
                @if($carteraVencidaCount > 0)
                <a href="{{ route('carteraClientes.index') }}" class="cartera-card cartera-orange">
                    <div class="cartera-icon"><i class="fas fa-exclamation-circle"></i></div>
                    <div>
                        <div class="cartera-num" style="font-size:1.1rem;">${{ number_format($carteraVencidaMonto, 0, ',', '.') }}</div>
                        <div class="cartera-lbl">Cartera Vencida ({{ $carteraVencidaCount }})</div>
                    </div>
                </a>
                @endif
            </div>
        </div>

        {{-- Acciones rápidas --}}
        <div class="home-panel">
            <div class="panel-header"><i class="fas fa-bolt"></i> Acciones Rápidas</div>
            <div class="quick-actions-grid">
                <a href="{{ route('facturas.create') }}" class="quick-action">
                    <div class="qa-ico qa-violet"><i class="fas fa-file-invoice-dollar"></i></div>
                    <span>Nueva Factura</span>
                </a>
                <a href="{{ route('compras.create') }}" class="quick-action">
                    <div class="qa-ico qa-rose"><i class="fas fa-shopping-cart"></i></div>
                    <span>Nueva Compra</span>
                </a>
                <a href="{{ route('productos.create') }}" class="quick-action">
                    <div class="qa-ico qa-gold"><i class="fas fa-box"></i></div>
                    <span>Nuevo Producto</span>
                </a>
                <a href="{{ route('clientes.create') }}" class="quick-action">
                    <div class="qa-ico qa-indigo"><i class="fas fa-user-plus"></i></div>
                    <span>Nuevo Cliente</span>
                </a>
                <a href="{{ route('movimientos.index') }}" class="quick-action">
                    <div class="qa-ico qa-gray"><i class="fas fa-history"></i></div>
                    <span>Movimientos</span>
                </a>
                <a href="{{ route('proveedores.create') }}" class="quick-action">
                    <div class="qa-ico qa-teal"><i class="fas fa-truck"></i></div>
                    <span>Nuevo Proveedor</span>
                </a>
            </div>
        </div>

    </div>

    {{-- ── GRÁFICAS ── --}}
    <div class="panel-header-section"><i class="fas fa-chart-bar"></i> Análisis</div>

    {{-- Fila 1: Ventas (ancho) + Cartera (compacto) --}}
    <div class="charts-row-top">
        <div class="home-panel">
            <div class="panel-header"><i class="fas fa-chart-line"></i> Ventas Últimos 6 Meses</div>
            <div class="chart-box chart-box-tall">
                <canvas id="chartVentas"></canvas>
            </div>
        </div>
        <div class="home-panel">
            <div class="panel-header"><i class="fas fa-chart-pie"></i> Estado Cartera Clientes</div>
            <div class="chart-box chart-box-tall">
                <canvas id="chartCartera"></canvas>
            </div>
        </div>
    </div>

    {{-- Fila 2: Top productos + Stock bajo --}}
    <div class="charts-row-bottom">
        <div class="home-panel">
            <div class="panel-header"><i class="fas fa-trophy"></i> Top 5 Productos Vendidos</div>
            <div class="chart-box chart-box-medium">
                <canvas id="chartTopProductos"></canvas>
            </div>
        </div>
        <div class="home-panel">
            <div class="panel-header panel-header-alerta"><i class="fas fa-exclamation-triangle"></i> Stock Bajo</div>
            @if($productosStockBajo->count() > 0)
                <div class="stock-list">
                    @foreach($productosStockBajo->take(6) as $p)
                    @php $pct = $p->stockMinimo > 0 ? min(100, round(($p->stockActual / $p->stockMinimo) * 100)) : 0; @endphp
                    <div class="stock-row">
                        <div class="stock-row-info">
                            <span class="stock-row-name">{{ Str::limit($p->nombre, 26) }}</span>
                            <span class="stock-row-nums" style="color:#f43f5e;">{{ $p->stockActual }}/{{ $p->stockMinimo }}</span>
                        </div>
                        <div class="stock-bar-wrap">
                            <div class="stock-bar-bg">
                                <div class="stock-bar-fill {{ $pct == 0 ? 'fill-zero' : ($pct < 50 ? 'fill-low' : 'fill-med') }}"
                                     style="width:{{ max(3,$pct) }}%"></div>
                            </div>
                        </div>
                    </div>
                    @endforeach
                </div>
                @if($productosStockBajo->count() > 6)
                <a href="{{ route('productos.index') }}" class="stock-ver-mas">Ver {{ $productosStockBajo->count() - 6 }} más →</a>
                @endif
            @else
                <div class="stock-ok"><i class="fas fa-check-circle"></i>Inventario en buen estado</div>
            @endif
        </div>
    </div>

</div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const gold = '#cfa63b', goldAlpha = 'rgba(207,166,59,0.12)';

    const chartOpts = { responsive: true, maintainAspectRatio: false };

    // Ventas por mes
    new Chart(document.getElementById('chartVentas'), {
        type: 'line',
        data: {
            labels: {!! json_encode($mesesLabels) !!},
            datasets: [{
                label: 'Ventas ($)',
                data: {!! json_encode($mesesData) !!},
                borderColor: gold, backgroundColor: goldAlpha,
                borderWidth: 2.5, pointBackgroundColor: gold,
                pointRadius: 4, fill: true, tension: 0.4,
            }]
        },
        options: { ...chartOpts,
            plugins: { legend: { display: false } },
            scales: {
                y: { beginAtZero: true, ticks: { callback: v => '$' + v.toLocaleString('es'), font: { family: 'Inter', size: 11 } } },
                x: { ticks: { font: { family: 'Inter', size: 11 } } }
            }
        }
    });

    // Cartera doughnut
    new Chart(document.getElementById('chartCartera'), {
        type: 'doughnut',
        data: {
            labels: ['Pendiente', 'Pagado'],
            datasets: [{ data: [{{ $carteraClientePendiente }}, {{ $carteraClientePagado }}], backgroundColor: ['#f43f5e','#10b981'], borderWidth: 0 }]
        },
        options: { ...chartOpts, cutout: '68%',
            plugins: { legend: { position: 'bottom', labels: { font: { family: 'Inter', size: 11 }, padding: 10 } },
                tooltip: { callbacks: { label: ctx => ' $' + ctx.parsed.toLocaleString('es') } } } }
    });

    // Top productos
    const topNombres = {!! json_encode($topProductos->map(fn($t) => Str::limit($t->producto->nombre ?? '?', 16))) !!};
    const topCantidades = {!! json_encode($topProductos->pluck('total_vendido')) !!};
    new Chart(document.getElementById('chartTopProductos'), {
        type: 'bar',
        data: {
            labels: topNombres,
            datasets: [{ label: 'Unidades', data: topCantidades,
                backgroundColor: ['#6366f1','#cfa63b','#10b981','#f43f5e','#3b82f6'], borderRadius: 6 }]
        },
        options: { ...chartOpts, indexAxis: 'y',
            plugins: { legend: { display: false } },
            scales: {
                x: { beginAtZero: true, ticks: { font: { family: 'Inter', size: 11 } } },
                y: { ticks: { font: { family: 'Inter', size: 11 } } }
            }
        }
    });
});
</script>

<style>
.home-wrapper { padding: 1.5rem; width: 100%; }

/* ── STOCK ALERT BAR ── */
.stock-alert-bar {
    display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: .75rem;
    background: #fff1f2; border: 1px solid #fecdd3; border-left: 4px solid #f43f5e;
    border-radius: 12px; padding: .9rem 1.25rem; margin-bottom: 1.25rem;
}
.stock-alert-left { display: flex; align-items: flex-start; gap: .75rem; }
.stock-alert-icon { width: 36px; height: 36px; background: rgba(244,63,94,.12); border-radius: 9px; display: flex; align-items: center; justify-content: center; color: #f43f5e; font-size: 1rem; flex-shrink: 0; }
.stock-alert-bar strong { font-size: .88rem; color: #9f1239; display: block; margin-bottom: .35rem; }
.stock-alert-chips { display: flex; flex-wrap: wrap; gap: .35rem; }
.stock-chip { background: white; border: 1px solid #fecdd3; border-radius: 20px; padding: .2rem .7rem; font-size: .75rem; color: #be123c; font-weight: 600; text-decoration: none; display: inline-flex; align-items: center; gap: .3rem; transition: all .15s; }
.stock-chip:hover { background: #f43f5e; color: white; border-color: #f43f5e; text-decoration: none; }
.stock-chip-num { font-size: .7rem; opacity: .75; }
.stock-chip-more { font-size: .75rem; color: #f43f5e; font-weight: 700; align-self: center; }
.stock-alert-btn { background: #f43f5e; color: white; border-radius: 8px; padding: .45rem 1rem; font-size: .8rem; font-weight: 600; text-decoration: none; white-space: nowrap; transition: background .2s; }
.stock-alert-btn:hover { background: #e11d48; color: white; text-decoration: none; }

/* ── HEADER ── */
.home-header { display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 1rem; margin-bottom: 1.5rem; }
.home-title { font-size: 1.7rem; font-weight: 800; color: #111827; margin: 0; letter-spacing: -.4px; }
.home-title-name { color: #cfa63b; }
.home-date { color: #6b7280; font-size: .88rem; margin: .25rem 0 0; }
.home-date i { color: #cfa63b; }
.home-status-pill { background: #ecfdf5; border: 1px solid #a7f3d0; color: #065f46; font-size: .78rem; font-weight: 600; padding: .4rem .9rem; border-radius: 20px; display: flex; align-items: center; gap: .4rem; }
.home-status-dot { width: 7px; height: 7px; background: #10b981; border-radius: 50%; animation: pulse 2s infinite; }
@keyframes pulse { 0%,100% { opacity:1; } 50% { opacity:.4; } }

/* ── KPI GRID ── */
.kpi-grid { display: grid; grid-template-columns: repeat(6, 1fr); gap: 1rem; margin-bottom: 1.25rem; }
@media (max-width:1200px) { .kpi-grid { grid-template-columns: repeat(3,1fr); } }
@media (max-width:640px)  { .kpi-grid { grid-template-columns: repeat(2,1fr); } }

.kpi-card {
    background: white; border-radius: 14px; padding: 1.25rem 1rem;
    display: flex; align-items: center; gap: .9rem;
    box-shadow: 0 1px 3px rgba(0,0,0,.06), 0 4px 12px rgba(0,0,0,.05);
    text-decoration: none; transition: all .2s; position: relative; overflow: hidden;
    border-top: 3px solid transparent;
}
.kpi-card:hover { transform: translateY(-3px); box-shadow: 0 8px 24px rgba(0,0,0,.1); text-decoration: none; }
.kpi-indigo { border-top-color: #6366f1; }
.kpi-teal   { border-top-color: #10b981; }
.kpi-amber  { border-top-color: #cfa63b; }
.kpi-violet { border-top-color: #8b5cf6; }
.kpi-rose   { border-top-color: #f43f5e; }
.kpi-sky    { border-top-color: #0ea5e9; }
.kpi-icon { width: 44px; height: 44px; border-radius: 11px; display: flex; align-items: center; justify-content: center; font-size: 1.2rem; flex-shrink: 0; }
.kpi-indigo .kpi-icon { background: rgba(99,102,241,.1);  color: #6366f1; }
.kpi-teal   .kpi-icon { background: rgba(16,185,129,.1);  color: #10b981; }
.kpi-amber  .kpi-icon { background: rgba(207,166,59,.12); color: #cfa63b; }
.kpi-violet .kpi-icon { background: rgba(139,92,246,.1);  color: #8b5cf6; }
.kpi-rose   .kpi-icon { background: rgba(244,63,94,.1);   color: #f43f5e; }
.kpi-sky    .kpi-icon { background: rgba(14,165,233,.1);  color: #0ea5e9; }
.kpi-num { font-size: 1.8rem; font-weight: 800; color: #111827; line-height: 1; }
.kpi-label { font-size: .78rem; color: #6b7280; font-weight: 500; margin-top: .15rem; }
.kpi-arrow { position: absolute; bottom: .9rem; right: .9rem; font-size: .7rem; color: #d1d5db; transition: all .2s; }
.kpi-card:hover .kpi-arrow { color: #9ca3af; transform: translateX(2px); }

/* ── PANELS ── */
.home-panel {
    background: white; border-radius: 14px; padding: 1.25rem 1.5rem;
    box-shadow: 0 1px 3px rgba(0,0,0,.06), 0 4px 12px rgba(0,0,0,.05);
}
.panel-header { font-size: .88rem; font-weight: 700; color: #374151; margin-bottom: 1.1rem; display: flex; align-items: center; gap: .4rem; }
.panel-header i { color: #cfa63b; }
.panel-header-alerta i { color: #f43f5e; }
.panel-header-section { font-size: .9rem; font-weight: 700; color: #111827; margin: 1.5rem 0 .9rem; padding-left: .9rem; border-left: 3px solid #cfa63b; display: flex; align-items: center; gap: .4rem; }
.panel-header-section i { color: #cfa63b; }

/* ── MID GRID ── */
.home-mid-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; margin-bottom: 1.25rem; }
@media (max-width: 900px) { .home-mid-grid { grid-template-columns: 1fr; } }

/* ── CARTERA ── */
.cartera-row { display: grid; grid-template-columns: repeat(auto-fit, minmax(130px, 1fr)); gap: .75rem; }
@media (max-width: 600px) { .cartera-row { grid-template-columns: 1fr; } }
.cartera-card { border-radius: 11px; padding: 1rem; display: flex; align-items: center; gap: .75rem; text-decoration: none; transition: all .2s; }
.cartera-card:hover { transform: translateY(-2px); text-decoration: none; }
.cartera-green  { background: rgba(16,185,129,.08);  border: 1px solid rgba(16,185,129,.2); }
.cartera-red    { background: rgba(244,63,94,.08);   border: 1px solid rgba(244,63,94,.2); }
.cartera-blue   { background: rgba(59,130,246,.08);  border: 1px solid rgba(59,130,246,.2); }
.cartera-orange { background: rgba(234,88,12,.08);   border: 1px solid rgba(234,88,12,.25); }
.cartera-icon { width: 36px; height: 36px; border-radius: 9px; display: flex; align-items: center; justify-content: center; font-size: .9rem; flex-shrink: 0; }
.cartera-green  .cartera-icon { background: rgba(16,185,129,.15);  color: #10b981; }
.cartera-red    .cartera-icon { background: rgba(244,63,94,.15);   color: #f43f5e; }
.cartera-blue   .cartera-icon { background: rgba(59,130,246,.15);  color: #3b82f6; }
.cartera-orange .cartera-icon { background: rgba(234,88,12,.15);   color: #ea580c; }
.cartera-num { font-size: 1.5rem; font-weight: 800; color: #111827; line-height: 1; }
.cartera-lbl { font-size: .72rem; color: #6b7280; font-weight: 500; margin-top: .15rem; }

/* ── QUICK ACTIONS ── */
.quick-actions-grid { display: grid; grid-template-columns: repeat(3,1fr); gap: .6rem; }
.quick-action { display: flex; flex-direction: column; align-items: center; gap: .5rem; padding: .85rem .5rem; border-radius: 11px; background: #f9fafb; border: 1px solid #f3f4f6; text-decoration: none; transition: all .2s; }
.quick-action:hover { background: white; border-color: #e5e7eb; box-shadow: 0 4px 12px rgba(0,0,0,.08); transform: translateY(-2px); text-decoration: none; }
.quick-action span { font-size: .73rem; color: #374151; font-weight: 600; text-align: center; line-height: 1.2; }
.qa-ico { width: 38px; height: 38px; border-radius: 10px; display: flex; align-items: center; justify-content: center; font-size: .95rem; }
/* Mismo color por módulo que las tarjetas de arriba, el menú superior y el lateral. */
.qa-indigo { background: rgba(99,102,241,.1);  color: #6366f1; }
.qa-gold   { background: rgba(207,166,59,.12); color: #cfa63b; }
.qa-teal   { background: rgba(16,185,129,.1);  color: #10b981; }
.qa-violet { background: rgba(139,92,246,.1);  color: #8b5cf6; }
.qa-gray   { background: rgba(107,114,128,.1); color: #6b7280; }
.qa-rose   { background: rgba(244,63,94,.1);   color: #f43f5e; }

/* ── CHARTS GRID ── */
.charts-row-top,
.charts-row-bottom {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 1rem;
    margin-bottom: 1rem;
}
@media (max-width: 900px) {
    .charts-row-top,
    .charts-row-bottom { grid-template-columns: 1fr; }
}

/* contenedores de canvas con altura fija para Chart.js responsive */
.chart-box { position: relative; width: 100%; }
.chart-box-tall   { height: 260px; }
.chart-box-medium { height: 220px; }
.chart-box canvas { position: absolute; top: 0; left: 0; width: 100% !important; height: 100% !important; }

/* ── STOCK LIST ── */
.stock-list { display: flex; flex-direction: column; gap: .7rem; }
.stock-row { display: flex; flex-direction: column; gap: .2rem; }
.stock-row-info { display: flex; justify-content: space-between; align-items: center; }
.stock-row-name { font-size: .8rem; font-weight: 600; color: #374151; }
.stock-row-nums { font-size: .75rem; font-weight: 700; }
.stock-bar-bg { height: 5px; background: #f3f4f6; border-radius: 10px; overflow: hidden; }
.stock-bar-fill { height: 100%; border-radius: 10px; transition: width .6s; }
.fill-zero { background: #9ca3af; }
.fill-low  { background: linear-gradient(90deg, #f43f5e, #e11d48); }
.fill-med  { background: linear-gradient(90deg, #f59e0b, #d97706); }
.stock-ver-mas { display: block; margin-top: .75rem; font-size: .78rem; color: #6b7280; font-weight: 600; text-decoration: none; }
.stock-ver-mas:hover { color: #cfa63b; }
.stock-ok { display: flex; align-items: center; gap: .5rem; color: #10b981; font-weight: 600; font-size: .88rem; padding: 1rem 0; }
.stock-ok i { font-size: 1.2rem; }
</style>
@endsection
