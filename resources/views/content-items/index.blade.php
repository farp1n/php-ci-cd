@extends('layouts.app')

@section('title', 'Контент-матеріали')

@section('content')
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h1>Контент-матеріали</h1>
        @can('create', \App\Models\ContentItem::class)
            <a href="{{ route('content-items.create') }}" class="btn btn-primary">Додати новий матеріал</a>
        @endcan
    </div>

    <form method="GET" action="{{ route('content-items.index') }}" class="row g-2 mb-3">
        <div class="col-auto">
            <select name="type" class="form-select">
                <option value="">Усі типи</option>
                <option value="news" @selected(request('type') === 'news')>Новини</option>
                <option value="promotion" @selected(request('type') === 'promotion')>Акції</option>
            </select>
        </div>
        <div class="col-auto">
            <select name="status" class="form-select">
                <option value="">Усі статуси</option>
                @foreach (['draft' => 'Чернетка', 'pending' => 'На модерації', 'published' => 'Опубліковано', 'rejected' => 'Відхилено', 'scheduled' => 'Заплановано'] as $value => $label)
                    <option value="{{ $value }}" @selected(request('status') === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-auto">
            <button type="submit" class="btn btn-outline-secondary">Фільтрувати</button>
        </div>
    </form>

    <table class="table table-bordered table-striped align-middle">
        <thead class="table-dark">
            <tr>
                <th>ID</th>
                <th>Назва</th>
                <th>Тип</th>
                <th>Категорія</th>
                <th>Статус</th>
                <th>Тарифи</th>
                <th>Дата</th>
                <th>Дії</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($items as $item)
                <tr>
                    <td>{{ $item->id }}</td>
                    <td>{{ $item->title }}</td>
                    <td><span class="badge bg-{{ $item->type === 'news' ? 'primary' : 'success' }}">{{ $item->type === 'news' ? 'Новина' : 'Акція' }}</span></td>
                    <td>{{ $item->category->name ?? '—' }}</td>
                    <td><span class="badge bg-secondary">{{ $item->status }}</span></td>
                    <td>
                        @forelse ($item->tariffs as $tariff)
                            <span class="badge bg-info text-dark">{{ $tariff->name }}</span>
                        @empty
                            <span class="text-muted small">—</span>
                        @endforelse
                    </td>
                    <td>{{ $item->created_at->format('d.m.Y H:i') }}</td>
                    <td class="text-nowrap">
                        <a href="{{ route('content-items.show', $item) }}" class="btn btn-sm btn-info">Перегляд</a>
                        @can('update', $item)
                            <a href="{{ route('content-items.edit', $item) }}" class="btn btn-sm btn-warning">Редаг.</a>
                        @endcan
                        @can('delete', $item)
                            <form action="{{ route('content-items.destroy', $item) }}" method="POST" class="d-inline" onsubmit="return confirm('Дійсно видалити матеріал?');">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-sm btn-danger">Видалити</button>
                            </form>
                        @endcan
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="8" class="text-center text-muted">Матеріалів не знайдено.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    {{ $items->links('pagination::bootstrap-5') }}
@endsection
