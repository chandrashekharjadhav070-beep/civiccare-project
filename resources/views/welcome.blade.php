@extends('layouts.app')

@section('title', 'CivicCare — AI Online Complaint & Grievance Portal')

@section('content')
<section class="hero">
    <div class="hero-text">
        <span class="pill">AI-Powered Civic Utility</span>
        <h1>Register, Classify &amp; Track Complaints Effortlessly</h1>
        <p>Submit public grievances in seconds. Our AI assistant automatically suggests the right department category and priority, while you track every status update in real time.</p>
        <div class="hero-actions">
            <a href="{{ route('register') }}" class="btn btn-primary">Register &amp; File Complaint</a>
            <a href="{{ route('complaints.track') }}" class="btn btn-outline">Track by ID</a>
        </div>
    </div>
</section>

<section class="grid-3 mt-lg">
    <article class="card">
        <h3>1. Smart AI Categorization</h3>
        <p>Describe your issue in plain language and let the server-side AI suggest the exact category and urgency level.</p>
    </article>
    <article class="card">
        <h3>2. Live Status Timeline</h3>
        <p>Every action taken by administrators is logged in MongoDB <code>StatusHistory</code> for full transparency.</p>
    </article>
    <article class="card">
        <h3>3. Dedicated Admin Portal</h3>
        <p>Administrators filter grievances, manage categories (CRUD), and post resolution remarks in one view.</p>
    </article>
</section>
@endsection
