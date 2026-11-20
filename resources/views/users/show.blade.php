@extends('adminlte::page')
@section('title', 'Usuário')
@section('content_header')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2"><div><h1 class="mb-1">{{ $user->name }}</h1><p class="text-muted mb-0">Detalhes e permissões de acesso</p></div><div><a href="{{ route('users.index') }}" class="btn btn-outline-secondary">Voltar</a>@if (auth()->user()->role?->value === 'admin' || $user->role?->value !== 'admin')<a href="{{ route('users.edit', $user) }}" class="btn btn-primary ms-1"><i class="bi bi-pencil me-1"></i>Editar</a>@endif</div></div>
@stop
@section('content')
    <x-alerts />
    <div class="card shadow-sm"><div class="card-header bg-white"><h3 class="card-title mb-0"><i class="bi bi-person-vcard me-2"></i>Informações do usuário</h3></div><div class="card-body"><dl class="row mb-0"><dt class="col-sm-3">Nome</dt><dd class="col-sm-9">{{ $user->name }}</dd><dt class="col-sm-3">E-mail</dt><dd class="col-sm-9">{{ $user->email }}</dd><dt class="col-sm-3">Perfil</dt><dd class="col-sm-9">{{ match ($user->role?->value) { 'admin' => 'Administrador', 'manager' => 'Gerente', 'teacher' => 'Professor', 'student' => 'Aluno', 'financial' => 'Financeiro', default => '-' } }}</dd><dt class="col-sm-3">Unidade</dt><dd class="col-sm-9">{{ $user->unit?->name ?? 'Sem unidade' }}</dd><dt class="col-sm-3">Status</dt><dd class="col-sm-9"><span class="badge text-bg-{{ $user->active ? 'success' : 'secondary' }}">{{ $user->active ? 'Ativo' : 'Inativo' }}</span></dd></dl></div></div>
@stop
