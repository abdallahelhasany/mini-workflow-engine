@extends('layouts.app')
@section('title', $req->reference)
@section('content')
<a href="{{ route('requests.index') }}" class="text-sm text-slate-500 hover:text-slate-900">← Requests</a>

@if(session('transition_error'))
    <div class="mt-4 rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800" role="alert" id="transition-error">
        <p class="font-medium">Transition rejected</p>
        <p class="mt-0.5">{{ session('transition_error') }}</p>
    </div>
@endif

<div class="mt-3 flex flex-wrap items-start justify-between gap-4">
    <div>
        <p class="font-mono text-xs text-slate-500">{{ $req->reference }} · {{ $req->workflow->name }}</p>
        <h1 class="mt-1 text-2xl font-semibold tracking-tight text-slate-900">{{ $req->title }}</h1>
        <p class="mt-2 text-sm text-slate-500">Opened by {{ $req->creator->name }} on {{ $req->created_at->format('M j, Y') }}</p>
    </div>
    <div class="text-right">
        <p class="text-xs uppercase tracking-wide text-slate-500">Current state</p>
        <div class="mt-1">@include('partials.state-badge', ['state' => $req->currentState])</div>
        @if($req->currentState->is_final)<p class="mt-1 text-xs text-slate-500">Final state</p>@endif
    </div>
</div>

<div class="mt-8 grid gap-8 lg:grid-cols-3">
    <div class="space-y-8 lg:col-span-2">
        @if($req->description)
        <section class="rounded-xl border border-stone-200 bg-white p-6 shadow-sm">
            <h2 class="text-sm font-semibold text-slate-900">Details</h2>
            <p class="mt-2 whitespace-pre-line text-sm leading-relaxed text-slate-600">{{ $req->description }}</p>
        </section>
        @endif

        <section class="rounded-xl border border-stone-200 bg-white p-6 shadow-sm">
            <h2 class="text-sm font-semibold text-slate-900">Timeline</h2>
            <ol class="mt-5" id="timeline">
                @foreach($req->logs->reverse() as $log)
                <li class="relative pb-6 pl-8 last:pb-0">
                    @unless($loop->last)<span class="absolute left-[7px] top-4 h-full w-px bg-stone-200"></span>@endunless
                    <span class="absolute left-0 top-1 h-4 w-4 rounded-full border-2 {{ $loop->first ? 'border-indigo-500 bg-indigo-100' : 'border-stone-300 bg-white' }}"></span>
                    <div class="flex flex-wrap items-baseline justify-between gap-2">
                        <p class="text-sm text-slate-800">
                            @if($log->from_state_name)
                                <span class="font-medium">{{ $log->from_state_name }}</span> <span class="text-slate-400">→</span> <span class="font-medium">{{ $log->to_state_name }}</span>
                            @else
                                Created in <span class="font-medium">{{ $log->to_state_name }}</span>
                            @endif
                        </p>
                        <time class="text-xs text-slate-500" datetime="{{ $log->created_at->toIso8601String() }}" title="{{ $log->created_at }}">{{ $log->created_at->format('M j, Y · H:i T') }}</time>
                    </div>
                    <p class="mt-0.5 text-xs text-slate-500">by {{ $log->actor_name }} · step {{ $log->sequence }}</p>
                    @if($log->comment)<p class="mt-2 rounded-md bg-stone-50 px-3 py-2 text-sm text-slate-600">{{ $log->comment }}</p>@endif
                </li>
                @endforeach
            </ol>
        </section>
    </div>

    <aside class="space-y-6">
        @can('transition', $req)
        <section class="rounded-xl border border-stone-200 bg-white p-6 shadow-sm">
            <h2 class="text-sm font-semibold text-slate-900">Move request</h2>
            @if($req->currentState->is_final)
                <p class="mt-3 text-sm text-slate-500">This request is in a final state. It cannot move any further.</p>
            @endif
            <form method="POST" action="{{ route('requests.transition', $req) }}" class="mt-4 space-y-4">
                @csrf
                <input type="hidden" name="expected_state_id" value="{{ $req->current_state_id }}">
                <div>
                    <label for="to_state_id" class="block text-sm font-medium text-slate-700">Move to</label>
                    <select id="to_state_id" name="to_state_id" required class="mt-1 w-full rounded-md border border-slate-300 bg-white px-3 py-2 text-sm">
                        @if($allowed->isNotEmpty())
                        <optgroup label="Allowed">
                            @foreach($allowed as $t)<option value="{{ $t->to_state_id }}">{{ $t->label }} → {{ $t->to->name }}{{ $t->requires_comment ? ' (comment required)' : '' }}</option>@endforeach
                        </optgroup>
                        @endif
                        @if($otherStates->isNotEmpty())
                        <optgroup label="Not allowed from here">
                            @foreach($otherStates as $s)<option value="{{ $s->id }}">{{ $s->name }}</option>@endforeach
                        </optgroup>
                        @endif
                    </select>
                </div>
                <div>
                    <label for="comment" class="block text-sm font-medium text-slate-700">Comment</label>
                    <textarea id="comment" name="comment" rows="3" maxlength="2000" placeholder="Why is this moving?" class="mt-1 w-full rounded-md border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none focus:ring-1 focus:ring-indigo-500">{{ old('comment') }}</textarea>
                    @error('comment')<p class="mt-1 text-sm text-rose-600">{{ $message }}</p>@enderror
                </div>
                <button class="w-full rounded-md bg-slate-900 px-4 py-2 text-sm font-medium text-white hover:bg-slate-700">Move request</button>
                <p class="text-xs text-slate-500">Moves outside the workflow are listed so you can see the guard work: the server refuses them and nothing changes.</p>
            </form>
        </section>
        @endcan

        <section class="rounded-xl border border-stone-200 bg-white p-6 shadow-sm">
            <h2 class="text-sm font-semibold text-slate-900">Workflow</h2>
            <a href="{{ route('workflows.show', $req->workflow) }}" class="mt-1 block text-sm text-indigo-600 hover:underline">{{ $req->workflow->name }}</a>
            <div class="mt-3 flex flex-wrap gap-1.5">@foreach($req->workflow->states as $s)@include('partials.state-badge', ['state' => $s])@endforeach</div>
        </section>
    </aside>
</div>
@endsection
