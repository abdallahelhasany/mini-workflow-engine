@extends('layouts.app')
@section('title', 'Workflows')
@section('content')
<div class="flex items-end justify-between">
    <div>
        <h1 class="text-xl font-semibold tracking-tight text-slate-900">Workflows</h1>
        <p class="mt-1 text-sm text-slate-500">States and the transitions allowed between them.</p>
    </div>
    @can('create', App\Models\Workflow::class)
        <a href="{{ route('workflows.create') }}" class="rounded-md bg-slate-900 px-4 py-2 text-sm font-medium text-white hover:bg-slate-700">New workflow</a>
    @endcan
</div>
<div class="mt-6 grid gap-4 md:grid-cols-2">
    @foreach($workflows as $w)
    <a href="{{ route('workflows.show', $w) }}" class="block rounded-xl border border-stone-200 bg-white p-5 shadow-sm transition hover:border-stone-300 hover:shadow">
        <h2 class="font-semibold text-slate-900">{{ $w->name }}</h2>
        <p class="mt-1 line-clamp-2 text-sm text-slate-500">{{ $w->description }}</p>
        <p class="mt-4 text-xs text-slate-500">{{ $w->states_count }} states · {{ $w->transitions_count }} transitions · {{ $w->requests_count }} requests</p>
    </a>
    @endforeach
</div>
@endsection
