@extends('layouts.app')
@section('title', 'New workflow')
@section('content')
@php
    $oldStates = old('states') ?: [
        ['name' => 'Draft', 'color' => 'slate', 'is_final' => false],
        ['name' => 'In review', 'color' => 'amber', 'is_final' => false],
        ['name' => 'Done', 'color' => 'emerald', 'is_final' => true],
    ];
    $oldTransitions = old('transitions') ?: [
        ['from' => 0, 'to' => 1, 'label' => 'Submit', 'requires_comment' => false],
        ['from' => 1, 'to' => 2, 'label' => 'Approve', 'requires_comment' => false],
    ];
@endphp
<a href="{{ route('workflows.index') }}" class="text-sm text-muted hover:text-ink">← Workflows</a>
<h1 class="mt-2 text-2xl font-semibold tracking-tight text-ink">New workflow</h1>

@if($errors->any())
<div class="mt-4 rounded-lg border border-danger/30 bg-danger/10 px-4 py-3 text-sm text-danger" role="alert">
    <p class="font-medium">The workflow could not be saved</p>
    <ul class="mt-1 list-inside list-disc">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
</div>
@endif

<form method="POST" action="{{ route('workflows.store') }}" class="mt-6 space-y-6 sm:space-y-8"
      x-data='{
        states: @json(array_values($oldStates), JSON_HEX_APOS),
        transitions: @json(array_values($oldTransitions), JSON_HEX_APOS),
        initial: {{ (int) old("initial", 0) }},
        colors: @json($colors),
        colorLabels: {slate: "Muted", sky: "Sky", amber: "Amber", emerald: "Green", rose: "Red", violet: "Navy"},
        addState() { this.states.push({name: "", color: "slate", is_final: false}) },
        removeState(i) {
            if (this.states.length <= 2) return;
            this.states.splice(i, 1);
            this.transitions = this.transitions.filter(t => t.from != i && t.to != i)
                .map(t => ({...t, from: t.from > i ? t.from - 1 : t.from, to: t.to > i ? t.to - 1 : t.to}));
            if (this.initial === i) this.initial = 0; else if (this.initial > i) this.initial--;
        },
        addTransition() { this.transitions.push({from: 0, to: Math.min(1, this.states.length - 1), label: "", requires_comment: false}) },
      }'>
    @csrf
    <section class="max-w-2xl space-y-4 rounded-xl border border-line bg-white p-4 sm:p-6">
        <div>
            <label for="name" class="block text-sm font-medium text-body">Name</label>
            <input id="name" name="name" value="{{ old('name') }}" required maxlength="120" class="mt-1 w-full rounded-lg border border-line px-3 py-2 text-sm focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/35">
        </div>
        <div>
            <label for="description" class="block text-sm font-medium text-body">Description</label>
            <textarea id="description" name="description" rows="2" class="mt-1 w-full rounded-lg border border-line px-3 py-2 text-sm focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/35">{{ old('description') }}</textarea>
        </div>
    </section>

    <section class="rounded-xl border border-line bg-white p-4 sm:p-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="text-sm font-semibold text-ink">States</h2>
                <p class="text-xs text-muted">Pick one starting state and at least one final state.</p>
            </div>
            <button type="button" @click="addState()" class="rounded-lg border border-line px-3 py-1.5 text-sm text-body hover:bg-mist/30">Add state</button>
        </div>
        <div class="mt-4 space-y-2">
            <template x-for="(s, i) in states" :key="i">
                <div class="flex flex-wrap items-center gap-3 rounded-lg border border-line px-3 py-2">
                    <input :name="`states[${i}][name]`" x-model="s.name" required maxlength="80" placeholder="State name" class="w-full rounded-lg sm:w-48 border border-line px-3 py-1.5 text-sm">
                    <select :name="`states[${i}][color]`" x-model="s.color" class="rounded-lg border border-line bg-white px-2 py-1.5 text-sm">
                        <template x-for="c in colors"><option :value="c" :selected="c === s.color" x-text="colorLabels[c] ?? c"></option></template>
                    </select>
                    <label class="flex items-center gap-1.5 text-sm text-body"><input type="radio" name="initial" :value="i" x-model.number="initial"> Start</label>
                    <label class="flex items-center gap-1.5 text-sm text-body">
                        <input type="hidden" :name="`states[${i}][is_final]`" value="0">
                        <input type="checkbox" :name="`states[${i}][is_final]`" value="1" x-model="s.is_final"> Final
                    </label>
                    <button type="button" @click="removeState(i)" class="ml-auto text-sm text-muted hover:text-danger" x-show="states.length > 2">Remove</button>
                </div>
            </template>
        </div>
    </section>

    <section class="rounded-xl border border-line bg-white p-4 sm:p-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="text-sm font-semibold text-ink">Allowed transitions</h2>
                <p class="text-xs text-muted">Anything not listed here is refused.</p>
            </div>
            <button type="button" @click="addTransition()" class="rounded-lg border border-line px-3 py-1.5 text-sm text-body hover:bg-mist/30">Add transition</button>
        </div>
        <div class="mt-4 space-y-2">
            <template x-for="(t, i) in transitions" :key="i">
                <div class="flex flex-wrap items-center gap-3 rounded-lg border border-line px-3 py-2">
                    <select :name="`transitions[${i}][from]`" x-model.number="t.from" class="rounded-lg border border-line bg-white px-2 py-1.5 text-sm">
                        <template x-for="(s, si) in states"><option :value="si" x-text="s.name || `State ${si + 1}`" :selected="si == t.from"></option></template>
                    </select>
                    <span class="text-muted">→</span>
                    <select :name="`transitions[${i}][to]`" x-model.number="t.to" class="rounded-lg border border-line bg-white px-2 py-1.5 text-sm">
                        <template x-for="(s, si) in states"><option :value="si" x-text="s.name || `State ${si + 1}`" :selected="si == t.to"></option></template>
                    </select>
                    <input :name="`transitions[${i}][label]`" x-model="t.label" required maxlength="80" placeholder="Action label, e.g. Approve" class="w-full rounded-lg sm:w-52 border border-line px-3 py-1.5 text-sm">
                    <label class="flex items-center gap-1.5 text-sm text-body">
                        <input type="hidden" :name="`transitions[${i}][requires_comment]`" value="0">
                        <input type="checkbox" :name="`transitions[${i}][requires_comment]`" value="1" x-model="t.requires_comment"> Comment required
                    </label>
                    <button type="button" @click="transitions.splice(i, 1)" class="ml-auto text-sm text-muted hover:text-danger">Remove</button>
                </div>
            </template>
        </div>
    </section>

    <div class="flex items-center gap-3">
        <button class="rounded-lg bg-brand px-4 py-2 text-sm font-medium text-white hover:bg-ink">Create workflow</button>
        <a href="{{ route('workflows.index') }}" class="text-sm text-muted hover:text-ink">Cancel</a>
    </div>
</form>
@endsection
