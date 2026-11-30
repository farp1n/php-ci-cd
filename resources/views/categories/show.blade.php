@extends('layouts.app')

@section('title', $category->name)

@section('content')
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h1>{{ $category->name }}</h1>
        <div>
            <a href="{{ route('categories.edit', $category) }}" class="btn btn-warning">Редагувати</a>
            <a href="{{ route('categories.index') }}" class="btn btn-secondary">До списку</a>
        </div>
    </div>

    <div class="row">
        <div class="col-md-4">
            <div class="card mb-3">
                <div class="card-header bg-white"><h2 class="h5 mb-0">Параметри</h2></div>
                <ul class="list-group list-group-flush">
                    <li class="list-group-item"><strong>Slug:</strong> <code>{{ $category->slug }}</code></li>
                    <li class="list-group-item"><strong>Батьківська:</strong> {{ $category->parent->name ?? '—' }}</li>
                    <li class="list-group-item"><strong>Порядок:</strong> {{ $category->sort_order }}</li>
                </ul>
            </div>
            <div class="card">
                <div class="card-header bg-white"><h2 class="h5 mb-0">Підкатегорії</h2></div>
                <ul class="list-group list-group-flush">
                    @forelse ($category->children as $child)
                        <li class="list-group-item"><a href="{{ route('categories.show', $child) }}">{{ $child->name }}</a></li>
                    @empty
                        <li class="list-group-item text-muted">Немає.</li>
                    @endforelse
                </ul>
            </div>
        </div>
        <div class="col-md-8">
            <div class="card">
                <div class="card-header bg-white"><h2 class="h5 mb-0">Матеріали категорії</h2></div>
                <table class="table table-striped mb-0">
                    <thead>
                        <tr><th>Назва</th><th>Тип</th><th>Статус</th><th></th></tr>
                    </thead>
                    <tbody>
                        @forelse ($category->contentItems as $item)
                            <tr>
                                <td>{{ $item->title }}</td>
                                <td>{{ $item->type === 'news' ? 'Новина' : 'Акція' }}</td>
                                <td><span class="badge bg-secondary">{{ $item->status }}</span></td>
                                <td><a href="{{ route('content-items.show', $item) }}" class="btn btn-sm btn-info">Перегляд</a></td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="text-center text-muted">Матеріалів немає.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
