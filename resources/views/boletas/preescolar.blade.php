@extends('layout')

@section('content')
<div class="boleta">
<img src="{{ public_path($plantilla) }}" class="fondo">

<div class="dato" style="top:150px;left:180px;">
{{ $data['paterno'] }} {{ $data['materno'] }} {{ $data['nombre'] }}
</div>

<div class="dato" style="top:300px;left:200px;">
{{ $data['oobs1'] }}
</div>

</div>
@endsection