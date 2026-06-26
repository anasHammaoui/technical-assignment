<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'الفواتير وعروض الأسعار')</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-royal-cream text-royal-ink antialiased">
    <header class="bg-royal-blue border-b-4 border-royal-gold">
        <div class="mx-auto max-w-5xl px-4 py-4 flex items-center justify-between">
            <a href="{{ route('invoices.create') }}" class="flex items-center gap-x-3">
                <span class="text-royal-gold text-2xl">◆</span>
                <span class="text-lg font-semibold text-white">نظام الفواتير وعروض الأسعار</span>
            </a>
            <a href="{{ route('invoices.create') }}"
               class="rounded-lg border border-royal-gold px-4 py-2 text-sm font-medium text-royal-gold-light transition hover:bg-royal-gold hover:text-royal-blue">
                + مستند جديد
            </a>
        </div>
    </header>

    <main class="mx-auto max-w-5xl px-4 py-8">
        @if (session('status'))
            <div class="mb-6 rounded-lg border border-emerald-300 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
                {{ session('status') }}
            </div>
        @endif

        @yield('content')
    </main>

    <footer class="mx-auto max-w-5xl px-4 py-8 text-center text-xs text-royal-blue/50">
        نموذج تقييم تقني — Laravel {{ Illuminate\Foundation\Application::VERSION }}
    </footer>

    @stack('scripts')
</body>
</html>
