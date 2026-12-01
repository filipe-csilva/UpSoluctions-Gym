@extends('adminlte::page')

@section('title', 'Novo funcionário')

@section('content')
<div class="container-fluid px-0 pt-4">
    <div class="d-flex align-items-center justify-content-between mb-3">
        <h1 class="m-0">Novo funcionário</h1>
        <a href="{{ route('employees.index') }}" class="btn btn-secondary"><i class="fas fa-arrow-left me-1"></i>Voltar</a>
    </div>

    @if ($errors->any())
        <div class="alert alert-danger"><strong>Verifique os campos informados.</strong><ul class="mb-0 mt-2">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
    @endif

    <form method="POST" action="{{ route('employees.store') }}" data-viacep>
        @csrf
        <div class="card card-primary mb-3"><div class="card-header"><i class="fas fa-id-card me-2"></i>Dados de acesso</div><div class="card-body"><div class="row g-3">
            <div class="col-md-6"><label for="name" class="form-label">Nome <span class="text-danger">*</span></label><input id="name" name="name" class="form-control" value="{{ old('name') }}" required></div>
            <div class="col-md-6"><label for="email" class="form-label">E-mail <span class="text-danger">*</span></label><input id="email" name="email" type="email" class="form-control" value="{{ old('email') }}" required></div>
            <div class="col-md-6"><label for="role" class="form-label">Perfil <span class="text-danger">*</span></label><select id="role" name="role" class="form-select" required>@foreach (($roles ?? ['manager' => 'Gerente', 'financial' => 'Financeiro', 'reception' => 'Recepção']) as $value => $label)<option value="{{ $value }}" @selected(old('role', 'financial') === $value)>{{ $label }}</option>@endforeach</select></div>
            <div class="col-md-6"><label for="unit_id" class="form-label">Unidade <span class="text-danger">*</span></label><select id="unit_id" name="unit_id" class="form-select" required>@foreach ($units as $unit)<option value="{{ $unit->id }}" @selected((string) old('unit_id') === (string) $unit->id)>{{ $unit->name }}</option>@endforeach</select></div>
        </div></div></div>
        <div class="card card-info mb-3"><div class="card-header"><i class="fas fa-user me-2"></i>Dados pessoais</div><div class="card-body"><div class="row g-3">
            <div class="col-md-4"><label for="cpf" class="form-label">CPF <span class="text-danger">*</span></label><input id="cpf" name="cpf" class="form-control" value="{{ old('cpf') }}" required></div>
            <div class="col-md-4"><label for="birth_date" class="form-label">Data de nascimento <span class="text-danger">*</span></label><input id="birth_date" name="birth_date" type="date" class="form-control" value="{{ old('birth_date') }}" required></div>
            <div class="col-md-4"><label for="phone" class="form-label">Telefone <span class="text-danger">*</span></label><input id="phone" name="phone" class="form-control" value="{{ old('phone') }}" required></div>
            <div class="col-md-4"><label for="gender" class="form-label">Gênero</label><select id="gender" name="gender" class="form-select"><option value="">Selecione</option><option value="M" @selected(old('gender') === 'M')>Masculino</option><option value="F" @selected(old('gender') === 'F')>Feminino</option><option value="O" @selected(old('gender') === 'O')>Outro</option></select></div>
        </div></div></div>
        <div class="card card-secondary mb-3"><div class="card-header"><i class="fas fa-map-marker-alt me-2"></i>Endereço</div><div class="card-body"><div class="row g-3">
            <div class="col-md-3"><label for="zip_code" class="form-label">CEP</label><input id="zip_code" name="zip_code" class="form-control" value="{{ old('zip_code') }}" data-viacep-cep></div>
            <div class="col-md-7"><label for="address" class="form-label">Endereço</label><input id="address" name="address" class="form-control" value="{{ old('address') }}" data-viacep-address></div>
            <div class="col-md-2"><label for="number" class="form-label">Número</label><input id="number" name="number" class="form-control" value="{{ old('number') }}"></div>
            <div class="col-md-4"><label for="neighborhood" class="form-label">Bairro</label><input id="neighborhood" name="neighborhood" class="form-control" value="{{ old('neighborhood') }}" data-viacep-neighborhood></div>
            <div class="col-md-5"><label for="city" class="form-label">Cidade</label><input id="city" name="city" class="form-control" value="{{ old('city') }}" data-viacep-city></div>
            <div class="col-md-3"><label for="state" class="form-label">UF</label><input id="state" name="state" class="form-control" value="{{ old('state') }}" maxlength="2" data-viacep-state></div>
            <div class="col-12"><label for="notes" class="form-label">Observações</label><textarea id="notes" name="notes" class="form-control" rows="3">{{ old('notes') }}</textarea></div>
        </div></div></div>
        <div class="d-flex justify-content-start gap-2"><a href="{{ route('employees.index') }}" class="btn btn-secondary">Cancelar</a><button type="submit" class="btn btn-success"><i class="fas fa-check me-1"></i>Cadastrar</button></div>
        <p class="text-muted mt-3"><i class="far fa-envelope me-1"></i>A senha será configurada pelo funcionário através do link enviado por e-mail.</p>
    </form>
</div>
@endsection
