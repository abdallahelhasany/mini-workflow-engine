@extends('layouts.app')
@section('title', 'Sign in')
@section('content')
<div class="mx-auto mt-16 max-w-sm">
    <h1 class="text-2xl font-semibold tracking-tight text-ink">Sign in to Flowdesk</h1>
    <p class="mt-1 text-sm text-muted">Track requests through the workflows your team defines.</p>
    <form method="POST" action="{{ route('login') }}" class="mt-6 space-y-4 rounded-xl border border-line bg-white p-4 sm:p-6">
        @csrf
        <div>
            <label for="email" class="block text-sm font-medium text-body">Email</label>
            <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus class="mt-1 w-full rounded-lg border-line border px-3 py-2 text-sm focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/35">
            @error('email')<p class="mt-1 text-sm text-danger">{{ $message }}</p>@enderror
        </div>
        <div>
            <label for="password" class="block text-sm font-medium text-body">Password</label>
            <input id="password" name="password" type="password" required class="mt-1 w-full rounded-lg border border-line px-3 py-2 text-sm focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/35">
        </div>
        <button class="w-full rounded-lg bg-brand px-4 py-2 text-sm font-medium text-white hover:bg-ink">Sign in</button>
    </form>
    <div class="mt-6 rounded-lg bg-mist/50 p-4 text-xs text-body">
        <p class="font-medium text-body">Demo accounts (password: <code>password</code>)</p>
        <ul class="mt-1 space-y-0.5"><li>admin@example.com — builds workflows, moves requests</li><li>operator@example.com — creates and moves requests</li><li>viewer@example.com — read only</li></ul>
    </div>
</div>
@endsection
