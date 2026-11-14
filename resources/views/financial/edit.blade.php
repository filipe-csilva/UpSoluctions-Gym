@extends('adminlte::page')

@section('title', 'Editar lançamento financeiro')

@section('content_header')
    <div class="d-flex justify-content-between align-items-center">
        <h1>Editar lançamento financeiro</h1>
        <a href="{{ route('financial.show', $transaction->id) }}" class="btn btn-secondary">Voltar</a>
    </div>
@stop

@section('content')
    <x-alerts />
    <div class="card">
        <div class="card-body">
            <form method="POST" action="{{ route('financial.update', $transaction->id) }}">
                @csrf
                @method('PUT')
                <div class="row g-3">
                    <div class="col-md-6"><label class="form-label">Descrição</label><input class="form-control" value="{{ $transaction->description }}" disabled></div>
                    <div class="col-md-6"><label class="form-label">Aluno</label><input class="form-control" value="{{ $transaction->student?->user?->name }}" disabled></div>
                    <div class="col-md-4"><label class="form-label">Valor</label><input class="form-control" value="R$ {{ number_format((float) $transaction->amount, 2, ',', '.') }}" disabled></div>
                    <div class="col-md-4"><label class="form-label">Status</label><input class="form-control" value="{{ $transaction->status === 'paid' ? 'Pago' : ($transaction->status === 'overdue' ? 'Em atraso' : ($transaction->status === 'cancelled' ? 'Cancelado' : 'Pendente')) }}" disabled></div>
                    <div class="col-md-4"><label class="form-label">Vencimento *</label><input type="date" name="due_date" class="form-control" value="{{ $transaction->due_date?->format('Y-m-d') }}" required></div>
                    <div class="col-md-4"><label class="form-label">Forma de pagamento</label><input name="payment_method" class="form-control" value="{{ $transaction->payment_method }}"></div>
                    <div class="col-md-4"><label class="form-label">Classificação *</label><select name="cost_classification" class="form-select" required><option value="fixed" @selected(($transaction->cost_classification ?? '') === 'fixed')>Fixa</option><option value="variable" @selected(($transaction->cost_classification ?? '') === 'variable')>Variável</option></select></div>
                    <div class="col-12"><label class="form-label">Observações</label><textarea name="notes" class="form-control">{{ $transaction->notes }}</textarea></div>
                </div>
                <button class="btn btn-success mt-3">Salvar</button>
            </form>
        </div>
    </div>
@stop
