@extends('adminlte::page')
@section('title', 'Editar funcionário')
@push('css')
<style>
    .employee-form-section { border-top: 1px solid var(--bs-border-color); padding-top: 1rem; margin-top: .5rem; }
    .employee-form-section:first-child { border-top: 0; padding-top: 0; margin-top: 0; }
    .employee-form-section h5 { font-size: 1rem; margin-bottom: 1rem; color: var(--bs-emphasis-color); }
</style>
@endpush
@section('content_header')<div class="d-flex justify-content-between align-items-center"><h1 class="mb-0">Editar funcionário</h1><a href="{{ route('employees.index') }}" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i>Voltar</a></div>@stop
@section('content')
    <x-alerts />
    <form method="POST" action="{{ route('employees.update', $employee) }}">
        @csrf @method('PUT')
        <div class="card"><div class="card-body row g-3">
            <div class="col-12 employee-form-section"><h5><i class="bi bi-person-badge me-2 text-primary"></i>Dados de acesso</h5></div>
            <div class="col-md-6"><label class="form-label">Nome</label><input name="name" value="{{ old('name', $employee->user->name) }}" class="form-control" required></div>
            <div class="col-md-6"><label class="form-label">E-mail</label><input name="email" type="email" value="{{ old('email', $employee->user->email) }}" class="form-control" required></div>
            <div class="col-md-4"><label class="form-label">Perfil</label><select name="role" class="form-control" required><option value="financial" @selected($employee->user->role?->value === 'financial')>Financeiro</option>@if(auth()->user()->role?->value === 'admin' || $employee->user->role?->value === 'manager')<option value="manager" @selected($employee->user->role?->value === 'manager')>Gerente</option>@endif @if(auth()->user()->role?->value === 'admin')<option value="admin" @selected($employee->user->role?->value === 'admin')>Administrador</option>@endif</select></div>
            <div class="col-md-4"><label class="form-label">Unidade</label><select name="unit_id" class="form-control" required>@foreach($units as $unit)<option value="{{ $unit->id }}" @selected($employee->user->unit_id === $unit->id)>{{ $unit->name }}</option>@endforeach</select></div>
            <div class="col-md-4"><label class="form-label">Status</label><select name="active" class="form-control"><option value="1" @selected($employee->user->active)>Ativo</option><option value="0" @selected(!$employee->user->active)>Inativo</option></select></div>
            <div class="col-12 employee-form-section"><h5><i class="bi bi-person me-2 text-primary"></i>Dados pessoais</h5></div>
            <div class="col-md-4"><label class="form-label">CPF</label><input name="cpf" value="{{ old('cpf', $employee->cpf) }}" class="form-control"></div>
            <div class="col-md-4"><label class="form-label">Telefone</label><input name="phone" value="{{ old('phone', $employee->phone) }}" class="form-control"></div>
            <div class="col-md-4"><label class="form-label">Gênero</label><select name="gender" class="form-control"><option value="">Selecione</option><option value="M" @selected(old('gender', $employee->gender) === 'M')>Masculino</option><option value="F" @selected(old('gender', $employee->gender) === 'F')>Feminino</option><option value="Outro" @selected(old('gender', $employee->gender) === 'Outro')>Outro</option></select></div>
            <div class="col-12 employee-form-section"><h5><i class="bi bi-geo-alt me-2 text-primary"></i>Endereço</h5></div>
            <div class="col-md-4"><label class="form-label">CEP</label><input name="zip_code" value="{{ old('zip_code', $employee->zip_code) }}" class="form-control"></div>
            <div class="col-md-8"><label class="form-label">Endereço</label><input name="address" value="{{ old('address', $employee->address) }}" class="form-control"></div>
            <div class="col-md-4"><label class="form-label">Número</label><input name="number" value="{{ old('number', $employee->number) }}" class="form-control"></div>
            <div class="col-md-4"><label class="form-label">Bairro</label><input name="neighborhood" value="{{ old('neighborhood', $employee->neighborhood) }}" class="form-control"></div>
            <div class="col-md-4"><label class="form-label">Cidade</label><input name="city" value="{{ old('city', $employee->city) }}" class="form-control"></div>
            <div class="col-md-4"><label class="form-label">UF</label><input name="state" value="{{ old('state', $employee->state) }}" maxlength="2" class="form-control"></div>
        </div><div class="card-footer d-flex justify-content-end gap-2"><a href="{{ route('employees.index') }}" class="btn btn-outline-secondary">Cancelar</a><button class="btn btn-success"><i class="bi bi-check-lg me-1"></i>Salvar alterações</button></div></div>
    </form>
@stop
