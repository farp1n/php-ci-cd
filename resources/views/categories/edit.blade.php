@extends('layouts.app')

@section('title', 'Редагувати категорію')

@section('content')
    <div class="card shadow-sm" style="max-width: 640px;">
        <div class="card-header bg-white"><h2 class="h4 mb-0">Редагування категорії #{{ $category->id }}</h2></div>
        <div class="card-body">
            @if ($errors->any())
                <div class="alert alert-danger">Виправте помилки у формі нижче.</div>
            @endif

            <form action="{{ route('categories.update', $category) }}" method="POST">
                @csrf
                @method('PUT')

                <x-form.input name="name" label="Назва категорії" :value="$category->name" required />
                <x-form.input name="slug" label="Slug" :value="$category->slug" />

                <x-form.select
                    name="parent_id"
                    label="Батьківська категорія"
                    :options="$categories->pluck('name', 'id')"
                    :selected="$category->parent_id"
                />

                <x-form.input name="sort_order" label="Порядок сортування" type="number" min="0" :value="$category->sort_order" />

                <button type="submit" class="btn btn-primary">Оновити</button>
                <a href="{{ route('categories.index') }}" class="btn btn-secondary">Скасувати</a>
            </form>
        </div>
    </div>
@endsection
