@extends('adminlte::page')

@section('title', 'Lançamento financeiro')

@section('content_header')
    <div class="d-flex justify-content-between align-items-center">
        <h1>Lançamento financeiro</h1>
        <div class="d-flex gap-2">
            <a href="{{ route('financial.index') }}" class="btn btn-secondary">Voltar</a>
            <a href="{{ route('financial.audit', $transaction->id) }}" class="btn btn-outline-info">Auditoria</a>
            @if ($transaction->transaction_type === 'expense' && $transaction->enrollment_id === null && in_array(auth()->user()->role?->value, ['admin', 'manager'], true))
                <a href="{{ route('financial.edit', $transaction->id) }}" class="btn btn-outline-primary"><i class="bi bi-pencil"></i> Editar despesa</a>
            @endif
            @if ($transaction->status !== 'paid')
                <a href="{{ route('financial.receive', $transaction->id) }}" class="btn btn-success"><i class="bi bi-cash-coin"></i> Receber</a>
            @endif
            @if ($transaction->status === 'paid')
                <a href="{{ route('financial.receipt', ['financial' => $transaction->id, 'format' => 'a4']) }}" target="_blank" class="btn btn-outline-success"><i class="bi bi-receipt"></i> Recibo</a>
            @endif
            @if ($transaction->status === 'paid' && auth()->user()->role?->value === 'admin')
                <form method="POST" action="{{ route('financial.reverse', $transaction->id) }}" onsubmit="return confirm('Deseja estornar este pagamento?')">
                    @csrf
                    <button class="btn btn-outline-danger"><i class="bi bi-arrow-counterclockwise"></i> Estornar pagamento</button>
                </form>
            @endif
        </div>
    </div>
@stop

@section('content')
    <x-alerts />
    <div class="card">
        <div class="card-body">
            <dl class="row">
                <dt class="col-sm-3">Descrição</dt>
                <dd class="col-sm-9">{{ $transaction->description }}</dd>
                <dt class="col-sm-3">Aluno</dt>
                <dd class="col-sm-9">{{ $transaction->student->user->name }}</dd>
                <dt class="col-sm-3">Valor</dt>
                <dd class="col-sm-9">R$ {{ number_format((float) $transaction->amount, 2, ',', '.') }}</dd>
                <dt class="col-sm-3">Vencimento</dt>
                <dd class="col-sm-9">{{ $transaction->due_date->format('d/m/Y') }}</dd>
                <dt class="col-sm-3">Forma de pagamento</dt>
                <dd class="col-sm-9">{{ $transaction->payment_method ?: 'Não informada' }}</dd>
                <dt class="col-sm-3">Status</dt>
                <dd class="col-sm-9">
                    @if ($transaction->status === 'paid')
                        <span class="financial-status financial-status-paid">Pago</span>
                    @elseif ($transaction->status === 'overdue' || ($transaction->status === 'pending' && $transaction->due_date?->isPast()))
                        <span class="financial-status financial-status-overdue">Em atraso</span>
                    @else
                        <span class="financial-status financial-status-pending">Pendente</span>
                    @endif
                </dd>
            </dl>
        </div>
    </div>
@stop
