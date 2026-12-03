<!DOCTYPE html>
<html lang="en" class="h-full bg-stone-50">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Requests') · Flowdesk</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.14.1/dist/cdn.min.js"></script>
    <style>[x-cloak]{display:none!important}body{font-family:ui-sans-serif,system-ui,-apple-system,"Segoe UI",Roboto,sans-serif}</style>
</head>
<body class="h-full text-slate-800 antialiased">
<div class="min-h-full">
    @auth
    <header class="border-b border-stone-200 bg-white">
        <div class="mx-auto flex h-14 max-w-6xl items-center justify-between px-6">
            <div class="flex items-center gap-8">
                <a href="{{ route('requests.index') }}" class="flex items-center gap-2 text-sm font-semibold tracking-tight text-slate-900">
                    <span class="inline-block h-2.5 w-2.5 rounded-full bg-indigo-500"></span> Flowdesk
                </a>
                <nav class="flex gap-1 text-sm">
                    @php $nav = ['requests.index' => ['Requests', 'requests*'], 'workflows.index' => ['Workflows', 'workflows*']]; @endphp
                    @foreach($nav as $route => [$label, $pattern])
                        <a href="{{ route($route) }}" class="rounded-md px-3 py-1.5 {{ request()->is($pattern) ? 'bg-stone-100 font-medium text-slate-900' : 'text-slate-500 hover:text-slate-900' }}">{{ $label }}</a>
                    @endforeach
                </nav>
            </div>
            <div class="flex items-center gap-4 text-sm">
                <span class="text-slate-500">{{ auth()->user()->name }} <span class="ml-1 rounded bg-stone-100 px-1.5 py-0.5 text-xs text-slate-600">{{ auth()->user()->role }}</span></span>
                <form method="POST" action="{{ route('logout') }}">@csrf
                    <button class="text-slate-500 hover:text-slate-900">Sign out</button>
                </form>
            </div>
        </div>
    </header>
    @endauth

    <main class="mx-auto max-w-6xl px-6 py-8">
        @if(session('status'))
            <div class="mb-6 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800" role="status">{{ session('status') }}</div>
        @endif
        @yield('content')
    </main>
</div>
</body>
</html>
