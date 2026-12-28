@extends('layouts.app')

@section('title', __('messages.brand'))

@section('content')
<section class="hero">
    <div class="hero-text">
        <span class="pill">{{ __('messages.hero_pill') }}</span>
        <h1>{{ __('messages.hero_title') }}</h1>
        <p>{{ __('messages.hero_desc') }}</p>
        <div class="hero-actions">
            <a href="{{ route('register') }}" class="btn btn-primary">{{ __('messages.hero_cta_register') }}</a>
            <a href="{{ route('complaints.track') }}" class="btn btn-outline">{{ __('messages.hero_cta_track') }}</a>
        </div>
    </div>
</section>

<section class="grid-3 mt-lg">
    <article class="card">
        <h3>{{ __('messages.feat1_title') }}</h3>
        <p>{{ __('messages.feat1_desc') }}</p>
    </article>
    <article class="card">
        <h3>{{ __('messages.feat2_title') }}</h3>
        <p>{{ __('messages.feat2_desc') }}</p>
    </article>
    <article class="card">
        <h3>{{ __('messages.feat3_title') }}</h3>
        <p>{{ __('messages.feat3_desc') }}</p>
    </article>
</section>
@endsection
