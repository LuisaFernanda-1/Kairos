@if ($errors->any())
    @foreach ($errors->all() as $error)
        <div class="alert alert-danger">
            <button type="button" aria-hidden="true" class="close" onclick="this.parentElement.style.display='none'">×</button>
            <span>
				<b> Advertencia - </b> {{ $error }}
			</span>
        </div>
    @endforeach
@endif

{{-- Los controladores usan dos convenciones: successMsg/errors y success/error. Se muestran todas. --}}
@foreach (['successMsg', 'success'] as $clave)
    @if(session($clave))
    <div class="alert alert-success">
        <button type="button" aria-hidden="true" class="close" onclick="this.parentElement.style.display='none'">×</button>
        <span>
            <b> Éxito - </b> {{ session($clave) }}
		</span>
    </div>
    @endif
@endforeach

@if(session('error'))
    <div class="alert alert-danger">
        <button type="button" aria-hidden="true" class="close" onclick="this.parentElement.style.display='none'">×</button>
        <span>
            <b> Advertencia - </b> {{ session('error') }}
        </span>
    </div>
@endif