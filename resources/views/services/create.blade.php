@extends('layouts.app')

@section('title', 'Нова послуга')

@section('content')
    <div class="card shadow-sm" style="max-width: 640px;">
        <div class="card-header bg-white"><h2 class="h4 mb-0">Створення послуги</h2></div>
        <div class="card-body">
            @if ($errors->any())
                <div class="alert alert-danger">Виправте помилки у формі нижче.</div>
            @endif

            <form action="{{ route('services.store') }}" method="POST">
                @csrf

                <x-form.input name="code" label="Код послуги" placeholder="напр. VIP_SUPPORT" required />
                <x-form.input name="name" label="Назва послуги" required />
                <x-form.textarea name="description" label="Опис" :rows="3" />
                <x-form.input name="price" label="Вартість (грн)" type="number" step="0.01" min="0" required />

                <div class="form-check mb-3">
                    <input class="form-check-input" type="checkbox" name="is_active" id="is_active" value="1" @checked(old('is_active', true))>
                    <label class="form-check-label" for="is_active">Активна (доступна для підключення)</label>
                </div>

                <div class="mb-3">
                    <label class="form-label d-block">Сумісні тарифи (M:M)</label>
                    @foreach ($tariffs as $tariff)
                        <div class="form-check form-check-inline">
                            <input
                                class="form-check-input"
                                type="checkbox"
                                name="tariffs[]"
                                id="tariff_{{ $tariff->id }}"
                                value="{{ $tariff->id }}"
                                {{ in_array($tariff->id, old('tariffs', [])) ? 'checked' : '' }}
                            >
                            <label class="form-check-label" for="tariff_{{ $tariff->id }}">{{ $tariff->name }}</label>
                        </div>
                    @endforeach
                    @error('tariffs')
                        <div class="text-danger small">{{ $message }}</div>
                    @enderror
                </div>

                <button type="submit" class="btn btn-success">Зберегти</button>
                <a href="{{ route('services.index') }}" class="btn btn-secondary">Скасувати</a>
            </form>
        </div>
    </div>
@endsection
