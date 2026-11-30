@extends('layouts.app')

@section('title', 'Редагувати тариф')

@section('content')
    <div class="card shadow-sm" style="max-width: 640px;">
        <div class="card-header bg-white"><h2 class="h4 mb-0">Редагування тарифу #{{ $tariff->id }}</h2></div>
        <div class="card-body">
            @if ($errors->any())
                <div class="alert alert-danger">Виправте помилки у формі нижче.</div>
            @endif

            <form action="{{ route('tariffs.update', $tariff) }}" method="POST">
                @csrf
                @method('PUT')

                <x-form.input name="name" label="Назва тарифу" :value="$tariff->name" required />
                <x-form.input name="monthly_fee" label="Вартість на місяць (грн)" type="number" step="0.01" min="0" :value="$tariff->monthly_fee" required />
                <x-form.input name="data_limit_gb" label="Ліміт інтернету, ГБ" type="number" step="0.1" min="0" :value="$tariff->data_limit_gb" />
                <x-form.input name="minutes" label="Хвилини" type="number" min="0" :value="$tariff->minutes" />
                <x-form.input name="sms" label="SMS" type="number" min="0" :value="$tariff->sms" />

                <div class="form-check mb-3">
                    <input class="form-check-input" type="checkbox" name="is_archived" id="is_archived" value="1" @checked(old('is_archived', $tariff->is_archived))>
                    <label class="form-check-label" for="is_archived">Архівний (приховати з каталогу)</label>
                </div>

                <button type="submit" class="btn btn-primary">Оновити</button>
                <a href="{{ route('tariffs.index') }}" class="btn btn-secondary">Скасувати</a>
            </form>
        </div>
    </div>
@endsection
