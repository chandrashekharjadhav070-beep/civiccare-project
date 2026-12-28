@extends('layouts.app')

@section('title', __('messages.track_complaint') . ' — ' . __('messages.brand'))

@section('content')
<section class="card form-card">
    <h1>{{ __('messages.track_heading') }}</h1>
    <p class="muted">{{ __('messages.track_sub') }}</p>

    <form method="GET" action="{{ route('complaints.track') }}" class="filter-bar">
        <input type="text" name="tracking_id" value="{{ $trackingId }}" placeholder="{{ __('messages.track_placeholder') }}" required>
        <button type="submit" class="btn btn-primary">{{ __('messages.track_btn') }}</button>
    </form>

    @if($trackingId !== '' && !$complaint)
        <div class="alert alert-error mt-md">{{ __('messages.not_found_id') }} <code>{{ $trackingId }}</code>.</div>
    @endif

    @if($complaint)
        <div class="mt-md">
            <h3>
                {{ $complaint->title }}
                @if($complaint->status === 'Resolved')
                    <span class="badge badge-resolved">&#10003; Resolved</span>
                @else
                    <span class="badge badge-status">{{ $complaint->status }}</span>
                @endif
            </h3>
            <p class="muted">{{ $complaint->category_name }} &bull; {{ $complaint->location }}</p>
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
