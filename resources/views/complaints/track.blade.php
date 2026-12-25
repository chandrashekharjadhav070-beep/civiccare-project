@extends('layouts.app')

@section('title', 'Track Complaint — CivicCare')

@section('content')
<section class="card form-card">
    <h1>Track Complaint Status</h1>
    <p class="muted">Enter your Tracking ID (e.g., <code>CMP-2026-DEMO1</code>) to check live progress.</p>

    <form method="GET" action="{{ route('complaints.track') }}" class="filter-bar">
        <input type="text" name="tracking_id" value="{{ $trackingId }}" placeholder="Enter Tracking ID..." required>
        <button type="submit" class="btn btn-primary">Track</button>
    </form>

    @if($trackingId !== '' && !$complaint)
        <div class="alert alert-error mt-md">No complaint found with Tracking ID <code>{{ $trackingId }}</code>.</div>
    @endif

    @if($complaint)
        <div class="mt-md">
            <h3>{{ $complaint->title }} <span class="badge badge-status">{{ $complaint->status }}</span></h3>
            <p class="muted">Category: {{ $complaint->category_name }} &bull; Location: {{ $complaint->location }}</p>
            <ul class="timeline mt-sm">
                @foreach($history as $item)
                    <li>
                        <strong>{{ $item->new_status }}</strong>
                        <span class="muted">({{ $item->updated_by }})</span>
                        <p>{{ $item->remarks }}</p>
                    </li>
                @endforeach
            </ul>
        </div>
    @endif
</section>
@endsection
