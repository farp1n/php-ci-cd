@extends('layouts.app')

@section('title', 'Послуги')

@section('content')
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h1>Додаткові послуги</h1>
        <a href="{{ route('services.create') }}" class="btn btn-primary">Додати послугу</a>
    </div>

    <table class="table table-bordered table-striped align-middle">
        <thead class="table-dark">
            <tr>
                <th>Код</th>
                <th>Назва</th>
                <th>Опис</th>
                <th>Ціна</th>
                <th>Сумісні тарифи</th>
                <th>Статус</th>
                <th>Дії</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($services as $service)
                <tr>
                    <td><code>{{ $service->code }}</code></td>
                    <td><a href="{{ route('services.show', $service) }}">{{ $service->name }}</a></td>
                    <td>{{ \Illuminate\Support\Str::limit($service->description ?? '—', 60) }}</td>
                    <td>{{ number_format($service->price, 0, '.', ' ') }} грн</td>
                    <td>
                        @forelse ($service->tariffs as $tariff)
                            <span class="badge bg-secondary">{{ $tariff->name }}</span>
                        @empty
                            <span class="text-muted small">—</span>
                        @endforelse
                    </td>
                    <td>
                        @if ($service->is_active)
                            <span class="badge bg-success">Активна</span>
                        @else
                            <span class="badge bg-dark">Вимкнена</span>
                        @endif
                    </td>
                    <td class="text-nowrap">
                        <a href="{{ route('services.edit', $service) }}" class="btn btn-sm btn-warning">Редаг.</a>
                        <form action="{{ route('services.destroy', $service) }}" method="POST" class="d-inline" onsubmit="return confirm('Дійсно видалити послугу?');">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-sm btn-danger">Видалити</button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="7" class="text-center text-muted">Послуг не знайдено.</td></tr>
            @endforelse
        </tbody>
    </table>
@endsection
