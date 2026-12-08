{{-- Pie de un listado paginado en el servidor: rango visible, total y enlaces de página.
     Parámetros: $paginador (LengthAwarePaginator), $sufijo (texto opcional tras el total). --}}
<div class="card-footer d-flex flex-wrap justify-content-between align-items-center" style="gap:.5rem;">
    <small class="text-muted">
        <i class="fas fa-info-circle mr-1"></i>
        @if($paginador->total() > 0)
            Mostrando <strong>{{ $paginador->firstItem() }}–{{ $paginador->lastItem() }}</strong>
            de <strong>{{ $paginador->total() }}</strong> registro(s){{ $sufijo ?? '' }}
        @else
            Total: <strong>0</strong> registro(s){{ $sufijo ?? '' }}
        @endif
    </small>
    @if($paginador->hasPages())
    <nav aria-label="Paginación">{{ $paginador->onEachSide(1)->links() }}</nav>
    @endif
</div>
