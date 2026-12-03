@extends('layouts.app')
@section('title', 'Workflows')
@section('content')
<div class="flex flex-wrap items-end justify-between gap-3">
    <div>
        <h1 class="text-2xl font-semibold tracking-tight text-ink">Workflows</h1>
        <p class="mt-1 text-sm text-muted">States and the transitions allowed between them.</p>
    </div>
    @can('create', App\Models\Workflow::class)
        <a href="{{ route('workflows.create') }}" class="rounded-lg bg-brand px-4 py-2 text-sm font-medium text-white hover:bg-ink">New workflow</a>
    @endcan
</div>
<div class="mt-6 grid gap-4 md:grid-cols-2">
    @foreach($workflows as $w)
    <a href="{{ route('workflows.show', $w) }}" class="block rounded-xl border border-line bg-white p-5 hover:border-brand">
        <h2 class="font-semibold text-ink">{{ $w->name }}</h2>
        <p class="mt-1 line-clamp-2 text-sm text-muted">{{ $w->description }}</p>
        <p class="mt-4 text-xs text-muted">{{ $w->states_count }} states · {{ $w->transitions_count }} transitions · {{ $w->requests_count }} requests</p>
    </a>
    @endforeach
</div>
@endsection
