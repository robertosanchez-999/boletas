@extends('layout')

@section('content')
<div class="boleta">
<img src="{{ public_path($plantilla) }}" class="fondo">

<div class="dato" style="top:140px;left:180px;">
{{ $data['paterno'] }} {{ $data['materno'] }} {{ $data['nombre'] }}
</div>

<div class="dato" style="top:180px;left:180px;">
{{ $data['curp'] }}
</div>

<div class="dato" style="top:300px;left:500px;">
{{ $data['ocalmat1b1'] }}
</div>

</div>
@endsection