@extends('layouts.app')
@section('title', 'Not found')
@section('content')
<div class="mx-auto mt-16 max-w-md rounded-xl border border-line bg-white p-8 text-center">
    <p class="text-sm text-muted">404</p>
    <h1 class="mt-1 text-2xl font-semibold tracking-tight text-ink">Page not found</h1>
    <p class="mt-2 text-sm text-muted">The page you are looking for does not exist or you do not have access to it.</p>
    <a href="{{ url('/') }}" class="mt-6 inline-block rounded-lg bg-brand px-4 py-2 text-sm font-medium text-white hover:bg-ink">Back to requests</a>
</div>
@endsection
