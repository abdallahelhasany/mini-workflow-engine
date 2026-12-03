@extends('layouts.app')
@section('title', 'Requests')
@section('content')
<div class="flex items-end justify-between">
    <div>
        <h1 class="text-xl font-semibold tracking-tight text-slate-900">Requests</h1>
        <p class="mt-1 text-sm text-slate-500">Every request moves only along the transitions its workflow allows.</p>
    </div>
    @can('create', App\Models\WorkflowRequest::class)
        <a href="{{ route('requests.create') }}" class="rounded-md bg-slate-900 px-4 py-2 text-sm font-medium text-white hover:bg-slate-700">New request</a>
    @endcan
</div>

<form method="GET" class="mt-6 flex flex-wrap items-center gap-3">
    <input type="search" name="q" value="{{ request('q') }}" placeholder="Search title or reference" class="w-64 rounded-md border border-slate-300 bg-white px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none focus:ring-1 focus:ring-indigo-500">
    <select name="workflow" onchange="this.form.submit()" class="rounded-md border border-slate-300 bg-white px-3 py-2 text-sm">
        <option value="">All workflows</option>
        @foreach($workflows as $w)<option value="{{ $w->id }}" @selected(request('workflow') == $w->id)>{{ $w->name }}</option>@endforeach
    </select>
    @if($states->isNotEmpty())
        <select name="state" onchange="this.form.submit()" class="rounded-md border border-slate-300 bg-white px-3 py-2 text-sm">
            <option value="">Any state</option>
            @foreach($states as $s)<option value="{{ $s->id }}" @selected(request('state') == $s->id)>{{ $s->name }}</option>@endforeach
        </select>
    @endif
    <button class="rounded-md border border-slate-300 bg-white px-3 py-2 text-sm text-slate-700 hover:bg-stone-50">Filter</button>
    @if(request()->hasAny(['q','workflow','state']))<a href="{{ route('requests.index') }}" class="text-sm text-slate-500 hover:text-slate-900">Clear</a>@endif
</form>

<div class="mt-4 overflow-hidden rounded-xl border border-stone-200 bg-white shadow-sm">
    <table class="min-w-full divide-y divide-stone-200 text-sm">
        <thead class="bg-stone-50 text-left text-xs uppercase tracking-wide text-slate-500">
            <tr><th class="px-4 py-3 font-medium">Reference</th><th class="px-4 py-3 font-medium">Title</th><th class="px-4 py-3 font-medium">Workflow</th><th class="px-4 py-3 font-medium">State</th><th class="px-4 py-3 font-medium">Created by</th><th class="px-4 py-3 font-medium">Updated</th></tr>
        </thead>
        <tbody class="divide-y divide-stone-100">
        @forelse($requests as $r)
            <tr class="hover:bg-stone-50">
                <td class="whitespace-nowrap px-4 py-3 font-mono text-xs text-slate-500">{{ $r->reference }}</td>
                <td class="px-4 py-3"><a href="{{ route('requests.show', $r) }}" class="font-medium text-slate-900 hover:text-indigo-600">{{ $r->title }}</a></td>
                <td class="px-4 py-3 text-slate-600">{{ $r->workflow->name }}</td>
                <td class="px-4 py-3">@include('partials.state-badge', ['state' => $r->currentState])</td>
                <td class="px-4 py-3 text-slate-600">{{ $r->creator->name }}</td>
                <td class="whitespace-nowrap px-4 py-3 text-slate-500" title="{{ $r->updated_at }}">{{ $r->updated_at->diffForHumans() }}</td>
            </tr>
        @empty
            <tr><td colspan="6" class="px-4 py-12 text-center text-slate-500">No requests match.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
<div class="mt-4">{{ $requests->links() }}</div>
@endsection
