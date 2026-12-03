@extends('layouts.app')
@section('title', 'New request')
@section('content')
<a href="{{ route('requests.index') }}" class="text-sm text-slate-500 hover:text-slate-900">← Requests</a>
<h1 class="mt-2 text-xl font-semibold tracking-tight text-slate-900">New request</h1>
<form method="POST" action="{{ route('requests.store') }}" class="mt-6 max-w-2xl space-y-5 rounded-xl border border-stone-200 bg-white p-6 shadow-sm">
    @csrf
    <div>
        <label for="workflow_id" class="block text-sm font-medium text-slate-700">Workflow</label>
        <select id="workflow_id" name="workflow_id" required class="mt-1 w-full rounded-md border border-slate-300 bg-white px-3 py-2 text-sm">
            <option value="">Choose a workflow…</option>
            @foreach($workflows as $w)<option value="{{ $w->id }}" @selected(old('workflow_id') == $w->id)>{{ $w->name }}</option>@endforeach
        </select>
        @error('workflow_id')<p class="mt-1 text-sm text-rose-600">{{ $message }}</p>@enderror
    </div>
    <div>
        <label for="title" class="block text-sm font-medium text-slate-700">Title</label>
        <input id="title" name="title" value="{{ old('title') }}" required maxlength="160" class="mt-1 w-full rounded-md border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none focus:ring-1 focus:ring-indigo-500">
        @error('title')<p class="mt-1 text-sm text-rose-600">{{ $message }}</p>@enderror
    </div>
    <div>
        <label for="description" class="block text-sm font-medium text-slate-700">Description <span class="font-normal text-slate-400">(optional)</span></label>
        <textarea id="description" name="description" rows="5" class="mt-1 w-full rounded-md border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none focus:ring-1 focus:ring-indigo-500">{{ old('description') }}</textarea>
        @error('description')<p class="mt-1 text-sm text-rose-600">{{ $message }}</p>@enderror
    </div>
    <div class="flex items-center gap-3">
        <button class="rounded-md bg-slate-900 px-4 py-2 text-sm font-medium text-white hover:bg-slate-700">Create request</button>
        <a href="{{ route('requests.index') }}" class="text-sm text-slate-500 hover:text-slate-900">Cancel</a>
    </div>
</form>
@endsection
