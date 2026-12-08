{{-- Exportan en el servidor todos los registros del filtro actual (no solo la página visible). --}}
<div class="table-actions">
    <a class="btn-export" title="Excel con los registros del filtro"
       href="{{ request()->fullUrlWithQuery(['exportar' => 'excel', 'page' => null]) }}">
        <i class="fas fa-file-excel"></i> Excel
    </a>
    <a class="btn-export" title="PDF con los registros del filtro" target="_blank"
       href="{{ request()->fullUrlWithQuery(['exportar' => 'pdf', 'page' => null]) }}">
        <i class="fas fa-file-pdf"></i> PDF
    </a>
</div>
