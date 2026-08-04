@extends('layout')

@section('content')
<div class="boleta">
<img src="{{ public_path($plantilla) }}" class="fondo">

<div class="dato" style="top:140px;left:180px;">
{{ $data['opaterno'] }} {{ $data['omaterno'] }} {{ $data['onombre'] }}
</div>

<div class="dato" style="top:300px;left:500px;">
{{ $data['oprommat1'] }}
</div>

</div>
@endsection