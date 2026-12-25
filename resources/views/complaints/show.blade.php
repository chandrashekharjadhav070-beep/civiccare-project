@extends('layouts.app')

@section('title', 'Complaint ' . $complaint->tracking_id)

@section('content')
<div class="page-header">
    <div>
        <h1>{{ $complaint->title }}</h1>
        <p class="muted">Tracking ID: <code>{{ $complaint->tracking_id }}</code> &bull; Filed by {{ $complaint->user_name }}</p>
    </div>
    <div class="actions-cell">
        @if(!auth()->user()->isAdmin() && $complaint->status === 'Submitted')
            <a href="{{ route('complaints.edit', (string) $complaint->_id) }}" class="btn btn-outline">Edit</a>
        @endif
        <form action="{{ route('complaints.destroy', (string) $complaint->_id) }}" method="POST" onsubmit="return confirm('Delete this complaint permanently?');">
            @csrf
            @method('DELETE')
            <button type="submit" class="btn btn-danger">Delete</button>
        </form>
    </div>
</div>

<div class="grid-2">
    <section class="card">
        <h3>Complaint Details</h3>
        <dl class="detail-list">
            <dt>Category</dt>
            <dd>{{ $complaint->category_name }} @if($complaint->ai_suggested_category)<span class="pill">AI Suggested</span>@endif</dd>
            <dt>Priority</dt>
            <dd><span class="badge badge-{{ strtolower($complaint->priority) }}">{{ $complaint->priority }}</span></dd>
            <dt>Current Status</dt>
            <dd><span class="badge badge-status">{{ $complaint->status }}</span></dd>
            <dt>Location</dt>
            <dd>{{ $complaint->location }}</dd>
            <dt>Description</dt>
            <dd>{{ $complaint->description }}</dd>
            <dt>Latest Admin Remarks</dt>
            <dd>{{ $complaint->admin_remarks }}</dd>
        </dl>
    </section>

    <section class="card">
        <h3>Status History Timeline</h3>
        <ul class="timeline">
            @foreach($history as $item)
                <li>
                    <strong>{{ $item->new_status }}</strong>
                    <span class="muted">by {{ $item->updated_by }} &bull; {{ $item->created_at ? $item->created_at->format('d M Y, h:i A') : '' }}</span>
                    <p>{{ $item->remarks }}</p>
                </li>
            @endforeach
        </ul>
    </section>
</div>
@endsection
