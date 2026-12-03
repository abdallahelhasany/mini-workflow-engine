<!DOCTYPE html>
<html lang="en" class="h-full bg-cream">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Requests') · Flowdesk</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.14.1/dist/cdn.min.js"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&display=swap" rel="stylesheet">
    <script>
        tailwind.config = {theme: {extend: {colors: {
            brand: {DEFAULT: '#2E343A', ink: '#1A1E22'}, ink: '#1A1E22', sky: '#7C848C', mist: '#E7E7E3', cream: '#F4F4F2',
            surface: '#FFFFFF', body: '#1B1E21', muted: '#6B7075', line: '#E1E1DD', danger: '#A8453C', warn: '#B07A2A', ok: '#4E7F63'
        }, fontFamily: {sans: ['Inter', 'ui-sans-serif', 'system-ui', 'sans-serif']}}}};
    </script>
    <style>[x-cloak]{display:none!important}body{font-family:Inter,ui-sans-serif,system-ui,sans-serif;font-size:14px;letter-spacing:0}
        table{font-variant-numeric:tabular-nums} h1{letter-spacing:-0.01em}
        input:focus,select:focus,textarea:focus{outline:none;box-shadow:0 0 0 2px rgba(150, 66, 44, .35);border-color:#2E343A}
        ::selection{background:#E7E7E3}
        html,body{overflow-x:hidden}
        @media (max-width:639px){input:not([type=checkbox]):not([type=radio]),select,textarea{font-size:16px!important;min-height:44px}button,a.rounded-lg.px-4{min-height:44px;display:inline-flex;align-items:center;justify-content:center}input[type=checkbox],input[type=radio]{width:1.25rem;height:1.25rem}h1{overflow-wrap:anywhere}}h1,h2,h3{font-family:'DM Sans',Inter,ui-sans-serif,system-ui,sans-serif;letter-spacing:-0.01em}
        ::selection{background:#E7E7E3}</style>
</head>
<body class="h-full text-ink antialiased">
<div class="min-h-full">
    @auth
    <header class="border-b border-line bg-surface">
        <div class="mx-auto flex max-w-6xl flex-wrap items-center gap-x-4 gap-y-1 px-4 py-2 sm:h-14 sm:gap-x-8 sm:px-6 sm:py-0">
                <a href="{{ route('requests.index') }}" class="order-1 flex items-center gap-2 text-sm font-semibold tracking-tight text-ink">
                    <span class="font-semibold text-ink">Abdallah Elhasany</span> <span class="font-normal text-muted">Flowdesk</span>
                </a>
                <nav class="order-3 flex w-full gap-1 text-sm sm:order-2 sm:w-auto">
                    @php $nav = ['requests.index' => ['Requests', 'requests*'], 'workflows.index' => ['Workflows', 'workflows*']]; @endphp
                    @foreach($nav as $route => [$label, $pattern])
                        <a href="{{ route($route) }}" class="rounded-lg px-3 py-1.5 {{ request()->is($pattern) ? 'bg-mist/50 font-medium text-brand' : 'text-muted hover:text-ink' }}">{{ $label }}</a>
                    @endforeach
                </nav>
            <div class="order-2 ml-auto flex items-center gap-3 text-sm sm:order-3 sm:gap-4">
                <span class="text-muted"><span class="hidden sm:inline">{{ auth()->user()->name }}</span> <span class="sm:ml-1 rounded bg-mist/50 px-1.5 py-0.5 text-xs text-body">{{ auth()->user()->role }}</span></span>
                <form method="POST" action="{{ route('logout') }}">@csrf
                    <button class="px-1 text-muted hover:text-ink">Sign out</button>
                </form>
            </div>
        </div>
    </header>
    @endauth

    <main class="mx-auto max-w-6xl px-4 py-6 sm:px-6 sm:py-8">
        @if(session('status'))
            <div class="mb-6 rounded-lg border border-ok/30 bg-ok/10 px-4 py-3 text-sm text-ok" role="status">{{ session('status') }}</div>
        @endif
        @yield('content')
    </main>
    <footer class="mx-auto max-w-6xl px-4 pb-8 sm:px-6 text-xs text-muted">Abdallah Elhasany | عبدالله الحسني</footer>
</div>
</body>
</html>
