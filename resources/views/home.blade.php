@extends('layouts.app')

@section('title', 'Головна')

@section('content')
    <div class="p-5 mb-4 bg-light rounded-3 shadow-sm">
        <h1 class="display-5 fw-bold">Система контенту мобільного оператора</h1>
        <p class="col-md-8 fs-5">
            Управління контент-матеріалами, тарифними пакетами, додатковими послугами,
            категоріями та підписками абонентів. Лабораторна робота №7 —
            подання даних засобами Blade (SSR), форми з CSRF-захистом та валідацією.
        </p>
        <a href="{{ route('content-items.index') }}" class="btn btn-primary btn-lg">Перейти до контенту</a>
        <a href="{{ route('content-items.create') }}" class="btn btn-outline-primary btn-lg">Додати матеріал</a>
    </div>

    <div class="row g-3">
        <div class="col-md-4">
            <div class="card h-100">
                <div class="card-body">
                    <h5 class="card-title">Контент-матеріали</h5>
                    <p class="card-text">Новини та акції з модерацією, категоріями, медіа та прив'язкою до тарифів.</p>
                    <a href="{{ route('content-items.index') }}" class="btn btn-sm btn-primary">Відкрити</a>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card h-100">
                <div class="card-body">
                    <h5 class="card-title">Тарифи</h5>
                    <p class="card-text">Тарифні пакети з лімітами трафіку, хвилин і SMS.</p>
                    <a href="{{ route('tariffs.index') }}" class="btn btn-sm btn-primary">Відкрити</a>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card h-100">
                <div class="card-body">
                    <h5 class="card-title">Підписки</h5>
                    <p class="card-text">Підключення абонентів до додаткових послуг оператора.</p>
                    <a href="{{ route('subscriptions.index') }}" class="btn btn-sm btn-primary">Відкрити</a>
                </div>
            </div>
        </div>
    </div>
@endsection
