@php
    $jurisdiction = old('jurisdiction', $metadata['jurisdiction'] ?? 'central');
    $selectedState = old('state', $metadata['state'] ?? '');
@endphp

<div class="scheme-fields">
    <div class="field scheme-field-wide">
        <label for="name">Scheme name</label>
        <input class="control" id="name" name="name" type="text" maxlength="255" value="{{ old('name', $metadata['name'] ?? '') }}" required
            @error('name') aria-invalid="true" aria-describedby="name-error" @enderror>
        <x-form-error field="name" />
    </div>

    <div class="field">
        <label for="jurisdiction">Jurisdiction</label>
        <select class="control" id="jurisdiction" name="jurisdiction" data-scheme-jurisdiction required
            @error('jurisdiction') aria-invalid="true" aria-describedby="jurisdiction-error" @enderror>
            <option value="central" @selected($jurisdiction === 'central')>Central</option>
            <option value="state" @selected($jurisdiction === 'state')>State/UT</option>
        </select>
        <x-form-error field="jurisdiction" />
    </div>

    <div class="field" data-scheme-state>
        <label for="state">State or union territory</label>
        <select class="control" id="state" name="state" aria-describedby="state-hint{{ $errors->has('state') ? ' state-error' : '' }}"
            @error('state') aria-invalid="true" @enderror>
            <option value="">Choose a State/UT</option>
            @foreach ($states as $state)
                <option value="{{ $state }}" @selected($selectedState === $state)>{{ $state }}</option>
            @endforeach
        </select>
        <p class="hint scheme-hint" id="state-hint">Required for State/UT documents. Leave blank for Central documents.</p>
        <x-form-error field="state" />
    </div>

    <div class="field scheme-field-wide">
        <label for="source_url">Official source URL</label>
        <input class="control" id="source_url" name="source_url" type="url" maxlength="1000" value="{{ old('source_url', $metadata['source_url'] ?? '') }}" required
            @error('source_url') aria-invalid="true" aria-describedby="source_url-error" @enderror>
        <x-form-error field="source_url" />
    </div>

    <div class="field">
        <label for="last_reviewed_on">Last-reviewed date</label>
        <input class="control" id="last_reviewed_on" name="last_reviewed_on" type="date" max="{{ today('Asia/Kolkata')->toDateString() }}" value="{{ old('last_reviewed_on', $metadata['last_reviewed_on'] ?? '') }}" required
            @error('last_reviewed_on') aria-invalid="true" aria-describedby="last_reviewed_on-error" @enderror>
        <x-form-error field="last_reviewed_on" />
    </div>
</div>
