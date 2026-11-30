@extends('layouts.app')

@section('title', 'Тарифи')

@section('content')
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h1>Тарифні пакети</h1>
        <a href="{{ route('tariffs.create') }}" class="btn btn-primary">Додати тариф</a>
    </div>

    <table class="table table-bordered table-striped align-middle">
        <thead class="table-dark">
            <tr>
                <th>Назва</th>
                <th>Вартість/міс</th>
                <th>Інтернет</th>
                <th>Хвилини</th>
                <th>SMS</th>
                <th>Послуги</th>
                <th>Матеріалів</th>
                <th>Статус</th>
                <th>Дії</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($tariffs as $tariff)
                <tr>
                    <td><a href="{{ route('tariffs.show', $tariff) }}">{{ $tariff->name }}</a></td>
                    <td>{{ number_format($tariff->monthly_fee, 0, '.', ' ') }} грн</td>
                    <td>{{ $tariff->data_limit_gb !== null ? $tariff->data_limit_gb.' ГБ' : '∞' }}</td>
                    <td>{{ $tariff->minutes !== null ? $tariff->minutes : '∞' }}</td>
                    <td>{{ $tariff->sms !== null ? $tariff->sms : '∞' }}</td>
                    <td>
                        @forelse ($tariff->services as $service)
                            <span class="badge bg-secondary">{{ $service->code }}</span>
                        @empty
                            <span class="text-muted small">—</span>
                        @endforelse
                    </td>
                    <td>{{ $tariff->content_items_count }}</td>
                    <td>
                        @if ($tariff->is_archived)
                            <span class="badge bg-dark">Архів</span>
                        @else
                            <span class="badge bg-success">Активний</span>
                        @endif
                    </td>
                    <td class="text-nowrap">
                        <a href="{{ route('tariffs.edit', $tariff) }}" class="btn btn-sm btn-warning">Редаг.</a>
                        <form action="{{ route('tariffs.destroy', $tariff) }}" method="POST" class="d-inline" onsubmit="return confirm('Дійсно видалити тариф?');">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-sm btn-danger">Видалити</button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="9" class="text-center text-muted">Тарифів не знайдено.</td></tr>
            @endforelse
        </tbody>
    </table>
@endsection
