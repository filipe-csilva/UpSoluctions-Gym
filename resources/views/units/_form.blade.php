@csrf

<div class="row g-3">
    <div class="col-md-8">
        <label for="name" class="form-label">Nome</label>
        <input id="name" name="name" value="{{ old('name', $unit->name) }}" class="form-control" required>
    </div>
    <div class="col-md-4">
        <label for="code" class="form-label">Código</label>
        <input id="code" name="code" value="{{ old('code', $unit->code) }}" class="form-control" required>
    </div>
    <div class="col-md-4">
        <label for="phone" class="form-label">Telefone</label>
        <input id="phone" name="phone" value="{{ old('phone', $unit->phone) }}" class="form-control">
    </div>
    <div class="col-md-8">
        <label for="email" class="form-label">E-mail</label>
        <input id="email" type="email" name="email" value="{{ old('email', $unit->email) }}" class="form-control">
    </div>
    <div class="col-md-3">
        <label for="zip_code" class="form-label">CEP</label>
        <input id="zip_code" name="zip_code" value="{{ old('zip_code', $unit->zip_code) }}" class="form-control">
    </div>
    <div class="col-md-6">
        <label for="address" class="form-label">Endereço</label>
        <input id="address" name="address" value="{{ old('address', $unit->address) }}" class="form-control">
    </div>
    <div class="col-md-3">
        <label for="number" class="form-label">Número</label>
        <input id="number" name="number" value="{{ old('number', $unit->number) }}" class="form-control">
    </div>
    <div class="col-md-4">
        <label for="neighborhood" class="form-label">Bairro</label>
        <input id="neighborhood" name="neighborhood" value="{{ old('neighborhood', $unit->neighborhood) }}" class="form-control">
    </div>
    <div class="col-md-4">
        <label for="city" class="form-label">Cidade</label>
        <input id="city" name="city" value="{{ old('city', $unit->city) }}" class="form-control">
    </div>
    <div class="col-md-3">
        <label for="state" class="form-label">UF</label>
        <input id="state" name="state" value="{{ old('state', $unit->state) }}" maxlength="2" class="form-control">
    </div>
    <div class="col-12">
        <div class="form-check">
            <input id="active" type="checkbox" name="active" value="1" class="form-check-input" @checked(old('active', $unit->exists ? $unit->active : true))>
            <label for="active" class="form-check-label">Unidade ativa</label>
        </div>
    </div>
    <div class="col-md-6">
        <label for="logo_file" class="form-label">Logo da unidade</label>
        <input id="logo_file" type="file" name="logo_file" class="form-control" accept="image/png,image/jpeg,image/svg+xml,image/webp">
        @if (filled($unit->logo_url ?? null))
            <div class="mt-2"><img src="{{ $unit->logo_url }}" alt="Logo atual" style="max-width: 240px; max-height: 72px; object-fit: contain;"></div>
        @endif
        <small class="text-muted">PNG, JPG, SVG ou WEBP. Máximo de 2 MB. Se vazio, será usada a logo geral.</small>
    </div>
    <div class="col-md-6">
        <label for="favicon_file" class="form-label">Favicon da unidade</label>
        <input id="favicon_file" type="file" name="favicon_file" class="form-control" accept="image/png,image/jpeg,image/svg+xml,image/webp">
        @if (filled($unit->favicon_url ?? null))
            <div class="mt-2"><img src="{{ $unit->favicon_url }}" alt="Favicon atual" style="width: 32px; height: 32px; object-fit: contain;"></div>
        @endif
        <small class="text-muted">Máximo de 1 MB. Se vazio, será usado o favicon geral.</small>
    </div>
</div>

<div class="form-actions d-flex flex-wrap gap-2 mt-4">
    <button class="btn btn-success"><i class="bi bi-check-lg"></i> Salvar</button>
    <a href="{{ route('units.index') }}" class="btn btn-secondary">Cancelar</a>
</div>
