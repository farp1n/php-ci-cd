@extends('layouts.app')

@section('title', 'Новий тариф')

@section('content')
    <div class="card shadow-sm" style="max-width: 640px;">
        <div class="card-header bg-white"><h2 class="h4 mb-0">Створення тарифу</h2></div>
        <div class="card-body">
            @if ($errors->any())
                <div class="alert alert-danger">Виправте помилки у формі нижче.</div>
            @endif

            <form action="{{ route('tariffs.store') }}" method="POST">
                @csrf

                <x-form.input name="name" label="Назва тарифу" required />
                <x-form.input name="monthly_fee" label="Вартість на місяць (грн)" type="number" step="0.01" min="0" required />
                <x-form.input name="data_limit_gb" label="Ліміт інтернету, ГБ (порожньо — безліміт)" type="number" step="0.1" min="0" />
                <x-form.input name="minutes" label="Хвилини (порожньо — безліміт)" type="number" min="0" />
                <x-form.input name="sms" label="SMS (порожньо — безліміт)" type="number" min="0" />

                <div class="form-check mb-3">
                    <input class="form-check-input" type="checkbox" name="is_archived" id="is_archived" value="1" @checked(old('is_archived'))>
                    <label class="form-check-label" for="is_archived">Архівний (приховати з каталогу)</label>
                </div>

                <button type="submit" class="btn btn-success">Зберегти</button>
                <a href="{{ route('tariffs.index') }}" class="btn btn-secondary">Скасувати</a>
            </form>
        </div>
    </div>
@endsection
