<!DOCTYPE html>
<html lang="uk">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'CMS мобільного оператора') — Контент-платформа</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark mb-4">
        <div class="container">
            <a class="navbar-brand" href="{{ route('home') }}">CMS Оператора</a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="mainNav">
                <ul class="navbar-nav me-auto">
                    <li class="nav-item"><a class="nav-link" href="{{ route('content-items.index') }}">Контент</a></li>
                    <li class="nav-item"><a class="nav-link" href="{{ route('tariffs.index') }}">Тарифи</a></li>
                    <li class="nav-item"><a class="nav-link" href="{{ route('services.index') }}">Послуги</a></li>
                    <li class="nav-item"><a class="nav-link" href="{{ route('categories.index') }}">Категорії</a></li>
                    <li class="nav-item"><a class="nav-link" href="{{ route('subscriptions.index') }}">Підписки</a></li>
                </ul>
                {{-- Демо-перемикач ролі (тимчасово, до авторизації у ЛР №8) --}}
                <form method="GET" action="{{ route('demo.role') }}" class="d-flex align-items-center gap-2">
                    <span class="text-light small">Роль:</span>
                    <select name="role" class="form-select form-select-sm" style="width:auto" onchange="this.form.submit()">
                        @foreach (['subscriber' => 'Абонент', 'editor' => 'Редактор', 'administrator' => 'Адміністратор'] as $value => $label)
                            <option value="{{ $value }}" @selected(session('cms_role', 'subscriber') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </form>
            </div>
        </div>
    </nav>

    <div class="container">
        @if (session('success'))
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                {{ session('success') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        @endif

        @if (session('error'))
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                {{ session('error') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        @endif

        @yield('content')
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
