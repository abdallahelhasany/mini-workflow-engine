@extends('layouts.app')
@section('title', 'New request')
@section('content')
<a href="{{ route('requests.index') }}" class="text-sm text-muted hover:text-ink">← Requests</a>
<h1 class="mt-2 text-2xl font-semibold tracking-tight text-ink">New request</h1>
<form method="POST" action="{{ route('requests.store') }}" class="mt-6 max-w-2xl space-y-5 rounded-xl border border-line bg-white p-4 sm:p-6">
    @csrf
    <div>
        <label for="workflow_id" class="block text-sm font-medium text-body">Workflow</label>
        <select id="workflow_id" name="workflow_id" required class="mt-1 w-full rounded-lg border border-line bg-white px-3 py-2 text-sm">
            <option value="">Choose a workflow…</option>
            @foreach($workflows as $w)<option value="{{ $w->id }}" @selected(old('workflow_id') == $w->id)>{{ $w->name }}</option>@endforeach
        </select>
        @error('workflow_id')<p class="mt-1 text-sm text-danger">{{ $message }}</p>@enderror
    </div>
    <div>
        <label for="title" class="block text-sm font-medium text-body">Title</label>
        <input id="title" name="title" value="{{ old('title') }}" required maxlength="160" class="mt-1 w-full rounded-lg border border-line px-3 py-2 text-sm focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/35">
        @error('title')<p class="mt-1 text-sm text-danger">{{ $message }}</p>@enderror
    </div>
    <div>
        <label for="description" class="block text-sm font-medium text-body">Description <span class="font-normal text-muted">(optional)</span></label>
        <textarea id="description" name="description" rows="5" class="mt-1 w-full rounded-lg border border-line px-3 py-2 text-sm focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/35">{{ old('description') }}</textarea>
        @error('description')<p class="mt-1 text-sm text-danger">{{ $message }}</p>@enderror
    </div>
    <div class="flex items-center gap-3">
        <button class="rounded-lg bg-brand px-4 py-2 text-sm font-medium text-white hover:bg-ink">Create request</button>
        <a href="{{ route('requests.index') }}" class="text-sm text-muted hover:text-ink">Cancel</a>
    </div>
</form>
@endsection
