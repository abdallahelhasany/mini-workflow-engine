@extends('layouts.app')
@section('title', $workflow->name)
@section('content')
<a href="{{ route('workflows.index') }}" class="text-sm text-muted hover:text-ink">← Workflows</a>
<h1 class="mt-2 text-2xl font-semibold tracking-tight text-ink">{{ $workflow->name }}</h1>
<p class="mt-1 max-w-2xl text-sm text-muted">{{ $workflow->description }}</p>
<p class="mt-2 text-xs text-muted">{{ $workflow->requests_count }} requests use this workflow.</p>

<div class="mt-8 overflow-hidden rounded-xl border border-line bg-white">
    <table class="min-w-full divide-y divide-line text-sm">
        <thead class="bg-mist/30 text-left text-xs text-muted">
            <tr><th class="px-4 py-3 font-medium">State</th><th class="px-4 py-3 font-medium">Role</th><th class="px-4 py-3 font-medium">Can move to</th></tr>
        </thead>
        <tbody class="divide-y divide-line">
        @foreach($workflow->states as $state)
            <tr>
                <td class="px-4 py-3 align-top">@include('partials.state-badge', ['state' => $state])</td>
                <td class="px-4 py-3 align-top text-body">{{ $state->is_initial ? 'Start' : ($state->is_final ? 'Final' : 'Intermediate') }}</td>
                <td class="px-4 py-3">
                    @forelse($state->outgoing as $t)
                        <div class="flex items-center gap-2 py-0.5 text-body">
                            <span class="text-muted">→</span> @include('partials.state-badge', ['state' => $t->to])
                            <span class="text-xs text-muted">{{ $t->label }}{{ $t->requires_comment ? ' · comment required' : '' }}</span>
                        </div>
                    @empty
                        <span class="text-muted">{{ $state->is_final ? 'Nowhere (final)' : 'No outgoing transitions' }}</span>
                    @endforelse
                </td>
            </tr>
        @endforeach
        </tbody>
    </table>
</div>
@endsection
