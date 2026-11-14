@extends('adminlte::page')

@section('title', 'Comparação física')

@section('content_header')
    <div class="d-flex justify-content-between"><div><h1>Evolução corporal</h1><p class="text-muted mb-0">{{ $student->user->name }}</p></div><a href="{{ route('assessments.history', $student->id) }}" class="btn btn-secondary">Voltar</a></div>
@stop

@section('content')
    <div class="card"><div class="card-body"><div class="row g-3">
        @foreach(['weight' => 'Peso (kg)', 'bmi' => 'IMC', 'body_fat' => 'Gordura (%)', 'muscle_mass' => 'Massa muscular (kg)'] as $field => $label)
            <div class="col-md-6"><h5>{{ $label }}</h5><div class="d-flex align-items-end gap-1" style="height:160px">@foreach($assessments as $assessment)<div class="bg-primary rounded-top flex-fill" style="height:{{ min(100, max(8, ((float) ($assessment->{$field} ?? 0) * 100 / max(1, (float) $assessments->max($field)))) }}%" title="{{ $assessment->assessment_date?->format('d/m/Y') ?? '-' }}: {{ $assessment->{$field} ?? '-' }}"></div>@endforeach</div><div class="small text-muted mt-2">{{ $assessments->count() }} avaliações em ordem cronológica</div></div>
        @endforeach
    </div><div class="table-responsive mt-4"><table class="table table-hover"><thead><tr><th>Data</th><th>Peso</th><th>IMC</th><th>Gordura</th><th>Massa muscular</th></tr></thead><tbody>@forelse($assessments as $assessment)<tr><td>{{ $assessment->assessment_date?->format('d/m/Y') ?? '-' }}</td><td>{{ $assessment->weight }}</td><td>{{ $assessment->bmi ?: '-' }}</td><td>{{ $assessment->body_fat ?: '-' }}</td><td>{{ $assessment->muscle_mass ?: '-' }}</td></tr>@empty<tr><td colspan="5">Nenhuma avaliação encontrada.</td></tr>@endforelse</tbody></table></div></div></div>
@stop
