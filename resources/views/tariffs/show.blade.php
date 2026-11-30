@extends('layouts.app')

@section('title', $tariff->name)

@section('content')
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h1>{{ $tariff->name }}</h1>
        <div>
            <a href="{{ route('tariffs.edit', $tariff) }}" class="btn btn-warning">Редагувати</a>
            <a href="{{ route('tariffs.index') }}" class="btn btn-secondary">До списку</a>
        </div>
    </div>

    <div class="row">
        <div class="col-md-6">
            <div class="card mb-3">
                <div class="card-header bg-white"><h2 class="h5 mb-0">Параметри тарифу</h2></div>
                <ul class="list-group list-group-flush">
                    <li class="list-group-item"><strong>Вартість:</strong> {{ number_format($tariff->monthly_fee, 0, '.', ' ') }} грн/міс</li>
                    <li class="list-group-item"><strong>Інтернет:</strong> {{ $tariff->data_limit_gb !== null ? $tariff->data_limit_gb.' ГБ' : 'Безліміт' }}</li>
                    <li class="list-group-item"><strong>Хвилини:</strong> {{ $tariff->minutes !== null ? $tariff->minutes : 'Безліміт' }}</li>
                    <li class="list-group-item"><strong>SMS:</strong> {{ $tariff->sms !== null ? $tariff->sms : 'Безліміт' }}</li>
                    <li class="list-group-item"><strong>Статус:</strong> {{ $tariff->is_archived ? 'Архівний' : 'Активний' }}</li>
                </ul>
            </div>
        </div>
        <div class="col-md-6">
            <div class="card mb-3">
                <div class="card-header bg-white"><h2 class="h5 mb-0">Сумісні послуги</h2></div>
                <ul class="list-group list-group-flush">
                    @forelse ($tariff->services as $service)
                        <li class="list-group-item">
                            <a href="{{ route('services.show', $service) }}">{{ $service->name }}</a>
                            <small class="text-muted">— {{ $service->code }}, {{ $service->price }} грн</small>
                        </li>
                    @empty
                        <li class="list-group-item text-muted">Сумісних послуг немає.</li>
                    @endforelse
                </ul>
            </div>
            <div class="card">
                <div class="card-header bg-white"><h2 class="h5 mb-0">Пов'язані матеріали</h2></div>
                <ul class="list-group list-group-flush">
                    @forelse ($tariff->contentItems as $item)
                        <li class="list-group-item">
                            <a href="{{ route('content-items.show', $item) }}">{{ $item->title }}</a>
                            <span class="badge bg-secondary ms-1">{{ $item->status }}</span>
                        </li>
                    @empty
                        <li class="list-group-item text-muted">Матеріалів немає.</li>
                    @endforelse
                </ul>
            </div>
        </div>
    </div>
@endsection
