@extends('layouts.app')

@section('title', 'Підписка #'.$subscription->id)

@section('content')
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h1>Підписка #{{ $subscription->id }}</h1>
        <div>
            <a href="{{ route('subscriptions.edit', $subscription) }}" class="btn btn-warning">Редагувати</a>
            <a href="{{ route('subscriptions.index') }}" class="btn btn-secondary">До списку</a>
        </div>
    </div>

    <div class="card" style="max-width: 720px;">
        <div class="card-body">
            <table class="table table-borderless mb-0">
                <tr><th style="width: 200px;">Абонент</th><td>{{ $subscription->user->name ?? '—' }} ({{ $subscription->user->email ?? '' }})</td></tr>
                <tr><th>Телефон</th><td>{{ $subscription->user->phone_number ?? '—' }}</td></tr>
                <tr><th>Послуга</th><td>{{ $subscription->service->name ?? '—' }} <code>{{ $subscription->service->code ?? '' }}</code></td></tr>
                <tr><th>Вартість</th><td>{{ $subscription->service ? number_format($subscription->service->price, 0, '.', ' ').' грн' : '—' }}</td></tr>
                <tr><th>Початок</th><td>{{ $subscription->started_at?->format('d.m.Y') }}</td></tr>
                <tr><th>Завершення</th><td>{{ $subscription->ends_at?->format('d.m.Y') ?? 'Безстроково' }}</td></tr>
                <tr><th>Статус</th><td><span class="badge bg-secondary">{{ $subscription->status }}</span></td></tr>
            </table>
        </div>
    </div>
@endsection
