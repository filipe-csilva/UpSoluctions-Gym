@extends('adminlte::page')
@section('title', 'Detalhes da unidade')
@section('content_header')
    <div class="d-flex justify-content-between align-items-center"><h1>Detalhes da unidade</h1><div class="d-flex gap-2"><a href="{{ route('units.edit', ['unit' => $unit->id]) }}" class="btn btn-primary">Editar</a>@can('manage-settings')<a href="{{ route('units.export', ['unit' => $unit->id]) }}" class="btn btn-success"><i class="bi bi-download me-1"></i>Exportar SQL</a>@endcan</div></div>
@stop
@section('content')
    <x-alerts />
    <div class="card"><div class="card-body"><dl class="row mb-0">
        <dt class="col-sm-3">Nome</dt><dd class="col-sm-9">{{ $unit->name }}</dd>
        <dt class="col-sm-3">Código</dt><dd class="col-sm-9">{{ $unit->code }}</dd>
        <dt class="col-sm-3">Telefone</dt><dd class="col-sm-9">{{ $unit->phone ?: '-' }}</dd>
        <dt class="col-sm-3">E-mail</dt><dd class="col-sm-9">{{ $unit->email ?: '-' }}</dd>
        <dt class="col-sm-3">Endereço</dt><dd class="col-sm-9">{{ $unit->address ?: '-' }}, {{ $unit->number ?: 's/n' }}</dd>
        <dt class="col-sm-3">Cidade/UF</dt><dd class="col-sm-9">{{ $unit->city ?: '-' }}/{{ $unit->state ?: '-' }}</dd>
        <dt class="col-sm-3">Status</dt><dd class="col-sm-9">{{ $unit->active ? 'Ativa' : 'Inativa' }}</dd>
        <dt class="col-sm-3">Usuários vinculados</dt><dd class="col-sm-9">{{ $unit->users_count }}</dd>
        @if (filled($unit->logo_url ?? null))
            <dt class="col-sm-3">Logo</dt><dd class="col-sm-9"><img src="{{ $unit->logo_url }}" alt="Logo da unidade" style="max-width: 240px; max-height: 72px; object-fit: contain;"></dd>
        @endif
    </dl></div></div>
    <a href="{{ route('units.index') }}" class="btn btn-secondary">Voltar</a>
    @can('view-units')
        <form class="d-inline" method="POST" action="{{ route('units.destroy', ['unit' => $unit->id]) }}" onsubmit="return confirm('Deseja excluir esta unidade?')">
            @csrf @method('DELETE')
            <button class="btn btn-danger">Excluir</button>
        </form>
    @endcan
@stop
