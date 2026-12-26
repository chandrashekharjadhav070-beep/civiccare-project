@extends('layouts.app')

@section('title', 'Register Complaint — CivicCare')

@section('content')
<section class="card form-card">
    <h1>Register a New Complaint</h1>
    <p class="muted">Describe your issue, attach supporting photos or videos, and click <strong>Suggest Category with AI</strong> to auto-classify it.</p>

    <form action="{{ route('complaints.store') }}" method="POST" id="complaintForm" enctype="multipart/form-data" novalidate>
        @csrf
        <input type="hidden" name="ai_suggested_category" id="ai_suggested_category" value="{{ old('ai_suggested_category') }}">

        <div class="form-group">
            <label for="title">Complaint Title</label>
            <input type="text" id="title" name="title" value="{{ old('title') }}" required minlength="5" placeholder="e.g., Broken water pipeline near City Square">
            <small class="field-error" id="titleError"></small>
        </div>

        <div class="form-group">
            <label for="description">Detailed Description</label>
            <textarea id="description" name="description" rows="4" required minlength="15" placeholder="Explain the problem, how long it has persisted, and who is affected...">{{ old('description') }}</textarea>
            <small class="field-error" id="descError"></small>
        </div>

        <div class="ai-panel">
            <button type="button" id="aiClassifyBtn" class="btn btn-ai" data-url="{{ route('ai.classify') }}">
                &#10024; Suggest Category with AI
            </button>
            <div id="aiResultBox" class="ai-result hidden"></div>
        </div>

        <div class="grid-2 mt-md">
            <div class="form-group">
                <label for="category_name">Complaint Category</label>
                <select id="category_name" name="category_name" required>
                    <option value="">-- Select Category --</option>
                    @foreach($categories as $cat)
                        <option value="{{ $cat->name }}" {{ old('category_name') === $cat->name ? 'selected' : '' }}>
                            {{ $cat->name }} ({{ $cat->department }})
                        </option>
                    @endforeach
                </select>
                <small class="field-error" id="categoryError"></small>
            </div>

            <div class="form-group">
                <label for="priority">Priority Level</label>
                <select id="priority" name="priority" required>
                    @foreach(['Low', 'Medium', 'High'] as $p)
                        <option value="{{ $p }}" {{ old('priority', 'Medium') === $p ? 'selected' : '' }}>{{ $p }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        <div class="form-group">
            <label for="location">Location (Place, City, District, State)</label>
            <input type="text" id="location" name="location" value="{{ old('location', auth()->user()->formattedLocation()) }}" required minlength="3" placeholder="e.g., Ward 7, Ashta, Sangli, Maharashtra">
            <small class="field-error" id="locationError"></small>
        </div>

        <div class="form-group">
            <label for="evidence">Attach Photos or Videos (Optional — up to 3 files, max 10 MB each)</label>
            <input type="file" id="evidence" name="evidence[]" multiple accept="image/jpeg,image/png,image/webp,video/mp4,video/webm,video/quicktime" class="file-input">
            <small class="muted">Supported formats: JPG, PNG, WebP, MP4, WebM, MOV.</small>
            <div id="evidencePreview" class="evidence-preview-grid"></div>
        </div>

        <div class="form-actions">
            <button type="submit" class="btn btn-primary">Submit Complaint</button>
            <a href="{{ route('dashboard') }}" class="btn btn-outline">Cancel</a>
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
