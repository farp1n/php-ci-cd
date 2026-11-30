@extends('layouts.app')

@section('title', 'Підписки')

@section('content')
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h1>Підписки абонентів</h1>
        <a href="{{ route('subscriptions.create') }}" class="btn btn-primary">Нова підписка</a>
    </div>

    <form method="GET" action="{{ route('subscriptions.index') }}" class="row g-2 mb-3">
        <div class="col-auto">
            <select name="status" class="form-select">
                <option value="">Усі статуси</option>
                @foreach (['active' => 'Активна', 'paused' => 'Призупинена', 'cancelled' => 'Скасована'] as $value => $label)
                    <option value="{{ $value }}" @selected(request('status') === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-auto">
            <button type="submit" class="btn btn-outline-secondary">Фільтрувати</button>
        </div>
    </form>

    <table class="table table-bordered table-striped align-middle">
        <thead class="table-dark">
            <tr>
                <th>ID</th>
                <th>Абонент</th>
                <th>Послуга</th>
                <th>Початок</th>
                <th>Завершення</th>
                <th>Статус</th>
                <th>Дії</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($subscriptions as $subscription)
                <tr>
                    <td>{{ $subscription->id }}</td>
                    <td>{{ $subscription->user->name ?? '—' }}<br><small class="text-muted">{{ $subscription->user->phone_number ?? '' }}</small></td>
                    <td>{{ $subscription->service->name ?? '—' }}</td>
                    <td>{{ $subscription->started_at?->format('d.m.Y') }}</td>
                    <td>{{ $subscription->ends_at?->format('d.m.Y') ?? '—' }}</td>
                    <td><span class="badge bg-{{ ['active' => 'success', 'paused' => 'warning', 'cancelled' => 'danger'][$subscription->status] ?? 'secondary' }}">{{ $subscription->status }}</span></td>
                    <td class="text-nowrap">
                        <a href="{{ route('subscriptions.show', $subscription) }}" class="btn btn-sm btn-info">Перегляд</a>
                        <a href="{{ route('subscriptions.edit', $subscription) }}" class="btn btn-sm btn-warning">Редаг.</a>
                        <form action="{{ route('subscriptions.destroy', $subscription) }}" method="POST" class="d-inline" onsubmit="return confirm('Дійсно видалити підписку?');">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-sm btn-danger">Видалити</button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="7" class="text-center text-muted">Підписок не знайдено.</td></tr>
            @endforelse
        </tbody>
    </table>

    {{ $subscriptions->links('pagination::bootstrap-5') }}
@endsection
