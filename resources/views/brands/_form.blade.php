@php
    $brand = $brand ?? null;
@endphp

<div class="row g-3">
    <div class="col-md-6">
        <label for="name" class="form-label">Brand Name <span class="text-danger">*</span></label>
        <input type="text" id="name" name="name" value="{{ old('name', $brand?->name) }}" class="form-control @error('name') is-invalid @enderror" required>
        @error('name') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="col-md-6">
        <label for="industry" class="form-label">Industry</label>
        <input type="text" id="industry" name="industry" value="{{ old('industry', $brand?->industry) }}" class="form-control @error('industry') is-invalid @enderror" placeholder="e.g. SaaS, Fitness, E-Commerce">
        @error('industry') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="col-md-6">
        <label for="website" class="form-label">Website</label>
        <input type="url" id="website" name="website" value="{{ old('website', $brand?->website) }}" class="form-control @error('website') is-invalid @enderror" placeholder="https://example.com">
        @error('website') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="col-md-6">
        <label for="timezone" class="form-label">Brand Timezone <span class="text-danger">*</span></label>
        <select id="timezone" name="timezone" class="form-select @error('timezone') is-invalid @enderror" required>
            @foreach ($timezones as $tz)
                <option value="{{ $tz }}" @selected(old('timezone', $brand?->timezone ?? $organization->timezone ?? 'UTC') === $tz)>{{ $tz }}</option>
            @endforeach
        </select>
        @error('timezone') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="col-md-6">
        <label for="logo" class="form-label">Brand Logo</label>
        <input type="file" id="logo" name="logo" class="form-control @error('logo') is-invalid @enderror" accept="image/*">
        @error('logo') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="col-md-6 d-flex align-items-end">
        <div class="form-check mb-2">
            <input type="hidden" name="is_active" value="0">
            <input class="form-check-input" type="checkbox" id="is_active" name="is_active" value="1" @checked(old('is_active', $brand?->is_active ?? true))>
            <label class="form-check-label" for="is_active">Brand is active</label>
        </div>
    </div>

    <div class="col-12">
        <label for="description" class="form-label">Short Description</label>
        <textarea id="description" name="description" rows="2" class="form-control @error('description') is-invalid @enderror">{{ old('description', $brand?->description) }}</textarea>
        @error('description') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="col-12">
        <hr class="my-2">
        <h3 class="h6 fw-semibold mb-0">Brand Strategy & AI Context</h3>
        <p class="text-body-secondary small mb-0">Used exclusively for this brand's AI research and content generation.</p>
    </div>

    <div class="col-md-6">
        <label for="business_overview" class="form-label">Business Overview</label>
        <textarea id="business_overview" name="business_overview" rows="3" class="form-control">{{ old('business_overview', $brand?->business_overview) }}</textarea>
    </div>

    <div class="col-md-6">
        <label for="target_audience" class="form-label">Target Audience</label>
        <textarea id="target_audience" name="target_audience" rows="3" class="form-control">{{ old('target_audience', $brand?->target_audience) }}</textarea>
    </div>

    <div class="col-md-6">
        <label for="brand_personality" class="form-label">Brand Personality</label>
        <textarea id="brand_personality" name="brand_personality" rows="2" class="form-control">{{ old('brand_personality', $brand?->brand_personality) }}</textarea>
    </div>

    <div class="col-md-6">
        <label for="communication_tone" class="form-label">Communication Tone</label>
        <textarea id="communication_tone" name="communication_tone" rows="2" class="form-control">{{ old('communication_tone', $brand?->communication_tone) }}</textarea>
    </div>

    <div class="col-12">
        <label for="marketing_objectives" class="form-label">Marketing Objectives</label>
        <textarea id="marketing_objectives" name="marketing_objectives" rows="2" class="form-control">{{ old('marketing_objectives', $brand?->marketing_objectives) }}</textarea>
    </div>

    <div class="col-md-4">
        <label for="preferred_languages_input" class="form-label">Preferred Languages (comma-separated)</label>
        <input type="text" id="preferred_languages_input" name="preferred_languages_input" value="{{ old('preferred_languages_input', implode(', ', $brand?->preferred_languages ?? ['en'])) }}" class="form-control">
    </div>

    <div class="col-md-4">
        <label for="content_preferences_input" class="form-label">Content Preferences (comma-separated)</label>
        <input type="text" id="content_preferences_input" name="content_preferences_input" value="{{ old('content_preferences_input', implode(', ', $brand?->content_preferences ?? [])) }}" class="form-control" placeholder="educational, behind-the-scenes">
    </div>

    <div class="col-md-4">
        <label for="restricted_topics_input" class="form-label">Restricted Topics (comma-separated)</label>
        <input type="text" id="restricted_topics_input" name="restricted_topics_input" value="{{ old('restricted_topics_input', implode(', ', $brand?->restricted_topics ?? [])) }}" class="form-control" placeholder="politics, competitor names">
    </div>

    <div class="col-12">
        <label for="custom_ai_instructions" class="form-label">Custom AI Instructions</label>
        <textarea id="custom_ai_instructions" name="custom_ai_instructions" rows="3" class="form-control">{{ old('custom_ai_instructions', $brand?->custom_ai_instructions) }}</textarea>
    </div>
</div>
