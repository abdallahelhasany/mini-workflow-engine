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
<a href="{{ route('workflows.index') }}" class="text-sm text-slate-500 hover:text-slate-900">← Workflows</a>
<h1 class="mt-2 text-xl font-semibold tracking-tight text-slate-900">New workflow</h1>

@if($errors->any())
<div class="mt-4 rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800" role="alert">
    <p class="font-medium">The workflow could not be saved</p>
    <ul class="mt-1 list-inside list-disc">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
</div>
@endif

<form method="POST" action="{{ route('workflows.store') }}" class="mt-6 space-y-8"
      x-data='{
        states: @json(array_values($oldStates), JSON_HEX_APOS),
        transitions: @json(array_values($oldTransitions), JSON_HEX_APOS),
        initial: {{ (int) old("initial", 0) }},
        colors: @json($colors),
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
    <section class="max-w-2xl space-y-4 rounded-xl border border-stone-200 bg-white p-6 shadow-sm">
        <div>
            <label for="name" class="block text-sm font-medium text-slate-700">Name</label>
            <input id="name" name="name" value="{{ old('name') }}" required maxlength="120" class="mt-1 w-full rounded-md border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none focus:ring-1 focus:ring-indigo-500">
        </div>
        <div>
            <label for="description" class="block text-sm font-medium text-slate-700">Description</label>
            <textarea id="description" name="description" rows="2" class="mt-1 w-full rounded-md border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none focus:ring-1 focus:ring-indigo-500">{{ old('description') }}</textarea>
        </div>
    </section>

    <section class="rounded-xl border border-stone-200 bg-white p-6 shadow-sm">
        <div class="flex items-center justify-between">
            <div>
                <h2 class="text-sm font-semibold text-slate-900">States</h2>
                <p class="text-xs text-slate-500">Pick one starting state and at least one final state.</p>
            </div>
            <button type="button" @click="addState()" class="rounded-md border border-slate-300 px-3 py-1.5 text-sm text-slate-700 hover:bg-stone-50">Add state</button>
        </div>
        <div class="mt-4 space-y-2">
            <template x-for="(s, i) in states" :key="i">
                <div class="flex flex-wrap items-center gap-3 rounded-lg border border-stone-200 px-3 py-2">
                    <input :name="`states[${i}][name]`" x-model="s.name" required maxlength="80" placeholder="State name" class="w-48 rounded-md border border-slate-300 px-3 py-1.5 text-sm">
                    <select :name="`states[${i}][color]`" x-model="s.color" class="rounded-md border border-slate-300 bg-white px-2 py-1.5 text-sm">
                        <template x-for="c in colors"><option :value="c" x-text="c"></option></template>
                    </select>
                    <label class="flex items-center gap-1.5 text-sm text-slate-600"><input type="radio" name="initial" :value="i" x-model.number="initial"> Start</label>
                    <label class="flex items-center gap-1.5 text-sm text-slate-600">
                        <input type="hidden" :name="`states[${i}][is_final]`" value="0">
                        <input type="checkbox" :name="`states[${i}][is_final]`" value="1" x-model="s.is_final"> Final
                    </label>
                    <button type="button" @click="removeState(i)" class="ml-auto text-sm text-slate-400 hover:text-rose-600" x-show="states.length > 2">Remove</button>
                </div>
            </template>
        </div>
    </section>

    <section class="rounded-xl border border-stone-200 bg-white p-6 shadow-sm">
        <div class="flex items-center justify-between">
            <div>
                <h2 class="text-sm font-semibold text-slate-900">Allowed transitions</h2>
                <p class="text-xs text-slate-500">Anything not listed here is refused.</p>
            </div>
            <button type="button" @click="addTransition()" class="rounded-md border border-slate-300 px-3 py-1.5 text-sm text-slate-700 hover:bg-stone-50">Add transition</button>
        </div>
        <div class="mt-4 space-y-2">
            <template x-for="(t, i) in transitions" :key="i">
                <div class="flex flex-wrap items-center gap-3 rounded-lg border border-stone-200 px-3 py-2">
                    <select :name="`transitions[${i}][from]`" x-model.number="t.from" class="rounded-md border border-slate-300 bg-white px-2 py-1.5 text-sm">
                        <template x-for="(s, si) in states"><option :value="si" x-text="s.name || `State ${si + 1}`" :selected="si == t.from"></option></template>
                    </select>
                    <span class="text-slate-400">→</span>
                    <select :name="`transitions[${i}][to]`" x-model.number="t.to" class="rounded-md border border-slate-300 bg-white px-2 py-1.5 text-sm">
                        <template x-for="(s, si) in states"><option :value="si" x-text="s.name || `State ${si + 1}`" :selected="si == t.to"></option></template>
                    </select>
                    <input :name="`transitions[${i}][label]`" x-model="t.label" required maxlength="80" placeholder="Action label, e.g. Approve" class="w-52 rounded-md border border-slate-300 px-3 py-1.5 text-sm">
                    <label class="flex items-center gap-1.5 text-sm text-slate-600">
                        <input type="hidden" :name="`transitions[${i}][requires_comment]`" value="0">
                        <input type="checkbox" :name="`transitions[${i}][requires_comment]`" value="1" x-model="t.requires_comment"> Comment required
                    </label>
                    <button type="button" @click="transitions.splice(i, 1)" class="ml-auto text-sm text-slate-400 hover:text-rose-600">Remove</button>
                </div>
            </template>
        </div>
    </section>

    <div class="flex items-center gap-3">
        <button class="rounded-md bg-slate-900 px-4 py-2 text-sm font-medium text-white hover:bg-slate-700">Create workflow</button>
        <a href="{{ route('workflows.index') }}" class="text-sm text-slate-500 hover:text-slate-900">Cancel</a>
    </div>
</form>
@endsection
