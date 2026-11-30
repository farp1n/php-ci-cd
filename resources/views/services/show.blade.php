@extends('layouts.app')

@section('title', $service->name)

@section('content')
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h1>{{ $service->name }} <code class="fs-6">{{ $service->code }}</code></h1>
        <div>
            <a href="{{ route('services.edit', $service) }}" class="btn btn-warning">Редагувати</a>
            <a href="{{ route('services.index') }}" class="btn btn-secondary">До списку</a>
        </div>
    </div>

    <div class="row">
        <div class="col-md-6">
            <div class="card mb-3">
                <div class="card-header bg-white"><h2 class="h5 mb-0">Опис послуги</h2></div>
                <div class="card-body">
                    <p>{{ $service->description ?? 'Опис відсутній.' }}</p>
                    <ul class="list-group list-group-flush">
                        <li class="list-group-item"><strong>Вартість:</strong> {{ number_format($service->price, 0, '.', ' ') }} грн</li>
                        <li class="list-group-item"><strong>Статус:</strong> {{ $service->is_active ? 'Активна' : 'Вимкнена' }}</li>
                    </ul>
                </div>
            </div>
        </div>
        <div class="col-md-6">
            <div class="card">
                <div class="card-header bg-white"><h2 class="h5 mb-0">Сумісні тарифи</h2></div>
                <ul class="list-group list-group-flush">
                    @forelse ($service->tariffs as $tariff)
                        <li class="list-group-item">
                            <a href="{{ route('tariffs.show', $tariff) }}">{{ $tariff->name }}</a>
                            <small class="text-muted">— {{ number_format($tariff->monthly_fee, 0, '.', ' ') }} грн/міс</small>
                        </li>
                    @empty
                        <li class="list-group-item text-muted">Сумісних тарифів немає.</li>
                    @endforelse
                </ul>
            </div>
        </div>
    </div>
@endsection
