@extends('layouts.app')

@section('title', '404 — Page Not Found')

@section('content')
<section class="card text-center">
    <h1>404 — Resource Not Found</h1>
    <p class="muted">The complaint or page you are looking for does not exist.</p>
    <a href="{{ route('home') }}" class="btn btn-primary mt-sm">Go Home</a>
</section>
@endsection
