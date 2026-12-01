@extends('adminlte::page')
@section('title', 'Editar unidade')
@section('content_header')<h1>Editar unidade</h1>@stop
@section('content')
    <x-alerts />
    <div class="card"><div class="card-body">
        <form method="POST" action="{{ route('units.update', ['unit' => $unit->id]) }}" enctype="multipart/form-data" data-viacep>
            @include('units._form')
        </form>
    </div></div>
@stop
