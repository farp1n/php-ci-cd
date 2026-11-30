@extends('layouts.app')

@section('title', 'Редагувати підписку')

@section('content')
    <div class="card shadow-sm" style="max-width: 640px;">
        <div class="card-header bg-white"><h2 class="h4 mb-0">Редагування підписки #{{ $subscription->id }}</h2></div>
        <div class="card-body">
            @if ($errors->any())
                <div class="alert alert-danger">Виправте помилки у формі нижче.</div>
            @endif

            <form action="{{ route('subscriptions.update', $subscription) }}" method="POST">
                @csrf
                @method('PUT')

                <x-form.select
                    name="user_id"
                    label="Абонент"
                    :options="$users->mapWithKeys(fn ($u) => [$u->id => $u->name.' ('.$u->email.')'])"
                    :selected="$subscription->user_id"
                    required
                />

                <x-form.select
                    name="service_id"
                    label="Послуга"
                    :options="$services->mapWithKeys(fn ($s) => [$s->id => $s->name.' — '.$s->price.' грн'])"
                    :selected="$subscription->service_id"
                    required
                />

                <x-form.input name="started_at" label="Дата початку" type="date" :value="$subscription->started_at?->format('Y-m-d')" required />
                <x-form.input name="ends_at" label="Дата завершення" type="date" :value="$subscription->ends_at?->format('Y-m-d')" />

                <x-form.select
                    name="status"
                    label="Статус"
                    :options="['active' => 'Активна', 'paused' => 'Призупинена', 'cancelled' => 'Скасована']"
                    :selected="$subscription->status"
                    required
                />

                <button type="submit" class="btn btn-primary">Оновити</button>
                <a href="{{ route('subscriptions.index') }}" class="btn btn-secondary">Скасувати</a>
            </form>
        </div>
    </div>
@endsection
