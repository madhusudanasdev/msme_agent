<x-admin-layout title="Scheme Documents">
    <h1>Scheme Documents</h1>

    @if ($draft)
        <section class="card spaced scheme-form">
            <div class="card-header">
                <h2>{{ $draft->metadata['name'] }}</h2>
                <a class="secondary button-link" href="{{ route('admin.scheme-documents.index') }}#scheme-documents-list">Back to documents</a>
            </div>
            <dl class="scheme-summary">
                <div>
                    <dt>Status</dt>
                    <dd>{{ $draft->published_at ? 'Published revision '.$draft->published_revision : 'Draft' }}</dd>
                </div>
                <div>
                    <dt>Jurisdiction</dt>
                    <dd>{{ $draft->metadata['jurisdiction'] === 'central' ? 'Central' : 'State/UT · '.$draft->metadata['state'] }}</dd>
                </div>
                <div>
                    <dt>Source</dt>
                    <dd><a href="{{ $draft->metadata['source_url'] }}" rel="noreferrer">Official source</a></dd>
                </div>
            </dl>
            <div class="scheme-summary-links">
                <a href="{{ route('admin.scheme-documents.download', $draft) }}">Download original PDF</a>
                @unless ($draft->published_at)
                    <a href="#scheme-review-actions">Go to publish controls</a>
                @endunless
            </div>

            @if ($draft->published_at)
                <div class="ai-text">{{ $draft->reviewed_text }}</div>
            @else
                <form method="post" action="{{ route('admin.scheme-documents.update', $draft) }}">
                    @csrf
                    @method('PUT')
                    <input type="hidden" name="edit_version" value="{{ old('edit_version', $draft->edit_version) }}">
                    <x-form-error field="edit_version" />

                    <div class="scheme-form-section">
                        <h2>Review document text</h2>
                        @if ($draft->extraction_status === 'no_text')
                            <p class="notice">The PDF has no selectable text. Enter the reviewed passages manually. OCR is unavailable.</p>
                        @elseif ($draft->extraction_status === 'failed')
                            <p class="notice">PDF text extraction failed. Open the original PDF and enter the reviewed passages manually.</p>
                        @else
                            <details class="field">
                                <summary>Extracted text by PDF page</summary>
                                @foreach ($draft->extracted_pages as $page)
                                    <h3>Page {{ $loop->iteration }}</h3>
                                    <p class="ai-text">{{ $page === '' ? 'No selectable text on this page.' : $page }}</p>
                                @endforeach
                            </details>
                        @endif

                        <div class="field">
                            <label for="reviewed_text">{{ $draft->extraction_status === 'extracted' ? 'Reviewed text' : 'Enter reviewed text manually' }}</label>
                            <p id="review-hint" class="hint scheme-hint">Start with a heading on its own line, including the two # symbols. Use <code>## Benefits</code> (required), <code>## Eligibility</code> and <code>## How to apply</code> (optional). Use each heading once and keep each section within 2,000 characters.</p>
                            <details>
                                <summary>Show a formatting example</summary>
                                <pre>## Benefits
The scheme provides a grant for equipment.

## Eligibility
Registered small businesses can apply.

## How to apply
Submit an application at the district office.</pre>
                            </details>
                            <x-form-error field="reviewed_text" />
                            <textarea class="control scheme-review-text" id="reviewed_text" name="reviewed_text" rows="18" maxlength="12000"
                                aria-describedby="review-hint{{ $errors->has('reviewed_text') ? ' reviewed_text-error' : '' }}"
                                @error('reviewed_text') aria-invalid="true" @enderror>{{ old('reviewed_text', $draft->reviewed_text) }}</textarea>
                        </div>
                    </div>

                    <fieldset class="scheme-form-section">
                        <legend>PDF page numbers</legend>
                        <p class="hint scheme-hint" id="page-number-hint">Enter the PDF viewer’s page number if you can verify it. A blank field uses the extracted page when the reviewed passage is found on exactly one page.</p>
                        <x-form-error field="page_numbers" />
                        <div class="scheme-fields scheme-page-fields">
                            @foreach ($sections as $heading => $key)
                                <div class="field">
                                    <label for="page_{{ $key }}">{{ $heading }}</label>
                                    <input class="control" id="page_{{ $key }}" name="page_numbers[{{ $key }}]" type="number" min="1" value="{{ old('page_numbers.'.$key, $draft->page_numbers[$key] ?? '') }}"
                                        aria-describedby="page-number-hint{{ $errors->has('page_numbers.'.$key) ? ' page_numbers.'.$key.'-error' : '' }}"
                                        @error('page_numbers.'.$key) aria-invalid="true" @enderror>
                                    <x-form-error :field="'page_numbers.'.$key" />
                                </div>
                            @endforeach
                        </div>
                    </fieldset>

                    <section class="scheme-form-section" aria-labelledby="draft-details-heading">
                        <h2 id="draft-details-heading">Scheme details</h2>
                        @include('admin.scheme-document-fields', ['metadata' => $draft->metadata])
                    </section>

                    <div class="scheme-actions" id="scheme-review-actions" tabindex="-1">
                        <button type="submit" class="secondary">Save draft</button>
                        <button type="submit" class="primary" formaction="{{ route('admin.scheme-documents.publish', $draft) }}">Publish document</button>
                    </div>
                </form>
            @endif
        </section>
    @else
        <section class="card spaced scheme-form" aria-labelledby="scheme-upload-heading">
            <h2 id="scheme-upload-heading">Upload scheme document</h2>
            <form method="post" action="{{ route('admin.scheme-documents.upload') }}" enctype="multipart/form-data">
                @csrf
                <section class="scheme-form-section" aria-labelledby="scheme-details-heading">
                    <h3 id="scheme-details-heading">Scheme details</h3>
                    @include('admin.scheme-document-fields', ['metadata' => []])

                    <div class="field">
                        <label for="replacement_id">Replaces indexed document</label>
                        <select class="control" id="replacement_id" name="replacement_id"
                            @error('replacement_id') aria-invalid="true" aria-describedby="replacement_id-error" @enderror>
                            <option value="">New scheme document</option>
                            @foreach ($documents->where('source_status', '!=', 'fixture') as $document)
                                <option value="{{ $document->id }}" @selected((string) old('replacement_id') === (string) $document->id)>{{ $document->name }} ({{ $document->state ?? 'Central' }})</option>
                            @endforeach
                        </select>
                        <x-form-error field="replacement_id" />
                    </div>
                </section>

                <section class="scheme-form-section" aria-labelledby="scheme-file-heading">
                    <h3 id="scheme-file-heading">PDF document</h3>
                    <div class="field">
                        <label for="pdf">PDF file</label>
                        <input class="control" id="pdf" name="pdf" type="file" accept=".pdf,application/pdf" required data-scheme-pdf data-max-bytes="{{ $pdfLimitKb * 1024 }}"
                            aria-describedby="pdf-size-warning pdf-limit{{ $errors->has('pdf') ? ' pdf-error' : '' }}{{ $errors->any() ? ' pdf-reselect' : '' }}"
                            @error('pdf') aria-invalid="true" @enderror>
                        <p class="hint scheme-hint" id="pdf-limit">PDF (.pdf) only. Maximum {{ number_format($pdfLimitKb) }} KB.</p>
                        <p class="error" id="pdf-size-warning" role="alert" hidden>The file is too large. Choose a file of {{ number_format($pdfLimitKb) }} KB or less.</p>
                        <p class="hint scheme-hint scheme-filename" role="status" data-scheme-filename hidden></p>
                        <x-form-error field="pdf" />
                        @if ($errors->any())
                            <p class="notice" id="pdf-reselect">Select the PDF again before submitting.</p>
                        @endif
                    </div>
                </section>

                <div class="scheme-actions">
                    <button type="submit" class="primary">Upload and review</button>
                    <a class="secondary button-link" href="#scheme-documents-list">Back to documents</a>
                </div>
            </form>
        </section>
    @endif

    <section class="card spaced" id="scheme-documents-list">
        <h2>PDF uploads</h2>
        @forelse ($uploads as $upload)
            <p>
                <a href="{{ route('admin.scheme-documents.preview', $upload) }}">{{ $upload->metadata['name'] }}</a>
                · {{ $upload->metadata['state'] ?? 'Central' }}
                · {{ $upload->published_at ? 'Published revision '.$upload->published_revision : 'Draft' }}
                · Reviewed {{ $upload->metadata['last_reviewed_on'] }}
            </p>
        @empty
            <p>No PDF uploads yet.</p>
        @endforelse
        @if ($uploads->hasPages())
            <nav aria-label="PDF upload pages">
                @if ($uploads->previousPageUrl())
                    <a href="{{ $uploads->previousPageUrl() }}">Previous page</a>
                @endif
                @if ($uploads->nextPageUrl())
                    <a href="{{ $uploads->nextPageUrl() }}">Next page</a>
                @endif
            </nav>
        @endif
    </section>

    <section class="card spaced">
        <h2>Indexed documents</h2>
        @forelse ($documents as $document)
            <p>{{ $document->name }} · {{ $document->state ?? 'Central' }} · {{ ucfirst($document->source_status) }} · Reviewed {{ $document->last_reviewed_on }}</p>
        @empty
            <p>No indexed documents yet.</p>
        @endforelse
    </section>
</x-admin-layout>
