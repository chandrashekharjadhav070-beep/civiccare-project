<!DOCTYPE html>
<html lang="en" data-theme="{{ request()->cookie('ui_theme', 'light') }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'CivicCare — AI Grievance Management')</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body>
    <header class="site-header">
        <div class="container nav-bar">
            <a href="{{ route('home') }}" class="brand">
                <span class="brand-badge">AI</span>
                <span>CivicCare Portal</span>
            </a>

            <button class="nav-toggle" id="navToggle" aria-label="Toggle Menu">&#9776;</button>

            <nav class="nav-links" id="navLinks">
                <a href="{{ route('complaints.track') }}">Track Complaint</a>
                @auth
                    @if(auth()->user()->isAdmin())
                        <a href="{{ route('admin.dashboard') }}">Admin Dashboard</a>
                        <a href="{{ route('admin.categories') }}">Categories</a>
                        @if(auth()->user()->isSuperAdmin())
                            <a href="{{ route('admin.officers') }}">Officers</a>
                        @endif
                    @else
                        <a href="{{ route('dashboard') }}">My Dashboard</a>
                        <a href="{{ route('complaints.create') }}">New Complaint</a>
                    @endif
                    <form action="{{ route('theme.toggle') }}" method="POST" class="inline-form">
                        @csrf
                        <button type="submit" class="btn btn-ghost btn-sm" title="Switch Theme">
                            {{ request()->cookie('ui_theme', 'light') === 'dark' ? 'Light Mode' : 'Dark Mode' }}
                        </button>
                    </form>
                    <form action="{{ route('logout') }}" method="POST" class="inline-form">
                        @csrf
                        <button type="submit" class="btn btn-outline btn-sm">Logout ({{ auth()->user()->name }})</button>
                    </form>
                @else
                    <a href="{{ route('login') }}">Login</a>
                    <a href="{{ route('register') }}" class="btn btn-primary btn-sm">Register</a>
                @endauth
            </nav>
        </div>
    </header>

    <main class="container main-content">
        @if(session('success'))
            <div class="alert alert-success" role="alert">{{ session('success') }}</div>
        @endif

        @if(session('error'))
            <div class="alert alert-error" role="alert">{{ session('error') }}</div>
        @endif

        @if($errors->any())
            <div class="alert alert-error" role="alert">
                <strong>Please fix the following issues:</strong>
                <ul>
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @yield('content')
    </main>

    <footer class="site-footer">
        <div class="container">
            <p>Project 19: AI-Based Online Complaint &amp; Grievance Management System &bull; Laravel MVC + MongoDB + AI</p>
        </div>
    </footer>

    <script src="{{ asset('js/app.js') }}" defer></script>
</body>
</html>
