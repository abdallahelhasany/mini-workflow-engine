@extends('layouts.app')
@section('title', 'Sign in')
@section('content')
<div class="mx-auto mt-16 max-w-sm">
    <h1 class="text-xl font-semibold tracking-tight text-slate-900">Sign in to Flowdesk</h1>
    <p class="mt-1 text-sm text-slate-500">Track requests through the workflows your team defines.</p>
    <form method="POST" action="{{ route('login') }}" class="mt-6 space-y-4 rounded-xl border border-stone-200 bg-white p-6 shadow-sm">
        @csrf
        <div>
            <label for="email" class="block text-sm font-medium text-slate-700">Email</label>
            <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus class="mt-1 w-full rounded-md border-slate-300 border px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none focus:ring-1 focus:ring-indigo-500">
            @error('email')<p class="mt-1 text-sm text-rose-600">{{ $message }}</p>@enderror
        </div>
        <div>
            <label for="password" class="block text-sm font-medium text-slate-700">Password</label>
            <input id="password" name="password" type="password" required class="mt-1 w-full rounded-md border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none focus:ring-1 focus:ring-indigo-500">
        </div>
        <button class="w-full rounded-md bg-slate-900 px-4 py-2 text-sm font-medium text-white hover:bg-slate-700">Sign in</button>
    </form>
    <div class="mt-6 rounded-lg bg-stone-100 p-4 text-xs text-slate-600">
        <p class="font-medium text-slate-700">Demo accounts (password: <code>password</code>)</p>
        <ul class="mt-1 space-y-0.5"><li>admin@example.com — builds workflows, moves requests</li><li>operator@example.com — creates and moves requests</li><li>viewer@example.com — read only</li></ul>
    </div>
</div>
@endsection
