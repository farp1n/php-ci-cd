@extends('layouts.app')

@section('title', 'Нова категорія')

@section('content')
    <div class="card shadow-sm" style="max-width: 640px;">
        <div class="card-header bg-white"><h2 class="h4 mb-0">Створення категорії</h2></div>
        <div class="card-body">
            @if ($errors->any())
                <div class="alert alert-danger">Виправте помилки у формі нижче.</div>
            @endif

            <form action="{{ route('categories.store') }}" method="POST">
                @csrf

                <x-form.input name="name" label="Назва категорії" required />
                <x-form.input name="slug" label="Slug (порожньо — згенерується автоматично)" placeholder="novini-akczi" />

                <x-form.select
                    name="parent_id"
                    label="Батьківська категорія"
                    :options="$categories->pluck('name', 'id')"
                />

                <x-form.input name="sort_order" label="Порядок сортування" type="number" min="0" value="0" />

                <button type="submit" class="btn btn-success">Зберегти</button>
                <a href="{{ route('categories.index') }}" class="btn btn-secondary">Скасувати</a>
            </form>
        </div>
    </div>
@endsection
