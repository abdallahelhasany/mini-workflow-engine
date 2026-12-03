@extends('layouts.app')
@section('title', $workflow->name)
@section('content')
<a href="{{ route('workflows.index') }}" class="text-sm text-slate-500 hover:text-slate-900">← Workflows</a>
<h1 class="mt-2 text-2xl font-semibold tracking-tight text-slate-900">{{ $workflow->name }}</h1>
<p class="mt-1 max-w-2xl text-sm text-slate-500">{{ $workflow->description }}</p>
<p class="mt-2 text-xs text-slate-500">{{ $workflow->requests_count }} requests use this workflow.</p>

<div class="mt-8 overflow-hidden rounded-xl border border-stone-200 bg-white shadow-sm">
    <table class="min-w-full divide-y divide-stone-200 text-sm">
        <thead class="bg-stone-50 text-left text-xs uppercase tracking-wide text-slate-500">
            <tr><th class="px-4 py-3 font-medium">State</th><th class="px-4 py-3 font-medium">Role</th><th class="px-4 py-3 font-medium">Can move to</th></tr>
        </thead>
        <tbody class="divide-y divide-stone-100">
        @foreach($workflow->states as $state)
            <tr>
                <td class="px-4 py-3 align-top">@include('partials.state-badge', ['state' => $state])</td>
                <td class="px-4 py-3 align-top text-slate-600">{{ $state->is_initial ? 'Start' : ($state->is_final ? 'Final' : 'Intermediate') }}</td>
                <td class="px-4 py-3">
                    @forelse($state->outgoing as $t)
                        <div class="flex items-center gap-2 py-0.5 text-slate-600">
                            <span class="text-slate-400">→</span> @include('partials.state-badge', ['state' => $t->to])
                            <span class="text-xs text-slate-500">{{ $t->label }}{{ $t->requires_comment ? ' · comment required' : '' }}</span>
                        </div>
                    @empty
                        <span class="text-slate-400">{{ $state->is_final ? 'Nowhere (final)' : 'No outgoing transitions' }}</span>
                    @endforelse
                </td>
            </tr>
        @endforeach
        </tbody>
    </table>
</div>
@endsection
