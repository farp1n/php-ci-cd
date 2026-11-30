@extends('layouts.app')

@section('title', $item->title)

@section('content')
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h1>{{ $item->title }}</h1>
        <div>
            <a href="{{ route('content-items.edit', $item) }}" class="btn btn-warning">Редагувати</a>
            <a href="{{ route('content-items.index') }}" class="btn btn-secondary">До списку</a>
        </div>
    </div>

    <div class="row">
        <div class="col-md-8">
            <div class="card mb-3">
                <div class="card-body">
                    <p class="text-muted small">
                        Опубліковано: {{ $item->created_at->format('d.m.Y H:i') }} |
                        Статус: <span class="badge bg-secondary">{{ $item->status }}</span> |
                        Переглядів: {{ $item->views_count }}
                    </p>
                    <hr>
                    <div>{!! nl2br(e($item->body)) !!}</div>
                </div>
            </div>

            <div class="card">
                <div class="card-header bg-white"><h2 class="h5 mb-0">Історія ревізій</h2></div>
                <ul class="list-group list-group-flush">
                    @forelse ($item->revisions as $revision)
                        <li class="list-group-item">
                            <small class="text-muted">{{ $revision->created_at->format('d.m.Y H:i') }}</small>
                            <div>{{ \Illuminate\Support\Str::limit($revision->body, 120) }}</div>
                        </li>
                    @empty
                        <li class="list-group-item text-muted">Ревізій немає.</li>
                    @endforelse
                </ul>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card mb-3">
                <div class="card-header bg-white"><h2 class="h5 mb-0">Параметри</h2></div>
                <ul class="list-group list-group-flush">
                    <li class="list-group-item"><strong>Тип:</strong> {{ $item->type === 'news' ? 'Новина' : 'Акція' }}</li>
                    <li class="list-group-item"><strong>Категорія:</strong> {{ $item->category->name ?? '—' }}</li>
                    <li class="list-group-item"><strong>Автор:</strong> {{ $item->author->name ?? '—' }}</li>
                    <li class="list-group-item"><strong>Slug:</strong> {{ $item->slug }}</li>
                </ul>
            </div>

            <div class="card mb-3">
                <div class="card-header bg-white"><h2 class="h5 mb-0">Медіафайли</h2></div>
                <ul class="list-group list-group-flush">
                    @forelse ($item->mediaFiles as $file)
                        <li class="list-group-item">{{ $file->file_name }} <small class="text-muted">({{ $file->mime_type }})</small></li>
                    @empty
                        <li class="list-group-item text-muted">Немає вкладень.</li>
                    @endforelse
                </ul>
            </div>

            <div class="card">
                <div class="card-header bg-white"><h2 class="h5 mb-0">Пов'язані тарифи</h2></div>
                <ul class="list-group list-group-flush">
                    @forelse ($item->tariffs as $tariff)
                        <li class="list-group-item">
                            <a href="{{ route('tariffs.show', $tariff) }}">{{ $tariff->name }}</a>
                            <small class="text-muted">— {{ $tariff->monthly_fee }} грн/міс</small>
                        </li>
                    @empty
                        <li class="list-group-item text-muted">Не прив'язано.</li>
                    @endforelse
                </ul>
            </div>
        </div>
    </div>
@endsection
