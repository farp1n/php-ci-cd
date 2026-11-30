@extends('layouts.app')

@section('title', 'Категорії')

@section('content')
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h1>Категорії контенту</h1>
        <a href="{{ route('categories.create') }}" class="btn btn-primary">Додати категорію</a>
    </div>

    <table class="table table-bordered table-striped align-middle">
        <thead class="table-dark">
            <tr>
                <th>Назва</th>
                <th>Slug</th>
                <th>Батьківська</th>
                <th>Порядок</th>
                <th>Матеріалів</th>
                <th>Дії</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($categories as $category)
                <tr>
                    <td><a href="{{ route('categories.show', $category) }}">{{ $category->name }}</a></td>
                    <td><code>{{ $category->slug }}</code></td>
                    <td>{{ $category->parent->name ?? '—' }}</td>
                    <td>{{ $category->sort_order }}</td>
                    <td>{{ $category->content_items_count }}</td>
                    <td class="text-nowrap">
                        <a href="{{ route('categories.edit', $category) }}" class="btn btn-sm btn-warning">Редаг.</a>
                        <form action="{{ route('categories.destroy', $category) }}" method="POST" class="d-inline" onsubmit="return confirm('Дійсно видалити категорію?');">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-sm btn-danger">Видалити</button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" class="text-center text-muted">Категорій не знайдено.</td></tr>
            @endforelse
        </tbody>
    </table>
@endsection
