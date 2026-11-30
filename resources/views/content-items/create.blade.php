@extends('layouts.app')

@section('title', 'Новий матеріал')

@section('content')
    <div class="card shadow-sm">
        <div class="card-header bg-white">
            <h2 class="h4 mb-0">Створення контент-матеріалу</h2>
        </div>
        <div class="card-body">
            @if ($errors->any())
                <div class="alert alert-danger">Виправте помилки у формі нижче.</div>
            @endif

            <form action="{{ route('content-items.store') }}" method="POST">
                @csrf

                <x-form.input name="title" label="Назва матеріалу" required />

                <x-form.select
                    name="type"
                    label="Тип матеріалу"
                    :options="['news' => 'Новина', 'promotion' => 'Акція']"
                    required
                />

                <x-form.select
                    name="category_id"
                    label="Категорія"
                    :options="$categories->pluck('name', 'id')"
                    required
                />

                <x-form.textarea name="body" label="Текст матеріалу" :rows="8" required />

                <div class="mb-3">
                    <label class="form-label d-block">Медіафайли</label>
                    @forelse ($mediaFiles as $file)
                        <div class="form-check form-check-inline">
                            <input
                                class="form-check-input"
                                type="checkbox"
                                name="media_files[]"
                                id="media_{{ $file->id }}"
                                value="{{ $file->id }}"
                                {{ in_array($file->id, old('media_files', [])) ? 'checked' : '' }}
                            >
                            <label class="form-check-label" for="media_{{ $file->id }}">{{ $file->file_name }}</label>
                        </div>
                    @empty
                        <span class="text-muted small">Медіафайлів немає.</span>
                    @endforelse
                    @error('media_files')
                        <div class="text-danger small">{{ $message }}</div>
                    @enderror
                </div>

                <div class="mb-3">
                    <label class="form-label d-block">Тарифи, до яких застосовується акція (M:M)</label>
                    @forelse ($tariffs as $tariff)
                        <div class="form-check form-check-inline">
                            <input
                                class="form-check-input"
                                type="checkbox"
                                name="tariffs[]"
                                id="tariff_{{ $tariff->id }}"
                                value="{{ $tariff->id }}"
                                {{ in_array($tariff->id, old('tariffs', [])) ? 'checked' : '' }}
                            >
                            <label class="form-check-label" for="tariff_{{ $tariff->id }}">{{ $tariff->name }} ({{ $tariff->monthly_fee }} грн)</label>
                        </div>
                    @empty
                        <span class="text-muted small">Тарифів немає.</span>
                    @endforelse
                    @error('tariffs')
                        <div class="text-danger small">{{ $message }}</div>
                    @enderror
                </div>

                <button type="submit" class="btn btn-success">Зберегти</button>
                <a href="{{ route('content-items.index') }}" class="btn btn-secondary">Скасувати</a>
            </form>
        </div>
    </div>
@endsection
