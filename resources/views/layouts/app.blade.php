<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" data-theme="{{ request()->cookie('ui_theme', 'light') }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', __('messages.brand'))</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body data-transliterate-url="{{ route('marathi.transliterate') }}">
    <header class="site-header">
        <div class="container nav-bar">
            <a href="{{ route('home') }}" class="brand">
                <span class="brand-badge">AI</span>
                <span>{{ __('messages.brand') }}</span>
            </a>

            <button class="nav-toggle" id="navToggle" aria-label="Toggle Menu">&#9776;</button>

            <nav class="nav-links" id="navLinks">
                <a href="{{ route('complaints.track') }}">{{ __('messages.track_complaint') }}</a>
                @auth
                    @if(auth()->user()->isAdmin())
                        <a href="{{ route('admin.dashboard') }}">{{ __('messages.admin_dashboard') }}</a>
                        <a href="{{ route('admin.categories') }}">{{ __('messages.categories') }}</a>
                        @if(auth()->user()->isSuperAdmin())
                            <a href="{{ route('admin.officers') }}">{{ __('messages.officers') }}</a>
                        @endif
                    @else
                        <a href="{{ route('dashboard') }}">{{ __('messages.my_dashboard') }}</a>
                        <a href="{{ route('complaints.create') }}">{{ __('messages.new_complaint') }}</a>
                    @endif
                @else
                    <a href="{{ route('login') }}">{{ __('messages.login') }}</a>
                    <a href="{{ route('register') }}" class="btn btn-primary btn-sm">{{ __('messages.register') }}</a>
                @endauth

                <form action="{{ route('locale.toggle') }}" method="POST" class="inline-form">
                    @csrf
                    <button type="submit" class="btn btn-outline btn-sm" title="Switch Language">
                        &#127760; {{ __('messages.switch_lang') }}
                    </button>
                </form>

                <form action="{{ route('theme.toggle') }}" method="POST" class="inline-form">
                    @csrf
                    <button type="submit" class="btn btn-ghost btn-sm">
                        {{ request()->cookie('ui_theme', 'light') === 'dark' ? __('messages.light_mode') : __('messages.dark_mode') }}
                    </button>
                </form>

                @auth
                    <form action="{{ route('logout') }}" method="POST" class="inline-form">
                        @csrf
                        <button type="submit" class="btn btn-outline btn-sm">{{ __('messages.logout') }} ({{ auth()->user()->name }})</button>
                    </form>
                @endauth
            </nav>
        </div>
    </header>

    <main class="container main-content">
        @if(session('success'))
            <div class="alert alert-success">{{ session('success') }}</div>
        @endif
        @if(session('error'))
            <div class="alert alert-error">{{ session('error') }}</div>
        @endif
        @if($errors->any())
            <div class="alert alert-error">
                <ul>
                    @foreach($errors->all() as $err)
                        <li>{{ $err }}</li>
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
    <script src="{{ asset('js/marathi-typing.js') }}" defer></script>
</body>
</html>
