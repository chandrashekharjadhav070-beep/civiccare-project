@extends('layouts.app')

@section('title', __('messages.create_heading') . ' — ' . __('messages.brand'))

@section('content')
<section class="card form-card">
    <h1>{{ __('messages.create_heading') }}</h1>
    <p class="muted">{{ __('messages.create_sub') }}</p>

    <form action="{{ route('complaints.store') }}" method="POST" id="complaintForm" enctype="multipart/form-data" novalidate>
        @csrf
        <input type="hidden" name="ai_suggested_category" id="ai_suggested_category" value="{{ old('ai_suggested_category') }}">

        <div class="form-group">
            <label for="title">{{ __('messages.complaint_title') }}</label>
            <input type="text" id="title" name="title" value="{{ old('title') }}" required minlength="5" placeholder="e.g., Broken water pipeline / पाण्याची पाईपलाईन फुटली">
            <small class="field-error" id="titleError"></small>
        </div>

        <div class="form-group">
            <label for="description">{{ __('messages.complaint_desc') }}</label>
            <textarea id="description" name="description" rows="4" required minlength="15" placeholder="...">{{ old('description') }}</textarea>
            <small class="field-error" id="descError"></small>
        </div>

        <div class="ai-panel">
            <button type="button" id="aiClassifyBtn" class="btn btn-ai" data-url="{{ route('ai.classify') }}">
                &#10024; {{ __('messages.ai_suggest_btn') }}
            </button>
            <div id="aiResultBox" class="ai-result hidden"></div>
        </div>

        <div class="grid-2 mt-md">
            <div class="form-group">
                <label for="category_name">{{ __('messages.complaint_category') }}</label>
                <select id="category_name" name="category_name" required>
                    <option value="">{{ __('messages.select_category') }}</option>
                    @foreach($categories as $cat)
                        <option value="{{ $cat->name }}" {{ old('category_name') === $cat->name ? 'selected' : '' }}>
                            {{ $cat->name }} ({{ $cat->department }})
                        </option>
                    @endforeach
                </select>
                <small class="field-error" id="categoryError"></small>
            </div>

            <div class="form-group">
                <label for="priority">{{ __('messages.priority_level') }}</label>
                <select id="priority" name="priority" required>
                    @foreach(['Low', 'Medium', 'High'] as $p)
                        <option value="{{ $p }}" {{ old('priority', 'Medium') === $p ? 'selected' : '' }}>{{ $p }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        <div class="form-group">
            <label for="location">{{ __('messages.location_label') }}</label>
            <input type="text" id="location" name="location" value="{{ old('location', auth()->user()->formattedLocation()) }}" required minlength="3" placeholder="e.g., Ward 7, Ashta, Sangli, Maharashtra">
            <small class="field-error" id="locationError"></small>
        </div>

        <div class="form-group">
            <label for="evidence">{{ __('messages.evidence_label') }}</label>
            <input type="file" id="evidence" name="evidence[]" multiple accept="image/jpeg,image/png,image/webp,video/mp4,video/webm,video/quicktime" class="file-input">
            <small class="muted">{{ __('messages.evidence_hint') }}</small>
            <div id="evidencePreview" class="evidence-preview-grid"></div>
        </div>

        <div class="form-actions">
            <button type="submit" class="btn btn-primary">{{ __('messages.submit_complaint') }}</button>
            <a href="{{ route('dashboard') }}" class="btn btn-outline">{{ __('messages.cancel') }}</a>
        </div>
    </form>
</section>

<script>
document.getElementById('evidence')?.addEventListener('change', function (e) {
    const grid = document.getElementById('evidencePreview');
    if (!grid) return;
    grid.innerHTML = '';
    const files = Array.from(e.target.files || []).slice(0, 3);
    files.forEach((file) => {
        const card = document.createElement('div');
        card.className = 'evidence-thumb';
        const url = URL.createObjectURL(file);
        if (file.type.startsWith('video/')) {
            card.innerHTML = `<video src="${url}" controls muted></video><span>${file.name}</span>`;
        } else {
            card.innerHTML = `<img src="${url}" alt="Evidence preview"><span>${file.name}</span>`;
        }
        grid.appendChild(card);
    });
});
</script>
@endsection
