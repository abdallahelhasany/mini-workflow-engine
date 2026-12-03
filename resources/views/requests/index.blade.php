@extends('layouts.app')
@section('title', 'Requests')
@section('content')
<div class="flex flex-wrap items-end justify-between gap-3">
    <div>
        <h1 class="text-2xl font-semibold tracking-tight text-ink">Requests</h1>
        <p class="mt-1 text-sm text-muted">Every request moves only along the transitions its workflow allows.</p>
    </div>
    @can('create', App\Models\WorkflowRequest::class)
        <a href="{{ route('requests.create') }}" class="rounded-lg bg-brand px-4 py-2 text-sm font-medium text-white hover:bg-ink">New request</a>
    @endcan
</div>

<form method="GET" class="mt-6 grid grid-cols-2 items-center gap-3 sm:flex sm:flex-wrap">
    <input type="search" name="q" value="{{ request('q') }}" placeholder="Search title or reference" class="col-span-2 w-full rounded-lg sm:w-64 sm:col-auto border border-line bg-white px-3 py-2 text-sm focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/35">
    <select name="workflow" onchange="this.form.submit()" class="min-w-0 rounded-lg border border-line bg-white px-3 py-2 text-sm">
        <option value="">All workflows</option>
        @foreach($workflows as $w)<option value="{{ $w->id }}" @selected(request('workflow') == $w->id)>{{ $w->name }}</option>@endforeach
    </select>
    @if($states->isNotEmpty())
        <select name="state" onchange="this.form.submit()" class="min-w-0 rounded-lg border border-line bg-white px-3 py-2 text-sm">
            <option value="">Any state</option>
            @foreach($states as $s)<option value="{{ $s->id }}" @selected(request('state') == $s->id)>{{ $s->name }}</option>@endforeach
        </select>
    @endif
    <button class="rounded-lg border border-line bg-white px-4 py-2 text-sm text-body hover:bg-mist/30">Filter</button>
    @if(request()->hasAny(['q','workflow','state']))<a href="{{ route('requests.index') }}" class="text-sm text-muted hover:text-ink">Clear</a>@endif
</form>

<div class="mt-4 space-y-3 md:hidden">
@forelse($requests as $r)
    <a href="{{ route('requests.show', $r) }}" class="block rounded-xl border border-line bg-white p-4 active:bg-mist/30">
        <div class="flex items-start justify-between gap-3">
            <span class="font-mono text-xs text-muted">{{ $r->reference }}</span>
            @include('partials.state-badge', ['state' => $r->currentState])
        </div>
        <p class="mt-1.5 break-words font-medium text-ink">{{ $r->title }}</p>
        <p class="mt-1 text-xs text-muted">{{ $r->workflow->name }} · {{ $r->creator->name }} · {{ $r->updated_at->diffForHumans() }}</p>
    </a>
@empty
    <p class="rounded-xl border border-line bg-white px-4 py-10 text-center text-sm text-muted">No requests match.</p>
@endforelse
</div>
<div class="mt-4 hidden overflow-x-auto rounded-xl border border-line bg-white md:block">
    <table class="min-w-full divide-y divide-line text-sm">
        <thead class="bg-mist/30 text-left text-xs text-muted">
            <tr><th class="px-4 py-3 font-medium">Reference</th><th class="px-4 py-3 font-medium">Title</th><th class="px-4 py-3 font-medium">Workflow</th><th class="px-4 py-3 font-medium">State</th><th class="px-4 py-3 font-medium">Created by</th><th class="px-4 py-3 font-medium">Updated</th></tr>
        </thead>
        <tbody class="divide-y divide-line">
        @forelse($requests as $r)
            <tr class="hover:bg-mist/30">
                <td class="whitespace-nowrap px-4 py-3 font-mono text-xs text-muted">{{ $r->reference }}</td>
                <td class="px-4 py-3"><a href="{{ route('requests.show', $r) }}" class="font-medium text-ink hover:text-ink">{{ $r->title }}</a></td>
                <td class="px-4 py-3 text-body">{{ $r->workflow->name }}</td>
                <td class="px-4 py-3">@include('partials.state-badge', ['state' => $r->currentState])</td>
                <td class="px-4 py-3 text-body">{{ $r->creator->name }}</td>
                <td class="whitespace-nowrap px-4 py-3 text-muted" title="{{ $r->updated_at }}">{{ $r->updated_at->diffForHumans() }}</td>
            </tr>
        @empty
            <tr><td colspan="6" class="px-4 py-12 text-center text-muted">No requests match.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
<div class="mt-4">{{ $requests->links() }}</div>
@endsection
