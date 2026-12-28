@extends('layouts.app')

@section('title', 'Complaint ' . $complaint->tracking_id)

@section('content')
<div class="page-header">
    <div>
        <h1>{{ $complaint->title }}</h1>
        <p class="muted">Tracking ID: <code>{{ $complaint->tracking_id }}</code> &bull; {{ $complaint->user_name }}</p>
    </div>
    <div class="actions-cell">
        <a href="{{ route('complaints.receipt', (string) $complaint->_id) }}" class="btn btn-pdf">
            &#128196; {{ __('messages.download_pdf') }}
        </a>
        @if(!auth()->user()->isAdmin() && $complaint->status === 'Submitted')
            <a href="{{ route('complaints.edit', (string) $complaint->_id) }}" class="btn btn-outline">{{ __('messages.edit_btn') }}</a>
        @endif
        <form action="{{ route('complaints.destroy', (string) $complaint->_id) }}" method="POST" onsubmit="return confirm('Delete this complaint permanently?');">
            @csrf
            @method('DELETE')
            <button type="submit" class="btn btn-danger">{{ __('messages.delete_btn') }}</button>
        </form>
    </div>
</div>

@if(session('just_submitted'))
<section class="card receipt-callout mb-md">
    <div class="receipt-callout-body">
        <div>
            <h3 style="margin:0 0 4px;">&#9989; {{ __('messages.submission_confirmed') }}</h3>
            <p class="muted" style="margin:0;"><code>{{ $complaint->tracking_id }}</code> — {{ __('messages.download_pdf') }}</p>
        </div>
        <div class="stamp-badge">
            <span class="stamp-top">CIVICCARE PORTAL</span>
            <strong class="stamp-main">SUBMITTED</strong>
            <span class="stamp-sub">{{ $complaint->created_at ? $complaint->created_at->format('d M Y') : date('d M Y') }}</span>
        </div>
    </div>
</section>
@endif

<div class="grid-2">
    <section class="card">
        <h3>{{ __('messages.complaint_details') }}</h3>
        <dl class="detail-list">
            <dt>{{ __('messages.complaint_category') }}</dt>
            <dd>{{ $complaint->category_name }} @if($complaint->ai_suggested_category)<span class="pill">{{ __('messages.ai_suggested') }}</span>@endif</dd>
            <dt>{{ __('messages.priority_level') }}</dt>
            <dd><span class="badge badge-{{ strtolower($complaint->priority) }}">{{ $complaint->priority }}</span></dd>
            <dt>{{ __('messages.current_status') }}</dt>
            <dd>
                @if($complaint->status === 'Resolved')
                    <span class="badge badge-resolved">&#10003; Resolved</span>
                @else
                    <span class="badge badge-status">{{ $complaint->status }}</span>
                @endif
            </dd>
            <dt>{{ __('messages.location_label') }}</dt>
            <dd>{{ $complaint->location }}</dd>
            <dt>{{ __('messages.complaint_desc') }}</dt>
            <dd>{{ $complaint->description }}</dd>
            <dt>{{ __('messages.latest_remarks') }}</dt>
            <dd>{{ $complaint->admin_remarks }}</dd>
        </dl>
    </section>

    <section class="card">
        <h3>{{ __('messages.status_timeline') }}</h3>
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

@php $attachments = is_array($complaint->attachments) ? $complaint->attachments : []; @endphp
@if(count($attachments) > 0)
<section class="card mt-md">
    <h3>{{ __('messages.attached_evidence') }} ({{ count($attachments) }})</h3>
    <div class="evidence-gallery">
        @foreach($attachments as $media)
            @php $src = $media['data_uri'] ?? $media['url'] ?? ''; @endphp
            @if($src)
                <div class="evidence-item">
                    @if(($media['type'] ?? '') === 'video')
                        <video src="{{ $src }}" controls preload="metadata"></video>
                    @else
                        <a href="{{ $src }}" target="_blank" rel="noopener">
                            <img src="{{ $src }}" alt="{{ $media['name'] ?? 'Complaint evidence' }}">
                        </a>
                    @endif
                    <div class="evidence-caption">{{ $media['name'] ?? 'Attachment' }}</div>
                </div>
            @endif
        @endforeach
    </div>
</section>
@endif
@endsection
