@php
    $brand = $brand ?? null;
@endphp

<div class="grid gap-5 md:grid-cols-6">
    <div class="md:col-span-3">
        <label for="name" class="label">Brand Name <span class="text-coral-400">*</span></label>
        <input type="text" id="name" name="name" value="{{ old('name', $brand?->name) }}" class="input" required placeholder="e.g. Acme Studio">
        @error('name') <p class="mt-1 text-xs text-coral-400">{{ $message }}</p> @enderror
    </div>

    <div class="md:col-span-3">
        <label for="industry" class="label">Industry</label>
        <input type="text" id="industry" name="industry" value="{{ old('industry', $brand?->industry) }}" class="input" placeholder="e.g. SaaS, Fitness, E-Commerce">
        @error('industry') <p class="mt-1 text-xs text-coral-400">{{ $message }}</p> @enderror
    </div>

    <div class="md:col-span-3">
        <label for="website" class="label">Website</label>
        <input type="url" id="website" name="website" value="{{ old('website', $brand?->website) }}" class="input" placeholder="https://example.com">
        @error('website') <p class="mt-1 text-xs text-coral-400">{{ $message }}</p> @enderror
    </div>

    <div class="md:col-span-3">
        <label for="timezone" class="label">Brand Timezone <span class="text-coral-400">*</span></label>
        <select id="timezone" name="timezone" class="input" required>
            @foreach ($timezones as $tz)
                <option value="{{ $tz }}" @selected(old('timezone', $brand?->timezone ?? $organization->timezone ?? 'UTC') === $tz)>{{ $tz }}</option>
            @endforeach
        </select>
        @error('timezone') <p class="mt-1 text-xs text-coral-400">{{ $message }}</p> @enderror
    </div>

    <div class="md:col-span-3">
        <label for="logo" class="label">Brand Logo</label>
        <input type="file" id="logo" name="logo" class="input file:mr-3 file:rounded-lg file:border-0 file:bg-white/10 file:px-3 file:py-1 file:text-xs file:font-medium file:text-ink-100 hover:file:bg-white/15" accept="image/*">
        @error('logo') <p class="mt-1 text-xs text-coral-400">{{ $message }}</p> @enderror
    </div>

    <div class="md:col-span-3 flex items-end pb-2">
        <label for="is_active" class="inline-flex items-center gap-2.5 text-sm text-ink-200 cursor-pointer">
            <input type="hidden" name="is_active" value="0">
            <input class="size-4 rounded border-white/20 bg-ink-950 text-volt-500 focus:ring-volt-500/40" type="checkbox" id="is_active" name="is_active" value="1" @checked(old('is_active', $brand?->is_active ?? true))>
            <span>Brand is active</span>
        </label>
    </div>

    <div class="md:col-span-6">
        <label for="description" class="label">Short Description</label>
        <textarea id="description" name="description" rows="2" class="input" placeholder="Brief summary of the brand...">{{ old('description', $brand?->description) }}</textarea>
        @error('description') <p class="mt-1 text-xs text-coral-400">{{ $message }}</p> @enderror
    </div>

    <div class="md:col-span-6 border-t hairline pt-5 mt-1">
        <h3 class="text-sm font-semibold text-white">Brand Strategy &amp; AI Context</h3>
        <p class="mt-0.5 text-xs text-ink-400">Used exclusively for this brand's AI research and content generation.</p>
    </div>

    <div class="md:col-span-3">
        <label for="business_overview" class="label">Business Overview</label>
        <textarea id="business_overview" name="business_overview" rows="3" class="input" placeholder="What the business does, core products/services, and positioning...">{{ old('business_overview', $brand?->business_overview) }}</textarea>
    </div>

    <div class="md:col-span-3">
        <label for="target_audience" class="label">Target Audience</label>
        <textarea id="target_audience" name="target_audience" rows="3" class="input" placeholder="Ideal customer segments, roles, demographics, and pain points...">{{ old('target_audience', $brand?->target_audience) }}</textarea>
    </div>

    <div class="md:col-span-3">
        <label for="brand_personality" class="label">Brand Personality</label>
        <textarea id="brand_personality" name="brand_personality" rows="2" class="input" placeholder="e.g. Bold, empathetic, practical, data-driven...">{{ old('brand_personality', $brand?->brand_personality) }}</textarea>
    </div>

    <div class="md:col-span-3">
        <label for="communication_tone" class="label">Communication Tone</label>
        <textarea id="communication_tone" name="communication_tone" rows="2" class="input" placeholder="e.g. Crisp, conversational, executive...">{{ old('communication_tone', $brand?->communication_tone) }}</textarea>
    </div>

    <div class="md:col-span-6">
        <label for="marketing_objectives" class="label">Marketing Objectives</label>
        <textarea id="marketing_objectives" name="marketing_objectives" rows="2" class="input" placeholder="Primary growth, awareness, or lead-generation goals...">{{ old('marketing_objectives', $brand?->marketing_objectives) }}</textarea>
    </div>

    <div class="md:col-span-2">
        <label for="preferred_languages_input" class="label">Preferred Languages (comma-separated)</label>
        <input type="text" id="preferred_languages_input" name="preferred_languages_input" value="{{ old('preferred_languages_input', implode(', ', $brand?->preferred_languages ?? ['en'])) }}" class="input">
    </div>

    <div class="md:col-span-2">
        <label for="content_preferences_input" class="label">Content Preferences (comma-separated)</label>
        <input type="text" id="content_preferences_input" name="content_preferences_input" value="{{ old('content_preferences_input', implode(', ', $brand?->content_preferences ?? [])) }}" class="input" placeholder="educational, behind-the-scenes">
    </div>

    <div class="md:col-span-2">
        <label for="restricted_topics_input" class="label">Restricted Topics (comma-separated)</label>
        <input type="text" id="restricted_topics_input" name="restricted_topics_input" value="{{ old('restricted_topics_input', implode(', ', $brand?->restricted_topics ?? [])) }}" class="input" placeholder="politics, competitor names">
    </div>

    <div class="md:col-span-6">
        <label for="custom_ai_instructions" class="label">Custom AI Instructions</label>
        <textarea id="custom_ai_instructions" name="custom_ai_instructions" rows="3" class="input" placeholder="Any strict brand rules or formatting instructions for the AI...">{{ old('custom_ai_instructions', $brand?->custom_ai_instructions) }}</textarea>
    </div>
</div>
