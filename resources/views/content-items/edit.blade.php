@extends('layouts.app')

@section('title', 'Редагувати матеріал')

@section('content')
    <div class="card shadow-sm">
        <div class="card-header bg-white">
            <h2 class="h4 mb-0">Редагування матеріалу #{{ $item->id }}</h2>
        </div>
        <div class="card-body">
            @if ($errors->any())
                <div class="alert alert-danger">Виправте помилки у формі нижче.</div>
            @endif

            <form action="{{ route('content-items.update', $item) }}" method="POST">
                @csrf
                @method('PUT')

                <x-form.input name="title" label="Назва матеріалу" :value="$item->title" required />

                <x-form.select
                    name="type"
                    label="Тип матеріалу"
                    :options="['news' => 'Новина', 'promotion' => 'Акція']"
                    :selected="$item->type"
                    required
                />

                <x-form.select
                    name="category_id"
                    label="Категорія"
                    :options="$categories->pluck('name', 'id')"
                    :selected="$item->category_id"
                    required
                />

                <x-form.textarea name="body" label="Текст матеріалу" :rows="8" :value="$item->body" required />

                <div class="mb-3">
                    <label class="form-label d-block">Медіафайли</label>
                    @foreach ($mediaFiles as $file)
                        <div class="form-check form-check-inline">
                            <input
                                class="form-check-input"
                                type="checkbox"
                                name="media_files[]"
                                id="media_{{ $file->id }}"
                                value="{{ $file->id }}"
                                {{ in_array($file->id, old('media_files', $item->mediaFiles->pluck('id')->toArray())) ? 'checked' : '' }}
                            >
                            <label class="form-check-label" for="media_{{ $file->id }}">{{ $file->file_name }}</label>
                        </div>
                    @endforeach
                    @error('media_files')
                        <div class="text-danger small">{{ $message }}</div>
                    @enderror
                </div>

                <div class="mb-3">
                    <label class="form-label d-block">Тарифи, до яких застосовується акція (M:M)</label>
                    @foreach ($tariffs as $tariff)
                        <div class="form-check form-check-inline">
                            <input
                                class="form-check-input"
                                type="checkbox"
                                name="tariffs[]"
                                id="tariff_{{ $tariff->id }}"
                                value="{{ $tariff->id }}"
                                {{ in_array($tariff->id, old('tariffs', $item->tariffs->pluck('id')->toArray())) ? 'checked' : '' }}
                            >
                            <label class="form-check-label" for="tariff_{{ $tariff->id }}">{{ $tariff->name }}</label>
                        </div>
                    @endforeach
                    @error('tariffs')
                        <div class="text-danger small">{{ $message }}</div>
                    @enderror
                </div>

                <button type="submit" class="btn btn-primary">Оновити</button>
                <a href="{{ route('content-items.index') }}" class="btn btn-secondary">Скасувати</a>
            </form>
        </div>
    </div>
@endsection
