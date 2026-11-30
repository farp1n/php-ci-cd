@extends('layouts.app')

@section('title', 'Нова підписка')

@section('content')
    <div class="card shadow-sm" style="max-width: 640px;">
        <div class="card-header bg-white"><h2 class="h4 mb-0">Підключення послуги</h2></div>
        <div class="card-body">
            @if ($errors->any())
                <div class="alert alert-danger">Виправте помилки у формі нижче.</div>
            @endif

            <form action="{{ route('subscriptions.store') }}" method="POST">
                @csrf

                <x-form.select
                    name="user_id"
                    label="Абонент"
                    :options="$users->mapWithKeys(fn ($u) => [$u->id => $u->name.' ('.$u->email.')'])"
                    required
                />

                <x-form.select
                    name="service_id"
                    label="Послуга"
                    :options="$services->mapWithKeys(fn ($s) => [$s->id => $s->name.' — '.$s->price.' грн'])"
                    required
                />

                <x-form.input name="started_at" label="Дата початку" type="date" :value="now()->format('Y-m-d')" required />
                <x-form.input name="ends_at" label="Дата завершення (порожньо — безстроково)" type="date" />

                <x-form.select
                    name="status"
                    label="Статус"
                    :options="['active' => 'Активна', 'paused' => 'Призупинена', 'cancelled' => 'Скасована']"
                    selected="active"
                    required
                />

                <button type="submit" class="btn btn-success">Зберегти</button>
                <a href="{{ route('subscriptions.index') }}" class="btn btn-secondary">Скасувати</a>
            </form>
        </div>
    </div>
@endsection
